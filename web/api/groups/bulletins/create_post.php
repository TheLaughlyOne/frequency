<?php
    set_include_path('../../../../include');
    require 'require_all.php';
    require_all('../../../../include');

    global $group;
    $group = json_decode(file_get_contents("../../../../storage/server/groups/{$_POST['group_id']}.json"));

    global $bulletin;
    foreach ($group->bulletins as $bulletin_name => $bulletin_info)
    {
        $id = $bulletin_info->id;
        if ($_POST['bulletin_id'] == $id)
        {
            $bulletin = $bulletin_info;
        }
    }

    if ($bulletin->status != "open")
    {
        die();
    }

    global $participator;
    $participator = false;

    if (isset($_COOKIE['user_id']))
    {
        verify_account_status("Location: ../../../user/user_functions/execute_logout.php?reason=1");
        verify_account_and_account_ownership("../../../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../../../user/user_functions/execute_logout.php?reason=1");

        foreach ($group->roles as $role_name => $role_info)
        {
            $role_members = $role_info->members;
            for ($i=0; $i<count($role_members); $i++)
            {
                if ($_COOKIE['user_id'] == $role_members[$i])
                {
                    $accessible_bulletins = $role_info->accessible_bulletins;
                    for ($i=0; $i<count($accessible_bulletins); $i++)
                    {
                        if ($bulletin->name == $accessible_bulletins[$i])
                        {
                            $participator = true;
                            break 3;
                        }
                    }
                }
            }
        }
    }

    $MAX_MESSAGE_LENGTH = 1000;
    if (!($participator))
    {
        redirect("Location: ../../../error/unauthorized.php");
    }
    else if (strlen($_POST['message']) > $MAX_MESSAGE_LENGTH || gettype($_POST['message']) != "string")
    {
        die();
    }
    
    set_include_path('../../../../storage/classes/groups');
    require 'post.php';

    date_default_timezone_set('UTC');
    $date = date('Y-m-d H:i:s') . " (UTC)";
    $id = count($bulletin->posts);
    
    $post = new post($_POST['message'], $date, $_COOKIE['user_id'], false, $id);
    $bulletin_referer = $bulletin->name;

    array_unshift($group->bulletins->$bulletin_referer->posts, $post);
    file_put_contents("../../../../storage/server/groups/{$_POST['group_id']}.json", json_encode($group));
?>