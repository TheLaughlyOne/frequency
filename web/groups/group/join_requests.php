<?php
    set_include_path('../../../include');
    require 'require_all.php';
    require_all('../../../include');

    verify_account_status("Location: ../../user/user_functions/execute_logout.php?reason=1");
    verify_account_and_account_ownership("../../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../../user/user_functions/execute_logout.php?reason=1");

    if (!isset($_POST['role']) || !isset($_POST['group_id']))
    {
        redirect("Location: ../../error/undefined_required_parameters.php");
    }
    
    global $group;
    $group = json_decode(file_get_contents("../../../storage/server/groups/{$_POST['group_id']}.json"));

    global $role;
    $role = $_POST['role'];

    if (authenticate_group_permission($group, $role, $_COOKIE['user_id'], "handle_join_requests"))
    {
        goto non_admin;
    }

    authenticate_group_admin($group, $role, $_COOKIE['user_id']);
    non_admin:
?>

<!DOCTYPE html>
<html>
    <?php
        set_include_path('../../../include');
        require 'nav_menu.html';
    ?>

    <head>
        <title><?php echo $group->name?>'s Join Requests</title>
        <style>
            .requests_list
            {
                background-color: #2c2c2cff;
                padding: 5px;
                border: 2px solid white;               
            }
            .request
            {
                background-color: #3a3a3aff;
                padding: 2px;
                border: 2px solid white;     
            }
        </style>
    </head>

    <header>
        <h2><?php echo $group->name?>'s Join Requests</h2><hr>
    </header>

    <script>
        function destroy_request_object()
        {
            event.target.parentNode.parentNode.remove();
        }

        function accept(accepted_user)
        {
            destroy_request_object();
            $.ajax
            (
                {
                    type: "POST",
                    url: '/api/groups/join/request_response_handler.php',
                    data: 
                    {
                        group_id: <?php echo $_POST['group_id'] ?>,
                        role: JSON.stringify(<?php echo $role ?>),
                        accepted_id: accepted_user,
                        action: "accept"
                    }
                }
            )
            .done(async function(response)
            {
                return;
            });
        }

        function deny(denied_user)
        {
            destroy_request_object();
            $.ajax
            (
                {
                    type: "POST",
                    url: '/api/groups/join/request_response_handler.php',
                    data: 
                    {
                        group_id: <?php echo $_POST['group_id'] ?>,
                        role: JSON.stringify(<?php echo $role ?>),
                        denied_id: denied_user,
                        action: "deny"
                    }
                }
            )
            .done(async function(response)
            {
                return;
            });
        }

        function convert_query_string_into_object(query_string)
        {
            var queries = query_string.split('&');
            var query_array = {};

            for (let i=0; i<queries.length; i++)
            {
                var query = queries[i];
                const divided_query = query.split('=');

                const parameter = divided_query[0];
                const value = divided_query[1];
                query_array[parameter] = value;
            }

            return query_array;
        }

        function reverse_query_string_conversion(formatted_query)
        {
            var new_query = "";
            var i=0;

            for (let query_key in formatted_query)
            {
                const string_query = query_key + "=" + formatted_query[query_key];
                if (i == 0)
                {
                    new_query += '?' + string_query;
                }
                else
                {
                    new_query += '&' + string_query;
                }
                i++;
            }

            return new_query;
        }

        function search()
        {
            const form = event.target;
            const element = form.querySelector("#searchbox");

            var values = [];
            values.push(encodeURIComponent(element.name) + '=' + encodeURIComponent(element.value));
            form.action = window.location.href.split('#!')[0];

            var query_string = form.action.split("?")[1];
            if (!(query_string))
            {
                if (form.action.search(/[?]/) != -1)
                {
                    form.action += '&' + values.join('&');
                }
                else
                {
                    form.action += '?' + values.join('&');
                }

                form.submit();
                return;
            }
            
            query_string += "&" + values.join('&');
            var formatted_query = convert_query_string_into_object(query_string);
            var final_string = reverse_query_string_conversion(formatted_query);
            form.action = form.action.split("?")[0] + final_string;
            form.submit();
        }
    </script>

    <body>
        <div class="requests_list">
            <center>
                <form method="POST" action="join_requests.php" style="background-color: #2c2c2cff" onsubmit="search()">
                    <input type="search" id="searchbox" autocorrect="off" autocapitalize="none" spellcheck="false" name="q" size="100" placeholder="<?php if(isset($_GET['q'])){ echo $_GET['q']; }else{ echo "username"; }?>">
                    <input type="hidden" name="role" value=<?php echo $role?>>
                    <input type="hidden" name="group_id" value="<?php echo $_POST['group_id']?>">
                </form>
            </center><br>

            <?php
                $requesters = $group->join_request_queue;
                if (isset($_GET['q']))
                {
                    for ($i=0; $i<count($requesters); $i++)
                    {
                        $requester_username = get_username_from_id("../../../storage/users/account_database", $requesters[$i]);
                        if (!($requester_username))
                        {
                            unset($requesters[$i]);
                            $requesters = array_values($requesters);
                        }
                        else if (strpos($requester_username, $_GET['q']) !== false)
                        {
                            continue;
                        }
                        else
                        {
                            unset($requesters[$i]);
                            $requesters = array_values($requesters);
                        }
                    }
                }

                $REQUESTS_PER_PAGE = 20;
                $raw_number_of_pages = count($requesters)/$REQUESTS_PER_PAGE;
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

                for ($i=$REQUESTS_PER_PAGE*$current_page; $i<$REQUESTS_PER_PAGE*($current_page + 1); $i++)
                {
                    if (!isset($requesters[$i]))
                    {
                        break;
                    }

                    $requester = $requesters[$i];
                    $requester_info = json_decode(file_get_contents("../../../storage/users/account_database/{$requester}.json"), true);
                    $extended_requester_info = json_decode(file_get_contents("../../../storage/users/pages_database/{$requester}.json"), true);

                    echo "<div class=\"request\">
                        <img style=\"border: 1px solid white; padding: 1px 1px 1px 1px; margin: 2px;\" src={$extended_requester_info['pfp']} height=50 width=50>
                        <h3 style='background-color: inherit; margin: 2px;'>{$requester_info['username']}</h3>";
                    echo "<button onclick=\"accept({$requester})\"><b>Accept</b></button>";
                    echo "<button onclick=\"deny({$requester})\"><b>Deny</b></button>";
                    echo "</div>";
                }
                echo "<br>";

                for ($i=$current_page; $i<$current_page + 5; $i++)
                {
                    $visible_index = $i+1;
                    $visible_final_index = $number_of_pages - 1;

                    if ($i >= $number_of_pages)
                    {
                        break;
                    }

                    echo
                    "<a style=\"position:relative; left:-10000px;\" id=\"/groups/group/join_requests.php?page={$i}\" href=\"#!\" onclick=\"reload_page()\">
                        <button style=\"position:relative; color:white; display:inline-block; left:10000px;\">{$visible_index}</button>
                    </a>";

                    if ($i >= $current_page + 5 && $i < $number_of_pages)
                    {
                        echo
                        "<a style=\"position:relative; left:-10000px;\" id=\"/groups/group/join_requests.php?page={$number_of_pages}\" href=\"#!\" onclick=\"reload_page()\">
                            <button style=\"position:relative; color:white; display:inline-block; position:relative; left:10000px;\">...{$visible_final_index}</button>
                        </a>";
                    }
                }
            ?>
        </div>
    </body>
</html>