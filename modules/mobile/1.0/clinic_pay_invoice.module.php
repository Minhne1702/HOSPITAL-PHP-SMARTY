<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$cashierId = (int)$request->element('user_id');

$input = array(
    'bill_id' => (int)$request->element('bill_id'),
    'payment_method' => trim((string)$request->element('payment_method')),
    'bhyt_rate' => (int)$request->element('bhyt_rate'),
    'voucher_discount' => trim((string)$request->element('voucher_discount'))
);

$result = clinicApiPayInvoice($input, $cashierId);

exit(json_encode(array(
    'error' => !empty($result['success']) ? 0 : 1,
    'message' => isset($result['message']) ? $result['message'] : '',
    'data' => array(
        'payment_id' => isset($result['payment_id']) ? (int)$result['payment_id'] : 0,
        'invoice_id' => isset($result['invoice_id']) ? (int)$result['invoice_id'] : 0,
        'appointment_id' => isset($result['appointment_id']) ? (int)$result['appointment_id'] : 0,
        'pharmacy_notification' => isset($result['pharmacy_notification'])
            ? $result['pharmacy_notification']
            : array('sent' => 0)
    )
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));