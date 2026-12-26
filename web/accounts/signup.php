<?php
    set_include_path('../../include');
    require 'require_all.php';
    require_all('../../include');

    if (is_logged_in())
    {
        redirect("Location: ../user/user_functions/execute_logout.php?reason=1&redirect=signup");
    }
?>

<!DOCTYPE html>
<html>
    <head>
        <title>signup</title>
    </head>

    <?php
        set_include_path('../../include');
        require 'nav_menu.html';
    ?>

    <header>
        <b><u><a href="/accounts/login.php" target="_blank" style="color: blue">login</a></u></b>
        <center>
            <h1><b>Sign-Up For frequency</b></h1>
        </center>
    </header>

    <body>
        <center>
            <form method="POST" action="../self.php">
                <label for="username">
                    Username<br>
                    <input type="text" name="username" id="user">
                </label><br><br>
                <label for="password">
                    Password<br>
                    <input type="password" name="password" id="pass">
                </label><br><br>
                <button type="submit">Sign Up</button>
                <input type="hidden" name="indicator" value="sign-up">
            </form>
            <?php
                account_failure_handler();
            ?>
        </center>
    </body>
</html>