<?php
/*************************************************************************
Drugs List
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon May 18 2026
Coder:
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'includes/admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('drugs', 'view');

include_once(ROOT_PATH . 'classes/dao/clinic_drugs.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_drugcategorys.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_inventoryitems.class.php');

if ($_POST && isset($_POST['action']) && $_POST['action'] === 'save') {
    $editId = (int)($_POST['id'] ?? 0);
    $actionPerm = $editId > 0 ? 'edit' : 'add';
    $clinicUserInfo->checkPermission('drugs', $actionPerm);

    $drugDao = new ClinicDrugs();

    $name   = trim((string)($_POST['drug_name'] ?? $_POST['name'] ?? ''));
    $code   = strtoupper(trim((string)($_POST['drug_code'] ?? '')));
    $catId  = (int)($_POST['category_id'] ?? 0);
    $form   = trim((string)($_POST['dosage_form'] ?? ''));
    $unit   = trim((string)($_POST['unit'] ?? ''));
    $str    = trim((string)($_POST['strength'] ?? $_POST['concentration'] ?? ''));
    $side   = trim((string)($_POST['side_effects'] ?? ''));
    $contra = trim((string)($_POST['contraindications'] ?? ''));
    $price  = (float)($_POST['price'] ?? 0);

    include_once(ROOT_PATH . 'classes/data/textfilter.class.php');

    $textFilter = new TextFilter();

    $slugInput = trim((string)($_POST['slug'] ?? ''));

    if ($slugInput === '') {
        $slugInput = $name;
    }

    $slug = $textFilter->urlize($slugInput, false, '-');

    if ($slug === '') {
        $slug = 'item';
    }

    if ($editId > 0) {
        $obj = $drugDao->getObject($editId);

        if (!$obj) {
            $template->assign('error_message', 'Thuốc không tồn tại.');
        } else {
            $i = 0;
            $dup = 1;

            while ($dup) {
                $test = $slug . ($i ? '-' . $i : '');
                $dup = $drugDao->checkDuplicate($test, 'slug', "`id` <> '$editId'");

                if ($dup) {
                    $i++;
                }
            }

            $slug .= $i ? '-' . $i : '';

            include_once(ROOT_PATH . 'classes/dao/clinic_druginfo.class.php');

            $upd = new ClinicDrugInfo(
                $catId,
                $code,
                $name,
                $form,
                $unit,
                $str,
                $side,
                $contra,
                $price,
                (int)$obj->getIsActive(),
                (int)$obj->getCreatedBy(),
                (string)$obj->getCreatedAt(),
                $slug,
                $editId
            );

            if ($drugDao->updateData($upd, $editId)) {
                clinicAdminRedirect('manage', 'act=drugs&notice=edit-success');
            }

            $template->assign('error_message', $amessages['save_error'] ?? 'Không thể lưu dữ liệu.');
        }
    } else {
        $i = 0;
        $dup = 1;

        while ($dup) {
            $test = $slug . ($i ? '-' . $i : '');
            $dup = $drugDao->checkDuplicate($test, 'slug');

            if ($dup) {
                $i++;
            }
        }

        $slug .= $i ? '-' . $i : '';

        include_once(ROOT_PATH . 'classes/dao/clinic_druginfo.class.php');

        $info = new ClinicDrugInfo(
            $catId,
            $code,
            $name,
            $form,
            $unit,
            $str,
            $side,
            $contra,
            $price,
            1,
            0,
            date('Y-m-d H:i:s'),
            $slug
        );

        $newId = $drugDao->addData($info);

        if ($newId) {
            clinicAdminRedirect('manage', 'act=drugs&notice=add-success');
        }

        $template->assign('error_message', $amessages['save_error'] ?? 'Không thể lưu dữ liệu.');
    }
}

/*
 * Allowed sort keys - prevent SQL injection
 */
$allow_sort_keys = array(
    'id',
    'drug_name',
    'name',
    'category_id',
    'is_active',
    'created_at'
);

$sort_key = $request->element('sk', 'id');

