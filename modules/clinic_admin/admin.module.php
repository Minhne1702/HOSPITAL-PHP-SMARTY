<?php
/*************************************************************************
Clinic Admin Dispatcher
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

$act = '';
if (isset($request) && is_object($request) && method_exists($request, 'element')) {
    $act = trim((string) $request->element('act'));
}
if ($act === '' && isset($_GET['act'])) {
    $act = trim((string) $_GET['act']);
}
if ($act === '') {
    $act = 'index';
}
$act = strtolower($act);

$error     = isset($error) ? $error : '';
$errorClass = isset($errorClass) ? $errorClass : '';

$legacyModule = ROOT_PATH . 'modules/clinic_admin/admin' . $act . '.module.php';
if ($act && is_file($legacyModule)) {
    include_once $legacyModule;
} else {
    include_once ROOT_PATH . 'modules/clinic_admin/dashboard.module.php';
}

if (isset($template) && $template) {
    $template->assign('error', $error);
    $template->assign('infoClass', $errorClass);
}
