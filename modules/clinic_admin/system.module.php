<?php
/*************************************************************************
Clinic Admin System
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

checkPermission(array(2, 3));

if (!isset($act)) {
    $act = '';
}
if (!isset($mod)) {
    $mod = '';
}
if (!$act) {
    $act = 'settings';
}
if (!$mod) {
    $mod = 'list';
}

$file = strtolower($act) . strtolower($mod);
$modulePath = ROOT_PATH . 'modules/clinic_admin/system/' . $file . '.module.php';

if (!is_file($modulePath)) {
    $modulePath = ROOT_PATH . 'modules/clinic_admin/system/settingslist.module.php';
}

include_once $modulePath;