if (!in_array($sort_key, $allow_sort_keys)) {
    $sort_key = 'id';
}

$template->assign('sk', $sort_key);

$sort_direction = strtoupper((string)$request->element('sd', 'DESC'));

if (!in_array($sort_direction, array('ASC', 'DESC'), true)) {
    $sort_direction = 'DESC';
}

$template->assign('sd', $sort_direction);

/*
 * Top navigation
 */
$topNav = array(
    ($amessages['dash_board'] ?? 'Dashboard') => '/' . clinicAdminScript() . '?op=dashboard',
    ($amessages['manage_website'] ?? 'Quản lý website') => '/' . clinicAdminScript() . '?op=manage',
    ($amessages['manage_drugs'] ?? 'Quản lý thuốc') => '/' . clinicAdminScript() . '?op=manage&act=drugs',
    ($amessages['list_item'] ?? 'Danh sách') => ''
);

$template->assign('topNav', $topNav);

/*
 * Tabs
 */
$tabLink = '/' . clinicAdminScript() . '?op=manage&act=drugs';

$listTabs = array(
    ($amessages['list_item'] ?? 'Danh sách') => $tabLink . '&mod=list',
    ($amessages['add_new'] ?? 'Thêm mới') => $tabLink . '&mod=add',
    'Import Excel' => $tabLink . '&mod=import',
    ($amessages['clean_trash'] ?? 'Thùng rác') => $tabLink . '&mod=cleantrash'
);

$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

/*
 * Notice
 */
$notice = strtolower(trim((string)$request->element('notice')));

$noticeMap = array(
    'add-success'    => array('success', 'Tạo thuốc mới thành công.'),
    'add-fail'       => array('error',   'Không thể tạo thuốc. Vui lòng thử lại.'),
    'edit-success'   => array('success', 'Cập nhật thuốc thành công.'),
    'edit-fail'      => array('error',   'Không thể cập nhật thuốc. Vui lòng thử lại.'),
    'delete-success' => array('success', 'Đã xóa thuốc thành công.'),
    'delete-fail'    => array('error',   'Không thể xóa thuốc. Vui lòng thử lại.'),
);

if ($notice && isset($noticeMap[$notice])) {
    if ($noticeMap[$notice][0] === 'success') {
        $template->assign('success_message', $noticeMap[$notice][1]);
    } else {
        $template->assign('error_message', $noticeMap[$notice][1]);
    }
}

$drugsDao = new ClinicDrugs();
$drugCategorysDao = new ClinicDrugCategorys();
$inventoryDao = new ClinicInventoryItems();

/*
 * Filter
 */
$filterStockStatus = strtolower(trim((string)$request->element('stock_status')));

if (!in_array($filterStockStatus, array('', 'ok', 'low', 'out', 'expiring'), true)) {
    $filterStockStatus = '';
}

$filter = array(
    'q'            => trim((string)$request->element('q')),
    'category'     => (int)$request->element('category'),
    'stock_status' => $filterStockStatus,
);

/*
 * Lấy tồn kho trước để lọc low/out/expiring bằng condition.
 * Không sửa đoạn phân trang, chỉ bổ sung condition trước khi phân trang chạy.
 */
$today = date('Y-m-d');
$expiringLimit = date('Y-m-d', strtotime('+30 days'));

$stockByDrug = array();
$nearestExpiryByDrug = array();
$lotByDrug = array();

$inventoryObjects = $inventoryDao->getObjects(
    1,
    '1>0',
    array('id' => 'DESC'),
    5000
);

foreach ($inventoryObjects as $invObj) {
    $drugId = (int)$invObj->getDrugId();

    if ($drugId <= 0) {
        continue;
    }

    $qty = (int)$invObj->getQuantity();

    if (!isset($stockByDrug[$drugId])) {
        $stockByDrug[$drugId] = 0;
    }

    $stockByDrug[$drugId] += $qty;

    $expiry = trim((string)$invObj->getExpiryDate());

    if ($expiry !== '' && $expiry !== '0000-00-00') {
        if (!isset($nearestExpiryByDrug[$drugId]) || $expiry < $nearestExpiryByDrug[$drugId]) {
            $nearestExpiryByDrug[$drugId] = $expiry;
        }
    }

    $batch = trim((string)$invObj->getBatchNumber());

    if ($batch !== '' && !isset($lotByDrug[$drugId])) {
        $lotByDrug[$drugId] = $batch;
    }
}

