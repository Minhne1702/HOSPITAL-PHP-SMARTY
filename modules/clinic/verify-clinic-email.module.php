<?php
/*************************************************************************
 * Verify clinic user email
 **************************************************************************/
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$_SESSION['template'] = 'clinic';

$templateFile = 'verify-clinic-email.tpl.html';

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';

global $template;

$token = isset($_GET['token']) ? trim((string)$_GET['token']) : '';

$result = clinicAdminUsersVerifyEmail($token);

$template->assign('verify_result', $result);