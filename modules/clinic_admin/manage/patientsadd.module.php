<?php

/*************************************************************************
 * DeraCMS 4.0 Project
 * Company: Derasoft Co., Ltd
 * Coder: 
 * Last updated: Mon May 18 2026
 * Patients Add
 * -------------------------------------------------------------
 *************************************************************************/

include_once ROOT_PATH.'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo, $amessages, $template, $request;
$clinicUserInfo->checkPermission('patients', 'add');

include_once(ROOT_PATH.'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_patientinfo.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_users.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_userinfo.class.php');
include_once(ROOT_PATH.'classes/data/textfilter.class.php');

$listUrl  = clinicEntityReturnUrl('patients', '', 'op=clinic_admin&act=patients&mod=list');
$cleanUrl = clinicEntityReturnUrl('patients', 'action=clean', 'op=clinic_admin&act=patients&mod=cleantrash');

# Top navigation
$topNav = [$amessages['dash_board'] => '/'.clinicAdminScript().'?op=dashboard',
           $amessages['manage_website'] => '/'.clinicAdminScript().'?op=manage',
           $amessages['manage_patients'] => $listUrl,
           $amessages['add_new'] => ''];
$template->assign('topNav', $topNav);

# Tabs
$listTabs = [$amessages['list_item'] => $listUrl,
             $amessages['add_new'] => '',
             $amessages['clean_trash'] => $cleanUrl];
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 2);

$clinicStaffId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

$template->assign('patients_base_url', clinicEntityReturnUrl('patients'));

# Result code
$result_code = $request->element('rcode');
if ($result_code) $template->assign('result_code', $result_code);

# Submitted form
if ($_POST) {
   
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }
    $validate = validateData($request);
    if ($validate['invalid']) {
        $template->assign('error', $validate);
        $template->assign('error_message', $amessages['invalid_data'] ?? 'Vui lòng kiểm tra lại các trường bắt buộc.');
    } else {
        $dao         = new ClinicPatients();
        $clinicUsers = new ClinicUsers();
        $full        = trim((string)$request->element('full_name'));
        $email       = strtolower(trim((string)$request->element('email')));
        $phone       = trim((string)$request->element('phone'));
        $bday        = trim((string)($request->element('birthday') ?: $request->element('birth_date')));
        if ($bday === '') $bday = null;
        $gender      = strtolower(trim((string)$request->element('gender')));
        $cccd        = trim((string)$request->element('cccd'));
        $addr        = trim((string)$request->element('address'));
        $bhyt        = trim((string)$request->element('bhyt_code'));
        $hist        = trim((string)$request->element('medical_history'));
        $drugAllerg  = trim((string)$request->element('drug_allergies'));
        $active      = (int)$request->element('is_active');
        $passwordPlain = (string)$request->element('password');

        $phoneOk = (bool)preg_match('/^0[0-9]{9}$/', $phone);
        $emailOk = ($email !== '' && (bool)filter_var($email, FILTER_VALIDATE_EMAIL));

        if ($emailOk && $clinicUsers->getByEmail($email)) {
            $validate['INPUT']['email'] = ['error' => 1, 'message' => $amessages['email_duplicated']];
            $validate['invalid'] = 1;
            $template->assign('error', $validate);
            $template->assign('error_message', $amessages['email_duplicated']);
        } elseif ($phoneOk && $clinicUsers->getByPhone($phone)) {
            $validate['INPUT']['phone'] = ['error' => 1, 'message' => $amessages['phone_duplicated']];
            $validate['invalid'] = 1;
            $template->assign('error', $validate);
            $template->assign('error_message', $amessages['phone_duplicated']);
        } elseif ($clinicStaffId <= 0) {
            $template->assign('error_message', $amessages['invalid_session']);
        } elseif (!$validate['invalid']) {
            $passwordHash = password_hash($passwordPlain, PASSWORD_DEFAULT);
            $phoneForUser = $phoneOk ? $phone : null;
            $emailForUser = $emailOk ? $email : null;

            $newUser = new ClinicUserInfo(
                CLINIC_ROLE_PATIENT,
                $phoneForUser,
                $emailForUser,
                $passwordHash,
                $full,
                $bday,
                1,
                $clinicStaffId,
                date('Y-m-d H:i:s')
            );

            $newUid = (int)$clinicUsers->addData($newUser);
            if ($newUid <= 0) {
                $template->assign('error_message', $amessages['save_error']);
            } else {
                $textFilter = new TextFilter();
                $slugInput = trim((string)$request->element('slug'));
                if ($slugInput === '') $slugInput = $full;
                $slug = $textFilter->urlize($slugInput, false, '-');
                if ($slug === '') $slug = 'item';
                $i = 0; $dup = 1;
                while ($dup) {
                    $test = $slug.($i ? '-'.$i : '');
                    $dup = $dao->checkDuplicate($test, 'slug');
                    if ($dup) $i++;
                }
                $slug .= $i ? '-'.$i : '';

                $info = new ClinicPatientInfo($newUid, $cccd, $full, $bday, $gender, $bhyt, $phone, $email, $addr, $hist, $drugAllerg, $active, $clinicStaffId, date('Y-m-d H:i:s'), $slug);
                $newPid = $dao->addData($info);
                if (!$newPid) {
                    $clinicUsers->delete("`id` = '$newUid'");
                    $template->assign('error_message', $amessages['save_error']);
                } else {
                    if (function_exists('clinicWriteAuditLog')) {
                        clinicWriteAuditLog($clinicStaffId, 'create', 'patient', (int)$newPid, ['full_name' => $full, 'phone' => $phone, 'cccd' => $cccd, 'clinic_user_id' => $newUid]);
                    }
                    header('Location: ' . clinicEntityReturnUrl('patients', 'notice=add-success'));
                    exit;
                }
            }
        }
    }
}

