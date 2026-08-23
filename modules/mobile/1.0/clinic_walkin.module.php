<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$userId = (int)$request->element('user_id');
$role = trim((string)$request->element('role'));

$data = array(
    'patient_id' => (int)$request->element('patient_id'),
    'doctor_id'  => (int)$request->element('doctor_id'),
    'specialty'  => trim((string)$request->element('specialty')),
    'visit_time' => trim((string)$request->element('visit_time')),
    'price'      => (int)$request->element('price'),
    'symptoms'   => trim((string)$request->element('symptoms')),
    'full_name'  => trim((string)$request->element('full_name')),
    'phone'      => trim((string)$request->element('phone')),
    'gender'     => trim((string)$request->element('gender')),
    'birth_date' => trim((string)$request->element('birth_date')),
    'cccd'       => trim((string)$request->element('cccd')),
    'bhyt_code'  => trim((string)$request->element('bhyt_code'))
);

$result = clinicApiCreateWalkin($data, $userId);

exit(json_encode(array(
    'error' => $result['success'] ? 0 : 1,
    'message' => $result['message'],
    'data' => isset($result['data']) ? $result['data'] : array()
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
