<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once(ROOT_PATH.'includes/clinic_admin/functions.inc.php');
include_once(ROOT_PATH.'classes/dao/clinic_users.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH. 'classes/dao/clinic_patientinfo.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_appointments.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_appointmentinfo.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_queueentrys.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_notifications.class.php');

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole  = isset($_SESSION['clinic_role'])    ? strtolower((string)$_SESSION['clinic_role']) : CLINIC_ROLE_GUEST;
if ($clinicUserId <= 0) {
    echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['ajax_login_required']]);
    exit;
}

$action = trim((string)($_REQUEST['action'] ?? ''));

if (!in_array($action, array('walkin', 'slots'), true)) {
    echo json_encode([
        'success' => false,
        'field' => 'form',
        'message' => $amessages['ajax_invalid_request']
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

global $clinicUserInfo;
if (!isset($clinicUserInfo) || !$clinicUserInfo || !is_object($clinicUserInfo)) {
    $clinicUsersDao = new ClinicUsers();
    $clinicUserInfo = $clinicUsersDao->getObject($clinicUserId);
}
if (!isset($clinicUserInfo) || !$clinicUserInfo || !is_object($clinicUserInfo)) {
    echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['clinic_ajax_walkin_receptionist_not_identified']], JSON_UNESCAPED_UNICODE);
    exit;
}
$canWalkin = in_array($currentRole, array(CLINIC_ROLE_ADMIN, CLINIC_ROLE_RECEPTIONIST), true);
if (!$canWalkin && method_exists($clinicUserInfo, 'getPermission')) {
    $canWalkin = (int)$clinicUserInfo->getPermission('walk-in', 'view') === 1;
}
if (!$canWalkin) {
    echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['clinic_ajax_walkin_no_permission']], JSON_UNESCAPED_UNICODE);
    exit;
}

$patientsDao      = new ClinicPatients();
$doctorsDao       = new ClinicDoctors();
$appointmentsDao  = new ClinicAppointments();
$queueDao         = new ClinicQueueEntrys();
$notificationsDao = new ClinicNotifications();

