<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

global $amessages;

include_once(ROOT_PATH.'languages/clinic_admin/vn.php');
include_once(ROOT_PATH.'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_appointments.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_notifications.class.php');
include_once(ROOT_PATH.'modules/helper/apifunction.php');

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole  = isset($_SESSION['clinic_role'])    ? (string)$_SESSION['clinic_role']  : CLINIC_ROLE_GUEST;
if ($clinicUserId <= 0 || $currentRole !== CLINIC_ROLE_PATIENT) {
    echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['ajax_login_required']]);
    exit;
}

if (!isset($_POST['mock_payment_done'])) {
    echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['ajax_invalid_request']]);
    exit;
}

$patientsDao     = new ClinicPatients();
$appointmentsDao = new ClinicAppointments();
$notificationsDao = new ClinicNotifications();

$patientInfo = $patientsDao->getObject($clinicUserId, 'user_id');
$patientId   = $patientInfo ? (int)$patientInfo->getId() : 0;

$aptId = (int)($_REQUEST['apt_id'] ?? 0);

if ($patientId <= 0 || $aptId <= 0) {
    echo json_encode(['success' => false, 'field' => 'apt_id', 'message' => $amessages['ajax_pay_appointment_not_found']]);
    exit;
}

$apt = $appointmentsDao->getObject($aptId);
if (!$apt || !is_object($apt) || (int)$apt->getPatientId() !== $patientId) {
    echo json_encode(['success' => false, 'field' => 'apt_id', 'message' => $amessages['ajax_pay_appointment_not_found']]);
    exit;
}

$rawStatus = (string)$apt->getStatus();
$unpaid    = (int)$apt->getIsPaid() === 0;
$canMockPay = $unpaid && $rawStatus === CLINIC_APT_STATUS_PENDING_CONFIRMATION;

if (!$canMockPay) {
    if ($unpaid && $rawStatus === CLINIC_APT_STATUS_PENDING_SPECIAL_APPROVAL) {
        echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['ajax_pay_pending_approval']]);
        exit;
    }
    if ($unpaid && $rawStatus === CLINIC_APT_STATUS_CANCELLED) {
        $reason = strtolower((string)$apt->getCancelReason());
        if (strpos($reason, 'quá hạn') !== false || strpos($reason, 'hạn thanh toán') !== false) {
            echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['ajax_pay_cancelled_overdue']]);
            exit;
        }
        echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['ajax_pay_cancelled_book_again']]);
        exit;
    }
    if (!$unpaid) {
        echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['ajax_pay_already_paid']]);
        exit;
    }
    echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['ajax_payment_invalid']]);
    exit;
}

$appointmentsDao->markPaid($aptId);
$appointmentsDao->setStatus($aptId, CLINIC_APT_STATUS_CONFIRMED);
$confirmResult = clinicApiSendAppointmentConfirmation($aptId);
$notificationsDao->pushWithRealtime(
    $clinicUserId,
    'Thanh toán thành công — Mã ' . $apt->getBookingCode(),
    'Đã ghi nhận thanh toán (giả lập). Vui lòng đến BV đúng giờ khám.',
    'appointment', 'appointment', $aptId
);

echo json_encode([
    'success' => true,
    'message' => $amessages['ajax_payment_success'],
    'redirect' => '/appointments?paid=1',
    'confirmation_sent' => !empty($confirmResult['success']) ? 1 : 0,
]);
exit;
