<?php
    set_include_path('../../include');
    require 'require_all.php';
    require_all('../../include');

    global $page_username;
    $page_username = get_username_from_id('../../storage/users/account_database', $_GET['user_id']);

    global $page_data;
    $page_data = get_profile_info_from_id($_GET['user_id']);
?>

<!DOCTYPE html>
<html>
    <?php
        set_include_path('../../include');
        require 'nav_menu.html';
    ?>

    <style>
        .show_friend
        {
            border: 2px solid white;
            background-color: inherit;
            display: inline-block;
            padding: 3px 3px 3px 3px;
            margin-right: 10px;
            margin-bottom: 10px;
        }
    </style>

    <head>
        <title><?php echo $page_username?>'s Friends</title>
    </head>

    <h1>Friends</h1>
    <?php
        $friends_list = access_friends_list("../../storage/users/friends_database/{$_GET['user_id']}.json");
        for ($i=0; $i<count($friends_list); $i++)
        {
            $friend_data = get_profile_info_from_id($friends_list[$i]);
            $friend_username = get_username_from_id('../../storage/users/account_database', $friends_list[$i]);

            echo "<div class=\"show_friend\">
                    <img style=\"border: 1px solid white; padding: 1px 1px 1px 1px; display: inline;\" src={$friend_data['pfp']} height=50 width=50>
                    <small style=\"background-color: inherit; display: inline;\">
                        <a href=\"/user/page.php?user_id={$friends_list[$i]}\" style=\"background-color: inherit; display: inline;\" target=\"_blank\">
                            <p style=\"background-color: inherit; display: inline;\">{$friend_username}</p>
                        </a>
                    </small>
                  </div>";
        }
    ?>
</html>