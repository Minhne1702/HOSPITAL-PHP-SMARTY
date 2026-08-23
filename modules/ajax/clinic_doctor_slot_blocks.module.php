<?php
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
$clinicUserInfo->checkPermission('doctor-slot-blocks', 'edit');

include_once(ROOT_PATH.'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_timeslots.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_doctorweekdaytimeslots.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_doctorslotblocks.class.php');

$timeslotsDao = new ClinicTimeslots();
$mapSlotDao   = new ClinicDoctorWeekdayTimeslots();
$blocksDao    = new ClinicDoctorSlotBlocks();

$action = (string)($_POST['action'] ?? '');

if ($action === 'delete') {
    $clinicUserInfo->checkPermission('doctor-slot-blocks', 'delete');
    $delId = (int)($_POST['delete_id'] ?? 0);
    if ($delId <= 0) {
        echo json_encode([
            'success' => false,
            'field'   => 'form',
            'message' => $amessages['clinic_slot_block_invalid_id'],
        ]);
        exit;
    }
    try {
        $blocksDao->delete("`id` = '$delId'");
        echo json_encode([
            'success'  => true,
            'field'    => '',
            'message'  => $amessages['clinic_slot_block_unblocked'],
            'redirect' => '/admin/doctor-slot-blocks',
        ]);
        exit;
    } catch (Throwable $e) {
        echo json_encode([
            'success' => false,
            'field'   => 'form',
            'message' => $amessages['clinic_slot_block_delete_fail'],
        ]);
        exit;
    }
}

$docId = (int)($_POST['doctor_id'] ?? 0);
$bd    = trim((string)($_POST['block_date'] ?? ''));
$cmt   = trim((string)($_POST['comment'] ?? ''));
$pick  = isset($_POST['timeslot_ids']) && is_array($_POST['timeslot_ids']) ? $_POST['timeslot_ids'] : [];

if ($docId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $bd)) {
    echo json_encode([
        'success' => false,
        'field'   => $docId <= 0 ? 'doctor_id' : 'block_date',
        'message' => $amessages['clinic_slot_block_select_doctor_date'],
    ]);
    exit;
}

if (!$pick || count($pick) === 0) {
    echo json_encode([
        'success' => false,
        'field'   => 'timeslot_ids',
        'message' => $amessages['clinic_slot_block_select_min_slot'],
    ]);
    exit;
}

try {
    $now = date('Y-m-d H:i:s');
    $nOk = 0;
    $allowed = [];
    $dowPost = (int)clinicBookingPhpWeekdayFromDate($bd);
    $allowedRows = $mapSlotDao->listActiveJoinedForDoctorWeekday($docId, $dowPost);
    if ($allowedRows && is_array($allowedRows)) {
        foreach ($allowedRows as $ar) {
            $allowed[(int)($ar['timeslot_id'] ?? 0)] = 1;
        }
    }
    foreach ($pick as $rawTid) {
        $tid = (int)$rawTid;
        if ($tid <= 0) {
            continue;
        }
        if (empty($allowed[$tid])) {
            continue;
        }
        $rowTs = $timeslotsDao->getRowById($tid);
        if (!$rowTs || (int)($rowTs['is_active'] ?? 0) !== 1) {
            continue;
        }
        $blocksDao->delete(
            "`doctor_id` = '$docId' AND `block_date` = '" . addslashes($bd) . "' AND `timeslot_id` = '$tid'"
        );
        $blocksDao->add([
            'doctor_id'    => $docId,
            'block_date'   => $bd,
            'timeslot_id'  => $tid,
            'comment'      => ($cmt !== '' ? $cmt : null),
            'is_active'    => 1,
            'created_at'   => $now,
        ], 'id', 'NULL');
        $nOk++;
    }

    if ($nOk <= 0) {
        echo json_encode([
            'success' => false,
            'field'   => 'timeslot_ids',
            'message' => $amessages['clinic_slot_block_no_valid_slot'],
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'field'   => '',
        'message' => sprintf($amessages['clinic_slot_block_blocked_slots'], $nOk),
        'redirect' => '/admin/doctor-slot-blocks?doctor_id=' . $docId
            . '&block_date=' . rawurlencode($bd)
            . '&filter_doctor_id=' . $docId
            . '&filter_from=' . rawurlencode($bd)
            . '&filter_to=' . rawurlencode($bd),
    ]);
    exit;
} catch (Throwable $e) {
    error_log('[doctor-slot-blocks-ajax] ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'field'   => 'form',
        'message' => $amessages['clinic_slot_block_db_error'],
    ]);
    exit;
}
exit;
