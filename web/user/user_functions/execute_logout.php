<?php
    set_include_path('../../../include');
    require 'require_all.php';
    require_all('../../../include');

    if (!isset($_GET['reason']))
    {
        die();
    }

    logout($_GET['reason'], '../../../storage/users/account_database');
    if (!isset($_GET['redirect']))
    {
        redirect("Location: ../../accounts/login.php");
    }
    else
    {
        redirect("Location: ../../accounts/signup.php");
    }
?>