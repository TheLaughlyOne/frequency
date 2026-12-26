<?php
    set_include_path('../../include');
    require 'require_all.php';
    require_all('../../include');

    verify_account_status("Location: ../error/undefined_required_parameters.php");
    verify_account_and_account_ownership("../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../user/user_functions/execute_logout.php?reason=1");

    global $pool;
    global $pool_members;
    global $inverse_pool_table;
?>

<!DOCTYPE html>
<html>
    <head>
        <title>Friends</title>
        <style>
            .friends_list
            {
                overflow: auto;
                background-color: #202020ff;
            }

            .request_interface
            {
                border: 2px solid white;
                background-color: #131313ff;
                display: inline-block;
                padding: 3px 3px 3px 3px;
                margin-right: 10px;
                margin-left: 2px;
                margin-bottom: 10px;
            }

            html button
            {
                background-color: #131313ff;
            }
        </style>
    </head>

    <?php
        set_include_path('../../include');
        require 'nav_menu.html';
    ?>

    <body>
        <small>
            <div id="send_request_area">
                <p><b>Username</b></p>
                <textarea rows="1" cols="50" maxlength="25" id="friend_box" name="friend_box"></textarea><br>
                <button style="background-color: black;" id="send_friend_request">Send</button>
            </div>
        </small><hr>

        <div class="friends_list">
            <a href="request.php" id="friends"><button>Friends</button></a>
            <a href="request.php?friend_pool=requests" id="requests"><button>Sent Requests</button></a>
            <a href="request.php?friend_pool=received" id="received"><button>Received Requests</button></a><br><br>

            <?php
                $username = get_username_from_id('../../storage/users/account_database', $_COOKIE['user_id']);
                $user_file = get_userfile_from_username('../../storage/users/user_conversion_tables/username_to_userfile_database.json', $username)[0];
                $readable_user_file = json_decode(file_get_contents('../' . $user_file), true);
                $readable_friend_data = json_decode(file_get_contents('../' . $readable_user_file['friend_file']), true);

                $friend_data = array(
                    "friends" => $readable_friend_data['friends'],
                    "requests" => $readable_friend_data['sent_requests'],
                    "received" => $readable_friend_data['received_requests']
                );

                function display_friend_data($data, $pool = "friends")
                {
                    if (!isset($data[$pool]))
                    {
                        return;
                    }

                    $selected_data = $data[$pool];
                    for ($i=0; $i<count($selected_data); $i++)
                    {
                        $username = get_username_from_id('../../storage/users/account_database', $selected_data[$i]);
                        $page_data = json_decode(file_get_contents("../../storage/users/pages_database/{$selected_data[$i]}.json"), true);

                        echo "<div class=\"request_interface\">
                                <img style=\"border: 1px solid white; padding: 1px 1px 1px 1px; display: inline;\" src={$page_data['pfp']} height=50 width=50>
                                <small style=\"background-color: inherit; display: inline;\">
                                    <a href=\"/user/page.php?user_id={$selected_data[$i]}\" style=\"background-color: inherit; display: inline;\" target=\"_blank\">
                                        <p style=\"background-color: inherit; display: inline;\">{$username}
                                        </p>
                                    </a>
                                </small>";

                        if ($pool == "friends")
                        {
                            echo "<button style=\"background-color: inherit; display: block;\" name=\"{$selected_data[$i]}\" id=\"unfriend_{$i}\">Unfriend</button>";
                            continue;
                        }
                        elseif ($pool == "requests")
                        {
                            echo "<button style=\"background-color: inherit; display: block;\" name=\"{$selected_data[$i]}\" id=\"unsend_{$i}\">Unsend</button>";
                        }
                        elseif ($pool == "received")
                        {
                            echo "<div style=\"background-color: inherit\">";
                            echo "<button style=\"background-color: inherit; display: inline;\" name=\"$selected_data[$i]\" id=\"accept_{$i}\">Accept</button>";
                            echo "<button style=\"background-color: inherit; display: inline;\" name=\"$selected_data[$i]\" id=\"deny_{$i}\">Deny</button>";
                            echo "</div>";
                        }

                        echo "</div>";
                    }
                }

                if (isset($_GET['friend_pool']))
                {
                    $pool = $_GET['friend_pool'];
                    display_friend_data($friend_data, $pool);
                }
                else
                {
                    $pool = "friends";
                    display_friend_data($friend_data);
                }
                $pool_members = count($friend_data[$pool]);
                $inverse_pool_table = array(
                    "received" => "sent",
                    "requests" => "received",
                    "friends" => "friends"
                )
            ?>
        </div>

        <script>
            const send_friend_request = document.getElementById('send_friend_request');
            const friend_textbox = document.getElementById('friend_box');

            async function sleep(ms)
            {
                return new Promise((resolve) => setTimeout(resolve, ms));
            }

            send_friend_request.onclick = function()
            {
                if (document.getElementById("response_panel") !== null)
                {
                    const old_response_panel = document.getElementById("response_panel");
                    old_response_panel.remove();
                }
                
                if (friend_textbox.value == "" || friend_textbox.value == null)
                {
                    return;
                }

                var friend_input = friend_textbox.value;
                $.ajax
                (
                    {
                        type: "POST",
                        url: '/api/friends/friend_request.php',
                        data: 
                        {
                            requested_username: friend_input,
                            requester: <?php echo $_COOKIE['user_id'] ?>
                        }
                    }
                )
                .done(async function(response)
                {
                    const response_panel = document.createElement("p");
                    response_panel.innerHTML = response;
                    response_panel.id = "response_panel";

                    const send_request_area = document.getElementById('send_request_area');
                    send_request_area.appendChild(response_panel);

                    await sleep(5000);
                    response_panel.remove();
                });
            }
        </script>

        <script>
            var pool = "<?php echo $pool?>";
            var pool_members = <?php echo $pool_members?>;
            var stem;

            const selected_pool_button = document.getElementById(pool);
            selected_pool_button.style.outline = "1px solid white";

            function deny_friend_request()
            {
                const denied_request = event.target;
                $.ajax
                (
                    {
                        type: "POST",
                        url: '/api/friends/response_handler.php',
                        data: 
                        {
                            indicator: "Deny",
                            on_behalf_of: denied_request.name,
                            requester: <?php echo $_COOKIE['user_id'] ?>,
                            pool: "<?php echo $pool ?>_requests",
                            inverse_pool: "<?php echo $inverse_pool_table[$pool] ?>_requests"
                        }
                    }
                )
                denied_request.parentNode.parentNode.remove();
            }

            function accept_friend_request()
            {
                const accepted_request = event.target;
                $.ajax
                (
                    {
                        type: "POST",
                        url: '/api/friends/response_handler.php',
                        data: 
                        {
                            indicator: "Accept",
                            on_behalf_of: accepted_request.name,
                            requester: <?php echo $_COOKIE['user_id'] ?>,
                            pool: "<?php echo $pool ?>_requests",
                            inverse_pool: "<?php echo $inverse_pool_table[$pool] ?>_requests"
                        }
                    }
                )
                accepted_request.parentNode.parentNode.remove();
            }

            function unsend_friend_request()
            {
                const unsent_request = event.target;
                $.ajax
                (
                    {
                        type: "POST",
                        url: '/api/friends/response_handler.php',
                        data: 
                        {
                            indicator: "Unsend",
                            on_behalf_of: unsent_request.name,
                            requester: <?php echo $_COOKIE['user_id'] ?>,
                            pool: "sent_requests",
                            inverse_pool: "<?php echo $inverse_pool_table[$pool] ?>_requests"
                        }
                    }
                )
                unsent_request.parentNode.remove();
            }

            function unfriend()
            {
                const unfriend_request = event.target;
                $.ajax
                (
                    {
                        type: "POST",
                        url: '/api/friends/response_handler.php',
                        data: 
                        {
                            indicator: "Unfriend",
                            on_behalf_of: unfriend_request.name,
                            requester: <?php echo $_COOKIE['user_id'] ?>,
                            pool: "friends",
                            inverse_pool: "<?php echo $inverse_pool_table[$pool] ?>"
                        }
                    }
                )
                unfriend_request.parentNode.remove();
            }

            let stem_functions =
            {
                unsend_: unsend_friend_request,
                accept_: accept_friend_request,
                deny_: deny_friend_request,
                unfriend_: unfriend
            };

            if (pool == "requests")
            {
                stem = ["unsend_"];
            }
            else if (pool == "received")
            {
                stem = ["accept_", "deny_"];
            }
            else
            {
                stem = ["unfriend_"];
            }

            for (var i=0; i<pool_members; i++)
            {
                for (var j=0; j<stem.length; j++)
                {
                    const pool_object = document.getElementById(stem[j].concat(i.toString()));
                    pool_object.onclick = stem_functions[stem[j]];
                }
            }
        </script>
    </body>
</html>