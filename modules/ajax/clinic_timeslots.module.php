<?php
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$doctorId = isset($_POST['doctor_id']) ? (int)$_POST['doctor_id'] : 0;
$date = isset($_POST['date']) ? trim($_POST['date']) : '';

$result = clinicApiGetTimeslots($doctorId, $date);

if (!$result['success']) {
    exit(json_encode(array(
        'success' => false,
        'message' => $result['message'],
        'data' => array(
            'slots' => array()
        )
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

exit(json_encode(array(
    'success' => true,
    'message' => $amessages['clinic_success'],
    'data' => array(
        'slots' => $result['slots']
    )
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

?>