<?php
/*************************************************************************
Clinic List Appointments
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once(ROOT_PATH . 'includes/clinic_admin/functions.inc.php');
include_once(ROOT_PATH . 'includes/clinic_admin/sessions.inc.php');
include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) { echo json_encode(array('error' => 'Unauthorized')); exit; }

$page   = (int)($_GET['page'] ?? 1);
$ipp    = (int)($_GET['ipp'] ?? 20);
$status = trim((string)($_GET['status'] ?? ''));
$cond   = '1>0';
if ($status !== '') {
    $cond = "`status` = '" . addslashes($status) . "'";
}
$dao = new ClinicAppointments();
$rows = $dao->getObjects($page, $cond, array('id' => 'DESC'), $ipp);
$out = array();
if ($rows) {
    foreach ($rows as $r) {
        $out[] = array(
            'id'               => (int)$r->getId(),
            'booking_code'     => $r->getBookingCode(),
            'patient_id'       => (int)$r->getPatientId(),
            'doctor_id'        => (int)$r->getDoctorId(),
            'appointment_time' => $r->getAppointmentTime(),
            'status'           => $r->getStatus(),
            'type'             => $r->getAppointmentType(),
            'is_active'        => (int)$r->getIsActive(),
        );
    }
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);
