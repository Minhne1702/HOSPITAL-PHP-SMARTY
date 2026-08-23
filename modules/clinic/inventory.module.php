<?php
/*************************************************************************
Inventory
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon May 18 2026
Coder:
**************************************************************************/

$templateFile = 'inventory.tpl.html';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

if ($clinicUserId <= 0) {
    header('Location: /login');
    exit;
}

global $clinicUserInfo;

if (!$clinicUserInfo) {
    header('Location: /login');
    exit;
}

$clinicUserInfo->checkPermission('inventory', 'view');

include_once ROOT_PATH . 'classes/dao/clinic_drugs.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_drugcategorys.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_inventoryitems.class.php';

if (function_exists('clinicPharmacyAssignCommonCounters')) {
    clinicPharmacyAssignCommonCounters($template, $clinicUserId);
}
$action = isset($_GET['action']) ? trim((string)$_GET['action']) : '';
$detailDrugId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($action === 'view' && $detailDrugId > 0) {
    $drugsDao = new ClinicDrugs();
    $inventoryDao = new ClinicInventoryItems();

    $drugObj = $drugsDao->getObject($detailDrugId);

    if (!$drugObj) {
        $template->assign('inventory_detail', null);
        $template->assign('inventory_logs', array());
        return;
    }

    $logs = array();

    $logObjects = $inventoryDao->getObjects(1, "`drug_id` = '$detailDrugId' AND `is_active` = 1",array('import_date' => 'DESC', 'created_at' => 'DESC', 'id' => 'DESC'),500);

    if ($logObjects && is_array($logObjects)) {
        foreach ($logObjects as $logObj) {
            $logs[] = array(
                'id'          => (int)$logObj->getId(),
                'batch_number' => method_exists($logObj, 'getBatchNumber') ? (string)$logObj->getBatchNumber() : '',
                'expiry_date'  => method_exists($logObj, 'getExpiryDate') ? (string)$logObj->getExpiryDate() : '',
                'quantity'     => method_exists($logObj, 'getQuantity') ? (int)$logObj->getQuantity() : 0,
                'import_date'  => method_exists($logObj, 'getImportDate') ? (string)$logObj->getImportDate() : '',
                'created_at'   => method_exists($logObj, 'getCreatedAt') ? (string)$logObj->getCreatedAt() : '',
                'updated_at'   => method_exists($logObj, 'getUpdatedAt') ? (string)$logObj->getUpdatedAt() : '',
                'is_active'    => method_exists($logObj, 'getIsActive') ? (int)$logObj->getIsActive() : 1,
            );
        }
    }

    $totalQty = 0;
    foreach ($logs as $log) {
        $totalQty += (int)$log['quantity'];
    }

    $template->assign('inventory_detail', array(
        '_id'               => (int)$drugObj->getId(),
        'name'              => method_exists($drugObj, 'getDrugName') ? (string)$drugObj->getDrugName() : '',
        'active_ingredient' => method_exists($drugObj, 'getStrength') ? (string)$drugObj->getStrength() : '',
        'unit'              => method_exists($drugObj, 'getUnit') ? (string)$drugObj->getUnit() : '',
        'total_qty'         => $totalQty,
    ));

    $template->assign('inventory_logs', $logs);
    $template->assign('drugs', array());
    $template->assign('drug_categories', array());
    $template->assign('stats', array(
        'low_stock' => 0,
        'expiring' => 0,
    ));
    $template->assign('filter', array(
        'q' => '',
        'category' => 0,
        'stock_status' => '',
    ));

    return;
}
$filterQ = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$filterCategory = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$filterStockStatus = isset($_GET['stock_status']) ? strtolower(trim((string)$_GET['stock_status'])) : '';

if (!in_array($filterStockStatus, array('', 'ok', 'low', 'out', 'expiring'), true)) {
    $filterStockStatus = '';
}

$snapshot = array(
    'drugs' => array(),
    'categories' => array(),
    'stats' => array(
        'low_stock' => 0,
        'expiring' => 0,
    ),
);

