<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$userId = (int)$request->element('user_id');
$role = trim((string)$request->element('role'));

$data = array(
    'import_date' => trim((string)$request->element('import_date')),
    'drug_id' => isset($_POST['drug_id']) ? $_POST['drug_id'] : array(),
    'lot_number' => isset($_POST['lot_number']) ? $_POST['lot_number'] : array(),
    'expiry_date' => isset($_POST['expiry_date']) ? $_POST['expiry_date'] : array(),
    'qty' => isset($_POST['qty']) ? $_POST['qty'] : array()
);

$result = clinicApiStockIn($data, $userId);

exit(json_encode(array(
    'error' => $result['success'] ? 0 : 1,
    'message' => $result['message'],
    'data' => $result
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
