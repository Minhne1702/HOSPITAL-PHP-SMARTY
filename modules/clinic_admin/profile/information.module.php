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

$role = adminClinicGetCurrentRole();
if ($role === 'doctor') {
    adminClinicRenderPage('profile');
    return;
}

adminClinicRenderPage('settings');