/*
 * Danh sách ID thuốc sắp hết / sắp hết hạn.
 * Sắp hết = còn hàng và số lượng <= minQty.
 */
$defaultMinQty = 10;

$lowStockDrugIds = array();
$expiringDrugIds = array();

foreach ($stockByDrug as $drugId => $qty) {
    $drugId = (int)$drugId;
    $qty = (int)$qty;

    if ($drugId <= 0) {
        continue;
    }

    if ($qty > 0 && $qty <= $defaultMinQty) {
        $lowStockDrugIds[$drugId] = $drugId;
    }

    $expiry = $nearestExpiryByDrug[$drugId] ?? '';

    if ($expiry !== '' && $expiry >= $today && $expiry <= $expiringLimit) {
        $expiringDrugIds[$drugId] = $drugId;
    }
}

$lowStockCount = count($lowStockDrugIds);

$condition = '`is_active` <> -1';

if ($filter['q'] !== '') {
    $q = addslashes($filter['q']);
    $condition .= " AND (drug_name LIKE '%$q%' OR strength LIKE '%$q%')";
}

if ($filter['category'] > 0) {
    $condition .= " AND category_id = " . (int)$filter['category'];
}

/*
 * Lọc stock_status ngay trong condition để phân trang lấy đúng dữ liệu.
 * Không sửa code phân trang bên dưới.
 */
if ($filter['stock_status'] === 'low') {
    if (!empty($lowStockDrugIds)) {
        $condition .= ' AND id IN (' . implode(',', array_map('intval', $lowStockDrugIds)) . ')';
    } else {
        $condition .= ' AND id = 0';
    }
}

if ($filter['stock_status'] === 'expiring') {
    if (!empty($expiringDrugIds)) {
        $condition .= ' AND id IN (' . implode(',', array_map('intval', $expiringDrugIds)) . ')';
    } else {
        $condition .= ' AND id = 0';
    }
}

$kw = $filter['q'];

/*
 * GIỮ NGUYÊN PHÂN TRANG
 */
$allowedIpp = array(5, 10, 15, 20, 25, 50, 100, 200, 500);

$items_per_page = $request->element('ipp') ? (int)$request->element('ipp') : DEFAULT_ADMIN_ROWS_PER_PAGE;

if (!in_array($items_per_page, $allowedIpp)) {
    $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE;
}

$page = $request->element('pg') ? (int)$request->element('pg') : 1;

if ($page < 1) {
    $page = 1;
}

$rowsPages = $drugsDao->getNumItems('id', $condition, $items_per_page);

if (!$rowsPages || !is_array($rowsPages)) {
    $rowsPages = array(
        'rows' => 0,
        'pages' => 1
    );
}

$rows = isset($rowsPages['rows']) ? (int)$rowsPages['rows'] : 0;
$pages = isset($rowsPages['pages']) ? (int)$rowsPages['pages'] : 1;

if ($pages < 1) {
    $pages = 1;
}

if ($page > $pages) {
    $page = $pages;
}

$start_num = ($page - 1) * $items_per_page + 1;

$template->assign('ipp', $items_per_page);
$template->assign('pg', $page);
$template->assign('rowsPages', $rowsPages);
$template->assign('rows', $rows);
$template->assign('pages', $pages);
$template->assign('startNum', $start_num);

$baseParams = 'op=clinic_admin'
    . '&act=drugs'
    . '&mod=list'
    . '&q=' . urlencode($kw)
    . '&category=' . (int)$filter['category']
    . '&stock_status=' . urlencode($filter['stock_status'])
    . '&ipp=' . (int)$items_per_page
    . '&sk=' . urlencode($sort_key)
    . '&sd=' . urlencode($sort_direction);

