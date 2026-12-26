<?php
    set_include_path('../../../include');
    require 'require_all.php';
    require_all('../../../include');

    verify_account_status("Location: ../../../error/undefined_required_parameters.php");
    verify_account_and_account_ownership("../../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../../../user/user_functions/execute_logout.php?reason=1");

    $MAMIMUM_IMAGE_SIZE_IN_BYTES = 5000000;
    if (filesize($_FILES['group_emblem']['tmp_name']) > $MAMIMUM_IMAGE_SIZE_IN_BYTES || (exif_imagetype($_FILES['group_emblem']['tmp_name']) === false || exif_imagetype($_FILES['group_emblem']['tmp_name']) < 1))
    {
        die();
    }

    $target_dir = '../../content/uploads/emblem/';
    $image_id = count_directory_files($target_dir);

    $target_file = $target_dir . "{$image_id}" . str_replace(" ", "", basename($_FILES['group_emblem']['name']));
    $upload_OK = 1;
    move_uploaded_file($_FILES['group_emblem']['tmp_name'], $target_file);

    set_include_path('../../../storage/classes/groups');
    require 'group.php';
    require 'bulletin.php';
    require 'role.php';
    require 'permissions.php';

    $group_id = count_directory_files("../../../storage/server/groups/");
    $group = new group
    (
        $_POST['group_name'], 
        $_POST['group_description'], 
        $target_file, 
        array(
            "Wall" => new bulletin("Wall", 0, array(), "open")
        ),
        array(
            "Owner" => new role("Owner", 0, array(intval($_COOKIE['user_id'])), array(), new permissions(true, true, true, true, true, true, true, true)),
            "Admin" => new role("Admin", 1, array(), array(), new permissions(true, true, true, false, true, true, true, false)),
            "Guest" => new role("Guest", 2, array(), array(), new permissions(false, false, false, false, false, false, false, false)),
            "All" => new role("All", 255, array(intval($_COOKIE['user_id'])), array(), new permissions(false, false, false, false, false, false, false, false))
        ),
        "private",
        array(),
        array("All"),
        array(),
        $group_id
    );

    $MAX_GROUP_NAME_LENGTH = 50;
    $MAX_DESCRIPTION_LENGTH = 2000;
    if (strlen($group->name) > $MAX_GROUP_NAME_LENGTH)
    {
        die();
    }
    else if (strlen($group->description) > $MAX_DESCRIPTION_LENGTH)
    {
        die();
    }

    foreach($group->roles as $role_identifier => $role_info)
    {
        foreach($group->bulletins as $bulletin_key => $bulletin_info)
        {
            array_push($role_info->accessible_bulletins, $bulletin_key);
        }
    }
    
    $formatted_group = json_encode($group);
    file_put_contents("../../../storage/server/groups/{$group_id}.json", $formatted_group);

    $user_file = json_decode(file_get_contents("../../../storage/users/account_database/{$_COOKIE['user_id']}.json"), true);
    array_push($user_file['groups'], $group_id);
    file_put_contents("../../../storage/users/account_database/{$_COOKIE['user_id']}.json", json_encode($user_file));

    echo $group_id;
?>