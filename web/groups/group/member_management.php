<?php
    set_include_path('../../../include');
    require 'require_all.php';
    require_all('../../../include');

    verify_account_status("Location: ../../user/user_functions/execute_logout.php?reason=1");
    verify_account_and_account_ownership("../../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../../user/user_functions/execute_logout.php?reason=1");

    if (!isset($_POST['role']) || !isset($_POST['group_id']))
    {
        redirect("Location: ../../error/undefined_required_parameters.php");
    }
    
    global $group;
    $group = json_decode(file_get_contents("../../../storage/server/groups/{$_POST['group_id']}.json"));

    global $role;
    $role = $_POST['role'];

    if (authenticate_group_permission($group, $role, $_COOKIE['user_id'], "edit_member_roles"))
    {
        goto non_admin;
    }

    authenticate_group_admin($group, $role, $_COOKIE['user_id']);
    non_admin:
?>

<!DOCTYPE html>
<html>
    <?php
        set_include_path('../../../include');
        require 'nav_menu.html';
    ?>

    <head>
        <title><?php echo $group->name?>'s Members</title>
        <style>
            .unsaved_changes
            {
                position: fixed;
                background-color: #2c2c2cff;
                left: 39%;
                padding: 2px;
                border: 2px solid white;
                display: none;
            }
            .members_list
            {
                background-color: #2c2c2cff;
                padding: 5px;
                border: 2px solid white;               
            }
            .member
            {
                background-color: #3a3a3aff;
                padding: 2px;
                border: 2px solid white;     
            }
        </style>
    </head>

    <header>
        <div class="unsaved_changes">
            <b style="background-color: inherit;">
                <small style="background-color: inherit;">
                    <p style="background-color: inherit; display: inline;">You have unsaved changes, save here:</p>
                    <a href="#save_changes" style="background-color: inherit; display: inline;">Redirect</a>
                </small>
            </b>
        </div>
        <h2><?php echo $group->name?>'s Members</h2><hr>
    </header>

    <script>
        let changed = [];
        function save()
        {
            const member_info = {};
            const LENGTH_OF_INACTION = 0;

            for (let i=0; i<changed.length; i++)
            {
                const member = changed[i];
                const member_attributes = member.querySelectorAll("input");
                var member_id = member.querySelector("input").name;
                member_info[member_id] = [];

                for (let i=0; i<member_attributes.length; i++)
                {
                    var member_attribute = member_attributes[i].id.split("_")[0];
                    if (member_attributes[i].checked)
                    {
                        member_info[member_id].push(member_attribute);
                    }
                }
            }
            
            if (changed.length > LENGTH_OF_INACTION)
            {
                $.ajax
                (
                    {
                        type: "POST",
                        url: '/api/groups/management/save_member_changes.php',
                        data: 
                        {
                            changed_members: JSON.stringify(member_info),
                            group_id: <?php echo $_POST['group_id'] ?>,
                            role: JSON.stringify(<?php echo $role ?>)
                        }
                    }
                )
                .done(async function(response)
                {
                    window.location.reload();
                });
            }
        }

        function filter()
        {
            const url = new URL(window.location.href);
            const role = document.getElementById("role_sort");
            let role_value = role.value;
            
            const form = document.getElementById("group_members_info");
            url.searchParams.set('role', role_value);
            form.action = url.href;
            form.submit();
        }

        function search()
        {
            const form = event.target;
            const element = form.querySelector("#searchbox");

            var values = [];
            values.push(encodeURIComponent(element.name) + '=' + encodeURIComponent(element.value));
            form.action = window.location.href.split('#')[0];

            var query_string = form.action.split("?")[1];
            if (!(query_string))
            {
                if (form.action.search(/[?]/) != -1)
                {
                    form.action += '&' + values.join('&');
                }
                else
                {
                    form.action += '?' + values.join('&');
                }

                form.submit();
                return;
            }
            
            query_string += "&" + values.join('&');
            var formatted_query = convert_query_string_into_object(query_string);
            var final_string = reverse_query_string_conversion(formatted_query);
            form.action = form.action.split("?")[0] + final_string;
            form.submit();
        }

        function convert_query_string_into_object(query_string)
        {
            var queries = query_string.split('&');
            var query_array = {};

            for (let i=0; i<queries.length; i++)
            {
                var query = queries[i];
                const divided_query = query.split('=');

                const parameter = divided_query[0];
                const value = divided_query[1];
                query_array[parameter] = value;
            }

            return query_array;
        }

        function reverse_query_string_conversion(formatted_query)
        {
            var new_query = "";
            var i=0;

            for (let query_key in formatted_query)
            {
                const string_query = query_key + "=" + formatted_query[query_key];
                if (i == 0)
                {
                    new_query += '?' + string_query;
                }
                else
                {
                    new_query += '&' + string_query;
                }
                i++;
            }

            return new_query;
        }

        function reload_page()
        {
            var page = event.target.parentNode.id;
            const members_info_form = document.getElementById("group_members_info");
            var original_form_action = page;
            members_info_form.action = window.location.href.split('#')[0];

            var query_string = members_info_form.action.split("?")[1];
            var added_query = original_form_action.split("?")[1];

            if (!(query_string))
            {
                if (members_info_form.action.search(/[?]/) != -1)
                {
                    members_info_form.action += '&' + page.split('?')[1];
                }
                else
                {
                    members_info_form.action += '?' + page.split('?')[1];
                }
                members_info_form.submit();
                return;
            }

            query_string += "&" + added_query;
            var formatted_query = convert_query_string_into_object(query_string);
            var final_string = reverse_query_string_conversion(formatted_query);
            members_info_form.action = members_info_form.action.split("?")[0] + final_string;
            members_info_form.submit();
        }

        function kick()
        {
            var username = event.target.parentNode.querySelector("h3").innerText;
            event.target.parentNode.remove();
            $.ajax
            (
                {
                    type: "POST",
                    url: '/api/groups/management/kick.php',
                    data: 
                    {
                        kicked: username,
                        group_id: <?php echo $_POST['group_id'] ?>,
                        role: JSON.stringify(<?php echo $role ?>)
                    }
                }
            )
            .done(async function(response)
            {
                return;
            });
        }

        function alert_change()
        {
            if (!(changed.includes(event.target.parentNode)))
            {
                document.querySelector('.unsaved_changes').style.display = "block";
                changed.push(event.target.parentNode);
            }
            else if (changed.includes(event.target.parentNode))
            {
                const index = changed.indexOf(event.target.parentNode);
                let user_role_changed = false;
                if (index > -1)
                {
                    for (let i=0; i<event.target.parentNode.querySelectorAll("input").length; i++)
                    {
                        const checkbox = event.target.parentNode.querySelectorAll("input")[i];
                        if (checkbox.checked !== checkbox.defaultChecked)
                        {
                            user_role_changed = true;
                        }
                    }

                    if (!(user_role_changed))
                    {
                        changed.splice(index, 1);
                    }
                }

                if (changed.length == 0)
                {
                    document.querySelector('.unsaved_changes').style.display = "none";
                }
            }
        }
    </script>

    <body>
        <div class="members_list">
            <center>
                <form method="POST" action="member_management.php" style="background-color: #2c2c2cff" onsubmit="search()">
                    <input type="search" id="searchbox" autocorrect="off" autocapitalize="none" spellcheck="false" name="q" size="100" maxlength="100" placeholder="<?php if(isset($_GET['q'])){ echo $_GET['q']; }else{ echo "username"; }?>">
                    <input type="hidden" name="role" value=<?php echo $role?>>
                    <input type="hidden" name="group_id" value="<?php echo $_POST['group_id']?>">
                </form>
            </center>
            
            <label style="background-color: #2c2c2cff"><b style="background-color: #2c2c2cff">Sort by Role:</b></label><br>
            <select id="role_sort">
                <?php
                    $selected_role;
                    if (!isset($_GET['role']))
                    {
                        $selected_role = "All";
                    }
                    else
                    {
                        $selected_role = $_GET['role'];
                    }

                    foreach ($group->roles as $role_name => $role_info)
                    {
                        if ($role_name == $selected_role)
                        {
                            echo "<option value=\"{$role_name}\" selected>{$role_name}</option>";
                            continue;
                        }
                        echo "<option value=\"{$role_name}\">{$role_name}</option>";
                    }
                ?>
            </select>
            <button id="filter_role" style="background-color: #2c2c2cff;" onclick="filter()"><big style="background-color: #2c2c2cff;"><b style="background-color: #2c2c2cff;">Filter</b></big></button>

            <?php
                $members = $group->roles->$selected_role->members;
                $preserved_members = $members;
                
                if (isset($_GET['q']))
                {
                    for ($i=0; $i<count($preserved_members); $i++)
                    {
                        $member_username = get_username_from_id("../../../storage/users/account_database", $members[$i]);
                        if (!($member_username))
                        {
                            unset($members[$i]);
                        }
                        else if (strpos($member_username, $_GET['q']) !== false)
                        {
                            continue;
                        }
                        else
                        {
                            unset($members[$i]);
                        }
                    }
                }
                $members = array_values($members);

                $MEMBERS_PER_PAGE = 20;
                $raw_number_of_pages = count($members)/$MEMBERS_PER_PAGE;
                $number_of_pages = ceil($raw_number_of_pages);
                $current_page;

                if (!isset($_GET['page']))
                {
                    $current_page = 0;
                }
                else
                {
                    $current_page = $_GET['page'];
                }

                for ($i=$MEMBERS_PER_PAGE*$current_page; $i<$MEMBERS_PER_PAGE*($current_page + 1); $i++)
                {
                    if (!isset($members[$i]))
                    {
                        break;
                    }

                    $member = $members[$i];
                    $respective_ranks = compare_rank(json_decode($role, true), get_member_roles($group, $member), $_COOKIE['user_id'], $member, $group);
                    $member_info = json_decode(file_get_contents("../../../storage/users/account_database/{$member}.json"), true);
                    $extended_member_info = json_decode(file_get_contents("../../../storage/users/pages_database/{$member}.json"), true);

                    $member_checkbox_behavior;
                    $kick_interface;
                    $OWNER_CONSTANT = 0;
                    
                    if ($respective_ranks['initiator'] >= $respective_ranks['compared'] && $respective_ranks['initiator'] !== $OWNER_CONSTANT)
                    {
                        $member_checkbox_behavior = "disabled";
                        $kick_interface = "";
                    }
                    else
                    {
                        $member_checkbox_behavior = "";
                        $kick_interface = "<button onclick=\"kick()\">Kick</button>";
                    }

                    echo "<div class=\"member\">
                        <img style=\"border: 1px solid white; padding: 1px 1px 1px 1px; margin: 2px;\" src={$extended_member_info['pfp']} height=50 width=50>
                        <h3 style='background-color: inherit; margin: 2px;'>{$member_info['username']}</h3>";

                    foreach ($group->roles as $role_name => $role_info)
                    {
                        if (gettype(array_search($member, $role_info->members)) == "integer")
                        {
                            echo "<label style=\"background-color: inherit; display: inline-block;\" for=\"{$role_name}_{$member}\"><b style=\"background-color: inherit; display: inline-block;\">{$role_name}:</b></label>";
                            echo "<input style=\"display: inline-block;\" type=\"checkbox\" id=\"{$role_name}_{$member}\" name=\"{$member}\" value=\"{{$role_name}_{$member}}\" onchange=\"alert_change()\" {$member_checkbox_behavior} checked><br>";
                        }
                        else
                        {
                            echo "<label style=\"background-color: inherit; display: inline-block;\" for=\"{$role_name}_{$member}\"><b style=\"background-color: inherit; display: inline-block;\">{$role_name}:</b></label>";
                            echo "<input style=\"display: inline-block;\" type=\"checkbox\" id=\"{$role_name}_{$member}\" name=\"{$member}\" value=\"{{$role_name}_{$member}}\" onchange=\"alert_change()\" {$member_checkbox_behavior}><br>";
                        }
                    }

                    echo $kick_interface;
                    echo "</div>";
                }
                echo "<br>";

                for ($i=$current_page; $i<$current_page + 5; $i++)
                {
                    $visible_index = $i+1;
                    $visible_final_index = $number_of_pages - 1;

                    if ($i >= $number_of_pages)
                    {
                        break;
                    }

                    if ($i == $current_page)
                    {
                        echo
                        "<a style=\"position:relative; left:-10000px;\" id=\"/groups/group/member_management.php?page={$i}\" href=\"#!\" onclick=\"reload_page()\">
                            <button style=\"position:relative; color:white; display:inline-block; left:10000px; border:2px solid white;\">{$visible_index}</button>
                        </a>";
                    }
                    else
                    {
                        echo
                        "<a style=\"position:relative; left:-10000px;\" id=\"/groups/group/member_management.php?page={$i}\" href=\"#!\" onclick=\"reload_page()\">
                            <button style=\"position:relative; color:white; display:inline-block; left:10000px;\">{$visible_index}</button>
                        </a>";
                    }

                    if ($i >= $current_page + 5 && $i<$number_of_pages)
                    {
                        echo
                        "<a style=\"position:relative; left:-10000px;\" id=\"/groups/group/member_management.php?page={$number_of_pages}\" href=\"#!\" onclick=\"reload_page()\">
                            <button style=\"position:relative; color:white; display:inline-block; position:relative; left:10000px;\">...{$visible_final_index}</button>
                        </a>";
                    }
                }
            ?>
        </div>
        <br><button id="save_changes" style="background-color: #2c2c2cff" onclick="save()">Save</button>
    </body>

    <form class="invisible_form" id="group_members_info" method="POST" action="/groups/group/member_management.php">
        <input type="hidden" name="role" value=<?php echo $role?>>
        <input type="hidden" name="group_id" value="<?php echo $_POST['group_id']?>">
    </form>
</html>