$pagerUrl = '/admin.php?' . $baseParams . '&pg=';

$rowsPageUrl = '/admin.php?op=clinic_admin'
    . '&act=drugs'
    . '&mod=list'
    . '&q=' . urlencode($kw)
    . '&category=' . (int)$filter['category']
    . '&stock_status=' . urlencode($filter['stock_status'])
    . '&sk=' . urlencode($sort_key)
    . '&sd=' . urlencode($sort_direction)
    . '&pg=1'
    . '&ipp=';

$template->assign('optionPager', optionPager($pagerUrl, $pages, $page));
$template->assign('optionRowsPerPage', optionRowsPerPage($items_per_page));
$template->assign('rowsPageUrl', $rowsPageUrl);

$template->assign('pagerUrlFirst', $pagerUrl . 1);
$template->assign('pagerUrlPrev', $pagerUrl . max(1, $page - 1));
$template->assign('pagerUrlNext', $pagerUrl . min($pages, $page + 1));
$template->assign('pagerUrlLast', $pagerUrl . $pages);

/*
 * Lấy thuốc sau khi condition đã có filter đúng
 */
$drugObjects = $drugsDao->getObjects(
    $page,
    $condition,
    array($sort_key => $sort_direction),
    $items_per_page
);

/*
 * Nhóm thuốc
 */
$categoryObjects = $drugCategorysDao->getObjects(
    1,
    '1>0',
    array('category_name' => 'ASC'),
    500
);

$categoryMap = array();
$categoryRows = array();

foreach ($categoryObjects as $catObj) {
    $cid = (int)$catObj->getId();
    $catName = trim((string)$catObj->getCategoryName());

    $categoryMap[$cid] = $catName;

    $categoryRows[] = array(
        'id' => $cid,
        'name' => $catName
    );
}

/*
 * Build rows hiển thị
 */
$drugs = array();

foreach ($drugObjects as $drugObj) {
    $id = (int)$drugObj->getId();
    $catId = (int)$drugObj->getCategoryId();

    $stockQty = $stockByDrug[$id] ?? 0;
    $minQty = $defaultMinQty;

    $expiryDate = $nearestExpiryByDrug[$id] ?? '';

    $isExpiring = (
        $expiryDate !== ''
        && $expiryDate >= $today
        && $expiryDate <= $expiringLimit
    ) ? 1 : 0;

    /*
     * Chuẩn hóa dạng bào chế
     */
    $dosageRaw = trim((string)$drugObj->getDosageForm());

    $dosageKey = function_exists('mb_strtolower')
        ? mb_strtolower($dosageRaw, 'UTF-8')
        : strtolower($dosageRaw);

    $dosageMap = array(
        'tablet' => 'Viên nén',
        'capsule' => 'Viên nang',
        'syrup' => 'Siro',
        'injection' => 'Dung dịch tiêm',
        'cream' => 'Kem/Mỡ',
        'drop' => 'Nhỏ giọt',

        'vien' => 'Viên nén',
        'viên' => 'Viên nén',
        'viên nén' => 'Viên nén',
        'viên nang' => 'Viên nang',
        'siro' => 'Siro',
        'tiêm' => 'Dung dịch tiêm',
        'dung dịch tiêm' => 'Dung dịch tiêm',
        'kem' => 'Kem/Mỡ',
        'kem/mỡ' => 'Kem/Mỡ',
        'nhỏ giọt' => 'Nhỏ giọt',
    );

    $dosageDisplay = isset($dosageMap[$dosageKey])
        ? $dosageMap[$dosageKey]
        : $dosageRaw;

    /*
     * Chuẩn hóa đơn vị tính
     */
    $unitRaw = trim((string)$drugObj->getUnit());

    $unitKey = function_exists('mb_strtolower')
        ? mb_strtolower($unitRaw, 'UTF-8')
        : strtolower($unitRaw);

    $unitMap = array(
        'vien' => 'viên',
        'viên' => 'viên',
        'chai' => 'chai',
        'ong' => 'ống',
        'ống' => 'ống',
        'goi' => 'gói',
        'gói' => 'gói',
        'hop' => 'hộp',
        'hộp' => 'hộp',
        'lo' => 'lọ',
        'lọ' => 'lọ',
        'tuyp' => 'tuýp',
        'tube' => 'tuýp',
    );

    $unitDisplay = isset($unitMap[$unitKey])
        ? $unitMap[$unitKey]
        : $unitRaw;

    $row = array(
        'id' => $id,
        'name' => trim((string)$drugObj->getDrugName()),
        'active_ingredient' => trim((string)$drugObj->getStrength()),
        'category_id' => $catId,
        'category_name' => $categoryMap[$catId] ?? 'Chưa phân loại',

        'dosage_form' => $dosageDisplay,
        'unit' => $unitDisplay,

        'dosage_form_raw' => $dosageRaw,
        'unit_raw' => $unitRaw,

        'concentration' => trim((string)$drugObj->getStrength()),
        'stock_qty' => $stockQty,
        'min_qty' => $minQty,
        'lot_number' => $lotByDrug[$id] ?? '',
        'expiry_date' => $expiryDate,
        'is_expiring' => $isExpiring,
        'side_effects' => trim((string)$drugObj->getSideEffects()),
        'contraindications' => trim((string)$drugObj->getContraindications()),
    );

    /*
     * Giữ lại filter phụ cho ok/out.
     * low và expiring đã lọc bằng condition phía trên.
     */
    if ($filter['stock_status'] === 'ok' && !($stockQty > $minQty && !$isExpiring)) {
        continue;
    }

    if ($filter['stock_status'] === 'out' && !($stockQty <= 0)) {
        continue;
    }

    $drugs[] = $row;
}

