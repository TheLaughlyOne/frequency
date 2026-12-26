<?php
    function authenticate_group_permission($group, $roles, $user_id, $permission)
    {
        $roles = json_decode($roles, true);
        for ($i=0; $i<count($roles); $i++)
        {
            $role = $roles[$i];
            if (!isset($group->roles->$role))
            {
                return false;
            }

            $role_info = $group->roles->$role;
            if (count($role_info->members) == 0)
            {
                return false;
            }

            for ($j=0; $j<count($role_info->members); $j++)
            {
                if ($user_id == $role_info->members[$j])
                {
                    break;
                }
                else if ($user_id != $role_info->members[$j] && $j == count($role_info->members))
                {
                    return false;
                }
            }

            $permissions = $role_info->permissions;
            if ($permissions->$permission)
            {
                return true;
            }
        }
        return false;
    }
?>