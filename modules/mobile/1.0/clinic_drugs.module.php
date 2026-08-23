<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$action = trim((string)$request->element('act'));
$userId = (int)$request->element('user_id');

if ($action === 'list') {
    $result = clinicApiGetDrugs(
        trim((string)$request->element('q')),
        (int)$request->element('category_id'),
        trim((string)$request->element('status')),
        (int)$request->element('limit')
    );

    exit(json_encode(array(
        'error' => $result['success'] ? 0 : 1,
        'message' => $result['message'],
        'data' => $result
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

if ($action === 'view') {
    $result = clinicApiGetDrugDetail((int)$request->element('id'));

    exit(json_encode(array(
        'error' => $result['success'] ? 0 : 1,
        'message' => $result['message'],
        'data' => $result
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

$data = array(
    'id' => (int)$request->element('id'),
    'name' => trim((string)$request->element('name')),
    'category_id' => (int)$request->element('category_id'),
    'dosage_form' => trim((string)$request->element('dosage_form')),
    'unit' => trim((string)$request->element('unit')),
    'concentration' => trim((string)$request->element('concentration')),
    'active_ingredient' => trim((string)$request->element('active_ingredient')),
    'side_effects' => trim((string)$request->element('side_effects')),
    'contraindications' => trim((string)$request->element('contraindications')),
    'stock_qty' => (int)$request->element('stock_qty'),
    'lot_number' => trim((string)$request->element('lot_number')),
    'expiry_date' => trim((string)$request->element('expiry_date'))
);

$data['action'] = $action;
$result = clinicApiUpsertDrug($data, $userId);

exit(json_encode(array(
    'error' => $result['success'] ? 0 : 1,
    'message' => $result['message'],
    'data' => $result
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
