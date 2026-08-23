<?php

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$patientId = isset($_POST['patient_id']) ? (int)$_POST['patient_id'] : 0;
$doctorId  = isset($_POST['doctor_id']) ? (int)$_POST['doctor_id'] : 0;
$limit     = isset($_POST['limit']) ? (int)$_POST['limit'] : 20;

if ($limit <= 0) {
    $limit = 20;
}

$result = clinicApiGetPrescriptions($patientId, $doctorId, $limit);

exit(json_encode(array(
    'success' => true,
    'message' => $amessages['clinic_success'],
    'data' => $result['data']
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

?>