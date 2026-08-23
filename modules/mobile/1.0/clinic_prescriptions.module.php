<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$patientId = (int)$request->element("patient_id");
$doctorId  = (int)$request->element("doctor_id");
$limit     = (int)$request->element("limit") ?: 20;
$status    = trim((string)$request->element("status"));

$result = clinicApiGetPrescriptions($patientId, $doctorId, $limit, $status);

exit(json_encode(array(
    'error'   => 0,
    'message' => 'OK',
    'data'    => $result['data']
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
