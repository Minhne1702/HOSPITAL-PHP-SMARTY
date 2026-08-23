<?php
/*************************************************************************
Drugs Delete - Soft Delete
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $request, $template, $amessages;

$clinicUserInfo->checkPermission('drugs', 'delete');

include_once ROOT_PATH . 'classes/dao/clinic_drugs.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_druginfo.class.php';

$adminListUrl  = clinicEntityReturnUrl('drugs', '', 'op=clinic_admin&act=drugs&mod=list');
$adminAddUrl   = clinicEntityReturnUrl('drugs', 'action=create', 'op=clinic_admin&act=drugs&mod=add');
$adminCleanUrl = clinicEntityReturnUrl('drugs', 'action=cleantrash', 'op=clinic_admin&act=drugs&mod=cleantrash');

$template->assign('topNav', array(
    $amessages['dash_board'] ?? 'Bảng điều khiển' => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_drugs'] ?? 'Quản lý thuốc' => $adminListUrl,
    $amessages['delete_item'] ?? 'Xóa' => ''
));

$template->assign('listTabs', array(
    $amessages['list_item'] ?? 'Danh sách' => $adminListUrl,
    $amessages['add_new'] ?? 'Thêm mới' => $adminAddUrl,
    $amessages['clean_trash'] ?? 'Thùng rác' => $adminCleanUrl
));
$template->assign('currentTab', 1);

$dao = new ClinicDrugs();

$itemId = (int)$request->element('id');

if ($itemId <= 0) {
    clinicEntityReturnRedirect(
        'drugs',
        'notice=delete-fail',
        'op=clinic_admin&act=drugs&mod=list&notice=delete-fail'
    );
}

$obj = $dao->getObject($itemId);

if (!$obj) {
    clinicEntityReturnRedirect(
        'drugs',
        'notice=delete-fail',
        'op=clinic_admin&act=drugs&mod=list&notice=delete-fail'
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $postId = (int)($_POST['id'] ?? 0);
    $confirm = (int)($_POST['confirm_delete'] ?? 0);

    if ($postId <= 0 || $postId !== $itemId || $confirm !== 1) {
        clinicEntityReturnRedirect(
            'drugs',
            'notice=delete-fail',
            'op=clinic_admin&act=drugs&mod=list&notice=delete-fail'
        );
    }

    $upd = new ClinicDrugInfo(
        (int)$obj->getCategoryId(),
        method_exists($obj, 'getDrugCode') ? trim((string)$obj->getDrugCode()) : '',
        trim((string)$obj->getDrugName()),
        trim((string)$obj->getDosageForm()),
        trim((string)$obj->getUnit()),
        trim((string)$obj->getStrength()),
        trim((string)$obj->getSideEffects()),
        trim((string)$obj->getContraindications()),
        method_exists($obj, 'getPrice') ? (float)$obj->getPrice() : 0,
        -1,
        method_exists($obj, 'getCreatedBy') ? (int)$obj->getCreatedBy() : 0,
        method_exists($obj, 'getCreatedAt') ? (string)$obj->getCreatedAt() : date('Y-m-d H:i:s'),
        method_exists($obj, 'getSlug') ? trim((string)$obj->getSlug()) : '',
        $itemId
    );

    if ($dao->updateData($upd, $itemId)) {
        clinicEntityReturnRedirect(
            'drugs',
            'notice=delete-success',
            'op=clinic_admin&act=drugs&mod=list&notice=delete-success'
        );
    }

    clinicEntityReturnRedirect(
        'drugs',
        'notice=delete-fail',
        'op=clinic_admin&act=drugs&mod=list&notice=delete-fail'
    );
}

if (!$template->getTemplateVars('drug_delete_action')) {
    $template->assign(
        'drug_delete_action',
        '/admin.php?op=clinic_admin&act=drugs&mod=delete&id=' . $itemId
    );
}

if (!$template->getTemplateVars('drug_back_url')) {
    $template->assign(
        'drug_back_url',
        '/admin.php?op=clinic_admin&act=drugs&mod=list'
    );
}

$template->assign('id', $itemId);

$template->assign('item', array(
    'id' => $itemId,
    'drug_name' => trim((string)$obj->getDrugName()),
    'name' => trim((string)$obj->getDrugName()),
    'strength' => trim((string)$obj->getStrength()),
    'dosage_form' => trim((string)$obj->getDosageForm()),
    'unit' => trim((string)$obj->getUnit()),
));

$template->assign('admin_clinic_action', 'delete');

$templateFile = 'drugs.tpl.html';
?>