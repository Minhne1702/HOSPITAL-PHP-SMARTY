<?php

/*************************************************************************
Clinic Settings
----------------------------------------------------------------
DeraCMS 4.0 Project
 **************************************************************************/

$templateFile = 'settings.tpl.html';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';

global $template, $clinicUserInfo;

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

if ($clinicUserId <= 0) {
    header('Location: /login');
    exit;
}

if (!isset($clinicUserInfo) || !is_object($clinicUserInfo)) {
    $usersDao = new ClinicUsers();
    $clinicUserInfo = $usersDao->getObject($clinicUserId);
}

if (!$clinicUserInfo) {
    header('Location: /login');
    exit;
}

$clinicUserInfo->checkPermission('settings', 'view');

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clinicUserInfo->checkPermission('settings', 'edit');

    $postData = $_POST;

    clinicSettingsSave($postData);

    $success_message = 'Cập nhật cấu hình thành công.';
}

$settings = clinicSettingsLoad();
$template->assign('settings', $settings);
$template->assign('success_message', $success_message);
$template->assign('error_message', $error_message);
