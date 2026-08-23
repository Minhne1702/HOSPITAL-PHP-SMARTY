<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$userId = (int)$request->element('user_id');
$role = trim((string)$request->element('role'));

$data = array(
    'apt_id' => (int)$request->element('apt_id'),
    'consult_fee_vnd' => trim((string)$request->element('consult_fee_vnd')),
    'reject_reason' => trim((string)$request->element('reject_reason')),
    'approve_special' => !empty($_POST['approve_special']) || trim((string)$request->element('approve_special')) !== '',
    'reject_special' => !empty($_POST['reject_special']) || trim((string)$request->element('reject_special')) !== ''
);

$result = clinicApiSpecialBookingApproval($data, $userId);

exit(json_encode(array(
    'error' => $result['success'] ? 0 : 1,
    'message' => $result['message'],
    'data' => $result
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
