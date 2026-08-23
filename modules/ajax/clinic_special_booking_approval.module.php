<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

global $amessages;

$isAjaxRequest = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

function clinicSpecialBookingRedirect($success, $message, $field = '', $redirect = '') {
    global $isAjaxRequest;
    if ($isAjaxRequest) {
        echo json_encode([
            'success'  => $success,
            'field'    => $field,
            'message'  => $message,
            'redirect' => $redirect !== '' ? $redirect : '/admin/special-booking-approval',
        ]);
        exit;
    }
    $msg = urlencode($message);
    if ($redirect !== '') {
        $sep = (strpos($redirect, '?') === false) ? '?' : '&';
        header('Location: ' . $redirect . $sep . 'notice=' . ($success ? 'success' : 'error') . '&msg=' . $msg);
        exit;
    }
    $notice = $success ? 'success' : 'error';
    $staffQuery = 'notice=' . $notice . '&msg=' . $msg;
    $adminQuery = 'op=clinic_admin&act=special-booking-approval&notice=' . $notice . '&msg=' . $msg;
    clinicEntityReturnRedirect('special-booking-approval', $staffQuery, $adminQuery);
}

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    clinicSpecialBookingRedirect(false, $amessages['ajax_login_required_msg'], 'auth', '/login');
}

include_once(ROOT_PATH.'includes/clinic_admin/functions.inc.php');
global $clinicUserInfo;
$clinicUserInfo->checkPermission('special-booking-approval', 'edit');

include_once(ROOT_PATH.'classes/dao/clinic_appointments.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_appointmentinfo.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_notifications.class.php');

$apDao   = new ClinicAppointments();
$patDao  = new ClinicPatients();
$docDao  = new ClinicDoctors();
$notiDao = new ClinicNotifications();

$aptId = (int)($_POST['apt_id'] ?? 0);

if ($aptId > 0 && isset($_POST['approve_special'])) {
    $feeAdj = (int)preg_replace('/\D/', '', (string)($_POST['consult_fee_vnd'] ?? ''));
    $obj    = $apDao->getObject($aptId);
    if ($obj && is_object($obj)
        && (string)$obj->getStatus() === CLINIC_APT_STATUS_PENDING_SPECIAL_APPROVAL
    ) {
        $payMin = defined('CLINIC_BOOKING_HOLD_MINUTES') ? (int)CLINIC_BOOKING_HOLD_MINUTES : 15;
        $deadline = date('Y-m-d H:i:s', strtotime('+' . $payMin . ' minutes'));
        $feeFinal = $feeAdj > 0 ? $feeAdj : (int)$obj->getConsultFeeVnd();
        $obj->setStatus(CLINIC_APT_STATUS_PENDING_CONFIRMATION);
        $obj->setConsultFeeVnd($feeFinal);
        $obj->setPaymentDeadline($deadline);
        try {
            $apDao->updateData($obj, $aptId);
            $patient = $patDao->getObject((int)$obj->getPatientId());
            if ($patient && (int)$patient->getUserId() > 0) {
                $notiDao->push(
                    (int)$patient->getUserId(),
                    'Đặt lịch được duyệt — Mã ' . $obj->getBookingCode(),
                    'BV đã duyệt khung giờ của bạn. Vui lòng thanh toán ' . number_format($feeFinal, 0, ',', '.')
                        . ' VNĐ trong ' . $payMin . ' phút.',
                    'appointment', 'appointment', $aptId
                );
            }
            if (function_exists('clinicWriteAuditLog')) {
                clinicWriteAuditLog(
                    (int)$clinicUserInfo->getId(),
                    'approve',
                    'special_booking',
                    $aptId,
                    json_encode(array(
                        'booking_code' => (string)$obj->getBookingCode(),
                        'consult_fee_vnd' => $feeFinal,
                        'success' => true
                    ), JSON_UNESCAPED_UNICODE)
                );
            }
            clinicSpecialBookingRedirect(true, $amessages['clinic_approval_approved']);
        } catch (Throwable $e) {
            error_log('[special-approve-ajax] ' . $e->getMessage());
        }
    }
    if (function_exists('clinicWriteAuditLog')) {
        clinicWriteAuditLog(
            (int)$clinicUserInfo->getId(),
            'approve',
            'special_booking',
            $aptId,
            json_encode(array('error' => 'approve_failed', 'success' => false), JSON_UNESCAPED_UNICODE)
        );
    }
    clinicSpecialBookingRedirect(false, $amessages['clinic_approval_not_approved'], 'apt_id');
}

if ($aptId > 0 && isset($_POST['reject_special'])) {
    $reason = trim((string)($_POST['reject_reason'] ?? ''));
    if ($reason === '') {
        $reason = 'Bác sĩ/BV không thể bố trí khám trong khung giờ này.';
    }
    $obj = $apDao->getObject($aptId);
    if ($obj && is_object($obj)
        && (string)$obj->getStatus() === CLINIC_APT_STATUS_PENDING_SPECIAL_APPROVAL
    ) {
        $apDao->setStatus($aptId, CLINIC_APT_STATUS_CANCELLED, $reason);
        $patient = $patDao->getObject((int)$obj->getPatientId());
        if ($patient && (int)$patient->getUserId() > 0) {
            $notiDao->push(
                (int)$patient->getUserId(),
                'Từ chối đặt lịch — Mã ' . $obj->getBookingCode(),
                'BV thông báo: ' . $reason,
                'appointment', 'appointment', $aptId
            );
        }
        if (function_exists('clinicWriteAuditLog')) {
            clinicWriteAuditLog(
                (int)$clinicUserInfo->getId(),
                'reject',
                'special_booking',
                $aptId,
                json_encode(array(
                    'booking_code' => (string)$obj->getBookingCode(),
                    'reason' => $reason,
                    'success' => true
                ), JSON_UNESCAPED_UNICODE)
            );
        }
        clinicSpecialBookingRedirect(true, $amessages['clinic_approval_rejected']);
    }
    if (function_exists('clinicWriteAuditLog')) {
        clinicWriteAuditLog(
            (int)$clinicUserInfo->getId(),
            'reject',
            'special_booking',
            $aptId,
            json_encode(array('error' => 'reject_failed', 'success' => false), JSON_UNESCAPED_UNICODE)
        );
    }
    clinicSpecialBookingRedirect(false, $amessages['clinic_approval_not_rejected'], 'apt_id');
}

if (function_exists('clinicWriteAuditLog')) {
    clinicWriteAuditLog(
        (int)$clinicUserInfo->getId(),
        'reject',
        'special_booking',
        $aptId,
        json_encode(array('error' => 'invalid_request', 'success' => false), JSON_UNESCAPED_UNICODE)
    );
}
clinicSpecialBookingRedirect(false, $amessages['clinic_approval_invalid_request'], 'form');