<?php
header('Content-Type: application/json; charset=utf-8');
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
$clinicUserInfo->checkPermission('doctor-weekdays', 'edit');

include_once(ROOT_PATH.'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_doctorweekdays.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_doctorweekdaytimeslots.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_timeslots.class.php');

$doctorsDao = new ClinicDoctors();
$weekDao    = new ClinicDoctorWeekdays();
$mapSlotDao = new ClinicDoctorWeekdayTimeslots();

$weekdayLabels = [
    1 => 'Thứ 2',
    2 => 'Thứ 3',
    3 => 'Thứ 4',
    4 => 'Thứ 5',
    5 => 'Thứ 6',
    6 => 'Thứ 7',
    7 => 'Chủ nhật',
];

$doctorIdPost = (int)($_POST['doctor_id'] ?? 0);
if ($doctorIdPost <= 0) {
    $first = $doctorsDao->getObjects(1, '`is_active` = 1', ['full_name' => 'ASC'], 1);
    $doctorIdPost = ($first && isset($first[0])) ? (int)$first[0]->getId() : 0;
}

if ($doctorIdPost <= 0) {
    echo json_encode([
        'success' => false,
        'field'   => 'doctor_id',
        'message' => $amessages['clinic_doctor_weekday_no_doctor'],
    ]);
    exit;
}

$selected = isset($_POST['weekdays']) && is_array($_POST['weekdays']) ? $_POST['weekdays'] : [];

try {
    $weekDao->deleteForDoctor($doctorIdPost);
    $mapSlotDao->deleteForDoctor($doctorIdPost);
    $slotPost = isset($_POST['slot_wd']) && is_array($_POST['slot_wd']) ? $_POST['slot_wd'] : [];
    $now = date('Y-m-d H:i:s');
    foreach ($weekdayLabels as $dowNum => $_lbl) {
        if (!in_array((string)$dowNum, array_map('strval', $selected), true)) {
            continue;
        }
        $weekDao->add([
            'doctor_id' => $doctorIdPost,
            'weekday' => (int)$dowNum,
            'is_active' => 1,
            'created_at' => $now,
        ], 'id', 'NULL');

        $picked = [];
        if (isset($slotPost[$dowNum]) && is_array($slotPost[$dowNum])) {
            $picked = $slotPost[$dowNum];
        } elseif (isset($slotPost[(string)$dowNum]) && is_array($slotPost[(string)$dowNum])) {
            $picked = $slotPost[(string)$dowNum];
        }
        $ids = [];
        foreach ($picked as $tid) {
            $ids[] = (int)$tid;
        }
        $mapSlotDao->replaceDoctorWeekdaySlots($doctorIdPost, (int)$dowNum, $ids);
    }
    echo json_encode([
        'success' => true,
        'field'   => '',
        'message' => $amessages['clinic_doctor_weekday_saved'],
        'redirect' => '/admin/doctor-weekdays?doctor_id=' . $doctorIdPost,
    ]);
    exit;
} catch (Throwable $e) {
    error_log('[doctor-weekdays-ajax] ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'field'   => 'form',
        'message' => $amessages['clinic_doctor_weekday_db_error'],
    ]);
    exit;
}
exit;
