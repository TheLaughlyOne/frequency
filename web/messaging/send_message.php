<!DOCTYPE html>
<html>
    <head>
        <title>Send Message</title>
        <style>
            html *
            {
                font-family: verdana !important;
                background-color: black;
                color: white;
            }
        </style>
    </head>

    <form method="POST" action="message_handler.php">
        <b><label for="receiver">Receiver:</label></b><br>
        <input type="text" name="receiver" name="receiver"><br><br>

        <input type="hidden" name="content_error_redirect" id="redirection">
        <script>
            var redirect = document.getElementById('redirection');
            redirect.value = document.location.href.concat('?failed=1');
        </script>

        <b><label for="header">Title:</label></b><br>
        <input type="text" id="header" name="header"></input><br><br>

        <b><label for="content">Message:</label></b><br>
        <textarea rows="10" cols="100" maxlength="20000" id="message_content" name="content"></textarea><br>

        <small><small><i><p>character limit=20000</p></i></small></small>
        <button type="submit">Send</button>
    </form>

    <?php
        if (isset($_GET['failed']))
        {
            switch ($_GET['failed'])
            {
                case 0:
                    echo '<br><b><p>It seems that the username you inputted is either missing or invalid, make sure your message isn\'t missing too!</p></b>';
                    break;
                case 1:
                    echo '<br><b><p>Your message is either missing or invalid.</p></b>';
                    break;
                case 2:
                    echo '<br><b><p>You cannot send a message to yourself!</p></b>';
                    break;
            }
        }
    ?>
</html>