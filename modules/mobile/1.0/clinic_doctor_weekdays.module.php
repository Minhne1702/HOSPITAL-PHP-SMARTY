<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$result = clinicApiSaveDoctorWeekdays(array(
    'doctor_id' => (int)$request->element('doctor_id'),
    'weekdays' => $request->element('weekdays'),
    'slot_wd' => $request->element('slot_wd')
), (int)$request->element('user_id'));

echo json_encode(array(
    'error' => $result['success'] ? 0 : 1,
    'message' => $result['message'] ?? '',
    'data' => $result
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