function validateData($request) {
    global $amessages;
    include_once(ROOT_PATH.'classes/data/validate.class.php');
    $error = [];
    $validate = new Validate();
    $error['invalid'] = 0;
    $error['INPUT']['full_name'] = $validate->validString($request->element('full_name'), $amessages['full_name']);
    $error['INPUT']['email'] = $validate->validEmail($request->element('email'), $amessages['email']);
    $error['INPUT']['phone'] = $validate->validNumber($request->element('phone'), $amessages['phone']);
    $error['INPUT']['birthday'] = $validate->validDatetime($request->element('birthday') ?: $request->element('birth_date'), $amessages['birthday']);
    $error['INPUT']['gender'] = $validate->validString($request->element('gender'), $amessages['gender']);
    $error['INPUT']['cccd'] = $validate->validString($request->element('cccd'), $amessages['cccd']);
    $error['INPUT']['address'] = $validate->validString($request->element('address'), $amessages['address']);
    $error['INPUT']['bhyt_code'] = $validate->validString($request->element('bhyt_code'), $amessages['bhyt_code']);
    $error['INPUT']['medical_history'] = $validate->pasteString($request->element('medical_history'));
    $error['INPUT']['drug_allergies'] = $validate->pasteString($request->element('drug_allergies'));
    $error['INPUT']['is_active'] = $validate->pasteString($request->element('is_active'));
    $error['INPUT']['password'] = $validate->pasteString($request->element('password'), $amessages['password']);
    $password = trim((string)$request->element('password'));
    if ($password === '') {
        $error['INPUT']['password'] = array('value' => $password, 'error' => 1, 'message' => $amessages['please_enter_password'] ?? 'Vui lòng nhập mật khẩu.');
    } elseif (strlen($password) < 6) {
        $error['INPUT']['password'] = array('value' => $password, 'error' => 1, 'message' => $amessages['password_min_length'] ?? 'Mật khẩu phải có ít nhất 6 ký tự.');
    }
    $error['INPUT']['confirm_password'] = $validate->validTestPass($request->element('password'), $request->element('confirm_password'), $amessages['confirm_password']);
    if ($error['INPUT']['full_name']['error'] || $error['INPUT']['password']['error'] || $error['INPUT']['confirm_password']['error']) {
        $error['invalid'] = 1;
        return $error;
    }
    $error['invalid'] = 0;
    return $error;
}

$template->assign('admin_clinic_action', 'add');
$templateFile = 'patients.tpl.html';
