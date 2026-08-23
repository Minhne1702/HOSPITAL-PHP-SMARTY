<?php
/*************************************************************************
Patients
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

$templateFile = 'patients.tpl.html';
$_roleP = isset($_SESSION['clinic_role']) ? strtolower((string)$_SESSION['clinic_role']) : 'guest';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    return;
}
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo;
$clinicUserInfo->checkPermission('patients', 'view');

if ($_roleP === CLINIC_ROLE_ADMIN) {
    clinicPortalRedirectManageEntity('patients');
}

include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
if (!isset($patientsDao) || !($patientsDao instanceof ClinicPatients)) {
    $patientsDao = new ClinicPatients();
}
// Lấy action và ID bệnh nhân từ URL
$action    = strtolower(trim((string)(isset($_GET['action']) ? $_GET['action'] : '')));
$patientId = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
// Kiểm tra quyền thêm, sửa, xóa và xóa vĩnh viễn bệnh nhân
$canAdd    = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('patients', 'add') === 1;
$canEdit   = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('patients', 'edit') === 1;
$canDelete = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('patients', 'delete') === 1;
$canClean  = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('patients', 'clean') === 1;

$clinicPatientsListUrl = clinicEntityReturnUrl('patients');
if (isset($template) && $template) {
    $template->assign('patients_base_url', $clinicPatientsListUrl);
}

/** @param object $pObj ClinicPatientInfo */
$_clinicPatientItemFromObj = static function ($pObj, $pid) {
    return array(
        '_id' => $pid,
        'patient_code' => 'BN' . str_pad((string)$pid, 5, '0', STR_PAD_LEFT),
        'full_name' => $pObj->getFullName(),
        'phone' => $pObj->getPhone(),
        'email' => $pObj->getEmail(),
        'birth_date' => $pObj->getBirthDate(),
        'gender' => $pObj->getGender(),
        'cccd' => $pObj->getCccd(),
        'bhyt_code' => $pObj->getBhytCode(),
        'address' => $pObj->getAddress(),
        'medical_history' => $pObj->getMedicalHistory(),
        'drug_allergies' => $pObj->getDrugAllergies(),
    );
};
// Chuyển mã trạng thái lịch hẹn thành chuỗi hiển thị theo ngôn ngữ hệ thống
$_clinicAptStatusLabel = static function ($status) use ($messages) {
    $map = array(
        CLINIC_APT_STATUS_PENDING_CONFIRMATION => $messages['clinic_patients_status_pending_confirm'],
        CLINIC_APT_STATUS_CONFIRMED => $messages['clinic_patients_status_confirmed'],
        CLINIC_APT_STATUS_WAITING_EXAM => $messages['clinic_patients_status_waiting_exam'],
        CLINIC_APT_STATUS_IN_EXAM => $messages['clinic_patients_status_in_exam'],
        CLINIC_APT_STATUS_PENDING_PAYMENT => $messages['clinic_patients_status_pending_payment'],
        CLINIC_APT_STATUS_PENDING_DISPENSE => $messages['clinic_patients_status_pending_dispense'],
        CLINIC_APT_STATUS_COMPLETED => $messages['clinic_patients_status_completed'],
        CLINIC_APT_STATUS_CANCELLED => $messages['clinic_patients_status_cancelled'],
        CLINIC_APT_STATUS_PENDING_SPECIAL_APPROVAL => $messages['clinic_patients_status_pending_special'],
    );
    $s = (string)$status;
    return isset($map[$s]) ? $map[$s] : $s;
};

// ── VIEW (read-only hồ sơ) ────────────────────────────────────────────
if ($action === 'view' && $patientId > 0) {
    $template->assign('admin_clinic_action', 'view');
    $pObj = $patientsDao->getObject($patientId);
    if (!$pObj || (int)$pObj->getIsActive() !== 1) {
        clinicRedirect($clinicPatientsListUrl);
    }
    $template->assign('id', $patientId);
    $template->assign('item', $_clinicPatientItemFromObj($pObj, $patientId));
    return;
}

