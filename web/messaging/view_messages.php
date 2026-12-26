<?php
    set_include_path('../../include');
    require 'require_all.php';
    require_all('../../include');

    verify_account_status("Location: ../error/undefined_required_parameters.php");
    verify_account_and_account_ownership("../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../user/user_functions/execute_logout.php?reason=1");
?>

<?php
    global $selection;
    if (!isset($_GET['channel']))
    {
        $selection = "All";
    }
    else
    {
        switch ($_GET['channel'])
        {
            case "sent":
                $selection = "Sent";
                break;
            case "received":
                $selection = "Received";
                break;
            default:
                $selection = "All";
                break;
        }
    }
?>

<!DOCTYPE html>
<html>
    <head>
        <title>Messages</title>
        <style>
            .select_message_type
            {
                background-color: DimGray !important;
                color: white !important;
                padding: 2px;
            }
            .select_message
            {
                background-color: DimGray !important;
                color: white !important;
                padding: 2px;
            }
            th
            {
                border: 1px solid white;
                padding: 2px;
            }
            table
            {
                background-color: DimGray !important;
                margin-top: 5px;
            }
        </style>
    </head>

    <?php
        set_include_path('../../include');
        require 'nav_menu.html';
    ?>

    <header>
        <center><h1>Messaging</h1></center>
        <center>
            <div class="select_message_type" id="type_selection">
                <button style="display: inline" id="all">
                    <b><h1 style="color: white">All</h1></b>
                </button>
                <button style="display: inline" id="sent">
                    <b><h1 style="color: white">Sent</h1></b>
                </button>
                <button style="display: inline" id="received">
                    <b><h1 style="color: white">Received</h1></b>
                </button>

                <script type="module">
                    import {redirect} from '/js_include/redirect.js';

                    var all_button = document.getElementById("all");
                    var sent_button = document.getElementById("sent");
                    var received_button = document.getElementById("received");

                    var channel = "<?php echo strtolower($selection); ?>";
                    var channel_button = document.getElementById(channel);
                    channel_button.style.border = "1px solid white"

                    all_button.onclick = function(){redirect('/messaging/view_messages.php')};
                    sent_button.onclick = function(){redirect('/messaging/view_messages.php?channel=sent')}
                    received_button.onclick = function(){redirect('/messaging/view_messages.php?channel=received')}
                </script>
            </div>
        </center>

        <div class="select_message" id="message_selection">
            <br><b><u><a href="/messaging/send_message.php" target="_blank" style="border: 1px solid white; color: blue; padding: 2px;">Send a Message!</a></u></b>
            <button style="color: white" id="deletion"><big><b><u>Delete</u></b></big></button>
            <button style="color: white" id="mark_as_read"><big><b><u>Mark as Read</u></b></big></button>
            <button style="color: white" id="mark_as_unread"><big><b><u>Mark as Unread</u></b></big></button>
            <b><p style="display: inline; border: 1px solid white; padding: 1px;">Select All:<input type="checkbox" id="select_all" style="display: inline;"></p></b>

            <script>
                var delete_button = document.getElementById("deletion");
                var mark_read_button = document.getElementById("mark_as_read");
                var mark_read_button = document.getElementById("mark_as_unread");

                function check_all_boxes(source)
                {
                    var message_table = document.getElementById("message_table");
                    for (let i=1; i<message_table.rows.length; i++)
                    {
                        let message_row = message_table.rows[i];
                        let SELECT_INDEX = 4;

                        var cell_selector = message_row.cells[SELECT_INDEX].querySelector("[name='selector']");
                        cell_selector.checked = source.checked;
                    }
                }

                function affect_marked_messages(send_data_to)
                {
                    var message_table = document.getElementById("message_table");
                    var checked_messages = [];

                    for (let i=1; i<message_table.rows.length; i++)
                    {
                        let message_row = message_table.rows[i];
                        let SELECT_INDEX = 4;
                        var cell_selector = message_row.cells[SELECT_INDEX].querySelector("[name='selector']");

                        if (cell_selector.checked)
                        {
                            checked_messages.push(cell_selector.id);
                        }
                    }
                    var message_data = new FormData();

                    for (let i=0; i<checked_messages.length; i++)
                    {
                        message_data.append(checked_messages[i], checked_messages[i]);
                    }

                    var channel = "<?php echo strtolower($selection)?>";
                    message_data.append("channel", channel);

                    fetch(send_data_to, { method: 'POST', body: message_data })
                    .then(function(response)
                    {
                        return response.text();
                    })
                    .then(function()
                    {
                        location.reload();
                    });
                }

                delete_button.onclick = function(){affect_marked_messages('/messaging/messaging_functions/delete_message.php')};
                mark_as_read.onclick = function(){affect_marked_messages('/messaging/messaging_functions/mark_message_as_read.php')};
                mark_as_unread.onclick = function(){affect_marked_messages('/messaging/messaging_functions/mark_message_as_unread.php')};

                var select_all = document.getElementById('select_all');
                select_all.onclick = function(){check_all_boxes(select_all)};
            </script>

            <?php
                function get_messages($selected)
                {
                    $unreadable_user_file = file_get_contents("../../storage/users/messages_database/{$_COOKIE['user_id']}.json");
                    $readable_user_file = json_decode($unreadable_user_file, true);
                    $message_channel = $readable_user_file['messages'][strtolower($selected)];

                    return $message_channel;
                }

                function parse_and_display_messages($select)
                {
                    global $messages;
                    $messages = get_messages($select);
                    $MESSAGES_PER_PAGE = 50;

                    $raw_number_of_pages = count($messages)/$MESSAGES_PER_PAGE;
                    $number_of_pages = ceil($raw_number_of_pages);
                    $current_page;
                    $read;

                    if (!isset($_GET['page']))
                    {
                        $current_page = 0;
                    }
                    else
                    {
                        $current_page = $_GET['page'];
                    }

                    echo
                    "<table id=\"message_table\">
                        <tr>
                            <th>Sender</th>
                            <th>Title/Link To Message</th>
                            <th>Date (UTC)</th>
                            <th>Read</th>
                            <th>Select</th>
                        </tr><br>";

                    for ($i=$MESSAGES_PER_PAGE*$current_page; $i<$MESSAGES_PER_PAGE*($current_page + 1); $i++)
                    {
                        if (!isset($messages[$i]))
                        {
                            break;
                        }

                        if ($messages[$i]['read'] == true)
                        {
                            $read = "Yes";
                        }
                        else
                        {
                            $read = "No";
                        }

                        echo
                        "<tr>
                            <th><h3><a style=\"color: blue;\" href=\"{$messages[$i]['sender']['user_page_link']}\">{$messages[$i]['sender']['username']}</a></h3></th>
                            <th><h3><a style=\"color: blue;\" href=\"view_message.php?message_id={$messages[$i]['id']}\" target=\"_blank\">{$messages[$i]['header']}</a></h3></th>
                            <th><h3>{$messages[$i]['date']}</h3></th>
                            <th><h3>{$read}</h3></th>
                            <th><input type=\"checkbox\" name=\"selector\" id=\"{$messages[$i]['id']}\"></th>
                        </tr>";
                    }

                    echo
                    "</table><br>";
            
                    if (isset($_GET['channel']))
                    {
                        for ($i=0; $i<$number_of_pages; $i++)
                        {
                            echo
                            "<a href=\"view_messages.php?channel={$_GET['channel']}&page={$i}\">
                                <button style="," color:white; display:inline;>",$i+1,"</button>
                            </a>";
                        }
                    }
                    else
                    {
                        for ($i=0; $i<$number_of_pages; $i++)
                        {
                            echo
                            "<a href=\"view_messages.php?page={$i}\">
                                <button style="," color:white; display:inline;>",$i+1,"</button>
                            </a>";
                        }
                    }
                }

                $json_account_info = file_get_contents("../../storage/users/messages_database/{$_COOKIE['user_id']}.json");
                $readable_account_info = json_decode($json_account_info, true);
                $all_messages = $readable_account_info['messages'];

                foreach($all_messages as $message_channel => $messages)
                {
                    if (strtoupper($selection) == strtoupper($message_channel))
                    {
                        parse_and_display_messages($selection);
                        die();
                    }
                }
                parse_and_display_messages("All");
            ?>
        </div>
    </header>
</html>