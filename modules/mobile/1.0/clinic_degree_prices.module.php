<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$result = clinicApiSaveDegreePrices(array(
    'surcharge_percent' => $request->element('surcharge_percent'),
    'id' => $request->element('id'),
    'price_regular' => $request->element('price_regular')
), (int)$request->element('user_id'));

echo json_encode(array(
    'error' => $result['success'] ? 0 : 1,
    'message' => $result['message'] ?? '',
    'data' => $result
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
