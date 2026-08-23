<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$userId   = (int)$request->element('user_id');
$doctorId = (int)$request->element('doctor_id');
$date     = trim((string)$request->element('date'));
$page     = (int)$request->element('page');
$limit    = (int)$request->element('limit');

if ($page <= 0) $page = 1;
if ($limit <= 0) $limit = 20;

if ($userId <= 0 && $doctorId <= 0) {
    echo json_encode(array(
        'error'   => 1,
        'message' => 'Vui lòng đăng nhập.',
        'total'   => 0,
        'data'    => array()
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($doctorId <= 0) {
    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
    $doctorObj = (new ClinicDoctors())->getByUserId($userId);
    if ($doctorObj) $doctorId = (int)$doctorObj->getId();
}

$result = clinicApiGetDoctorSchedule($doctorId, $date, $page, $limit);

echo json_encode(array(
    'error'   => empty($result['success']) ? 1 : 0,
    'message' => $result['message'] ?? 'OK',
    'total'   => isset($result['total']) ? (int)$result['total'] : 0,
    'page'    => isset($result['page']) ? (int)$result['page'] : $page,
    'limit'   => isset($result['limit']) ? (int)$result['limit'] : $limit,
    'data'    => isset($result['data']) ? $result['data'] : array()
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
