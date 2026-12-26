<?php
    set_include_path('../../../include');
    require 'require_all.php';
    require_all('../../../include');

    error_reporting(E_ERROR | E_PARSE);
    global $group;
    $group = json_decode(file_get_contents("../../../storage/server/groups/{$_GET['group_id']}.json"));

    if (!isset($group))
    {
        if (isset($_COOKIE['user_id']))
        {
            verify_account_status("Location: ../../user/user_functions/execute_logout.php?reason=1");
            verify_account_and_account_ownership("../../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../../user/user_functions/execute_logout.php?reason=1");

            $user_file = json_decode(file_get_contents("../../../storage/users/account_database/{$_COOKIE['user_id']}.json"), true);
            if (array_search($_GET['group_id'], $user_file['groups']) === false)
            {
                redirect("Location: ../../error/not_found.php");
            }
            else
            {
                echo "<!DOCTYPE html>";
                require 'nav_menu.html';
                echo "<h1>This group you were part of doesn't exist anymore, it was most likely deleted.</h1>"
                . "<b><a href=\"/api/groups/join/leave_non_existent_group.php?group_id={$_GET['group_id']}\">Leave Group</a></b>";
                echo "</html>";
                die();
            }
        }
        else
        {
            redirect("Location: ../../error/not_found.php");
        }
    }

    global $bulletin;
    foreach ($group->bulletins as $bulletin_name => $bulletin_info)
    {
        $id = $bulletin_info->id;
        if ($_GET['bulletin_id'] == $id)
        {
            $bulletin = $bulletin_info;
        }
    }

    if (!isset($bulletin))
    {
        redirect("Location: ../../error/not_found.php");
    }

    set_include_path('../../../storage/classes/groups');
    require 'permissions.php';

    global $permissions;
    $permissions = new permissions(false, false, false, false, false, false, false, false);
    
    global $participator;
    $participator = false;

    if (isset($_COOKIE['user_id']))
    {
        verify_account_status("Location: ../../user/user_functions/execute_logout.php?reason=1");
        verify_account_and_account_ownership("../../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../../../user/user_functions/execute_logout.php?reason=1");

        foreach ($group->roles as $role_name => $role_info)
        {
            $role_members = $role_info->members;
            for ($i=0; $i<count($role_members); $i++)
            {
                if ($_COOKIE['user_id'] == $role_members[$i])
                {
                    $accessible_bulletins = $role_info->accessible_bulletins;
                    for ($i=0; $i<count($accessible_bulletins); $i++)
                    {
                        if ($bulletin->name == $accessible_bulletins[$i])
                        {
                            $participator = true;
                        }
                    }

                    $role_perms = $role_info->permissions;
                    foreach ($role_perms as $perm_name => $perm_value)
                    {
                        if ($perm_value)
                        {
                            $permissions->$perm_name = $perm_value;
                        }
                    }
                    break;
                }
            }
        }
    }
?>

