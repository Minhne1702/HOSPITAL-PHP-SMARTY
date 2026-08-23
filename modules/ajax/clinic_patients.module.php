<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

global $amessages;

include_once(ROOT_PATH.'includes/clinic_admin/functions.inc.php');
include_once(ROOT_PATH.'classes/dao/clinic_patients.class.php');

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    echo json_encode(['success' => false, 'message' => $amessages['ajax_login_required']]);
    exit;
}

$_roleP = isset($_SESSION['clinic_role']) ? strtolower((string)$_SESSION['clinic_role']) : 'guest';

global $clinicUserInfo;
$clinicUserInfo->checkPermission('patients', 'view');

$patientsDao = new ClinicPatients();

$clinicPatientsListUrl = (
    isset($_SESSION['template']) && (string)$_SESSION['template'] === 'clinic_admin'
) ? '/admin/patients' : '/patients';

// ── save_patient (create) ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_patient']) && (int)($_POST['id'] ?? 0) <= 0) {
    $allowedCreateRoles = ['admin', 'receptionist'];
    if (!in_array($_roleP, $allowedCreateRoles, true)) {
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_patient_no_create_permission']]);
        exit;
    }

    include_once(ROOT_PATH.'classes/dao/clinic_patientinfo.class.php');
    include_once(ROOT_PATH.'classes/dao/clinic_users.class.php');
    include_once(ROOT_PATH.'classes/dao/clinic_userinfo.class.php');

    $fullName      = trim((string)($_POST['full_name']       ?? ''));
    $phone         = trim((string)($_POST['phone']           ?? ''));
    $email         = strtolower(trim((string)($_POST['email'] ?? '')));
    $birthDate     = trim((string)($_POST['birth_date']      ?? ''));
    $gender        = trim((string)($_POST['gender']          ?? 'other'));
    $cccd          = trim((string)($_POST['cccd']            ?? ''));
    $bhytCode      = trim((string)($_POST['bhyt_code']       ?? ''));
    $address       = trim((string)($_POST['address']         ?? ''));
    $medHist       = trim((string)($_POST['medical_history'] ?? ''));
    $drugAllerg    = trim((string)($_POST['drug_allergies']  ?? ''));
    $passwordPlain = (string)($_POST['password'] ?? '');
    $confirmPlain  = (string)($_POST['confirm_password'] ?? '');

    $validationError = '';
    if ($fullName === '') {
        $validationError = $amessages['clinic_ajax_patient_empty_full_name'];
    } elseif (strlen($passwordPlain) < 6) {
        $validationError = $amessages['clinic_ajax_patient_password_short'];
    } elseif ($passwordPlain !== $confirmPlain) {
        $validationError = $amessages['clinic_ajax_patient_confirm_password_mismatch'];
    } else {
        $phoneOk = (bool)preg_match('/^0[0-9]{9}$/', $phone);
        $emailOk = ($email !== '' && (bool)filter_var($email, FILTER_VALIDATE_EMAIL));
        if ($phone !== '' && !$phoneOk) {
            $validationError = $amessages['clinic_ajax_patient_invalid_phone_format'];
        } elseif ($email !== '' && !$emailOk) {
            $validationError = $amessages['clinic_ajax_patient_invalid_email'];
        } elseif (!$phoneOk && !$emailOk) {
            $validationError = $amessages['clinic_ajax_patient_email_or_phone_required'];
        }
    }

    if ($validationError === '') {
        $clinicUsers = new ClinicUsers();
        if ($emailOk && $clinicUsers->getByEmail($email)) {
            $validationError = $amessages['clinic_ajax_patient_email_already_used'];
        } elseif ($phoneOk && $clinicUsers->getByPhone($phone)) {
            $validationError = $amessages['clinic_ajax_patient_phone_already_used'];
        }
    }

    if ($validationError !== '') {
        echo json_encode(['success' => false, 'message' => $validationError]);
        exit;
    }

    $passwordHash = password_hash($passwordPlain, PASSWORD_DEFAULT);
    $phoneForUser = $phoneOk ? $phone : null;
    $emailForUser = $emailOk ? $email : null;

    $newUser = new ClinicUserInfo(
        CLINIC_ROLE_PATIENT,
        $phoneForUser,
        $emailForUser,
        $passwordHash,
        $fullName,
        1,
        $clinicUserId,
        date('Y-m-d H:i:s')
    );

    $newUid = (int)$clinicUsers->addData($newUser);
    if ($newUid <= 0) {
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_patient_cannot_create_account']]);
        exit;
    }

    $obj = new ClinicPatientInfo(
        $newUid,
        $cccd,
        $fullName,
        $birthDate,
        $gender,
        $bhytCode,
        $phone,
        $email,
        $address,
        $medHist,
        $drugAllerg,
        1,
        $clinicUserId,
        date('Y-m-d H:i:s')
    );
    $newPid = $patientsDao->addData($obj);
    if (!$newPid) {
        @$clinicUsers->delete("`id` = '$newUid'");
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_patient_account_created_but_profile_failed']]);
        exit;
    }

    $patientCreateAudit = [
        'full_name' => $fullName,
        'phone'     => $phone,
        'cccd'      => $cccd,
        'clinic_user_id' => $newUid,
    ];
    clinicWriteAuditLog($clinicUserId, 'create', 'patient', $newPid, $patientCreateAudit);

    echo json_encode(['success' => true, 'message' => $amessages['ajax_create_success'], 'redirect' => $clinicPatientsListUrl . '?notice=add-success']);
    exit;
}

