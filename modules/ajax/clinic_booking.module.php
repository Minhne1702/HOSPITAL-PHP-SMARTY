<?php
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');
include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');

if (!isset($amessages) || !is_array($amessages)) {
    $amessages = array();
}

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$role = isset($_SESSION['clinic_role']) ? strtolower($_SESSION['clinic_role']) : CLINIC_ROLE_GUEST;
$act = isset($_REQUEST['act']) ? trim($_REQUEST['act']) : '';

if ($clinicUserId <= 0 || $role != CLINIC_ROLE_PATIENT) {
    echo json_encode(array(
        'success' => false,
        'message' => $amessages['clinic_login_required']
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

$patientsDao = new ClinicPatients();
$patientInfo = $patientsDao->getObject($clinicUserId, 'user_id');

if (!$patientInfo) {
    echo json_encode(array(
        'success' => false,
        'message' => $amessages['clinic_book_patient_not_found']
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

$patientId = (int)$patientInfo->getId();

if ($act == 'slots') {
    $doctorId = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
    $date = isset($_GET['date']) ? trim($_GET['date']) : '';

    $result = clinicApiGetBookingSlots($doctorId, $date);

    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($act == 'reserve') {
    $doctorId = isset($_POST['doctor_id']) ? (int)$_POST['doctor_id'] : 0;
    $slotStart = isset($_POST['slot_start']) ? trim($_POST['slot_start']) : '';

    $result = clinicApiReserveBookingSlot($patientId, $doctorId, $slotStart, 15);

    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($act == 'create') {
    $doctorId = isset($_POST['doctor_id']) ? (int)$_POST['doctor_id'] : 0;
    $date = isset($_POST['date']) ? trim($_POST['date']) : '';
    $timeslotId = isset($_POST['timeslot_id']) ? (int)$_POST['timeslot_id'] : 0;
    $appointmentType = isset($_POST['type']) ? trim($_POST['type']) : 'offline';
    $symptoms = isset($_POST['symptoms']) ? trim($_POST['symptoms']) : '';

    $result = clinicApiCreateBooking(
        $patientId,
        $doctorId,
        $date,
        $timeslotId,
        $appointmentType,
        $symptoms,
        $clinicUserId
    );

    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

echo json_encode(array(
    'success' => false,
    'message' => $amessages['clinic_request_invalid']
), JSON_UNESCAPED_UNICODE);
exit;
