<?php
    set_include_path('../../../../include');
    require 'require_all.php';
    require_all('../../../../include');

    verify_account_status("Location: ../../../user/user_functions/execute_logout.php?reason=1");
    verify_account_and_account_ownership("../../../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../../../user/user_functions/execute_logout.php?reason=1");
?>

<!DOCTYPE html>
<html>
    <?php
        set_include_path('../../../../include');
        require 'nav_menu.html';

        set_include_path('../../forum_include');
        require 'forum_nav.html';
        set_include_path('../../../../include');
    ?>

    <head>
        <title>Create A Post!</title>
    </head>

    <header>
        <h1>Create Post</h1>
        <form action="/forums/subforums/subforum_functions/post_handler.php" method="POST">
            <b><label for="post_name">Title</label></b><br>
            <textarea rows="1" cols="80" maxlength="50" id="name" name="post_name"></textarea><br><br>

            <b><label for="post_contents">Text</label></b><br>
            <textarea rows="10" cols="100" maxlength="15000" id="contents" name="post_contents"></textarea><br>
            <small><small><i><p>character limit=15000</p></i></small></small><br>

            <input type="hidden" name="subforum" value="<?php echo basename(getcwd())?>">
            <button type="submit">Post</button>
        </form>
    </header>
</html>