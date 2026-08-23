<?php
/*************************************************************************
Timeslots Add
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_timeslots.class.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('timeslots', 'add');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $validate = validateTimeslotAddData($request);

    if ($validate['invalid']) {
        $template->assign('error', $validate);
    } else {
        $dao = new ClinicTimeslots();

        $label     = trim((string)$request->element('label'));
        $startTime = trim((string)$request->element('start_time'));
        $endTime   = trim((string)$request->element('end_time'));

        if (strlen($startTime) === 5) {
            $startTime .= ':00';
        }

        if (strlen($endTime) === 5) {
            $endTime .= ':00';
        }

        $newId = $dao->add(array(
            'label'      => $label,
            'start_time' => $startTime,
            'end_time'   => $endTime,
            'sort_order' => getNextTimeslotSortOrder($dao),
            'is_active'  => 1,
        ));

        if ($newId) {
            clinicEntityReturnRedirect('timeslots', 'notice=add-success');
        }

        $template->assign(
            'error_message',
            $amessages['save_error'] ?? 'Không thể thêm khung giờ.'
        );
    }
}

function validateTimeslotAddData($request)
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

function getNextTimeslotSortOrder($dao)
{
    $rows = $dao->select(
        'MAX(sort_order) AS max_sort',
        '`is_active` <> -1',
        array(),
        0,
        1
    );

    if ($rows && isset($rows[0]['max_sort'])) {
        return (int)$rows[0]['max_sort'] + 1;
    }

    return 1;
}

$template->assign('admin_clinic_action', 'add');
$templateFile = 'timeslots.tpl.html';
?>