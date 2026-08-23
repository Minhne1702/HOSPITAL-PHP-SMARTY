<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

global $amessages;

include_once(ROOT_PATH.'includes/clinic_admin/functions.inc.php');
include_once(ROOT_PATH.'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_users.class.php');

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    echo json_encode(['success' => false, 'message' => $amessages['ajax_login_required']]);
    exit;
}

$_clinicRole = isset($_SESSION['clinic_role']) ? strtolower((string)$_SESSION['clinic_role']) : CLINIC_ROLE_GUEST;
if ($_clinicRole !== CLINIC_ROLE_ADMIN) {
    echo json_encode(['success' => false, 'message' => $amessages['ajax_no_permission']]);
    exit;
}

global $clinicUserInfo;
$clinicUserInfo->checkPermission('doctors', 'view');

$doctorsDao = new ClinicDoctors();
$usersDao   = new ClinicUsers();
$adminDoctorsPath = (!empty($_SESSION['template']) && (string)$_SESSION['template'] === 'clinic_admin') ? '/admin/doctors' : '/doctors';

// ── save_degree ─────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_degree'])) {
    include_once(ROOT_PATH.'classes/dao/clinic_doctordegrees.class.php');
    include_once(ROOT_PATH.'classes/dao/clinic_doctordegreeinfo.class.php');
    if (!class_exists('ClinicDoctorDegrees', false) || !class_exists('ClinicDoctorDegreeInfo', false)) {
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_doctor_missing_degree_class']]);
        exit;
    }
    $degreeDao = new ClinicDoctorDegrees();
    $editId = (int)($_POST['edit_degree_id'] ?? 0);
    $name = trim((string)($_POST['degree_name'] ?? ''));
    $nameEn = trim((string)($_POST['degree_name_en'] ?? ''));
    $isActive = (int)($_POST['is_active'] ?? 1);
    if ($name === '') {
        echo json_encode(['success' => false, 'field' => 'degree_name', 'message' => $amessages['ajax_empty_name']]);
        exit;
    }
    $exists = $degreeDao->getByName($name);
    $existsId = ($exists && is_object($exists)) ? (int)$exists->getId() : 0;
    if ($existsId > 0 && $existsId !== $editId) {
        echo json_encode(['success' => false, 'field' => 'degree_name', 'message' => $amessages['clinic_ajax_doctor_degree_name_exists']]);
        exit;
    }
    if ($editId > 0) {
        $degreeUpdateData = ['name' => $name, 'name_en' => $nameEn, 'is_active' => $isActive, 'updated_at' => date('Y-m-d H:i:s')];
        $ok = $degreeDao->update($degreeUpdateData, "`id` = '" . $editId . "'");
        if ($ok) {
            $degreeEditAudit = ['name' => $name];
            clinicWriteAuditLog($clinicUserId, 'update', 'doctor_degree', $editId, $degreeEditAudit);
            echo json_encode(['success' => true, 'message' => $amessages['ajax_update_success'], 'redirect' => $adminDoctorsPath . '?action=degrees&notice=degree-edit-success']);
            exit;
        }
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_doctor_degree_update_failed']]);
        exit;
    } else {
        $newObj = new ClinicDoctorDegreeInfo($name, 'info', $isActive, date('Y-m-d H:i:s'), date('Y-m-d H:i:s'));
        $newObj->name_en = $nameEn;
        if ($degreeDao->addData($newObj)) {
            $degreeAddAudit = ['name' => $name];
            clinicWriteAuditLog($clinicUserId, 'create', 'doctor_degree', 0, $degreeAddAudit);
            echo json_encode(['success' => true, 'message' => $amessages['ajax_create_success'], 'redirect' => $adminDoctorsPath . '?action=degrees&notice=degree-add-success']);
            exit;
        }
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_doctor_degree_create_failed']]);
        exit;
    }
}

