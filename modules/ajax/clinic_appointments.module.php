<?php
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');
include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$role = isset($_SESSION['clinic_role']) ? strtolower($_SESSION['clinic_role']) : CLINIC_ROLE_GUEST;
$act = isset($_REQUEST['act']) ? trim($_REQUEST['act']) : '';

if ($clinicUserId <= 0) {
    echo json_encode(array(
        'success' => false,
        'message' => $amessages['clinic_login_required']
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($act == '') {
    echo json_encode(array(
        'success' => false,
        'message' => $amessages['clinic_apt_action_invalid']
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

$appointmentsDao = new ClinicAppointments();

if ($act == 'list') {
    $status = isset($_GET['status']) ? trim($_GET['status']) : '';
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;

    $userIdForAppointment = $clinicUserId;

    if ($role == CLINIC_ROLE_PATIENT) {
        $patientsDao = new ClinicPatients();

        $patientObjects = $patientsDao->getObjects(
            1,
            "`user_id` = '$clinicUserId' AND `is_active` = 1",
            array(),
            1
        );

        if ($patientObjects && isset($patientObjects[0])) {
            $userIdForAppointment = (int)$patientObjects[0]->getId();
        }
    }

    if ($role == CLINIC_ROLE_DOCTOR) {
        $doctorsDao = new ClinicDoctors();

        $doctorObjects = $doctorsDao->getObjects(
            1,
            "`user_id` = '$clinicUserId' AND `is_active` = 1",
            array(),
            1
        );

        if ($doctorObjects && isset($doctorObjects[0])) {
            $userIdForAppointment = (int)$doctorObjects[0]->getId();
        }
    }

    $result = clinicApiGetAppointments(
        $userIdForAppointment,
        $role,
        $status,
        $page,
        $limit
    );

    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($act == 'cancel_patient') {
    $appointmentId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';

    if ($role != CLINIC_ROLE_PATIENT) {
        echo json_encode(array(
            'success' => false,
            'message' => $amessages['clinic_apt_only_patient_cancel']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($appointmentId <= 0) {
        echo json_encode(array(
            'success' => false,
            'message' => $amessages['clinic_apt_invalid']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $appointment = $appointmentsDao->getObject($appointmentId);

    if (!$appointment) {
        echo json_encode(array(
            'success' => false,
            'message' => $amessages['clinic_apt_not_found']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $patientsDao = new ClinicPatients();

    $patientObjects = $patientsDao->getObjects(
        1,
        "`user_id` = '$clinicUserId' AND `is_active` = 1",
        array(),
        1
    );

    $patientId = 0;

    if ($patientObjects && isset($patientObjects[0])) {
        $patientId = (int)$patientObjects[0]->getId();
    }

    if ((int)$appointment->getPatientId() != $patientId) {
        echo json_encode(array(
            'success' => false,
            'message' => $amessages['clinic_apt_no_cancel_permission']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $status = $appointment->getStatus();

    if (
        $status == CLINIC_APT_STATUS_COMPLETED
        || $status == CLINIC_APT_STATUS_CANCELLED
        || $status == CLINIC_APT_STATUS_IN_EXAM
    ) {
        echo json_encode(array(
            'success' => false,
            'message' => $amessages['clinic_apt_cannot_cancel']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($reason == '') {
        $reason = $amessages['clinic_apt_patient_cancel_reason'];
    }

    $appointmentsDao->update(array(
        'status' => CLINIC_APT_STATUS_CANCELLED,
        'cancel_reason' => addslashes($reason)
    ), "`id` = '$appointmentId'");

    echo json_encode(array(
        'success' => true,
        'message' => $amessages['clinic_apt_cancel_success'],
        'redirect' => '/appointments'
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($act == 'confirm') {
    $appointmentId = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($role != CLINIC_ROLE_ADMIN && $role != CLINIC_ROLE_RECEPTIONIST) {
        echo json_encode(array(
            'success' => false,
            'message' => $amessages['clinic_apt_no_confirm_permission']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($appointmentId <= 0) {
        echo json_encode(array(
            'success' => false,
            'message' => $amessages['clinic_apt_invalid']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $appointment = $appointmentsDao->getObject($appointmentId);

    if (!$appointment) {
        echo json_encode(array(
            'success' => false,
            'message' => $amessages['clinic_apt_not_found']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($appointment->getStatus() != CLINIC_APT_STATUS_PENDING_CONFIRMATION) {
        echo json_encode(array(
            'success' => false,
            'message' => $amessages['clinic_apt_not_pending_confirm']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $appointmentsDao->update(array(
        'status' => CLINIC_APT_STATUS_CONFIRMED
    ), "`id` = '$appointmentId'");

    clinicApiSendAppointmentConfirmation($appointmentId);

    echo json_encode(array(
        'success' => true,
        'message' => $amessages['clinic_apt_confirm_success'],
        'redirect' => '/appointments'
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($act == 'cancel_admin') {
    $appointmentId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';

    if ($role != CLINIC_ROLE_ADMIN && $role != CLINIC_ROLE_RECEPTIONIST) {
        echo json_encode(array(
            'success' => false,
            'message' => $amessages['clinic_apt_no_admin_cancel_permission']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($appointmentId <= 0) {
        echo json_encode(array(
            'success' => false,
            'message' => $amessages['clinic_apt_invalid']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $appointment = $appointmentsDao->getObject($appointmentId);

    if (!$appointment) {
        echo json_encode(array(
            'success' => false,
            'message' => $amessages['clinic_apt_not_found']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($appointment->getStatus() == CLINIC_APT_STATUS_COMPLETED) {
        echo json_encode(array(
            'success' => false,
            'message' => $amessages['clinic_apt_completed_cannot_cancel']
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($reason == '') {
        $reason = $amessages['clinic_apt_staff_cancel_reason'];
    }

    $appointmentsDao->update(array(
        'status' => CLINIC_APT_STATUS_CANCELLED,
        'cancel_reason' => addslashes($reason)
    ), "`id` = '$appointmentId'");

    echo json_encode(array(
        'success' => true,
        'message' => $amessages['clinic_apt_cancel_success'],
        'redirect' => '/appointments'
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(array(
    'success' => false,
    'message' => $amessages['clinic_apt_action_invalid']
), JSON_UNESCAPED_UNICODE);
exit;
