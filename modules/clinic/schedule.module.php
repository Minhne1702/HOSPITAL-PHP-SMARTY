<?php
/*************************************************************************
Clinic Schedule
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
// Đúng pattern cty: module tự khai báo template của mình
$templateFile = 'schedule.tpl.html';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

if ($clinicUserId <= 0) {
    header('Location: /login');
    exit;
}
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo;
$clinicUserInfo->checkPermission('schedule', 'view');

include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_notifications.class.php');

$doctorsDao = new ClinicDoctors();
$doctorInfo = $doctorsDao->getByUserId($clinicUserId);

if (!$doctorInfo) {
    $doctorId   = 0;
    $clinicId   = 0;
    $doctorName = $messages['clinic_schedule_unknown_doctor'];
} else {
    $doctorId   = (int)$doctorInfo->getId();
    $clinicId   = (int)$doctorInfo->getClinicId();
    $doctorName = (string)$doctorInfo->getFullName();
}

$nextMonday = strtotime('next monday');
$weekDates  = array();
for ($i = 0; $i < 7; $i++) {
    $weekDates[$i] = date('Y-m-d', $nextMonday + $i * 86400);
}

$shiftsBySlot = array('morning' => null, 'afternoon' => null, 'evening' => null);
$scheduleData = array();

$template->assign('schedule',   $scheduleData);
$template->assign('week_dates', $weekDates);
$template->assign('shifts',     $shiftsBySlot);
?>
