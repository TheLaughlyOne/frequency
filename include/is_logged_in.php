<?php
    function is_logged_in()
    {
        if (isset($_COOKIE['user_id']) || isset($_COOKIE['session_id']) || isset($_COOKIE['logged_in']))
        {
            return true;
        }
        return false;
    }
?>