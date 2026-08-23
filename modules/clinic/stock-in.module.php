<?php
/*************************************************************************
Clinic Stock In
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon May 18 2026
Coder:
**************************************************************************/

$templateFile = 'stock-in.tpl.html';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

if ($clinicUserId <= 0) {
    header('Location: /login');
    exit;
}

global $clinicUserInfo, $template, $messages;

if (!$clinicUserInfo) {
    header('Location: /login');
    exit;
}

$clinicUserInfo->checkPermission('stock-in', 'view');

include_once ROOT_PATH . 'classes/dao/clinic_drugs.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_inventoryitems.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_inventoryiteminfo.class.php';

$drugsDao = new ClinicDrugs();
$inventoryDao = new ClinicInventoryItems();

$canEdit = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('stock-in', 'edit') === 1;
$template->assign('can_edit', $canEdit ? 1 : 0);

if (function_exists('clinicPharmacyAssignCommonCounters')) {
    clinicPharmacyAssignCommonCounters($template, $clinicUserId);
}

$successMessage = '';
$errorMessage = '';

$form = array(
    'supplier'    => '',
    'import_date' => date('Y-m-d'),
    'note'        => '',
);

/* ================================================================
 * POST - Lưu phiếu nhập kho
 * ================================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save') {
    $clinicUserInfo->checkPermission('stock-in', 'add');

    $form['supplier']    = trim((string)(isset($_POST['supplier']) ? $_POST['supplier'] : ''));
    $form['import_date'] = trim((string)(isset($_POST['import_date']) ? $_POST['import_date'] : ''));
    $form['note']        = trim((string)(isset($_POST['note']) ? $_POST['note'] : ''));

    $drugIds     = isset($_POST['drug_id']) && is_array($_POST['drug_id']) ? $_POST['drug_id'] : array();
    $lotNumbers  = isset($_POST['lot_number']) && is_array($_POST['lot_number']) ? $_POST['lot_number'] : array();
    $expiryDates = isset($_POST['expiry_date']) && is_array($_POST['expiry_date']) ? $_POST['expiry_date'] : array();
    $qtys        = isset($_POST['qty']) && is_array($_POST['qty']) ? $_POST['qty'] : array();
    $units       = isset($_POST['unit']) && is_array($_POST['unit']) ? $_POST['unit'] : array();
    $unitPrices  = isset($_POST['unit_price']) && is_array($_POST['unit_price']) ? $_POST['unit_price'] : array();

    if ($form['import_date'] === '') {
        $errorMessage = clinicStockInMsg('clinic_stock_in_error_import_date', 'Vui lòng chọn ngày nhập.');
    } elseif (empty($drugIds)) {
        $errorMessage = clinicStockInMsg('clinic_stock_in_error_no_drugs', 'Vui lòng thêm ít nhất một thuốc.');
    }

    $validRows = array();

    if ($errorMessage === '') {
        foreach ($drugIds as $idx => $drugIdRaw) {
            $drugId = (int)$drugIdRaw;

            $lotNumber  = trim((string)(isset($lotNumbers[$idx]) ? $lotNumbers[$idx] : ''));
            $expiryDate = trim((string)(isset($expiryDates[$idx]) ? $expiryDates[$idx] : ''));
            $qty        = (int)(isset($qtys[$idx]) ? $qtys[$idx] : 0);
            $unit       = trim((string)(isset($units[$idx]) ? $units[$idx] : ''));
            $unitPrice  = (float)(isset($unitPrices[$idx]) ? $unitPrices[$idx] : 0);

            if ($drugId <= 0) {
                $errorMessage = clinicStockInMsg('clinic_stock_in_error_drug_required', 'Vui lòng chọn thuốc.');
                break;
            }

            if ($lotNumber === '') {
                $errorMessage = clinicStockInMsg('clinic_stock_in_error_lot_required', 'Vui lòng nhập số lô.');
                break;
            }

            if ($expiryDate === '') {
                $errorMessage = clinicStockInMsg('clinic_stock_in_error_expiry_required', 'Vui lòng chọn hạn sử dụng.');
                break;
            }

            if ($qty <= 0) {
                $errorMessage = clinicStockInMsg('clinic_stock_in_error_qty_required', 'Số lượng nhập phải lớn hơn 0.');
                break;
            }

            if ($unit === '') {
                $unit = 'vien';
            }

            if ($unitPrice < 0) {
                $unitPrice = 0;
            }

            $drugObj = $drugsDao->getObject($drugId);

            if (!$drugObj || (method_exists($drugObj, 'getIsActive') && (int)$drugObj->getIsActive() !== 1)) {
                $errorMessage = clinicStockInMsg('clinic_stock_in_error_invalid_drug', 'Thuốc không hợp lệ hoặc đã bị ẩn.');
                break;
            }

            $validRows[] = array(
                'drug_id'     => $drugId,
                'lot_number'  => $lotNumber,
                'expiry_date' => $expiryDate,
                'quantity'    => $qty,
                'unit'        => $unit,
                'unit_price'  => $unitPrice,
            );
        }
    }

    if ($errorMessage === '' && empty($validRows)) {
        $errorMessage = clinicStockInMsg('clinic_stock_in_error_no_valid_rows', 'Không có dòng thuốc hợp lệ để lưu.');
    }

    if ($errorMessage === '') {
        $now = date('Y-m-d H:i:s');
        $savedCount = 0;

        foreach ($validRows as $row) {
            $data = array(
                'drug_id'      => $row['drug_id'],
                'batch_number' => $row['lot_number'],
                'expiry_date'  => $row['expiry_date'],
                'quantity'     => $row['quantity'],
                'import_date'  => $form['import_date'],
                'is_active'    => 1,
                'created_by'   => $clinicUserId,
                'created_at'   => $now,
                'updated_at'   => $now,
            );

            $newId = clinicStockInSaveInventoryRow($inventoryDao, $data);

            if ($newId > 0) {
                $savedCount++;
            }
        }

        if ($savedCount > 0) {
            header('Location: /stock-in?ok=1');
            exit;
        }

        $errorMessage = clinicStockInMsg('clinic_stock_in_error_save_fail', 'Không lưu được phiếu nhập kho.');
    }
}

/* ================================================================
 * GET message
 * ================================================================ */
if (isset($_GET['ok']) && (string)$_GET['ok'] === '1') {
    $successMessage = clinicStockInMsg('clinic_stock_in_success', 'Đã lưu phiếu nhập kho thành công.');
}

/* ================================================================
 * Drug options
 * ================================================================ */
$drugObjects = $drugsDao->getObjects(
    1,
    '`is_active` = 1',
    array('drug_name' => 'ASC'),
    8000
);

if (!$drugObjects || !is_array($drugObjects)) {
    $drugObjects = array();
}

$drugOptions = array();

foreach ($drugObjects as $drugObj) {
    $drugName = trim((string)$drugObj->getDrugName());
    $strength = method_exists($drugObj, 'getStrength') ? trim((string)$drugObj->getStrength()) : '';

    $label = $drugName;

    if ($strength !== '') {
        $label .= ' - ' . $strength;
    }

    $drugOptions[] = array(
        '_id'  => (int)$drugObj->getId(),
        'name' => $label,
    );
}

$preselectedDrugId = isset($_GET['drug_id']) ? (int)$_GET['drug_id'] : 0;

$template->assign('drug_options_json', json_encode($drugOptions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$template->assign('preselected_drug_id', $preselectedDrugId > 0 ? (string)$preselectedDrugId : '');
$template->assign('success_message', $successMessage);
$template->assign('error_message', $errorMessage);
$template->assign('form', $form);