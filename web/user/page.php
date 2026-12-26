<?php
    set_include_path('../../include');
    require 'require_all.php';
    require_all('../../include');

    if (is_logged_in() || isset($_COOKIE['user_id']))
    {
        verify_account_and_account_ownership("../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../user/user_functions/execute_logout.php?reason=1");
    }

    if (!file_exists("../../storage/users/account_database/{$_GET['user_id']}.json"))
    {
        redirect("Location: ../error/not_found.php");
    }

    enum authority_level
    {
        case visitor;
        case owner;
    }
    global $user_authority;

    if (verify_account_and_account_ownership("../../storage/users/account_database/", $_GET['user_id'], null))
    {
        $user_authority = authority_level::owner;
    }
    else
    {
        $user_authority = authority_level::visitor;
    }

    global $page_username;
    $page_username = get_username_from_id('../../storage/users/account_database', $_GET['user_id']);

    global $page_data;
    $page_data = get_profile_info_from_id($_GET['user_id']);

    function display_based_on_authority($content, $authority)
    {
        if ($authority == authority_level::owner)
        {
            echo $content;
        }
    }
?>

<!DOCTYPE html>
<html>
    <?php
        set_include_path('../../include');
        require 'nav_menu.html';
    ?>

    <head>
        <title><?php echo $page_username?></title>
    </head>

    <?php
        display_based_on_authority(
            "<form action=\"/user/user_functions/change_pfp.php\" method=\"POST\" enctype=\"multipart/form-data\">
                <input type=\"file\" id=\"edit_pfp\" name=\"new_pfp\" style=\"display: block\" accept=\"image/*\" required>
                <input type=\"hidden\" id=\"location\" name=\"location\" value={$_GET['user_id']} required>
                <input type=\"submit\" id=\"submit\" value=\"Upload\">
                <label><i><small><small>Image must be at least 200x200 & roughly a square to be displayed well.</small></small></i></label>
            </form>", $user_authority);
    ?>
    <img style="border: 1px solid white; padding: 1px 1px 1px 1px;" src=<?php echo $page_data['pfp'];?> height=185 width=185>
    <h1><?php echo $page_username?></h1><hr>
    <h3 style="display: inline">Blurb </h3>

    <?php
        display_based_on_authority('<button style="display: inline" id="edit_blurb"><small>edit</small></button><button style="display: none" id="cancel_blurb"><small>cancel</small></button>', $user_authority);
    ?>
    <p id="displayed_blurb"><?php echo $page_data['blurb'];?></p>
    <?php
        display_based_on_authority("<textarea rows=\"10\" cols=\"100\" maxlength=\"500\" id=\"blurb_edit_area\" name=\"blurb_edit_area\" style=\"display: none\">{$page_data['blurb']}</textarea>", $user_authority);
        display_based_on_authority('<button style="display: none" id="save_blurb"><small>save</small></button>', $user_authority);
    ?><hr>

    <h3>Friends</h3>
    <?php
        $friends_list = access_friends_list("../../storage/users/friends_database/{$_GET['user_id']}.json");
        $VISIBLE_FRIENDS = 8;
        $MINIMUM_FRIENDS_FOR_DISPLAY = 1;

        if (count($friends_list) >= $MINIMUM_FRIENDS_FOR_DISPLAY)
        {
            for ($i=0; $i<$VISIBLE_FRIENDS; $i++)
            {
                if ($i >= count($friends_list))
                {
                    break;
                }   

                $friend_data = get_profile_info_from_id($friends_list[$i]);
                $friend_username = get_username_from_id('../../storage/users/account_database', $friends_list[$i]);

                echo "<a href=\"page.php?user_id={$friends_list[$i]}\" title=\"$friend_username\"><img style=\"border: 1px solid white; padding: 1px 1px 1px 1px;\" src={$friend_data['pfp']} height=50 width=50></a>";
            }
            echo "<br><b><a href=\"friendslist.php?user_id={$_GET['user_id']}\">See More</a><hr></b>";
        }
        else
        {
            echo "<b><p>This user has no friends.</p></b><hr>";
        }
    ?>

    <script>
        var edit_blurb = document.getElementById('edit_blurb');
        edit_blurb.onclick = function()
        {
            var displayed_blurb = document.getElementById('displayed_blurb');
            var blurb_edit_area = document.getElementById('blurb_edit_area');

            displayed_blurb.style.display = 'none';
            blurb_edit_area.style.display = 'block';

            var cancel_blurb = document.getElementById('cancel_blurb');
            var save_blurb = document.getElementById('save_blurb');

            cancel_blurb.style.display = 'inline';
            save_blurb.style.display = 'block';

            cancel_blurb.onclick = function()
            {
                cancel_blurb.style.display = 'none';
                save_blurb.style.display = 'none';
                blurb_edit_area.style.display = 'none';
                displayed_blurb.style.display = 'block';
            }

            save_blurb.onclick = function()
            {
                var raw_new_blurb = blurb_edit_area.value;
                var new_blurb = new FormData();

                new_blurb.append('replace', raw_new_blurb);
                new_blurb.append('location', "<?php echo $_GET['user_id']?>");

                fetch('/user/user_functions/save_blurb.php', { method: 'POST', body: new_blurb })
                .then(function(response)
                {
                    return response.text();
                })
                .then(function()
                {
                    location.reload();
                });
            }
        }
    </script>

    <extra style="display: inline">
        <b><h3>Joined:</h3>
        <p id="date"><?php echo $page_data['creation_date'];?></p><hr></b>
    </extra>

    <center><b><h2>Activity</h2></b></center>
    <?php
        function display_post($url, $username, $link, $title, $contents, $time)
        {
            echo 
            "<a href=\"{$url}\" style=\"display: inline;\"><p style=\"display: inherit;\">{$username}</p></a>
            <p style=\"display: inline;\"> posted</p>
            <p style=\"display: inline;\">at {$time}</p></p>";

            echo 
            "<a href=\"{$link}\" style=\"text-decoration: none\">
                <blockquote style=\"background-color: #202020ff\";>
                    <small style=\"background-color: inherit;\"><b style=\"background-color: inherit;\"><h2 style=\"background-color: inherit;\">{$title}</h3></b>
                    <p style=\"background-color: inherit;\">{$contents}</p></small>
                </blockquote>
            </a>";
        }

        function display_reply($url, $username, $link, $contents, $original_title, $original, $replying_to, $replying_to_profile_link, $replying_to_identifier, $time)
        {
            if ($replying_to_identifier != "p0")
            {
                echo 
                "<a href=\"{$url}\" style=\"display: inline;\"><p style=\"display: inherit;\">{$username}</p></a>
                <p style=\"display: inline;\"> replied to </p><a style=\"display: inline;\" href={$replying_to_profile_link}><p style=\"display: inherit;\">{$replying_to}</p></a>
                <p style=\"display: inline;\">in </p><a href=\"{$original}\" style=\"display: inline;\"><p style=\"display: inherit;\">{$original_title}</p></a>
                <p style=\"display: inline;\">at {$time}</p></p>";

                echo 
                "<a href=\"{$link}\" style=\"text-decoration: none\">
                    <blockquote style=\"background-color: #202020ff\";>
                        <small style=\"background-color: inherit;\"><p style=\"background-color: inherit;\">{$contents}</p></small>
                    </blockquote>
                </a>";
                return;
            }
            
            echo 
            "<a href=\"{$url}\" style=\"display: inline;\"><p style=\"display: inherit;\">{$username}</p></a>
            <p style=\"display: inline;\"> replied </p>
            <p style=\"display: inline;\">in </p><a href=\"{$original}\" style=\"display: inline;\"><p style=\"display: inherit;\">{$original_title}</p></a>
            <p style=\"display: inline;\">at {$time}</p></p>";

            echo 
            "<a href=\"{$link}\" style=\"text-decoration: none\">
                <blockquote style=\"background-color: #202020ff\";>
                    <small style=\"background-color: inherit;\"><p style=\"background-color: inherit;\">{$contents}</p></small>
                </blockquote>
            </a>";
        }

        $activity = $page_data['activity'];
        $i=0;

        $ACTIVITIES_PER_PAGE = 50;
        $current_page;
        $raw_number_of_pages = count($activity)/$ACTIVITIES_PER_PAGE;

        $number_of_pages = ceil($raw_number_of_pages);
        $current_final_page = floor($raw_number_of_pages);

        if (!isset($_GET['page']))
        {
            $current_page = 0;
        }
        else
        {
            $current_page = $_GET['page'];
        }

        foreach($activity as $action_key => $action_data)
        {
            $action_metadata = explode(' ', $action_key);
            if ($action_metadata[2] < $ACTIVITIES_PER_PAGE*$current_page) continue;
            if ($action_metadata[2] > $ACTIVITIES_PER_PAGE*($current_page + 1)) break;

            if ($action_metadata[0] == "Post")
            {
                display_post($_SERVER['REQUEST_URI'], $page_username, $action_data['link'], $action_data['title'], $action_data['contents'], $action_metadata[1]);
            }
            elseif ($action_metadata[0] == "Reply")
            {
                display_reply($_SERVER['REQUEST_URI'], $page_username, $action_data['link'], $action_data['contents'], $action_data['original_title'], $action_data['original_post'], $action_data['being_replied_to'][1], $action_data['being_replied_to'][0], $action_data['being_replied_to'][2], $action_metadata[1]);
            }
            $i++;
        }

        for ($i=0; $i<$number_of_pages; $i++)
        {
            echo
            "<a href=\"page.php?user_id={$_GET['user_id']}&page={$i}\">
                <button style="," color:white; display:inline;>",$i+1,"</button>
            </a>";
        }
    ?>
<html>