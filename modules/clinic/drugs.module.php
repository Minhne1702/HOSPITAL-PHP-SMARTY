<?php

/*************************************************************************
Drugs
----------------------------------------------------------------
DeraCMS 4.0 Project
**************************************************************************/

$templateFile = 'drugs.tpl.html';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

$currentRole = isset($_SESSION['clinic_role']) ? strtolower(trim((string)$_SESSION['clinic_role'])) : CLINIC_ROLE_GUEST;
$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

if ($clinicUserId <= 0) {
    header('Location: /login');
    exit;
}

global $clinicUserInfo;

if (!$clinicUserInfo || !is_object($clinicUserInfo)) {
    header('Location: /login');
    exit;
}

$clinicUserInfo->checkPermission('drugs', 'view');



include_once ROOT_PATH . 'classes/dao/clinic_drugs.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_drugcategorys.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_inventoryitems.class.php';

$drugsDao = new ClinicDrugs();
$categoriesDao = new ClinicDrugCategorys();
$inventoryDao = new ClinicInventoryItems();

$canManage = 0;

if ($currentRole === CLINIC_ROLE_ADMIN || $currentRole === CLINIC_ROLE_PHARMACIST) {
    $canManage = 1;
}

if (!$canManage) {
    $canManage = (int)$clinicUserInfo->getPermission('drugs', 'edit') === 1
        || (int)$clinicUserInfo->getPermission('drugs', 'delete') === 1;
}

$canEdit   = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('drugs', 'edit') === 1;
$canDelete = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('drugs', 'delete') === 1;
$canClean  = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('drugs', 'clean') === 1;
$canAdd    = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('drugs', 'add') === 1;

$action  = strtolower(trim((string)(isset($_GET['action']) ? $_GET['action'] : '')));
$drugId  = (int)(isset($_GET['id']) ? $_GET['id'] : 0);

if ($action === 'create') {
    $clinicUserInfo->checkPermission('drugs', 'add');

    $_GET['mod'] = 'add';
    $template->assign('admin_clinic_action', 'add');
    $template->assign('drug_form_action', '/drugs?action=create');
    $template->assign('drug_back_url', '/drugs');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/drugsadd.module.php';
    return;
}

if ($action === 'edit' && $drugId > 0) {
    $clinicUserInfo->checkPermission('drugs', 'edit');

    $_GET['id'] = $drugId;
    $_GET['mod'] = 'edit';
    $template->assign('admin_clinic_action', 'edit');
    $template->assign('drug_form_action', '/drugs?action=edit&id=' . $drugId);
    $template->assign('drug_back_url', '/drugs');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/drugsedit.module.php';
    return;
}

if ($action === 'delete' && $drugId > 0) {
    $clinicUserInfo->checkPermission('drugs', 'delete');

    $_GET['id'] = $drugId;
    $_GET['mod'] = 'delete';
    $template->assign('admin_clinic_action', 'delete');
    $template->assign('drug_delete_action', '/drugs?action=delete&id=' . $drugId);
    $template->assign('drug_back_url', '/drugs');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/drugsdelete.module.php';
    return;
}

if ($action === 'cleantrash') {
    $clinicUserInfo->checkPermission('drugs', 'clean');

    $_GET['mod'] = 'cleantrash';
    $template->assign('admin_clinic_action', 'cleantrash');
    $template->assign('drug_cleantrash_url', '/drugs?action=cleantrash');
    $template->assign('drug_restore_url', '/drugs?action=cleantrash');
    $template->assign('drug_back_url', '/drugs');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/drugscleantrash.module.php';
    return;
}

if (function_exists('clinicPharmacyAssignCommonCounters')) {
    clinicPharmacyAssignCommonCounters($template, $clinicUserId);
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
        if (isset($builtSnapshot['drugs']) && is_array($builtSnapshot['drugs'])) {
            $snapshot['drugs'] = $builtSnapshot['drugs'];
        }

        if (isset($builtSnapshot['categories']) && is_array($builtSnapshot['categories'])) {
            $snapshot['categories'] = $builtSnapshot['categories'];
        }

        if (isset($builtSnapshot['stats']) && is_array($builtSnapshot['stats'])) {
            $snapshot['stats'] = array_merge($snapshot['stats'], $builtSnapshot['stats']);
        }
    }
}

