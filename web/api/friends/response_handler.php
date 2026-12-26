<?php
    set_include_path('../../../include');
    require 'require_all.php';
    require_all('../../../include');

    verify_account_status("Location: ../../../error/undefined_required_parameters.php");
    verify_account_and_account_ownership("../../../storage/users/account_database/", $_COOKIE['user_id'], "Location: ../../../user/user_functions/execute_logout.php?reason=1");

    if (!isset($_POST['indicator']) || !isset($_POST['on_behalf_of']) || !isset($_POST['requester']) || !isset($_POST['pool']) || !isset($_POST['inverse_pool']))
    {
        die();
    }
    elseif (!file_exists("../../../storage/users/friends_database/{$_POST['on_behalf_of']}.json"))
    {
        die();
    }

    function check_existence_of_id_in_location($id, $location, $pool)
    {
        if (isset($location[$pool][array_search(intval($id), $location[$pool])]))
        {
            return true;
        }
        else
        {
            die();
        }
    }

    $responded_request_contents = json_decode(file_get_contents("../../../storage/users/friends_database/{$_POST['on_behalf_of']}.json"), true);
    $requester_contents = json_decode(file_get_contents("../../../storage/users/friends_database/{$_POST['requester']}.json"), true);

    if ($_POST['indicator'] == "Accept" || $_POST['indicator'] == "Deny")
    {
        check_existence_of_id_in_location($_POST['on_behalf_of'], $requester_contents, $_POST['pool']);
    }
    elseif ($_POST['indicator'] == "Unsend")
    {
        check_existence_of_id_in_location($_POST['on_behalf_of'], $responded_request_contents, $_POST['inverse_pool']);
    }
    elseif ($_POST['indicator'] == "Unfriend")
    {
        check_existence_of_id_in_location($_POST['on_behalf_of'], $requester_contents, $_POST['pool']);
    }
    else
    {
        die();
    }

    switch ($_POST['indicator'])
    {
        case "Accept":
            unset($requester_contents[$_POST['pool']][array_search(intval($_POST['on_behalf_of']), $requester_contents[$_POST['pool']])]);
            array_unshift($requester_contents['friends'], intval($_POST['on_behalf_of']));
            file_put_contents("../../../storage/users/friends_database/{$_POST['requester']}.json", json_encode($requester_contents));

            unset($responded_request_contents[$_POST['inverse_pool']][array_search(intval($_POST['requester']), $responded_request_contents[$_POST['inverse_pool']])]);
            array_unshift($responded_request_contents['friends'], intval($_POST['requester']));
            file_put_contents("../../../storage/users/friends_database/{$_POST['on_behalf_of']}.json", json_encode($responded_request_contents));
            break;
        default:
            unset($requester_contents[$_POST['pool']][array_search(intval($_POST['on_behalf_of']), $requester_contents[$_POST['pool']])]);
            file_put_contents("../../../storage/users/friends_database/{$_POST['requester']}.json", json_encode($requester_contents));

            unset($responded_request_contents[$_POST['inverse_pool']][array_search(intval($_POST['requester']), $responded_request_contents[$_POST['inverse_pool']])]);
            file_put_contents("../../../storage/users/friends_database/{$_POST['on_behalf_of']}.json", json_encode($responded_request_contents));
            break;
    }
?>