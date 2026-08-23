<?php
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once(ROOT_PATH . 'includes/clinic_admin/functions.inc.php');
include_once(ROOT_PATH . 'classes/dao/clinic_drugs.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_drugcategorys.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_inventoryitems.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_druginfo.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_inventoryiteminfo.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_drugcategoryinfo.class.php');

$currentRole = isset($_SESSION['clinic_role']) ? strtolower($_SESSION['clinic_role']) : 'guest';
$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$act = isset($_REQUEST['act']) ? strtolower(trim($_REQUEST['act'])) : '';

if ($clinicUserId <= 0) {
    echo json_encode(array(
        'success' => false,
        'field' => 'session',
        'message' => $amessages['ajax_login_required']
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

global $clinicUserInfo;

if (isset($clinicUserInfo) && is_object($clinicUserInfo)) {
    $clinicUserInfo->checkPermission('drugs', 'view');
}

if ($currentRole !== CLINIC_ROLE_ADMIN && $currentRole !== CLINIC_ROLE_PHARMACIST) {
    echo json_encode(array(
        'success' => false,
        'field' => 'permission',
        'message' => $amessages['clinic_ajax_drugs_no_permission']
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(array(
        'success' => false,
        'field' => 'method',
        'message' => $amessages['clinic_ajax_drugs_invalid_method']
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

clinicRequireCsrf();

$drugsDao = new ClinicDrugs();
$categoriesDao = new ClinicDrugCategorys();
$inventoryDao = new ClinicInventoryItems();

if ($act == '') {
    echo json_encode(array(
        'success' => false,
        'field' => 'act',
        'message' => $amessages['clinic_ajax_drugs_missing_action']
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($act == 'create') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $categoryId = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;

    $dosageForm = isset($_POST['dosage_form']) ? trim($_POST['dosage_form']) : $amessages['clinic_ajax_drugs_default_dosage_form'];
    $unit = isset($_POST['unit']) ? trim($_POST['unit']) : $amessages['clinic_ajax_drugs_default_unit'];

    $strength = isset($_POST['concentration']) ? trim($_POST['concentration']) : '';
    $activeIngredient = isset($_POST['active_ingredient']) ? trim($_POST['active_ingredient']) : '';

    $sideEffects = isset($_POST['side_effects']) ? trim($_POST['side_effects']) : '';
    $contraindications = isset($_POST['contraindications']) ? trim($_POST['contraindications']) : '';

    $stockQty = isset($_POST['stock_qty']) ? (int)$_POST['stock_qty'] : 0;
    $lotNumber = isset($_POST['lot_number']) ? trim($_POST['lot_number']) : '';
    $expiryDate = isset($_POST['expiry_date']) ? trim($_POST['expiry_date']) : '';

    $price = 0;

    if ($name == '') {
        echo json_encode(array(
            'success' => false,
            'field' => 'name',
            'message' => $amessages['clinic_ajax_drugs_empty_name']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($strength == '' && $activeIngredient != '') {
        $strength = $activeIngredient;
    }

    if ($categoryId <= 0) {
        $firstCategory = $categoriesDao->getObjects(
            1,
            '`is_active` = 1',
            array('id' => 'ASC'),
            1
        );

        if ($firstCategory && isset($firstCategory[0])) {
            $categoryId = (int)$firstCategory[0]->getId();
        }
    }

    if ($categoryId <= 0) {
        $newCategory = new ClinicDrugCategoryInfo(
            'GEN',
            'General',
            'Auto created category',
            1,
            $clinicUserId,
            date('Y-m-d H:i:s')
        );

        $categoryId = (int)$categoriesDao->addData($newCategory);
    }

    $codePrefix = strtoupper(preg_replace('/[^A-Z0-9]/', '', substr($name, 0, 8)));

    if ($codePrefix == '') {
        $codePrefix = 'DRG';
    }

    $drugCode = $codePrefix . '-' . date('ymd') . '-' . rand(100, 999);

    $drugInfo = new ClinicDrugInfo(
        $categoryId,
        $drugCode,
        $name,
        $dosageForm,
        $unit,
        $strength,
        $sideEffects,
        $contraindications,
        $price,
        1,
        $clinicUserId,
        date('Y-m-d H:i:s'),
        '',
        0
    );

    $newDrugId = (int)$drugsDao->addData($drugInfo);

    if ($newDrugId <= 0) {
        echo json_encode(array(
            'success' => false,
            'field' => 'form',
            'message' => $amessages['clinic_ajax_drugs_create_failed']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($stockQty > 0) {
        if ($lotNumber == '') {
            $lotNumber = 'NEW-' . date('ymd') . '-' . $newDrugId;
        }

        if ($expiryDate == '') {
            $expiryDate = date('Y-m-d', strtotime('+18 months'));
        }

        $inventoryInfo = new ClinicInventoryItemInfo(
            $newDrugId,
            $lotNumber,
            $expiryDate,
            $stockQty,
            date('Y-m-d'),
            1,
            $clinicUserId,
            date('Y-m-d H:i:s')
        );

        $inventoryDao->addData($inventoryInfo);
    }

    clinicWriteAuditLog($clinicUserId, 'create', 'drug', $newDrugId, array(
        'name' => $name
    ));

    echo json_encode(array(
        'success' => true,
        'message' => $amessages['clinic_ajax_drugs_created'],
        'drug_id' => $newDrugId,
        'redirect' => '/drugs?notice=add-success'
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($act == 'update') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $categoryId = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;

    $dosageForm = isset($_POST['dosage_form']) ? trim($_POST['dosage_form']) : $amessages['clinic_ajax_drugs_default_dosage_form'];
    $unit = isset($_POST['unit']) ? trim($_POST['unit']) : $amessages['clinic_ajax_drugs_default_unit'];

    $strength = isset($_POST['concentration']) ? trim($_POST['concentration']) : '';
    $activeIngredient = isset($_POST['active_ingredient']) ? trim($_POST['active_ingredient']) : '';

    $sideEffects = isset($_POST['side_effects']) ? trim($_POST['side_effects']) : '';
    $contraindications = isset($_POST['contraindications']) ? trim($_POST['contraindications']) : '';

    $stockQty = isset($_POST['stock_qty']) ? (int)$_POST['stock_qty'] : 0;
    $lotNumber = isset($_POST['lot_number']) ? trim($_POST['lot_number']) : '';
    $expiryDate = isset($_POST['expiry_date']) ? trim($_POST['expiry_date']) : '';

    $price = 0;

    if ($id <= 0) {
        echo json_encode(array(
            'success' => false,
            'field' => 'id',
            'message' => $amessages['clinic_ajax_drugs_invalid_id']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($name == '') {
        echo json_encode(array(
            'success' => false,
            'field' => 'name',
            'message' => $amessages['clinic_ajax_drugs_empty_name']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $drug = $drugsDao->getObject($id);

    if (!$drug) {
        echo json_encode(array(
            'success' => false,
            'field' => 'id',
            'message' => $amessages['clinic_ajax_drugs_not_found_edit']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($strength == '' && $activeIngredient != '') {
        $strength = $activeIngredient;
    }

    if ($categoryId <= 0) {
        $firstCategory = $categoriesDao->getObjects(
            1,
            '`is_active` = 1',
            array('id' => 'ASC'),
            1
        );

        if ($firstCategory && isset($firstCategory[0])) {
            $categoryId = (int)$firstCategory[0]->getId();
        }
    }

    if ($categoryId <= 0) {
        $newCategory = new ClinicDrugCategoryInfo(
            'GEN',
            'General',
            'Auto created category',
            1,
            $clinicUserId,
            date('Y-m-d H:i:s')
        );

        $categoryId = (int)$categoriesDao->addData($newCategory);
    }

    $drugCode = trim($drug->getDrugCode());

    if ($drugCode == '') {
        $drugCode = 'DRG-' . str_pad($id, 6, '0', STR_PAD_LEFT);
    }

    $existingSlug = method_exists($drug, 'getSlug') ? (string)$drug->getSlug() : '';

    $drugInfo = new ClinicDrugInfo(
        $categoryId,
        $drugCode,
        $name,
        $dosageForm,
        $unit,
        $strength,
        $sideEffects,
        $contraindications,
        $price,
        1,
        (int)$drug->getCreatedBy(),
        $drug->getCreatedAt(),
        $existingSlug,
        $id
    );

    $ok = $drugsDao->updateData($drugInfo, $id);

    if (!$ok) {
        echo json_encode(array(
            'success' => false,
            'field' => 'form',
            'message' => $amessages['clinic_ajax_drugs_update_failed']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($stockQty > 0) {
        if ($lotNumber == '') {
            $lotNumber = 'UPD-' . date('ymd') . '-' . $id;
        }

        if ($expiryDate == '') {
            $expiryDate = date('Y-m-d', strtotime('+18 months'));
        }

        $inventoryInfo = new ClinicInventoryItemInfo(
            $id,
            $lotNumber,
            $expiryDate,
            $stockQty,
            date('Y-m-d'),
            1,
            $clinicUserId,
            date('Y-m-d H:i:s')
        );

        $inventoryDao->addData($inventoryInfo);
    }

    clinicWriteAuditLog($clinicUserId, 'update', 'drug', $id, array(
        'name' => $name
    ));

    echo json_encode(array(
        'success' => true,
        'message' => $amessages['clinic_ajax_drugs_updated'],
        'redirect' => '/drugs?notice=edit-success'
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($act == 'delete') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($id <= 0) {
        echo json_encode(array(
            'success' => false,
            'field' => 'id',
            'message' => $amessages['clinic_ajax_drugs_not_found_delete']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $drug = $drugsDao->getObject($id);

    if (!$drug) {
        echo json_encode(array(
            'success' => false,
            'field' => 'id',
            'message' => $amessages['clinic_ajax_drugs_not_found_delete']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $drugsDao->update(array(
        'is_active' => 0
    ), "`id` = '$id'");

    clinicWriteAuditLog($clinicUserId, 'delete', 'drug', $id, array(
        'name' => $drug->getDrugName()
    ));

    echo json_encode(array(
        'success' => true,
        'message' => $amessages['clinic_ajax_drugs_deleted'],
        'redirect' => '/drugs?notice=delete-success'
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(array(
    'success' => false,
    'field' => 'act',
    'message' => $amessages['clinic_ajax_profile_invalid_action']
), JSON_UNESCAPED_UNICODE);
exit;
?>