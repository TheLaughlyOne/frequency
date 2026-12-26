<?php
    set_include_path('../../../include');
    require 'require_all.php';
    require_all('../../../include');

    $new_blurb = $_POST['replace'];
    $whose_blurb = $_POST['location'];

    if (!verify_account_and_account_ownership("../../../storage/users/account_database/", $whose_blurb, null))
    {
        redirect("Location: ../../error/unauthorized.php");
    }
    $page_data = json_decode(file_get_contents("../../../storage/users/pages_database/{$whose_blurb}.json"), true);

    $page_data['blurb'] = $new_blurb;
    $updated_page_data = json_encode($page_data);
    file_put_contents("../../../storage/users/pages_database/{$whose_blurb}.json", $updated_page_data);
?>