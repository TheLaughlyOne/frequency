<?php
    set_include_path('../include');
    require 'require_all.php';
    require_all('../include');

    function account_request_check($strict)
    {
        $conditions = array(true, true);

        foreach ($_POST as $header => $header_value)
        {
            if ($_POST[$header] == "")
            {
                $conditions[0] = false;
            }
        }
        
        $returned_from_get_userfile_from_username = get_userfile_from_username("../storage/users/user_conversion_tables/username_to_userfile_database.json", $_POST['username']);
        $result = $returned_from_get_userfile_from_username;

        if ($result == true)
        {
            $conditions[1] = false;
        }

        if ($strict == false)
        {
            if ($conditions[0] == false)
            {
                return 0;
            }
        }
        elseif ($strict == true)
        {
            if ($conditions[0] == false && $conditions[1] == false)
            {
                return 2;
            }
            elseif ($conditions[1] == false)
            {
                return 1;
            }
            elseif ($conditions[0] == false)
            {
                return 0;
            }
        }
        return -1;
    }

    function session_token_generator($length)
    {
        $characters = "0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ!@#$%^&*()_+`~,./;'[]\|}{:?><";
        $amount_of_characters = strlen($characters);
        $random_string = "";

        for ($i=0; $i<$length; $i++)
        {
            $random_string .= $characters[random_int(0, $amount_of_characters - 1)];
        }

        return $random_string;
    }

    if (!isset($_POST['username']) || !isset($_POST['password']) || !isset($_POST['indicator']))
    {
        redirect("Location: /error/undefined_required_parameters.php");
    }

    function create_account()
    {
        set_include_path('../storage/classes/');
        require 'user.php';

        set_include_path('../storage/classes/messaging');
        require 'message_storage_unit.php';

        set_include_path('../storage/classes/pages');
        require 'page_template.php';

        set_include_path('../storage/classes/friends');
        require 'friend_template.php';

        $user = new user();
        $user->username = $_POST['username'];
        $user->password = password_hash($_POST['password'], PASSWORD_BCRYPT);
        $user->id = count_directory_files("../storage/users/account_database");
        $user->session = array();

        $message_storage = new message_storage_unit();
        $message_storage->sent = array();
        $message_storage->received = array();
        $message_storage->all = array();
        $message_storage->messages = array(
            "sent" => $message_storage->sent,
            "received" => $message_storage->received,
            "all" => $message_storage->all
        );

        $user_page = new page();
        $user_page->blurb = "Blurb not edited yet.";
        $user_page->pfp = '/content/embedded/image/default_pfp.png';
        $user_page->activity = array();
        
        date_default_timezone_set('UTC');
        $user_page->creation_date = date('Y-m-d');

        $user->user_file = "../storage/users/account_database/{$user->id}.json";
        $user->messaging_file = "../storage/users/messages_database/{$user->id}.json";
        $user->page = "../storage/users/pages_database/{$user->id}.json";
        $user->friend_file = "../storage/users/friends_database/{$user->id}.json";
        $user->groups = array();

        $friend = new friend();
        $friend->friends = array();
        $friend->sent_requests = array();
        $friend->received_requests = array();

        $unformatted_user_data = (array) $user;
        $unformatted_message_storage = (array) $message_storage;
        $unformatted_user_page = (array) $user_page;
        $unformatted_friend_data = (array) $friend;

        $formatted_user_data = json_encode($unformatted_user_data);
        $formatted_message_storage = json_encode($unformatted_message_storage);
        $formatted_user_page = json_encode($unformatted_user_page);
        $formatted_friend_data = json_encode($unformatted_friend_data);

        file_put_contents($user->user_file, $formatted_user_data);
        file_put_contents($user->messaging_file, $formatted_message_storage);
        file_put_contents($user->page, $formatted_user_page);
        file_put_contents($user->friend_file, $formatted_friend_data);

        $unreadable_user_to_userfile_database = file_get_contents("../storage/users/user_conversion_tables/username_to_userfile_database.json");
        $readable_user_to_userfile_database = json_decode($unreadable_user_to_userfile_database, true);
        
        $readable_user_to_userfile_database[strtoupper($user->username)] = $user->user_file;
        $formatted_user_to_userfile_database = json_encode($readable_user_to_userfile_database);
        file_put_contents("../storage/users/user_conversion_tables/username_to_userfile_database.json", $formatted_user_to_userfile_database);

        set_include_path('../include');
    }

    function manual_sign_in()
    {
        $SESSION_ID_LEN = 500;

        $returned_from_get_userfile_from_username = get_userfile_from_username("../storage/users/user_conversion_tables/username_to_userfile_database.json", $_POST['username']);
        if ($returned_from_get_userfile_from_username == false)
        {
            redirect("Location: /accounts/login.php?failed=3");
        }

        $user_file = $returned_from_get_userfile_from_username[0];
        $result = $returned_from_get_userfile_from_username[1];

        if ($result == true)
        {
            $unformatted_account_info = file_get_contents($user_file);
            $readable_account_info = json_decode($unformatted_account_info, true);

            if (strtoupper($_POST['username']) == strtoupper($readable_account_info['username']) && password_verify($_POST['password'], $readable_account_info['password']))
            {
                $new_session_id = session_token_generator($SESSION_ID_LEN);

                setcookie("logged_in", true, time() + (86400*60), '/');
                setcookie("session_id", $new_session_id, time() + (86400*60), '/');
                setcookie("user_id", $readable_account_info['id'], time() + (86400*60), '/');
                update_session($user_file, $readable_account_info, $new_session_id);

                redirect("Location: /user/home.php");
            }
        }
        redirect("Location: /accounts/login.php?failed=3");
    }

    if ($_POST['indicator'] == "sign-up")
    {
        $max_amount_of_characters_username = 25;
        $max_amount_of_character_password = 100;

        $allowed_characters = "1234567890qwertyuiopasdfghjklzxcvbnmQWERTYUIOPASDFGHJKLZXCVBNM_";

        if (allowed_characters_check($_POST['username'], $allowed_characters) == false)
        {
            redirect("Location: /accounts/signup.php?failed=4");
        }
        elseif (strlen($_POST['username']) > $max_amount_of_characters_username || strlen($_POST['password']) > $max_amount_of_character_password)
        {
            redirect("Location: /accounts/signup.php?failed=5");
        }

        switch (account_request_check(true))
        {
            case 0:
                redirect("Location: /accounts/signup.php?failed=0");
                break;
            case 1:
                redirect("Location: /accounts/signup.php?failed=1");
                break;
            case 2:
                redirect("Location: /accounts/signup.php?failed=2");
                break;
        }

        create_account();
        redirect("Location: /accounts/login.php");
        die();
    }
    elseif ($_POST['indicator'] == "login")
    {
        switch(account_request_check(false))
        {
            case 0:
                redirect("Location: /accounts/login.php?failed=0");
        }

        manual_sign_in();
        die();
    }
    else
    {
        redirect("Location: index.php");
        die();
    }
?>