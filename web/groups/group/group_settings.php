<?php
    // WARNING: YOU ARE ABOUT TO SEE THE HACKIEST CODE OF YOUR LIFE.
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

    authenticate_group_admin($group, $role, $_COOKIE['user_id']);
?>

<!DOCTYPE html>
<html>
    <?php
        set_include_path('../../../include');
        require 'nav_menu.html';
    ?>

    <head>
        <title><?php echo $group->name?>'s Settings</title>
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
        <h2><?php echo $group->name?>'s Settings</h2><hr>
    </header>

    <script src="/js_include/collapsible_menu.js"></script>
    <script>
        async function sleep(ms)
        {
            return new Promise((resolve) => setTimeout(resolve, ms));
        }

        function read_textarea(textarea)
        {
            return textarea.value;
        }

        function read_select(select)
        {
            return select.value;
        }

        const possible_element_tags = 
        {
            "TEXTAREA": read_textarea, 
            "SELECT": read_select
        };

        function delete_group()
        {
            $.ajax
            (
                {
                    type: "POST",
                    url: '/api/groups/update_group.php',
                    data:
                    {
                        group_id: <?php echo $_POST['group_id'] ?>,
                        role: JSON.stringify(<?php echo $role ?>),
                        deletion: true,
                    }
                }
            )
            .done(async function(response)
            {
                document.location.href = "/groups/search.php";
            });
        }

        function save()
        {
            var name = document.getElementById("group_name").value;
            var description = document.getElementById("group_description").value;
            var emblem = document.getElementById("emblem").files[0];
            var visibility =  document.getElementById("visibility").value;
            
            const DOM_REPRESENTATIONS = [document.querySelector('.bulletins'), document.querySelector('.roles')];
            var property_index = 
            {
                "bulletins": {},
                "roles": {}
            }
            var defaults = [];

            document.querySelector('.unsaved_changes').style.display = "none";
            for (let i=0; i<DOM_REPRESENTATIONS.length; i++)
            {
                if (!DOM_REPRESENTATIONS[i])
                {
                    continue;
                }

                const DOM_REPRESENTATION = DOM_REPRESENTATIONS[i];
                const representation_data = DOM_REPRESENTATIONS[i].getElementsByTagName("div");

                for (let i=0; i<representation_data.length; i++)
                {
                    if (representation_data[i].className == "" && representation_data[i].id == "")
                    {
                        const property_info_constructor = representation_data[i].getElementsByTagName("a")[0]
                        if (typeof property_info_constructor !== "undefined")
                        {
                            const property_info_bucket = representation_data[i].querySelector('.property_container');
                            if (property_info_bucket.innerHTML == '')
                            {
                                property_info_constructor.click();
                            }
                            const properties = property_info_bucket.getElementsByTagName("div");

                            let object = {};
                            let perms = {};

                            let bulletins = [];
                            let permission_info = {};

                            for (let i=0; i<properties.length; i++)
                            {
                                const property = properties[i];
                                const property_info = property.children;
                                
                                for (let i=0; i<property_info.length; i++)
                                {
                                    const info = property_info[i];
                                    const info_properties = info.id;
                                    let readable_info_properties = info_properties.split('_');

                                    if (info.tagName == "BR")
                                    {
                                        continue;
                                    }
                                    else if(info.tagName == "INPUT" || info.tagName == "B" || info.tagName == "LABEL" || info.tagName == "H5")
                                    {
                                        if (info.tagName == "B" || info.tagName == "LABEL" || info.tagName == "H5")
                                        {
                                            continue;
                                        }

                                        let perm_type;
                                        let perm_dictation;

                                        const perm = info.value;
                                        const perm_info = perm.split('_');

                                        perm_type = perm_info[1];
                                        perm_dictation = perm_info[0];
                                        
                                        const dictation_table = 
                                        {
                                            "Y": true,
                                            "N": false
                                        }

                                        if (!(info.checked))
                                        {
                                            continue;
                                        }

                                        let perm_subject = readable_info_properties[2];
                                        let perm_object = readable_info_properties[1];
                                        perm_object = perm_object.replace(/-/gi, '_');
                                        
                                        if (perm_type == "Bulletin")
                                        {
                                            if (dictation_table[perm_dictation])
                                            {
                                                bulletins.push(perm_object);   
                                            }
                                        }
                                        else if(perm_type == "Perms")
                                        {
                                            perms[perm_object] = dictation_table[perm_dictation];
                                        }
                                        else if(perm_type == "Default")
                                        {
                                            defaults.push(object["name"]);
                                        }

                                        object["accessible_bulletins"] = bulletins;
                                        object["permissions"] = perms;
                                        continue;
                                    }
                                    var key = readable_info_properties[0].toLowerCase();
                                    object[key] = info.value;
                                }
                            }

                            if (DOM_REPRESENTATION == document.querySelector('.bulletins'))
                            {
                                property_index["bulletins"][object["name"]] = object;
                            }
                            else if(DOM_REPRESENTATION == document.querySelector('.roles'))
                            {
                                property_index["roles"][object["name"]] = object;
                            }

                            property_info_constructor.click();
                        }
                    }
                }
            }
            
            var group = new FormData();
            group.append("group_id", <?php echo $_POST['group_id'] ?>);
            group.append("role", <?php echo json_encode($role) ?>);
            group.append("group_name", name);
            group.append("group_description", description);
            group.append("group_emblem", emblem);
            group.append("publicity", visibility);
            group.append("bulletins", JSON.stringify(property_index["bulletins"]));
            group.append("roles", JSON.stringify(property_index["roles"]));
            group.append("default_roles", JSON.stringify(defaults));

            $.ajax
            (
                {
                    type: "POST",
                    url: '/api/groups/update_group.php',
                    data: group
                }
            )
            .done(async function(response)
            {
                if (!response)
                {
                    document.getElementById('group_settings_info').submit();
                }
                else
                {
                    document.getElementById('error_signal').innerHTML = "<b>" + response + "</b>";
                    await sleep(10000);
                    document.getElementById('error_signal').innerHTML = "";
                }
            });
        }

        <?php
            foreach ($group->bulletins as $bulletin_identifier => $bulletin_info)
            {
                echo "expanded_menus['{$bulletin_identifier}'] = false;";
            }

            foreach ($group->roles as $role_identifier => $role_info)
            {
                echo "expanded_menus['{$role_identifier}'] = false;";
            }
        ?>

        // attatchment refers to the visual representation of a bulletin or role in the HTML DOM
        function create_attatchment(html_string, append_fragment_to, attatchment_id, trigger_id)
        {
            const pre_existing_attatchment = document.getElementById(attatchment_id);
            if (pre_existing_attatchment != null)
            {
                return;
            }

            const frag = document.createDocumentFragment()
            const temp = document.createElement('div');
            temp.innerHTML = html_string;

            while (temp.firstChild)
            {
                frag.appendChild(temp.firstChild);
            }
            append_fragment_to.append(frag);
            expanded_menus[trigger_id] = false;

            return frag;
        }

        function insert_html(html_string, append_fragment_to)
        {
            const frag = document.createDocumentFragment()
            const temp = document.createElement('div');
            temp.innerHTML = html_string;

            while (temp.firstChild)
            {
                frag.appendChild(temp.firstChild);
            }
            append_fragment_to.append(frag);

            return frag;
        }

        function display_creation_menu(role, custom)
        {
            if (role)
            {
                create_attatchment(
                    `<div style=\"background-color: #161616ff; border: 2px solid white; padding: 2px;\" id=\"role_creation_menu\">
                        <b style=\"background-color: inherit; display: inline;\"><big style=\"background-color: inherit; display: inline;\"><p style=\"background-color: inherit; display: inline;\" class=\"role_label\">Role Creation Menu</p></big></b>
                        <a href=\"#!\" id=\"role_creation_trigger\" onclick=\"expand([['Name', '', ['h4', 'textarea']], ['ID', '', ['h4', 'textarea']]], true, \`${custom}\`)\" style=\"background-color: inherit; display: inline;\">Expand</a>
                        <button style=\"background-color: inherit; display: inline;\" onclick=\"delete_attatchment()\">Cancel</button>
                        <div class=\"property_container\"></div>
                    </div>`,
                    event.target.parentNode,
                    "role_creation_menu",
                    "role_creation_trigger"
                );
                return;
            }

            const creation_menu = create_attatchment(
                `<div style=\"background-color: #161616ff; border: 2px solid white; padding: 2px;\" id=\"bulletin_creation_menu\">
                    <b style=\"background-color: inherit; display: inline;\"><big style=\"background-color: inherit; display: inline;\"><p style=\"background-color: inherit; display: inline;\" class=\"bulletin_label\">Bulletin Creation Menu</p></big></b>
                    <a href=\"#!\" id=\"bulletin_creation_trigger\" onclick=\"expand([['Name', '', ['h4', 'textarea']], ['ID', '', ['h4', 'textarea']], ['Status', 'closed', ['h4', 'select']]], true)\" style=\"background-color: inherit; display: inline;\">Expand</a>
                    <button style=\"background-color: inherit; display: inline;\" onclick=\"delete_attatchment()\">Cancel</button>
                    <div class=\"property_container\"></div>
                </div>`,
                event.target.parentNode,
                "bulletin_creation_menu",
                "bulletin_creation_trigger"
            );
        }

        function delete_attatchment()
        {
            const attatchment = event.target.parentNode;
            attatchment.remove();
            document.querySelector('.unsaved_changes').style.display = "block";
        }

        function delete_creation_menu()
        {
            const creation_menu = event.target.parentNode.parentNode;
            creation_menu.remove();
        }

        function submit_attatchment(interface_type)
        {
            const property_container = event.target.parentNode.parentNode.querySelector('.property_container');
            const properties = [];
            const elements_containing_properties = property_container.getElementsByTagName("div");

            for (let i=0; i<elements_containing_properties.length; i++)
            {
                const element = elements_containing_properties[i];
                var element_children = element.children;

                for (let i=0; i<element_children.length; i++)
                {
                    const element_child = element_children[i];
                    if (possible_element_tags[element_child.tagName])
                    {
                        properties.push(possible_element_tags[element_child.tagName](element_child, properties))
                    }
                }
            }

            var changes = [];
            var custom = "";
            for (let i=0; i<elements_containing_properties.length; i++)
            {
                const element = elements_containing_properties[i];
                if (element.id)
                {
                    custom = custom + element.outerHTML;
                }
            }
            custom = "<br>" + custom.replaceAll("\"", "'");
            custom = custom.replaceAll("=''", "");

            let counter = 0;
            for (let i=0; i<elements_containing_properties.length; i++)
            {
                const element = elements_containing_properties[i];
                if (element.id)
                {
                    let inputs = element.getElementsByTagName("input");
                    for (let i=0; i<inputs.length; i++)
                    {
                        let input = inputs[i];
                        let input_html = input.outerHTML;
                        input_html = input_html.replaceAll("=\"\"", "");
                        input_html = input_html.replaceAll("\"", "'");

                        changes[counter] = [];
                        changes[counter][0] = input_html;

                        if (!(input.checked))
                        {
                            input_html = input_html.replaceAll(" checked", "");
                            changes[counter][1] = input_html;
                        }
                        else
                        {
                            if (input_html.search("checked") == -1)
                            {
                                var index =  input_html.lastIndexOf('>');
                                input_html = input_html.substr(0, index) + " checked" + input_html.substr(index);
                                changes[counter][1] = input_html;
                            }
                            else
                            {
                                changes[counter][1] = input_html;
                            }
                        }
                        counter++;
                    }
                }
            }
            
            for (let i=0; i<changes.length; i++)
            {
                custom = custom.replaceAll(changes[i][0], changes[i][1]);
            }

            const append_to = event.target.parentNode.parentNode.parentNode.querySelector(interface_type);
            if (interface_type == '.bulletin_edit_interface')
            {
                insert_html(`<div style=\"background-color: #161616ff; border: 2px solid white; padding: 2px;\">
                        <b style=\"background-color: inherit; display: inline;\"><big style=\"background-color: inherit; display: inline;\"><p style=\"background-color: inherit; display: inline;\" class=\"bulletin_label\">${properties[0]}</p></big></b>
                        <a href=\"#!\" id=\"${properties[0]}\" onclick=\"expand([['Name', '${properties[0]}', ['h4', 'textarea']], ['ID', '${properties[1]}', ['h4', 'textarea']], ['Status', '${properties[2]}', ['h4', 'select']]], false)\" style=\"background-color: inherit; display: inline;\">Expand</a>
                        <button style=\"background-color: inherit; display: inline;\" onclick=\"delete_attatchment()\">Delete</button>
                        <div class=\"property_container\"></div>
                    </div>`, append_to);
            }
            else if (interface_type == '.role_edit_interface')
            {
                insert_html(`<div style=\"background-color: #161616ff; border: 2px solid white; padding: 2px;\">
                        <b style=\"background-color: inherit; display: inline;\"><big style=\"background-color: inherit; display: inline;\"><p style=\"background-color: inherit; display: inline;\" class=\"bulletin_label\">${properties[0]}</p></big></b>
                        <a href=\"#!\" id=\"${properties[0]}\" onclick=\"expand([['Name', '${properties[0]}', ['h4', 'textarea']], ['ID', '${properties[1]}', ['h4', 'textarea']]], false, \`${custom}\`)\" style=\"background-color: inherit; display: inline;\">Expand</a>
                        <button style=\"background-color: inherit; display: inline;\" onclick=\"delete_attatchment()\">Delete</button>
                        <div class=\"property_container\"></div>
                    </div>`, append_to);
            }

            delete_creation_menu();
            document.querySelector('.unsaved_changes').style.display = "block";
        }

        function validate_numeric_input(input)
        {
            var invalidChars = /[^0-9]/gi;
            if (invalidChars.test(input.value))
            {
                input.value = input.value.replace(invalidChars,"");
            }
        }

        function expand(info, creation_menu, custom)
        {
            var expanded_menu = expanded_menus[event.target.id];
            if (!(expanded_menus[event.target.id]))
            {
                for (let i=0; i<info.length; i++)
                {
                    const property_unit = document.createElement("div")
                    property_unit.style = "background-color: inherit; display: inline-block; line-height: 0px; margin-right: 1%; vertical-align: top;";

                    const label = document.createElement(info[i][2][0]);
                    label.innerHTML = info[i][0];
                    label.id = `${info[i][0]}_${info[i][1]}`;
                    label.style = "background-color: inherit;";
                    property_unit.append(label);

                    if (info[i][2][1] == "textarea")
                    {
                        const edit = document.createElement(info[i][2][1]);
                        edit.cols = 30;
                        edit.rows = 1;
                        edit.id = `${info[i][0]}_${info[i][1]}`;
                        edit.maxLength = 25;
                        edit.innerText = info[i][1];

                        if (info[i][0] == "ID")
                        {
                            edit.onkeyup = function(){validate_numeric_input(this)};
                            edit.maxLength = 3;
                        }

                        property_unit.append(edit);
                    }
                    else if (info[i][2][1] == "select")
                    {
                        const edit = document.createElement(info[i][2][1]);
                        const possible_options = ["open", "closed", "locked"]
                        const selected_index = possible_options.indexOf(info[i][1]);
                        possible_options.splice(selected_index, 1);

                        edit.innerHTML = `<option value=${info[i][1]} selected>${info[i][1]}</option>
                                        <option value='${possible_options[0]}'>${possible_options[0]}</option>
                                        <option value='${possible_options[1]}'>${possible_options[1]}</option>`;
                        edit.id = `${info[i][0]}_${info[i][1]}`;
                        property_unit.append(edit);
                    }
                    event.target.parentNode.querySelector('.property_container').append(property_unit);
                }

                if (custom != null)
                {
                    insert_html(custom, event.target.parentNode.querySelector('.property_container'));
                }

                if (creation_menu == true)
                {
                    const submit_button = document.createElement("button");
                    submit_button.innerHTML = "Submit";
                    submit_button.style = "background-color: inherit; display: block;";

                    if (!custom)
                    {
                        submit_button.onclick = function(){submit_attatchment('.bulletin_edit_interface')};
                    }
                    else
                    {
                        submit_button.onclick = function(){submit_attatchment('.role_edit_interface')}
                    }

                    event.target.parentNode.querySelector('.property_container').append(submit_button);
                }
            }
            else if (expanded_menus[event.target.id])
            {
                var preserved_properties = event.target.parentNode.querySelector('.property_container').querySelectorAll("div");
                for (let i=0; i<info.length; i++)
                {
                    info[i][1] = preserved_properties[i].querySelector("textarea, select").value;
                }

                const radios = [];
                for (let i=0; i<preserved_properties.length; i++)
                {
                    if (preserved_properties[i].querySelector("input"))
                    {
                        let inputs = preserved_properties[i].querySelectorAll("input");
                        for (let i=0; i<inputs.length; i++)
                        {
                            let search_input = inputs[i].outerHTML;
                            search_input = search_input.replaceAll("\"", "'");
                            search_input = search_input.replaceAll("=''", "");
                            let replacement_input;
                            
                            if (!(inputs[i].checked))
                            {
                                replacement_input = search_input.replaceAll(" checked", "");
                            }
                            else if (inputs[i].checked)
                            {
                                if (search_input.search("checked") == -1)
                                {
                                    var index =  search_input.lastIndexOf('>');
                                    replacement_input = search_input.substr(0, index) + " checked" + search_input.substr(index);
                                }
                                else if (search_input.search("checked") != -1)
                                {
                                    replacement_input = search_input;
                                }    
                            }
                            radios.push([search_input, replacement_input]);
                        }
                    }
                }

                for (let i=0; i<radios.length; i++)
                {
                    custom = custom.replace(radios[i][0], radios[i][1]);
                }
                
                event.target.onclick = function(){expand(info, creation_menu, custom)}
            }
            expanded_menus[event.target.id] = collapse_check(event.target.parentNode.querySelector('.property_container'), expanded_menu);
        }
    </script>

    <body>
        <div class="name">
            <h3>Name</h3>
            <textarea rows="1" cols="85" maxlength="50" id="group_name" name="name"><?php echo $group->name?></textarea><br>
            <small><small><p>character limit: 50</p></small></small>
        </div><hr>

        <div class="description">
            <h3>Description</h3>
            <textarea rows="10" cols="100" maxlength="2000" id="group_description" name="description"><?php echo $group->description?></textarea><br>
            <small><small><p>character limit: 2000</p></small></small>
        </div><hr>

        <div class="emblem">
            <h3>Emblem</h3>
            <input type="file" id="emblem" name="emblem" accept="image/*" required>

            <p><b>Current Emblem:</b></p>
            <img style="border: 1px solid white; padding: 1px 1px 1px 1px;" src=<?php echo $group->emblem?> height=200 width=200>
            <small><small><p>upload limit: 5MB</p></small></small>
        </div><hr>

        <?php
            if (!authenticate_group_permission($group, $role, $_COOKIE['user_id'], "change_bulletin_settings"))
            {
                goto end_of_bulletins;
            }
        ?>

        <div class="bulletins">
            <h3>Bulletins</h3>
            <?php
                echo "<div class=\"bulletin_edit_interface\">";
                foreach ($group->bulletins as $bulletin_identifier => $bulletin_info)
                {
                    echo "<div style=\"background-color: #161616ff; border: 2px solid white; padding: 2px;\">
                            <b style=\"background-color: inherit; display: inline;\"><big style=\"background-color: inherit; display: inline;\"><p style=\"background-color: inherit; display: inline;\" class=\"bulletin_label\">{$bulletin_identifier}</p></big></b>
                            <a href=\"#!\" id=\"{$bulletin_identifier}\" onclick=\"expand([['Name', '{$bulletin_identifier}', ['h4', 'textarea']], ['ID', '{$bulletin_info->id}', ['h4', 'textarea']], ['Status', '{$bulletin_info->status}', ['h4', 'select']]])\" style=\"background-color: inherit; display: inline;\">Expand</a>
                            <button style=\"background-color: inherit; display: inline;\" onclick=\"delete_attatchment()\">Delete</button>
                            <div class=\"property_container\"></div>
                          </div>";
                }
                echo "</div>";
            ?><br>
            <button style="background-color: #2c2c2cff" onclick="display_creation_menu()">Create New Bulletin</button>
        </div>
        <small><small><p>You can make a maximum of 256 bulletins. ID's for both roles and bulletins must be capped from 0 - 255 and must be unique. Walls cannot have the same names.</p></small></small><hr>

        <?php
            end_of_bulletins:
        ?>

        <?php
            if (!authenticate_group_permission($group, $role, $_COOKIE['user_id'], "change_role_settings"))
            {
                goto end_of_roles;
            }
        ?>

        <div class="roles">
            <h3>Roles</h3>
            <?php
                $insert_html_starter = "<br><div id=\\'bulletin_accessibility_by_role\\' style=\\'background-color: inherit; line-height: 0px; display: inline-block; margin-right: 10%; margin-top: 20px; vertical-align: top;\\'><b style=\\'background-color: inherit; line-height: 0px;\\'><p style=\\'background-color: inherit; line-height: 0px;\\'>Permitted Bulletins</p></b>";
                $insert_html = array();

                foreach ($group->roles as $role_name => $role_info)
                {
                    $insert_html[$role_name] = $insert_html_starter;
                }

                function checked($status)
                {
                    if ($status == true)
                    {
                        return " checked";
                    }
                    return;
                }

                foreach ($group->roles as $role_name => $role_info)
                {
                    foreach ($group->bulletins as $bulletin_identifier => $bulletin_info)
                    {
                        $bulletin_accessible = checked(in_array($bulletin_identifier, $role_info->accessible_bulletins));
                        $bulletin_not_accessible = checked(!in_array($bulletin_identifier, $role_info->accessible_bulletins));

                        $insert_html[$role_name] = $insert_html[$role_name]
                        . "<b style=\\'background-color: inherit; line-height: 0px;\\'>"
                        . "<p style=\\'background-color: inherit; display: inline-block; line-height: 0px;\\'>{$bulletin_identifier}:</p></b>"
                        . "<label style=\\'background-color: inherit;\\' for=\\'y_{$bulletin_identifier}_{$role_name}\\'> Permitted</label>"
                        . "<input style=\\'background-color: inherit; display: inline-block;\\' type=\\'radio\\' id=\\'y_{$bulletin_identifier}_{$role_name}\\' name=\\'{$bulletin_identifier}{$role_name}\\' value=\\'Y_Bulletin\\'{$bulletin_accessible}>"
                        . "<label style=\\'background-color: inherit;\\' for=\\'n_{$bulletin_identifier}_{$role_name}\\'> Not Permitted</label>"
                        . "<input style=\\'background-color: inherit; display: inline-block;\\' type=\\'radio\\' id=\\'n_{$bulletin_identifier}_{$role_name}\\' name=\\'{$bulletin_identifier}{$role_name}\\' value=\\'N_Bulletin\'{$bulletin_not_accessible}><br>";
                    }

                    $insert_html[$role_name] = $insert_html[$role_name]
                    . "</div><div id=\\'role_permissions\\' style=\\'background-color: inherit; line-height: 0px; display: inline-block; margin-right: 10%; margin-top: 20px; vertical-align: top;\\'><b style=\\'background-color: inherit; line-height: 0px;\\'><p style=\\'background-color: inherit; line-height: 0px;\\'>Permissions</p></b>";
                }

                foreach ($group->roles as $role_name => $role_info)
                {
                    foreach ($role_info->permissions as $permission_name => $permission_status)
                    {
                        $new_permission_name = str_replace('_', ' ', $permission_name);
                        $new_permission_name = ucwords($new_permission_name);
                        $permission_name = str_replace('_', '-', $permission_name);

                        $permission_granted = checked($permission_status);
                        $permission_not_granted = checked(!$permission_status);

                        $insert_html[$role_name] = $insert_html[$role_name]
                        . "<b style=\\'background-color: inherit; line-height: 0px;\\'>"
                        . "<p style=\\'background-color: inherit; display: inline-block; line-height: 0px;\\'>{$new_permission_name}:</p></b>"
                        . "<label style=\\'background-color: inherit;\\' for=\\'y_{$permission_name}_{$role_name}\\'> Permitted</label>"
                        . "<input style=\\'background-color: inherit; display: inline-block;\\' type=\\'radio\\' id=\\'y_{$permission_name}_{$role_name}\\' name=\\'{$permission_name}{$role_name}\\' value=\\'Y_Perms\\'{$permission_granted}>"
                        . "<label style=\\'background-color: inherit;\\' for=\\'n_{$permission_name}_{$role_name}\\'> Not Permitted</label>"
                        . "<input style=\\'background-color: inherit; display: inline-block;\\' type=\\'radio\\' id=\\'n_{$permission_name}_{$role_name}\\' name=\\'{$permission_name}{$role_name}\\' value=\\'N_Perms\\'{$permission_not_granted}><br>";
                    }

                    $insert_html[$role_name] = $insert_html[$role_name]
                    . "</div>";

                    $default_status;
                    if (array_search($role_name, $group->default_roles) !== false)
                    {
                        $default_status = true;
                    }
                    else
                    {
                        $default_status = false;
                    }

                    $default = checked($default_status);
                    $insert_html[$role_name] = $insert_html[$role_name]
                    . "<div id=\\'default_role\\' style=\\'background-color: inherit; line-height: 0px; margin-top: 20px;\\'><b style=\\'background-color: inherit; line-height: 0px;\\'><p style=\\'background-color: inherit; display: inline-block; line-height: 0px;\\'>Default:</p></b>";

                    if ($role_name != "All")
                    {
                       $insert_html[$role_name] = $insert_html[$role_name] . "<input style=\\'background-color: inherit; display: inline-block; margin-left: 5px;\\' type=\\'checkbox\\' id=\\'Y_{$role_name}_default\\' name=\\'default{$role_name}\\' value=\\'Y_Default\\'{$default}>";
                    }
                    else
                    {
                        $insert_html[$role_name] = $insert_html[$role_name] . "<input style=\\'background-color: inherit; display: inline-block; margin-left: 5px;\\' type=\\'checkbox\\' id=\\'Y_{$role_name}_default\\' name=\\'default{$role_name}\\' value=\\'Y_Default\\' disabled checked>";
                    }

                    $insert_html[$role_name] = $insert_html[$role_name] . "</div>";
                }

                echo "<div class=\"role_edit_interface\">";
                foreach ($group->roles as $role_identifier => $role_info)
                {
                    echo "<div style=\"background-color: #161616ff; border: 2px solid white; padding: 2px;\">
                            <b style=\"background-color: inherit; display: inline;\"><big style=\"background-color: inherit; display: inline;\"><p style=\"background-color: inherit; display: inline;\" class=\"bulletin_label\">{$role_identifier}</p></big></b>
                            <a href=\"#!\" id=\"{$role_identifier}\" onclick=\"expand([['Name', '{$role_identifier}', ['h4', 'textarea']], ['ID', '{$role_info->id}', ['h4', 'textarea']]], false, '{$insert_html[$role_identifier]}')\" style=\"background-color: inherit; display: inline;\">Expand</a>";

                    if ($role_identifier != "All")
                    {
                        echo "<p style=\"background-color: inherit; display: inline;\"> </p><button style=\"background-color: inherit; display: inline;\" onclick=\"delete_attatchment()\">Delete</button>";
                    }

                    echo "<div class=\"property_container\"></div>
                          </div>";
                }
                echo "</div>";

                $creation_menu_custom = str_replace("All", "Creation_Menu", $insert_html['All']);
                $creation_menu_custom = str_replace(" disabled checked", "", $creation_menu_custom);
                echo "<br><button style=\"background-color: #2c2c2cff\" onclick=\"display_creation_menu(true, '{$creation_menu_custom}')\">Create New Role</button>";
            ?>
        </div>
        <small><small><p>You can make a maximum of 256 Roles. ID's for both roles and bulletins must be capped from 0 - 255 and must be unique, the lower the ID the higher "rank" a role holds, 'All' should always have the ID 255, and the most important role should always have the ID 0. Not doing this will cause unexpected behavior. Roles cannot have the same names.</p></small></small><hr>

        <?php
            end_of_roles:
        ?>

        <div class="visibility">
            <h3>Visibility</h3>
            <select id="visibility">
                <?php
                    $possible_publicity_configurations = array('private', 'public', 'request', 'locked');
                    unset($possible_publicity_configurations[array_search($group->publicity, $possible_publicity_configurations)]);
                    $possible_publicity_configurations = array_values($possible_publicity_configurations);
                ?>

                <option value="<?php echo $group->publicity?>" selected><?php echo ucfirst($group->publicity)?></option>
                <option value="<?php echo $possible_publicity_configurations[0]?>"><?php echo ucfirst($possible_publicity_configurations[0])?></option>
                <option value="<?php echo $possible_publicity_configurations[1]?>"><?php echo ucfirst($possible_publicity_configurations[1])?></option>
                <option value="<?php echo $possible_publicity_configurations[2]?>"><?php echo ucfirst($possible_publicity_configurations[2])?></option>
            </select>
            <small><small><p>Request means: It can be searched and viewed like a public group, but you cannot immediately "join" it. You need to request to join, then the owner or anyone with a role that has Group Settings Permissions can approve them.</p></small></small><hr>
        </div>

        <button id="save_changes" style="background-color: #2c2c2cff" onclick="save()">Save</button>
        <p id="error_signal"></p>

        <?php
            if (authenticate_group_permission($group, $role, $_COOKIE['user_id'], "delete_group"))
            {
                echo "<hr><button id=\"delete_group\" style=\"background-color: #2c2c2cff\" onclick=\"delete_group()\">Delete Group</button>";
            }
        ?>

        <form class="invisible_form" id="group_settings_info" method="POST" action="/groups/group/group_settings.php">
            <input type="hidden" name="role" value=<?php echo $role?>> 
            <input type="hidden" name="group_id" value="<?php echo $_POST['group_id']?>"> 
        </form>
    </body>
</html>