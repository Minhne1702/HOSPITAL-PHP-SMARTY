<?php
/*************************************************************************
Public Holidays Clean Trash
----------------------------------------------------------------
DeraCMS 4.0 Project
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

if (clinicIsAdminContext()) {
    adminClinicSetTemplateContext($template);
}

if (!isset($clinicUserInfo) || !($clinicUserInfo instanceof ClinicUserInfo)) {
    header('Location: /' . clinicAdminScript());
    exit;
}

$clinicUserInfo->checkPermission('public-holidays', 'clean');

include_once ROOT_PATH . 'classes/dao/clinic_publicholidays.class.php';

$dao = new ClinicPublicHolidays();

$template->assign('public_holidays_base_url', clinicEntityReturnUrl('public-holidays'));

function phCleanRedirect($notice = '')
{
    $staffParts = array('mod=cleantrash');
    if ($notice !== '') {
        $staffParts[] = 'notice=' . urlencode($notice);
    }
    $staffQuery = implode('&', $staffParts);
    $adminQuery = 'op=clinic_admin&act=public-holidays&mod=cleantrash' . ($notice !== '' ? '&notice=' . urlencode($notice) : '');
    clinicEntityReturnRedirect('public-holidays', $staffQuery, $adminQuery);
}

function phCleanMessage($key, $fallback = '')
{
    global $amessages, $messages;
    if (isset($amessages[$key]) && $amessages[$key] !== '') {
        return $amessages[$key];
    }
    if (isset($messages[$key]) && $messages[$key] !== '') {
        return $messages[$key];
    }
    return $fallback;
}

$listUrl  = clinicEntityReturnUrl('public-holidays', '', 'op=clinic_admin&act=public-holidays&mod=list');
$addUrl   = clinicEntityReturnUrl('public-holidays', 'mod=add', 'op=clinic_admin&act=public-holidays&mod=add');
$cleanUrl = clinicEntityReturnUrl('public-holidays', 'mod=cleantrash', 'op=clinic_admin&act=public-holidays&mod=cleantrash');

if (!$template->getTemplateVars('public_holiday_back_url')) {
    $template->assign('public_holiday_back_url', $listUrl);
}
if (!$template->getTemplateVars('public_holiday_cleantrash_url')) {
    $template->assign('public_holiday_cleantrash_url', $cleanUrl);
}

/*
 * Top navigation
 */
$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển'
        => '/' . clinicAdminScript() . '?op=dashboard',

    $amessages['manage_website'] ?? 'Quản lý website'
        => '/' . clinicAdminScript() . '?op=manage',

    $amessages['manage_public_holidays'] ?? 'Ngày lễ'
        => $listUrl,

    $amessages['clean_trash'] ?? 'Dọn rác'
        => ''
);

$template->assign('topNav', $topNav);

/*
 * Tabs
 */
$listTabs = array(
    $amessages['list_item'] ?? 'Danh sách' => $listUrl,
    $amessages['add_new'] ?? 'Thêm mới' => $addUrl,
    $amessages['clean_trash'] ?? 'Dọn rác' => $cleanUrl
);

$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 3);

/*
 * Notice
 */
$notice = strtolower(trim((string)$request->element('notice')));

if ($notice === 'restore-success') {
    $template->assign('success_message', 'Khôi phục ngày lễ thành công.');
} elseif ($notice === 'restore-fail') {
    $template->assign('error_message', 'Không thể khôi phục ngày lễ.');
} elseif ($notice === 'delete-success') {
    $template->assign('success_message', 'Đã xóa vĩnh viễn ngày lễ.');
} elseif ($notice === 'delete-fail') {
    $template->assign('error_message', 'Không thể xóa vĩnh viễn ngày lễ.');
}

