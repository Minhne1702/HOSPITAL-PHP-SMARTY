<?php
/*************************************************************************
Clinic Admin Manage
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

checkPermission(array(1, 2, 3));

adminClinicSetTemplateContext($template);
$template->assign('csrf_token', clinicGetCsrfToken());
$template->assign('current_user_role', CLINIC_ROLE_ADMIN);
$template->assign('current_user_name', trim((string)($_SESSION['clinic_full_name'] ?? $_SESSION['clinic_user_name'] ?? 'Admin')));
$template->assign('notification_count', 0);
if (isset($amessages) && is_array($amessages)) $template->assign('amessages', $amessages);
if (isset($messages) && is_array($messages)) $template->assign('messages', $messages);

global $clinicUserInfo;
if (!isset($clinicUserInfo) || !($clinicUserInfo instanceof ClinicUserInfo)) {
    $clinicUserInfo = null;
    $clinicSessionUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
    if ($clinicSessionUserId > 0) {
        if (!class_exists('ClinicUsers', false)) {
            include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';
        }
        $clinicUsersBoot = new ClinicUsers();
        $clinicUserRow = $clinicUsersBoot->getObject($clinicSessionUserId, 'id');
        if ($clinicUserRow instanceof ClinicUserInfo) {
            $clinicUserInfo = $clinicUserRow;
        }
    }
}

$act = isset($act) ? strtolower(trim((string)$act)) : '';
$mod = isset($mod) ? strtolower(trim((string)$mod)) : '';

if ($mod === '' && isset($_REQUEST['action'])) {
    $mod = clinicRouteLegacyActionToMod($_REQUEST['action']);
}

if ($act === '') {
    $act = 'appointments';
}
if ($mod === '') {
    $mod = 'list';
}

$template->assign('active_page', $act);
$template->assign('admin_clinic_action', $mod);

$file = strtolower($act . $mod);
$modulePath = ROOT_PATH . 'modules/clinic_admin/manage/' . $file . '.module.php';

if (is_file($modulePath)) {
    include_once $modulePath;
} else {
    include_once ROOT_PATH . 'modules/clinic_admin/manage/appointmentslist.module.php';
}
