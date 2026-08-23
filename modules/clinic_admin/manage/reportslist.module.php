<?php
/*************************************************************************
Reports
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

$clinicUserInfo->checkPermission('reports', 'view');

if (!isset($request) || !is_object($request)) {
    if (!class_exists('ClinicSimpleRequest', false)) {
        class ClinicSimpleRequest {
            function element($key, $default = '') {
                return isset($_REQUEST[$key]) ? $_REQUEST[$key] : $default;
            }
        }
    }
    $request = new ClinicSimpleRequest();
}

# Top navigation
$topNav = array($amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
                $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
                $amessages['manage_reports'] => '/' . clinicAdminScript() . '?op=manage&act=reports',
                $amessages['list_item'] => '');
$template->assign('topNav', $topNav);
# Tabs
$tabLink = '/' . clinicAdminScript() . '?op=manage&act=reports';
$listTabs = array($amessages['list_item'] => $tabLink . '&mod=list');
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

$template->assign('admin_clinic_action', 'list');
$templateFile = 'reports.tpl.html';
include_once ROOT_PATH . 'modules/clinic/reports.module.php';