// ── HISTORY (lịch hẹn + bản ghi y tế) ──────────────────────────────────
if ($action === 'history' && $patientId > 0) {
    include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');

    $template->assign('admin_clinic_action', 'history');
    $pObj = $patientsDao->getObject($patientId);
    if (!$pObj || (int)$pObj->getIsActive() !== 1) {
        clinicRedirect($clinicPatientsListUrl);
    }

    $doctorsDao = new ClinicDoctors();
    $doctorCache = array();
    // Hàm lấy tên bác sĩ theo ID và lưu vào cache để tối ưu truy vấn
    $resolveDoctor = static function ($docId) use (&$doctorCache, $doctorsDao) {
        $docId = (int)$docId;
        if ($docId <= 0) {
            return '—';
        }
        if (isset($doctorCache[$docId])) {
            return $doctorCache[$docId];
        }
        $d = $doctorsDao->getObject($docId);
        $doctorCache[$docId] = $d ? $d->getFullName() : '—';
        return $doctorCache[$docId];
    };
// Lấy toàn bộ lịch hẹn của bệnh nhân

    $appointmentsDao = new ClinicAppointments();
    // Điều kiện lấy các lịch hẹn còn hoạt động của bệnh nhân
    $aptCond = "`patient_id` = '$patientId' AND `is_active` = 1";
    // Truy vấn danh sách lịch hẹn theo thời gian giảm dần
    $aptObjects = $appointmentsDao->getObjects(1, $aptCond, array('book_time' => 'DESC'), 500);
    $historyAppointments = array();
    if ($aptObjects && is_array($aptObjects)) {
        foreach ($aptObjects as $a) {
            $historyAppointments[] = array(
                '_id' => $a->getId(),
                'booking_code' => $a->getBookingCode(),
                'book_time' => $a->getBookTime(),
                'appointment_time' => $a->getAppointmentTime(),
                'status' => $a->getStatus(),
                'status_label' => $_clinicAptStatusLabel($a->getStatus()),
                'doctor_name' => $resolveDoctor($a->getDoctorId()),
                'symptoms_initial' => $a->getSymptomsInitial(),
            );
        }
    }
// Lấy toàn bộ hồ sơ khám bệnh của bệnh nhân
    $recordsDao = new ClinicMedicalRecords();
    // Điều kiện lấy các hồ sơ khám còn hoạt động
    $recCond = "`patient_id` = '$patientId' AND `is_active` = 1";
    $recObjects = $recordsDao->getObjects(1, $recCond, array('created_at' => 'DESC'), 500);
    $historyRecords = array();
    if ($recObjects && is_array($recObjects)) {
        foreach ($recObjects as $r) {
            $notes = strip_tags((string)$r->getDiagnosisNotes());
            $maxLen = 200;
            if (function_exists('mb_strlen') && function_exists('mb_substr')
                && mb_strlen($notes, 'UTF-8') > $maxLen) {
                $notesShort = mb_substr($notes, 0, $maxLen, 'UTF-8') . '…';
            } elseif (strlen($notes) > $maxLen) {
                $notesShort = substr($notes, 0, $maxLen) . '…';
            } else {
                $notesShort = $notes;
            }
            $historyRecords[] = array(
                '_id' => $r->getId(),
                'created_at' => $r->getCreatedAt(),
                'doctor_name' => $resolveDoctor($r->getDoctorId()),
                'symptoms' => $r->getSymptoms(),
                'diagnosis_notes' => $notes,
                'diagnosis_preview' => $notesShort,
                'appointment_id' => $r->getAppointmentId(),
            );
        }
    }

    $template->assign('id', $patientId);
    $template->assign('item', $_clinicPatientItemFromObj($pObj, $patientId));
    $template->assign('history_appointments', $historyAppointments);
    $template->assign('history_records', $historyRecords);
    return;
}

// ── CREATE ────────────────────────────────────────────────────────────
if (($canAdd || in_array($_roleP, array('admin', 'receptionist'), true)) && $action === 'create') {
    $template->assign('admin_clinic_action', 'add');
    include_once ROOT_PATH . 'modules/clinic_admin/manage/patientsadd.module.php';
    return;
}

// ── EDIT ──────────────────────────────────────────────────────────────
if (($canEdit || in_array($_roleP, array('admin', 'receptionist'), true)) && $action === 'edit' && $patientId > 0) {
    $template->assign('admin_clinic_action', 'edit');
    include_once ROOT_PATH . 'modules/clinic_admin/manage/patientsedit.module.php';
    return;
}

// ── DELETE ────────────────────────────────────────────────────────────
if (($canDelete || $_roleP === 'admin') && $action === 'delete' && $patientId > 0) {
    $template->assign('admin_clinic_action', 'delete');
    $template->assign('patient_remove_mode', 'delete');
    include_once ROOT_PATH . 'modules/clinic_admin/manage/patientsdelete.module.php';
    return;
}

