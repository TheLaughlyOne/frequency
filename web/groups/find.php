<?php
    global $sort;
    if (isset($_GET['sort']))
    {
        switch ($_GET['sort'])
        {
            case "Newest":
                $sort = "Newest";
                break;
            case "Oldest":
                $sort = "Oldest";
                break;
            case "Popularity":
                $sort = "Popularity";
                break;
            default:
                $sort = "Newest";
                break;
        }
    }
    else
    {
        $sort = "Newest";
    }

    $queue = json_decode(file_get_contents('../../storage/server/group_queue/queue.json'), true);
    $queue = array_reverse($queue);
    $keywords;

    if (isset($_GET['q']))
    {
        $query_determined_queue = array();
        $keywords = explode(" ", $_GET['q']);
        $match = true;

        for ($i=0; $i<count($queue); $i++)
        {
            $group_id = $queue[$i];
            $group = json_decode(file_get_contents("../../storage/server/groups/{$group_id}.json"));

            $name = $group->name;
            $description = $group->description;
            $info = $name
            . $description;

            for ($j=0; $j<count($keywords); $j++)
            {
                if (strpos($info, $keywords[$j]) === false)
                {
                    $match = false;
                }
            }

            if ($match === true)
            {
                array_unshift($query_determined_queue, $group_id);
            }
            $match = true;
        }
        $queue = $query_determined_queue;
    }

    switch ($sort)
    {
        case "Oldest":
            $queue = array_reverse($queue);
            break;
        case "Popularity":
            $popularity_queue = array();
            for ($i=0; $i<count($queue); $i++)
            {
                $group_id = $queue[$i];
                $group = json_decode(file_get_contents("../../storage/server/groups/{$group_id}.json"));

                $group_member_count = count($group->roles->All->members);
                $popularity_queue[$group->id] = $group_member_count;
            }
            
            arsort($popularity_queue);
            $popularity_queue = array_keys($popularity_queue);
            $queue = $popularity_queue;
            break;
        default:
            break;
    }
?>

<!DOCTYPE html>
<html>
    <?php
        set_include_path('../../include');
        require 'nav_menu.html';
    ?>

    <style>
        td, th, tr
        {
            border: 1px solid white;
            padding: 2px;
        }

        table
        {
            margin-top: 5px;
        }
    </style>

    <head>
        <?php
            if (!isset($_GET['q']))
            {
                echo "<title>No Search Query</title>";
                echo "<center><p><b>No search query, cannot find any results.</b></p></center>";
                die();
            }
        ?>
        <title>Results for "<?php echo $_GET['q']?>"</title>
    </head>

    <script>
        function filter()
        {
            const sort_determiner = document.getElementById('group_sort');
            let sort_value = sort_determiner.value;

            const url = new URL(window.location.href);
            url.searchParams.set('sort', sort_value);
            window.location.href = url;
        }

        function reload_page()
        {
            const page_determiner = event.target.parentNode;
            var page = page_determiner.id;
            page = page.split('?')[1];
            var page_values = page.split('=');

            const url = new URL(window.location.href.split('#')[0]);
            url.searchParams.set(page_values[0], page_values[1]);
            window.location.href = url;
        }
    </script>

    <header>
        <a href="/groups/search.php"><b><p>Back</p></b></a>
        <center>
            <p><b>Results for "<?php echo $_GET['q']?>"</b><p>
            <form method="GET" action="find.php">
                <input type="search" id="searchbox" autocorrect="off" autocapitalize="none" spellcheck="false" name="q" size="100" maxlength="100" placeholder="search" value="<?php echo $_GET['q']?>">
            </form>
        </center>
        <a href="/user/groups.php?user_id=<?php echo $_COOKIE['user_id']?>" style="display: inline-block;" target="_blank"><b><p>My Groups</p></b></a>
        <a href="create_group.php" style="display: inline-block; float: right;" target="_blank"><b><p>Create Group</p></b></a>
    </header><hr>

    <body>
        <?php
            $possible_sorts = array("Newest", "Oldest", "Popularity");
            unset($possible_sorts[array_search($sort, $possible_sorts)]);
            $possible_sorts = array_values($possible_sorts);

            echo "<select id=\"group_sort\" style=\"display: inline-block;\">
                    <option id=\"{$sort}}\" selected>{$sort}</option>
                    <option id=\"$possible_sorts[0]\">$possible_sorts[0]</option>
                    <option id=\"$possible_sorts[1]\">$possible_sorts[1]</option>
                </select>"
        ?>
        <button onclick="filter()"><big><b>Filter</b></big></button>

        <table>
            <?php
                if (count($queue) == 0)
                {
                    echo "<h1>Your query did not match any groups.</h1>";
                    die();
                }

                echo "<tr>
                        <th>Emblem</th>
                        <th>Name</th>
                        <th>Description</th>
                    </tr>";

                $GROUPS_PER_PAGE = 50;
                $raw_number_of_pages = count($queue)/$GROUPS_PER_PAGE;
                $number_of_pages = ceil($raw_number_of_pages);
                $current_page;

                if (!isset($_GET['page']))
                {
                    $current_page = 0;
                }
                else
                {
                    $current_page = $_GET['page'];
                }

                for ($i=$GROUPS_PER_PAGE*$current_page; $i<$GROUPS_PER_PAGE*($current_page + 1); $i++)
                {
                    if (!isset($queue[$i]))
                    {
                        break;
                    }

                    $group_id = $queue[$i];
                    $group = json_decode(file_get_contents("../../storage/server/groups/{$group_id}.json"));
                    $displayed_description = substr($group->description, 0, 100);
                    
                    if (strlen($group->description) > 75)
                    {
                        $displayed_description = $displayed_description
                        . "...";
                    }

                    echo "<tr>
                            <td><center><img src={$group->emblem} height=40 width=40></center></td>
                            <td><center><b><a href=\"/groups/group.php?group_id=$group->id\" target=\"_blank\">{$group->name}</a></b></center></td>
                            <td>{$displayed_description}</td>
                        </tr>";
                }
            ?>
        </table><br>

        <?php
            for ($i=$current_page; $i<$current_page + 5; $i++)
            {
                $visible_index = $i+1;
                $visible_final_index = $number_of_pages - 1;

                if ($i >= $number_of_pages)
                {
                    break;
                }

                if ($i == $current_page)
                {
                    echo
                    "<a style=\"position:relative; left:-10000px;\" id=\"/groups/search.php?page={$i}\" href=\"#!\" onclick=\"reload_page()\">
                        <button style=\"position:relative; color:white; display:inline-block; left:10000px; border:2px solid white;\">{$visible_index}</button>
                    </a>";
                }
                else
                {
                    echo
                    "<a style=\"position:relative; left:-10000px;\" id=\"/groups/search.php?page={$i}\" href=\"#!\" onclick=\"reload_page()\">
                        <button style=\"position:relative; color:white; display:inline-block; left:10000px;\">{$visible_index}</button>
                    </a>";
                }

                if ($i >= $current_page + 5 && $i<$number_of_pages)
                {
                    echo
                    "<a style=\"position:relative; left:-10000px;\" id=\"/groups/search.php?page={$number_of_pages}\" href=\"#!\" onclick=\"reload_page()\">
                        <button style=\"position:relative; color:white; display:inline-block; position:relative; left:10000px;\">...{$visible_final_index}</button>
                    </a>";
                }
            }
        ?>
    </body>
</html>