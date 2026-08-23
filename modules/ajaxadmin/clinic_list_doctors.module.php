<?php
/*************************************************************************
Clinic List Doctors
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
include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) { echo json_encode(array('error' => 'Unauthorized')); exit; }

$page = (int)($_GET['page'] ?? 1);
$ipp  = (int)($_GET['ipp'] ?? 20);
$kw   = trim((string)($_GET['kw'] ?? ''));
$cond = '1>0';
if ($kw !== '') {
    $safeKw = addslashes($kw);
    $cond = "(`full_name` LIKE '%$safeKw%' OR `specialty` LIKE '%$safeKw%')";
}
$dao = new ClinicDoctors();
$rows = $dao->getObjects($page, $cond, array('id' => 'DESC'), $ipp);
$out = array();
if ($rows) {
    foreach ($rows as $r) {
        $out[] = array(
            'id'          => (int)$r->getId(),
            'full_name'   => $r->getFullName(),
            'specialty'   => $r->getSpecialty(),
            'degree'      => $r->getDegree(),
            'doctor_code' => $r->getDoctorCode(),
            'is_active'   => (int)$r->getIsActive(),
        );
    }
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);
