<?php
$templateFile = 'appointment-pay.tpl.html';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole  = isset($_SESSION['clinic_role']) ? (string)$_SESSION['clinic_role'] : CLINIC_ROLE_GUEST;

include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_notifications.class.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$patientsDao       = new ClinicPatients();
$doctorsDao        = new ClinicDoctors();
$appointmentsDao   = new ClinicAppointments();
$notificationsDao  = new ClinicNotifications();

try {
    $appointmentsDao->autoCancelExpired();
} catch (Throwable $e) {
}

$aptId = (int)($_REQUEST['apt_id'] ?? 0);
$codeParam = isset($_REQUEST['code']) ? trim((string)$_REQUEST['code']) : '';

if ($aptId <= 0) {
    clinicRedirect('/appointments', 'error', $messages['clinic_appt_pay_not_found']);
}

$apt = $appointmentsDao->getObject($aptId);

if (!$apt || !is_object($apt)) {
    clinicRedirect('/appointments', 'error', $messages['clinic_appt_pay_not_found']);
}

$rawCode = (string)$apt->getBookingCode();
$realCode = trim($rawCode);

if ($realCode === '') {
    $realCode = str_pad((string)$aptId, 8, '0', STR_PAD_LEFT);
}

/*
 * Nếu là bệnh nhân đã đăng nhập thì kiểm tra đúng chủ lịch.
 * Nếu là guest thì bắt buộc phải có code đúng để xem QR.
 */
if ($clinicUserId > 0 && $currentRole === CLINIC_ROLE_PATIENT) {
    $patientInfo = $patientsDao->getObject($clinicUserId, 'user_id');
    $patientId   = $patientInfo ? (int)$patientInfo->getId() : 0;

    if ($patientId <= 0 || (int)$apt->getPatientId() !== $patientId) {
        clinicRedirect('/appointments', 'error', $messages['clinic_appt_pay_not_found']);
    }
} else {
    if ($codeParam === '') {
        $codeParam = $realCode;
    }

    if (trim((string)$codeParam) !== trim((string)$realCode)) {
        clinicRedirect('/appointments', 'error', 'Mã lịch hẹn không hợp lệ.');
    }
}

$rawStatus = (string)$apt->getStatus();
$unpaid    = (int)$apt->getIsPaid() === 0;
$canMockPay = $unpaid && $rawStatus === CLINIC_APT_STATUS_PENDING_CONFIRMATION;

if (!$canMockPay) {
    if ($unpaid && $rawStatus === CLINIC_APT_STATUS_PENDING_SPECIAL_APPROVAL) {
        clinicRedirect('/appointments', 'error', $messages['clinic_appt_pay_pending_approval']);
    }

    if ($unpaid && $rawStatus === CLINIC_APT_STATUS_CANCELLED) {
        $reason = strtolower((string)$apt->getCancelReason());

        if (strpos($reason, 'quá hạn') !== false || strpos($reason, 'hạn thanh toán') !== false) {
            clinicRedirect('/appointments', 'error', $messages['clinic_appt_pay_cancelled_expired']);
        }

        clinicRedirect('/appointments', 'error', $messages['clinic_appt_pay_cancelled']);
    }

    if (!$unpaid) {
        clinicRedirect('/appointments', 'success', $messages['clinic_appt_pay_already_paid']);
    }

    clinicRedirect('/appointments', 'error', $messages['clinic_appt_pay_status_not_allowed']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mock_payment_done'])) {
    $paid = $appointmentsDao->updateData(array(
        'is_paid' => 1,
        'status'  => CLINIC_APT_STATUS_CONFIRMED
    ), $aptId);

    if ($paid) {
        clinicApiSendAppointmentConfirmation($aptId, array(
            'subject' => $messages['clinic_appt_pay_mail_subject'],
            'status_text' => $messages['clinic_appt_pay_status_confirmed'],
        ));

        clinicRedirect('/appointments', 'success', $messages['clinic_appt_pay_success']);
    }

    clinicRedirect('/appointments', 'error', $messages['clinic_appt_pay_update_failed']);
}

$fee = (int)$apt->getConsultFeeVnd();
if ($fee <= 0) {
    $doctor = $doctorsDao->getObject((int)$apt->getDoctorId());
    if ($doctor) {
        $fee = clinicApiComputeAppointmentConsultFee($doctor, (string)$apt->getAppointmentTime());
    }
}

$qrData = 'MedicalCare|' . $realCode . '|' . $fee . 'VND|' . $aptId;
$qrUrl  = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . rawurlencode($qrData);

$template->assign('apt_id', $aptId);
$template->assign('booking_code', $realCode);
$template->assign('consult_fee_vnd', $fee);
$template->assign('fee_formatted', number_format(max(0, $fee), 0, ',', '.'));
$template->assign('qr_url', $qrUrl);
$template->assign('is_new', isset($_GET['new']) ? 1 : 0);