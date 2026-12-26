<?php
    set_include_path('../../../../include');
    require 'require_all.php';
    require_all('../../../../include');

    verify_account_status("Location: ../../../../error/undefined_required_parameters.php");
    verify_account_and_account_ownership("../../../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../../../user/user_functions/execute_logout.php?reason=1");

    $group = json_decode(file_get_contents("../../../../storage/server/groups/{$_POST['group_id']}.json"));
    $role = $_POST['role'];

    if ($group->publicity != "request")
    {
        die();
    }

    if (authenticate_group_permission($group, $role, $_COOKIE['user_id'], "handle_join_requests"))
    {
        goto non_admin;
    }

    authenticate_group_admin($group, $role, $_COOKIE['user_id']);
    non_admin:

    function remove_from_queue($id, $queue)
    {
        unset($queue[array_search($id, $queue)]);
        $queue = array_values($queue);
        return $queue;
    }

    switch ($_POST['action'])
    {
        case "accept":
            for ($i=0; $i<count($group->default_roles); $i++)
            {
                $default_role = $group->default_roles[$i];
                array_push($group->roles->$default_role->members, (int) $_POST['accepted_id']);
            }
            $group->join_request_queue = remove_from_queue($_POST['accepted_id'], $group->join_request_queue);

            $user_file = json_decode(file_get_contents("../../../../storage/users/account_database/{$_POST['accepted_id']}.json"), true);
            array_push($user_file['groups'], (int) $_POST['group_id']);  
            file_put_contents("../../../../storage/users/account_database/{$_POST['accepted_id']}.json", json_encode($user_file));
            break;
        case "deny":
            $group->join_request_queue = remove_from_queue($_POST['denied_id'], $group->join_request_queue);
            break;
    }
    file_put_contents("../../../../storage/server/groups/{$_POST['group_id']}.json", json_encode($group));
?>