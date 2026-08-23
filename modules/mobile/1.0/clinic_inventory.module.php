<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$action = trim((string)$request->element('action'));
if ($action == '') {
    $action = 'list';
}

if ($action == 'list') {
    $result = clinicApiGetInventory(
        trim((string)$request->element('q')),
        trim((string)$request->element('status')),
        (int)$request->element('limit')
    );

    echo json_encode(array(
        'error' => 0,
        'message' => 'OK',
        'data' => $result
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($action == 'expiring') {
    $result = clinicApiGetExpiringInventory(
        (int)$request->element('days'),
        (int)$request->element('limit')
    );

    echo json_encode(array(
        'error' => 0,
        'message' => 'OK',
        'data' => $result
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

echo json_encode(array(
    'error' => 1,
    'message' => $amessages['clinic_request_invalid'] ?? '',
    'data' => array()
), JSON_UNESCAPED_UNICODE);
exit;

