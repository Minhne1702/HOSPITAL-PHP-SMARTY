<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$userId = (int)$request->element('user_id');
$role = trim((string)$request->element('role'));

$data = array(
    'action' => trim((string)$request->element('action')),
    'appointment_id' => (int)$request->element('appointment_id'),
    'patient_id' => (int)$request->element('patient_id'),
    'doctor_id' => (int)$request->element('doctor_id')
);

$result = clinicApiCheckin($data, $userId);

exit(json_encode(array(
    'error' => $result['success'] ? 0 : 1,
    'message' => $result['message'],
    'data' => isset($result['data']) ? $result['data'] : array(),
    'doctor_notification' => isset($result['doctor_notification'])
        ? $result['doctor_notification']
        : array('sent' => 0)
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
