<?php

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';

global $clinicUserInfo;
$clinicUserInfo->checkPermission('users', 'edit');

$clinicUsers = new ClinicUsers();
$itemId = (int)$request->element('id');
$item = $itemId > 0 ? $clinicUsers->getObject($itemId, 'id') : null;

if (!$item) {
    header('Location: /admin/users/list?notice=toggle-fail');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $newStatus = ((int)$item->getIsActive() === 1) ? 0 : 1;
    if ($clinicUsers->changeStatus($itemId, $newStatus)) {
        if (function_exists('clinicWriteAuditLog')) {
            $staffId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
            clinicWriteAuditLog($staffId, $newStatus ? 'enable' : 'disable', 'user', $itemId, array(
                'full_name' => (string)$item->getFullName(),
                'email' => (string)$item->getEmail(),
            ));
        }
        header('Location: /admin/users/list?rcode=' . ($newStatus ? 1 : 2));
        exit;
    }
}

header('Location: /admin/users/list?notice=toggle-fail');
exit;

?>
