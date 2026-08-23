<?php
/*************************************************************************
Clinic Admin Dashboard
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

if (!isset($act) || $act === '') {
    $act = 'dashboard';
}
if (!isset($mod) || $mod === '') {
    $mod = 'list';
}

$file = strtolower($act . $mod);
$modulePath = ROOT_PATH . 'modules/clinic_admin/dashboard/' . $file . '.module.php';

if (!is_file($modulePath)) {
    $modulePath = ROOT_PATH . 'modules/clinic_admin/dashboard/indexlist.module.php';
}

if (is_file($modulePath)) {
    include_once $modulePath;
}
