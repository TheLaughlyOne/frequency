<?php
    set_include_path('../../../../include');
    require 'require_all.php';
    require_all('../../../../include');

    verify_account_status("Location: ../../../error/undefined_required_parameters.php");
    verify_account_and_account_ownership("../../../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../../../user/user_functions/execute_logout.php?reason=1");

    if (!(isset($_POST['text']) && isset($_POST['replying_to']) && isset($_POST['user'])))
    {
        die();
    }

    set_include_path('../../../../storage/classes/forums');
    require 'reply.php';
    require 'poster.php';

    $reply = new reply();
    $reply->reply_contents = $_POST['text'];

    if ($_POST['replying_to'] == "p0")
    {
        $reply->replying_to = null;
    }
    else
    {
        $reply->replying_to = $_POST['replying_to'];
    }

    $username = get_username_from_id('../../../../storage/users/account_database', $_POST['user']);
    $user_file_path = '../../../' . get_userfile_from_username('../../../../storage/users/user_conversion_tables/username_to_userfile_database.json', $username)[0];
    $json_user_file_contents = file_get_contents($user_file_path);
    $readable_user_file_contents = json_decode($json_user_file_contents, true);

    $replier = new poster();
    $replier->username = $readable_user_file_contents['username'];
    $replier->page_link = "/user/page.php?user_id={$_POST['user']}";

    $replier_page_file = '../../../' . $readable_user_file_contents['page'];
    $readable_replier_page_file = json_decode(file_get_contents($replier_page_file), true);

    $replier->join_date = $readable_replier_page_file['creation_date'];
    $replier->page_file = $replier_page_file;

    $reply->replier = $replier;

    date_default_timezone_set('UTC');
    $reply->time_of_reply = date("Y-m-d h:i a");
    $reply->replying_to_text = $_POST['replying_to_text'];

    $array_formatted_reply = convert_complex_object_to_array($reply);

    $post_file = "../../../../storage/users/forum_database/posts/{$_POST['subforum']}/{$_POST['location']}.json";
    $post_file_contents = file_get_contents($post_file);
    $readable_post_file_contents = json_decode($post_file_contents, true);

    array_push($readable_post_file_contents['replies'], $array_formatted_reply);
    $reply_id = count($readable_post_file_contents['replies']) % 50;

    $json_formatted_file_contents = json_encode($readable_post_file_contents);
    file_put_contents($post_file, $json_formatted_file_contents);

    $readable_post_file_contents = json_decode(file_get_contents($_POST['post_file']), true);
    $readable_post_file_contents['last_activity'] = $reply->time_of_reply;

    $updated_post_file_contents = json_encode($readable_post_file_contents);
    file_put_contents($_POST['post_file'], $updated_post_file_contents);

    $converted_id = (int) $_POST['location'];
    $queue = json_decode(file_get_contents("../../../../storage/users/forum_database/posts/{$_POST['subforum']}/post_queue.json"), true);
    $current_post_index = array_search($converted_id, $queue, true);

    unset($queue[$current_post_index]);

    $queue = array_values($queue);
    array_unshift($queue, $converted_id);
    $updated_queue = json_encode($queue);
    file_put_contents("../../../../storage/users/forum_database/posts/{$_POST['subforum']}/post_queue.json", $updated_queue);

    $activity_data = ['activity' => array(
                        'link' => "../forums/subforums/{$_POST['subforum']}/show_post.php?post_id={$converted_id}&page={$_POST['page']}#p{$reply_id}", 
                        'contents' => $reply->reply_contents,
                        'original_post' => "../forums/subforums/{$_POST['subforum']}/show_post.php?post_id={$converted_id}",
                        'original_title' => $_POST['post_title'],
                        'being_replied_to' => array($_POST['being_replied_to_link'], $_POST['being_replied_to_name'], $_POST['replying_to'])),
                     'user_cookies' => $_COOKIE,
                     'type' => "Reply"];

    set_include_path('../../../../web/api/activities');
    require 'request_new_activity.php';

    request_new_activity($activity_data);
?>