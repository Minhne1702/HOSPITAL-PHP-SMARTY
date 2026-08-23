<?php

/*************************************************************************
 * DeraCMS 4.0 Project
 * Company: Derasoft Co., Ltd
 * Coder: 
 * Last updated: Mon May 18 2026
 * Module Name / Class Name
 * -------------------------------------------------------------
 *************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_userinfo.class.php';

global $clinicUserInfo;
$clinicUserInfo->checkPermission('users', 'add');

$clinicStaffId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

adminClinicUsersAssignTabs($template, 2);

$resultCode = (int)$request->element('rcode');
if ($resultCode) {
    $template->assign('result_code', $resultCode);
}

if ($_POST && $request->element('doo') == 'submit') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }
    $validate = array(
        'invalid' => 0,
        'INPUT' => array()
    );
    $clinicUsers = new ClinicUsers();

    $email = strtolower(trim((string)$request->element('email')));
    $phone = trim((string)$request->element('phone'));
    $fullName = trim((string)$request->element('full_name'));
    $password = (string)$request->element('password');
    $confirmPassword = (string)$request->element('confirm_password');
    $role = adminClinicUsersNormalizeRoleCode($request->element('role'), CLINIC_ROLE_PATIENT);

    if ($fullName == '') {
        $validate['INPUT']['full_name'] = array('error' => 1, 'message' => $amessages['full_name_required']);
        $validate['invalid'] = 1;
    }

    if ($email == '') {
        $validate['INPUT']['email'] = array('error' => 1, 'message' => $amessages['email_required']);
        $validate['invalid'] = 1;
    }

    if ($password == '') {
        $validate['INPUT']['password'] = array('error' => 1, 'message' => $amessages['password_required']);
        $validate['invalid'] = 1;
    } elseif (strlen($password) < 6) {
        $validate['INPUT']['password'] = array('error' => 1, 'message' => $amessages['invalid_password']);
        $validate['invalid'] = 1;
    } elseif ($password !== $confirmPassword) {
        $validate['INPUT']['confirm_password'] = array('error' => 1, 'message' => $amessages['password_mismatch']);
        $validate['invalid'] = 1;
    }

    if (empty($validate['invalid']) && $clinicUsers->getByEmail($email)) {
        $validate['INPUT']['email'] = array('error' => 1, 'message' => $amessages['email_duplicated']);
        $validate['invalid'] = 1;
    }

    if (empty($validate['invalid']) && $phone !== '' && $clinicUsers->getByPhone($phone)) {
        $validate['INPUT']['phone'] = array('error' => 1, 'message' => $amessages['phone_duplicated']);
        $validate['invalid'] = 1;
    }

    if (empty($validate['invalid']) && $role === CLINIC_ROLE_ADMIN && !$clinicUserInfo->isClinicAdmin()) {
        clinicAdminRedirect('accessdenied');
    }

    if (!empty($validate['invalid'])) {
        $template->assign('error', $validate);
        $template->assign('error_message', $amessages['invalid_data']);
    } else {
        include_once(ROOT_PATH . 'classes/data/textfilter.class.php');
        $textFilter = new TextFilter();
        $slug = trim((string)$request->element('slug'));
        if ($slug === '') $slug = $fullName;
        $slug = $textFilter->urlize($slug, false, '-');
        if ($slug === '') $slug = 'user';
        $i = 0;
        $dup = 1;
        while ($dup) {
            $dup = (int)$clinicUsers->checkDuplicate($slug . ($i ? '-' . $i : ''), 'slug', '');
            if ($dup) $i++;
        }
        $slug .= $i ? '-' . $i : '';

        $createdBy = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
        $verifyToken = clinicAdminUsersGenerateVerifyToken();
        $verifyExpiredAt = date('Y-m-d H:i:s', strtotime('+24 hours'));

        $newInfo = new ClinicUserInfo(
            $role,
            $phone,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            $fullName,
            null,
            0,
            $createdBy,
            date('Y-m-d H:i:s'),
            $slug,
            0,
            '',
            '',
            '',
            $verifyToken,
            $verifyExpiredAt
        );

        $newId = $clinicUsers->addData($newInfo);

        if ($newId) {
            clinicAdminUsersSendVerificationEmail((int)$newId, $email, $fullName, $verifyToken);
            /*
             * Auto-fill permissions từ role defaults.
             * Ưu tiên DB (clinicPermissionGetRoleBaseDefinition),
             * fallback hardcoded defaults giống main.module.php.
             */
            $roleDefaults = clinicPermissionGetRoleBaseDefinition();
            $rolePerms = isset($roleDefaults[$role]) ? $roleDefaults[$role] : array();

            if (empty($rolePerms)) {
                $_hardcodedDefaults = array(
                    'doctor'       => array('dashboard', 'queue', 'appointments', 'patients', 'examination', 'prescriptions', 'reports', 'diseases', 'drugs', 'profile'),
                    'receptionist' => array('dashboard', 'checkin', 'queue', 'appointments', 'walk-in', 'patients', 'patient-new', 'doctors'),
                    'cashier'      => array('dashboard', 'billing', 'pending', 'history', 'advance', 'insurance', 'debt', 'reports'),
                    'pharmacist'   => array('dashboard', 'prescriptions', 'dispensing', 'inventory', 'stock-in', 'low-stock', 'expiring', 'drugs', 'drug-categories', 'reports'),
                );
                if (isset($_hardcodedDefaults[$role])) {
                    $actionsList = clinicPermissionGetActions();
                    $rolePerms = array();
                    foreach ($_hardcodedDefaults[$role] as $fk) {
                        $entry = array();
                        foreach ($actionsList as $act) {
                            $entry[$act] = 1;
                        }
                        $rolePerms[$fk] = $entry;
                    }
                }
            }

            if (!empty($rolePerms)) {
                $actionsList = clinicPermissionGetActions();
                $autoPermissions = array();
                foreach ($rolePerms as $featureKey => $def) {
                    if ($def === 1 || $def === '1') {
                        $entry = array();
                        foreach ($actionsList as $act) {
                            $entry[$act] = 1;
                        }
                        $autoPermissions[$featureKey] = $entry;
                    } elseif (is_array($def)) {
                        $autoPermissions[$featureKey] = $def;
                    }
                }
                if (!empty($autoPermissions)) {
                    $clinicUsers->mergeIntoUserSerializedProperties((int)$newId, array('permissions' => $autoPermissions));
                }
            }

            if ($role === 'doctor') {
                include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
                $clinicDoctors = new ClinicDoctors();
                $code = 'BS-' . str_pad($newId, 6, '0', STR_PAD_LEFT);
                $doctorFields = array(
                    'user_id'     => (int)$newId,
                    'doctor_code' => $code,
                    'full_name'   => $fullName,
                    'slug'        => $slug,
                    'is_active'   => 1,
                    'created_by'  => $createdBy,
                    'created_at'  => date('Y-m-d H:i:s'),
                );
                $clinicDoctors->addData($doctorFields);
            }

            if ($role === 'patient') {
                include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
                $clinicPatients = new ClinicPatients();
                $patientFields = array(
                    'user_id'    => (int)$newId,
                    'full_name'  => $fullName,
                    'phone'      => $phone,
                    'email'      => $email,
                    'birth_date' => null,
                    'slug'       => $slug,
                    'is_active'  => 1,
                    'created_by' => $createdBy,
                    'created_at' => date('Y-m-d H:i:s'),
                );
                $clinicPatients->addData($patientFields);
            }

            if (function_exists('clinicWriteAuditLog')) {
                clinicWriteAuditLog(
                    $clinicStaffId,
                    'create',
                    'user',
                    (int)$newId,
                    array(
                        'full_name' => $fullName,
                        'role' => $role,
                        'email' => $email
                    )
                );
            }

            header('Location: /admin/users/list?notice=add-success-verify');
            exit;
        }

        $template->assign('error_message', $amessages['save_error']);
    }
}

$template->assign('admin_clinic_action', 'add');
$templateFile = 'users.tpl.html';
