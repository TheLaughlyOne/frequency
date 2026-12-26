<?php
    function allowed_characters_check($str, $allowed_chars)
    {
        $char_allowed = false;
        foreach (str_split($str) as $char)
        {
            foreach (str_split($allowed_chars) as $allowed_char)
            {
                if ($char === $allowed_char)
                {
                    $char_allowed = true;
                    break;
                }
            }
            
            if ($char_allowed == false)
            {
                return false;
            }
            $char_allowed = false;
        }
        return true;
    }
?>