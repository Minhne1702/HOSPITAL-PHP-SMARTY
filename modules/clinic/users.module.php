<?php
/*************************************************************************
Clinic Users
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
$templateFile = 'users.tpl.html';
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

clinicPortalRedirectManageEntity('users');

if (empty($GLOBALS['_clinic_manage_data_only'])) {
    header('Location: /admin/users');
    exit;
}


