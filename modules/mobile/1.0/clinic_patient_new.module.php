<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$userId = (int)$request->element('user_id');
$role = trim((string)$request->element('role'));

$data = array(
    'full_name' => trim((string)$request->element('full_name')),
    'phone' => trim((string)$request->element('phone')),
    'email' => trim((string)$request->element('email')),
    'birth_date' => trim((string)$request->element('birth_date')),
    'gender' => trim((string)$request->element('gender')),
    'cccd' => trim((string)$request->element('cccd')),
    'bhyt_code' => trim((string)$request->element('bhyt_code')),
    'address' => trim((string)$request->element('address')),
    'medical_history' => trim((string)$request->element('medical_history')),
    'drug_allergies' => trim((string)$request->element('drug_allergies'))
);

$result = clinicApiCreatePatientProfile($data, $userId);

exit(json_encode(array(
    'error' => $result['success'] ? 0 : 1,
    'message' => $result['message'],
    'data' => $result
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
