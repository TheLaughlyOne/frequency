<?php
    set_include_path('../../include');
    require 'require_all.php';
    require_all('../../include');

    error_reporting(E_ERROR | E_PARSE);
    global $group;
    $group = json_decode(file_get_contents("../../storage/server/groups/{$_GET['group_id']}.json"));

    if (!isset($group))
    {
        if (isset($_COOKIE['user_id']))
        {
            verify_account_status("Location: ../user/user_functions/execute_logout.php?reason=1");
            verify_account_and_account_ownership("../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../user/user_functions/execute_logout.php?reason=1");

            $user_file = json_decode(file_get_contents("../../storage/users/account_database/{$_COOKIE['user_id']}.json"), true);
            if (array_search($_GET['group_id'], $user_file['groups']) === false)
            {
                redirect("Location: ../error/not_found.php");
            }
            else
            {
                echo "<!DOCTYPE html>";
                require 'nav_menu.html';
                echo "<h1>This group you were part of doesn't exist anymore, it was most likely deleted.</h1>"
                . "<b><a href=\"/api/groups/join/leave_non_existent_group.php?group_id={$_GET['group_id']}\">Leave Group</a></b>";
                echo "</html>";
                die();
            }
        }
        else
        {
            redirect("Location: ../error/not_found.php");
        }
    }

    global $role;
    $role = array();

    set_include_path('../../storage/classes/groups');
    require 'permissions.php';

    global $permissions;
    $permissions = new permissions(false, false, false, false, false, false, false, false);
    
    if (isset($_COOKIE['user_id']))
    {
        verify_account_status("Location: ../user/user_functions/execute_logout.php?reason=1");
        verify_account_and_account_ownership("../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../user/user_functions/execute_logout.php?reason=1");

        foreach ($group->roles as $role_name => $role_info)
        {
            $role_members = $role_info->members;
            for ($i=0; $i<count($role_members); $i++)
            {
                if ($_COOKIE['user_id'] == $role_members[$i])
                {
                    array_push($role, $role_name);
                    $role_perms = $role_info->permissions;
                    foreach ($role_perms as $perm_name => $perm_value)
                    {
                        if ($perm_value)
                        {
                            $permissions->$perm_name = $perm_value;
                        }
                    }
                    break;
                }
            }
        }

        if (isset($_GET['invite']) && count($role) == 0)
        {
            $invites = $group->invites;
            for ($i=0; $i<count($invites); $i++)
            {
                if ($_GET['invite'] == $invites[$i])
                {
                    for ($j=0; $j<count($group->default_roles); $j++)
                    {
                        $default_role = $group->default_roles[$j];
                        array_push($group->roles->$default_role->members, (int) $_COOKIE['user_id']);
                        array_push($role, $default_role);

                        $role_perms = $role_info->permissions;
                        foreach ($role_perms as $perm_name => $perm_value)
                        {
                            if ($perm_value)
                            {
                                $permissions->$perm_name = $perm_value;
                            }
                        }
                    }

                    unset($group->invites[$i]);
                    $group->invites = array_values($group->invites);
                    break;
                }
            }
            file_put_contents("../../storage/server/groups/{$_GET['group_id']}.json", json_encode($group));

            $user_file = json_decode(file_get_contents("../../storage/users/account_database/{$_COOKIE['user_id']}.json"), true);
            array_push($user_file['groups'], (int) $_GET['group_id']);
            file_put_contents("../../storage/users/account_database/{$_COOKIE['user_id']}.json", json_encode($user_file));
        }
    }
    
    if (count($role) == 0 && $group->publicity == "private")
    {
        redirect("Location: ../error/unauthorized.php");
    }
?>

