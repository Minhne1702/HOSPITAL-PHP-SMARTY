<?php
/*************************************************************************
Clinic Timeslots
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
$templateFile = 'timeslots.tpl.html';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    return;
}
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo;
global $amessages;

$_SESSION['template'] = 'clinic';
$userTemplate = 'clinic';
$template_dir = array(ROOT_PATH . TEMPLATE_PATH . '/clinic/');
$template->assign('userTemplate', 'clinic');

$clinicUserInfo->checkPermission('timeslots', 'view');

$canAdd    = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('timeslots', 'add') === 1;
$canEdit   = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('timeslots', 'edit') === 1;
$canDelete = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('timeslots', 'delete') === 1;
$canClean  = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('timeslots', 'clean') === 1;

include_once ROOT_PATH . 'classes/dao/clinic_timeslots.class.php';

$dao    = new ClinicTimeslots();
$action = isset($_GET['action']) ? strtolower(trim((string)$_GET['action'])) : '';
$itemId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$timeslotsUrl = clinicEntityReturnUrl('timeslots');

if ($action === '') {
    $query = parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
    $params = array();

    if ($query) {
        parse_str($query, $params);
    }

    $action = isset($params['action']) ? strtolower(trim((string)$params['action'])) : '';
    $itemId = isset($params['id']) ? (int)$params['id'] : $itemId;
}

function _tsFormatTime($t)
{
    $t = trim((string)$t);
    if (preg_match('/^\d{1,2}:\d{2}$/', $t)) {
        return strlen($t) === 5 ? $t : sprintf('%02d:%02d', (int)substr($t, 0, strpos($t, ':')), (int)substr($t, strpos($t, ':') + 1));
    }
    if (preg_match('/^\d{1,2}:\d{2}:\d{2}$/', $t)) {
        return substr($t, 0, 5);
    }

    return '';
}

$_roleTs = isset($_SESSION['clinic_role']) ? strtolower((string)$_SESSION['clinic_role']) : '';

if ($action === 'create') {
    $clinicUserInfo->checkPermission('timeslots', 'add');

    $_GET['mod'] = 'add';
    $template->assign('admin_clinic_action', 'add');
    $template->assign('timeslot_form_action', '/timeslots?action=create');
    $template->assign('timeslot_back_url', '/timeslots');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/timeslotsadd.module.php';
    return;
}

if ($action === 'edit' && $itemId > 0) {
    $clinicUserInfo->checkPermission('timeslots', 'edit');

    $_GET['id'] = $itemId;
    $_GET['mod'] = 'edit';
    $template->assign('admin_clinic_action', 'edit');
    $template->assign('timeslot_form_action', '/timeslots?action=edit&id=' . $itemId);
    $template->assign('timeslot_back_url', '/timeslots');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/timeslotsedit.module.php';
    return;
}

if ($action === 'delete' && $itemId > 0) {
    $clinicUserInfo->checkPermission('timeslots', 'delete');

    $_GET['id'] = $itemId;
    $_GET['mod'] = 'delete';
    $template->assign('admin_clinic_action', 'delete');
    $template->assign('timeslot_delete_action', '/timeslots?action=delete&id=' . $itemId);
    $template->assign('timeslot_back_url', '/timeslots');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/timeslotsdelete.module.php';
    return;
}

if ($action === 'cleantrash') {
    $clinicUserInfo->checkPermission('timeslots', 'clean');

    $_GET['mod'] = 'cleantrash';
    $template->assign('admin_clinic_action', 'cleantrash');
    $template->assign('timeslot_cleantrash_url', '/timeslots?action=cleantrash');
    $template->assign('timeslot_restore_url', '/timeslots?action=cleantrash');
    $template->assign('timeslot_back_url', '/timeslots');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/timeslotscleantrash.module.php';
    return;
}

if ($action === 'toggle' && $itemId > 0) {
    $clinicUserInfo->checkPermission('timeslots', 'edit');

    $tgl = $dao->toggleActive($itemId);

    if ($tgl !== false) {
        clinicRedirect($timeslotsUrl, 'success', $amessages['ajax_timeslot_toggled'] ?? 'Đã chuyển trạng thái.');
    }

    clinicRedirect($timeslotsUrl, 'error', $messages['clinic_timeslot_toggle_error'] ?? 'Lỗi.');
}

$editRow = null;
if ($action === 'edit' && $itemId > 0) {
    $clinicUserInfo->checkPermission('timeslots', 'view');
    $editRow = $dao->getRowById($itemId);
    if (!$editRow) {
        clinicRedirect($timeslotsUrl, 'error', $messages['clinic_timeslot_not_found'] ?? 'Không tìm thấy khung giờ.');
    }
}

if ($editRow) {
    $template->assign('edit_start', substr((string)($editRow['start_time'] ?? ''), 0, 5));
    $template->assign('edit_end', substr((string)($editRow['end_time'] ?? ''), 0, 5));
}

$template->assign('can_add',    $canAdd ? 1 : 0);
$template->assign('can_edit',   $canEdit ? 1 : 0);
$template->assign('can_delete', $canDelete ? 1 : 0);
$template->assign('can_clean',  $canClean ? 1 : 0);

$notice = isset($_GET['notice']) ? (string)$_GET['notice'] : '';

if ($notice === '') {
    $query = parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
    $params = array();

    if ($query) {
        parse_str($query, $params);
    }

    $notice = isset($params['notice']) ? (string)$params['notice'] : '';
}

if ($notice === 'add-success') {
    $template->assign('success_message', 'Thêm khung giờ thành công.');
} elseif ($notice === 'edit-success') {
    $template->assign('success_message', 'Cập nhật khung giờ thành công.');
} elseif ($notice === 'delete-success') {
    $template->assign('success_message', 'Đã chuyển khung giờ vào thùng rác.');
} elseif ($notice === 'clean-success') {
    $template->assign('success_message', 'Đã xóa vĩnh viễn khung giờ.');
} elseif ($notice === 'restore-success') {
    $template->assign('success_message', 'Khôi phục khung giờ thành công.');
}

$rows = $dao->listAllSorted(false);
$list = array();
if ($rows && is_array($rows)) {
    foreach ($rows as $r) {
        if (isset($r['is_active']) && (int)$r['is_active'] === -1) {
            continue;
        }

        $st = isset($r['start_time']) ? substr((string)$r['start_time'], 0, 5) : '';
        $en = isset($r['end_time']) ? substr((string)$r['end_time'], 0, 5) : '';

        $list[] = array(
            'id'        => (int)$r['id'],
            'label'      => isset($r['label']) ? (string)$r['label'] : '',
            'start_time' => $st,
            'end_time'   => $en,
            'is_active'  => isset($r['is_active']) ? (int)$r['is_active'] : 0,
            'sort_order' => isset($r['sort_order']) ? (int)$r['sort_order'] : 0,
        );
    }
}

$template->assign('timeslots', $list);
$template->assign('edit_item', $editRow);