if (empty($snapshot['drugs'])) {
    $allDrugs = $drugsDao->getObjects(1, '`is_active` = 1', array('drug_name' => 'ASC'), 500);
    if (is_array($allDrugs) && count($allDrugs) > 0) {
        $catMap = array();
        if (!empty($snapshot['categories'])) {
            foreach ($snapshot['categories'] as $cat) {
                $catMap[$cat['id']] = $cat['name'];
            }
        }
        foreach ($allDrugs as $d) {
            $catId = (int)$d->getCategoryId();
            $snapshot['drugs'][] = array(
                'id'             => (int)$d->getId(),
                                'name'            => (string)$d->getDrugName(),
                'drug_code'       => (string)$d->getDrugCode(),
                'active_ingredient' => (string)$d->getStrength(),
                'strength'        => (string)$d->getStrength(),
                'dosage_form'     => (string)$d->getDosageForm(),
                'unit'            => (string)$d->getUnit(),
                'category_id'     => $catId,
                'category_name'   => isset($catMap[$catId]) ? $catMap[$catId] : '',
                'stock_qty'       => 0,
                'min_qty'         => 0,
                'is_expiring'     => 0,
                'price'           => (float)$d->getPrice(),
                'side_effects'    => (string)$d->getSideEffects(),
                'contraindications' => (string)$d->getContraindications(),
            );
        }
    }
}

if (empty($snapshot['categories'])) {
    $allCats = $categoriesDao->getObjects(1, '`is_active` = 1', array('category_name' => 'ASC'), 200);
    if (is_array($allCats) && count($allCats) > 0) {
        foreach ($allCats as $c) {
            $snapshot['categories'][] = array(
                'id'   => (int)$c->getId(),
                'name'  => (string)$c->getCategoryName(),
                'code'  => (string)$c->getCategoryCode(),
            );
        }
    }
}

$filterQ = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$filterCategory = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$filterStockStatus = isset($_GET['stock_status']) ? strtolower(trim((string)$_GET['stock_status'])) : '';

if (!in_array($filterStockStatus, array('', 'ok', 'low', 'out', 'expiring'), true)) {
    $filterStockStatus = '';
}

$drugs = array();

foreach ($snapshot['drugs'] as $row) {
    $categoryId = isset($row['category_id']) ? (int)$row['category_id'] : 0;

    if ($filterCategory > 0 && $categoryId !== $filterCategory) {
        continue;
    }

    if ($filterQ !== '') {
        $keyword = mb_strtolower($filterQ, 'UTF-8');
        $found = 0;

        $searchFields = array(
            (string)($row['name'] ?? $row['drug_name'] ?? ''),
            (string)($row['active_ingredient'] ?? ''),
            (string)($row['category_name'] ?? ''),
            (string)($row['dosage_form'] ?? ''),
            (string)($row['drug_code'] ?? ''),
            (string)($row['batch_number'] ?? ''),
            (string)($row['lot_number'] ?? '')
        );

        foreach ($searchFields as $fieldValue) {
            if ($fieldValue !== '' && mb_stripos($fieldValue, $keyword, 0, 'UTF-8') !== false) {
                $found = 1;
                break;
            }
        }

        if (!$found) {
            continue;
        }
    }

    $stockQty = isset($row['stock_qty']) ? (int)$row['stock_qty'] : 0;
    $minQty = isset($row['min_qty']) ? (int)$row['min_qty'] : 0;
    $isExpiring = isset($row['is_expiring']) ? (int)$row['is_expiring'] : 0;

    if ($filterStockStatus === 'ok' && !($stockQty > $minQty && $isExpiring === 0)) {
        continue;
    }

    if ($filterStockStatus === 'low' && !($stockQty > 0 && $stockQty <= $minQty)) {
        continue;
    }

    if ($filterStockStatus === 'out' && !($stockQty <= 0)) {
        continue;
    }

    if ($filterStockStatus === 'expiring' && $isExpiring !== 1) {
        continue;
    }

    if (!isset($row['lot_number']) && isset($row['batch_number'])) {
        $row['lot_number'] = $row['batch_number'];
    }

    $drugs[] = $row;
}
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
if ($page <= 0) {
    $page = 1;
}

