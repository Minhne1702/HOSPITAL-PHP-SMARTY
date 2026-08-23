<?php
/*************************************************************************
Specialties Delete - Soft Delete
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_specialtys.class.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('specialties', 'delete');

$adminListUrl  = clinicEntityReturnUrl('specialties', '', 'op=clinic_admin&act=specialties&mod=list');
$adminAddUrl   = clinicEntityReturnUrl('specialties', 'action=create', 'op=clinic_admin&act=specialties&mod=add');
$adminCleanUrl = clinicEntityReturnUrl('specialties', 'action=cleantrash', 'op=clinic_admin&act=specialties&mod=cleantrash');

$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển' => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] ?? 'Quản lý website' => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_specialties'] ?? 'Quản lý chuyên khoa' => $adminListUrl,
    $amessages['delete_item'] ?? 'Xóa' => ''
);
$template->assign('topNav', $topNav);

$listTabs = array(
    $amessages['list_item'] ?? 'Danh sách' => $adminListUrl,
    $amessages['add_new'] ?? 'Thêm mới' => $adminAddUrl,
    $amessages['clean_trash'] ?? 'Dọn rác' => $adminCleanUrl
);
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

if (!$template->getTemplateVars('specialty_back_url')) {
    $template->assign('specialty_back_url', $adminListUrl);
}

$dao = new ClinicSpecialtys();

$itemId = (int)$request->element('id');

if ($itemId <= 0) {
    clinicEntityReturnRedirect(
        'specialties',
        'notice=delete-fail',
        'op=clinic_admin&act=specialties&mod=list&notice=delete-fail'
    );
}

$obj = $dao->getObject($itemId);

if (!$obj || !is_object($obj)) {
    clinicEntityReturnRedirect(
        'specialties',
        'notice=delete-fail',
        'op=clinic_admin&act=specialties&mod=list&notice=delete-fail'
    );
}

if (!$template->getTemplateVars('specialty_delete_action')) {
    $template->assign(
        'specialty_delete_action',
        clinicEntityReturnUrl(
            'specialties',
            'action=delete&id=' . $itemId,
            'op=clinic_admin&act=specialties&mod=delete&id=' . $itemId
        )
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $postId  = (int)$request->element('id');
    $confirm = (int)$request->element('confirm_delete');

    if ($postId <= 0 || $postId !== $itemId || $confirm !== 1) {
        clinicEntityReturnRedirect(
            'specialties',
            'notice=delete-fail',
            'op=clinic_admin&act=specialties&mod=list&notice=delete-fail'
        );
    }

    $data = array(
        'is_active'  => 0,
        'updated_at' => date('Y-m-d H:i:s')
    );

    if (method_exists($dao, 'updateData')) {
        $ok = $dao->updateData($data, $itemId);
    } else {
        $ok = $dao->update($data, "`id` = '" . (int)$itemId . "'");
    }

    if ($ok) {
        clinicEntityReturnRedirect(
            'specialties',
            'notice=delete-success',
            'op=clinic_admin&act=specialties&mod=list&notice=delete-success'
        );
    }

    clinicEntityReturnRedirect(
        'specialties',
        'notice=delete-fail',
        'op=clinic_admin&act=specialties&mod=list&notice=delete-fail'
    );
}

$template->assign('id', $itemId);
$template->assign('item', array(
    'id'          => $itemId,
    'name'        => trim((string)$obj->getName()),
    'description' => trim((string)$obj->getDescription()),
    'is_active'   => (int)$obj->getIsActive()
));

$template->assign('admin_clinic_action', 'delete');

$templateFile = 'specialties.tpl.html';