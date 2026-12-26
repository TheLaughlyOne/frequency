<?php
    set_include_path('../../../include');
    require 'require_all.php';
    require_all('../../../include');

    verify_account_status("Location: ../../../error/undefined_required_parameters.php");
    verify_account_and_account_ownership("../../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../../../user/user_functions/execute_logout.php?reason=1");

    error_reporting(E_ERROR | E_PARSE);
    $group = json_decode(file_get_contents("../../../storage/server/groups/{$_POST['group_id']}.json"));

    if (!isset($group))
    {
        die();
    }

    function rename_emblem($filename, $new_name)
    {
        $info = pathinfo($filename);
        return $info['dirname']
        . "/"
        . $new_name;
    }
    $role = $_POST['role'];

    authenticate_group_admin($group, $role, $_COOKIE['user_id']);
    if (isset($_POST['deletion']) && authenticate_group_permission($group, $role, $_COOKIE['user_id'], "delete_group"))
    {
        file_put_contents($group->emblem, '');
        file_put_contents("../../../storage/server/groups/{$_POST['group_id']}.json", '');
        rename($group->emblem, rename_emblem($group->emblem, "DELETED_{$_POST['group_id']}"));
        rename("../../../storage/server/groups/{$_POST['group_id']}.json", "../../../storage/server/groups/DELETED_{$_POST['group_id']}");

        if ($group->publicity == "public")
        {
            $queue = json_decode(file_get_contents("../../../storage/server/group_queue/queue.json"), true);
            unset($queue[array_search($group->id, $queue)]);
            $queue = array_values($queue);
            file_put_contents("../../../storage/server/group_queue/queue.json", json_encode($queue));
        }
        die();
    }

    $bulletins = json_decode($_POST['bulletins']);
    $roles = json_decode($_POST['roles']);

    $group->name = $_POST['group_name'];
    $group->description = $_POST['group_description'];

    $MAX_GROUP_NAME_LENGTH = 50;
    $MAX_DESCRIPTION_LENGTH = 2000;
    if (strlen($group->name) > $MAX_GROUP_NAME_LENGTH || strlen($group->name) <= 0)
    {
        echo "Error: Your name is too long or empty.";
        die();
    }
    else if (strlen($group->description) > $MAX_DESCRIPTION_LENGTH || strlen($group->description) <= 0)
    {
        echo "Error: Your description is too long or empty.";
        die();
    }

    if (isset($_FILES['group_emblem']))
    {
        $MAMIMUM_IMAGE_SIZE_IN_BYTES = 5000000;
        if (filesize($_FILES['group_emblem']['tmp_name']) < $MAMIMUM_IMAGE_SIZE_IN_BYTES && (exif_imagetype($_FILES['group_emblem']['tmp_name']) !== false && exif_imagetype($_FILES['group_emblem']['tmp_name']) > 1))
        {
            $original_emblem_hash = sha1_file($group->emblem);
            $new_emblem_hash = sha1_file($_FILES['group_emblem']['tmp_name']);

            if ($original_emblem_hash == $new_emblem_hash){}
            else
            {
                $target_dir = '../../content/uploads/emblem/';
                $image_id = substr(basename($group->emblem), 0, 1);
                unlink($group->emblem);

                $target_file = $target_dir . "{$image_id}" . basename($_FILES['group_emblem']['name']);
                $upload_OK = 1;
                move_uploaded_file($_FILES['group_emblem']['tmp_name'], $target_file);
                
                $group->emblem = $target_file;
            }
        }
    }

    $MAX_CUSTOMIZABLE_LENGTH = 25;
    $MAX_CUSTOMIZABLES = 256;

    $complex_customizables = array($bulletins, $roles);
    for ($i=0; $i<count($complex_customizables); $i++)
    {
        if (count(array_values(convert_complex_object_to_array($complex_customizables[$i]))) === 0)
        {
            continue;
        }

        $IDs = array();
        if (count(array_values(convert_complex_object_to_array($complex_customizables[$i]))) > $MAX_CUSTOMIZABLES)
        {
            echo "Error: You have either more than 256 roles or 256 bulletins.";
            die();
        }

        if (count(array_values(convert_complex_object_to_array($complex_customizables[1]))) > 0)
        {
            if (!property_exists($complex_customizables[1], "All"))
            {
                $complex_customizables->All = $group->roles->All;
            }
        }

        foreach ($complex_customizables[$i] as $customizable => $properties)
        {
            $properties->id = (int) $properties->id;
            if ($i == 1 && $customizable == "All")
            {
                if ($properties->id !== 255)
                {
                    $properties->id = 255;
                }
            }

            if (array_search($properties->id, $IDs) !== false)
            {
                echo "Error: Your roles/bulletins repeat IDs.";
                die();
            }

            array_push($IDs, $properties->id);
            if (strlen($properties->name) > $MAX_CUSTOMIZABLE_LENGTH || strlen($properties->name) <= 0)
            {
                echo "Error: You have a name for a role/bulletin which is too long or empty.";
                die();
            }
            else if ($properties->id > 255 || $properties->id < 0)
            {
                echo "Error: You have inputted an invalid ID, either greater than 255 or negative.";
                die();
            }

            if ($i == 0)
            {
                $properties->posts = $group->bulletins->$customizable->posts;   
                if (isset($group->bulletins->$customizable->pinned_posts))
                {
                    $properties->pinned_posts = $group->bulletins->$customizable->pinned_posts;
                }

                if (!isset($properties->posts) && count(array_values(convert_complex_object_to_array($complex_customizables[1]))) > 0)
                {
                    $properties->posts = array();
                    foreach ($complex_customizables[1] as $role_name => $role_properties)
                    {
                        array_push($role_properties->accessible_bulletins, $properties->name);
                    }
                }
                else if (!isset($properties->posts) && count(array_values(convert_complex_object_to_array($complex_customizables[1]))) === 0)
                {
                    $properties->posts = array();
                    foreach ($group->roles as $role_name => $role_properties)
                    {
                        array_push($role_properties->accessible_bulletins, $properties->name);
                    }
                }
            }
            else if($i == 1)
            {
                $properties->members = $group->roles->$customizable->members;
                if (!isset($properties->members))
                {
                    $properties->members = array();
                }
            }
        }
    }

    if (!authenticate_group_permission($group, $role, $_COOKIE['user_id'], "change_bulletin_settings"))
    {
        goto end_of_bulletins;
    }

    if (count(array_values(convert_complex_object_to_array($bulletins))) > 0)
    {
        $group->bulletins = $bulletins;
    }
    end_of_bulletins:

    if (!authenticate_group_permission($group, $role, $_COOKIE['user_id'], "change_role_settings"))
    {
        goto end_of_roles;
    }

    if (count(array_values(convert_complex_object_to_array($roles))) > 0)
    {
        $group->roles = $roles;
    }
    end_of_roles:

    $group->publicity = $_POST['publicity'];
    $group->default_roles = json_decode($_POST['default_roles']);
    file_put_contents("../../../storage/server/groups/{$_POST['group_id']}.json", json_encode($group));

    $group_queue = json_decode(file_get_contents("../../../storage/server/group_queue/queue.json"), true);
    $group_id = $group->id;

    if ($group->publicity == "public" && array_search($group_id, $group_queue) === false)
    {
        array_unshift($group_queue, $group_id);
        file_put_contents("../../../storage/server/group_queue/queue.json", json_encode($group_queue));
    }
    else if ($group->publicity != "public" && array_search($group_id, $group_queue) !== false)
    {
        unset($group_queue[array_search($group_id, $group_queue)]);
        $group_queue = array_values($group_queue);
        file_put_contents("../../../storage/server/group_queue/queue.json", json_encode($group_queue));
    }
?>