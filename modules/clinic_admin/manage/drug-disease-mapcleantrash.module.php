<?php
/*************************************************************************
Drug Disease Map
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
adminClinicSetTemplateContext($template);
global $clinicUserInfo;
$clinicUserInfo->checkPermission('drug-disease-map', 'clean');
# Top navigation
$topNav = array($amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
                $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
                $amessages['manage_drug_disease_map'] => '/' . clinicAdminScript() . '?op=manage&act=drug-disease-map',
                $amessages['clean_trash'] => '');
$template->assign('topNav', $topNav);
# Tabs
$tabLink = '/' . clinicAdminScript() . '?op=manage&act=drug-disease-map';
$listTabs = array($amessages['list_item'] => $tabLink . '&mod=list',
                $amessages['add_new'] => $tabLink . '&mod=add',
                $amessages['clean_trash'] => $tabLink . '&mod=cleantrash');
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 3);

$template->assign('admin_clinic_action', 'cleantrash');
$templateFile = 'drug-disease-map.tpl.html';
include_once ROOT_PATH . 'modules/clinic/drug-disease-map.module.php';
