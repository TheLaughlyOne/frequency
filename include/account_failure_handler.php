<?php
    function account_failure_handler()
    {
        if (!isset($_GET['failed']))
        {
            return;
        }

        switch ($_GET['failed'])
        {
            case 0:
                echo "<br><b><p>Make sure that all fields are filled.</p></b>";
                break;
            case 1:
                echo "<br><b><p>This username is already taken.</p></b>";
                break;
            case 2:
                echo "<br><b><p>The username you chose is already taken and one or both fields are not properly filled.</p></b>";
                break;
            case 3:
                 echo "<br><b><p>The account credentials you listed did not match anything in our servers.</p></b>";
                 break;
            case 4:
                 echo "<br><b><p>Usernames can only contain numbers, letters, and underscores!</p></b>";
                 break;
            case 5:
                 echo "<br><b><p>Your username/password is too long!</p></b>";
                 break;
        }
    }
?>