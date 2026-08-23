<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$userId = (int)$request->element('user_id');
$role   = trim((string)$request->element('role'));
$status = trim((string)$request->element('status'));
$page   = (int)$request->element('page');
$limit  = (int)$request->element('limit');

if ($role == '') {
    $role = 'patient';
}

if ($page <= 0) {
    $page = 1;
}

if ($limit <= 0) {
    $limit = 20;
}

if ($userId <= 0) {
    echo json_encode(array(
        'error' => 1,
        'message' => $amessages['clinic_login_required'] ?? 'Vui lòng đăng nhập.',
        'total' => 0,
        'page' => $page,
        'limit' => $limit,
        'data' => array()
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$result = clinicApiGetAppointments($userId, $role, $status, $page, $limit);

if (empty($result['success'])) {
    echo json_encode(array(
        'error' => 1,
        'message' => $result['message'] ?? 'Không lấy được danh sách lịch hẹn.',
        'total' => 0,
        'page' => $page,
        'limit' => $limit,
        'data' => array()
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

echo json_encode(array(
    'error' => 0,
    'message' => 'OK',
    'total' => isset($result['total']) ? (int)$result['total'] : 0,
    'page' => isset($result['page']) ? (int)$result['page'] : $page,
    'limit' => isset($result['limit']) ? (int)$result['limit'] : $limit,
    'data' => isset($result['data']) ? $result['data'] : array()
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
