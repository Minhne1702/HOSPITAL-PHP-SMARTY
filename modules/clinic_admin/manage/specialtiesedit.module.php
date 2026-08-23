<?php
/*************************************************************************
Specialties Edit
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_specialtys.class.php';

global $clinicUserInfo, $amessages, $template, $request;

$clinicUserInfo->checkPermission('specialties', 'edit');

$adminListUrl  = clinicEntityReturnUrl('specialties', '', 'op=clinic_admin&act=specialties&mod=list');
$adminAddUrl   = clinicEntityReturnUrl('specialties', 'action=create', 'op=clinic_admin&act=specialties&mod=add');
$adminCleanUrl = clinicEntityReturnUrl('specialties', 'action=cleantrash', 'op=clinic_admin&act=specialties&mod=cleantrash');

$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển' => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] ?? 'Quản lý website' => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_specialties'] ?? 'Quản lý chuyên khoa' => $adminListUrl,
    $amessages['edit_item'] ?? 'Sửa' => ''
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
$obj = $itemId > 0 ? $dao->getObject($itemId) : null;

if (!$obj || !is_object($obj)) {
    clinicEntityReturnRedirect(
        'specialties',
        'notice=edit-fail',
        'op=clinic_admin&act=specialties&mod=list&notice=edit-fail'
    );
}

if (!$template->getTemplateVars('specialty_form_action')) {
    $template->assign(
        'specialty_form_action',
        clinicEntityReturnUrl(
            'specialties',
            'action=edit&id=' . $itemId,
            'op=clinic_admin&act=specialties&mod=edit&id=' . $itemId
        )
    );
}

if ($_POST) {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $name = trim((string)$request->element('category_name'));
    $desc = trim((string)$request->element('description'));

    $active = (int)$request->element('is_active');
    if ($active !== 0 && $active !== 1) {
        $active = 1;
    }

    if ($name === '') {
        $template->assign('error_message', 'Vui lòng nhập tên chuyên khoa.');
        $template->assign('item', array(
            'id' => $itemId,
            'name' => $name,
            'description' => $desc,
            'is_active' => $active
        ));
        $template->assign('id', $itemId);
    } else {
        $upd = array(
            'name'        => $name,
            'description' => $desc,
            'is_active'   => $active,
            'updated_at'  => date('Y-m-d H:i:s')
        );

        if (method_exists($dao, 'updateData')) {
            $ok = $dao->updateData($upd, $itemId);
        } else {
            $ok = $dao->update($upd, "`id` = '" . (int)$itemId . "'");
        }

        if ($ok) {
            clinicEntityReturnRedirect(
                'specialties',
                'notice=edit-success',
                'op=clinic_admin&act=specialties&mod=list&notice=edit-success'
            );
        }

        $template->assign('error_message', $amessages['save_error'] ?? 'Không thể cập nhật chuyên khoa.');
        $template->assign('item', array(
            'id' => $itemId,
            'name' => $name,
            'description' => $desc,
            'is_active' => $active
        ));
        $template->assign('id', $itemId);
    }
} else {
    $template->assign('item', array(
        'id'          => $itemId,
        'name'        => trim((string)$obj->getName()),
        'description' => trim((string)$obj->getDescription()),
        'is_active'   => ((int)$obj->getIsActive() === 1) ? 1 : 0
    ));
    $template->assign('id', $itemId);
}

$template->assign('admin_clinic_action', 'edit');
$templateFile = 'specialties.tpl.html';