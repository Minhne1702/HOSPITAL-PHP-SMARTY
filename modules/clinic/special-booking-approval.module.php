<?php
/*************************************************************************
Clinic Special Booking Approval
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
$templateFile = 'special-booking-approval.tpl.html';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    return;
}
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo;
$clinicUserInfo->checkPermission('special-booking-approval', 'view');

include_once ROOT_PATH . 'classes/dao/clinic_appointments.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_appointmentinfo.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_notifications.class.php';

$apDao   = new ClinicAppointments();
$patDao  = new ClinicPatients();
$docDao  = new ClinicDoctors();
$notiDao = new ClinicNotifications();

$listRows = array();
$pend = $apDao->getObjects(
    1,
    "`status` = '" . CLINIC_APT_STATUS_PENDING_SPECIAL_APPROVAL . "' AND `is_active` = 1",
    array('appointment_time' => 'ASC'),
    200
);
if (!$pend || !is_array($pend)) {
    $pend = array();
}
if (is_array($pend)) {
    foreach ($pend as $p) {
        if (!is_object($p)) {
            continue;
        }
        $did = (int)$p->getDoctorId();
        $d   = $docDao->getObject($did);
        $listRows[] = array(
            'id'               => $p->getId(),
            'booking_code'     => $p->getBookingCode(),
            'patient_id'       => $p->getPatientId(),
            'appointment_time' => $p->getAppointmentTime(),
            'consult_fee_vnd'  => (int)$p->getConsultFeeVnd(),
            'doctor_name'      => $d ? $d->getFullName() : ('#' . $did),
        );
    }
}

$successMessage = '';
$errorMessage = '';
if (!empty($_GET['notice'])) {
    $notice = (string)$_GET['notice'];
    if ($notice === 'success') {
        $successMessage = htmlspecialchars((string)($_GET['msg'] ?? 'Thao tác thành công.'), ENT_QUOTES, 'UTF-8');
    } elseif ($notice === 'error') {
        $errorMessage = htmlspecialchars((string)($_GET['msg'] ?? 'Thao tác thất bại.'), ENT_QUOTES, 'UTF-8');
    }
}
$template->assign('success_message', $successMessage);
$template->assign('error_message', $errorMessage);

$template->assign('pending_special', $listRows);
