<?php
    global $level;
    enum user_level
    {
        case unregistered;
        case registered;
    }

    if (isset($_COOKIE['user_id']))
    {
        if (verify_account_and_account_ownership("../../../../storage/users/account_database/", $_COOKIE['user_id'], null))
        {
            $level = user_level::registered;
        }
        else
        {
            $level = user_level::unregistered;
        }
    }
    else
    {
        $level = user_level::unregistered;
    }

    function display_based_on_user_level($content, $level)
    {
        if ($level == user_level::registered)
        {
            echo $content;
        }
    }
?>