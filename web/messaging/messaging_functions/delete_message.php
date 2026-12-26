<?php
    set_include_path('../messaging_functions');
    require 'change_selected_message.php';

    $delete_protocol = 
    'foreach ($_POST as $id_label => $message_id)
    {
        if ($id_label == "channel")
        {
            break;
        }
        unset($aligned_channel_to_remove_message_from[$message_id]);
        $aligned_channel_to_remove_message_from = array_values($aligned_channel_to_remove_message_from);
    };';
    
    change_selected_message($delete_protocol);
?>