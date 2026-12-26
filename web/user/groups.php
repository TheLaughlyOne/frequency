<?php
    set_include_path('../../include');
    require 'require_all.php';
    require_all('../../include');

    verify_account_status("Location: ../../error/undefined_required_parameters.php");
    verify_account_and_account_ownership("../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../user/user_functions/execute_logout.php?reason=1");
    verify_account_and_account_ownership("../../storage/users/account_database/", $_GET['user_id'], "Location: ../error/unauthorized.php");

    $user = json_decode(file_get_contents("../../storage/users/account_database/{$_GET['user_id']}.json"), true);
    $groups = $user['groups'];
?>

<!DOCTYPE html>
<html>
    <?php
        set_include_path('../../include');
        require 'nav_menu.html';
    ?>

    <head>
        <title><?php echo $user['username']?>'s Groups</title>
    </head>

    <style>
        td, th, tr
        {
            border: 1px solid white;
            padding: 2px;
        }

        table
        {
            margin-top: 5px;
        }
    </style>

    <header>
        <h1><?php echo $user['username']?>'s Groups</h1>
    </header><hr>

    <body>
        <?php
            $new_user_groups = array();
            for ($i=0; $i<count($groups); $i++)
            {
                $group_id = $groups[$i];
                if (!file_exists("../../storage/server/groups/{$group_id}.json"))
                {
                    continue;
                }
                else if (array_search($group_id, $new_user_groups) !== false)
                {
                    continue;
                }
                array_unshift($new_user_groups, $group_id);
            }

            if (count($new_user_groups) == 0)
            {
                echo "<h2>You have not joined any groups.</h2>";
                die();
            }

            echo "<table>";
            echo "<tr><th>Emblem</th>"
            . "<th>Name</th></tr>";
            for ($i=0; $i<count($new_user_groups); $i++)
            {
                $user_group_id = $new_user_groups[$i];
                $user_group = json_decode(file_get_contents("../../storage/server/groups/{$user_group_id}.json"));
                echo "<tr><td><center><img src={$user_group->emblem} height=40 width=40></center></td>"
                . "<td><b><a href=\"/groups/group.php?group_id={$user_group->id}\" target=\"_blank\">{$user_group->name}</a></b></td></tr>";
            }
            echo "</table>";

            $user['groups'] = $new_user_groups;
            file_put_contents("../../storage/users/account_database/{$_GET['user_id']}.json", json_encode($user));
        ?>
    </body>
</html>