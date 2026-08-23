<?php
/*************************************************************************
Special Booking Approval
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
adminClinicSetTemplateContext($template);
global $clinicUserInfo;

if (!isset($clinicUserInfo) || !($clinicUserInfo instanceof ClinicUserInfo)) {
    header('Location: /' . clinicAdminScript());
    exit;
}

$clinicUserInfo->checkPermission('special-booking-approval', 'view');
# Top navigation
$topNav = array($amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
                $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
                $amessages['manage_special_booking_approval'] => '/' . clinicAdminScript() . '?op=manage&act=special-booking-approval',
                $amessages['list_item'] => '');
$template->assign('topNav', $topNav);
# Tabs
$tabLink = '/' . clinicAdminScript() . '?op=manage&act=special-booking-approval';
$listTabs = array($amessages['list_item'] => $tabLink . '&mod=list',
                $amessages['edit_item'] => $tabLink . '&mod=edit');
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

# Allowed sort keys - prevent SQL injection
$allow_sort_keys = array('id','patient_id','doctor_id','created_at');
$sort_key = $request->element('sk','id');
if(!in_array($sort_key,$allow_sort_keys)) $sort_key='id';
$template->assign('sk',$sort_key);
$sort_direction = $request->element('sd','DESC');
$template->assign('sd',$sort_direction);

$template->assign('admin_clinic_action', 'list');
$templateFile = 'special-booking-approval.tpl.html';
include_once ROOT_PATH . 'modules/clinic/special-booking-approval.module.php';
