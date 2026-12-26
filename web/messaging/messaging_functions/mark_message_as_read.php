<?php
    set_include_path('../messaging_functions');
    require 'change_selected_message.php';

    $mark_as_read_protocol = 
    'foreach ($_POST as $id_label => $message_id)
    {
        if ($id_label == "channel")
        {
            break;
        }
        $aligned_channel_to_remove_message_from[$message_id][\'read\'] = true;
    };';

    change_selected_message($mark_as_read_protocol);
?>