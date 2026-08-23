<?php

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole = isset($_SESSION['clinic_role']) ? strtolower((string)$_SESSION['clinic_role']) : 'guest';
$allowedRoles = array('admin', 'receptionist', 'doctor');
if ($clinicUserId <= 0 || !in_array($currentRole, $allowedRoles, true)) {
    exit(json_encode(array(
        'success' => false,
        'message' => $amessages['ajax_login_required'],
        'data' => array()
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

$date = isset($_POST['date']) ? trim($_POST['date']) : '';
$clinicId = (int)($_POST['clinic_id'] ?? 0);
if ($clinicId <= 0 && $currentRole === 'doctor') {
    $docDao = new ClinicDoctors();
    $docObj = $docDao->getByUserId($clinicUserId);
    if ($docObj) {
        $clinicId = (int)$docObj->getClinicId();
    }
}

$result = clinicApiGetQueue($date, $clinicId);

exit(json_encode(array(
    'success' => true,
    'message' => $amessages['clinic_success'],
    'data' => $result['data']
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

?>