<?php
/*************************************************************************
Timeslots Delete - Soft Delete
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_timeslots.class.php';

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('timeslots', 'delete');

$dao = new ClinicTimeslots();

$itemId = (int)$request->element('id');

if ($itemId <= 0) {
    clinicEntityReturnRedirect('timeslots', 'notice=delete-fail');
}

$row = $dao->getRowById($itemId);

if (!$row || (int)($row['is_active'] ?? 1) === -1) {
    clinicEntityReturnRedirect('timeslots', 'notice=delete-fail');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $postId = (int)$request->element('id');
    $confirmDelete = (int)$request->element('confirm_delete');

    if ($postId <= 0 || $postId !== $itemId || $confirmDelete !== 1) {
        clinicEntityReturnRedirect('timeslots', 'notice=delete-fail');
    }

    $deleted = $dao->update(
        array('is_active' => -1),
        "`id` = '$itemId'"
    );

    if ($deleted) {
        clinicEntityReturnRedirect('timeslots', 'notice=delete-success');
    }

    $template->assign(
        'error_message',
        $amessages['delete_error'] ?? 'Không thể xóa khung giờ.'
    );
}

$start = trim((string)($row['start_time'] ?? ''));
$end   = trim((string)($row['end_time'] ?? ''));

$template->assign('item', array(
    'id'        => (int)($row['id'] ?? $itemId),
        'label'      => trim((string)($row['label'] ?? '')),
    'start_time' => $start !== '' ? substr($start, 0, 5) : '',
    'end_time'   => $end !== '' ? substr($end, 0, 5) : '',
    'is_active'  => isset($row['is_active']) ? (int)$row['is_active'] : 1,
));

$template->assign('id', $itemId);
$template->assign('admin_clinic_action', 'delete');

$templateFile = 'timeslots.tpl.html';
?>