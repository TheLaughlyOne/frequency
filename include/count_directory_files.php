<?php
    function count_directory_files($path)
    {
        $file_count = count(glob($path . "/*"));
        unset($path);
        return $file_count;
    }
?>