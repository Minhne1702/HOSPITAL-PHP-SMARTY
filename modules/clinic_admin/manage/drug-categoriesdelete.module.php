<?php
/*************************************************************************
Drug Categories Delete - Soft Delete
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon May 18 2026
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('drug-categories', 'delete');

include_once(ROOT_PATH . 'classes/dao/clinic_drugcategorys.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_drugcategoryinfo.class.php');

$listUrl  = clinicEntityReturnUrl('drug-categories', '', 'op=clinic_admin&act=drug-categories&mod=list');
$addUrl   = clinicEntityReturnUrl('drug-categories', 'action=create', 'op=clinic_admin&act=drug-categories&mod=add');
$cleanUrl = clinicEntityReturnUrl('drug-categories', 'action=cleantrash', 'op=clinic_admin&act=drug-categories&mod=cleantrash');

# Top navigation
$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển' => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] ?? 'Quản lý website' => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_drug_categories'] ?? 'Quản lý nhóm thuốc' => $listUrl,
    $amessages['delete_item'] ?? 'Xóa' => ''
);
$template->assign('topNav', $topNav);

# Tabs
$listTabs = array(
    $amessages['list_item'] ?? 'Danh sách' => $listUrl,
    $amessages['add_new'] ?? 'Thêm mới' => $addUrl,
    $amessages['clean_trash'] ?? 'Dọn rác' => $cleanUrl
);
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

if (!$template->getTemplateVars('drug_category_back_url')) {
    $template->assign('drug_category_back_url', $listUrl);
}

$dao = new ClinicDrugCategorys();

$itemId = (int)$request->element('id');

if ($itemId <= 0) {
    clinicEntityReturnRedirect(
        'drug-categories',
        'notice=delete-fail',
        'op=clinic_admin&act=drug-categories&mod=list&notice=delete-fail'
    );
}

$obj = $dao->getObject($itemId);

if (!$obj) {
    clinicEntityReturnRedirect(
        'drug-categories',
        'notice=delete-fail',
        'op=clinic_admin&act=drug-categories&mod=list&notice=delete-fail'
    );
}

if (!$template->getTemplateVars('drug_category_delete_action')) {
    $template->assign(
        'drug_category_delete_action',
        clinicEntityReturnUrl(
            'drug-categories',
            'action=delete&id=' . $itemId,
            'op=clinic_admin&act=drug-categories&mod=delete&id=' . $itemId
        )
    );
}

/*
 * POST mới xóa mềm.
 * GET chỉ hiện trang xác nhận.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $postId = (int)($_POST['id'] ?? 0);
    $confirm = (int)($_POST['confirm_delete'] ?? 0);

    if ($postId <= 0 || $postId !== $itemId || $confirm !== 1) {
        clinicEntityReturnRedirect(
            'drug-categories',
            'notice=delete-fail',
            'op=clinic_admin&act=drug-categories&mod=list&notice=delete-fail'
        );
    }

    /*
     * Xóa mềm: giữ dữ liệu, chỉ set is_active = -1
     */
    $upd = new ClinicDrugCategoryInfo(
        method_exists($obj, 'getCategoryCode') ? trim((string)$obj->getCategoryCode()) : '',
        trim((string)$obj->getCategoryName()),
        trim((string)$obj->getDescription()),
        -1,
        method_exists($obj, 'getCreatedBy') ? (int)$obj->getCreatedBy() : 0,
        method_exists($obj, 'getCreatedAt') ? (string)$obj->getCreatedAt() : date('Y-m-d H:i:s'),
        method_exists($obj, 'getSlug') ? trim((string)$obj->getSlug()) : '',
        $itemId
    );

    if ($dao->updateData($upd, $itemId)) {
        clinicEntityReturnRedirect(
            'drug-categories',
            'notice=delete-success',
            'op=clinic_admin&act=drug-categories&mod=list&notice=delete-success'
        );
    }

    clinicEntityReturnRedirect(
        'drug-categories',
        'notice=delete-fail',
        'op=clinic_admin&act=drug-categories&mod=list&notice=delete-fail'
    );
}

$template->assign('id', $itemId);
$template->assign('item', drugCategoryDeleteToArray($obj));

function drugCategoryDeleteToArray($obj) {
    return array(
        'id' => (int)$obj->getId(),
        'name' => trim((string)$obj->getCategoryName()),
        'category_name' => trim((string)$obj->getCategoryName()),
        'code' => method_exists($obj, 'getCategoryCode') ? trim((string)$obj->getCategoryCode()) : '',
        'category_code' => method_exists($obj, 'getCategoryCode') ? trim((string)$obj->getCategoryCode()) : '',
        'description' => trim((string)$obj->getDescription()),
        'is_active' => (int)$obj->getIsActive(),
        'slug' => method_exists($obj, 'getSlug') ? trim((string)$obj->getSlug()) : '',
    );
}

$template->assign('admin_clinic_action', 'delete');
$templateFile = 'drug-categories.tpl.html';