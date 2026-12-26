<?php
    set_include_path('../../../../include');
    require 'require_all.php';
    require_all('../../../../include');

    global $subforum;
    $subforum = basename(getcwd());

    set_include_path('../../forum_include');
    require 'user_level.php';
?>

<!DOCTYPE html>
<html>
    <head>
        <title><?php echo $subforum?></title>
        <style>
            th
            {
                border: 1px solid white;
                padding: 2px;
            }
            .space
            {
                opacity: 0;
            }
        </style>
    </head>

    <?php
        set_include_path('../../../../include');
        require 'nav_menu.html';

        set_include_path('../../forum_include');
        require 'forum_nav.html';
        set_include_path('../../../../include');
    ?>

    <header>
        <big><center><h1><?php echo $subforum?></h1></center></big><hr>
        <?php display_based_on_user_level("<big><b><a href=\"/forums/subforums/{$subforum}/create_post.php\" target=\"_blank\">Post</a></b></big>", $level)?>
        <center><h1>Threads</h1></center>

        <?php
            $post_queue_path = "../../../../storage/users/forum_database/posts/{$subforum}/post_queue.json";
            $post_queue_contents = file_get_contents($post_queue_path);
            $readable_post_queue = json_decode($post_queue_contents, true);

            $subforum_info = "../../../../storage/users/forum_database/subforum_info/{$subforum}.json";
            $subforum_info_contents = file_get_contents($subforum_info);
            $readable_subforum_info = json_decode($subforum_info_contents, true);
            $pinned_posts = $readable_subforum_info['pinned_posts'];

            $link_stem = "/forums/subforums/{$subforum}/show_post.php?post_id=";

            $POSTS_PER_PAGE = 100;
            $current_page;
            $raw_number_of_pages = count($readable_post_queue)/$POSTS_PER_PAGE;
            $number_of_pages = ceil($raw_number_of_pages);

            if (!isset($_GET['page']))
            {
                $current_page = 0;
            }
            else
            {
                $current_page = $_GET['page'];
            }

            echo "<big>";
                echo "<table id=\"posts_table\">";

                if (count($pinned_posts) > 0)
                {
                    echo "<tr><th>Pinned Threads</th></tr>
                          <tr>
                                <th>Title</th>
                                <th>Last Activity (UTC)</th>
                                <th>Creation Date (UTC)</th>
                          </tr>";
                }

                for ($i=0; $i<count($pinned_posts); $i++)
                {
                    if (!isset($pinned_posts[$i]))
                    {
                        break;
                    }

                    $link = $link_stem . strval($pinned_posts[$i]);
                    $post_file = json_decode(file_get_contents("../../../../storage/users/forum_database/posts/{$subforum}/{$pinned_posts[$i]}.json"), true);

                    echo "<tr>
                            <th><a href=\"{$link}\">{$post_file['post_name']}</a></th>
                            <th><p>{$post_file['last_activity']}</p></th>
                            <th><p>{$post_file['time_of_post']}</p></th>
                          </tr>";
                }
                
                echo "<tr class=\"space\"><th>I</th><th></th><th></th></tr>";
                echo "<tr>
                        <th>Title</th>
                        <th>Last Activity (UTC)</th>
                        <th>Creation Date (UTC)</th>
                    </tr>";

                for ($i=$POSTS_PER_PAGE*$current_page; $i<$POSTS_PER_PAGE*($current_page + 1); $i++)
                {
                    if (!isset($readable_post_queue[$i]))
                    {
                        break;
                    }
                    else if (array_search($readable_post_queue[$i], $pinned_posts) !== false)
                    {
                        continue;
                    }

                    $link = $link_stem . strval($readable_post_queue[$i]);
                    $post_file = json_decode(file_get_contents("../../../../storage/users/forum_database/posts/{$subforum}/{$readable_post_queue[$i]}.json"), true);

                    echo "<tr>
                            <th><a href=\"{$link}\">{$post_file['post_name']}</a></th>
                            <th><p>{$post_file['last_activity']}</p></th>
                            <th><p>{$post_file['time_of_post']}</p></th>
                          </tr>";
                }
                echo "</table>";
            echo "</big>";

            for ($i=0; $i<$number_of_pages; $i++)
            {
                echo
                "<a href=\"view.php?page={$i}\">
                    <button style="," color:white; display:inline;>",$i+1,"</button>
                </a>";
            }
        ?>
    </header>
</html>