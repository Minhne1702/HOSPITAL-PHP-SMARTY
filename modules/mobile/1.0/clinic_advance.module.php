<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$userId = (int)$request->element('user_id');
$action = strtolower(trim((string)$request->element('action')));

if ($action === 'list') {
    $patientId = (int)$request->element('patient_id');
    $page  = (int)$request->element('page');
    $limit = (int)$request->element('limit');
    if ($page <= 0) $page = 1;
    if ($limit <= 0) $limit = 20;

    $result = clinicApiGetAdvances($patientId, $page, $limit);

    echo json_encode(array(
        'error'   => empty($result['success']) ? 1 : 0,
        'message' => $result['message'] ?? 'OK',
        'total'   => isset($result['total']) ? (int)$result['total'] : 0,
        'page'    => $page,
        'limit'   => $limit,
        'data'    => isset($result['data']) ? $result['data'] : array()
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($action === 'refund') {
    $result = clinicApiRefundAdvance((int)$request->element('advance_id'), $userId);
} else {
    $result = clinicApiCreateAdvance(array(
        'patient_id' => (int)$request->element('patient_id'),
        'patient_name' => trim((string)$request->element('patient_name')),
        'patient_code' => trim((string)$request->element('patient_code')),
        'amount' => $request->element('amount'),
        'payment_method' => trim((string)$request->element('payment_method')),
        'note' => trim((string)$request->element('note'))
    ), $userId);
}

echo json_encode(array(
    'error' => $result['success'] ? 0 : 1,
    'message' => $result['message'] ?? '',
    'data' => $result
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