<!DOCTYPE html>
<html>
    <?php
        set_include_path('../../../include');
        require 'nav_menu.html';
    ?>

    <style>
        .post_message
        {
            background-color: #202020ff;
            padding: 5px;
        }
        .message
        {
            background-color: #202020ff;
            padding: 5px;
            border: 2px solid white;
            display: block; 
        }
    </style>

    <script>
        function post()
        {
            const message_box = document.getElementById("message_box");
            var message_contents = message_box.value;
            if (!message_contents)
            {
                return;
            }
            
            $.ajax
            (
                {
                    type: "POST",
                    url: '/api/groups/bulletins/create_post.php',
                    data: 
                    {
                        group_id: <?php echo $_GET['group_id'] ?>,
                        bulletin_id: <?php echo $_GET['bulletin_id'] ?>,
                        message: message_contents
                    }
                }
            )
            .done(async function(response)
            {
                window.location.reload();
            });
        }

        function pin(state)
        {
            const message = event.target.parentNode;
            const id = message.id;

            $.ajax
            (
                {
                    type: "POST",
                    url: '/api/groups/bulletins/pin_post.php',
                    data: 
                    {
                        group_id: <?php echo $_GET['group_id'] ?>,
                        bulletin_id: <?php echo $_GET['bulletin_id'] ?>,
                        message_id: id,
                        pin_state: state
                    }
                }
            )
            .done(async function(response)
            {
                window.location.reload();
            });
        }
    </script>

    <head>
        <title><?php echo $group->name . " - " . $bulletin->name?></title>
    </head>

    <header>
        <b><a href="/groups/group.php?group_id=<?php echo $_GET['group_id']?>">Directory</a></b><hr>
        <?php
            if ($bulletin->status == "closed")
            {
                echo "<h1>This Bulletin is closed, it cannot be accessed.</h1>";
                echo "</header>";
                echo "</html>";
                die();
            }
        ?>

        <div class="pinned_messages" id="pinned"></div>
        <?php
            if ($participator && $bulletin->status == "open")
            {
                echo "<div class=\"post_message\">
                        <textarea id=\"message_box\" cols=\"100\" maxlength=\"1000\" size=\"5000\" placeholder=\"Message\" style=\"display: inline-block; vertical-align: top;\"></textarea>
                        <button onclick=\"post()\" style=\"display: inline-block; vertical-align: top;\"><big><big>Post</big></big></button>
                    </div>
                    <small><small>character limit=1000</small></small><hr>";
            }
        ?>
    </header>

    <body>
        <?php
            $POSTS_PER_PAGE = 50;
            $raw_number_of_pages = count($bulletin->posts)/$POSTS_PER_PAGE;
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

            $pinned_content = "";
            if (isset($bulletin->pinned_posts))
            {
                for ($i=0; $i<count($bulletin->pinned_posts); $i++)
                {
                    $post = $bulletin->pinned_posts[$i];
                    $poster = $post->poster_id;
                    $poster_info = json_decode(file_get_contents("../../../storage/users/account_database/{$poster}.json"), true);
                    $extended_poster_info = json_decode(file_get_contents("../../../storage/users/pages_database/{$poster}.json"), true);

                    $pinned_content = $pinned_content . 
                    "<div class=\"message\" id=\"$post->id\">
                            <div style=\"background-color: #202020ff;\">
                                <a href=\"/user/page.php?user_id={$poster_info['id']}\" target=\"_blank\"><img style=\"border: 1px solid white; padding: 1px 1px 1px 1px; display: inline;\" src={$extended_poster_info['pfp']} height=35 width=35></a>
                                <a href=\"/user/page.php?user_id={$poster_info['id']}\" target=\"_blank\" style=\"background-color: #202020ff; margin: 0px; padding: 0px; display: inline;\">{$poster_info['username']}</a>
                            </div>
                            <p style=\"background-color: #202020ff; margin: 0px; padding: 0px;\">{$post->message}</p>
                            <small style=\"background-color: #202020ff\"><small style=\"background-color: #202020ff\"><p style=\"background-color: #202020ff; margin: 0px; padding: 5px 0px 0px 0px;\">{$post->date}</p></small></small>";
                    
                    if ($permissions->pin_bulletin_messages)
                    {
                        $pinned_content = $pinned_content . 
                        "<button onclick=\"pin(0)\">Unpin</button>";
                    }
                    $pinned_content = $pinned_content . 
                    "</div>";
                }
            }

            for ($i=$POSTS_PER_PAGE*$current_page; $i<$POSTS_PER_PAGE*($current_page + 1); $i++)
            {
                if (!isset($bulletin->posts[$i]))
                {
                    break;
                }

                $post = $bulletin->posts[$i];
                $poster = $post->poster_id;
                $poster_info = json_decode(file_get_contents("../../../storage/users/account_database/{$poster}.json"), true);
                $extended_poster_info = json_decode(file_get_contents("../../../storage/users/pages_database/{$poster}.json"), true);

                if ($post->pinned)
                {
                    continue;
                }
                else
                {
                    echo "<div class=\"message\" id=\"$post->id\">
                            <div style=\"background-color: #202020ff;\">
                                <a href=\"/user/page.php?user_id={$poster_info['id']}\" target=\"_blank\"><img style=\"border: 1px solid white; padding: 1px 1px 1px 1px; display: inline;\" src={$extended_poster_info['pfp']} height=35 width=35></a>
                                <a href=\"/user/page.php?user_id={$poster_info['id']}\" target=\"_blank\" style=\"background-color: #202020ff; margin: 0px; padding: 0px; display: inline;\">{$poster_info['username']}</a>
                            </div>
                            <p style=\"background-color: #202020ff; margin: 0px; padding: 0px;\">{$post->message}</p>
                            <small style=\"background-color: #202020ff\"><small style=\"background-color: #202020ff\"><p style=\"background-color: #202020ff; margin: 0px; padding: 5px 0px 0px 0px;\">{$post->date}</p></small></small>";
                    
                    if ($permissions->pin_bulletin_messages)
                    {
                        echo "<button onclick=\"pin(1)\">Pin</button>";
                    }
                    echo "</div>";
                }
            }

            echo "<br>";
            for ($i=$current_page; $i<$current_page + 5; $i++)
            {
                $initialized_parsed_query = parse_url($_SERVER['REQUEST_URI']);
                $unparsed_query = explode('&', $initialized_parsed_query['query']);
                $parsed_query = array();

                for ($j=0; $j<count($unparsed_query); $j++)
                {
                    $query = $unparsed_query[$j];
                    $formatted_query = explode('=', $query);
                    $parsed_query[$formatted_query[0]] = $formatted_query[1];
                }
                unset($parsed_query['page']);
                $query = http_build_query($parsed_query);
                $query = explode('?', $_SERVER['REQUEST_URI'])[0] 
                . '?' 
                . $query;

                if ($current_page > 0)
                {
                    $previous_index = $i-1;
                    echo
                    "<a style=\"position:relative; left:-10000px;\" href=\"{$query}&page={$previous_index}\">
                        <button style=\"position:relative; color:white; display:inline-block; left:10000px;\">{$i}</button>
                    </a>";
                }

                $visible_index = $i+1;
                $visible_final_index = $number_of_pages - 1;

                if ($i >= $number_of_pages)
                {
                    break;
                }

                if ($i == $current_page)
                {
                    echo
                    "<a style=\"position:relative; left:-10000px;\" href=\"{$query}&page={$i}\">
                        <button style=\"position:relative; color:white; display:inline-block; left:10000px; border:2px solid white;\">{$visible_index}</button>
                    </a>";
                }
                else
                {
                    echo
                    "<a style=\"position:relative; left:-10000px;\" href=\"{$query}&page={$i}\">
                        <button style=\"position:relative; color:white; display:inline-block; left:10000px;\">{$visible_index}</button>
                    </a>";
                }

                if ($i >= $current_page + 5 && $i<$number_of_pages)
                {
                    echo
                    "<a style=\"position:relative; left:-10000px;\" href=\"{$query}&page={$number_of_pages}\">
                        <button style=\"position:relative; color:white; display:inline-block; position:relative; left:10000px;\">...{$visible_final_index}</button>
                    </a>";
                }
            }
        ?>
    </body>

    <script>
        const pinned_messages = document.getElementById('pinned');
        <?php
            if ($pinned_content == "")
            {
                echo "</script>";
                echo "</html>";
                die();
            }
        ?>
        pinned_messages.innerHTML = `<?php echo $pinned_content; ?><hr>`;
    </script>
</html>