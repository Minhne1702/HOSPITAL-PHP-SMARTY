<?php
/*************************************************************************
Drug Categories Clean Trash
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon May 18 2026
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('drug-categories', 'clean');

include_once(ROOT_PATH . 'classes/dao/clinic_drugcategorys.class.php');

$listUrl  = clinicEntityReturnUrl('drug-categories', '', 'op=clinic_admin&act=drug-categories&mod=list');
$addUrl   = clinicEntityReturnUrl('drug-categories', 'action=create', 'op=clinic_admin&act=drug-categories&mod=add');
$cleanUrl = clinicEntityReturnUrl('drug-categories', 'action=cleantrash', 'op=clinic_admin&act=drug-categories&mod=cleantrash');

# Top navigation
$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển' => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] ?? 'Quản lý website' => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_drug_categories'] ?? 'Quản lý nhóm thuốc' => $listUrl,
    $amessages['clean_trash'] ?? 'Dọn rác' => ''
);
$template->assign('topNav', $topNav);

# Tabs
$listTabs = array(
    $amessages['list_item'] ?? 'Danh sách' => $listUrl,
    $amessages['add_new'] ?? 'Thêm mới' => $addUrl,
    $amessages['clean_trash'] ?? 'Dọn rác' => $cleanUrl
);
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 3);

if (!$template->getTemplateVars('drug_category_cleantrash_url')) {
    $template->assign('drug_category_cleantrash_url', $cleanUrl);
}
if (!$template->getTemplateVars('drug_category_back_url')) {
    $template->assign('drug_category_back_url', $listUrl);
}

$dao = new ClinicDrugCategorys();

$notice = strtolower(trim((string)$request->element('notice')));

if ($notice === 'restore-success') {
    $template->assign('success_message', 'Khôi phục nhóm thuốc thành công.');
} elseif ($notice === 'restore-fail') {
    $template->assign('error_message', 'Không thể khôi phục nhóm thuốc.');
} elseif ($notice === 'clean-success') {
    $template->assign('success_message', 'Đã xóa vĩnh viễn nhóm thuốc.');
} elseif ($notice === 'clean-fail') {
    $template->assign('error_message', 'Không thể xóa vĩnh viễn nhóm thuốc.');
}

$itemId = (int)$request->element('id');

/*
 * POST: restore hoặc xóa hẳn
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $postId = (int)($_POST['id'] ?? 0);
    $do = strtolower(trim((string)($_POST['do'] ?? '')));

    if ($postId <= 0) {
        clinicEntityReturnRedirect(
            'drug-categories',
            'action=cleantrash&notice=clean-fail',
            'op=clinic_admin&act=drug-categories&mod=cleantrash&notice=clean-fail'
        );
    }

    $obj = $dao->getObject($postId);

    if (!$obj) {
        clinicEntityReturnRedirect(
            'drug-categories',
            'action=cleantrash&notice=clean-fail',
            'op=clinic_admin&act=drug-categories&mod=cleantrash&notice=clean-fail'
        );
    }

    if ((int)$obj->getIsActive() !== -1) {
        clinicEntityReturnRedirect(
            'drug-categories',
            'action=cleantrash&notice=clean-fail',
            'op=clinic_admin&act=drug-categories&mod=cleantrash&notice=clean-fail'
        );
    }

    /*
     * Khôi phục nhóm thuốc
     */
    if ($do === 'restore') {
        include_once(ROOT_PATH . 'classes/dao/clinic_drugcategoryinfo.class.php');

        $upd = new ClinicDrugCategoryInfo(
            method_exists($obj, 'getCategoryCode') ? trim((string)$obj->getCategoryCode()) : '',
            trim((string)$obj->getCategoryName()),
            trim((string)$obj->getDescription()),
            1,
            method_exists($obj, 'getCreatedBy') ? (int)$obj->getCreatedBy() : 0,
            method_exists($obj, 'getCreatedAt') ? (string)$obj->getCreatedAt() : date('Y-m-d H:i:s'),
            method_exists($obj, 'getSlug') ? trim((string)$obj->getSlug()) : '',
            $postId
        );

        if ($dao->updateData($upd, $postId)) {
            clinicEntityReturnRedirect(
                'drug-categories',
                'action=cleantrash&notice=restore-success',
                'op=clinic_admin&act=drug-categories&mod=cleantrash&notice=restore-success'
            );
        }

        clinicEntityReturnRedirect(
            'drug-categories',
            'action=cleantrash&notice=restore-fail',
            'op=clinic_admin&act=drug-categories&mod=cleantrash&notice=restore-fail'
        );
    }

    /*
     * Xóa hẳn khỏi DB
     */
    if ($do === 'confirm_delete') {
        $dao->delete("`id` = '$postId'");
        clinicEntityReturnRedirect(
            'drug-categories',
            'action=cleantrash&notice=clean-success',
            'op=clinic_admin&act=drug-categories&mod=cleantrash&notice=clean-success'
        );
    }

    clinicEntityReturnRedirect(
        'drug-categories',
        'action=cleantrash&notice=clean-fail',
        'op=clinic_admin&act=drug-categories&mod=cleantrash&notice=clean-fail'
    );
}

/*
 * GET có id: hiện trang xác nhận xóa vĩnh viễn
 */
if ($itemId > 0) {
    $obj = $dao->getObject($itemId);

    if (!$obj) {
        $template->assign('error_message', 'Không tìm thấy nhóm thuốc trong thùng rác.');
    } elseif ((int)$obj->getIsActive() !== -1) {
        $template->assign('error_message', 'Nhóm thuốc này chưa nằm trong thùng rác nên không thể xóa hẳn.');
    } else {
        $template->assign('item', drugCategoryTrashToArray($obj));
        $template->assign('id', $itemId);
        $template->assign('confirm_clean', 1);
    }
}

/*
 * GET không có id: hiện danh sách thùng rác
 */
$trashObjects = $dao->getObjects(
    1,
    "`is_active` = -1",
    array('id' => 'DESC'),
    1000
);

$trashItems = array();

if ($trashObjects && is_array($trashObjects)) {
    foreach ($trashObjects as $obj) {
        $trashItems[] = drugCategoryTrashToArray($obj);
    }
}

$template->assign('trash_items', $trashItems);

function drugCategoryTrashToArray($obj) {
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

$template->assign('admin_clinic_action', 'cleantrash');
$templateFile = 'drug-categories.tpl.html';