// ── save_doctor (create / edit) ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_doctor'])) {
    $fullName  = trim((string)($_POST['full_name'] ?? ''));
    $specialty = adminClinicSpecialtyNameFromPickerPost($_POST['specialty_id'] ?? '');
    $email     = strtolower(trim((string)($_POST['email'] ?? '')));
    $phone     = trim((string)($_POST['phone'] ?? ''));
    $degree    = trim((string)($_POST['degree'] ?? ''));
    $password  = (string)($_POST['password'] ?? '');
    $isActive  = (int)($_POST['is_active'] ?? 1);
    $doctorId  = (int)($_POST['id'] ?? 0);

    $isEdit = ($doctorId > 0);

    if ($fullName === '' || $email === '') {
        $errField = ($fullName === '' ? 'full_name' : 'email');
        echo json_encode(['success' => false, 'field' => $errField, 'message' => $amessages['ajax_empty_name']]);
        exit;
    }
    if (!$isEdit && $password === '') {
        echo json_encode(['success' => false, 'field' => 'password', 'message' => $amessages['ajax_login_no_password']]);
        exit;
    }

    if ($isEdit) {
        $doctorObj = $doctorsDao->getObject($doctorId);
        if (!$doctorObj) {
            echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_doctor_not_found']]);
            exit;
        }
        $existingUser = $usersDao->getByEmail($email);
        if ($existingUser && (int)$existingUser->getId() !== (int)$doctorObj->getUserId()) {
            echo json_encode(['success' => false, 'field' => 'email', 'message' => $amessages['clinic_ajax_doctor_email_taken']]);
            exit;
        }
        $existingPhone = null;
        if ($phone !== '') {
            $existingPhone = $usersDao->getByPhone($phone);
        }
        if ($existingPhone && (int)$existingPhone->getId() !== (int)$doctorObj->getUserId()) {
            echo json_encode(['success' => false, 'field' => 'phone', 'message' => $amessages['clinic_ajax_doctor_phone_taken']]);
            exit;
        }
        $userObj = $usersDao->getObject((int)$doctorObj->getUserId());
        try {
            if ($userObj) {
                $userUpdateData = ['full_name' => $fullName, 'email' => $email, 'phone' => $phone, 'is_active' => $isActive];
                if ($password !== '') {
                    $userUpdateData['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                }
                $usersDao->update($userUpdateData, "id = '" . (int)$doctorObj->getUserId() . "'");
            }
            $doctorUpdateData = [
                'full_name' => $fullName, 'specialty' => $specialty, 'degree' => $degree,
                'license_number' => $degree, 'is_active' => $isActive,
            ];
            $doctorsDao->update($doctorUpdateData, "id = '$doctorId'");
            $doctorEditAudit = ['full_name' => $fullName, 'specialty' => $specialty];
            clinicWriteAuditLog($clinicUserId, 'update', 'doctor', $doctorId, $doctorEditAudit);
            echo json_encode(['success' => true, 'message' => $amessages['clinic_ajax_doctor_updated'], 'redirect' => $adminDoctorsPath . '?notice=edit-success']);
            exit;
        } catch (Throwable $e) {
            $msg = strtolower((string)$e->getMessage());
            if (strpos($msg, 'uniq_phone') !== false || strpos($msg, 'duplicate entry') !== false) {
                echo json_encode(['success' => false, 'field' => 'phone', 'message' => $amessages['clinic_ajax_doctor_phone_exists_in_system']]);
            } else {
                echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_doctor_update_failed']]);
            }
            error_log('[doctors edit] ' . $e->getMessage());
exit;
        }
    }

    // Create
    if ($usersDao->getByEmail($email)) {
        echo json_encode(['success' => false, 'field' => 'email', 'message' => $amessages['clinic_ajax_doctor_email_taken']]);
        exit;
    }
    if ($phone !== '' && $usersDao->getByPhone($phone)) {
        echo json_encode(['success' => false, 'field' => 'phone', 'message' => $amessages['clinic_ajax_doctor_phone_taken']]);
        exit;
    }
    include_once(ROOT_PATH.'classes/dao/clinic_userinfo.class.php');
    include_once(ROOT_PATH.'classes/dao/clinic_doctorinfo.class.php');
    try {
        $hash  = password_hash($password, PASSWORD_DEFAULT);
        $uInfo = new ClinicUserInfo(CLINIC_ROLE_DOCTOR, $phone, $email, $hash, $fullName, $isActive, 0, date('Y-m-d H:i:s'));
        $newId = $usersDao->addData($uInfo);
        if ($newId) {
            $code  = 'BS-' . str_pad($newId, 6, '0', STR_PAD_LEFT);
            $dInfo = new ClinicDoctorInfo($newId, 0, $code, $fullName, $specialty, $degree, $isActive, 0, date('Y-m-d H:i:s'), 0, $degree, '', '');
            if ($doctorsDao->addData($dInfo)) {
                $doctorCreateAudit = ['full_name' => $fullName, 'specialty' => $specialty, 'email' => $email];
                clinicWriteAuditLog($clinicUserId, 'create', 'doctor', (int)$newId, $doctorCreateAudit);
                echo json_encode(['success' => true, 'message' => $amessages['ajax_create_success'], 'redirect' => $adminDoctorsPath . '?notice=add-success']);
                exit;
            }
        }
    } catch (Throwable $e) {
        $msg = strtolower((string)$e->getMessage());
        if (strpos($msg, 'uniq_phone') !== false || strpos($msg, 'duplicate entry') !== false) {
            echo json_encode(['success' => false, 'field' => 'phone', 'message' => $amessages['clinic_ajax_doctor_phone_exists_in_system']]);
        } else {
            echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_doctor_create_failed_temp']]);
        }
        error_log('[doctors create] ' . $e->getMessage());
exit;
    }
    echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_doctor_create_failed']]);
    exit;
}

// ── confirm_delete (soft delete) ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['confirm_delete'])) {
    $doctorId = (int)($_POST['id'] ?? 0);
    if ($doctorId <= 0) {
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_doctor_invalid_id']]);
        exit;
    }
    $doctorObj = $doctorsDao->getObject($doctorId);
    if (!$doctorObj) {
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_doctor_not_found']]);
        exit;
    }
    $uid = (int)$doctorObj->getUserId();
    $doctorsDao->update(['is_active' => 0], "id = '$doctorId'");
    if ($uid > 0) {
        $usersDao->update(['is_active' => 0], "id = '" . $uid . "'");
    }
    $doctorDelAudit = ['full_name' => $doctorObj->getFullName()];
    clinicWriteAuditLog($clinicUserId, 'delete', 'doctor', $doctorId, $doctorDelAudit);
    echo json_encode(['success' => true, 'message' => $amessages['ajax_delete_success'], 'redirect' => $adminDoctorsPath . '?notice=delete-success']);
    exit;
}

