<?php
    set_include_path('../../../../include');
    require 'require_all.php';
    require_all('../../../../include');

    verify_account_status("Location: ../../../../error/undefined_required_parameters.php");
    verify_account_and_account_ownership("../../../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../../../../user/user_functions/execute_logout.php?reason=1");

    $group = json_decode(file_get_contents("../../../../storage/server/groups/{$_POST['group_id']}.json"));
    $role = $_POST['role'];

    $username_userfile_database = json_decode(file_get_contents("../../../../storage/users/user_conversion_tables/username_to_userfile_database.json"), true);
    $kicked_file = json_decode(file_get_contents("../../../" . $username_userfile_database[strtoupper($_POST['kicked'])]), true);
    $_POST['kicked'] = $kicked_file['id'];

    if (authenticate_group_permission($group, $role, $_COOKIE['user_id'], "edit_member_roles"))
    {
        goto non_admin;
    }

    authenticate_group_admin($group, $role, $_COOKIE['user_id']);
    non_admin:

    $respective_ranks = compare_rank(json_decode($role, true), get_member_roles($group, $_POST['kicked']), $_COOKIE['user_id'], $_POST['kicked'], $group);
    $OWNER_CONSTANT = 0;
    if ($respective_ranks['initiator'] >= $respective_ranks['compared'] && $respective_ranks['initiator'] !== $OWNER_CONSTANT)
    {
        redirect("Location: ../../../error/unauthorized.php");
    }

    $group_roles = $group->roles;
    foreach ($group_roles as $role_name => $role_info)
    {
        $role_members = $role_info->members;
        if (array_search($_POST['kicked'], $role_members) === false)
        {
            continue;
        }

        unset($role_members[array_search($_POST['kicked'], $role_members)]);
        $role_members = array_values($role_members);
        $role_info->members = $role_members;
    }
    $group->roles = $group_roles;
    file_put_contents("../../../../storage/server/groups/{$_POST['group_id']}.json", json_encode($group));

    $user_file = json_decode(file_get_contents("../../../../storage/users/account_database/{$_POST['kicked']}.json"), true);
    unset($user_file['groups'][array_search((int) $_POST['group_id'], $user_file['groups'])]);
    $user_file['groups'] = array_values($user_file['groups']);    
    file_put_contents("../../../../storage/users/account_database/{$_POST['kicked']}.json", json_encode($user_file));
?>