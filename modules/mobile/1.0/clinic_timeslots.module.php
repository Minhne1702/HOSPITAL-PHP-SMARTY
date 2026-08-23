<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$doctorId = (int)$request->element('doctor_id');
$date = trim((string)$request->element('date'));

$result = clinicApiGetTimeslots($doctorId, $date);

if (!$result['success']) {
    exit(json_encode(array(
        'error' => 1,
        'message' => $result['message'],
        'data' => array(
            'slots' => array()
        )
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

exit(json_encode(array(
    'error' => 0,
    'message' => $amessages['clinic_success'],
    'data' => array(
        'slots' => $result['slots']
    )
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
?>