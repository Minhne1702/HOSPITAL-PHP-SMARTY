<?php

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';

global $clinicUserInfo;
$clinicUserInfo->checkPermission('users', 'delete');

adminClinicUsersAssignTabs($template, 1);

$clinicUsers = new ClinicUsers();
$clinicDoctors = new ClinicDoctors();
$itemId = (int)$request->element('id');
$item = $itemId > 0 ? $clinicUsers->getObject($itemId, 'id') : null;

if (!$item) {
    header('Location: /admin/users/list?notice=delete-fail');
    exit;
}

if ($_POST) {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $confirmed = (int)$request->element('confirm_delete') === 1;
    if ($confirmed && $clinicUsers->changeStatus($itemId, 0)) {
        $userRole = strtolower($item->getRole());
        if ($userRole === 'doctor') {
            $doctorObj = $clinicDoctors->getByUserId($itemId);
            if ($doctorObj && is_object($doctorObj)) {
                $clinicDoctors->changeStatus((int)$doctorObj->getId(), 0);
            }
        }
        if ($userRole === 'patient') {
            include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
            $clinicPatients = new ClinicPatients();
            $patientObj = $clinicPatients->getObject($itemId, 'user_id');
            if ($patientObj && is_object($patientObj)) {
                $clinicPatients->changeStatus((int)$patientObj->getId(), 0);
            }
        }

        if (function_exists('clinicWriteAuditLog')) {
            $staffId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
            clinicWriteAuditLog($staffId, 'delete', 'user', $itemId, array(
                'full_name' => (string)$item->getFullName(),
                'email' => (string)$item->getEmail(),
            ));
        }
        header('Location: /admin/users/list?notice=delete-success');
        exit;
    }

    header('Location: /admin/users/list?notice=delete-fail');
    exit;
}

$template->assign('item', $item);
$template->assign('id', $itemId);
$template->assign('admin_clinic_action', 'delete');

$templateFile = 'users.tpl.html';

?>
