<?php
    function verify_account_status($path)
    {
        if (!isset($_COOKIE['user_id']) || !isset($_COOKIE['session_id']) || !isset($_COOKIE['logged_in']))
        {
            redirect($path);
        }
    }
?>