<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$doctorId = (int)$request->element('doctor_id');
$date     = trim((string)$request->element('date'));

if ($doctorId <= 0 || $date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(array(
        'error'   => 1,
        'message' => 'Thiếu doctor_id hoặc date không đúng định dạng Y-m-d.',
        'data'    => array()
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$result = clinicApiGetAdminSlots($doctorId, $date);

echo json_encode(array(
    'error'   => 0,
    'message' => 'OK',
    'data'    => isset($result['slots']) ? $result['slots'] : array()
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
