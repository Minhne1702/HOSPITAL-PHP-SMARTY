<?php
/*************************************************************************
Timeslots List
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_timeslots.class.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('timeslots', 'view');

$dao = new ClinicTimeslots();

$timeslotsBaseUrl = clinicEntityReturnUrl('timeslots');

$adminListUrl  = $timeslotsBaseUrl;
$adminAddUrl   = $timeslotsBaseUrl . '?action=create';
$adminCleanUrl = $timeslotsBaseUrl . '?action=cleantrash';

$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển' => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] ?? 'Quản lý website' => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_timeslots'] ?? 'Khung giờ khám' => $adminListUrl,
    $amessages['list_item'] ?? 'Danh sách' => ''
);

$template->assign('topNav', $topNav);

$listTabs = array(
    'Danh sách' => $adminListUrl,
    'Thêm mới'  => $adminAddUrl,
    'Dọn rác'   => $adminCleanUrl
);

$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

$notice = strtolower(trim((string)$request->element('notice')));

if ($notice === 'add-success') {
    $template->assign('success_message', 'Thêm khung giờ thành công.');
} elseif ($notice === 'edit-success') {
    $template->assign('success_message', 'Cập nhật khung giờ thành công.');
} elseif ($notice === 'delete-success') {
    $template->assign('success_message', 'Đã chuyển khung giờ vào thùng rác.');
} elseif ($notice === 'restore-success') {
    $template->assign('success_message', 'Khôi phục khung giờ thành công.');
} elseif ($notice === 'clean-success') {
    $template->assign('success_message', 'Đã xóa vĩnh viễn khung giờ.');
} elseif ($notice === 'toggle-success') {
    $template->assign('success_message', 'Đổi trạng thái khung giờ thành công.');
} elseif ($notice === 'save-fail') {
    $template->assign('error_message', 'Không thể lưu khung giờ. Vui lòng thử lại.');
} elseif ($notice === 'delete-fail') {
    $template->assign('error_message', 'Không thể xóa khung giờ. Vui lòng thử lại.');
}

function redirectTimeslotsList($notice = '')
{
    $url = '/admin.php?op=clinic_admin&act=timeslots&mod=list';

    if ($notice !== '') {
        $url .= '&notice=' . urlencode($notice);
    }

    header('Location: ' . $url);
    exit;
}

$action = strtolower(trim((string)$request->element('action')));
$itemId = (int)$request->element('id');
if ($action === 'edit' && $itemId > 0) {
    include_once ROOT_PATH . 'modules/clinic_admin/manage/timeslotsedit.module.php';
    return;
}

if ($action === 'delete' && $itemId > 0) {
    include_once ROOT_PATH . 'modules/clinic_admin/manage/timeslotsdelete.module.php';
    return;
}

if ($action === 'cleantrash') {
    include_once ROOT_PATH . 'modules/clinic_admin/manage/timeslotscleantrash.module.php';
    return;
}

if ($action === 'toggle' && $itemId > 0) {
    $clinicUserInfo->checkPermission('timeslots', 'edit');

    $row = $dao->getRowById($itemId);

    if (!$row || (int)($row['is_active'] ?? 1) === -1) {
        redirectTimeslotsList('save-fail');
    }

    $result = $dao->toggleActive($itemId);

    if ($result !== false) {
        redirectTimeslotsList('toggle-success');
    }

    redirectTimeslotsList('save-fail');
}

$rows = $dao->select(
    '*',
    '`is_active` <> -1',
    array(
        'sort_order' => 'ASC',
        'start_time' => 'ASC',
        'id' => 'ASC'
    ),
    0,
    500
);

$timeslots = array();

if ($rows && is_array($rows)) {
    foreach ($rows as $row) {
        $start = trim((string)($row['start_time'] ?? ''));
        $end   = trim((string)($row['end_time'] ?? ''));
        $id    = (int)($row['id'] ?? 0);

        $timeslots[] = array(
            'id'         => $id,
            'label'      => trim((string)($row['label'] ?? '')),
            'start_time' => $start !== '' ? substr($start, 0, 5) : '',
            'end_time'   => $end !== '' ? substr($end, 0, 5) : '',
            'sort_order' => isset($row['sort_order']) ? (int)$row['sort_order'] : 0,
            'is_active'  => isset($row['is_active']) ? (int)$row['is_active'] : 1,

            'edit_url'   => $timeslotsBaseUrl . '?action=edit&id=' . (int)$id,
'delete_url' => $timeslotsBaseUrl . '?action=delete&id=' . (int)$id,
'toggle_url' => $timeslotsBaseUrl . '?action=toggle&id=' . (int)$id,
        );
    }
}

$canAdd    = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('timeslots', 'add') === 1;
$canEdit   = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('timeslots', 'edit') === 1;
$canDelete = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('timeslots', 'delete') === 1;
$canClean  = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('timeslots', 'clean') === 1;

$template->assign('timeslots', $timeslots);
$template->assign('can_add', $canAdd ? 1 : 0);
$template->assign('can_edit', $canEdit ? 1 : 0);
$template->assign('can_delete', $canDelete ? 1 : 0);
$template->assign('can_clean', $canClean ? 1 : 0);

$template->assign('timeslot_add_url', $adminAddUrl);
$template->assign('timeslot_form_action', $adminAddUrl);
$template->assign('timeslot_back_url', $adminListUrl);
$template->assign('timeslot_cleantrash_url', $adminCleanUrl);

$template->assign('admin_clinic_action', 'list');

$templateFile = 'timeslots.tpl.html';
?>