<?php
/*************************************************************************
Degree Prices
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
 **************************************************************************/
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
adminClinicSetTemplateContext($template);
global $clinicUserInfo;
$clinicUserInfo->checkPermission('degree-prices', 'clean');
# Top navigation
$topNav = array($amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
                $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
                $amessages['manage_degree_prices'] => '/' . clinicAdminScript() . '?op=manage&act=degree-prices',
                $amessages['clean_trash'] => '');
$template->assign('topNav', $topNav);
# Tabs
$tabLink = '/' . clinicAdminScript() . '?op=manage&act=degree-prices';
$listTabs = array($amessages['list_item'] => $tabLink . '&mod=list',
                $amessages['add_new'] => $tabLink . '&mod=add',
                $amessages['clean_trash'] => $tabLink . '&mod=cleantrash');
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 3);

$template->assign('admin_clinic_action', 'cleantrash');
$templateFile = 'degree-prices.tpl.html';
include_once ROOT_PATH . 'modules/clinic/degree-prices.module.php';
