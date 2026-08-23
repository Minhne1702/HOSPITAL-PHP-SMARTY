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
global $clinicUserInfo;
$clinicUserInfo->checkPermission('doctors', 'edit');

include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');

$doctorsDao = new ClinicDoctors();
$usersDao   = new ClinicUsers();
$itemId     = (int)$request->element('id');

$clinicStaffId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

$specRows = adminClinicLoadSpecialtyPickerRows(false);
$template->assign('specialties', $specRows);

# Load degree options
$degreeOptions = array();
$seenDegree    = array();
include_once(ROOT_PATH . 'classes/dao/clinic_doctordegrees.class.php');
if (class_exists('ClinicDoctorDegrees', false)) {
    try {
        $degreeDao  = new ClinicDoctorDegrees();
        $degreeObjs = $degreeDao->getObjects(1, '`is_active` = 1', array('name' => 'ASC'), 500);
        if ($degreeObjs && is_array($degreeObjs)) {
            foreach ($degreeObjs as $deg) {
                if (!is_object($deg) || !method_exists($deg, 'getName')) {
                    continue;
                }
                $degName = trim((string)$deg->getName());
                if ($degName === '' || isset($seenDegree[$degName])) {
                    continue;
                }
                $seenDegree[$degName] = true;
                $degreeOptions[] = array('value' => $degName, 'label' => $degName);
            }
        }
    } catch (Throwable $e) {
        error_log('[doctorsedit degree load] ' . $e->getMessage());
    }
}

$docObj = $itemId > 0 ? $doctorsDao->getObject($itemId) : null;
if (!$docObj) {
    header('Location: ' . clinicEntityReturnUrl('doctors'));
    exit;
}

$uid = (int)$docObj->getUserId();
$email = $phone = '';
if ($uid > 0) {
    $lu = $usersDao->getObject($uid);
    if ($lu) { $email = (string)$lu->getEmail(); $phone = (string)$lu->getPhone(); }
}

$degRaw = trim((string)$docObj->getDegree());
if ($degRaw === '') {
    $degRaw = trim((string)$docObj->getLicenseNumber());
}
if ($degRaw === '') {
    $degRaw = 'BS';
}
if ($degRaw !== '' && !isset($seenDegree[$degRaw])) {
    array_unshift($degreeOptions, array('value' => $degRaw, 'label' => $degRaw));
}
$template->assign('degree_options', $degreeOptions);

$specPick = adminClinicDoctorSpecialtyDisplayAndPickerId((string)$docObj->getSpecialty(), $specRows);

