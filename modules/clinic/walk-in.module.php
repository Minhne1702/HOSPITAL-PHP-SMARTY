<?php

$templateFile = 'walk-in.tpl.html';


$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole  = isset($_SESSION['clinic_role'])    ? strtolower((string)$_SESSION['clinic_role']) : CLINIC_ROLE_GUEST;
if ($clinicUserId <= 0) {
    return;
}
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');
global $clinicUserInfo;
if (!isset($clinicUserInfo) || !$clinicUserInfo || !is_object($clinicUserInfo)) {
    $clinicUsersDao = new ClinicUsers();
    $clinicUserInfo = $clinicUsersDao->getObject($clinicUserId);
}
if (!isset($clinicUserInfo) || !$clinicUserInfo || !is_object($clinicUserInfo)) {
    $template->assign('error_message', $messages['clinic_walkin_error_no_account']);
    return;
}
// Kiểm tra quyền tạo bệnh nhân vãng lai
// Admin và lễ tân được phép mặc định, role khác cần có quyền walk-in/view
$canWalkin = in_array($currentRole, array(CLINIC_ROLE_ADMIN, CLINIC_ROLE_RECEPTIONIST), true);
if (!$canWalkin && method_exists($clinicUserInfo, 'getPermission')) {
    $canWalkin = (int)$clinicUserInfo->getPermission('walk-in', 'view') === 1;
}
if (!$canWalkin) {
    $template->assign('error_message', $messages['clinic_walkin_error_no_permission']);
    return;
}

include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_appointmentinfo.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_queueentrys.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_notifications.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_specialtys.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctordegrees.class.php');
$patientsDao      = new ClinicPatients();
$doctorsDao       = new ClinicDoctors();
$appointmentsDao  = new ClinicAppointments();
$queueDao         = new ClinicQueueEntrys();
$notificationsDao = new ClinicNotifications();
$specialtysDao    = new ClinicSpecialtys();
$degreeDao        = new ClinicDoctorDegrees();
$searchQ = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$foundPatient = array();
// Nếu có từ khóa thì tìm bệnh nhân theo họ tên, số điện thoại hoặc CCCD
if ($searchQ !== '') {
    $q = addslashes($searchQ);

    $patientRows = $patientsDao->getObjects(
        1,
        "`is_active` = 1 AND (
            `full_name` LIKE '%$q%'
            OR `phone` LIKE '%$q%'
            OR `cccd` LIKE '%$q%'
        )",
        array('id' => 'DESC'),
        1
    );
// Nếu tìm thấy thì chuẩn hóa thông tin bệnh nhân để đổ vào form
    if ($patientRows && isset($patientRows[0])) {
        $p = $patientRows[0];

        $foundPatient = array(
            'id'        => (int)$p->getId(),
            'full_name'  => $p->getFullName(),
            'phone'      => $p->getPhone(),
            'cccd'       => $p->getCccd(),
            'birth_date' => $p->getBirthDate(),
            'gender'     => $p->getGender(),
        );
    } else {
        $template->assign('error_message', 'Không tìm thấy bệnh nhân.');
    }
}

$template->assign('search_q', $searchQ);
$template->assign('found_patient', $foundPatient);
$priority = clinicWalkinPriority($birth);
// ── Flash thành công ──────────────────────────────────────────────────────────
if (isset($_GET['done'])) {
    $code = addslashes(trim((string)($_GET['code'] ?? '')));
    $qno  = (int)($_GET['q'] ?? 0);
    $template->assign('success_message',
        $qno > 0
            ? sprintf($messages['clinic_walkin_success_q'], htmlspecialchars($code), $qno)
            : sprintf($messages['clinic_walkin_success'], htmlspecialchars($code))
    );
}
// Lấy danh sách chuyên khoa đang hoạt động để hiển thị trên form
$specObjs   = $specialtysDao->getObjects(1, '`is_active` = 1', array('name' => 'ASC'), 100);
$specialties = array();
if ($specObjs && is_array($specObjs)) {
    foreach ($specObjs as $s) {
        $n = trim((string)$s->getName());
        if ($n !== '') $specialties[] = array('id' => (int)$s->getId(), 'name' => $n);
    }
}

// ── Dữ liệu cho form ──────────────────────────────────────────────────────────
// Lấy danh sách bác sĩ đang hoạt động để chọn khi tạo walk-in
$doctorObjs = $doctorsDao->getObjects(1, '`is_active` = 1', array('full_name' => 'ASC'), 200);
$doctors    = array();
if ($doctorObjs && is_array($doctorObjs)) {
    foreach ($doctorObjs as $d) {
        $price = 0;
        $startTime = '08:00';
        $endTime = '17:00';
        $rawSpecialty = trim((string)$d->getSpecialty());

        $specialtyId = 0;
        $specialtyName = $rawSpecialty;

        if (method_exists($d, 'getSpecialtyId')) {
            $specialtyId = (int)$d->getSpecialtyId();
        }

        if ($specialtyId <= 0) {
            $specialtyPick = adminClinicDoctorSpecialtyDisplayAndPickerId($rawSpecialty, $specialties);
            $specialtyId = (int)$specialtyPick['picker_id'];
            $specialtyName = (string)$specialtyPick['display'];
        }

        // Lấy giá khám theo học vị của bác sĩ
        $doctorIdForPrice = (int)$d->getId();
        $degreeId = $doctorsDao->getDegreeIdByDoctorId($doctorIdForPrice);
        $price = $degreeDao->getRegularPriceByDegreeId($degreeId);

        if (method_exists($d, 'getStartTime') && $d->getStartTime()) {
            $startTime = substr((string)$d->getStartTime(), 0, 5);
        }

        if (method_exists($d, 'getEndTime') && $d->getEndTime()) {
            $endTime = substr((string)$d->getEndTime(), 0, 5);
        }

        $doctors[] = array(
            'id'        => (int)$d->getId(),
            'full_name'  => (string)$d->getFullName(),
            'specialty'    => $specialtyName,
            'specialty_id' => $specialtyId,
            'price'      => $price,
            'start_time' => $startTime,
            'end_time'   => $endTime
        );
    }
}

// Hàng chờ hôm nay để thống kê
$today         = date('Y-m-d');
$todayWalkins  = $appointmentsDao->getObjects(1,
    "`appointment_type` = '" . CLINIC_APT_TYPE_OFFLINE . "' AND DATE(`created_at`) = '$today' "
    . "AND `status` NOT IN ('" . CLINIC_APT_STATUS_CANCELLED . "') AND `is_active` = 1",
    array(), 9999);
$walkinCount = $todayWalkins ? count($todayWalkins) : 0;

$template->assign('doctors',       $doctors);
$template->assign('specialties',   $specialties);
$template->assign('walkin_count',  $walkinCount);
$template->assign('today',         $today);

