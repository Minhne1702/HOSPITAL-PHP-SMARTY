<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$userId  = (int)$request->element('user_id');
$action  = trim((string)$request->element('action'));
$layer   = trim((string)$request->element('layer'));
$priority = (int)$request->element('priority');

if ($userId <= 0) {
    echo json_encode(array(
        'error'   => 1,
        'message' => 'Vui lòng đăng nhập.',
        'data'    => null
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$input = array(
    'action'   => $action,
    'layer'    => $layer,
    'priority' => $priority,
);

if ($action === 'delete') {
    $input['delete_id'] = (int)$request->element('delete_id');
}

if ($layer === 'layer1') {
    $input['disease_category_id'] = (int)$request->element('disease_category_id');
    $input['drug_category_id']    = (int)$request->element('drug_category_id');
} elseif ($layer === 'layer2') {
    $input['disease_id']       = (int)$request->element('disease_id');
    $input['drug_category_id'] = (int)$request->element('drug_category_id');
} elseif ($layer === 'layer3') {
    $input['disease_id'] = (int)$request->element('disease_id');
    $input['drug_id']    = (int)$request->element('drug_id');
}

$result = clinicApiSaveDrugDiseaseMap($input, $userId);

if (empty($result['success'])) {
    echo json_encode(array(
        'error'   => 1,
        'message' => $result['message'] ?? 'Không thể lưu mapping.',
        'data'    => null
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

echo json_encode(array(
    'error'   => 0,
    'message' => $result['message'] ?? 'OK',
    'data'    => $result
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
