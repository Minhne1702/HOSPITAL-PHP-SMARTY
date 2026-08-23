<?php
/*************************************************************************
Patients Delete - Soft delete
----------------------------------------------------------------
DeraCMS 4.0 Project
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';

global $clinicUserInfo, $template, $request;

$clinicUserInfo->checkPermission('patients', 'delete');

$patientsDao = new ClinicPatients();
$usersDao    = new ClinicUsers();

$clinicStaffId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

$template->assign('patients_base_url', clinicEntityReturnUrl('patients'));

$itemId = (int)$request->element('id');

if ($itemId <= 0) {
    header('Location: ' . clinicEntityReturnUrl('patients', 'status=active&notice=delete-fail'));
    exit;
}

$patientObj = $patientsDao->getObject($itemId);

if (!$patientObj || !is_object($patientObj)) {
    header('Location: ' . clinicEntityReturnUrl('patients', 'status=active&notice=delete-fail'));
    exit;
}

$uid = (int)$patientObj->getUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $confirmDelete = (int)$request->element('confirm_delete');

    if ($confirmDelete === 1) {
        if (method_exists($patientsDao, 'updateData')) {
            $okPatient = $patientsDao->updateData(array(
                'is_active' => 0
            ), $itemId);
        } else {
            $okPatient = $patientsDao->changeStatus($itemId, 0);
        }

        if ($uid > 0) {
            if (method_exists($usersDao, 'updateData')) {
                $usersDao->updateData(array(
                    'is_active' => 0
                ), $uid);
            } else {
                $usersDao->changeStatus($uid, 0);
            }
        }

        if ($okPatient) {
            if (function_exists('clinicWriteAuditLog')) {
                clinicWriteAuditLog($clinicStaffId, 'delete', 'patient', $itemId, array(
                    'full_name' => (string)$patientObj->getFullName(),
                    'user_id'   => $uid
                ));
            }

            header('Location: ' . clinicEntityReturnUrl('patients', 'status=active&notice=delete-success'));
            exit;
        }
    }

    header('Location: ' . clinicEntityReturnUrl('patients', 'status=active&notice=delete-fail'));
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
    'id'        => $itemId,
    'full_name' => (string)$patientObj->getFullName(),
    'email'     => $email,
    'user_id'   => $uid
));

$template->assign('admin_clinic_action', 'delete');

$templateFile = 'patients.tpl.html';