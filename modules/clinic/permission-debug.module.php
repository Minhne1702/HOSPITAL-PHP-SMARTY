<?php
// Permission Debug Module
$templateFile = 'permission-debug.tpl.html';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$clinicRole = isset($_SESSION['clinic_role']) ? strtolower(trim((string)$_SESSION['clinic_role'])) : 'guest';

global $clinicUserInfo;

$debugData = array(
    'user_id' => $clinicUserId,
    'role' => $clinicRole,
    'is_admin' => false,
    'permissions' => array(),
    'permission_tests' => array(),
);

if ($clinicUserId > 0 && $clinicUserInfo && $clinicUserInfo instanceof ClinicUserInfo) {
    $debugData['is_admin'] = $clinicUserInfo->isClinicAdmin();
    $debugData['permissions'] = $clinicUserInfo->getPermissions();
    
    // Test specific permissions
    $modulesToTest = array('diseases', 'drugs', 'specialties', 'drug-categories', 'timeslots');
    $actionsToTest = array('view', 'add', 'edit', 'delete', 'clean');
    
    foreach ($modulesToTest as $module) {
        foreach ($actionsToTest as $action) {
            $key = $module . '.' . $action;
            $debugData['permission_tests'][$key] = $clinicUserInfo->getPermission($module, $action);
        }
    }
}

$template->assign('debug_data', $debugData);
