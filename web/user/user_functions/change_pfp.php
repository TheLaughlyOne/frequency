<?php
    set_include_path('../../../include');
    require 'require_all.php';
    require_all('../../../include');

    $whose_pfp = $_POST['location'];
    if (!verify_account_and_account_ownership("../../../storage/users/account_database/", $whose_pfp, null))
    {
        redirect("Location: ../../error/unauthorized.php");
    }
    $page_data = json_decode(file_get_contents("../../../storage/users/pages_database/{$whose_pfp}.json"), true);

    $target_dir = '../../content/uploads/pfp/';
    $image_id = count_directory_files($target_dir);

    $target_file = $target_dir . "{$image_id}" . basename($_FILES['new_pfp']['name']);
    $upload_OK = 1;
    move_uploaded_file($_FILES['new_pfp']['tmp_name'], $target_file);

    $page_data['pfp'] = $target_file;
    $updated_page_data = json_encode($page_data);
    file_put_contents("../../../storage/users/pages_database/{$whose_pfp}.json", $updated_page_data);

    redirect("Location: ../page.php?user_id=$whose_pfp");
?>