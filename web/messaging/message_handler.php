<?php
    set_include_path('../../include');
    require 'require_all.php';
    require_all('../../include');

    verify_account_status("Location: ../error/undefined_required_parameters.php");
    verify_account_and_account_ownership("../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../user/user_functions/execute_logout.php?reason=1");

    set_include_path('../../storage/classes/messaging');
    require 'message.php';
    require 'sender.php';

    $sender_username = get_username_from_id('../../storage/users/account_database', $_COOKIE['user_id']);
    $sender_page = "../user/page.php?user_id={$_COOKIE['user_id']}";

    $sender = new sender();
    $sender->username = $sender_username;
    $sender->user_page_link = $sender_page;

    $message = new message();
    $message->sender = $sender;

    $message->receiver = get_userfile_from_username('../../storage/users/user_conversion_tables/username_to_userfile_database.json', $_POST['receiver']);
    if ($message->receiver == false)
    {
        redirect('Location: send_message.php?failed=0');
    }
    elseif (!isset($_POST['content']) || $_POST['content'] == "")
    {
        redirect("Location: {$_POST['content_error_redirect']}");
    }

    $message->receiver = '../' . $message->receiver[0];
    $message->receiver = file_get_contents($message->receiver);
    $message->receiver = json_decode($message->receiver, true);
    $message->receiver = '../' . $message->receiver['messaging_file'];

    $message->content = $_POST['content'];
    $message->header = $_POST['header'];

    date_default_timezone_set('UTC');
    $date = date('Y-m-d');

    $message->date = $date;
    $message->read = false;

    if (strtoupper($_POST['receiver']) == strtoupper($message->sender->username))
    {
        redirect('Location: send_message.php?failed=2');
    }

    $unreadable_receiver = file_get_contents($message->receiver);
    $readable_receiver = json_decode($unreadable_receiver, true);

    $message->id = count($readable_receiver['all']);
    $message->receiver_id = $message->id;
    $message->whose = "Receiver";
    $decoded_message = convert_complex_object_to_array($message);

    $unreadable_sender_file = file_get_contents("../../storage/users/account_database/{$_COOKIE['user_id']}.json");
    $readable_sender_file = json_decode($unreadable_sender_file, true);
    $readable_sender_file = '../' . $readable_sender_file['messaging_file'];
    $unreadable_sender_file = file_get_contents($readable_sender_file);
    $readable_sender_file = json_decode($unreadable_sender_file, true);

    function message($bases, $apply, $message)
    {
        $message->sender_id = count($bases[1]['all']);
        $message->links = array(
            "Receiver" => "view_message.php?message_id={$message->receiver_id}",
            "Sender" => "view_message.php?message_id={$message->sender_id}"
        );

        if (isset($_POST['parent']))
        {
            $message->parents = array(
                "Receiver" => $_POST['receiver_link'],
                "Sender" => $_POST['sender_link']
            );

            $message->parental_metadata = array(
                "header" => $_POST['parent_name']
            );
        }
        $apply = convert_complex_object_to_array($message);

        array_unshift($bases[0]['received'], $apply);
        array_unshift($bases[0]['all'], $apply);
        $bases[0]['messages'] = array(
            "sent" => $bases[0]['sent'],
            "received" => $bases[0]['received'], 
            "all" => $bases[0]['all']
        );
        $updated_receiver = json_encode($bases[0]);
        file_put_contents($message->receiver, $updated_receiver);

        $message->id = count($bases[1]['all']);
        $message->whose = "Sender";
        $message->read = true;
        $apply = convert_complex_object_to_array($message);

        array_unshift($bases[1]['sent'], $apply);
        array_unshift($bases[1]['all'], $apply);
        $bases[1]['messages'] = array(
            "sent" => $bases[1]['sent'],
            "received" => $bases[1]['received'], 
            "all" => $bases[1]['all']
        );
        $updated_receiver = json_encode($bases[1]);
        file_put_contents("../../storage/users/messages_database/{$_COOKIE['user_id']}.json", $updated_receiver);
    }

    message(array($readable_receiver, $readable_sender_file), $decoded_message, $message);
    redirect('Location: view_messages.php?channel=sent');
?>