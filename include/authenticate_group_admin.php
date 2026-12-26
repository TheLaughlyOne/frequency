<?php
    function authenticate_group_admin($group, $roles, $user_id)
    {
        $roles = json_decode($roles, true);
        for ($i=0; $i<count($roles); $i++)
        {
            $role = $roles[$i];
            if (!isset($group->roles->$role))
            {
                redirect("Location: ../../error/invalid_parameters.php");
            }

            $role_info = $group->roles->$role;
            if (count($role_info->members) == 0)
            {
                redirect("Location: ../../error/unauthorized.php");
            }

            for ($j=0; $j<count($role_info->members); $j++)
            {
                if ($user_id == $role_info->members[$j])
                {
                    break;
                }
                else if ($user_id != $role_info->members[$j] && $j == count($role_info->members))
                {
                    redirect("Location: ../../error/unauthorized.php");
                }
            }

            $permissions = $role_info->permissions;
            if ($permissions->access_group_settings)
            {
                return;
            }
        }
        redirect("Location: ../../error/unauthorized.php");
    }
?>