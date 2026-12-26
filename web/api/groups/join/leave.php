<?php
    set_include_path('../../../../include');
    require 'require_all.php';
    require_all('../../../../include');

    verify_account_status("Location: ../../../../error/undefined_required_parameters.php");
    verify_account_and_account_ownership("../../../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../../../user/user_functions/execute_logout.php?reason=1");

    $group = json_decode(file_get_contents("../../../../storage/server/groups/{$_POST['group_id']}.json"));
    $role = $_POST['role'];

    authenticate_group_member($group, $role, $_COOKIE['user_id']);
    
    $role = json_decode($role, true);
    for ($i=0; $i<count($role); $i++)
    {
        $selected_role = $role[$i];
        unset($group->roles->$selected_role->members[array_search($_COOKIE['user_id'], $group->roles->$selected_role->members)]);
        $group->roles->$selected_role->members = array_values($group->roles->$selected_role->members);
    }
    file_put_contents("../../../../storage/server/groups/{$_POST['group_id']}.json", json_encode($group));

    $user_file = json_decode(file_get_contents("../../../../storage/users/account_database/{$_COOKIE['user_id']}.json"), true);
    unset($user_file['groups'][array_search((int) $_POST['group_id'], $user_file['groups'])]);
    $user_file['groups'] = array_values($user_file['groups']);
    file_put_contents("../../../../storage/users/account_database/{$_COOKIE['user_id']}.json", json_encode($user_file));
?>