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

$clinicUserInfo->checkPermission('users', 'edit');

$clinicStaffId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

adminClinicUsersAssignTabs($template, 2);

$clinicUsers = new ClinicUsers();
$itemId = (int)$request->element('id');
$resultCode = (int)$request->element('rcode');
if ($resultCode) {
    $template->assign('result_code', $resultCode);
}

$item = $itemId > 0 ? $clinicUsers->getObject($itemId, 'id') : null;
if (!$item) {
    header('Location: ' . clinicEntityReturnUrl('users'));
    exit;
}

$template->assign('validItem', 1);

if ($item->isClinicAdmin() && !$clinicUserInfo->isClinicAdmin()) {
    clinicAdminRedirect('accessdenied');
}

if ($_POST && $request->element('doo') == 'submit') {
 
    // Verify CSRF token for state-changing operation
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $validate = array(
        'invalid' => 0,
        'INPUT' => array()
    );

    $email = strtolower(trim((string)$request->element('email')));
    $phone = trim((string)$request->element('phone'));
    $role = adminClinicUsersNormalizeRoleCode($request->element('role'), $item->getRole());
    $password = (string)$request->element('password');

    if ($email == '') {
        $validate['INPUT']['email'] = array('error' => 1, 'message' => $amessages['email_required']);
        $validate['invalid'] = 1;
    }

    if (trim((string)$request->element('full_name')) == '') {
        $validate['INPUT']['full_name'] = array('error' => 1, 'message' => $amessages['full_name_required']);
        $validate['invalid'] = 1;
    }

    if ($password !== '' && strlen($password) < 6) {
        $validate['INPUT']['password'] = array('error' => 1, 'message' => $amessages['invalid_password']);
        $validate['invalid'] = 1;
    }

    $duplicateEmail = $email !== '' ? $clinicUsers->getByEmail($email) : null;
    if (empty($validate['invalid']) && $duplicateEmail && (int)$duplicateEmail->getId() !== $itemId) {
        $validate['INPUT']['email'] = array('error' => 1, 'message' => $amessages['email_duplicated']);
        $validate['invalid'] = 1;
    }

    $duplicatePhone = $phone !== '' ? $clinicUsers->getByPhone($phone) : null;
    if (empty($validate['invalid']) && $duplicatePhone && (int)$duplicatePhone->getId() !== $itemId) {
        $validate['INPUT']['phone'] = array('error' => 1, 'message' => $amessages['phone_duplicated']);
        $validate['invalid'] = 1;
    }

    if (empty($validate['invalid']) && $role === CLINIC_ROLE_ADMIN && !$clinicUserInfo->isClinicAdmin()) {
        clinicAdminRedirect('accessdenied');
    }

    if (!empty($validate['invalid'])) {
        $template->assign('error', $validate);
    } else {
        $passwordHash = $password !== ''
            ? password_hash($password, PASSWORD_DEFAULT)
            : (string)$item->getPasswordHash();

        include_once(ROOT_PATH . 'classes/data/textfilter.class.php');
        $textFilter = new TextFilter();

        $slug = trim((string)$request->element('slug'));
        if ($slug === '') {
            $slug = trim((string)$request->element('full_name'));
        }

        $slug = $textFilter->urlize($slug, false, '-');

        if ($slug === '') {
            $slug = 'user';
        }

        $baseSlug = $slug;
        $i = 0;
        $dup = 1;

        while ($dup) {
            $checkSlug = $baseSlug . ($i ? '-' . $i : '');
            $dup = (int)$clinicUsers->checkDuplicate($checkSlug, 'slug', "`id` <> " . $itemId);

            if ($dup) {
                $i++;
            } else {
                $slug = $checkSlug;
            }
        }

        $fields = array(
            'role' => $role,
            'phone' => $phone,
            'email' => $email,
            'password_hash' => $passwordHash,
            'full_name' => trim((string)$request->element('full_name')),
            'is_active' => ((int)$request->element('is_active') === 0 ? 0 : 1),
            'slug' => $slug
        );

        if ($clinicUsers->update($fields, "`id` = '$itemId'")) {
            // Sync to clinic_doctors if this user is a doctor
            if ($role === CLINIC_ROLE_DOCTOR) {
                include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
                $clinicDoctors = new ClinicDoctors();
                $doctorObj = $clinicDoctors->getByUserId($itemId);
                if ($doctorObj && is_object($doctorObj)) {
                    $doctorFields = array(
                        'full_name' => $fields['full_name'],
                        'is_active' => $fields['is_active'],
                        'slug'      => $fields['slug'],
                    );
                    $clinicDoctors->updateData($doctorFields, (int)$doctorObj->getId());
                }
            }

            if (function_exists('clinicWriteAuditLog')) {
                clinicWriteAuditLog(
                    $clinicStaffId,
                    'update',
                    'user',
                    (int)$itemId,
                    array(
                        'full_name' => trim((string)$request->element('full_name')),
                        'role' => $role,
                        'email' => $email
                    )
                );
            }

            header('Location: /admin/users/edit?id=' . $itemId . '&rcode=7');
            exit;
        }

        $template->assign('error_message', $amessages['save_error']);
    }
}


$item = $clinicUsers->getObject($itemId, 'id');
$template->assign('item', $item);

$template->assign('admin_clinic_action', 'edit');
$templateFile = 'users.tpl.html';
?>