if ($action === 'slots') {
    include_once(ROOT_PATH . 'classes/dao/clinic_timeslots.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctorslotblocks.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctorweekdays.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctorweekdaytimeslots.class.php');

    $doctorId = (int)($_GET['doctor_id'] ?? 0);

    if ($doctorId <= 0) {
        echo json_encode(array(
            'success' => false,
            'slots' => array()
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $todayWeekday = (int)date('N'); // Thứ 2 = 1 ... Chủ nhật = 7

    $weekDao = new ClinicDoctorWeekdays();
    $weekdayMap = $weekDao->listDoctorWeekdays($doctorId);

    if (
        !$weekdayMap ||
        !isset($weekdayMap[$todayWeekday]) ||
        (int)$weekdayMap[$todayWeekday] !== 1
    ) {
        echo json_encode(array(
            'success' => true,
            'message' => 'Bác sĩ không làm việc hôm nay.',
            'slots' => array()
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $mapSlotDao = new ClinicDoctorWeekdayTimeslots();
    $allowedSlotIds = $mapSlotDao->mapDoctorWeekdaySlotIds($doctorId, $todayWeekday);

    if (!$allowedSlotIds || !is_array($allowedSlotIds)) {
        echo json_encode(array(
            'success' => true,
            'message' => 'Bác sĩ chưa cấu hình khung giờ hôm nay.',
            'slots' => array()
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $timeslotsDao = new ClinicTimeslots();
    $blocksDao    = new ClinicDoctorSlotBlocks();

    $today = date('Y-m-d');
    $now   = date('H:i');

    $slotObjs = $timeslotsDao->listAllSorted(true);

    $slots = array();

    if ($slotObjs) {
        foreach ($slotObjs as $slot) {
            $slotId = (int)$slot['id'];

            // mapDoctorWeekdaySlotIds trả về dạng: array(timeslot_id => 1)
            // nên phải check bằng isset key, không dùng in_array
            if (!isset($allowedSlotIds[$slotId])) {
                continue;
            }

            $start = substr((string)$slot['start_time'], 0, 5);
            $end   = substr((string)$slot['end_time'], 0, 5);

            if ($start === '') {
                continue;
            }

            if ($start <= $now) {
                continue;
            }

            if ($blocksDao->isDoctorTimeslotBlockedOnDate($doctorId, $today, $slotId)) {
                continue;
            }

            $slots[] = array(
                'value' => $start,
                'label' => $end !== '' ? $start . ' - ' . $end : $start
            );
        }
    }

    echo json_encode(array(
        'success' => true,
        'slots' => $slots
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$existingPatientId = (int)($_POST['patient_id'] ?? 0);
$doctorId          = (int)($_POST['doctor_id']  ?? 0);
$specialty         = trim((string)($_POST['specialty'] ?? ''));
$visitTime         = trim((string)($_POST['visit_time'] ?? ''));
$price             = (int)($_POST['price'] ?? 0);
$symptoms          = trim((string)($_POST['symptoms'] ?? ''));
$priorityMode      = trim((string)($_POST['priority_mode'] ?? ($_POST['priority'] ?? 'auto')));

$newFullName = trim((string)($_POST['full_name'] ?? ''));
$newPhone    = trim((string)($_POST['phone'] ?? ''));
$newGender   = trim((string)($_POST['gender'] ?? 'other'));
$newBirth    = trim((string)($_POST['birth_date'] ?? ''));
$newCccd     = trim((string)($_POST['cccd'] ?? ''));
$newBhyt     = trim((string)($_POST['bhyt_code'] ?? ''));

// Chuẩn hóa dữ liệu số trước khi kiểm tra.
$newPhone = preg_replace('/\D+/', '', $newPhone);
$newCccd  = preg_replace('/\D+/', '', $newCccd);

// Số điện thoại bắt buộc: 10 số, đúng đầu số di động Việt Nam.
if (!preg_match('/^(03|05|07|08|09)\d{8}$/', $newPhone)) {
    echo json_encode(array(
        'success' => false,
        'field' => 'phone',
        'message' => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 03, 05, 07, 08 hoặc 09.'
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

// CCCD không bắt buộc; nếu nhập thì phải đúng 12 chữ số.
if ($newCccd !== '' && !preg_match('/^\d{12}$/', $newCccd)) {
    echo json_encode(array(
        'success' => false,
        'field' => 'cccd',
        'message' => 'CCCD phải gồm đúng 12 chữ số.'
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

// Hỗ trợ dữ liệu ngày sinh dạng dd/mm/yyyy rồi chuẩn hóa về yyyy-mm-dd.
if ($newBirth !== '' && preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $newBirth, $m)) {
    $newBirth = $m[3] . '-' . $m[2] . '-' . $m[1];
}

if ($newBirth === '') {
    echo json_encode(array(
        'success' => false,
        'field' => 'birth_date',
        'message' => 'Vui lòng nhập ngày sinh.'
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

$birthObject = DateTime::createFromFormat('Y-m-d', $newBirth);
$birthErrors = DateTime::getLastErrors();

$invalidBirthDate =
    !$birthObject ||
    (
        is_array($birthErrors) &&
        (
            (int)$birthErrors['warning_count'] > 0 ||
            (int)$birthErrors['error_count'] > 0
        )
    ) ||
    ($birthObject && $birthObject->format('Y-m-d') !== $newBirth);

if ($invalidBirthDate) {
    echo json_encode(array(
        'success' => false,
        'field' => 'birth_date',
        'message' => 'Ngày sinh không hợp lệ.'
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

$todayObject = new DateTime('today');

if ($birthObject > $todayObject) {
    echo json_encode(array(
        'success' => false,
        'field' => 'birth_date',
        'message' => 'Ngày sinh không được lớn hơn ngày hiện tại.'
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($specialty === '') {
    echo json_encode([
        'success' => false,
        'field' => 'specialty',
        'message' => 'Vui lòng chọn chuyên khoa.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($doctorId <= 0) {
    echo json_encode([
        'success' => false,
        'field' => 'doctor_id',
        'message' => $amessages['clinic_ajax_walkin_select_doctor']
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($visitTime === '') {
    echo json_encode([
        'success' => false,
        'field' => 'visit_time',
        'message' => 'Vui lòng chọn giờ khám.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($existingPatientId <= 0 && $newFullName === '') {
    echo json_encode(['success' => false, 'field' => 'full_name', 'message' => $amessages['clinic_ajax_walkin_select_patient']]);
    exit;
}

$patientId = $existingPatientId;

if ($patientId <= 0 && $newCccd !== '') {
    $existingPatient = $patientsDao->getByCCCD($newCccd);

    if ($existingPatient && is_object($existingPatient)) {
        $patientId = (int)$existingPatient->getId();
    }
}

if ($patientId <= 0) {
    $patObj = new ClinicPatientInfo(
        0,
        $newCccd,
        $newFullName,
        $newBirth,
        $newGender,
        $newBhyt,
        $newPhone,
        '',
        '',
        '',
        '',
        1,
        $clinicUserId,
        date('Y-m-d H:i:s')
    );

    $patientId = (int)$patientsDao->addData($patObj);

    if ($patientId > 0) {
        clinicWriteAuditLog(
            $clinicUserId,
            'create',
            'patient',
            $patientId,
            array(
                'full_name' => $newFullName,
                'source' => 'walk-in'
            )
        );
    }
}

if ($patientId <= 0) {
    echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['clinic_ajax_walkin_patient_create_failed']]);
    exit;
}

$patForPriority = $patientsDao->getObject($patientId);
$birth = $patForPriority ? (string)$patForPriority->getBirthDate() : $newBirth;
$priority = $priorityMode === 'emergency' ? 3 : clinicWalkinPriority($birth);
$symptomsForStorage = $priority === 3 ? '[priority:emergency] ' . $symptoms : $symptoms;

$docObj  = $doctorsDao->getObject($doctorId);
$clinicId = ($docObj && (int)$docObj->getClinicId() > 0) ? (int)$docObj->getClinicId() : 1;

$bookCode = $appointmentsDao->generateBookingCode();

$bookTime = date('Y-m-d H:i:s');
$visitDate = date('Y-m-d');
$appointmentTime = $visitDate . ' ' . $visitTime . ':00';

$aptId = (int)$appointmentsDao->addData(array(
    'booking_code' => $bookCode,
    'patient_id' => $patientId,
    'doctor_id' => $doctorId,
    'doctor_schedule_id' => 0,
    'booking_source' => 'walkin',
    'clinic_id' => $clinicId,
    'book_time' => $bookTime,
    'appointment_time' => $appointmentTime,
    'symptoms_initial' => addslashes($symptomsForStorage),
    'appointment_type' => CLINIC_APT_TYPE_OFFLINE,
    'status' => CLINIC_APT_STATUS_WAITING_EXAM,
    'is_paid' => 0,
    'payment_deadline' => null,
    'cancel_reason' => '',
    'is_active' => 1,
    'created_by' => $clinicUserId,
    'created_at' => $bookTime,
    'consult_fee_vnd' => $price
));

if ($aptId <= 0) {
    echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['clinic_ajax_walkin_appointment_create_failed']]);
    exit;
}

$queueNumber = $queueDao->getNextNumber($clinicId);
$queueEntry  = new ClinicQueueEntryInfo(
    $aptId, $patientId, $clinicId,
    $queueNumber, $priority,
    CLINIC_QUEUE_STATUS_WAITING, 1, $clinicUserId, date('Y-m-d H:i:s')
);
$queueId = (int)$queueDao->addData($queueEntry);

if ($queueId <= 0) {
    echo json_encode([
        'success' => false,
        'field' => 'form',
        'message' => 'Không thể tạo số chờ.'
    ]);
    exit;
}

if ($docObj && (int)$docObj->getUserId() > 0) {
    $patName = $patForPriority ? $patForPriority->getFullName() : $newFullName;
    $notificationsDao->pushWithRealtime(
        (int)$docObj->getUserId(),
        sprintf($amessages['clinic_ajax_walkin_notification_title'], $bookCode),
        sprintf($amessages['clinic_ajax_walkin_notification_body'], $patName, $queueNumber),
        'appointment', 'appointment', $aptId
    );
}

$walkinAuditData2 = [
    'type' => 'walk-in', 'patient_id' => $patientId, 'doctor_id' => $doctorId,
    'booking_code' => $bookCode, 'queue_no' => $queueNumber
];
clinicWriteAuditLog($clinicUserId, 'create', 'appointment', $aptId, $walkinAuditData2);

echo json_encode([
    'success' => true,
    'message' => sprintf($amessages['clinic_ajax_walkin_success_message'],$bookCode, $queueNumber),
    'redirect' => '/walk-in?done=1&code=' . urlencode($bookCode) . '&q=' . urlencode((string)$queueNumber)
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;