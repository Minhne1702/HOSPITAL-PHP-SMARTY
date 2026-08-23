<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$userId = (int)$request->element('user_id');
$role = trim((string)$request->element('role'));
$prescriptionId = (int)$request->element('prescription_id');

$result = clinicApiDispensePrescription($prescriptionId, $userId);

exit(json_encode(array(
    'error' => !empty($result['success']) ? 0 : 1,
    'message' => isset($result['message']) ? $result['message'] : '',
    'data' => $result
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));