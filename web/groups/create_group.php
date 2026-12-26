<?php
    set_include_path('../../include');
    require 'require_all.php';
    require_all('../../include');

    verify_account_status("Location: ../user/user_functions/execute_logout.php?reason=1");
    verify_account_and_account_ownership("../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../user/user_functions/execute_logout.php?reason=1");
?>

<!DOCTYPE html>
<html>
    <?php
        set_include_path('../../include');
        require 'nav_menu.html';
    ?>

    <head>
        <title>Create Group</title>
    </head>

    <header>
        <h1>Create a Group</h1>
    </header>

    <body>
        <div id="group_info_submission">
            <p><b>Name:</b></p>
            <input size="75" maxlength="50" id="group_name" name="name"><br>
            <small><small><p>character limit: 50</p></small></small>

            <p><b>Description:</b></p>
            <textarea rows="10" cols="100" maxlength="2000" id="group_description" name="description"></textarea><br>
            <small><small><p>character limit: 2000</p></small></small>

            <p><b>Emblem:</b></p>
            <input type="file" id="emblem" name="emblem" accept="image/*" required>
            <small><small><p>Image should be at least 100x100 and roughly a square to be displayed properly, the upload size limit is 5MB</p></small></small><hr>

            <button style="background-color: black;" id="create_group">Create</button>
            <small><small><p>All fields need to be filled out</p></small></small>
        </div>
    </body>

    <script>
        const create_group = document.getElementById("create_group")
        async function sleep(ms)
        {
            return new Promise((resolve) => setTimeout(resolve, ms));
        }

        async function show_error()
        {
            if (document.getElementById("error"))
            {
                document.getElementById("error").remove();
            }

            const error = document.createElement("p");
            error.id = "error";
            error.innerHTML = "<b>Error: Either one or more fields are empty or you have inputted something invalid (like a name/description too long or you uploaded an image too large).</b>";
            document.body.appendChild(error);

            await sleep(5000);
            error.remove();
        }

        create_group.onclick = function()
        {
            var name = document.getElementById("group_name").value;
            var description = document.getElementById("group_description").value;
            var emblem = document.getElementById("emblem").files[0];
            var group = new FormData();

            if (!name || !description || !emblem)
            {
                show_error();
                return;
            }

            group.append('group_name', name);
            group.append('group_description', description);
            group.append('group_emblem', emblem);

            $.ajax
            (
                {
                    type: "POST",
                    url: '/api/groups/make_group.php',
                    data: group
                }
            )
            .done(function(response)
            {
                if (!response)
                {
                    show_error();
                    return;
                }
                document.location.href = "/groups/group.php?group_id=" + response;
            });
        }
    </script>
</html>