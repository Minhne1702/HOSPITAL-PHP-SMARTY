<?php
/*************************************************************************
Special Booking Approval
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo;
$clinicUserInfo->checkPermission('special-booking-approval', 'edit');
# Top navigation
$topNav = array($amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
                $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
                $amessages['manage_special_booking_approval'] => '/' . clinicAdminScript() . '?op=manage&act=special-booking-approval',
                $amessages['edit_item'] => '');
$template->assign('topNav', $topNav);
# Tabs
$tabLink = '/' . clinicAdminScript() . '?op=manage&act=special-booking-approval';
$listTabs = array($amessages['list_item'] => $tabLink . '&mod=list',
                $amessages['edit_item'] => $tabLink . '&mod=edit');
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 2);

include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');

$dao = new ClinicAppointments();
$itemId = (int)$request->element('id');
$obj = $itemId > 0 ? $dao->getObject($itemId) : null;

if (!$obj) {
    clinicEntityReturnRedirect('special-booking-approval', 'notice=edit-fail');
}

if ($_POST) {
    // Verify CSRF token for state-changing operation
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }
    $validate = validateData($request);
    if ($validate['invalid']) {
        $template->assign('error', $validate);
        if ($obj) $template->assign('item', $obj);
    } else {
        $status  = trim((string)$request->element('status'));
        $reason  = trim((string)$request->element('approval_reason'));
        $fee     = (int)$request->element('consult_fee_vnd');

        include_once(ROOT_PATH . 'classes/dao/clinic_appointmentinfo.class.php');
        $upd = new ClinicAppointmentInfo(
            (string)$obj->getBookingCode(), (int)$obj->getPatientId(), (int)$obj->getDoctorId(),
            (int)$obj->getDoctorScheduleId(), (int)$obj->getClinicId(),
            (string)$obj->getBookTime(), (string)$obj->getAppointmentTime(),
            (string)$obj->getSymptomsInitial(), (string)$obj->getAppointmentType(), $status,
            (int)$obj->getIsPaid(), (string)$obj->getPaymentDeadline(),
            $reason, (int)$obj->getIsActive(),
            (int)$obj->getCreatedBy(), (string)$obj->getCreatedAt(), $itemId,
            $fee
        );
        if ($dao->updateData($upd, $itemId)) {
            clinicWriteAuditLog((int)$clinicUserInfo->getId(), 'update', 'special_booking', $itemId, json_encode(array(
                'status' => $status,
                'fee' => $fee,
                'reason' => $reason,
                'success' => true
            ), JSON_UNESCAPED_UNICODE));
            clinicEntityReturnRedirect('special-booking-approval', 'notice=edit-success');
        }
        clinicWriteAuditLog((int)$clinicUserInfo->getId(), 'update', 'special_booking', $itemId, json_encode(array(
            'status' => $status,
            'error' => 'update_failed',
            'success' => false
        ), JSON_UNESCAPED_UNICODE));
        $template->assign('error_message', $amessages['save_error']);
    }
} else {
    if ($obj) $template->assign('item', $obj);
}

function validateData($request) {
    global $amessages;
    include_once(ROOT_PATH . 'classes/data/validate.class.php');
    $error = array();
    $validate = new Validate();
    $error['invalid'] = 0;
    $error['INPUT']['status'] = $validate->validString($request->element('status'), $amessages['approval_status']);
    $error['INPUT']['consult_fee_vnd'] = $validate->validPlusInteger($request->element('consult_fee_vnd'), $amessages['consult_fee']);
    if ($error['INPUT']['status']['error'] || $error['INPUT']['consult_fee_vnd']['error']) {
        $error['invalid'] = 1;
        return $error;
    }
    $error['invalid'] = 0;
    return $error;
}

$template->assign('admin_clinic_action', 'edit');
$templateFile = 'special-booking-approval.tpl.html';