<?php
if(session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    exit(json_encode(array(
        'error' => 1,
        'message' => 'Vui lòng đăng nhập.',
    ), JSON_UNESCAPED_UNICODE));
}

$act = '';
if(isset($_POST['act'])) {
    $act = trim((string)$_POST['act']);
} elseif (isset($_GET['act'])) {
    $act = trim((string)$_GET['act']);
}

if($act=='count'){
    $result=clinicApiGetNotifications($clinicUserId, 1, 1);

    echo json_encode(array(
        'success' => true,
        'unread_count' => isset($result['unread_count']) ? (int)$result['unread_count'] : 0
    ));
    exit;
}

if ($act === 'list') {
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

    echo json_encode(clinicApiGetNotifications($clinicUserId, $limit, $page));
    exit;
}

if ($act === 'mark_read') {
    $notificationId = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    echo json_encode(clinicApiMarkNotificationRead($clinicUserId, $notificationId, false));
    exit;
}

if ($act === 'mark_all_read') {
    echo json_encode(clinicApiMarkNotificationRead($clinicUserId, 0, true));
    exit;
}

echo json_encode(array('success' => false, 'message' => 'Action khong hop le'));
exit;