$total = count($drugs);

$pages = (int)ceil($total / DEFAULT_ROWS_PER_PAGE);
if ($pages <= 0) {
    $pages = 1;
}

if ($page > $pages) {
    $page = $pages;
}

$drugs = array_slice(
    $drugs,
    ($page - 1) * DEFAULT_ROWS_PER_PAGE,
    DEFAULT_ROWS_PER_PAGE
);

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

$pagerUrl = '/drugs?';

if (!empty($pagerParams)) {
    $pagerUrl .= http_build_query($pagerParams) . '&';
}

$pagerUrl .= 'p=%d';

include_once ROOT_PATH . 'includes/functions.inc.php';

$template->assign('pager', LinkPager($pagerUrl, $pages, $page));
$template->assign('total', $total);
$template->assign('page', $page);
$template->assign('pages', $pages);
$template->assign('limit', DEFAULT_ROWS_PER_PAGE);
$template->assign('current_user_role', $currentRole);
$template->assign('drugs', $drugs);
$template->assign('drug_categories', $snapshot['categories']);
$template->assign('filter', array(
    'q' => $filterQ,
    'category' => $filterCategory,
    'stock_status' => $filterStockStatus,
));
$template->assign('low_stock_count', isset($snapshot['stats']['low_stock']) ? (int)$snapshot['stats']['low_stock'] : 0);
$template->assign('can_manage_drugs', $canManage);
$template->assign('can_edit', $canEdit ? 1 : 0);
$template->assign('can_delete', $canDelete ? 1 : 0);
$template->assign('can_clean', $canClean ? 1 : 0);
$template->assign('can_add', $canAdd ? 1 : 0);

$notice = strtolower(trim((string)(isset($_GET['notice']) ? $_GET['notice'] : '')));

$noticeMap = array(
    'add-success'    => array('success', $messages['clinic_drugs_add_success'] ?? 'Thêm thuốc thành công.'),
    'add-fail'       => array('error',   $messages['clinic_drugs_add_fail'] ?? 'Không thể thêm thuốc.'),
    'edit-success'   => array('success', $messages['clinic_drugs_edit_success'] ?? 'Cập nhật thuốc thành công.'),
    'edit-fail'      => array('error',   $messages['clinic_drugs_edit_fail'] ?? 'Không thể cập nhật thuốc.'),
    'delete-success' => array('success', $messages['clinic_drugs_delete_success'] ?? 'Đã chuyển thuốc vào thùng rác.'),
    'delete-fail'    => array('error',   $messages['clinic_drugs_delete_fail'] ?? 'Không thể ẩn thuốc.'),
    'restore-success'=> array('success', $messages['clinic_drugs_restore_success'] ?? 'Khôi phục thuốc thành công.'),
    'restore-fail'   => array('error',   $messages['clinic_drugs_restore_fail'] ?? 'Không thể khôi phục thuốc.'),
    'clean-success'  => array('success', $messages['clinic_drugs_clean_success'] ?? 'Đã xóa vĩnh viễn thuốc khỏi hệ thống.'),
    'clean-fail'     => array('error',   $messages['clinic_drugs_clean_fail'] ?? 'Không thể xóa vĩnh viễn thuốc.'),
);

if ($notice !== '' && isset($noticeMap[$notice])) {
    if ($noticeMap[$notice][0] === 'success') {
        $template->assign('success_message', $noticeMap[$notice][1]);
    } else {
        $template->assign('error_message', $noticeMap[$notice][1]);
    }
} elseif (isset($_GET['ok']) && $_GET['ok'] == '1') {
    $template->assign('success_message', 'Thao tác thành công.');
}