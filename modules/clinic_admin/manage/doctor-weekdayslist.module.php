<?php
/*************************************************************************
Doctor Weekdays List
----------------------------------------------------------------
DeraCMS 4.0 Project
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

adminClinicSetTemplateContext($template);

if (!isset($clinicUserInfo) || !($clinicUserInfo instanceof ClinicUserInfo)) {
    header('Location: /' . clinicAdminScript());
    exit;
}

$clinicUserInfo->checkPermission('doctor-weekdays', 'view');

$adminListUrl = clinicEntityReturnUrl('doctor-weekdays', '', 'op=clinic_admin&act=doctor-weekdays&mod=list');

/*
 * Top navigation
 */
$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển'
        => '/' . clinicAdminScript() . '?op=dashboard',

    $amessages['manage_website'] ?? 'Quản lý website'
        => '/' . clinicAdminScript() . '?op=manage',

    $amessages['manage_doctor_weekdays'] ?? 'Ngày làm việc trong tuần'
        => $adminListUrl,

    $amessages['list_item'] ?? 'Danh sách'
        => ''
);

$template->assign('topNav', $topNav);

$listTabs = array(
    $amessages['list_item'] ?? 'Danh sách' => $adminListUrl
);

$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);


include_once ROOT_PATH . 'modules/clinic/doctor-weekdays.module.php';

$template->assign('admin_clinic_action', 'list');
$templateFile = 'doctor-weekdays.tpl.html';