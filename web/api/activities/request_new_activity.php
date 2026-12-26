<?php
    function request_new_activity($send)
    {
        # replace with real domain if this ever becomes a real website
        $url = 'http://localhost:8080/api/activities/add_activity.php';
        $data = $send;

        $authentication_file = json_decode(file_get_contents('../../../../storage/server/tokens/authentication_token.json'), true);
        $token = $authentication_file['authentication_token'];
        $data['authenticate'] = $token;

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
    }
?>