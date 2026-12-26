<!DOCTYPE html>
<html>
    <head>
        <title>Forums</title>
        <style>
            th
            {
                border: 1px solid white;
            }
            th
            {
                padding: 2px;
                padding-top: 4px;
            }
        </style>
    </head>

    <?php
        set_include_path('../../include');
        require 'nav_menu.html';

        set_include_path('forum_include');
        require 'forum_nav.html';
        set_include_path('../../include');
    ?>

    <header>
        <big><center><h1>Forums</h1></center></big><hr>
        <center><h1>Subforums</h1></center>
        <?php
            $dir = 'subforums/';
            $subforums = array();
            foreach (scandir($dir) as $subforum)
            {
                if ($subforum !== '.' && $subforum !== '..' && basename($subforum) !== "subforum_functions")
                {
                    $subforums[] = basename($subforum);
                }
            }

            echo "<big>";
                echo "<table id=\"subforum_table\">
                    <tr>
                            <th>Icon</th>
                            <th>Name</th>
                            <th>Creation Date</th>
                    </tr><br>";

                for ($i=0; $i<count($subforums); $i++)
                {
                    $info_file = file_get_contents("../../storage/users/forum_database/subforum_info/{$subforums[$i]}.json");
                    $readable_info_file = json_decode($info_file, true);

                    echo "<tr>
                            <th><img src={$readable_info_file['icon']} height=25 width=100></th>
                            <th><a href=\"subforums/{$subforums[$i]}/view.php\">{$subforums[$i]}</a></th>
                            <th>{$readable_info_file['creation_date']}</th>
                          </tr>";
                }
                echo "</table>";
            echo "</big>";
        ?>
    </header>
</html>