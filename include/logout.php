<?php
    function logout($mode, $account_database)
    {
        function user_wipe()
        {
            unset($_COOKIE['logged_in']);
            unset($_COOKIE['session_id']);
            unset($_COOKIE['user_id']);

            setcookie("logged_in", '', -1, '/');
            setcookie("session_id", '', -1, '/');
            setcookie("user_id", '', -1, '/');
        }

        function server_wipe($account_pool)
        {
            $userfile = $account_pool . "/{$_COOKIE['user_id']}.json";
            if (!file_exists($userfile))
            {
                return;
            }

            $unformatted_account_info = file_get_contents($userfile);
            $readable_account_info = json_decode($unformatted_account_info, true);
            
            for ($i=0; $i<count($readable_account_info['session']); $i++)
            {
                if ($_COOKIE['session_id'] == $readable_account_info['session'][$i])
                {
                    unset($readable_account_info['session'][$i]);
                    $readable_account_info['session'] = array_values($readable_account_info['session']);

                    $formatted_account_info = json_encode($readable_account_info);
                    file_put_contents($userfile, $formatted_account_info);
                    break;
                }
            }
        }

        if ($mode == 0)
        {
            server_wipe($account_database);
            user_wipe();
        }
        elseif ($mode == 1)
        {
            user_wipe();
        }
    }
?>