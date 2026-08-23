<?php
/*************************************************************************
Drug Disease Map
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo;
$clinicUserInfo->checkPermission('drug-disease-map', 'edit');
# Top navigation
$topNav = array($amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
                $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
                $amessages['manage_drug_disease_map'] => '/' . clinicAdminScript() . '?op=manage&act=drug-disease-map',
                $amessages['edit_item'] => '');
$template->assign('topNav', $topNav);
# Tabs
$tabLink = '/' . clinicAdminScript() . '?op=manage&act=drug-disease-map';
$listTabs = array($amessages['list_item'] => $tabLink . '&mod=list',
                $amessages['add_new'] => $tabLink . '&mod=add',
                $amessages['clean_trash'] => $tabLink . '&mod=cleantrash');
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 2);

if ($_POST) {
    // Verify CSRF token for state-changing operation
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }
    $validate = validateData($request);
    if ($validate['invalid']) {
        $template->assign('error', $validate);
    }
}

function validateData($request) {
    global $amessages;
    include_once(ROOT_PATH . 'classes/data/validate.class.php');
    $error = array();
    $validate = new Validate();
    $error['invalid'] = 0;
    $error['INPUT']['disease_id'] = $validate->validInteger($request->element('disease_id'), $amessages['disease_id']);
    $error['INPUT']['drug_id'] = $validate->validInteger($request->element('drug_id'), $amessages['drug_id']);
    $error['INPUT']['map_layer'] = $validate->validInteger($request->element('map_layer'), $amessages['map_layer']);
    if ($error['INPUT']['disease_id']['error'] || $error['INPUT']['drug_id']['error']) {
        $error['invalid'] = 1;
        return $error;
    }
    $error['invalid'] = 0;
    return $error;
}

$template->assign('admin_clinic_action', 'edit');
$templateFile = 'drug-disease-map.tpl.html';
include_once ROOT_PATH . 'modules/clinic/drug-disease-map.module.php';
