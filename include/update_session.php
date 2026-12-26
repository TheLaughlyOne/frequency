<?php
    function update_session($path, $decoded_json, $new_session)
    {
        $SESSIONS_ALLOWED_AT_A_TIME = 10;
        
        if (count($decoded_json['session']) >= $SESSIONS_ALLOWED_AT_A_TIME)
        {
            array_pop($decoded_json['session']);
        }

        array_unshift($decoded_json['session'], password_hash($new_session, PASSWORD_BCRYPT));
        $encoded_json = json_encode($decoded_json);
        file_put_contents($path, $encoded_json);
    }
?>