if (function_exists('clinicPharmacyBuildInventorySnapshot')) {
    $builtSnapshot = clinicPharmacyBuildInventorySnapshot(30);

    if (is_array($builtSnapshot)) {
        $snapshot = array_merge($snapshot, $builtSnapshot);

        if (!isset($snapshot['drugs']) || !is_array($snapshot['drugs'])) {
            $snapshot['drugs'] = array();
        }

        if (!isset($snapshot['categories']) || !is_array($snapshot['categories'])) {
            $snapshot['categories'] = array();
        }

        if (!isset($snapshot['stats']) || !is_array($snapshot['stats'])) {
            $snapshot['stats'] = array();
        }

        if (!isset($snapshot['stats']['low_stock'])) {
            $snapshot['stats']['low_stock'] = 0;
        }

        if (!isset($snapshot['stats']['expiring'])) {
            $snapshot['stats']['expiring'] = 0;
        }
    }
}

$rows = array();

foreach ($snapshot['drugs'] as $row) {
    $categoryId = isset($row['category_id']) ? (int)$row['category_id'] : 0;

    if ($filterCategory > 0 && $categoryId !== $filterCategory) {
        continue;
    }

    if ($filterQ !== '') {
        $haystack = '';

        $searchFields = array(
            'name',
            'active_ingredient',
            'category_name',
            'dosage_form',
            'drug_code',
            'lot_number',
            'unit',
        );

        foreach ($searchFields as $field) {
            if (isset($row[$field])) {
                $haystack .= ' ' . $row[$field];
            }
        }

        $haystackLower = mb_strtolower($haystack, 'UTF-8');
        $keywordLower = mb_strtolower($filterQ, 'UTF-8');

        if (mb_strpos($haystackLower, $keywordLower, 0, 'UTF-8') === false) {
            continue;
        }
    }

    $stockQty = isset($row['stock_qty']) ? (int)$row['stock_qty'] : 0;
    $minQty = isset($row['min_qty']) ? (int)$row['min_qty'] : 0;
    $isExpiring = isset($row['is_expiring']) ? (int)$row['is_expiring'] : 0;

    if ($filterStockStatus === 'ok') {
        if (!($stockQty > $minQty && $isExpiring === 0)) {
            continue;
        }
    }

    if ($filterStockStatus === 'low') {
        if (!($stockQty > 0 && $stockQty <= $minQty)) {
            continue;
        }
    }

    if ($filterStockStatus === 'out') {
        if (!($stockQty <= 0)) {
            continue;
        }
    }

    if ($filterStockStatus === 'expiring') {
        if ($isExpiring !== 1) {
            continue;
        }
    }

    $rows[] = $row;
}

include_once ROOT_PATH . 'includes/functions.inc.php';

$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
if ($page < 1) {
    $page = 1;
}

$items_per_page = DEFAULT_ROWS_PER_PAGE;

$totalRows = count($rows);
$pages = ($items_per_page > 0) ? (int)ceil($totalRows / $items_per_page) : 1;

if ($pages < 1) {
    $pages = 1;
}

if ($page > $pages) {
    $page = $pages;
}

$offset = ($page - 1) * $items_per_page;
$rows = array_slice($rows, $offset, $items_per_page);

$pagerParams = array();

if ($filterQ !== '') {
    $pagerParams['q'] = $filterQ;
}

if ($filterCategory > 0) {
    $pagerParams['category'] = $filterCategory;
}

if ($filterStockStatus !== '') {
    $pagerParams['stock_status'] = $filterStockStatus;
}

$pagerUrl = '/inventory?';

if (!empty($pagerParams)) {
    $pagerUrl .= http_build_query($pagerParams) . '&';
}

$pagerUrl .= 'p=%d';

$template->assign('pager', LinkPager($pagerUrl, $pages, $page));
$template->assign('total', $totalRows);
$template->assign('page', $page);
$template->assign('pages', $pages);
$template->assign('limit', $items_per_page);

$template->assign('drugs', $rows);
$template->assign('drug_categories', $snapshot['categories']);

$canEdit   = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('inventory', 'edit') === 1;
$canDelete = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('inventory', 'delete') === 1;
$template->assign('can_edit', $canEdit ? 1 : 0);
$template->assign('can_delete', $canDelete ? 1 : 0);

$template->assign('stats', array(
    'low_stock' => (int)$snapshot['stats']['low_stock'],
    'expiring'  => (int)$snapshot['stats']['expiring'],
));
$template->assign('filter', array(
    'q'            => $filterQ,
    'category'     => $filterCategory,
    'stock_status' => $filterStockStatus,
));