<?php
    set_include_path('../../../../include');
    require 'require_all.php';
    require_all('../../../../include');

    verify_account_status("Location: ../../../../error/undefined_required_parameters.php");
    verify_account_and_account_ownership("../../../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../../../user/user_functions/execute_logout.php?reason=1");

    $user_file = json_decode(file_get_contents("../../../../storage/users/account_database/{$_COOKIE['user_id']}.json"), true);

    if (array_search((int) $_GET['group_id'], $user_file['groups']) === false)
    {
        die();
    }

    unset($user_file['groups'][array_search((int) $_GET['group_id'], $user_file['groups'])]);
    $user_file['groups'] = array_values($user_file['groups']);

    file_put_contents("../../../../storage/users/account_database/{$_COOKIE['user_id']}.json", json_encode($user_file));
    redirect("Location: ../../../groups/search.php");
?>