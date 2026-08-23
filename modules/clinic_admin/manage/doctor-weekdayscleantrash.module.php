<?php
/*************************************************************************
Doctor Weekdays
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
adminClinicSetTemplateContext($template);
checkPermission(array(1, 2, 3));

# Top navigation
$topNav = array($amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
                $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
                $amessages['manage_doctor_weekdays'] => '/' . clinicAdminScript() . '?op=manage&act=doctor-weekdays',
                $amessages['clean_trash'] => '');
$template->assign('topNav', $topNav);
# Tabs
$tabLink = '/' . clinicAdminScript() . '?op=manage&act=doctor-weekdays';
$listTabs = array($amessages['list_item'] => $tabLink . '&mod=list',
                $amessages['add_new'] => $tabLink . '&mod=add',
                $amessages['clean_trash'] => $tabLink . '&mod=cleantrash');
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 3);

$templateFile = 'doctor-weekdays.tpl.html';
include_once ROOT_PATH . 'modules/clinic/doctor-weekdays.module.php';