// ── confirm_clean (hard delete) ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['confirm_clean'])) {
    $doctorId = (int)($_POST['id'] ?? 0);
    if ($doctorId <= 0) {
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_doctor_invalid_id']]);
        exit;
    }
    $doctorObj = $doctorsDao->getObject($doctorId);
    if (!$doctorObj) {
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_doctor_not_found']]);
        exit;
    }
    $uid = (int)$doctorObj->getUserId();
    $ok = 0;
    try {
        include_once(ROOT_PATH.'classes/dao/clinic_usersessions.class.php');
        include_once(ROOT_PATH.'classes/dao/clinic_mfatokens.class.php');
        include_once(ROOT_PATH.'classes/dao/clinic_notifications.class.php');
        if ($uid > 0) {
            (new ClinicUserSessions())->delete("`user_id` = '" . $uid . "'");
            (new ClinicMfaTokens())->delete("`user_id` = '" . $uid . "'");
            (new ClinicNotifications())->delete("`user_id` = '" . $uid . "'");
        }
        $okDoctor = (int)$doctorsDao->delete("`id` = '" . $doctorId . "'");
        $okUser = 1;
        if ($uid > 0) {
            $okUser = (int)$usersDao->delete("`id` = '" . $uid . "'");
        }
        $ok = ($okDoctor > 0 && $okUser > 0) ? 1 : 0;
    } catch (Throwable $e) {
        $ok = 0;
    }
    if ($ok) {
        $doctorCleanAudit = ['full_name' => $doctorObj->getFullName()];
        clinicWriteAuditLog($clinicUserId, 'clean', 'doctor', $doctorId, $doctorCleanAudit);
        echo json_encode(['success' => true, 'message' => $amessages['clinic_ajax_doctor_cleaned'], 'redirect' => $adminDoctorsPath . '?notice=clean-success']);
        exit;
    }
    echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_doctor_cannot_clean']]);
    exit;
}

echo json_encode(['success' => false, 'message' => $amessages['ajax_invalid_request']]);
exit;