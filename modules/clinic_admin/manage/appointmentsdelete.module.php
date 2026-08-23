<?php
/*************************************************************************
Appointments Delete / Cancel
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon May 18 2026
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('appointments', 'delete');

include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');

# Top navigation
$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển' => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] ?? 'Quản lý website' => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_appointments'] ?? 'Quản lý lịch hẹn' => '/admin.php?op=clinic_admin&act=appointments',
    $amessages['delete_item'] ?? 'Hủy lịch' => ''
);
$template->assign('topNav', $topNav);

# Tabs
$tabLink = '/admin.php?op=clinic_admin&act=appointments';

$listTabs = array(
    'Danh sách' => $tabLink . '&mod=list',
    'Thêm mới' => $tabLink . '&mod=add',
    'Dọn rác'  => $tabLink . '&mod=cleantrash'
);

$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

$dao = new ClinicAppointments();

$itemId = (int)$request->element('id');

if ($itemId <= 0) {
    header('Location: /admin/appointments/list?notice=delete-fail');
    exit;
}

$obj = $dao->getObject($itemId);

if (!$obj) {
    header('Location: /admin/appointments/list?notice=delete-fail');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)$request->element('doo') === 'submit') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $postId = (int)($_POST['id'] ?? 0);
    $confirm = (int)($_POST['confirm_delete'] ?? 0);
    $reason = trim((string)($_POST['cancel_reason'] ?? ''));

    if ($postId <= 0 || $postId !== $itemId || $confirm !== 1) {
        header('Location: /admin/appointments/list?notice=delete-fail');
        exit;
    }

    $data = array(
        'status' => 'cancelled',
        'cancel_reason' => $reason !== '' ? $reason : 'Admin hủy lịch hẹn',
        'is_active' => 0
    );

    if ($dao->update($data, "`id` = '$itemId'")) {
        header('Location: /admin/appointments/list?notice=delete-success');
        exit;
    }

    header('Location: /admin/appointments/list?notice=delete-fail');
    exit;
}

$template->assign('id', $itemId);
$template->assign('item', appointmentCancelToArray($obj));

function appointmentCancelToArray($obj) {
    $aptTime = trim((string)$obj->getAppointmentTime());

    return array(
        'id'              => (int)$obj->getId(),
        'code'             => trim((string)$obj->getBookingCode()),
        'patient_id'       => (int)$obj->getPatientId(),
        'doctor_id'        => (int)$obj->getDoctorId(),
        'appointment_date' => $aptTime ? substr($aptTime, 0, 10) : '',
        'appointment_time' => $aptTime ? substr($aptTime, 11, 5) : '',
        'status'           => trim((string)$obj->getStatus()),
        'cancel_reason'    => trim((string)$obj->getCancelReason())
    );
}

$template->assign('admin_clinic_action', 'delete');

$templateFile = 'appointments.tpl.html';