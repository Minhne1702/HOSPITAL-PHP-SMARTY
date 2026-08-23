<?php
/*************************************************************************
Module Name
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

if (!isset($mod)) $mod = '';
if (!isset($mod) || $mod === '') { $mod = 'list'; }

$modulePath = ROOT_PATH . 'modules/clinic_admin/system/settings' . $mod . '.module.php';
if (!is_file($modulePath)) {
    $modulePath = ROOT_PATH . 'modules/clinic_admin/system/settingslist.module.php';
}

include_once($modulePath);