// ── save_patient (edit) ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_patient']) && (int)($_POST['id'] ?? 0) > 0) {
    $patientId = (int)$_POST['id'];

    $allowedEditRoles = ['admin', 'receptionist'];
    if (!in_array($_roleP, $allowedEditRoles, true)) {
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_patient_no_edit_permission']]);
        exit;
    }

    $pObj = $patientsDao->getObject($patientId);
    if (!$pObj) {
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_patient_not_found']]);
        exit;
    }

    $fullName   = trim((string)($_POST['full_name']       ?? ''));
    $phone      = trim((string)($_POST['phone']           ?? ''));
    $email      = strtolower(trim((string)($_POST['email'] ?? '')));
    $birthDate  = trim((string)($_POST['birth_date']      ?? ''));
    $gender     = trim((string)($_POST['gender']          ?? 'other'));
    $cccd       = trim((string)($_POST['cccd']            ?? ''));
    $bhytCode   = trim((string)($_POST['bhyt_code']       ?? ''));
    $address    = trim((string)($_POST['address']         ?? ''));
    $medHist    = trim((string)($_POST['medical_history'] ?? ''));
    $drugAllerg = trim((string)($_POST['drug_allergies']  ?? ''));

    if ($fullName === '') {
        echo json_encode(['success' => false, 'field' => 'full_name', 'message' => $amessages['ajax_empty_name']]);
        exit;
    }

    $cccdForDb = trim($cccd) === '' ? null : trim($cccd);
    $patientUpdateData = [
        'full_name' => $fullName, 'phone' => $phone, 'email' => $email,
        'birth_date' => $birthDate, 'gender' => $gender, 'cccd' => $cccdForDb,
        'bhyt_code' => $bhytCode, 'address' => $address,
        'medical_history' => $medHist, 'drug_allergies' => $drugAllerg,
    ];
    $patientsDao->update($patientUpdateData, "id = '$patientId'");
    $patientEditAudit = ['full_name' => $fullName, 'phone' => $phone];
    clinicWriteAuditLog($clinicUserId, 'update', 'patient', $patientId, $patientEditAudit);

    echo json_encode(['success' => true, 'message' => $amessages['clinic_ajax_patient_updated'], 'redirect' => $clinicPatientsListUrl . '?notice=edit-success']);
    exit;
}

