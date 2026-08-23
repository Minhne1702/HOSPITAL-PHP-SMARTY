<?php
/*************************************************************************
Clinic Admin Access Denied
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

adminClinicSetTemplateContext($template);
$templateFile = 'accessdenied.tpl.html';

$displayName = trim((string)($_SESSION['clinic_full_name'] ?? $_SESSION['clinic_user_name'] ?? 'Clinic Admin'));
$template->assign('current_user_role', adminClinicGetCurrentRole());
$template->assign('current_user_name', $displayName);
$template->assign('active_page', '');
$template->assign('notification_count', 0);
$template->assign('extra_menu_items', array());
