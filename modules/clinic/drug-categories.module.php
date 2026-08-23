<?php
/*************************************************************************
Clinic Drug Categories
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
$templateFile = 'drug-categories.tpl.html';
$_roleDC = isset($_SESSION['clinic_role']) ? strtolower((string)$_SESSION['clinic_role']) : 'guest';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    header('Location: /login');
    exit;
}

/*
 * Đảm bảo cổng staff luôn dùng template clinic, không bị kẹt clinic_admin.
 */
$_SESSION['template'] = 'clinic';
$userTemplate = 'clinic';
$template_dir = array(ROOT_PATH . TEMPLATE_PATH . '/clinic/');

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo;
$clinicUserInfo->checkPermission('drug-categories', 'view');

$canAdd    = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('drug-categories', 'add') === 1;
$canEdit   = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('drug-categories', 'edit') === 1;
$canDelete = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('drug-categories', 'delete') === 1;
$canClean  = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('drug-categories', 'clean') === 1;

$action    = strtolower(trim((string)(isset($_GET['action']) ? $_GET['action'] : '')));
$catId_req = (int)(isset($_GET['id']) ? $_GET['id'] : 0);

if ($action === 'create') {
    $clinicUserInfo->checkPermission('drug-categories', 'add');

    $_GET['mod'] = 'add';
    $drug_category_form_action = '/drug-categories?action=create';
    $drug_category_back_url    = '/drug-categories';
    $template->assign('admin_clinic_action', 'add');
    $template->assign('drug_category_form_action', $drug_category_form_action);
    $template->assign('drug_category_back_url', $drug_category_back_url);

    include_once ROOT_PATH . 'modules/clinic_admin/manage/drug-categoriesadd.module.php';
    return;
}

if ($action === 'edit' && $catId_req > 0) {
    $clinicUserInfo->checkPermission('drug-categories', 'edit');

    $_GET['id'] = $catId_req;
    $_GET['mod'] = 'edit';
    $drug_category_form_action = '/drug-categories?action=edit&id=' . $catId_req;
    $drug_category_back_url    = '/drug-categories';
    $template->assign('admin_clinic_action', 'edit');
    $template->assign('drug_category_form_action', $drug_category_form_action);
    $template->assign('drug_category_back_url', $drug_category_back_url);

    include_once ROOT_PATH . 'modules/clinic_admin/manage/drug-categoriesedit.module.php';
    return;
}

if ($action === 'delete' && $catId_req > 0) {
    $clinicUserInfo->checkPermission('drug-categories', 'delete');

    $_GET['id'] = $catId_req;
    $_GET['mod'] = 'delete';
    $drug_category_delete_action = '/drug-categories?action=delete&id=' . $catId_req;
    $drug_category_back_url      = '/drug-categories';
    $template->assign('admin_clinic_action', 'delete');
    $template->assign('drug_category_delete_action', $drug_category_delete_action);
    $template->assign('drug_category_back_url', $drug_category_back_url);

    include_once ROOT_PATH . 'modules/clinic_admin/manage/drug-categoriesdelete.module.php';
    return;
}

if ($action === 'cleantrash') {
    $clinicUserInfo->checkPermission('drug-categories', 'clean');

    $_GET['mod'] = 'cleantrash';
    $drug_category_cleantrash_url = '/drug-categories?action=cleantrash';
    $drug_category_restore_url    = '/drug-categories?action=cleantrash';
    $drug_category_back_url       = '/drug-categories';
    $template->assign('admin_clinic_action', 'cleantrash');
    $template->assign('drug_category_cleantrash_url', $drug_category_cleantrash_url);
    $template->assign('drug_category_restore_url', $drug_category_restore_url);
    $template->assign('drug_category_back_url', $drug_category_back_url);

    include_once ROOT_PATH . 'modules/clinic_admin/manage/drug-categoriescleantrash.module.php';
    return;
}

$template->assign('can_add',    $canAdd ? 1 : 0);
$template->assign('can_edit',   $canEdit ? 1 : 0);
$template->assign('can_delete', $canDelete ? 1 : 0);
$template->assign('can_clean',  $canClean ? 1 : 0);

include_once(ROOT_PATH . 'classes/dao/clinic_drugcategorys.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_drugs.class.php');

$catDao   = new ClinicDrugCategorys();
$drugsDao = new ClinicDrugs();

$notice = strtolower(trim((string)(isset($_GET['notice']) ? $_GET['notice'] : '')));

$noticeMap = array(
    'add-success'    => array('success', $messages['clinic_drug_cat_add_success'] ?? 'Thêm nhóm thuốc thành công.'),
    'add-fail'       => array('error',   $messages['clinic_drug_cat_add_fail'] ?? 'Không thể thêm nhóm thuốc.'),
    'edit-success'   => array('success', $messages['clinic_drug_cat_edit_success'] ?? 'Cập nhật nhóm thuốc thành công.'),
    'edit-fail'      => array('error',   $messages['clinic_drug_cat_edit_fail'] ?? 'Không thể cập nhật nhóm thuốc.'),
    'delete-success' => array('success', $messages['clinic_drug_cat_delete_success'] ?? 'Đã chuyển nhóm thuốc vào thùng rác.'),
    'delete-fail'    => array('error',   $messages['clinic_drug_cat_delete_fail'] ?? 'Không thể ẩn nhóm thuốc.'),
    'restore-success'=> array('success', $messages['clinic_drug_cat_restore_success'] ?? 'Khôi phục nhóm thuốc thành công.'),
    'restore-fail'   => array('error',   $messages['clinic_drug_cat_restore_fail'] ?? 'Không thể khôi phục nhóm thuốc.'),
    'clean-success'  => array('success', $messages['clinic_drug_cat_clean_success'] ?? 'Đã xóa vĩnh viễn nhóm thuốc khỏi hệ thống.'),
    'clean-fail'     => array('error',   $messages['clinic_drug_cat_clean_fail'] ?? 'Không thể xóa vĩnh viễn nhóm thuốc.'),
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

$template->assign('admin_clinic_action', 'list');

$catObjects = $catDao->getObjects(1, '`is_active` <> -1', array('category_name' => 'ASC'), 200);
$drugCategories = array();
if ($catObjects) {
    foreach ($catObjects as $c) {
        $catId      = $c->getId();
        $drugCount  = $drugsDao->countItems('id', "category_id = '$catId' AND is_active = 1");
        $drugCategories[] = array(
            'id'         => $catId,
            'code'        => $c->getCategoryCode(),
            'name'        => $c->getCategoryName(),
            'description' => $c->getDescription(),
            'drug_count'  => (int)$drugCount,
            'is_active'   => (int)$c->getIsActive(),
        );
    }
}
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
if ($page <= 0) {
    $page = 1;
}

$total = count($drugCategories);

$pages = (int)ceil($total / DEFAULT_ROWS_PER_PAGE);
if ($pages <= 0) {
    $pages = 1;
}

if ($page > $pages) {
    $page = $pages;
}

$drugCategories = array_slice(
    $drugCategories,
    ($page - 1) * DEFAULT_ROWS_PER_PAGE,
    DEFAULT_ROWS_PER_PAGE
);

$pagerUrl = '/drug-categories?p=%d';

include_once ROOT_PATH . 'includes/functions.inc.php';

$template->assign('pager', LinkPager($pagerUrl, $pages, $page));
$template->assign('total', $total);
$template->assign('page', $page);
$template->assign('pages', $pages);
$template->assign('limit', DEFAULT_ROWS_PER_PAGE);
$template->assign('drug_categories', $drugCategories);