/*
 * POST: restore hoặc delete forever
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $id = (int)$request->element('id');
    $trashAction = trim((string)$request->element('trash_action'));

    if ($id <= 0) {
        if (function_exists('clinicWriteAuditLog')) {
            clinicWriteAuditLog(
                method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0,
                $trashAction === 'restore' ? 'restore' : 'clean',
                'public_holiday',
                0,
                json_encode(array('error' => 'invalid_id', 'success' => false), JSON_UNESCAPED_UNICODE)
            );
        }
        phCleanRedirect($trashAction === 'restore' ? 'restore-fail' : 'delete-fail');
    }

    /*
     * Lấy bản ghi trong thùng rác.
     */
    $rows = $dao->select(
        '*',
        "`id` = '$id' AND `is_active` = -1",
        array(),
        0,
        1
    );

    if (!$rows || !isset($rows[0])) {
        if (function_exists('clinicWriteAuditLog')) {
            clinicWriteAuditLog(
                method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0,
                $trashAction === 'restore' ? 'restore' : 'clean',
                'public_holiday',
                $id,
                json_encode(array('error' => 'not_found_in_trash', 'success' => false), JSON_UNESCAPED_UNICODE)
            );
        }
        phCleanRedirect($trashAction === 'restore' ? 'restore-fail' : 'delete-fail');
    }

    $obj = $dao->rowToInfo($rows[0]);

    if ($trashAction === 'restore') {
        $ok = $dao->update(
            array('is_active' => 1),
            "`id` = '$id'"
        );

        if ($ok) {
            if (function_exists('clinicWriteAuditLog')) {
                clinicWriteAuditLog(
                    method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0,
                    'restore',
                    'public_holiday',
                    $id,
                    json_encode(array(
                        'title'   => trim((string)$obj->getTitle()),
                        'month'   => (int)$obj->getHolidayMonth(),
                        'day'     => (int)$obj->getHolidayDay(),
                        'success' => true
                    ), JSON_UNESCAPED_UNICODE)
                );
            }

            phCleanRedirect('restore-success');
        }

        if (function_exists('clinicWriteAuditLog')) {
            clinicWriteAuditLog(
                method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0,
                'restore',
                'public_holiday',
                $id,
                json_encode(array('error' => 'restore_failed', 'success' => false), JSON_UNESCAPED_UNICODE)
            );
        }
        phCleanRedirect('restore-fail');
    }

    if ($trashAction === 'delete_forever') {
        $ok = $dao->delete("`id` = '$id' AND `is_active` = -1");

        if ($ok) {
            if (function_exists('clinicWriteAuditLog')) {
                clinicWriteAuditLog(
                    method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0,
                    'clean',
                    'public_holiday',
                    $id,
                    json_encode(array(
                        'title'   => trim((string)$obj->getTitle()),
                        'month'   => (int)$obj->getHolidayMonth(),
                        'day'     => (int)$obj->getHolidayDay(),
                        'success' => true
                    ), JSON_UNESCAPED_UNICODE)
                );
            }

            phCleanRedirect('delete-success');
        }

        if (function_exists('clinicWriteAuditLog')) {
            clinicWriteAuditLog(
                method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0,
                'clean',
                'public_holiday',
                $id,
                json_encode(array('error' => 'delete_forever_failed', 'success' => false), JSON_UNESCAPED_UNICODE)
            );
        }
        phCleanRedirect('delete-fail');
    }

    if (function_exists('clinicWriteAuditLog')) {
        clinicWriteAuditLog(
            method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0,
            'clean',
            'public_holiday',
            $id,
            json_encode(array('error' => 'unknown_action', 'action' => $trashAction, 'success' => false), JSON_UNESCAPED_UNICODE)
        );
    }
    phCleanRedirect('delete-fail');
}

/*
 * Load thùng rác: is_active = -1
 */
$trashRows = array();

$rows = $dao->select(
    '*',
    '`is_active` = -1',
    array('holiday_month' => 'ASC', 'holiday_day' => 'ASC', 'id' => 'DESC'),
    0,
    500
);

if ($rows && is_array($rows)) {
    foreach ($rows as $r) {
        $obj = $dao->rowToInfo($r);

        $month = (int)$obj->getHolidayMonth();
        $day   = (int)$obj->getHolidayDay();

        $trashRows[] = array(
            'id'   => (int)$obj->getId(),
            'date'  => str_pad($day, 2, '0', STR_PAD_LEFT) . '/' . str_pad($month, 2, '0', STR_PAD_LEFT),
            'title' => trim((string)$obj->getTitle()),
            'month' => $month,
            'day'   => $day,
        );
    }
}

$template->assign('trash_rows', $trashRows);
$template->assign('admin_clinic_action', 'cleantrash');

$templateFile = 'public-holidays.tpl.html';