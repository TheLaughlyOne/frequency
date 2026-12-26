<?php
    function get_member_roles($group, $id)
    {
        $roles = array();
        foreach ($group->roles as $role_name => $role_info)
        {
            $role_members = $role_info->members;
            for ($i=0; $i<count($role_members); $i++)
            {
                if ($id == $role_members[$i])
                {
                    array_push($roles, $role_name);
                    break;
                }
            }
        }
        return $roles;
    }
?>