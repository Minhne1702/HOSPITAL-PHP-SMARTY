<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$userId = (int)$request->element("user_id");
$limit = (int)$request->element("limit") ?: 20;

if ($userId <= 0) {
    exit(json_encode(array(
        'error' => 1,
        'message' => 'Vui lòng đăng nhập.',
        'data' => array()
    ), JSON_UNESCAPED_UNICODE));
}

$result = clinicApiGetNotifications($userId, $limit);

exit(json_encode(array(
    'error' => 0,
    'message' => 'OK',
    'data' => $result['data']
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
