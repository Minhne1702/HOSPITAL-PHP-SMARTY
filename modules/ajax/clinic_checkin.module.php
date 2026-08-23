<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

global $amessages;

include_once(ROOT_PATH.'languages/clinic_admin/vn.php');
include_once(ROOT_PATH.'includes/clinic_admin/functions.inc.php');
include_once(ROOT_PATH.'includes/functions.inc.php');
include_once(ROOT_PATH.'includes/admin/functions.inc.php');
include_once(ROOT_PATH.'classes/dao/clinic_users.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_appointments.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_queueentrys.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_notifications.class.php');

if (!isset($amessages) || !is_array($amessages)) {
    $amessages = array();
}
$amessages += array(
    'ajax_login_required' => 'Vui lòng đăng nhập.',
    'ajax_invalid_request' => 'Yêu cầu không hợp lệ.',
    'ajax_checkin_receptionist_unknown' => 'Không xác định được tài khoản lễ tân.',
    'ajax_checkin_no_permission' => 'Bạn không có quyền check-in.',
    'ajax_checkin_select_patient' => 'Vui lòng chọn bệnh nhân hoặc lịch hẹn hợp lệ trước khi check-in.',
    'ajax_checkin_success' => 'Đã duyệt check-in thành công.',
    'ajax_checkin_success_msg' => 'Check-in thành công.',
    'ajax_checkin_success_with_code' => 'Check-in thành công. Mã lịch: %s.',
    'ajax_checkin_today_only' => 'Chỉ được check-in lịch hẹn trong ngày hôm nay.',
    'ajax_checkin_priority_normal' => 'Khám thường',
    'ajax_checkin_priority_elderly' => 'Người cao tuổi',
    'ajax_checkin_priority_child' => 'Trẻ em',
);

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole  = isset($_SESSION['clinic_role']) ? strtolower((string)$_SESSION['clinic_role']) : CLINIC_ROLE_GUEST;
if ($clinicUserId <= 0) {
    echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['ajax_login_required']]);
    exit;
}

$act = isset($_REQUEST['act']) ? trim((string)$_REQUEST['act']) : '';
$allowedActions = ['checkin', 'approve'];
if ($act !== 'pending' && !in_array((string)($_POST['action'] ?? ''), $allowedActions, true)) {
    echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['ajax_invalid_request']]);
    exit;
}

global $clinicUserInfo;
if (!isset($clinicUserInfo) || !$clinicUserInfo || !is_object($clinicUserInfo)) {
    $clinicUsersDao = new ClinicUsers();
    $clinicUserInfo = $clinicUsersDao->getObject($clinicUserId);
}
if (!isset($clinicUserInfo) || !$clinicUserInfo || !is_object($clinicUserInfo)) {
    echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['ajax_checkin_receptionist_unknown']], JSON_UNESCAPED_UNICODE);
    exit;
}
$canCheckin = in_array($currentRole, array(CLINIC_ROLE_ADMIN, CLINIC_ROLE_RECEPTIONIST), true);
if (!$canCheckin && method_exists($clinicUserInfo, 'getPermission')) {
    $canCheckin = (int)$clinicUserInfo->getPermission('checkin', 'view') === 1;
}
if (!$canCheckin) {
    echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['ajax_checkin_no_permission']], JSON_UNESCAPED_UNICODE);
    exit;
}

$appointmentsDao = new ClinicAppointments();
$patientsDao     = new ClinicPatients();
$doctorsDao      = new ClinicDoctors();
$queueDao        = new ClinicQueueEntrys();
$notificationsDao = new ClinicNotifications();


