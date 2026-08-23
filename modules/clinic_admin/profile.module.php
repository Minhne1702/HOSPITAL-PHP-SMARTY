<?php
/*************************************************************************
Clinic Admin Profile
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

checkPermission(array(1, 2, 3));

if (!isset($act)) {
    $act = '';
}
if (!isset($mod)) {
    $mod = '';
}
if (!$act) {
    $act = 'information';
}

$file = strtolower($act . $mod);
$modulePath = ROOT_PATH . 'modules/clinic_admin/profile/' . $file . '.module.php';

if (!is_file($modulePath)) {
    $modulePath = ROOT_PATH . 'modules/clinic_admin/profile/information.module.php';
}

include_once $modulePath;
