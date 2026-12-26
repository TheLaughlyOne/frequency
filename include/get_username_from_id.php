<?php
    function get_username_from_id($database_path, $id)
    {
        $user_file = $database_path . "/{$id}.json";
        $unreadable_user_file = file_get_contents($user_file);
        $readable_user_file = json_decode($unreadable_user_file, true);

        if (isset($readable_user_file['username']))
        {
            $username = $readable_user_file['username'];
            return $username;
        }
        
        return false;
    }
?>