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

    set_include_path('../../../../storage/classes/groups');
    require 'permissions.php';

    global $permissions;
    $permissions = new permissions(false, false, false, false, false, false, false, false);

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
                        }
                    }

                    $role_perms = $role_info->permissions;
                    foreach ($role_perms as $perm_name => $perm_value)
                    {
                        if ($perm_value)
                        {
                            $permissions->$perm_name = $perm_value;
                        }
                    }
                    break;
                }
            }
        }
    }

    if (!($participator))
    {
        redirect("Location: ../../../error/unauthorized.php");
    }
    else if (!($permissions->pin_bulletin_messages))
    {
        redirect("Location: ../../../error/unauthorized.php");
    }

    $bulletin_referer = $bulletin->name;
    $group->bulletins->$bulletin_referer->posts = array_reverse($group->bulletins->$bulletin_referer->posts);

    if ($_POST['pin_state'] == "1")
    {
        $group->bulletins->$bulletin_referer->posts[$_POST['message_id']]->pinned = true;
        $group->bulletins->$bulletin_referer->pinned_posts[] = $group->bulletins->$bulletin_referer->posts[$_POST['message_id']];
    }
    else if ($_POST['pin_state'] == "0")
    {
        $group->bulletins->$bulletin_referer->posts[$_POST['message_id']]->pinned = false;
        unset($group->bulletins->$bulletin_referer->pinned_posts[array_search($group->bulletins->$bulletin_referer->posts[$_POST['message_id']], $group->bulletins->$bulletin_referer->pinned_posts)]);
        $group->bulletins->$bulletin_referer->pinned_posts = array_values($group->bulletins->$bulletin_referer->pinned_posts);
    }
    
    $group->bulletins->$bulletin_referer->posts = array_reverse($group->bulletins->$bulletin_referer->posts);
    file_put_contents("../../../../storage/server/groups/{$_POST['group_id']}.json", json_encode($group));
?>