<?php
    set_include_path('../include');
    require 'require_all.php';
    require_all('../include');

    if (is_logged_in())
    {
        verify_account_and_account_ownership("../storage/users/account_database/", $_COOKIE['user_id'], "Location: /user/user_functions/execute_logout.php?reason=1");
        redirect("Location: /user/home.php");
    }
?>

<!DOCTYPE html>
<html>
    <head>
        <title>frequency</title>
        <style>
            .introduction
            {
                border: 5px solid red;
                color: white !important;
                padding-bottom: 15px;
            }
        </style>
    </head>

    <?php
        set_include_path('../include');
        require 'nav_menu.html';
    ?>
    </header>
        <center>
            <b><h1 style="color: white; background-color: dodgerblue; border: 2px solid orange">frequency</h1></b>
        </center>

        <b><u><a href="/accounts/login.php" target="_blank" style="color: blue">login</a></u></b><br>
        <b><u><a href="/accounts/signup.php" target="_blank" style="color: blue">sign-up</a></u></b><br>
    </header>

    <body>
        <br><div class="introduction" id="intro">
            <center>
                <b><h2>What's this about?</h2></b>
                <p>Frequency is a sorta mix between web forum and direct messaging service partly inspired by "old internet forums" like 4chan and Kiwifarms.<br>
                Unless you know someone else who's a user of frequency personally, you shouldn't be here.
                <p>
                <i><u><h3>that's all there is to it</h3></u></i>

                <h2>Where can I learn more about this?</h2>
                <b><u><a href="/wiki/welcome.php" target="_blank" style="color: blue">Wiki</a></u></b>
            </center>
        </div>
    </body>
</html>