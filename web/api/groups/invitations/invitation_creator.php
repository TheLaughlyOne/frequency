<?php
    set_include_path('../../../../include');
    require 'require_all.php';
    require_all('../../../../include');

    verify_account_status("Location: ../../../../error/undefined_required_parameters.php");
    verify_account_and_account_ownership("../../../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../../../../user/user_functions/execute_logout.php?reason=1");

    $group = json_decode(file_get_contents("../../../../storage/server/groups/{$_POST['group_id']}.json"));
    $role = $_POST['role'];

    authenticate_group_member($group, $role, $_COOKIE['user_id']);
    $invite_length = 9;
    $invite = null;

    for ($i=0; $i<$invite_length; $i++)
    {
        $invite .= random_int(0, 9);
    }
    $invite = (int) $invite;
    array_push($group->invites, $invite);
    file_put_contents("../../../../storage/server/groups/{$_POST['group_id']}.json", json_encode($group));

    $url = 'http://localhost:8080/api/groups/invitations/invitation_timeout.php';
    $data = array();

    $authentication_file = json_decode(file_get_contents('../../../../storage/server/tokens/authentication_token.json'), true);
    $token = $authentication_file['authentication_token'];

    $EXPIRY_TIME_SECONDS = 900;
    $data['authenticate'] = $token;
    $data['expiry'] = $EXPIRY_TIME_SECONDS;
    $data['group_id'] = $_POST['group_id'];
    $data['invite'] = $invite;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, 1);
    curl_setopt($ch, CURLOPT_NOSIGNAL, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT_MS, 1);  
    curl_exec($ch);

    $invite_url = $_POST['initializer'] . "&invite={$invite}";
    echo $invite_url;
?>