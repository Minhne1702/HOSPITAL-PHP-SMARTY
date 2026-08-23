<?php
/*************************************************************************
Timeslots Edit
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_timeslots.class.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('timeslots', 'edit');

$adminListUrl = clinicEntityReturnUrl('timeslots', '', 'op=clinic_admin&act=timeslots&mod=list');

if (!$template->getTemplateVars('timeslot_back_url')) {
    $template->assign('timeslot_back_url', $adminListUrl);
}
if (!$template->getTemplateVars('timeslot_form_action')) {
    $itemId = (int)$request->element('id');
    $template->assign(
        'timeslot_form_action',
        clinicEntityReturnUrl('timeslots', 'action=edit', 'op=clinic_admin&act=timeslots&mod=edit') . '&id=' . $itemId
    );
}

$dao = new ClinicTimeslots();

$itemId = (int)$request->element('id');

if ($itemId <= 0) {
    clinicEntityReturnRedirect('timeslots', 'notice=edit-fail', 'op=clinic_admin&act=timeslots&mod=list&notice=edit-fail');
}

$row = $dao->getRowById($itemId);


if (!$row || (int)($row['is_active'] ?? 1) === -1) {
    clinicEntityReturnRedirect('timeslots', 'notice=edit-fail', 'op=clinic_admin&act=timeslots&mod=list&notice=edit-fail');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $validate = validateTimeslotEditData($request);

    if ($validate['invalid']) {
        $template->assign('error', $validate);
    } else {
        $label     = trim((string)$request->element('label'));
        $startTime = trim((string)$request->element('start_time'));
        $endTime   = trim((string)$request->element('end_time'));

        if (strlen($startTime) === 5) {
            $startTime .= ':00';
        }

        if (strlen($endTime) === 5) {
            $endTime .= ':00';
        }

        $updated = $dao->update(array(
            'label'      => $label,
            'start_time' => $startTime,
            'end_time'   => $endTime,
            'sort_order' => isset($row['sort_order']) ? (int)$row['sort_order'] : 0,
            'is_active'  => isset($row['is_active']) ? (int)$row['is_active'] : 1,
        ), "`id` = '$itemId'");

        if ($updated) {
            clinicEntityReturnRedirect('timeslots', 'notice=edit-success', 'op=clinic_admin&act=timeslots&mod=list&notice=edit-success');
        }

        $template->assign(
            'error_message',
            $amessages['save_error'] ?? 'Không thể cập nhật khung giờ.'
        );
    }
}

$row = $dao->getRowById($itemId);

$start = trim((string)($row['start_time'] ?? ''));
$end   = trim((string)($row['end_time'] ?? ''));

$template->assign('item', array(
    'id'        => (int)($row['id'] ?? $itemId),
        'label'      => trim((string)($row['label'] ?? '')),
    'start_time' => $start !== '' ? substr($start, 0, 5) : '',
    'end_time'   => $end !== '' ? substr($end, 0, 5) : '',
    'sort_order' => isset($row['sort_order']) ? (int)$row['sort_order'] : 0,
    'is_active'  => isset($row['is_active']) ? (int)$row['is_active'] : 1,
));

$template->assign('id', $itemId);

function validateTimeslotEditData($request)
{
    global $amessages;

    include_once ROOT_PATH . 'classes/data/validate.class.php';

    $validate = new Validate();

    $error = array();
    $error['invalid'] = 0;

    $label     = trim((string)$request->element('label'));
    $startTime = trim((string)$request->element('start_time'));
    $endTime   = trim((string)$request->element('end_time'));

    $error['INPUT']['label'] = $validate->validString(
        $label,
        $amessages['timeslot_label'] ?? 'Tên khung giờ'
    );
    $error['INPUT']['label']['value'] = $label;

    $error['INPUT']['start_time'] = $validate->pasteString($startTime);
    $error['INPUT']['start_time']['value'] = $startTime;

    $error['INPUT']['end_time'] = $validate->pasteString($endTime);
    $error['INPUT']['end_time']['value'] = $endTime;

    if ($label === '') {
        $error['INPUT']['label']['error'] = 1;
        $error['INPUT']['label']['message'] = 'Vui lòng nhập tên hiển thị.';
    }

    if ($startTime === '' || !preg_match('/^\d{2}:\d{2}$/', $startTime)) {
        $error['INPUT']['start_time']['error'] = 1;
        $error['INPUT']['start_time']['message'] = 'Giờ bắt đầu không hợp lệ.';
    }

    if ($endTime === '' || !preg_match('/^\d{2}:\d{2}$/', $endTime)) {
        $error['INPUT']['end_time']['error'] = 1;
        $error['INPUT']['end_time']['message'] = 'Giờ kết thúc không hợp lệ.';
    }

    if (
        preg_match('/^\d{2}:\d{2}$/', $startTime) &&
        preg_match('/^\d{2}:\d{2}$/', $endTime) &&
        $startTime >= $endTime
    ) {
        $error['INPUT']['end_time']['error'] = 1;
        $error['INPUT']['end_time']['message'] = 'Giờ kết thúc phải lớn hơn giờ bắt đầu.';
    }

    if (
        !empty($error['INPUT']['label']['error']) ||
        !empty($error['INPUT']['start_time']['error']) ||
        !empty($error['INPUT']['end_time']['error'])
    ) {
        $error['invalid'] = 1;
    }

    return $error;
}

$template->assign('admin_clinic_action', 'edit');
$templateFile = 'timeslots.tpl.html';
?>