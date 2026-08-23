<?php
// error_reporting(E_ALL);
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

global $amessages;

header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH.'classes/dao/clinic_users.class.php');
include_once(ROOT_PATH.'includes/clinic_admin/functions.inc.php');

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole = isset($_SESSION['clinic_role']) ? (string)$_SESSION['clinic_role'] : CLINIC_ROLE_GUEST;

if ($clinicUserId <= 0) {
    $loginErr = [
        'success' => false,
        'field' => 'form',
        'message' => isset($amessages['ajax_login_required_msg'])
            ? $amessages['ajax_login_required_msg']
            : $amessages['clinic_ajax_profile_login_required'],
        'redirect' => '/login'
    ];
    echo json_encode($loginErr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$usersDao = new ClinicUsers();
$userObj = $usersDao->getObject($clinicUserId);
if (!$userObj) {
    $notFound = [
        'success' => false,
        'field' => 'form',
        'message' => $amessages['clinic_ajax_profile_account_not_found'],
        'redirect' => '/login'
    ];
    echo json_encode($notFound, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$action = trim((string)($_POST['action'] ?? ''));

// ═══════════════════════════════════════════════════════════
//  DOCTOR
// ═══════════════════════════════════════════════════════════
if ($currentRole === CLINIC_ROLE_DOCTOR) {
    include_once(ROOT_PATH.'classes/dao/clinic_doctors.class.php');
    $doctorsDao = new ClinicDoctors();
    $doctorInfo = $doctorsDao->getByUserId($clinicUserId);
    if (!$doctorInfo) {
        $noDoctor = [
            'success' => false,
            'field' => 'form',
            'message' => $amessages['clinic_ajax_profile_doctor_not_found']
        ];
        echo json_encode($noDoctor);
        exit;
    }
    $doctorId = (int)$doctorInfo->getId();

    if ($action === 'update_info') {
        $fullName  = addslashes(trim((string)($_POST['full_name'] ?? '')));
        $phone     = addslashes(trim((string)($_POST['phone']     ?? '')));
        $specialty = addslashes(trim((string)($_POST['specialty'] ?? '')));
        $gender    = addslashes(trim((string)($_POST['gender']    ?? '')));
        $bio       = addslashes(strip_tags(trim((string)($_POST['bio'] ?? ''))));

        $degreeRaw = (isset($_POST['degree']) && is_array($_POST['degree']))
                     ? $_POST['degree'] : [];
        $degree = addslashes(implode(', ', array_values(array_filter(array_map('trim', $degreeRaw)))));

        if ($fullName === '') {
            $nameEmpty = [
                'success' => false,
                'field' => 'full_name',
                'message' => $amessages['clinic_ajax_profile_name_empty']
            ];
            echo json_encode($nameEmpty);
            exit;
        }

        $usersDao->update(
            ['full_name' => $fullName, 'phone' => $phone],
            "`id` = '$clinicUserId'"
        );
        $doctorsDao->update(
            ['full_name' => $fullName, 'specialty' => $specialty, 'degree' => $degree, 'bio' => $bio],
            "`id` = '$doctorId'"
        );
        $_SESSION['clinic_full_name'] = stripslashes($fullName);
        $docUpdateAudit = ['full_name' => $fullName, 'role' => 'doctor'];
        clinicWriteAuditLog($clinicUserId, 'update', 'profile', $clinicUserId, $docUpdateAudit);

        $docUpdateOk = [
            'success' => true,
            'message' => isset($amessages['ajax_update_success'])
                ? $amessages['ajax_update_success']
                : $amessages['ajax_update_success']
];
        echo json_encode($docUpdateOk, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    } elseif ($action === 'upload_avatar') {
        if (empty($_FILES['avatar']['name'])) {
            $noAvatar = [
                'success' => false,
                'field' => 'avatar',
                'message' => $amessages['clinic_ajax_profile_avatar_required']
            ];
            echo json_encode($noAvatar);
            exit;
        }

        $allowedMime = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize = 2 * 1024 * 1024;
        $tmpPath = $_FILES['avatar']['tmp_name'];
        $imgInfo = @getimagesize($tmpPath);

        if (!$imgInfo || !in_array($_FILES['avatar']['type'], $allowedMime, true)) {
            $invalidImg = [
                'success' => false,
                'field' => 'avatar',
                'message' => $amessages['clinic_ajax_profile_avatar_invalid_format']
            ];
            echo json_encode($invalidImg);
            exit;
        }

        if ($_FILES['avatar']['size'] > $maxSize) {
            $tooLarge = [
                'success' => false,
                'field' => 'avatar',
                'message' => $amessages['clinic_ajax_profile_avatar_too_large']
            ];
            echo json_encode($tooLarge);
            exit;
        }

        $uploadDir = ROOT_PATH . 'upload/doctors/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $filename = 'doctor_' . $clinicUserId . '_' . time() . '.' . $ext;

        if (!move_uploaded_file($tmpPath, $uploadDir . $filename)) {
            $uploadFail = [
                'success' => false,
                'field' => 'avatar',
                'message' => $amessages['clinic_ajax_profile_avatar_upload_failed']
            ];
            echo json_encode($uploadFail);
            exit;
        }

        $oldAvatar = $doctorInfo ? (string)$doctorInfo->getAvatar() : '';
        if ($oldAvatar !== '') {
            $oldFile = ROOT_PATH . ltrim($oldAvatar, '/');
            if (file_exists($oldFile)) {
                unlink($oldFile);
            }
        }

        $avatarUrl = '/upload/doctors/' . $filename;
        $doctorsDao->update(['avatar' => $avatarUrl], "`id` = '$doctorId'");

        $avatarOk = [
            'success' => true,
            'message' => isset($amessages['ajax_update_success'])
                ? $amessages['ajax_update_success']
                : $amessages['ajax_update_success'],
            'avatar' => $avatarUrl
        ];
        echo json_encode($avatarOk, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    } elseif ($action === 'change_password') {
        $current = (string)($_POST['current_password'] ?? '');
        $new     = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        $msgWrongPassword = isset($amessages['ajax_wrong_password']) ? $amessages['ajax_wrong_password'] : $amessages['ajax_wrong_password'];
        $msgPasswordChanged = isset($amessages['ajax_password_changed']) ? $amessages['ajax_password_changed'] : $amessages['ajax_password_changed'];

        $hash  = (string)$userObj->getPasswordHash();
        $valid = false;
        if ($hash !== '') {
            $info = password_get_info($hash);
            if (!empty($info['algo'])) $valid = password_verify($current, $hash);
            if (!$valid && hash_equals($hash, $current)) $valid = true;
        }

        if (!$valid) {
            echo json_encode(array(
                'success' => false,
                'field' => 'current_password',
                'message' => $msgWrongPassword
            ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }
        if (strlen($new) < 6) {
            echo json_encode(array(
                'success' => false,
                'field' => 'new_password',
                'message' => $amessages['clinic_ajax_profile_password_min_6']
            ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }
        if ($new !== $confirm) {
            echo json_encode(array(
                'success' => false,
                'field' => 'confirm_password',
                'message' => $amessages['clinic_ajax_profile_confirm_password_mismatch']
            ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        $usersDao->update(['password_hash' => password_hash($new, PASSWORD_DEFAULT)], "`id` = '$clinicUserId'");
        $pwAudit = ['action' => 'change_password'];
        clinicWriteAuditLog((int)$clinicUserId, 'update', 'profile', (int)$clinicUserId, $pwAudit);

        echo json_encode(array(
            'success' => true,
            'message' => $msgPasswordChanged
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    } else {
        echo json_encode([
            'success' => false,
            'field' => 'action',
            'message' => $amessages['clinic_ajax_profile_invalid_action']
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

// ═══════════════════════════════════════════════════════════
//  PATIENT
// ═══════════════════════════════════════════════════════════
$msgUpdateSuccess = isset($amessages['ajax_update_success'])
    ? $amessages['ajax_update_success']
    : 'Cập nhật thành công.';
$msgPasswordChanged = isset($amessages['ajax_password_changed']) ? $amessages['ajax_password_changed'] : $amessages['ajax_password_changed'];
$msgWrongPassword = isset($amessages['ajax_wrong_password']) ? $amessages['ajax_wrong_password'] : $amessages['ajax_wrong_password'];
if ($currentRole === CLINIC_ROLE_PATIENT) {
    include_once(ROOT_PATH.'classes/dao/clinic_patients.class.php');
    $patientsDao = new ClinicPatients();
    $patientInfo = $patientsDao->getObject($clinicUserId, 'user_id');

    if ($action === 'info') {
        $fullName      = (trim((string)($_POST['full_name']       ?? '')));
        $phone         = (trim((string)($_POST['phone']           ?? '')));
        $birthday      = (trim((string)($_POST['birthday']        ?? '')));
        $gender        = (trim((string)($_POST['gender']          ?? '')));
        $cccd          = (trim((string)($_POST['cccd']            ?? '')));
        $bhytCode      = (trim((string)($_POST['bhyt_code']       ?? '')));
        $address       = (trim((string)($_POST['address']         ?? '')));

        if ($fullName === '') {
            $patNameEmpty = [
                'success' => false,
                'field' => 'full_name',
                'message' => $amessages['clinic_ajax_profile_name_empty']
            ];
            echo json_encode($patNameEmpty, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        $usersDao->update(
            ['full_name' => $fullName, 'phone' => $phone],
            "`id` = '$clinicUserId'"
        );
        $_SESSION['clinic_full_name'] = stripslashes($fullName);

        if ($patientInfo) {
            $data = array(
                'full_name' => $fullName,
                'phone' => stripslashes($phone),
                'gender' => $gender,
                'cccd' => $cccd,
                'bhyt_code' => $bhytCode,
                'address' => $address
            );

            if ($birthday !== '') {
                $data['birth_date'] = addslashes($birthday);
            }

            $patientsDao->update(
                $data,
                "`id` = '" . (int)$patientInfo->getId() . "'"
            );
        } else {
            $newPat = new ClinicPatientInfo(
                $clinicUserId, $cccd, $fullName, $birthday, $gender,
                $bhytCode, stripslashes($phone), (string)$userObj->getEmail(),
                $address, '', '', 1, $clinicUserId, date('Y-m-d H:i:s')
            );
            $patientsDao->addData($newPat);
        }

        $patUpdateAudit = ['role' => 'patient'];
        clinicWriteAuditLog($clinicUserId, 'update', 'profile', $clinicUserId, $patUpdateAudit);

        $patInfoOk = [
            'success' => true,
            'message' => $msgUpdateSuccess
        ];
        echo json_encode($patInfoOk, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    } elseif ($action === 'health') {
        $medHistory = addslashes(trim((string)($_POST['medical_history'] ?? '')));
        if ($patientInfo) {
            $patientInfo->setMedicalHistory($medHistory);
            $patientsDao->updateData($patientInfo, $patientInfo->getId());
        }

        $healthOk = [
            'success' => true,
            'message' => $msgUpdateSuccess
        ];
        echo json_encode($healthOk, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    } elseif ($action === 'allergy') {
        $drugAllergies = addslashes(trim((string)($_POST['drug_allergies'] ?? '')));
        if ($patientInfo) {
            $patientInfo->setDrugAllergies($drugAllergies);
            $patientsDao->updateData($patientInfo, $patientInfo->getId());
        }

        $allergyOk = [
            'success' => true,
            'message' => $msgUpdateSuccess
        ];
        echo json_encode($allergyOk, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    } elseif ($action === 'security') {
        $current = (string)($_POST['current_password'] ?? '');
        $new     = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $hash  = (string)$userObj->getPasswordHash();
        $valid = false;
        if ($hash !== '') {
            $info = password_get_info($hash);
            if (!empty($info['algo'])) $valid = password_verify($current, $hash);
            if (!$valid && hash_equals($hash, $current)) $valid = true;
        }

        if (!$valid) {
            $patWrongPw = [
                'success' => false,
                'field' => 'current_password',
                'message' => $msgWrongPassword
            ];
            echo json_encode($patWrongPw, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }
        if (strlen($new) < 6) {
            $patShortPw = [
                'success' => false,
                'field' => 'new_password',
                'message' => $amessages['clinic_ajax_profile_password_min_6']
            ];
            echo json_encode($patShortPw, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }
        if ($new !== $confirm) {
            $patMismatch = [
                'success' => false,
                'field' => 'confirm_password',
                'message' => $amessages['clinic_ajax_profile_confirm_password_mismatch']
            ];
            echo json_encode($patMismatch, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        $usersDao->update(['password_hash' => password_hash($new, PASSWORD_DEFAULT)], "`id` = '$clinicUserId'");
        $patPwAudit = ['action' => 'change_password'];
        clinicWriteAuditLog((int)$clinicUserId, 'update', 'profile', (int)$clinicUserId, $patPwAudit);

        $patPwOk = [
            'success' => true,
            'message' => $msgPasswordChanged
        ];
        echo json_encode($patPwOk, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    } else {
        $patInvalid = [
            'success' => false,
            'field' => 'action',
            'message' => $amessages['clinic_ajax_profile_invalid_action']
        ];
        echo json_encode($patInvalid, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

// ═══════════════════════════════════════════════════════════
//  ADMIN / RECEPTIONIST / CASHIER / PHARMACIST
// ═══════════════════════════════════════════════════════════
$msgUpdateSuccess = isset($amessages['ajax_update_success'])
    ? $amessages['ajax_update_success']
    : 'Cập nhật thành công.';

$msgWrongPassword = isset($amessages['ajax_wrong_password'])
    ? $amessages['ajax_wrong_password']
    : $amessages['ajax_wrong_password'];

$msgPasswordChanged = isset($amessages['ajax_password_changed'])
    ? $amessages['ajax_password_changed']
    : $amessages['ajax_password_changed'];
if ($action === 'update_info') {
    $fullName = addslashes(trim((string)($_POST['full_name'] ?? '')));
    $phone    = addslashes(trim((string)($_POST['phone']     ?? '')));

    if ($fullName === '') {
        $staffNameEmpty = [
            'success' => false,
            'field' => 'full_name',
            'message' => $amessages['clinic_ajax_profile_name_empty']
        ];
        echo json_encode($staffNameEmpty, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $usersDao->update(
        ['full_name' => $fullName, 'phone' => $phone],
        "`id` = '$clinicUserId'"
    );
    $_SESSION['clinic_full_name'] = stripslashes($fullName);
    $staffUpdateAudit = ['full_name' => $fullName];
    clinicWriteAuditLog($clinicUserId, 'update', 'profile', $clinicUserId, $staffUpdateAudit);

    $staffInfoOk = [
        'success' => true,
        'message' => $msgUpdateSuccess
    ];
    echo json_encode($staffInfoOk, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
} elseif ($action === 'change_password') {
    $current = (string)($_POST['current_password'] ?? '');
    $new     = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    $hash  = (string)$userObj->getPasswordHash();
    $valid = false;
    if ($hash !== '') {
        $info = password_get_info($hash);
        if (!empty($info['algo'])) $valid = password_verify($current, $hash);
        if (!$valid && hash_equals($hash, $current)) $valid = true;
    }

    if (!$valid) {
        $staffWrongPw = [
            'success' => false,
            'field' => 'current_password',
            'message' => $msgWrongPassword
        ];
        echo json_encode($staffWrongPw, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    if (strlen($new) < 8) {
        $staffShortPw = [
            'success' => false,
            'field' => 'new_password',
            'message' => $amessages['clinic_ajax_profile_password_min_8']
        ];
        echo json_encode($staffShortPw, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    if ($new !== $confirm) {
        $staffMismatch = [
            'success' => false,
            'field' => 'confirm_password',
            'message' => $amessages['clinic_ajax_profile_confirm_password_mismatch']
        ];
        echo json_encode($staffMismatch, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $usersDao->update(['password_hash' => password_hash($new, PASSWORD_DEFAULT)], "`id` = '$clinicUserId'");
    $staffPwAudit = ['action' => 'change_password'];
    clinicWriteAuditLog((int)$clinicUserId, 'update', 'profile', (int)$clinicUserId, $staffPwAudit);

    $staffPwOk = [
        'success' => true,
        'message' => $msgPasswordChanged
    ];
    echo json_encode($staffPwOk, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
} else {
    $staffInvalid = [
        'success' => false,
        'field' => 'action',
        'message' => $amessages['clinic_ajax_profile_invalid_action']
    ];
    echo json_encode($staffInvalid);
    exit;
}
exit;
