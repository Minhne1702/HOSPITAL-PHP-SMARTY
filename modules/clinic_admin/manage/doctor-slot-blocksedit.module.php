<?php
/*************************************************************************
Doctor Slot Blocks
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo;
$clinicUserInfo->checkPermission('doctor-slot-blocks', 'edit');
# Top navigation
$topNav = array($amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
                $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
                $amessages['manage_doctor_slot_blocks'] => '/' . clinicAdminScript() . '?op=manage&act=doctor-slot-blocks',
                $amessages['edit_item'] => '');
$template->assign('topNav', $topNav);
# Tabs
$tabLink = '/' . clinicAdminScript() . '?op=manage&act=doctor-slot-blocks';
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
    $error['INPUT']['doctor_id'] = $validate->validInteger($request->element('doctor_id'), $amessages['doctor_id']);
    $blockDate = trim((string)$request->element('block_date'));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $blockDate)) {
        $error['INPUT']['block_date'] = array('error' => 1, 'message' => $amessages['block_date'] . ' không hợp lệ.');
        $error['invalid'] = 1;
        return $error;
    }
    $error['INPUT']['block_date'] = array('error' => 0);
    if ($error['INPUT']['doctor_id']['error']) {
        $error['invalid'] = 1;
        return $error;
    }
    $error['invalid'] = 0;
    return $error;
}

$template->assign('admin_clinic_action', 'edit');
$templateFile = 'doctor-slot-blocks.tpl.html';
include_once ROOT_PATH . 'modules/clinic/doctor-slot-blocks.module.php';
