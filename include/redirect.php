<?php
    function redirect($location)
    {
        header($location);
        unset($location);
        die();
    }
?>