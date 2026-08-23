
<?php
/*************************************************************************
Diseases List
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon May 18 2026
Coder:
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'includes/admin/functions.inc.php';
global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('diseases', 'view');

include_once(ROOT_PATH . 'classes/dao/clinic_diseases.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_diseasecategorys.class.php');

/*
 * Allowed sort keys - prevent SQL injection
 */
$allow_sort_keys = array(
    'id',
    'disease_name',
    'icd_code',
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

if (!in_array($sort_direction, array('ASC', 'DESC'))) {
    $sort_direction = 'DESC';
}

$template->assign('sd', $sort_direction);

/*
 * Top navigation
 */
$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển'
        => '/' . clinicAdminScript() . '?op=dashboard',

    $amessages['manage_website'] ?? 'Quản lý website'
        => '/' . clinicAdminScript() . '?op=manage',

    $amessages['manage_diseases'] ?? 'Quản lý bệnh'
        => '/' . clinicAdminScript() . '?op=clinic_admin&act=diseases',

    $amessages['list_item'] ?? 'Danh sách'
        => ''
);

$template->assign('topNav', $topNav);

/*
 * Tabs
 */
$tabLink = '/admin.php?op=clinic_admin&act=diseases';

$listTabs = array(
    'Danh sách' => $tabLink . '&mod=list',
    'Thêm mới' => $tabLink . '&mod=add',
    'Import Excel' => $tabLink . '&mod=import',
    'Dọn rác'  => $tabLink . '&mod=cleantrash'
);

$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);



/*
 * Notice message
 */
$notice = strtolower(trim((string)$request->element('notice')));

$noticeMap = array(
    'add-success'      => array('success', 'Tạo bệnh mới thành công.'),
    'add-fail'         => array('error',   'Không thể tạo bệnh. Vui lòng thử lại.'),

    'edit-success'     => array('success', 'Cập nhật bệnh thành công.'),
    'edit-fail'        => array('error',   'Không thể cập nhật bệnh. Vui lòng thử lại.'),

    'delete-success'   => array('success', 'Đã chuyển bệnh vào thùng rác.'),
    'delete-fail'      => array('error',   'Không thể xóa bệnh. Vui lòng thử lại.'),

    'restore-success'  => array('success', 'Khôi phục bệnh thành công.'),
    'restore-fail'     => array('error',   'Không thể khôi phục bệnh.'),

    'clean-success'    => array('success', 'Đã xóa vĩnh viễn bệnh khỏi hệ thống.'),
    'clean-fail'       => array('error',   'Không thể xóa vĩnh viễn bệnh.'),
);

if ($notice && isset($noticeMap[$notice])) {
    if ($noticeMap[$notice][0] === 'success') {
        $template->assign('success_message', $noticeMap[$notice][1]);
    } else {
        $template->assign('error_message', $noticeMap[$notice][1]);
    }
}

/*
 * DAO
 */
$diseasesDao = new ClinicDiseases();
$diseaseCategorysDao = new ClinicDiseaseCategorys();

/*
 * Filter
 */
$filterGroup = (int)$request->element('group');

$filter = array(
    'q'     => trim((string)$request->element('q')),
    'group' => $filterGroup,
);

/*
 * Chỉ lấy bệnh chưa bị xóa mềm.
 * is_active = -1 nghĩa là nằm trong thùng rác.
 */
$condition = '`is_active` <> -1';

if ($filter['q'] !== '') {
    $q = addslashes($filter['q']);

    $condition .= " AND (
        icd_code LIKE '%$q%'
        OR disease_name LIKE '%$q%'
        OR common_symptoms LIKE '%$q%'
    )";
}

if ($filter['group'] > 0) {
    $condition .= " AND category_id = " . (int)$filter['group'];
}

/*
 * Pagination
 */
$kw = $filter['q'];

$allowedIpp = array(5, 10, 15, 20, 25, 50, 100, 200, 500);

$items_per_page = $request->element('ipp') ? (int)$request->element('ipp') : DEFAULT_ADMIN_ROWS_PER_PAGE;

if (!in_array($items_per_page, $allowedIpp)) {
    $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE;
}

$page = $request->element('pg') ? (int)$request->element('pg') : 1;

