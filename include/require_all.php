<?php
    function require_all($path_to_include)
    {
        $included = scandir($path_to_include);
        for ($i=2; $i<count($included); $i++)
        {
            if ($included[$i] != 'require_all.php' && $included[$i] != 'nav_menu.html')
            {
                require $included[$i];
            }
        }
    }
?>