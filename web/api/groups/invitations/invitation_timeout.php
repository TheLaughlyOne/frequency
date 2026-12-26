<?php
    ignore_user_abort(true);
    $authentication_file = json_decode(file_get_contents("../../../../storage/server/tokens/authentication_token.json"), true);
    $token = $authentication_file['authentication_token'];
    
    if ($token != $_POST['authenticate'])
    {
        die();
    }

    $group = json_decode(file_get_contents("../../../../storage/server/groups/{$_POST['group_id']}.json"));
    sleep($_POST['expiry']);

    $invite_location = array_search($_POST['invite'], $group->invites);
    unset($group->invites[$invite_location]);
    $group->invites = array_values($group->invites);
    
    file_put_contents("../../../../storage/server/groups/{$_POST['group_id']}.json", json_encode($group));
?>