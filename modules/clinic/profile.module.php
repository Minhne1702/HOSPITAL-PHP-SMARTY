<?php

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole  = isset($_SESSION['clinic_role'])    ? (string)$_SESSION['clinic_role']  : CLINIC_ROLE_GUEST;

if ($clinicUserId <= 0) {
    header('Location: /login');
    exit;
}

include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');
include_once(ROOT_PATH . 'includes/clinic_admin/functions.inc.php');
// Use DB-backed specialties
include_once(ROOT_PATH . 'classes/dao/clinic_diseasecategorys.class.php');
$usersDao = new ClinicUsers();
$userObj  = $usersDao->getObject($clinicUserId);
if (!$userObj) {
    header('Location: /login');
    exit;
}
if (isset($_GET['success']) && $_GET['success'] === 'updated') {
    $template->assign('success_message', 'Cập nhật hồ sơ thành công.');
}

if (isset($_GET['error']) && $_GET['error'] === 'missing_name') {
    $template->assign('error_message', 'Vui lòng nhập họ và tên.');
}
// ═══════════════════════════════════════════════════════════
//  DOCTOR
// ═══════════════════════════════════════════════════════════
if ($currentRole === CLINIC_ROLE_DOCTOR) {
    $templateFile = 'profile.tpl.html';

    include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
    $doctorsDao = new ClinicDoctors();
    $doctorInfo = $doctorsDao->getByUserId($clinicUserId);
    if (!$doctorInfo) {
        $template->assign('error_message', $messages['clinic_profile_doctor_not_found']);
        $template->assign('doctor', array(
            'full_name' => '', 'email' => '', 'phone' => '', 'gender' => '',
            'specialty' => '', 'license_number' => '', 'degree' => '',
            'degree_arr' => array(), 'bio' => '',
        ));
        $template->assign('specialty_list', array());
        $template->assign('degree_list',    array());
        return;
    }
    $doctorId = (int)$doctorInfo->getId();
    if (
    isset($_GET['action']) &&
    $_GET['action'] === 'update_info' &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {

    $fullName  = trim((string)($_POST['full_name'] ?? ''));
    $phone     = trim((string)($_POST['phone'] ?? ''));
    $specialty = trim((string)($_POST['specialty'] ?? ''));
    $bio       = trim((string)($_POST['bio'] ?? ''));

    $degreeArr = isset($_POST['degree']) && is_array($_POST['degree'])
        ? array_map('trim', $_POST['degree'])
        : array();

    $degreeArr = array_values(array_filter($degreeArr));
    $degreeStr = implode(', ', $degreeArr);

    // cập nhật bảng users
    $usersDao->updateData(
        array(
            'full_name' => $fullName,
            'phone'     => $phone
        ),
        $clinicUserId
    );

    // cập nhật bảng doctors
    $doctorsDao->updateData(
        array(
            'specialty' => $specialty,
            'degree'    => $degreeStr,
            'bio'       => addslashes($bio)
        ),
        $doctorId
    );

    header('Location: /profile?success=updated');
    exit;
}

    // Danh sách học hàm / học vị từ DB clinic_doctor_degrees
    $degreeRows = adminClinicLoadDoctorDegreeRows(true);
    $degreeList = array();
    if ($degreeRows && is_array($degreeRows)) {
        foreach ($degreeRows as $dr) {
            $name = trim((string)($dr['name'] ?? ''));
            if ($name !== '') {
                $degreeList[] = $name;
            }
        }
    }

    // Danh sách chuyên khoa dùng chung với trang đặt lịch (từ DB - clinic_specialties)
    include_once(ROOT_PATH . 'classes/dao/clinic_specialtys.class.php');
    $specsDao = new ClinicSpecialtys();
    $specObjs = $specsDao->getObjects(1, '`is_active` = 1', array('name' => 'ASC'), 500);
    $specialtyList = array();
    if ($specObjs) {
        foreach ($specObjs as $s) {
            $n = trim((string)$s->getName());
            if ($n !== '') $specialtyList[] = $n;
        }
    }
    $existingSpec = trim((string)$doctorInfo->getSpecialty());
    if ($existingSpec && !in_array($existingSpec, $specialtyList, true)) {
        $specialtyList[] = $existingSpec;
    }

    $degreeStr = $doctorInfo ? (string)$doctorInfo->getDegree() : '';
    $degreeArr = array_values(array_filter(array_map('trim', explode(',', $degreeStr))));

    $degreeListForTpl = array();
    foreach ($degreeList as $d) {
        $degreeListForTpl[] = array('name' => $d, 'checked' => in_array($d, $degreeArr, true));
    }

    $template->assign('doctor', array(
        'full_name'      => $userObj    ? (string)$userObj->getFullName()          : '',
        'email'          => $userObj    ? (string)$userObj->getEmail()              : '',
        'phone'          => $userObj    ? (string)$userObj->getPhone()              : '',
        'gender'         => '',
        'specialty'      => $doctorInfo ? trim((string)$doctorInfo->getSpecialty()) : '',
        'license_number' => $doctorInfo ? (string)$doctorInfo->getLicenseNumber()   : '',
        'degree'         => $degreeStr,
        'degree_arr'     => $degreeArr,
        'avatar'         => $doctorInfo ? (string)$doctorInfo->getAvatar()          : '',
        'bio'            => $doctorInfo ? stripslashes((string)$doctorInfo->getBio()) : '',
    ));
    $template->assign('specialty_list', $specialtyList);
    $template->assign('degree_list',    $degreeListForTpl);
    return;
}

// ═══════════════════════════════════════════════════════════
//  PATIENT
// ═══════════════════════════════════════════════════════════
if ($currentRole === CLINIC_ROLE_PATIENT) {
    $templateFile = 'profile.tpl.html';

    include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
    $patientsDao = new ClinicPatients();
    $patientInfo = $patientsDao->getObject($clinicUserId, 'user_id');
    if (!$patientInfo) {
        $profileBirthDate = $userObj ? trim((string)$userObj->getBirthDate()) : '';
        $profileGender = '';
        if ($userObj && method_exists($userObj, 'getProperty')) {
            if ($profileBirthDate === '') {
                $profileBirthDate = trim((string)$userObj->getProperty('birthday'));
            }
            $profileGender = trim((string)$userObj->getProperty('gender'));
        }

        if ($patientsDao->ensureProfileForUser($clinicUserId, $profileBirthDate, $profileGender)) {
            $patientInfo = $patientsDao->getObject($clinicUserId, 'user_id');
        }
    }

    $patCode = $patientInfo
               ? 'BN-' . str_pad($patientInfo->getId(), 4, '0', STR_PAD_LEFT)
               : '—';

    $template->assign('patient', array(
        // Thông tin cơ bản
        'full_name'           => $userObj     ? (string)$userObj->getFullName()           : '',
        'email'               => $userObj     ? (string)$userObj->getEmail()              : '',
        'phone'               => $patientInfo ? (string)$patientInfo->getPhone()          : ($userObj ? (string)$userObj->getPhone() : ''),
        'birthday'            => $patientInfo ? (string)$patientInfo->getBirthDate()      : '',
        'gender'              => $patientInfo ? (string)$patientInfo->getGender()         : '',
        'cccd'                => $patientInfo ? (string)$patientInfo->getCccd()           : '',
        'bhyt_code'           => $patientInfo ? (string)$patientInfo->getBhytCode()       : '',
        'address'             => $patientInfo ? (string)$patientInfo->getAddress()        : '',
        // Khẩn cấp — chưa có DB column
        'emergency_name'      => '',
        'emergency_phone'     => '',
        // Sức khỏe — chưa có DB column
        'blood_type'          => '',
        'height'              => '',
        'weight'              => '',
        'medical_history'     => $patientInfo ? (string)$patientInfo->getMedicalHistory() : '',
        'current_medications' => '',
        // Dị ứng
        'drug_allergies'      => $patientInfo ? (string)$patientInfo->getDrugAllergies()  : '',
        'food_allergies'      => '',
        'other_allergies'     => '',
        // Sidebar
        'patient_code'        => $patCode,
        'avatar'              => '',
    ));
    return;
}

// ═══════════════════════════════════════════════════════════
//  ADMIN / RECEPTIONIST / CASHIER / PHARMACIST
// ═══════════════════════════════════════════════════════════
$templateFile = 'profile.tpl.html';

$roleLabels = array(
    CLINIC_ROLE_ADMIN        => $messages['clinic_role_admin'],
    CLINIC_ROLE_RECEPTIONIST => $messages['clinic_role_receptionist'],
    CLINIC_ROLE_CASHIER      => $messages['clinic_role_cashier'],
    CLINIC_ROLE_PHARMACIST   => $messages['clinic_role_pharmacist'],
);
$template->assign('staff', array(
    'full_name'  => $userObj ? (string)$userObj->getFullName() : '',
    'email'      => $userObj ? (string)$userObj->getEmail()    : '',
    'phone'      => $userObj ? (string)$userObj->getPhone()    : '',
    'role_label' => $roleLabels[$currentRole] ?? $currentRole,
));
