<?php
    function get_userfile_from_username($path_to_conversion_database, $username)
    {
        $conversion = file_get_contents($path_to_conversion_database);
        $readable_conversion = json_decode($conversion, true);
        
        if (isset($readable_conversion[strtoupper($username)]))
        {
            $user_file = $readable_conversion[strtoupper($username)];
            return array($user_file, true);
        }

        return false;
    }
?>