// ── confirm_delete (soft delete) ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['confirm_delete'])) {
    if ($_roleP !== 'admin') {
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_patient_no_delete_permission']]);
        exit;
    }
    $patientId = (int)($_POST['id'] ?? 0);
    if ($patientId <= 0) {
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_patient_invalid_id']]);
        exit;
    }
    $pObj = $patientsDao->getObject($patientId);
    if (!$pObj) {
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_patient_not_found']]);
        exit;
    }
    $patientsDao->update(['is_active' => 0], "id = '$patientId'");
    $uid = (int)$pObj->getUserId();
    if ($uid > 0) {
        include_once(ROOT_PATH.'classes/dao/clinic_users.class.php');
        $usersDao = new ClinicUsers();
        $usersDao->update(['is_active' => 0], "id = '$uid'");
    }
    $patientDelAudit = ['full_name' => $pObj->getFullName()];
    clinicWriteAuditLog($clinicUserId, 'delete', 'patient', $patientId, $patientDelAudit);

    echo json_encode(['success' => true, 'message' => $amessages['ajax_delete_success'], 'redirect' => $clinicPatientsListUrl . '?notice=delete-success']);
    exit;
}

// ── confirm_clean (hard delete) ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['confirm_clean'])) {
    if ($_roleP !== 'admin') {
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_patient_no_clean_permission']]);
        exit;
    }
    $patientId = (int)($_POST['id'] ?? 0);
    if ($patientId <= 0) {
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_patient_invalid_id']]);
        exit;
    }
    $pObj = $patientsDao->getObject($patientId);
    if (!$pObj) {
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_patient_not_found']]);
        exit;
    }
    $ok = 0;
    try {
        include_once(ROOT_PATH.'classes/dao/clinic_appointments.class.php');
        include_once(ROOT_PATH.'classes/dao/clinic_medicalrecords.class.php');
        include_once(ROOT_PATH.'classes/dao/clinic_invoices.class.php');
        include_once(ROOT_PATH.'classes/dao/clinic_advances.class.php');
        include_once(ROOT_PATH.'classes/dao/clinic_queueentrys.class.php');
        include_once(ROOT_PATH.'classes/dao/clinic_bookingslotholds.class.php');
        include_once(ROOT_PATH.'classes/dao/clinic_users.class.php');
        include_once(ROOT_PATH.'classes/dao/clinic_usersessions.class.php');
        include_once(ROOT_PATH.'classes/dao/clinic_mfatokens.class.php');
        include_once(ROOT_PATH.'classes/dao/clinic_notifications.class.php');

        $pid = (int)$patientId;
        $uid = (int)$pObj->getUserId();

        (new ClinicMedicalRecords())->delete("`patient_id` = '$pid'");
        (new ClinicAppointments())->delete("`patient_id` = '$pid'");
        (new ClinicInvoices())->delete("`patient_id` = '$pid'");
        (new ClinicAdvances())->delete("`patient_id` = '$pid'");
        (new ClinicQueueEntrys())->delete("`patient_id` = '$pid'");
        (new ClinicBookingSlotHolds())->delete("`patient_id` = '$pid'");

        $okPatient = (int)$patientsDao->delete("`id` = '$pid'");
        $okUser = 1;
        if ($uid > 0) {
            (new ClinicUserSessions())->delete("`user_id` = '$uid'");
            (new ClinicMfaTokens())->delete("`user_id` = '$uid'");
            (new ClinicNotifications())->delete("`user_id` = '$uid'");
            $okUser = (int)(new ClinicUsers())->delete("`id` = '$uid'");
        }
        $ok = ($okPatient > 0 && $okUser > 0) ? 1 : 0;
    } catch (Throwable $e) {
        error_log('[patients clean] ' . $e->getMessage());
        $ok = 0;
    }

    if ($ok) {
        $patientCleanAudit = ['full_name' => $pObj->getFullName()];
        clinicWriteAuditLog($clinicUserId, 'clean', 'patient', $patientId, $patientCleanAudit);
        echo json_encode(['success' => true, 'message' => $amessages['clinic_ajax_patient_cleaned'], 'redirect' => $clinicPatientsListUrl . '?notice=clean-success']);
        exit;
    }
    echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_patient_cannot_clean']]);
    exit;
}

echo json_encode(['success' => false, 'message' => $amessages['ajax_invalid_request']]);
exit;