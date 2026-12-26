<?php
    function convert_complex_object_to_array($obj)
    {
        if (is_object($obj)) $obj = (array) $obj;
        if (is_array($obj)) 
        {
            $new = array();
            foreach ($obj as $key => $val)
            {
                $new[$key] = convert_complex_object_to_array($val);
            }
        } 
        else
        {
            $new = $obj;
        }

        return $new;
    }
?>