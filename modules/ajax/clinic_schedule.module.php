<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

global $amessages;

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    echo json_encode([
        'success' => false,
        'field'   => 'auth',
        'message' => $amessages['ajax_login_required_msg'],
        'redirect' => '/login',
    ]);
    exit;
}

include_once(ROOT_PATH.'includes/clinic_admin/functions.inc.php');
global $clinicUserInfo;
$clinicUserInfo->checkPermission('schedule', 'edit');

include_once(ROOT_PATH.'classes/dao/clinic_doctors.class.php');

$doctorsDao = new ClinicDoctors();
$doctorInfo = $doctorsDao->getByUserId($clinicUserId);

if (!$doctorInfo) {
    echo json_encode([
        'success' => false,
        'field'   => 'form',
        'message' => $amessages['clinic_doctor_not_found'],
    ]);
    exit;
}

$doctorId   = (int)$doctorInfo->getId();

if ($doctorId <= 0) {
    echo json_encode([
        'success' => false,
        'field'   => 'form',
        'message' => $amessages['clinic_doctor_not_found'],
    ]);
    exit;
}

echo json_encode([
    'success' => false,
    'field'   => 'schedule',
    'message' => $amessages['clinic_schedule_unavailable'],
]);
exit;