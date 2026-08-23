<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once(ROOT_PATH.'includes/clinic_admin/functions.inc.php');
include_once(ROOT_PATH.'classes/dao/clinic_queueentrys.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_appointments.class.php');

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole = isset($_SESSION['clinic_role']) ? strtolower((string)$_SESSION['clinic_role']) : CLINIC_ROLE_GUEST;
$allowedRoles = array(CLINIC_ROLE_ADMIN, CLINIC_ROLE_RECEPTIONIST, CLINIC_ROLE_DOCTOR);

if ($clinicUserId <= 0 || !in_array($currentRole, $allowedRoles, true)) {
    echo json_encode(array(
        'success' => false,
        'field' => 'auth',
        'message' => $amessages['ajax_login_required']
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

global $clinicUserInfo;
if (isset($clinicUserInfo) && is_object($clinicUserInfo)) {
    $clinicUserInfo->checkPermission('queue', 'edit');
}

$queueId   = (int)($_POST['queue_id']  ?? 0);
$newStatus = trim((string)($_POST['new_status'] ?? ''));
$allowed   = array(
    CLINIC_QUEUE_STATUS_WAITING,
    CLINIC_QUEUE_STATUS_IN_PROGRESS,
    CLINIC_QUEUE_STATUS_DONE
);

$queueDao        = new ClinicQueueEntrys();
$appointmentsDao = new ClinicAppointments();

if ($queueId > 0 && in_array($newStatus, $allowed, true)) {
    $queueDao->update(['status' => $newStatus], "id = '$queueId'");
    $qe = $queueDao->getObject($queueId);
    if ($qe && $qe->getAppointmentId()) {
        $aptId = (int)$qe->getAppointmentId();
        if ($newStatus === CLINIC_QUEUE_STATUS_IN_PROGRESS) {
            $appointmentsDao->setStatus($aptId, CLINIC_APT_STATUS_IN_EXAM);
        } elseif ($newStatus === CLINIC_QUEUE_STATUS_DONE) {
            $appointmentsDao->setStatus($aptId, CLINIC_APT_STATUS_PENDING_PAYMENT);
        }
    }
    echo json_encode(array(
    'success' => true,
    'message' => $amessages['clinic_queue_update_success'],
    'data' => array(
        'queue_id' => $queueId,
        'new_status' => $newStatus
    )
    ), JSON_UNESCAPED_UNICODE);
    exit;
}
echo json_encode(['success' => false, 'field' => '', 'message' => $amessages['ajax_invalid_request']], JSON_UNESCAPED_UNICODE);
exit;
