<?php
/*************************************************************************
Doctor Weekdays
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo;
$clinicUserInfo->checkPermission('doctor-weekdays', 'edit');

# Top navigation
$topNav = array($amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
                $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
                $amessages['manage_doctor_weekdays'] => '/' . clinicAdminScript() . '?op=manage&act=doctor-weekdays',
                $amessages['edit_item'] => '');
$template->assign('topNav', $topNav);
# Tabs
$tabLink = '/' . clinicAdminScript() . '?op=manage&act=doctor-weekdays';
$listTabs = array($amessages['list_item'] => $tabLink . '&mod=list',
                $amessages['add_new'] => $tabLink . '&mod=add',
                $amessages['clean_trash'] => $tabLink . '&mod=cleantrash');
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 2);

include_once(ROOT_PATH . 'classes/dao/clinic_doctorweekdays.class.php');

$dao = new ClinicDoctorWeekdays();
$doctorId = (int)$request->element('doctor_id');
$weekday  = (int)$request->element('weekday');
$item = ($doctorId > 0 && $weekday > 0) ? $dao->getRow($doctorId, $weekday) : null;

if ($_POST) {
    // Verify CSRF token for state-changing operation
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }
    $validate = validateData($request);
    if ($validate['invalid']) {
        $template->assign('error', $validate);
        if ($item) $template->assign('item', $item);
    } else {
        $doctorId = (int)$request->element('doctor_id');
        $day      = (int)$request->element('weekday');
        $active   = (int)$request->element('is_active');

        include_once(ROOT_PATH . 'classes/dao/clinic_doctorweekdayinfo.class.php');
        $info = new ClinicDoctorWeekdayInfo($doctorId, $day, $active, date('Y-m-d H:i:s'), 0);
        if ($dao->replaceRow($info)) {
            clinicAdminRedirect('manage', 'act=doctor-weekdays&notice=edit-success');
        }
        $template->assign('error_message', $amessages['save_error']);
    }
} else {
    if ($item) $template->assign('item', $item);
}

function validateData($request) {
    global $amessages;
    include_once(ROOT_PATH . 'classes/data/validate.class.php');
    $error = array();
    $validate = new Validate();
    $error['invalid'] = 0;
    $error['INPUT']['doctor_id'] = $validate->validInteger($request->element('doctor_id'), $amessages['doctor_id']);
    $error['INPUT']['is_active'] = $validate->pasteString($request->element('is_active'));
    if ($error['INPUT']['doctor_id']['error']) {
        $error['invalid'] = 1;
        return $error;
    }
    $error['invalid'] = 0;
    return $error;
}

$templateFile = 'doctor-weekdays.tpl.html';