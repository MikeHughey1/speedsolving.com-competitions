<?php
    require_once 'newconnect.php';
    require_once '../competition_common/statFunctions.php';
    
    
    $sessionType = "old";
    if (isset($currentUserId) && !isset($_SESSION['old_login'])) {
        $_SESSION['old_login'] = 1;
        unset($_SESSION['new_login']);
        $freshSessionType = "old";
    }

    $personInfo = get_person_info($currentUserId);
    // $currentUserId is null for logged-out visitors, which used to interpolate
    // as an empty string and produce invalid SQL ("WHERE userId =  AND ...").
    // Since PHP 8.0 mysqli throws on that, so the page 500'd for anyone not
    // logged in. Only run the lookup when there actually is a user.
    if (isset($currentUserId)) {
        $hasLogin = $mysqli->query("SELECT userId FROM logins WHERE userId = " . intval($currentUserId) . " AND sessionType = 'new'")->num_rows;
        if ($hasLogin == 0) {
            // Uncomment the following to get the message for old users to use the new one!
            //$personInfo['oldReturnUser'] = 1;
        }
    }

    require_once '../competition_common/main.php';
    require_once 'newHeader.php';
?>
