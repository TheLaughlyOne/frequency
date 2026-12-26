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
    <?php
        $post_file = "../../../../storage/users/forum_database/posts/{$subforum}/{$_GET['post_id']}.json";
        $post_file_contents = file_get_contents($post_file);
        $readable_post_file_contents = json_decode($post_file_contents, true);

        $page_file = $readable_post_file_contents['poster']['page_file'];
        $page_file_contents = file_get_contents($page_file);
        $readable_page_file_contents = json_decode($page_file_contents, true);
    ?>

    <head>
        <title><?php echo $readable_post_file_contents['post_name']?></title>
        <style>
            .user_visual
            {
                display: inline-block;
                background-color: inherit;
            }
            .text_contents
            {
                vertical-align: top;
                display: inline-block;
                background-color: inherit;
            }
            .total
            {
                background-color: #1b1b1bff;
                display: block;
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
        <?php
            echo 
            "<b>";
            
            echo "<a href=\"/forums/introduction.php\" style=\"display: inline\">forums</a>" 
            . "<p style=\"display: inline\"> >> </p>"
            . "<a href=\"/forums/subforums/{$subforum}/view.php\" style=\"display: inline\">{$subforum}</a>"
            . "<p style=\"display: inline\"> >> </p>"
            . "<a href=\"{$_SERVER['REQUEST_URI']}\" style=\"display: inline\">{$readable_post_file_contents['post_name']}</a>";

            echo "</b>";
        ?>

        <h1><?php echo $readable_post_file_contents['post_name']?></h1>
        <?php
            if (!isset($_GET['page']) || $_GET['page'] == 0)
            {
                echo 
                "<div class=\"total\" id=\"p0\">
                    <b style=\"background-color: inherit;\"><p style=\"background-color: inherit;\">{$readable_post_file_contents['time_of_post']}</p></b>    
                    <div class=\"user_visual\">
                    <img style=\"border: 1px solid white; padding: 1px 1px 1px 1px;\" src={$readable_page_file_contents['pfp']} height=90 width=90><br>
                    <b style=\"background-color: inherit;\"><a style=\"background-color: inherit;\" href=\"{$readable_post_file_contents['poster']['page_link']}\">{$readable_post_file_contents['poster']['username']}</a></b>";

                if (!($readable_page_file_contents['blurb'] == "Blurb not edited yet."))
                {
                    echo 
                    "<small style=\"background-color: inherit;\"><p style=\"background-color: inherit;\">\"{$readable_page_file_contents['blurb']}\"</p></small>";
                }

                echo
                    "<small style=\"background-color: inherit;\"><p style=\"background-color: inherit;\">Joined: {$readable_page_file_contents['creation_date']}</p></small>
                </div>
                <div class=\"text_contents\">
                    <p style=\"display: table-cell; vertical-align: top; background-color: inherit;\">{$readable_post_file_contents['post_contents']}</p>
                </div><br>";

                display_based_on_user_level("<button id=\"r0\" name=\"reply\">Reply</button><br>", $level);
                echo "</div><hr>";
            }
        ?>
    </header>

    <?php
        $REPLIES_PER_PAGE = 75;
        $current_page;
        $raw_number_of_pages = count($readable_post_file_contents['replies'])/$REPLIES_PER_PAGE;

        $number_of_pages = ceil($raw_number_of_pages);
        $current_final_page = floor($raw_number_of_pages);

        if (!isset($_GET['page']))
        {
            $current_page = 0;
        }
        else
        {
            $current_page = $_GET['page'];
        }

        for ($i=$REPLIES_PER_PAGE*$current_page; $i<$REPLIES_PER_PAGE*($current_page + 1); $i++)
        {
            if (!isset($readable_post_file_contents['replies'][$i]))
            {
                break;
            }

            $replier_page_file = json_decode(file_get_contents($readable_post_file_contents['replies'][$i]['replier']['page_file']), true);
            $id_index = $i+1;
            echo 
            "<div class=\"total\" id=\"p{$id_index}\">
                <b style=\"background-color: inherit;\"><p style=\"background-color: inherit;\">{$readable_post_file_contents['replies'][$i]['time_of_reply']}</p></b>";

            if (isset($readable_post_file_contents['replies'][$i]['replying_to']))
            {
                echo
                "<a style=\"background-color: inherit;\" href=\"{$_SERVER['REQUEST_URI']}#{$readable_post_file_contents['replies'][$i]['replying_to']}\">
                    <blockquote style=\"background-color: #202020ff; text-align: center;\">
                        <small style=\"background-color: #202020ff;\">{$readable_post_file_contents['replies'][$i]['replying_to_text']}</small>
                    </blockquote>
                </a>";
            }

            echo
            "<div class=\"user_visual\">
                <img style=\"border: 1px solid white; padding: 1px 1px 1px 1px;\" src={$replier_page_file['pfp']} height=90 width=90><br>
                <b style=\"background-color: inherit;\"><a style=\"background-color: inherit;\" href=\"{$readable_post_file_contents['replies'][$i]['replier']['page_link']}\">{$readable_post_file_contents['replies'][$i]['replier']['username']}</a></b>";
            
            if (!($readable_page_file_contents['blurb'] == "Blurb not edited yet."))
            {
                echo "<small style=\"background-color: inherit;\"><p style=\"background-color: inherit;\">\"{$replier_page_file['blurb']}\"</p></small>";
            }

            echo
                "<small style=\"background-color: inherit;\"><p style=\"background-color: inherit;\">Joined: {$readable_post_file_contents['replies'][$i]['replier']['join_date']}</p></small>  
            </div>
            <div class=\"text_contents\">
                    <p style=\"display: table-cell; vertical-align: top; background-color: inherit;\">{$readable_post_file_contents['replies'][$i]['reply_contents']}</p>
            </div><br>";

            display_based_on_user_level("<button id=\"r{$id_index}\" name=\"Reply\">reply</button><br>", $level);
            echo "</div><hr>";
        }

        echo
        "<small><small><p>All dates are in UTC.</p></small></small>";;

        for ($i=0; $i<$number_of_pages; $i++)
        {
            echo
            "<a href=\"show_post.php?post_id={$_GET['post_id']}&page={$i}\">
                <button style="," color:white; display:inline;>",$i+1,"</button>
            </a>";
        }
    ?>

    <script type="module">
        import {check_cookie, get_cookie_value} from '/js_include/cookie_functions.js';
        
        function show_reply_panel(button_used)
        {
            if (document.getElementById("reply_area") !== null || document.getElementById("submit") !== null || document.getElementById("cancel") !== null)
            {
                const old_reply_panel = document.getElementById("reply_area");
                old_reply_panel.remove();

                const old_submit_button = document.getElementById("submit");
                old_submit_button.remove();

                const old_cancel_button = document.getElementById("cancel");
                old_cancel_button.remove();

                const text_break = document.getElementById("break");
                text_break.remove();
            }

            var reply_button_id = button_used.id;
            var post_being_replied_to_id = reply_button_id.replace('r', 'p');
            const post_being_replied_to = document.getElementById(post_being_replied_to_id);

            const reply_panel = document.createElement("textarea");
            reply_panel.rows = 10;
            reply_panel.cols= 100;
            reply_panel.maxlength = 1500;
            reply_panel.id = "reply_area";
            post_being_replied_to.appendChild(reply_panel);

            const text_break = document.createElement("br");
            text_break.id = "break";
            post_being_replied_to.appendChild(text_break);

            const submit_button = document.createElement("button");
            submit_button.id = "submit";
            submit_button.innerText = "submit";
            post_being_replied_to.appendChild(submit_button);

            const cancel_button = document.createElement("button");
            cancel_button.id = "cancel";
            cancel_button.innerText = "cancel";
            post_being_replied_to.appendChild(cancel_button);

            submit_button.onclick = function()
            {
                if (reply_panel.value == "" || reply_panel.value == null)
                {
                    return;
                }

                var reply_text = reply_panel.value;
                var reply = new FormData();
                var post_being_replied_to_text = post_being_replied_to.querySelector(".text_contents").children[0].innerText;

                reply.append('text', reply_text);
                reply.append('replying_to', post_being_replied_to_id);
                reply.append('replying_to_text', post_being_replied_to_text);
                reply.append('being_replied_to_link', post_being_replied_to.querySelector(".user_visual").children[2].children[0].href);
                reply.append('being_replied_to_name', post_being_replied_to.querySelector(".user_visual").children[2].children[0].innerText);
                reply.append('post_title', "<?php echo $readable_post_file_contents['post_name']?>");
                reply.append('user', get_cookie_value("user_id"));
                reply.append('location', <?php echo $_GET['post_id']?>);
                reply.append('subforum', "<?php echo $subforum?>");
                reply.append('post_file', "<?php echo $post_file?>");
                reply.append('page', "<?php echo $current_final_page?>");

                fetch('/forums/subforums/subforum_functions/reply_handler.php', { method: 'POST', body: reply })
                .then(function(response)
                {
                    return response.text();
                })
                .then(function()
                {
                    location.reload();
                });
            }

            cancel_button.onclick = function()
            {
                reply_panel.remove();
                submit_button.remove();
                cancel_button.remove();
                text_break.remove();
            }
        }

        var reply_buttons = document.getElementsByName("reply");
        for (let i=0; i<reply_buttons.length; i++)
        {
            reply_buttons[i].onclick = function(){show_reply_panel(reply_buttons[i])};
        }
    </script>
</html>