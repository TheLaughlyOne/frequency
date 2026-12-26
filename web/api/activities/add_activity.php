<?php
    set_include_path('../../../include');
    require 'require_all.php';
    require_all('../../../include');

    # essentially just verify_account_status() but the values are different, and it's not wrapped in a function
    if (!isset($_POST['user_cookies']['user_id']) || !isset($_POST['user_cookies']['session_id']) || !isset($_POST['user_cookies']['logged_in']))
    {
        die();
    }
    elseif (!isset($_POST['activity']))
    {
        die();
    }
    verify_account_and_account_ownership("../../../storage/users/account_database/", $_POST['user_cookies']['user_id'], null, $_POST['user_cookies']['session_id']);

    $authentication_file = json_decode(file_get_contents('../../../storage/server/tokens/authentication_token.json'), true);
    $token = $authentication_file['authentication_token'];
    if ($token != $_POST['authenticate'])
    {
        die();
    }

    $page_file_path = "../../../storage/users/pages_database/{$_POST['user_cookies']['user_id']}.json";
    $page_file = json_decode(file_get_contents($page_file_path), true);

    date_default_timezone_set('UTC');
    $id = count($page_file['activity']);
    $page_file['activity'] = array($_POST['type'] . ' ' . date("Y-m-d") . ": {$id}" => $_POST['activity']) + $page_file['activity'];

    $updated_page_file = json_encode($page_file);
    file_put_contents($page_file_path, $updated_page_file);
?>