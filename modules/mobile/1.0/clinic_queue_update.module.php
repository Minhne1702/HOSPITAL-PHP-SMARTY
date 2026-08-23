<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$userId = (int)$request->element('user_id');
$role = trim((string)$request->element('role'));
$queueId = (int)$request->element('queue_id');
$newStatus = trim((string)$request->element('new_status'));

$result = clinicApiUpdateQueueStatus($queueId, $newStatus, $userId);

exit(json_encode(array(
    'error' => $result['success'] ? 0 : 1,
    'message' => $result['message'],
    'data' => isset($result['data']) ? $result['data'] : array()
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