/*
 * Current item
 */
$currentId = (int)$request->element('id');
$item = array();

if ($currentId > 0) {
    $itemObj = $drugsDao->getObject($currentId);

    if ($itemObj) {
        $catId = (int)$itemObj->getCategoryId();

        $item = array(
            'id' => $currentId,
            'name' => trim((string)$itemObj->getDrugName()),
            'active_ingredient' => trim((string)$itemObj->getStrength()),
            'category_id' => $catId,
            'dosage_form' => trim((string)$itemObj->getDosageForm()),
            'unit' => trim((string)$itemObj->getUnit()),
            'concentration' => trim((string)$itemObj->getStrength()),
            'stock_qty' => $stockByDrug[$currentId] ?? 0,
            'min_qty' => $defaultMinQty,
            'lot_number' => $lotByDrug[$currentId] ?? '',
            'expiry_date' => $nearestExpiryByDrug[$currentId] ?? '',
            'side_effects' => trim((string)$itemObj->getSideEffects()),
            'contraindications' => trim((string)$itemObj->getContraindications()),
        );
    }
}

/*
 * Assign
 */
$template->assign('drugs', $drugs);
$template->assign('drug_categories', $categoryRows);
$template->assign('filter', $filter);
$template->assign('low_stock_count', $lowStockCount);
$template->assign('item', $item);
$template->assign('id', $currentId);

/*
 * Permissions
 */
$canAdd = $clinicUserInfo->isClinicAdmin()
    || (int)$clinicUserInfo->getPermission('drugs', 'add') === 1;

$canEdit = $clinicUserInfo->isClinicAdmin()
    || (int)$clinicUserInfo->getPermission('drugs', 'edit') === 1;

$canDelete = $clinicUserInfo->isClinicAdmin()
    || (int)$clinicUserInfo->getPermission('drugs', 'delete') === 1;

$canClean = $clinicUserInfo->isClinicAdmin()
    || (int)$clinicUserInfo->getPermission('drugs', 'clean') === 1;

$template->assign('can_add', $canAdd ? 1 : 0);
$template->assign('can_edit', $canEdit ? 1 : 0);
$template->assign('can_delete', $canDelete ? 1 : 0);
$template->assign('can_clean', $canClean ? 1 : 0);

$templateFile = 'drugs.tpl.html';