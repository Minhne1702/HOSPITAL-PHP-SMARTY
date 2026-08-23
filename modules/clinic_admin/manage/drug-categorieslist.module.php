<?php
/*************************************************************************
Drug Categories List
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon May 18 2026
Coder:
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'includes/admin/functions.inc.php';
global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('drug-categories', 'view');

include_once(ROOT_PATH . 'classes/dao/clinic_drugcategorys.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_drugs.class.php');

/*
 * Xử lý add/edit nhanh từ modal cũ nếu còn submit action=save.
 * Nếu bạn đã tách add/edit riêng thì đoạn này vẫn giữ được, không ảnh hưởng.
 */
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'save') {
    $editId = (int)($_POST['id'] ?? 0);
    $actionPerm = $editId > 0 ? 'edit' : 'add';

    $clinicUserInfo->checkPermission('drug-categories', $actionPerm);

    $dao  = new ClinicDrugCategorys();

    $name = trim((string)($_POST['category_name'] ?? $_POST['name'] ?? ''));
    $code = strtoupper(trim((string)($_POST['category_code'] ?? $_POST['code'] ?? '')));
    $desc = trim((string)($_POST['description'] ?? ''));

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
        $obj = $dao->getObject($editId);

        if (!$obj) {
            $template->assign('error_message', 'Danh mục không tồn tại.');
        } else {
            $i = 0;
            $dup = 1;

            while ($dup) {
                $test = $slug . ($i ? '-' . $i : '');
                $dup = $dao->checkDuplicate($test, 'slug', "`id` <> '$editId'");

                if ($dup) {
                    $i++;
                }
            }

            $slug .= $i ? '-' . $i : '';

            include_once(ROOT_PATH . 'classes/dao/clinic_drugcategoryinfo.class.php');

            $upd = new ClinicDrugCategoryInfo(
                $code,
                $name,
                $desc,
                (int)$obj->getIsActive(),
                (int)$obj->getCreatedBy(),
                (string)$obj->getCreatedAt(),
                $slug,
                $editId
            );

            if ($dao->updateData($upd, $editId)) {
                clinicAdminRedirect('manage', 'act=drug-categories&notice=edit-success');
            }

            $template->assign('error_message', $amessages['save_error'] ?? 'Không thể lưu dữ liệu.');
        }
    } else {
        $i = 0;
        $dup = 1;

        while ($dup) {
            $test = $slug . ($i ? '-' . $i : '');
            $dup = $dao->checkDuplicate($test, 'slug');

            if ($dup) {
                $i++;
            }
        }

        $slug .= $i ? '-' . $i : '';

        include_once(ROOT_PATH . 'classes/dao/clinic_drugcategoryinfo.class.php');

        $info = new ClinicDrugCategoryInfo(
            $code,
            $name,
            $desc,
            1,
            0,
            date('Y-m-d H:i:s'),
            $slug
        );

        $newId = $dao->addData($info);

        if ($newId) {
            clinicAdminRedirect('manage', 'act=drug-categories&notice=add-success');
        }

        $template->assign('error_message', $amessages['save_error'] ?? 'Không thể lưu dữ liệu.');
    }
}

/*
 * Top navigation
 */
$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển' => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] ?? 'Quản lý website' => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_drug_categories'] ?? 'Quản lý nhóm thuốc' => '/' . clinicAdminScript() . '?op=manage&act=drug-categories',
    $amessages['list_item'] ?? 'Danh sách' => ''
);
$template->assign('topNav', $topNav);

/*
 * Tabs
 */
$tabLink = '/' . clinicAdminScript() . '?op=manage&act=drug-categories';

$listTabs = array(
    $amessages['list_item'] ?? 'Danh sách' => $tabLink . '&mod=list',
    $amessages['add_new'] ?? 'Thêm mới' => $tabLink . '&mod=add',
    'Import Excel' => $tabLink . '&mod=import',
    $amessages['clean_trash'] ?? 'Dọn rác' => $tabLink . '&mod=cleantrash'
);

$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

/*
 * Allowed sort keys - prevent SQL injection
 */
$allow_sort_keys = array('id', 'category_name', 'category_code', 'is_active', 'created_at');

$sort_key = $request->element('sk', 'id');

if (!in_array($sort_key, $allow_sort_keys)) {
    $sort_key = 'id';
}

$template->assign('sk', $sort_key);

$sort_direction = strtoupper((string)$request->element('sd', 'DESC'));

if (!in_array($sort_direction, array('ASC', 'DESC'))) {
    $sort_direction = 'DESC';
}

$template->assign('sd', $sort_direction);

$notice = strtolower(trim((string)$request->element('notice')));

$noticeMap = array(
    'add-success'      => array('success', 'Tạo danh mục thuốc mới thành công.'),
    'add-fail'         => array('error', 'Không thể tạo danh mục thuốc. Vui lòng thử lại.'),
    'edit-success'     => array('success', 'Cập nhật danh mục thuốc thành công.'),
    'edit-fail'        => array('error', 'Không thể cập nhật danh mục thuốc. Vui lòng thử lại.'),
    'delete-success'   => array('success', 'Đã chuyển danh mục thuốc vào thùng rác.'),
    'delete-fail'      => array('error', 'Không thể xóa danh mục thuốc. Vui lòng thử lại.'),
    'restore-success'  => array('success', 'Khôi phục danh mục thuốc thành công.'),
    'restore-fail'     => array('error', 'Không thể khôi phục danh mục thuốc.'),
    'clean-success'    => array('success', 'Đã xóa vĩnh viễn danh mục thuốc.'),
    'clean-fail'       => array('error', 'Không thể xóa vĩnh viễn danh mục thuốc.'),
);

