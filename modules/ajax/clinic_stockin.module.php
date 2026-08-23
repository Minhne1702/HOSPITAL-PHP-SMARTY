<?php

if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once(ROOT_PATH.'includes/clinic_admin/functions.inc.php');
include_once(ROOT_PATH.'classes/dao/clinic_drugs.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_inventoryitems.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_inventoryiteminfo.class.php');

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    echo json_encode(['success' => false, 'field' => 'session', 'message' => $amessages['ajax_login_required']]);
    exit;
}

global $clinicUserInfo;
$clinicUserInfo->checkPermission('stock-in', 'view');

$drugsDao = new ClinicDrugs();
$inventoryDao = new ClinicInventoryItems();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || (string)($_POST['action'] ?? '') !== 'save') {
    echo json_encode(['success' => false, 'field' => 'action', 'message' => $amessages['ajax_invalid_request']]);
    exit;
}
clinicRequireCsrf();

$supplier = trim((string)(isset($_POST['supplier']) ? $_POST['supplier'] : ''));
$importDate = trim((string)(isset($_POST['import_date']) ? $_POST['import_date'] : ''));
$note = trim((string)(isset($_POST['note']) ? $_POST['note'] : ''));

if ($importDate === '') $importDate = date('Y-m-d');

$drugIds = isset($_POST['drug_id']) && is_array($_POST['drug_id']) ? $_POST['drug_id'] : [];
$lotNumbers = isset($_POST['lot_number']) && is_array($_POST['lot_number']) ? $_POST['lot_number'] : [];
$expiryDates = isset($_POST['expiry_date']) && is_array($_POST['expiry_date']) ? $_POST['expiry_date'] : [];
$quantities = isset($_POST['qty']) && is_array($_POST['qty']) ? $_POST['qty'] : [];

$rowsToSave = [];
$errorMessage = '';

foreach ($drugIds as $idx => $drugIdRaw) {
    $drugId = (int)$drugIdRaw;
    $lotNumber = trim((string)(isset($lotNumbers[$idx]) ? $lotNumbers[$idx] : ''));
    $expiryDate = trim((string)(isset($expiryDates[$idx]) ? $expiryDates[$idx] : ''));
    $qty = (int)(isset($quantities[$idx]) ? $quantities[$idx] : 0);

    if ($drugId <= 0 || $qty <= 0) continue;
    if ($lotNumber === '') $lotNumber = 'LOT-' . date('ymd') . '-' . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
    if ($expiryDate === '') $expiryDate = date('Y-m-d', strtotime('+18 months'));

    if (strtotime($expiryDate) <= strtotime($importDate)) {
        $errorMessage = $amessages['clinic_stockin_expiry_invalid'];
        $rowsToSave = [];
        break;
    }

    $rowsToSave[] = [
        'drug_id' => $drugId,
        'lot_number' => $lotNumber,
        'expiry_date' => $expiryDate,
        'qty' => $qty,
    ];
}

if ($errorMessage === '' && empty($rowsToSave)) {
    $errorMessage = $amessages['clinic_stockin_empty_rows'];
}

if ($errorMessage !== '') {
    echo json_encode(['success' => false, 'field' => 'rows', 'message' => $errorMessage]);
    exit;
}

$savedCount = 0;
$now = date('Y-m-d H:i:s');
foreach ($rowsToSave as $row) {
    $invInfo = new ClinicInventoryItemInfo(
        (int)$row['drug_id'],
        (string)$row['lot_number'],
        (string)$row['expiry_date'],
        (int)$row['qty'],
        (string)$importDate,
        1,
        (int)$clinicUserId,
        $now
    );
    if ($inventoryDao->addData($invInfo)) {
        $savedCount++;
    }
}

if ($savedCount > 0) {
    $stockinAuditData = [
        'rows' => $savedCount,
        'supplier' => $supplier,
        'import_date' => $importDate,
        'note' => $note,
    ];
    clinicWriteAuditLog($clinicUserId, 'stock_in', 'inventory', 0, $stockinAuditData);
    echo json_encode(['success' => true, 'message' => sprintf($amessages['clinic_stockin_success'], $savedCount), 'saved_count' => $savedCount]);
    exit;
}

echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['clinic_stockin_save_error']]);
exit;