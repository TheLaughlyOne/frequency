<?php
    function access_friends_list($path)
    {
        $friend_data = json_decode(file_get_contents($path), true);
        $friends_list = $friend_data['friends'];
        return $friends_list;
    }
?>