<!DOCTYPE html>
<html>
    <?php
        set_include_path('../../include');
        require 'nav_menu.html';
    ?>

    <style>
        .group_nav
        {
            background-color: #202020ff;
            position: sticky;
            top: 0;
            padding: 2px;
        }
        html table
        {
            border: 2px solid white;
            width: 100%;
            background-color: #202020ff;
        }
        html th
        {
            border: 2px solid white;
            width: 100%;
            background-color: #202020ff;
        }
        html tr
        {
            border: 2px solid white;
            width: 100%;
            background-color: #202020ff;
        }
        html td
        {
            border: 2px solid white;
            width: 100%;
            text-align: center;
            background-color: #202020ff;
        }
    </style>

    <head>
        <title><?php echo $group->name?></title>
    </head>

    <script>
        // OLD version of the collapsible_menu function, too lazy to implement it here
        var expanded = false;
        var nav_objects = [];

        function POST_user_to_group_info()
        {
            document.getElementById("group_settings_info").submit();
        }

        function POST_user_to_member_info()
        {
            document.getElementById("group_members_info").submit();
        }

        function POST_user_to_requests_info()
        {
            document.getElementById("group_requests_info").submit();
        }

        function POST_user_to_list_info()
        {
            document.getElementById("group_list_info").submit();
        }

        function join_group()
        {
            $.ajax
            (
                {
                    type: "POST",
                    url: '/api/groups/join/join.php',
                    data: 
                    {
                        group_id: <?php echo $_GET['group_id'] ?>
                    }
                }
            )
            .done(async function(response)
            {
                window.location.reload();
            });
        }

        function request_group()
        {
            $.ajax
            (
                {
                    type: "POST",
                    url: '/api/groups/join/request.php',
                    data: 
                    {
                        group_id: <?php echo $_GET['group_id'] ?>
                    }
                }
            )
            .done(async function(response)
            {
                window.location.reload();
            });
        }

        function generate_invitation_link()
        {
            var url_initializer = window.location.href.split('#')[0];
            $.ajax
            (
                {
                    type: "POST",
                    url: '/api/groups/invitations/invitation_creator.php',
                    data: 
                    {
                        group_id: <?php echo $_GET['group_id'] ?>,
                        role: JSON.stringify(<?php echo json_encode($role) ?>),
                        initializer: url_initializer
                    }
                }
            )
            .done(async function(response)
            {
                window.prompt("This is your invite link. It will expire in 15 minutes, copy it here: Ctrl+C, Enter", response);
            });
        }

        function leave_group()
        {
            $.ajax
            (
                {
                    type: "POST",
                    url: '/api/groups/join/leave.php',
                    data: 
                    {
                        group_id: <?php echo $_GET['group_id'] ?>,
                        role: JSON.stringify(<?php echo json_encode($role) ?>)
                    }
                }
            )
            .done(async function(response)
            {
                window.location.reload();
            });            
        }
        
        function group_nav_expand()
        {
            if (expanded == true)
            {
                expanded = false;

                for (var i=0; i<nav_objects.length; i++)
                {
                    nav_objects[i].remove();
                }
                nav_objects = [];
                event.target.innerText = "Expand";

                return;
            }
            expanded = true;
            event.target.innerText = "Collapse";

            const bolded = document.createElement("b")
            bolded.id = "bolded";
            bolded.style = "background-color: inherit; display: block; margin: 1px;";
            event.srcElement.parentNode.append(bolded);
            nav_objects.push(bolded);

            <?php
                $publicity = $group->publicity;
                if (count($role) > 0)
                {
                    echo "const invite = document.createElement(\"a\");
                        invite.innerText = \"Invite\";
                        invite.id = \"invite\";
                        invite.href = \"#!\";
                        invite.style = \"background-color: #2c2c2cff; display: block; border: 1px solid white; padding: 2px;\";
                        invite.onclick = generate_invitation_link;
                        bolded.append(invite);"; 

                    if ($permissions->access_group_settings)
                    {
                        echo "const manage = document.createElement(\"a\");
                            manage.innerText = \"Manage\";
                            manage.id = \"manage\";
                            manage.href = \"#!\";
                            manage.style = \"background-color: #2c2c2cff; display: block; border: 1px solid white; padding: 2px;\";
                            manage.onclick = POST_user_to_group_info;
                            bolded.append(manage);";

                        echo "const members = document.createElement(\"a\");
                            members.innerText = \"Members\";
                            members.id = \"members\";
                            members.href = \"#!\";
                            members.style = \"background-color: #2c2c2cff; display: block; border: 1px solid white; padding: 2px;\";
                            members.onclick = POST_user_to_member_info;
                            bolded.append(members);";

                        if ($publicity == "request")
                        {
                            echo "const view_join_requests = document.createElement(\"a\");
                                view_join_requests.innerText = \"Requests\";
                                view_join_requests.id = \"view_join_requests\";
                                view_join_requests.href = \"#!\";
                                view_join_requests.style = \"background-color: #2c2c2cff; display: block; border: 1px solid white; padding: 2px;\";
                                view_join_requests.onclick = POST_user_to_requests_info;
                                bolded.append(view_join_requests);";
                        }
                    }
                    else
                    {
                        if ($permissions->edit_member_roles)
                        {
                            echo "const members = document.createElement(\"a\");
                                members.innerText = \"Members\";
                                members.id = \"members\";
                                members.href = \"#!\";
                                members.style = \"background-color: #2c2c2cff; display: block; border: 1px solid white; padding: 2px;\";
                                members.onclick = POST_user_to_member_info;
                                bolded.append(members);";
                        }
                        else
                        {
                            echo "const members = document.createElement(\"a\");
                                members.innerText = \"Members\";
                                members.id = \"members\";
                                members.href = \"#!\";
                                members.style = \"background-color: #2c2c2cff; display: block; border: 1px solid white; padding: 2px;\";
                                members.onclick = POST_user_to_list_info;
                                bolded.append(members);";
                        }

                        if ($permissions->handle_join_requests && $publicity == "request")
                        {
                            echo "const view_join_requests = document.createElement(\"a\");
                                view_join_requests.innerText = \"Requests\";
                                view_join_requests.id = \"view_join_requests\";
                                view_join_requests.href = \"#!\";
                                view_join_requests.style = \"background-color: #2c2c2cff; display: block; border: 1px solid white; padding: 2px;\";
                                view_join_requests.onclick = POST_user_to_requests_info;
                                bolded.append(view_join_requests);";
                        }
                    }

                    echo "const leave = document.createElement(\"a\");
                        leave.innerText = \"Leave\";
                        leave.id = \"leave\";
                        leave.href = \"#!\";
                        leave.style = \"background-color: #2c2c2cff; display: block; border: 1px solid white; padding: 2px;\";
                        leave.onclick = leave_group;
                        bolded.append(leave);";
                }
                else
                {
                    if ($publicity == "public")
                    {
                        echo "const join = document.createElement(\"a\");
                            join.innerText = \"Join\";
                            join.id = \"join\";
                            join.href = \"#!\";
                            join.style = \"background-color: #2c2c2cff; display: block; border: 1px solid white; padding: 2px;\";
                            join.onclick = join_group;
                            bolded.append(join);";
                    }
                    else if ($publicity == "request" && array_search($_COOKIE['user_id'], $group->join_request_queue) === false)
                    {
                        echo "const request = document.createElement(\"a\");
                            request.innerText = \"Request\";
                            request.id = \"request\";
                            request.href = \"#!\";
                            request.style = \"background-color: #2c2c2cff; display: block; border: 1px solid white; padding: 2px;\";
                            request.onclick = request_group;
                            bolded.append(request);";                        
                    }
                    else if ($publicity == "request" && array_search($_COOKIE['user_id'], $group->join_request_queue) !== false)
                    {
                        echo "const request = document.createElement(\"a\");
                            request.innerHTML = \"Request<small style='background-color: #2c2c2cff; display: block;'>(You have already made a request to join, you cannot make another.)</small>\";
                            request.id = \"request\";
                            request.style = \"background-color: #2c2c2cff; display: block; border: 1px solid white; padding: 2px;\";
                            bolded.append(request);";                        
                    }

                    echo "const members = document.createElement(\"a\");
                        members.innerText = \"Members\";
                        members.id = \"members\";
                        members.href = \"#!\";
                        members.style = \"background-color: #2c2c2cff; display: block; border: 1px solid white; padding: 2px;\";
                        members.onclick = POST_user_to_list_info;
                        bolded.append(members);";
                }
            ?>
        }
    </script>

    <small>
        <div class="group_nav">
            <img style="border: 1px solid white; padding: 1px 1px 1px 1px; margin: 1px;" src=<?php echo $group->emblem ?> height=100 width=100>
            <h1 style="background-color: inherit; display: inline;"><b style="background-color: inherit;"><?php echo $group->name?></b></h1>
            <a href="#!" onclick="group_nav_expand()" style="display: inline; background-color: inherit;">Expand</a>
        </div>
    </small>

    <header>
        <h2>Description</h2>
        <p><?php echo $group->description?></p>
    </header>

    <body>
        <h2>Bulletin Directory</h2>
        <table>
            <tr>
                <th>Name</th>
            </tr>
            <?php
                $bulletins = $group->bulletins;
                foreach ($bulletins as $bulletin_name => $bulletin_info)
                {
                    $bulletin_id = $bulletin_info->id;
                    echo "<tr>
                        <td><a href=\"/groups/group/bulletin.php?group_id={$_GET['group_id']}&bulletin_id={$bulletin_id}\" target=\"_blank\" style=\"background-color: #202020ff\">{$bulletin_name}</a></td>
                     </tr>";
                }
            ?>
        </table>
    </body>

    <form class="invisible_form" id="group_settings_info" method="POST" action="/groups/group/group_settings.php">
        <input type="hidden" name="role" value=<?php echo json_encode($role)?>> 
        <input type="hidden" name="group_id" value="<?php echo $_GET['group_id']?>"> 
    </form>

    <form class="invisible_form" id="group_members_info" method="POST" action="/groups/group/member_management.php">
        <input type="hidden" name="role" value=<?php echo json_encode($role)?>> 
        <input type="hidden" name="group_id" value="<?php echo $_GET['group_id']?>"> 
    </form>

    <form class="invisible_form" id="group_requests_info" method="POST" action="/groups/group/join_requests.php">
        <input type="hidden" name="role" value=<?php echo json_encode($role)?>> 
        <input type="hidden" name="group_id" value="<?php echo $_GET['group_id']?>"> 
    </form>

    <form class="invisible_form" id="group_list_info" method="POST" action="/groups/group/members_list.php">
        <input type="hidden" name="group_id" value="<?php echo $_GET['group_id']?>"> 
    </form>
</html>