<?php
/*************************************************************************
Doctors Delete - Soft delete
----------------------------------------------------------------
DeraCMS 4.0 Project
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';

global $clinicUserInfo, $amessages;

$clinicUserInfo->checkPermission('doctors', 'delete');

$doctorsDao = new ClinicDoctors();
$usersDao   = new ClinicUsers();

$clinicStaffId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$itemId = (int)$request->element('id');

if ($itemId <= 0) {
    header('Location: ' . clinicEntityReturnUrl('doctors', 'notice=delete-fail'));
    exit;
}

$docObj = $doctorsDao->getObject($itemId);

if (!$docObj || !is_object($docObj)) {
    header('Location: ' . clinicEntityReturnUrl('doctors', 'notice=delete-fail'));
    exit;
}

$uid = (int)$docObj->getUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $confirmDelete = (int)$request->element('confirm_delete');

    if ($confirmDelete === 1) {
        $okDoctor = $doctorsDao->changeStatus($itemId, 0);

        if ($uid > 0) {
            $usersDao->changeStatus($uid, 0);
        }

        if ($okDoctor) {
            if (function_exists('clinicWriteAuditLog')) {
                clinicWriteAuditLog($clinicStaffId, 'delete', 'doctor', $itemId, array(
                    'full_name' => (string)$docObj->getFullName(),
                    'user_id'   => $uid
                ));
            }

            header('Location: ' . clinicEntityReturnUrl('doctors', 'notice=delete-success'));
            exit;
        }
    }

    header('Location: ' . clinicEntityReturnUrl('doctors', 'notice=delete-fail'));
    exit;
}

$email = '';

if ($uid > 0) {
    $userObj = $usersDao->getObject($uid);

    if ($userObj && is_object($userObj)) {
        $email = (string)$userObj->getEmail();
    }
}

$template->assign('id', $itemId);
$template->assign('item', array(
    'id'       => $itemId,
    'full_name' => (string)$docObj->getFullName(),
    'email'     => $email,
    'user_id'   => $uid
));
$template->assign('admin_clinic_action', 'delete');

$templateFile = 'doctors.tpl.html';