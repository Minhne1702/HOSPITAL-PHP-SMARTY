<?php
/*************************************************************************
Patients Edit
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd                                  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo, $amessages, $template, $request;
$clinicUserInfo->checkPermission('patients', 'edit');

$listUrl  = clinicEntityReturnUrl('patients', '', 'op=clinic_admin&act=patients&mod=list');
$cleanUrl = clinicEntityReturnUrl('patients', 'action=clean', 'op=clinic_admin&act=patients&mod=cleantrash');

# Top navigation
$topNav = array($amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
                $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
                $amessages['manage_patients'] => $listUrl,
                $amessages['edit_item'] => '');
$template->assign('topNav', $topNav);

# Tabs
$listTabs = array($amessages['list_item'] => $listUrl,
                $amessages['edit_item'] => '',
                $amessages['clean_trash'] => $cleanUrl);
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 2);

include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');

$patientsDao = new ClinicPatients();
$itemId = (int)$request->element('id');

$template->assign('patients_base_url', clinicEntityReturnUrl('patients'));
$patientObj = $itemId > 0 ? $patientsDao->getObject($itemId) : null;

if (!$patientObj) {
    header('Location: ' . clinicEntityReturnUrl('patients'));
    exit;
}

$clinicStaffId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

if ($_POST) {
    // Verify CSRF token for state-changing operation
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }
    $validate = validateData($request);
    if ($validate['invalid']) {
        $template->assign('error', $validate);
        $template->assign('item', patientToArray($patientObj, $itemId));
        $template->assign('id', $itemId);
    } else {
        $fullName       = trim((string)$request->element('full_name'));
        $email          = strtolower(trim((string)$request->element('email')));
        $phone          = trim((string)$request->element('phone'));
        $birthday       = trim((string)$request->element('birth_date'));
        if ($birthday === '') $birthday = (string)$patientObj->getBirthDate();
        $gender         = strtolower(trim((string)$request->element('gender')));
        $cccd           = trim((string)$request->element('cccd'));
        $address        = trim((string)$request->element('address'));
        $bhytCode       = trim((string)$request->element('bhyt_code'));
        $medicalHistory = trim((string)$request->element('medical_history'));
        $isActive       = (int)$request->element('is_active');

        include_once(ROOT_PATH . 'classes/data/textfilter.class.php');
        $textFilter = new TextFilter();
        $slugInput = trim((string)$request->element('slug'));
        if ($slugInput === '') { $slugInput = $fullName; }
        $slug = $textFilter->urlize($slugInput, false, '-');
        if ($slug === '') $slug = 'item';
        $i = 0; $dup = 1;
        while ($dup) {
            $test = $slug . ($i ? '-' . $i : '');
            $dup = $patientsDao->checkDuplicate($test, 'slug', "`id` <> '$itemId'");
            if ($dup) $i++;
        }
        $slug .= $i ? '-' . $i : '';

        include_once(ROOT_PATH . 'classes/dao/clinic_patientinfo.class.php');
        $updatedPatient = new ClinicPatientInfo(
            (int)$patientObj->getUserId(), $cccd, $fullName, $birthday, $gender, $bhytCode,
            $phone, $email, $address, $medicalHistory, (string)$patientObj->getDrugAllergies(),
            $isActive, (int)$patientObj->getCreatedBy(), (string)$patientObj->getCreatedAt(), $slug, $itemId
        );
        if ($patientsDao->updateData($updatedPatient, $itemId)) {
            if (function_exists('clinicWriteAuditLog')) {
                clinicWriteAuditLog($clinicStaffId, 'update', 'patient', (int)$itemId,
                    array('full_name' => $fullName, 'phone' => $phone, 'cccd' => $cccd));
            }
            header('Location: ' . clinicEntityReturnUrl('patients', 'notice=edit-success'));
            exit;
        }
        $template->assign('error_message', $amessages['save_error']);
    }
} else {
    $template->assign('item', patientToArray($patientObj, $itemId));
    $template->assign('id', $itemId);
}

function validateData($request) {
    global $amessages;
    include_once(ROOT_PATH . 'classes/data/validate.class.php');
    $error = array();
    $validate = new Validate();
    $error['invalid'] = 0;
    $error['INPUT']['full_name'] = $validate->validString($request->element('full_name'), $amessages['full_name']);
    $error['INPUT']['email'] = $validate->validEmail($request->element('email'), $amessages['email']);
    $error['INPUT']['phone'] = $validate->validNumber($request->element('phone'), $amessages['phone']);
    $error['INPUT']['birthday'] = $validate->validDatetime($request->element('birthday'), $amessages['birthday']);
    $error['INPUT']['gender'] = $validate->validString($request->element('gender'), $amessages['gender']);
    $error['INPUT']['cccd'] = $validate->validString($request->element('cccd'), $amessages['cccd']);
    $error['INPUT']['address'] = $validate->validString($request->element('address'), $amessages['address']);
    $error['INPUT']['bhyt_code'] = $validate->validString($request->element('bhyt_code'), $amessages['bhyt_code']);
    $error['INPUT']['medical_history'] = $validate->pasteString($request->element('medical_history'));
    $error['INPUT']['is_active'] = $validate->pasteString($request->element('is_active'));
    if ($error['INPUT']['full_name']['error'] || $error['INPUT']['email']['error'] || $error['INPUT']['phone']['error']) {
        $error['invalid'] = 1;
        return $error;
    }
    $error['invalid'] = 0;
    return $error;
}

function patientToArray($obj, $id) {
    if (!$obj || !is_object($obj)) return array();
    $genderRaw = strtolower(trim((string)$obj->getGender()));
    $gender = 'other';
    if (in_array($genderRaw, array('m', 'male', 'nam'), true)) $gender = 'male';
    elseif (in_array($genderRaw, array('f', 'female', 'nu', 'nữ'), true)) $gender = 'female';
    return array(
        'id'       => $id,
        'full_name' => trim((string)$obj->getFullName()),
        'email'     => trim((string)$obj->getEmail()),
        'phone'     => trim((string)$obj->getPhone()),
        'birth_date'=> trim((string)$obj->getBirthDate()),
        'gender'    => $gender,
        'cccd'      => trim((string)$obj->getCccd()),
        'address'   => trim((string)$obj->getAddress()),
        'bhyt_code' => trim((string)$obj->getBhytCode()),
        'medical_history' => trim((string)$obj->getMedicalHistory()),
        'drug_allergies'  => trim((string)$obj->getDrugAllergies()),
        'is_active' => (int)$obj->getIsActive(),
    );
}

$template->assign('admin_clinic_action', 'edit');
$templateFile = 'patients.tpl.html';
