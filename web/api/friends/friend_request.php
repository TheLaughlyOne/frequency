<?php
    set_include_path('../../../include');
    require 'require_all.php';
    require_all('../../../include');

    verify_account_status("Location: ../../../error/undefined_required_parameters.php");
    verify_account_and_account_ownership("../../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../../../user/user_functions/execute_logout.php?reason=1");

    if (!isset($_POST['requested_username']) || !isset($_POST['requester']))
    {
        die();
    }

    $request_validity_and_file = get_userfile_from_username('../../../storage/users/user_conversion_tables/username_to_userfile_database.json', $_POST['requested_username']);
    if ($request_validity_and_file === false)
    {
        echo "<b>Failed: You sent a username that does not currently exist.</b>";
        die();
    }
    else
    {
        $requested_user_file = $request_validity_and_file[0];
        $readable_requested_user_file = json_decode(file_get_contents('../../' . $requested_user_file), true);
        $requested_user_id = $readable_requested_user_file['id'];

        $requested_user_friend_file = "../../../storage/users/friends_database/{$requested_user_id}.json";
        $readable_requested_user_friend_file = json_decode(file_get_contents($requested_user_friend_file), true);

        if (array_search((int) $_POST['requester'], $readable_requested_user_friend_file['received_requests']) !== false)
        {
            echo "<b>Failed: You already sent a friend request to that user!</b>";
            die();
        }

        array_unshift($readable_requested_user_friend_file['received_requests'], (int) $_POST['requester']);
        file_put_contents($requested_user_friend_file, json_encode($readable_requested_user_friend_file));

        $requester_user_file = json_decode(file_get_contents("../../../storage/users/account_database/{$_POST['requester']}.json"), true);
        $requester_friend_file = json_decode(file_get_contents("../../../storage/users/friends_database/{$_POST['requester']}.json"), true);

        array_unshift($requester_friend_file['sent_requests'], $requested_user_id);
        file_put_contents("../../../storage/users/friends_database/{$_POST['requester']}.json", json_encode($requester_friend_file));

        echo "<b>Success: Request sent to {$readable_requested_user_file['username']}.</b>";
    }
?>