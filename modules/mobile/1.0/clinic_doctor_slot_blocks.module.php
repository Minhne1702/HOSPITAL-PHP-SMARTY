<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$result = clinicApiSaveDoctorSlotBlocks(array(
    'action' => trim((string)$request->element('action')),
    'delete_id' => (int)$request->element('delete_id'),
    'doctor_id' => (int)$request->element('doctor_id'),
    'block_date' => trim((string)$request->element('block_date')),
    'comment' => trim((string)$request->element('comment')),
    'timeslot_ids' => $request->element('timeslot_ids')
), (int)$request->element('user_id'));

echo json_encode(array(
    'error' => $result['success'] ? 0 : 1,
    'message' => $result['message'] ?? '',
    'data' => $result
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
