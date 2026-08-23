<?php
/*************************************************************************
Settings
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo;
$clinicUserInfo->checkPermission('settings', 'edit');
# Top navigation
$topNav = array($amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
                $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
                $amessages['manage_settings'] => '/' . clinicAdminScript() . '?op=manage&act=settings',
                $amessages['list_item'] => '');
$template->assign('topNav', $topNav);
# Tabs
$tabLink = '/' . clinicAdminScript() . '?op=manage&act=settings';
$listTabs = array($amessages['list_item'] => $tabLink . '&mod=list');
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

include_once(ROOT_PATH . 'classes/dao/clinic_configs.class.php');

if ($_POST) {
    // Verify CSRF token for state-changing operation
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }
    $validate = validateData($request);
    if ($validate['invalid']) {
        $template->assign('error', $validate);
    } else {
        $cfgDao = new ClinicConfigs();
        $settings = array(
            'clinic_name'   => trim((string)$request->element('clinic_name')),
            'hotline'       => trim((string)$request->element('hotline')),
            'address'       => trim((string)$request->element('address')),
            'email'         => trim((string)$request->element('email')),
            'website'       => trim((string)$request->element('website')),
            'description'   => trim((string)$request->element('description')),
        );
        if ($cfgDao->saveRolePage('system', 'settings', $settings)) {
            header('Location: ' . clinicEntityReturnUrl('settings', 'notice=edit-success'));
            exit;
        }
        $template->assign('error_message', $amessages['save_error']);
    }
}

function validateData($request) {
    global $amessages;
    include_once(ROOT_PATH . 'classes/data/validate.class.php');
    $error = array();
    $validate = new Validate();
    $error['invalid'] = 0;
    $error['INPUT']['clinic_name'] = $validate->validString($request->element('clinic_name'), $amessages['clinic_name']);
    $error['INPUT']['hotline'] = $validate->validNumber($request->element('hotline'), $amessages['hotline']);
    $error['INPUT']['address'] = $validate->validString($request->element('address'), $amessages['address']);
    $error['INPUT']['email'] = $validate->validEmail($request->element('email'), $amessages['email']);
    if ($error['INPUT']['clinic_name']['error'] || $error['INPUT']['hotline']['error'] || $error['INPUT']['address']['error'] || $error['INPUT']['email']['error']) {
        $error['invalid'] = 1;
        return $error;
    }
    $error['invalid'] = 0;
    return $error;
}

$template->assign('admin_clinic_action', 'edit');
$templateFile = 'settings.tpl.html';