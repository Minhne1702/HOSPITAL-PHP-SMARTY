<?php
/*************************************************************************
Timeslots Clean Trash
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_timeslots.class.php';

global $clinicUserInfo, $template, $request;

$clinicUserInfo->checkPermission('timeslots', 'clean');

$dao = new ClinicTimeslots();

function redirectTimeslotsTrash($notice = '')
{
    $staffQuery = 'action=cleantrash';
    $adminQuery = 'op=clinic_admin&act=timeslots&mod=cleantrash';

    if ($notice !== '') {
        $staffQuery .= '&notice=' . urlencode($notice);
        $adminQuery .= '&notice=' . urlencode($notice);
    }

    clinicEntityReturnRedirect('timeslots', $staffQuery, $adminQuery);
}

$notice = strtolower(trim((string)$request->element('notice')));

if ($notice === 'restore-success') {
    $template->assign('success_message', 'Khôi phục khung giờ thành công.');
} elseif ($notice === 'clean-success') {
    $template->assign('success_message', 'Xóa vĩnh viễn khung giờ thành công.');
} elseif ($notice === 'clean-fail') {
    $template->assign('error_message', 'Không thể xử lý khung giờ trong thùng rác.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $postId = (int)$request->element('id');
    $do = strtolower(trim((string)$request->element('do')));

    if ($postId <= 0) {
        redirectTimeslotsTrash('clean-fail');
    }

    $row = $dao->getRowById($postId);

    if (!$row || (int)($row['is_active'] ?? 1) !== -1) {
        redirectTimeslotsTrash('clean-fail');
    }

    if ($do === 'restore') {
        $restored = $dao->update(
            array('is_active' => 1),
            "`id` = '$postId' AND `is_active` = -1"
        );

        if ($restored) {
            redirectTimeslotsTrash('restore-success');
        }

        redirectTimeslotsTrash('clean-fail');
    }

    if ($do === 'delete_forever') {
        $deleted = $dao->deleteForeverFromTrash($postId);

        if ($deleted) {
            redirectTimeslotsTrash('clean-success');
        }

        redirectTimeslotsTrash('clean-fail');
    }

    redirectTimeslotsTrash('clean-fail');
}

$rows = $dao->listTrashSorted();

$trashItems = array();

if ($rows && is_array($rows)) {
    foreach ($rows as $row) {
        $start = trim((string)($row['start_time'] ?? ''));
        $end   = trim((string)($row['end_time'] ?? ''));

        $trashItems[] = array(
            'id'        => (int)($row['id'] ?? 0),
                        'label'      => trim((string)($row['label'] ?? '')),
            'start_time' => $start !== '' ? substr($start, 0, 5) : '',
            'end_time'   => $end !== '' ? substr($end, 0, 5) : '',
            'is_active'  => -1,
        );
    }
}

$template->assign('trash_items', $trashItems);
$template->assign('admin_clinic_action', 'cleantrash');

$templateFile = 'timeslots.tpl.html';
?>