if ($notice && isset($noticeMap[$notice])) {
    if ($noticeMap[$notice][0] === 'success') {
        $template->assign('success_message', $noticeMap[$notice][1]);
    } else {
        $template->assign('error_message', $noticeMap[$notice][1]);
    }
}

$drugCategorysDao = new ClinicDrugCategorys();
$drugsDao = new ClinicDrugs();

/*
 * Filter
 */
$filterStatus = strtolower(trim((string)$request->element('status')));

if (!in_array($filterStatus, array('', 'active', 'inactive', 'all'), true)) {
    $filterStatus = '';
}

$filter = array(
    'q' => trim((string)$request->element('q')),
    'status' => $filterStatus,
);

/*
 * Không lấy danh mục đã xóa mềm.
 * is_active = -1 nghĩa là nằm trong thùng rác.
 */
$condition = '`is_active` <> -1';

if ($filter['q'] !== '') {
    $q = addslashes($filter['q']);
    $condition .= " AND (category_code LIKE '%$q%' OR category_name LIKE '%$q%')";
}

if ($filter['status'] === 'active') {
    $condition .= " AND is_active = 1";
} elseif ($filter['status'] === 'inactive') {
    $condition .= " AND is_active = 0";
}
$kw = $filter['q'];

$allowedIpp = array(5, 10, 15, 20, 25, 50, 100, 200, 500);

$items_per_page = $request->element('ipp')
    ? (int)$request->element('ipp')
    : DEFAULT_ADMIN_ROWS_PER_PAGE;

if (!in_array($items_per_page, $allowedIpp)) {
    $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE;
}

$page = $request->element('pg')
    ? (int)$request->element('pg')
    : 1;

if ($page < 1) {
    $page = 1;
}

$rowsPages = $drugCategorysDao->getNumItems('id', $condition, $items_per_page);

if (!$rowsPages || !is_array($rowsPages)) {
    $rowsPages = array(
        'rows'  => 0,
        'pages' => 1
    );
}

$rows = isset($rowsPages['rows']) ? (int)$rowsPages['rows'] : 0;

$pages = ($items_per_page > 0)
    ? (int)ceil($rows / $items_per_page)
    : 1;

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
    . '&act=drug-categories'
    . '&mod=list'
    . '&q=' . urlencode($kw)
    . '&status=' . urlencode($filter['status'])
    . '&ipp=' . (int)$items_per_page
    . '&sk=' . urlencode($sort_key)
    . '&sd=' . urlencode($sort_direction);

$pagerUrl = '/admin.php?' . $baseParams . '&pg=';

$rowsPageUrl = '/admin.php?op=clinic_admin'
    . '&act=drug-categories'
    . '&mod=list'
    . '&q=' . urlencode($kw)
    . '&status=' . urlencode($filter['status'])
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
 * Lấy danh mục
 */
$categoryObjects = $drugCategorysDao->getObjects(
    $page,
    $condition,
    array($sort_key => $sort_direction),
    $items_per_page
);

/*
 * Đếm số thuốc theo danh mục.
 * Không đếm thuốc đã bị xóa mềm.
 */
$drugCountByCategory = array();

$drugObjects = $drugsDao->getObjects(
    1,
    '`is_active` <> -1',
    array(),
    1000
);

if ($drugObjects && is_array($drugObjects)) {
    foreach ($drugObjects as $drugObject) {
        $catId = (int)$drugObject->getCategoryId();

        if ($catId > 0) {
            $drugCountByCategory[$catId] = ($drugCountByCategory[$catId] ?? 0) + 1;
        }
    }
}

/*
 * Chuẩn hóa dữ liệu đưa sang template
 */
$drug_categories = array();

if ($categoryObjects && is_array($categoryObjects)) {
    foreach ($categoryObjects as $categoryObject) {
        $cid = (int)$categoryObject->getId();

        $drug_categories[] = array(
    'id' => $cid,
    'code' => trim((string)$categoryObject->getCategoryCode()),
    'name' => trim((string)$categoryObject->getCategoryName()),
    'description' => trim((string)$categoryObject->getDescription()),
    'drug_count' => $drugCountByCategory[$cid] ?? 0,
    'is_active' => ((int)$categoryObject->getIsActive() === 1) ? 1 : 0,
);
    }
}

/*
 * Nếu có id, lấy item hiện tại.
 * Dùng cho trường hợp template/modal cũ vẫn cần.
 */
$currentId = (int)$request->element('id');

$item = array();

if ($currentId > 0) {
    $itemObject = $drugCategorysDao->getObject($currentId);

    if ($itemObject) {
        $item = array(
    'id' => $currentId,
    'code' => trim((string)$itemObject->getCategoryCode()),
    'name' => trim((string)$itemObject->getCategoryName()),
    'description' => trim((string)$itemObject->getDescription()),
    'is_active' => ((int)$itemObject->getIsActive() === 1) ? 1 : 0,
);
    }
}

$template->assign('drug_categories', $drug_categories);
$template->assign('filter', $filter);
$template->assign('item', $item);
$template->assign('id', $currentId);

$canAdd    = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('drug-categories', 'add') === 1;
$canEdit   = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('drug-categories', 'edit') === 1;
$canDelete = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('drug-categories', 'delete') === 1;
$canClean  = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('drug-categories', 'clean') === 1;
$template->assign('can_add', $canAdd ? 1 : 0);
$template->assign('can_edit', $canEdit ? 1 : 0);
$template->assign('can_delete', $canDelete ? 1 : 0);
$template->assign('can_clean', $canClean ? 1 : 0);

$templateFile = 'drug-categories.tpl.html';