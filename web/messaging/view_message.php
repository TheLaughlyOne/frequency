<?php
    set_include_path('../../include');
    require 'require_all.php';
    require_all('../../include');

    verify_account_status("Location: ../error/undefined_required_parameters.php");
    verify_account_and_account_ownership("../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../user/user_functions/execute_logout.php?reason=1");

    global $message;
    global $message_id;
    global $user_id;

    if (!isset($_GET['message_id']))
    {
        redirect("Location: ../error/undefined_required_parameters.php");
    }

    $message_id = $_GET['message_id'];
    $user_id = $_COOKIE['user_id'];

    $user_file_path = "../../storage/users/messages_database/{$user_id}.json";
    $unreadable_user_file_contents = file_get_contents($user_file_path);
    $readable_user_file_contents = json_decode($unreadable_user_file_contents, true);

    $all = $readable_user_file_contents['all'];

    $aligned_all = array_reverse($all);
    $aligned_sent = array_reverse($readable_user_file_contents['sent']);
    $aligned_received = array_reverse($readable_user_file_contents['received']);

    if (!isset($message_id))
    {
        redirect("Location: ../error/undefined_required_parameters.php");
    }
    elseif (!isset($aligned_all[$message_id]))
    {
        echo 'error: message_not_found';
        die();
    }
    $message = $aligned_all[$message_id];

    $aligned_all[$message_id]['read'] = true;

    if ($aligned_all[$message_id]['sender']['username'] == get_username_from_id('../../storage/users/account_database', $_COOKIE['user_id']))
    {
        if (isset($aligned_sent[$message_id - (count($aligned_all) - count($aligned_sent))]))
        {
            $aligned_sent[$message_id - (count($aligned_all) - count($aligned_sent))]['read'] = true;
        }
    }
    else
    {
        if (isset($aligned_received[$message_id - (count($aligned_all) - count($aligned_received))]))
        {
            $aligned_received[$message_id - (count($aligned_all) - count($aligned_received))]['read'] = true;
        }
    }

    $readable_user_file_contents['sent'] = array_reverse($aligned_sent);
    $readable_user_file_contents['received'] = array_reverse($aligned_received);
    $readable_user_file_contents['all'] = array_reverse($aligned_all);

    $readable_user_file_contents['messages'] = array(
        "sent" => $readable_user_file_contents['sent'], 
        "received" => $readable_user_file_contents['received'], 
        "all" => $readable_user_file_contents['all']
    );

    $updated_user_file_contents = json_encode($readable_user_file_contents);
    file_put_contents($user_file_path, $updated_user_file_contents);
?>

<!DOCTYPE html>
<html>
    <head>
        <title><?php echo "{$message['header']}"?></title>
        <style>
            html *
            {
                font-family: verdana !important;
                background-color: black;
                color: white;
            }
            .reply_panel
            {
                border: 1px solid white;
            }
        </style>
    </head>

    <?php
        set_include_path('../../include');
        require 'nav_menu.html';
    ?>

    <?php
        if (isset($message['parents']))
        {
            echo "<b><p style=\"display: inline;\">Replying to: </p> <a style=\"display: inline;\" href=\"{$message['parents'][$message['whose']]}\">{$message['parental_metadata']['header']}</a></b>";
        }

        echo "<center><h1>{$message['header']}</h1></center>";
        echo "<center><p>{$message['content']}</p></center>";
        echo "<small><i><p>From {$message['sender']['username']}</p></i></small>";
        echo "<small><i><p>{$message['date']}</p></i></small>";
    ?>

    <button id="reply_button">Reply</button><br><br>
    <div class="reply_panel" style="display: none; padding: 5px 5px 5px 5px" id="reply_panel">
        <form method="POST" action="message_handler.php">
            <input type="hidden" name="receiver" value="<?php echo $message['sender']['username'] ?>">
            <input type="hidden" name="content_error_redirect" id="redirection">
            <script>
                var redirect = document.getElementById('redirection');
                redirect.value = document.location.href.concat('&failed=1');
            </script>

            <b><label for="header">Title:</label></b><br>
            <input type="text" id="header" name="header"></input><br><br>

            <b><label for="content">Message:</label></b><br>
            <textarea rows="10" cols="100" maxlength="20000" id="message_content" name="content"></textarea><br>

            <small><small><i><p>character limit=20000</p></i></small></small><br>
            <button type="submit">Send</button>

            <input type="hidden" name="parent" value=<?php echo true?>>
            <input type="hidden" name="sender_link" value=<?php echo $message['links']['Sender']?>>
            <input type="hidden" name="receiver_link" value=<?php echo $message['links']['Receiver']?>>
            <input type="hidden" name="parent_name" value=<?php echo $message['header']?>>
        </form>
    </div>

    <script>
        var reply_button = document.getElementById('reply_button');
        function set_reply_panel()
        {
            var reply_panel = document.getElementById('reply_panel');
            if (reply_panel.style.display == "none")
            {
                reply_panel.style.display = "block"
            }
            else if (reply_panel.style.display == "block")
            {
                reply_panel.style.display = "none"
            }
        }

        reply_button.onclick = function(){set_reply_panel()};
    </script>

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