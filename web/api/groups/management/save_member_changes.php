<?php
    set_include_path('../../../../include');
    require 'require_all.php';
    require_all('../../../../include');

    verify_account_status("Location: ../../../../error/undefined_required_parameters.php");
    verify_account_and_account_ownership("../../../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../../../../user/user_functions/execute_logout.php?reason=1");

    $group = json_decode(file_get_contents("../../../../storage/server/groups/{$_POST['group_id']}.json"));
    $role = $_POST['role'];

    if (authenticate_group_permission($group, $role, $_COOKIE['user_id'], "edit_member_roles"))
    {
        goto non_admin;
    }

    authenticate_group_admin($group, $role, $_COOKIE['user_id']);
    non_admin:

    $changed_members = json_decode($_POST['changed_members'], true);
    foreach ($changed_members as $member_id => $member_roles)
    {
        $member_id = (int) $member_id;
        $respective_ranks = compare_rank(json_decode($role, true), get_member_roles($group, $member_id), $_COOKIE['user_id'], $member_id, $group);
        $OWNER_CONSTANT = 0;
        
        if ($respective_ranks['initiator'] >= $respective_ranks['compared'] && $respective_ranks['initiator'] !== $OWNER_CONSTANT)
        {
            redirect("Location: ../../../error/unauthorized.php");
        }

        foreach ($group->roles as $role_name => $role_info)
        {
            $role_members = $role_info->members;
            if (array_search($member_id, $role_members) === false)
            {
                continue;
            }

            unset($role_members[array_search($member_id, $role_members)]);
            $role_members = array_values($role_members);
            $role_info->members = $role_members;
        }
    }

    foreach ($changed_members as $member_id => $member_roles)
    {
        $member_id = (int) $member_id;
        for ($i=0; $i<count($member_roles); $i++)
        {
            $role = $member_roles[$i];
            array_push($group->roles->$role->members, $member_id);
        }
    }
    file_put_contents("../../../../storage/server/groups/{$_POST['group_id']}.json", json_encode($group));
?>