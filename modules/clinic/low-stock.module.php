<?php
/*************************************************************************
Clinic Low Stock
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
$templateFile = 'low-stock.tpl.html';
$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    return;
}
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo;
$clinicUserInfo->checkPermission('low-stock', 'view');

$canEdit = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('stock-in', 'edit') === 1;
$template->assign('can_edit', $canEdit ? 1 : 0);

clinicPharmacyAssignCommonCounters($template, $clinicUserId);
$snapshot = clinicPharmacyBuildInventorySnapshot(30);

$template->assign('low_stock_drugs', $snapshot['low_stock_drugs']);
