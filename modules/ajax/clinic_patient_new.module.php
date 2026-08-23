<?php
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

global $amessages;

include_once(ROOT_PATH . 'includes/clinic_admin/functions.inc.php');
include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_patientinfo.class.php');

$_roleP = isset($_SESSION['clinic_role'])
    ? strtolower((string)$_SESSION['clinic_role'])
    : 'guest';

$allowedRoles = array('admin', 'receptionist');

if (!in_array($_roleP, $allowedRoles, true)) {
    echo json_encode(array(
        'success' => false,
        'field' => 'form',
        'message' => $amessages['clinic_ajax_patient_new_no_permission']
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

$clinicUserId = isset($_SESSION['clinic_user_id'])
    ? (int)$_SESSION['clinic_user_id']
    : 0;

if ($clinicUserId <= 0) {
    echo json_encode(array(
        'success' => false,
        'field' => 'form',
        'message' => $amessages['ajax_login_required']
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_POST['save_patient'])) {
    echo json_encode(array(
        'success' => false,
        'field' => 'form',
        'message' => $amessages['ajax_invalid_request']
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

$patientsDao = new ClinicPatients();

$fullName       = trim((string)($_POST['full_name'] ?? ''));
$phone          = trim((string)($_POST['phone'] ?? ''));
$email          = strtolower(trim((string)($_POST['email'] ?? '')));
$birthDate      = trim((string)($_POST['birth_date'] ?? ''));
$gender         = trim((string)($_POST['gender'] ?? ''));
$cccd           = trim((string)($_POST['cccd'] ?? ''));
$bhytCode       = trim((string)($_POST['bhyt_code'] ?? ''));
$address        = trim((string)($_POST['address'] ?? ''));
$medicalHistory = trim((string)($_POST['medical_history'] ?? ''));
$drugAllergies  = trim((string)($_POST['drug_allergies'] ?? ''));

$phone = preg_replace('/\D+/', '', $phone);
$cccd  = preg_replace('/\D+/', '', $cccd);

if ($fullName === '') {
    echo json_encode(array(
        'success' => false,
        'field' => 'full_name',
        'message' => $amessages['ajax_empty_name']
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

if (mb_strlen($fullName, 'UTF-8') < 2) {
    echo json_encode(array(
        'success' => false,
        'field' => 'full_name',
        'message' => 'Họ tên bệnh nhân phải có ít nhất 2 ký tự.'
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

if (!preg_match('/^(03|05|07|08|09)\d{8}$/', $phone)) {
    echo json_encode(array(
        'success' => false,
        'field' => 'phone',
        'message' => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 03, 05, 07, 08 hoặc 09.'
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($cccd !== '' && !preg_match('/^\d{12}$/', $cccd)) {
    echo json_encode(array(
        'success' => false,
        'field' => 'cccd',
        'message' => 'CCCD phải gồm đúng 12 chữ số.'
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(array(
        'success' => false,
        'field' => 'email',
        'message' => 'Email không hợp lệ.'
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

$validGenders = array('male', 'female', 'other');

if (!in_array($gender, $validGenders, true)) {
    echo json_encode(array(
        'success' => false,
        'field' => 'gender',
        'message' => $amessages['clinic_ajax_patient_new_gender_required']
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($birthDate !== '') {
    $birthObject = DateTime::createFromFormat('Y-m-d', $birthDate);
    $birthErrors = DateTime::getLastErrors();

    $invalidBirth =
        !$birthObject ||
        (
            is_array($birthErrors) &&
            (
                (int)$birthErrors['warning_count'] > 0 ||
                (int)$birthErrors['error_count'] > 0
            )
        ) ||
        (
            $birthObject &&
            $birthObject->format('Y-m-d') !== $birthDate
        );

    if ($invalidBirth) {
        echo json_encode(array(
            'success' => false,
            'field' => 'birth_date',
            'message' => 'Ngày sinh không hợp lệ.'
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($birthObject > new DateTime('today')) {
        echo json_encode(array(
            'success' => false,
            'field' => 'birth_date',
            'message' => 'Ngày sinh không được lớn hơn ngày hiện tại.'
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$escapedPhone = addslashes($phone);

$phoneExists = $patientsDao->getObjects(
    1,
    "`is_active` = 1 AND `phone` = '{$escapedPhone}'",
    array('id' => 'DESC'),
    1
);

if ($phoneExists && isset($phoneExists[0])) {
    echo json_encode(array(
        'success' => false,
        'field' => 'phone',
        'message' => 'Số điện thoại này đã tồn tại trong hệ thống.'
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($cccd !== '') {
    $escapedCccd = addslashes($cccd);

    $cccdExists = $patientsDao->getObjects(
        1,
        "`is_active` = 1 AND `cccd` = '{$escapedCccd}'",
        array('id' => 'DESC'),
        1
    );

    if ($cccdExists && isset($cccdExists[0])) {
        echo json_encode(array(
            'success' => false,
            'field' => 'cccd',
            'message' => 'CCCD này đã tồn tại trong hệ thống.'
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$obj = new ClinicPatientInfo(
    0,
    $cccd,
    $fullName,
    $birthDate !== '' ? $birthDate : null,
    $gender,
    $bhytCode,
    $phone,
    $email,
    $address,
    $medicalHistory,
    $drugAllergies,
    1,
    $clinicUserId,
    date('Y-m-d H:i:s')
);

$newId = (int)$patientsDao->addData($obj);

if ($newId > 0) {
    echo json_encode(array(
        'success' => true,
        'message' => $amessages['ajax_create_success'],
        'redirect' => '/patients'
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

echo json_encode(array(
    'success' => false,
    'field' => 'form',
    'message' => $amessages['clinic_ajax_patient_new_save_failed']
), JSON_UNESCAPED_UNICODE);
exit;