if ($page < 1) {
    $page = 1;
}

$rowsPages = $diseasesDao->getNumItems('id', $condition, $items_per_page);

if (!$rowsPages || !is_array($rowsPages)) {
    $rowsPages = array('rows' => 0, 'pages' => 1);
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
    . '&act=diseases'
    . '&mod=list'
    . '&q=' . urlencode($kw)
    . '&group=' . (int)$filter['group']
    . '&ipp=' . (int)$items_per_page
    . '&sk=' . urlencode($sort_key)
    . '&sd=' . urlencode($sort_direction);

$pagerUrl = '/admin.php?' . $baseParams . '&pg=';

$rowsPageUrl = '/admin.php?op=clinic_admin'
    . '&act=diseases'
    . '&mod=list'
    . '&q=' . urlencode($kw)
    . '&group=' . (int)$filter['group']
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
 * Get disease objects
 */
$diseaseObjects = $diseasesDao->getObjects(
    $page,
    $condition,
    array($sort_key => $sort_direction),
    $items_per_page
);

/*
 * Disease category map
 */
$categoryObjects = $diseaseCategorysDao->getObjects(
    1,
    '`is_active` <> -1',
    array('category_name' => 'ASC'),
    100
);

$groupMap = array();
$groupRows = array();

if ($categoryObjects && is_array($categoryObjects)) {
    foreach ($categoryObjects as $categoryObject) {
        $gid = (int)$categoryObject->getId();
        $groupName = trim((string)$categoryObject->getCategoryName());

        $groupMap[$gid] = $groupName;

        $groupRows[] = array(
            'id'  => $gid,
            'name' => $groupName
        );
    }
}

/*
 * Build diseases data for template
 */
$diseases = array();

if ($diseaseObjects && is_array($diseaseObjects)) {
    foreach ($diseaseObjects as $diseaseObject) {
        $id = (int)$diseaseObject->getId();
        $categoryId = (int)$diseaseObject->getCategoryId();

        $diseases[] = array(
            'id'         => $id,
            'icd_code'    => trim((string)$diseaseObject->getIcdCode()),
            'name'        => trim((string)$diseaseObject->getDiseaseName()),
            'group_id'    => $categoryId,
            'group_name'  => isset($groupMap[$categoryId])
                                ? $groupMap[$categoryId]
                                : 'Chưa phân loại',
            'symptoms'    => trim((string)$diseaseObject->getCommonSymptoms()),
            'description' => trim((string)$diseaseObject->getDescription()),
            'is_active'   => ((int)$diseaseObject->getIsActive() === 1) ? 1 : 0,

            'mapping_count' => 0,
        );
    }
}

/*
 * Current item if id exists
 */
$currentId = (int)$request->element('id');

$item = array();

if ($currentId > 0) {
    $itemObject = $diseasesDao->getObject($currentId);

    if ($itemObject) {
        $item = array(
            'id'         => $currentId,
            'icd_code'    => trim((string)$itemObject->getIcdCode()),
            'name'        => trim((string)$itemObject->getDiseaseName()),
            'group_id'    => (int)$itemObject->getCategoryId(),
            'symptoms'    => trim((string)$itemObject->getCommonSymptoms()),
            'description' => trim((string)$itemObject->getDescription()),
            'is_active'   => ((int)$itemObject->getIsActive() === 1) ? 1 : 0,
        );
    }
}

/*
 * Assign template
 */
$template->assign('diseases', $diseases);
$template->assign('disease_groups', $groupRows);
$template->assign('filter', $filter);
$template->assign('item', $item);
$template->assign('id', $currentId);

$canAdd    = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('diseases', 'add') === 1;
$canEdit   = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('diseases', 'edit') === 1;
$canDelete = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('diseases', 'delete') === 1;
$canClean  = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('diseases', 'clean') === 1;
$template->assign('can_add', $canAdd ? 1 : 0);
$template->assign('can_edit', $canEdit ? 1 : 0);
$template->assign('can_delete', $canDelete ? 1 : 0);
$template->assign('can_clean', $canClean ? 1 : 0);
$template->assign('admin_clinic_action', 'list');

$templateFile = 'diseases.tpl.html';
