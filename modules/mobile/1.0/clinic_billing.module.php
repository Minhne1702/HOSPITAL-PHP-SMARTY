<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$userId = (int)$request->element('user_id');
$role   = trim((string)$request->element('role'));
$action = trim((string)$request->element('action'));

if ($action === 'list') {
    $status = trim((string)$request->element('status'));
    $page   = (int)$request->element('page');
    $limit  = (int)$request->element('limit');
    if ($page <= 0) $page = 1;
    if ($limit <= 0) $limit = 20;

    $result = clinicApiGetBillingList($status, $page, $limit);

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

if ($action === 'pay') {
    $data = array(
        'bill_id' => (int)$request->element('bill_id'),
        'payment_method' => trim((string)$request->element('payment_method')),
        'bhyt_rate' => (int)$request->element('bhyt_rate'),
        'voucher_discount' => trim((string)$request->element('voucher_discount')),
        'advance_ids' => isset($_POST['advance_ids']) ? $_POST['advance_ids'] : array()
    );
    $result = clinicApiPayInvoice($data, $userId);

    exit(json_encode(array(
        'error' => $result['success'] ? 0 : 1,
        'message' => $result['message'],
        'data' => $result
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

if ($action === 'create_inv') {
    $data = array(
        'apt_id' => (int)$request->element('apt_id'),
        'exam_fee' => trim((string)$request->element('exam_fee')),
        'drug_fee' => trim((string)$request->element('drug_fee')),
        'bhyt_disc' => trim((string)$request->element('bhyt_disc'))
    );
    $result = clinicApiCreateInvoiceFromAppointment($data, $userId);

    exit(json_encode(array(
        'error' => $result['success'] ? 0 : 1,
        'message' => $result['message'],
        'data' => $result
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

exit(json_encode(array(
    'error' => 1,
    'message' => 'Yeu cau khong hop le.',
    'data' => array()
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