// ── CLEAN (hard delete DB) ────────────────────────────────────────────
if (($canClean || $_roleP === 'admin') && $action === 'clean' && $patientId > 0) {
    $template->assign('admin_clinic_action', 'cleantrash');
    $template->assign('patient_remove_mode', 'clean');
    include_once ROOT_PATH . 'modules/clinic_admin/manage/patientscleantrash.module.php';
    return;
}

// ── LIST ──────────────────────────────────────────────────────────────
$template->assign('admin_clinic_action', 'list');
if (!empty($_GET['notice'])) {
    $noticeMap = array(
        'add-success' => $messages['clinic_patients_add_success'],
        'edit-success' => $messages['clinic_patients_edit_success'],
        'delete-success' => $messages['clinic_patients_delete_success'],
        'clean-success' => $messages['clinic_patients_clean_success'],
    );
    $n = (string)$_GET['notice'];
    if (isset($noticeMap[$n])) $template->assign('success_message', $noticeMap[$n]);
}

$filter = array(
    'q'      => trim((string)(isset($_GET['q'])      ? $_GET['q']      : '')),
    'gender' => trim((string)(isset($_GET['gender']) ? $_GET['gender'] : '')),
    'status' => strtolower(trim((string)(isset($_GET['status']) ? $_GET['status'] : 'active'))),
);
if (!in_array($filter['status'], array('active', 'inactive', 'all'), true)) {
    $filter['status'] = 'active';
}

$condition = '1=1';
if ($filter['status'] === 'active') {
    $condition .= " AND is_active = 1";
} elseif ($filter['status'] === 'inactive') {
    $condition .= " AND is_active = 0";
}
if ($filter['q'] !== '') {
    $q = addslashes($filter['q']);
    $condition .= " AND (full_name LIKE '%$q%' OR cccd LIKE '%$q%' OR phone LIKE '%$q%')";
}
if (in_array($filter['gender'], array('male', 'female', 'other'), true)) {
    $condition .= " AND gender = '" . $filter['gender'] . "'";
}

$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
if ($page <= 0) {
    $page = 1;
}

$limit = DEFAULT_ROWS_PER_PAGE;

$totalInfo = $patientsDao->getNumItems($condition, $limit);

$total = isset($totalInfo['rows']) ? (int)$totalInfo['rows'] : 0;
$pages = isset($totalInfo['pages']) ? (int)$totalInfo['pages'] : 1;

if ($pages <= 0) {
    $pages = 1;
}

if ($page > $pages) {
    $page = $pages;
}

$patientObjects = $patientsDao->getObjects(
    $page,
    $condition,
    array('full_name' => 'ASC'),
    $limit
);

$pagerUrl = $clinicPatientsListUrl . '?'
    . ($filter['q'] !== '' ? 'q=' . urlencode($filter['q']) . '&' : '')
    . ($filter['gender'] !== '' ? 'gender=' . urlencode($filter['gender']) . '&' : '')
    . ($filter['status'] !== '' ? 'status=' . urlencode($filter['status']) . '&' : '')
    . 'p=%d';

include_once ROOT_PATH . 'includes/functions.inc.php';
$template->assign('pager', LinkPager($pagerUrl, $pages, $page));

$template->assign('total', $total);
$template->assign('page', $page);
$template->assign('limit', $limit);
$patients = array();
if ($patientObjects) {
    foreach ($patientObjects as $p) {
        $patients[] = array(
            '_id'          => $p->getId(),
            'patient_code' => 'BN' . str_pad($p->getId(), 5, '0', STR_PAD_LEFT),
            'full_name'    => $p->getFullName(),
            'phone'        => $p->getPhone(),
            'email'        => $p->getEmail(),
            'birthday'     => $p->getBirthDate(),
            'gender'       => $p->getGender(),
            'cccd'         => $p->getCccd(),
            'bhyt'         => $p->getBhytCode() ? 1 : 0,
            'last_visit'   => '',
            'is_active'    => (int)$p->getIsActive(),
        );
    }
}

$template->assign('patients', $patients);
$template->assign('filter',   $filter);

$template->assign('can_add', $canAdd ? 1 : 0);
$template->assign('can_edit', $canEdit ? 1 : 0);
$template->assign('can_delete', $canDelete ? 1 : 0);
$template->assign('can_clean', $canClean ? 1 : 0);
?>

