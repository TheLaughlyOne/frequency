<?php
    set_include_path('../../../../include');
    require 'require_all.php';
    require_all('../../../../include');

    verify_account_status("Location: ../../../../error/undefined_required_parameters.php");
    verify_account_and_account_ownership("../../../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../../../user/user_functions/execute_logout.php?reason=1");

    $group = json_decode(file_get_contents("../../../../storage/server/groups/{$_POST['group_id']}.json"));
    if ($group->publicity != "public")
    {
        die();
    }

    $all_member_ids = $group->roles->All->members;
    if (array_search($_COOKIE['user_id'], $all_member_ids) !== false)
    {
        die();
    }

    for ($i=0; $i<count($group->default_roles); $i++)
    {
        $default_role = $group->default_roles[$i];
        array_push($group->roles->$default_role->members, (int) $_COOKIE['user_id']);
    }
    file_put_contents("../../../../storage/server/groups/{$_POST['group_id']}.json", json_encode($group));

    $user_file = json_decode(file_get_contents("../../../../storage/users/account_database/{$_COOKIE['user_id']}.json"), true);
    array_push($user_file['groups'], (int) $_POST['group_id']);
    file_put_contents("../../../../storage/users/account_database/{$_COOKIE['user_id']}.json", json_encode($user_file));
?>