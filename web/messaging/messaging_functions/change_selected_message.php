<?php
    function change_selected_message($change)
    {
        $user_id = $_COOKIE['user_id'];
    
        $user_file_path = "../../../storage/users/messages_database/{$user_id}.json";
        $unreadable_user_file_contents = file_get_contents($user_file_path);
        $readable_user_file_contents = json_decode($unreadable_user_file_contents, true);

        $channel_to_remove_message_from = $readable_user_file_contents[$_POST['channel']];
        $aligned_channel_to_remove_message_from = array_reverse($channel_to_remove_message_from);

        eval($change);
        
        $readable_user_file_contents[$_POST['channel']] = array_reverse($aligned_channel_to_remove_message_from);
        $readable_user_file_contents['messages'][$_POST['channel']] = $readable_user_file_contents[$_POST['channel']];
        $updated_file_contents = json_encode($readable_user_file_contents);

        file_put_contents($user_file_path, $updated_file_contents);
    }
?>