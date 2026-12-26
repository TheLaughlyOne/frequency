<?php
    function verify_session($id, $database, $session = null)
    {
        if (!file_exists($database . "{$id}.json") || !is_logged_in())
        {
            return false;
        }
        elseif (!isset($_COOKIE['session_id']))
        {
            return false;
        }
        $json_account_info = file_get_contents($database . "{$id}.json");

        if ($session === null)
        {
            $session = $_COOKIE['session_id'];
        }

        $readable_account_info = json_decode($json_account_info, true);
        for ($i=0; $i<count($readable_account_info['session']); $i++)
        {
            if (password_verify($session, $readable_account_info['session'][$i]))
            {
                return true;
            }
            else
            {
                return false;
            }
        }
    }
    return false;
?>