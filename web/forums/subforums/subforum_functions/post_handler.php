<?php
    set_include_path('../../../../include');
    require 'require_all.php';
    require_all('../../../../include');

    verify_account_status("Location: ../../../error/undefined_required_parameters.php");
    verify_account_and_account_ownership("../../../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../../../user/user_functions/execute_logout.php?reason=1");

    if (!(isset($_POST['post_name']) && isset($_POST['post_contents']) && isset($_POST['subforum'])))
    {
        die();
    }
    $MAX_POSTS = 15000;

    $name = $_POST['post_name'];
    $contents = $_POST['post_contents'];
    $subforum = $_POST['subforum'];
    $info = array(
        "name" => $name,
        "contents" => $contents,
        "subforum" => $subforum
    );

    function check_subforum_validity($validity_file, $post_info)
    {
        $readable_validity_file = json_decode($validity_file, true);
        if (isset($readable_validity_file[$post_info['subforum']]))
        {
            if ($readable_validity_file[$post_info['subforum']] == "available")
            {
                return true;
            }
            else
            {
                return false;
                die();
            }
        }
        else
        {
            return false;
            die();
        }
    }

    $validity_file = '../../../../storage/users/forum_database/available_subforums.json';
    $validity_contents = file_get_contents($validity_file);

    check_subforum_validity($validity_contents, $info);
    $posts_directory = "../../../../storage/users/forum_database/posts/{$info['subforum']}";
    $post_id = count_directory_files($posts_directory) - 1;

    set_include_path('../../../../storage/classes/forums');
    require 'post.php';
    require 'poster.php';

    $post = new post();
    $post->post_name = $info['name'];
    $post->post_contents = $info['contents'];
    $post->subforum = $info['subforum'];
    $post->post_id = $post_id;

    date_default_timezone_set('UTC');
    $post->time_of_post = date("Y-m-d h:i a");
    $post->last_activity = $post->time_of_post;
    $post->replies = array();

    $username = get_username_from_id('../../../../storage/users/account_database', $_COOKIE['user_id']);
    $user_file_path = '../../../' . get_userfile_from_username('../../../../storage/users/user_conversion_tables/username_to_userfile_database.json', $username)[0];
    $json_user_file_contents = file_get_contents($user_file_path);
    $readable_user_file_contents = json_decode($json_user_file_contents, true);

    $poster = new poster();
    $poster->username = $readable_user_file_contents['username'];
    $poster->page_link = "/user/page.php?user_id={$_COOKIE['user_id']}";

    $poster_page_file = '../../../' . $readable_user_file_contents['page'];
    $readable_poster_page_file = json_decode(file_get_contents($poster_page_file), true);

    $poster->join_date = $readable_poster_page_file['creation_date'];
    $poster->page_file = $poster_page_file;
    $post->poster = $poster;

    $array_formatted_post = convert_complex_object_to_array($post);
    $json_encoded_post = json_encode($array_formatted_post);

    file_put_contents("../../../../storage/users/forum_database/posts/{$info['subforum']}/{$post->post_id}.json", $json_encoded_post);

    $queue = json_decode(file_get_contents("../../../../storage/users/forum_database/posts/{$info['subforum']}/post_queue.json"), true);
    array_unshift($queue, $post->post_id);

    if (count($queue) > $MAX_POSTS)
    {
        array_pop($queue);
    }

    $updated_queue = json_encode($queue);
    file_put_contents("../../../../storage/users/forum_database/posts/{$info['subforum']}/post_queue.json", $updated_queue);

    $activity_data = ['activity' => array(
                        'link' => "../forums/subforums/{$post->subforum}/show_post.php?post_id={$post->post_id}", 
                        'title' => $post->post_name, 
                        'contents' => $post->post_contents
                    ),
             'user_cookies' => $_COOKIE,
             'type' => "Post"];

    set_include_path('../../../../web/api/activities');
    require 'request_new_activity.php';

    request_new_activity($activity_data);
    redirect("Location: ../{$post->subforum}/show_post.php?post_id={$post->post_id}");
?>