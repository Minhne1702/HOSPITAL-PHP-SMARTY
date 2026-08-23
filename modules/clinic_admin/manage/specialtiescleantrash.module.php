<?php
/*************************************************************************
Specialties Clean Trash
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_specialtys.class.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('specialties', 'clean');

$adminListUrl  = clinicEntityReturnUrl('specialties', '', 'op=clinic_admin&act=specialties&mod=list');
$adminAddUrl   = clinicEntityReturnUrl('specialties', 'action=create', 'op=clinic_admin&act=specialties&mod=add');
$adminCleanUrl = clinicEntityReturnUrl('specialties', 'action=cleantrash', 'op=clinic_admin&act=specialties&mod=cleantrash');

$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển' => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] ?? 'Quản lý website' => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_specialties'] ?? 'Quản lý chuyên khoa' => $adminListUrl,
    $amessages['clean_trash'] ?? 'Dọn rác' => ''
);
$template->assign('topNav', $topNav);

$listTabs = array(
    $amessages['list_item'] ?? 'Danh sách' => $adminListUrl,
    $amessages['add_new'] ?? 'Thêm mới' => $adminAddUrl,
    $amessages['clean_trash'] ?? 'Dọn rác' => $adminCleanUrl
);
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 3);

if (!$template->getTemplateVars('specialty_cleantrash_url')) {
    $template->assign('specialty_cleantrash_url', $adminCleanUrl);
}
if (!$template->getTemplateVars('specialty_restore_url')) {
    $template->assign('specialty_restore_url', $adminCleanUrl);
}
if (!$template->getTemplateVars('specialty_back_url')) {
    $template->assign('specialty_back_url', $adminListUrl);
}

$dao = new ClinicSpecialtys();

$notice = strtolower(trim((string)$request->element('notice')));

if ($notice === 'restore-success') {
    $template->assign('success_message', 'Khôi phục chuyên khoa thành công.');
} elseif ($notice === 'restore-fail') {
    $template->assign('error_message', 'Không thể khôi phục chuyên khoa.');
} elseif ($notice === 'clean-success') {
    $template->assign('success_message', 'Đã xóa vĩnh viễn chuyên khoa khỏi hệ thống.');
} elseif ($notice === 'clean-fail') {
    $template->assign('error_message', 'Không thể xóa vĩnh viễn chuyên khoa.');
}

$itemId = (int)$request->element('id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $postId = (int)$request->element('id');
    $do = strtolower(trim((string)$request->element('do')));

    if ($postId <= 0) {
        clinicEntityReturnRedirect(
            'specialties',
            'action=cleantrash&notice=clean-fail',
            'op=clinic_admin&act=specialties&mod=cleantrash&notice=clean-fail'
        );
    }

    $obj = $dao->getObject($postId);

    if (!$obj || !is_object($obj) || (int)$obj->getIsActive() !== 0) {
        clinicEntityReturnRedirect(
            'specialties',
            'action=cleantrash&notice=clean-fail',
            'op=clinic_admin&act=specialties&mod=cleantrash&notice=clean-fail'
        );
    }

    if ($do === 'restore') {
        $data = array(
            'is_active'  => 1,
            'updated_at' => date('Y-m-d H:i:s')
        );

        if (method_exists($dao, 'updateData')) {
            $ok = $dao->updateData($data, $postId);
        } else {
            $ok = $dao->update($data, "`id` = '" . (int)$postId . "'");
        }

        clinicEntityReturnRedirect(
            'specialties',
            'action=cleantrash&notice=' . ($ok ? 'restore-success' : 'restore-fail'),
            'op=clinic_admin&act=specialties&mod=cleantrash&notice=' . ($ok ? 'restore-success' : 'restore-fail')
        );
    }

    if ($do === 'confirm_delete') {
        $ok = $dao->delete((int)$postId);

        clinicEntityReturnRedirect(
            'specialties',
            'action=cleantrash&notice=' . ($ok ? 'clean-success' : 'clean-fail'),
            'op=clinic_admin&act=specialties&mod=cleantrash&notice=' . ($ok ? 'clean-success' : 'clean-fail')
        );
    }

    clinicEntityReturnRedirect(
        'specialties',
        'action=cleantrash&notice=clean-fail',
        'op=clinic_admin&act=specialties&mod=cleantrash&notice=clean-fail'
    );
}

if ($itemId > 0) {
    $obj = $dao->getObject($itemId);

    if (!$obj || !is_object($obj)) {
        $template->assign('error_message', 'Không tìm thấy chuyên khoa trong thùng rác.');
    } elseif ((int)$obj->getIsActive() !== 0) {
        $template->assign('error_message', 'Chuyên khoa này chưa nằm trong thùng rác nên không thể xóa hẳn.');
    } else {
        $template->assign('item', specialtyTrashToArray($obj));
        $template->assign('id', $itemId);
        $template->assign('confirm_clean', 1);
    }
}

$trashObjects = $dao->getObjects(
    1,
    "`is_active` = 0",
    array('id' => 'DESC'),
    1000
);

$trashItems = array();

if ($trashObjects && is_array($trashObjects)) {
    foreach ($trashObjects as $obj) {
        if ($obj && is_object($obj)) {
            $trashItems[] = specialtyTrashToArray($obj);
        }
    }
}

$template->assign('trash_items', $trashItems);
$template->assign('admin_clinic_action', 'cleantrash');

function specialtyTrashToArray($obj)
{
    return array(
        'id'          => (int)$obj->getId(),
        'name'        => trim((string)$obj->getName()),
        'description' => trim((string)$obj->getDescription()),
        'is_active'   => (int)$obj->getIsActive(),
        'slug'        => method_exists($obj, 'getSlug') ? trim((string)$obj->getSlug()) : ''
    );
}

$templateFile = 'specialties.tpl.html';