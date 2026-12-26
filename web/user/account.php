<?php
    set_include_path('../../include');
    require 'require_all.php';
    require_all('../../include');

    verify_account_status("Location: ../error/undefined_required_parameters.php");
    verify_account_and_account_ownership("../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../user/user_functions/execute_logout.php?reason=1");
?>

<!DOCTYPE html>
<html>
    <head>
        <title>Settings</title>
    </head>

    <?php
        set_include_path('../../include');
        require 'nav_menu.html';
    ?>

    <body>
        <center>
            <button style="background-color: gray;" id="logout_button"><b><p style="color: white; background-color: gray;">Log Out</p></b></button>
        <center>

        <script type="module">
            import {redirect} from '/js_include/redirect.js';
            var logout_button = document.getElementById("logout_button");
            logout_button.onclick = function() {redirect('/user/user_functions/execute_logout.php?reason=0')}
        </script>
    </body>
</html>