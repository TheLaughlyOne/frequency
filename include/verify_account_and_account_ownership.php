<?php
    function verify_account_and_account_ownership($database_path, $id, $redirect_path, $session = null)
    {
        if (!isset($id))
        {
            redirect($redirect_path);
        }

        if (verify_session($id, $database_path, $session) != true && isset($redirect_path))
        {
            redirect($redirect_path);
        }
        elseif (verify_session($id, $database_path, $session) != true)
        {
            return false;
        }
        return true;
    }
?>