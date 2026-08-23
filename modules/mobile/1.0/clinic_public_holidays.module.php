<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$result = clinicApiSavePublicHoliday(array(
    'action' => trim((string)$request->element('action')),
    'delete_id' => (int)$request->element('delete_id'),
    'holiday_month' => (int)$request->element('holiday_month'),
    'holiday_day' => (int)$request->element('holiday_day'),
    'title' => trim((string)$request->element('title'))
), (int)$request->element('user_id'));

echo json_encode(array(
    'error' => $result['success'] ? 0 : 1,
    'message' => $result['message'] ?? '',
    'data' => $result
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
