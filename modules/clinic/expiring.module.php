<?php
/*************************************************************************
Clinic Expiring Drugs
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
$templateFile = 'expiring.tpl.html';
$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    return;
}
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo;
$clinicUserInfo->checkPermission('expiring', 'view');

clinicPharmacyAssignCommonCounters($template, $clinicUserId);
$snapshot = clinicPharmacyBuildInventorySnapshot(30);

$template->assign('expiring_drugs', $snapshot['expiring_drugs']);
