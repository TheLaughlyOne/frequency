<?php
    function get_profile_info_from_id($id)
    {
        return json_decode(file_get_contents("../../storage/users/pages_database/{$id}.json"), true);
    }
?>