if ($act === 'pending') {
    $filterDate = trim((string)($_GET['date'] ?? ''));
    $filterCheckinStatus = trim((string)($_GET['checkin_status'] ?? 'not_checked'));
    if (!in_array($filterCheckinStatus, ['all', 'not_checked', 'checked'], true)) {
        $filterCheckinStatus = 'not_checked';
    }

    $appointmentObjects = $appointmentsDao->getObjects(
        1,
        clinicCheckinBuildCondition($filterDate, $filterCheckinStatus),
        array('appointment_time' => 'ASC', 'id' => 'ASC'),
        5000
    );

    $counts = ['all' => 0, 'not_checked' => 0, 'checked' => 0];
    $countObjects = $appointmentsDao->getObjects(
        1,
        clinicCheckinBuildCondition($filterDate, 'all'),
        array('appointment_time' => 'ASC', 'id' => 'ASC'),
        5000
    );
    if ($countObjects && is_array($countObjects)) {
        foreach ($countObjects as $countObject) {
            $meta = clinicCheckinStatusMeta($countObject->getStatus());
            $counts['all']++;
            if ($meta['group'] === 'not_checked') {
                $counts['not_checked']++;
            } elseif ($meta['group'] === 'checked') {
                $counts['checked']++;
            }
        }
    }

    $rows = array();
    if ($appointmentObjects && is_array($appointmentObjects)) {
        foreach ($appointmentObjects as $appointmentObject) {
            $appointmentId = (int)$appointmentObject->getId();
            $patientId = (int)$appointmentObject->getPatientId();
            $doctorId = (int)$appointmentObject->getDoctorId();
            $appointmentTime = (string)$appointmentObject->getAppointmentTime();
            $timestamp = $appointmentTime !== '' ? strtotime($appointmentTime) : false;
            $isToday = $timestamp && date('Y-m-d', $timestamp) === date('Y-m-d');

            $patientObject = $patientsDao->getObject($patientId);
            $doctorObject = $doctorsDao->getObject($doctorId);
            $patientName = $patientObject ? trim((string)$patientObject->getFullName()) : '';
            $patientCode = 'BN-' . str_pad($patientId, 6, '0', STR_PAD_LEFT);
            $statusMeta = clinicCheckinStatusMeta($appointmentObject->getStatus());

            $rows[] = array(
                'id' => $appointmentId,
                'code' => clinicCheckinAppointmentNumericCode($appointmentObject->getBookingCode(), $appointmentId),
                'booking_code_raw' => (string)$appointmentObject->getBookingCode(),
                'patient_id' => $patientId,
                'patient_code' => $patientCode,
                'patient_name' => $patientName !== '' ? $patientName : 'Bệnh nhân',
                'patient_phone' => $patientObject ? trim((string)$patientObject->getPhone()) : '',
                'doctor_id' => $doctorId,
                'doctor_name' => $doctorObject ? trim((string)$doctorObject->getFullName()) : 'Bác sĩ',
                'specialty' => $doctorObject ? trim((string)$doctorObject->getSpecialty()) : '',
                'date' => $timestamp ? date('Y-m-d', $timestamp) : substr($appointmentTime, 0, 10),
                'date_label' => $timestamp ? date('d/m/Y', $timestamp) : substr($appointmentTime, 0, 10),
                'time' => $timestamp ? date('H:i', $timestamp) : substr($appointmentTime, 11, 5),
                'status' => (string)$appointmentObject->getStatus(),
                'status_label' => $statusMeta['label'],
                'status_badge' => $statusMeta['badge'],
                'status_can_checkin' => (int)$statusMeta['can_checkin'],
                'can_checkin' => (int)($statusMeta['can_checkin'] && $isToday),
                'is_today' => $isToday ? 1 : 0,
            );
        }
    }

    echo json_encode(array(
        'success' => true,
        'data' => $rows,
        'total' => count($rows),
        'counts' => $counts,
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$appointmentId = (int)($_POST['appointment_id'] ?? 0);
$patientId = (int)($_POST['patient_id'] ?? 0);
$doctorId = (int)($_POST['doctor_id'] ?? 0);
$requestAction = (string)($_POST['action'] ?? '');
$clinicId = 0;
$patientObject = '';

$appointmentObject = $appointmentId > 0 ? $appointmentsDao->getObject($appointmentId) : '';
if ($requestAction === 'approve' && !$appointmentObject) {
    echo json_encode(array(
        'success' => false,
        'field' => 'appointment_id',
        'message' => 'Không tìm thấy lịch hẹn cần duyệt. Vui lòng tải lại trang và thử lại.',
        'debug' => array(
            'appointment_id' => $appointmentId,
            'patient_id' => $patientId,
            'doctor_id' => $doctorId,
        ),
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
if ($appointmentObject) {
    $appointmentTime = (string)$appointmentObject->getAppointmentTime();
    $appointmentTs = $appointmentTime !== '' ? strtotime($appointmentTime) : false;
    if (!$appointmentTs || date('Y-m-d', $appointmentTs) !== date('Y-m-d')) {
        echo json_encode(array(
            'success' => false,
            'field' => 'appointment_id',
            'message' => $amessages['ajax_checkin_today_only'],
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $patientId = (int)$appointmentObject->getPatientId();
    $doctorId = (int)$appointmentObject->getDoctorId();
    $clinicId = (int)$appointmentObject->getClinicId();
    $patientObject = $patientsDao->getObject($patientId);
    $shouldSendConfirmMail = ((int)$appointmentObject->getIsPaid() === 0 && $appointmentObject->getStatus() === CLINIC_APT_STATUS_PENDING_CONFIRMATION);
    if ($appointmentObject->getStatus() !== CLINIC_APT_STATUS_WAITING_EXAM) {
        $appointmentsDao->setStatus($appointmentId, CLINIC_APT_STATUS_WAITING_EXAM);
    }
    if ($shouldSendConfirmMail && $patientObject && trim((string)$patientObject->getEmail()) !== '') {
        $doctorObjectForMail = $doctorsDao->getObject($doctorId);
        $appointmentTime = (string)$appointmentObject->getAppointmentTime();
        $timestamp = $appointmentTime !== '' ? strtotime($appointmentTime) : false;
        sendClinicAppointmentConfirmationMail(
            (string)$patientObject->getEmail(),
            trim((string)$patientObject->getFullName()) ?: (string)$patientObject->getEmail(),
            array(
                'patientName' => trim((string)$patientObject->getFullName()) ?: 'Quý khách',
                'bookingCode' => (string)$appointmentObject->getBookingCode(),
                'doctorName' => $doctorObjectForMail ? (string)$doctorObjectForMail->getFullName() : '-',
                'appointmentDate' => $timestamp ? date('d/m/Y', $timestamp) : '-',
                'slotSummary' => $timestamp ? date('H:i', $timestamp) : '-',
                'statusText' => 'Đã xác nhận',
                'consultFeeText' => number_format(max(0, (int)$appointmentObject->getConsultFeeVnd()), 0, ',', '.') . ' VNĐ',
            )
        );
    }
} elseif ($doctorId > 0) {
    $doctorObject = $doctorsDao->getObject($doctorId);
    if ($doctorObject) {
        $clinicId = (int)$doctorObject->getClinicId();
    }
    if ($patientId > 0) {
        $patientObject = $patientsDao->getObject($patientId);
    }
}

if ($clinicId <= 0) {
    $clinicId = 1;
}

if ($patientId <= 0) {
    echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['ajax_checkin_select_patient']]);
    exit;
}

$priorityMeta = clinicCheckinPriorityMeta(
    $patientObject ? $patientObject->getBirthDate() : ''
);

$priority = (int)$priorityMeta['priority'];
$queueNumber = 0;

try {
    $existingQueue = $appointmentId > 0
        ? $queueDao->getObject($appointmentId, 'appointment_id')
        : '';

    if ($existingQueue) {
        // Lấy lại số thứ tự hiện có, không cấp số mới lần hai
        if (method_exists($existingQueue, 'getQueueNumber')) {
            $queueNumber = (int)$existingQueue->getQueueNumber();
        } elseif (method_exists($existingQueue, 'getNumber')) {
            $queueNumber = (int)$existingQueue->getNumber();
        }

        $existingQueue->setPriority($priority);
        $existingQueue->setStatus(CLINIC_QUEUE_STATUS_WAITING);
        $existingQueue->setIsActive(1);

        $queueDao->updateData(
            $existingQueue,
            (int)$existingQueue->getId()
        );
    } else {
        // Chỉ cấp số mới khi lịch chưa có hàng chờ
        $queueNumber = (int)$queueDao->getNextNumber($clinicId);

        $queueEntry = new ClinicQueueEntryInfo(
            $appointmentId,
            $patientId,
            $clinicId,
            $queueNumber,
            $priority,
            CLINIC_QUEUE_STATUS_WAITING,
            1,
            $clinicUserId,
            date('Y-m-d H:i:s')
        );

        $queueId = (int)$queueDao->addData($queueEntry);

        if ($queueId <= 0) {
            throw new Exception('Không thể tạo số thứ tự.');
        }

        $auditData = array(
            'patient_id' => $patientId,
            'appointment_id' => $appointmentId,
            'priority' => $priority,
            'queue_no' => $queueNumber
        );

        clinicWriteAuditLog(
            $clinicUserId,
            'create',
            'queue_entry',
            $queueId,
            $auditData
        );
    }
} catch (Exception $queueEx) {
    error_log('[checkin] queue creation failed: ' . $queueEx->getMessage());
} catch (Error $queueEx) {
    error_log('[checkin] queue creation failed: ' . $queueEx->getMessage());
}

if ($appointmentObject && $doctorId > 0) {
    $doctorObject = $doctorsDao->getObject($doctorId);
    if ($doctorObject && (int)$doctorObject->getUserId() > 0) {
        $patientName = $patientObject ? $patientObject->getFullName() : 'Bệnh nhân';
        $notificationsDao->pushWithRealtime(
            (int)$doctorObject->getUserId(),
            'Lịch hẹn đã được lễ tân duyệt - Mã: ' . $appointmentObject->getBookingCode(),
            'Bệnh nhân ' . $patientName . ' đã được check-in và chuyển sang hàng chờ khám.',
            'appointment', 'appointment', $appointmentId
        );
    }
}

if ($appointmentObject && $patientObject && (int)$patientObject->getUserId() > 0) {
    $notificationsDao->pushWithRealtime(
        (int)$patientObject->getUserId(),
        'Lịch hẹn đã được xác nhận - Mã: ' . $appointmentObject->getBookingCode(),
        'Lễ tân đã xác nhận lịch hẹn của bạn. Vui lòng chờ đến lượt khám.',
        'appointment',
        'appointment',
        $appointmentId
    );
}

$code = (string)($appointmentObject ? $appointmentObject->getBookingCode() : '');

$msg = isset($amessages['ajax_checkin_success'])
    ? $amessages['ajax_checkin_success']
    : $amessages['ajax_checkin_success_msg'];

$responseData = array(
    'success' => true,

    'message' => $queueNumber > 0
        ? 'Check-in thành công. Số thứ tự: ' . $queueNumber . '.'
        : 'Check-in thành công.',

    'queue_number' => $queueNumber,

    'redirect' => '/checkin?approved=1'
    . '&code=' . urlencode($code)
    . '&queue_no=' . urlencode((string)$queueNumber),

    'data' => array(
        'booking_code' => $code,
        'queue_number' => $queueNumber,
        'appointment_id' => $appointmentId,
        'patient_id' => $patientId,

        'priority' => array(
            'label' => $priorityMeta['label'],
            'age' => $priorityMeta['age'],
            'value' => $priority
        )
    )
);

echo json_encode($responseData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