if ($_POST) {
    // Verify CSRF token for state-changing operation
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }
    $validate = validateData($request);
    if ($validate['invalid']) {
        $template->assign('error', $validate);
        $template->assign('item', array(
            'id'          => $itemId,
            'full_name'    => (string)$docObj->getFullName(),
            'specialty_id' => (int)$specPick['picker_id'],
            'email'        => $email,
            'phone'        => $phone,
            'degree'       => $degRaw,
            'experience_years' => 0,
            'gender'       => 'male',
            'bio'          => '',
            'slug'         => (string)$docObj->getSlug(),
            'is_active'    => (int)$docObj->getIsActive(),
        ));
        $template->assign('id', $itemId);
    } else {
        $fullName  = trim((string)$request->element('full_name'));
        $specialty = adminClinicSpecialtyNameFromPickerPost($request->element('specialty_id'));
        $newEmail  = strtolower(trim((string)$request->element('email')));
        $newPhone  = trim((string)$request->element('phone'));
        $newDegree = trim((string)$request->element('degree'));
        $password  = (string)$request->element('password');
        $isActive  = (int)$request->element('is_active');

        include_once(ROOT_PATH . 'classes/data/textfilter.class.php');
        $textFilter = new TextFilter();
        $slug = $textFilter->urlize(trim((string)$request->element('slug')), false, '-');
        if ($slug === '') {
            $slug = $textFilter->urlize($fullName, false, '-');
        }
        if ($slug === '') $slug = 'bac-si';
        $i = 0;
        $dup = 1;
        while ($dup) {
            $dup = (int)$doctorsDao->checkDuplicate($slug . ($i ? '-' . $i : ''), 'slug', "`id` <> '$itemId'");
            if ($dup) $i++;
        }
        $slug .= $i ? '-' . $i : '';

        $dup = $usersDao->getByEmail($newEmail);
        if ($dup && (int)$dup->getId() !== $uid) {
            $validate['INPUT']['email'] = array('error' => 1, 'message' => $amessages['email_duplicated']);
            $validate['invalid'] = 1;
            $template->assign('error', $validate);
        } else {
            if ($uid > 0) {
    $eu = $usersDao->getObject($uid);

            if ($eu) {
                $hash = $password !== '' ? password_hash($password, PASSWORD_DEFAULT) : (string)$eu->getPasswordHash();

                $userFields = array(
                    'role' => defined('CLINIC_ROLE_DOCTOR') ? CLINIC_ROLE_DOCTOR : 'doctor',
                    'phone' => $newPhone,
                    'email' => $newEmail,
                    'password_hash' => $hash,
                    'full_name' => $fullName,
                    'is_active' => (int)$isActive,
                    'created_by' => (int)$eu->getCreatedBy(),
                    'created_at' => (string)$eu->getCreatedAt(),
                    'slug' => $slug,
                    'properties' => serialize($eu->getProperties())
                );

                $usersDao->updateData($userFields, $uid);
            }
        }

            $doctorFields = array(
                'user_id' => (int)$uid,
                'clinic_id' => (int)$docObj->getClinicId(),
                'doctor_code' => (string)$docObj->getDoctorCode(),
                'full_name' => $fullName,
                'specialty' => $specialty,
                'degree' => $newDegree,
                'avatar' => (string)$docObj->getAvatar(),
                'bio' => (string)$docObj->getBio(),
                'slug' => $slug,
                'is_active' => (int)$isActive,
                'created_by' => (int)$docObj->getCreatedBy(),
                'created_at' => (string)$docObj->getCreatedAt()
            );

            if ($doctorsDao->updateData($doctorFields, $itemId)) {
                if (function_exists('clinicWriteAuditLog')) {
                    clinicWriteAuditLog($clinicStaffId, 'update', 'doctor', (int)$itemId,
                        array('full_name' => $fullName, 'specialty' => $specialty, 'email' => $newEmail));
                }
                header('Location: ' . clinicEntityReturnUrl('doctors', 'notice=edit-success'));
                exit;
            }
            $template->assign('error_message', $amessages['save_error']);
        }
    }
} else {
    $template->assign('item', array(
        'id'          => $itemId,
        'full_name'    => (string)$docObj->getFullName(),
        'specialty_id' => (int)$specPick['picker_id'],
        'email'        => $email,
        'phone'        => $phone,
        'degree'       => $degRaw,
        'experience_years' => 0,
        'gender'       => 'male',
        'bio'          => '',
        'slug'         => (string)$docObj->getSlug(),
        'is_active'    => (int)$docObj->getIsActive(),
    ));
    $template->assign('id', $itemId);
}

function validateData($request) {
    global $amessages;
    include_once(ROOT_PATH . 'classes/data/validate.class.php');
    $error = array();
    $validate = new Validate();
    $error['invalid'] = 0;
    $error['INPUT']['full_name'] = $validate->validString($request->element('full_name'), $amessages['full_name']);
    $error['INPUT']['specialty_id'] = $validate->validString($request->element('specialty_id'), $amessages['specialty']);
    $error['INPUT']['email'] = $validate->validEmail($request->element('email'), $amessages['email']);
    $error['INPUT']['phone'] = $validate->validNumber($request->element('phone'), $amessages['phone']);
    $error['INPUT']['degree'] = $validate->validString($request->element('degree'), $amessages['degree']);
    if ($request->element('password')) {
        $error['INPUT']['password'] = $validate->validPassword($request->element('password'), $amessages['password']);
    } else {
        $error['INPUT']['password'] = $validate->pasteString($request->element('password'));
    }
    $error['INPUT']['is_active'] = $validate->pasteString($request->element('is_active'));
    if ($error['INPUT']['full_name']['error'] || $error['INPUT']['specialty_id']['error'] || $error['INPUT']['email']['error'] || $error['INPUT']['degree']['error']) {
        $error['invalid'] = 1;
        return $error;
    }
    $error['invalid'] = 0;
    return $error;
}

$template->assign('admin_clinic_action', 'edit');
$templateFile = 'doctors.tpl.html';
