<?php
/*************************************************************************
Public Holidays Delete - Soft Delete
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

$clinicUserInfo->checkPermission('public-holidays', 'delete');

include_once ROOT_PATH . 'classes/dao/clinic_publicholidays.class.php';

$dao = new ClinicPublicHolidays();

$template->assign('public_holidays_base_url', clinicEntityReturnUrl('public-holidays'));

function phDeleteRedirect($notice = '')
{
    $staffQuery = $notice !== '' ? 'notice=' . urlencode($notice) : '';
    $adminQuery = 'op=clinic_admin&act=public-holidays&mod=list' . ($notice !== '' ? '&notice=' . urlencode($notice) : '');
    clinicEntityReturnRedirect('public-holidays', $staffQuery, $adminQuery);
}

function phDeleteMessage($key, $fallback = '')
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
if (!$template->getTemplateVars('public_holiday_delete_action')) {
    $itemId = (int)$request->element('id');
    $template->assign(
        'public_holiday_delete_action',
        clinicEntityReturnUrl('public-holidays', 'mod=delete&id=' . $itemId, 'op=clinic_admin&act=public-holidays&mod=delete&id=' . $itemId)
    );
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

    $amessages['delete'] ?? 'Xóa'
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
$template->assign('currentTab', 1);

/*
 * Load item
 */
$itemId = (int)$request->element('id');

if ($itemId <= 0) {
    if (function_exists('clinicWriteAuditLog')) {
        clinicWriteAuditLog(
            method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0,
            'delete',
            'public_holiday',
            0,
            json_encode(array('error' => 'invalid_id', 'success' => false), JSON_UNESCAPED_UNICODE)
        );
    }
    phDeleteRedirect('delete-fail');
}

/*
 * ClinicPublicHolidays không có getObject(),
 * nên dùng select() + rowToInfo().
 */
$rows = $dao->select(
    '*',
    "`id` = '$itemId' AND `is_active` <> -1",
    array(),
    0,
    1
);

if (!$rows || !isset($rows[0])) {
    if (function_exists('clinicWriteAuditLog')) {
        clinicWriteAuditLog(
            method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0,
            'delete',
            'public_holiday',
            $itemId,
            json_encode(array('error' => 'not_found', 'success' => false), JSON_UNESCAPED_UNICODE)
        );
    }
    phDeleteRedirect('delete-fail');
}

$obj = $dao->rowToInfo($rows[0]);

/*
 * Submit delete
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $postId  = (int)$request->element('id');
    $confirm = (int)$request->element('confirm_delete');

    if ($postId !== $itemId || $confirm !== 1) {
        if (function_exists('clinicWriteAuditLog')) {
            clinicWriteAuditLog(
                method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0,
                'delete',
                'public_holiday',
                $itemId,
                json_encode(array('error' => 'confirm_invalid', 'success' => false), JSON_UNESCAPED_UNICODE)
            );
        }
        phDeleteRedirect('delete-fail');
    }

    /*
     * Soft delete đồng bộ: is_active = -1
     */
    $deleted = $dao->update(
        array('is_active' => -1),
        "`id` = '$itemId'"
    );

    if ($deleted) {
        if (function_exists('clinicWriteAuditLog')) {
            clinicWriteAuditLog(
                method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0,
                'delete',
                'public_holiday',
                $itemId,
                json_encode(array(
                    'title'   => trim((string)$obj->getTitle()),
                    'month'   => (int)$obj->getHolidayMonth(),
                    'day'     => (int)$obj->getHolidayDay(),
                    'success' => true
                ), JSON_UNESCAPED_UNICODE)
            );
        }

        phDeleteRedirect('delete-success');
    }

    if (function_exists('clinicWriteAuditLog')) {
        clinicWriteAuditLog(
            method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0,
            'delete',
            'public_holiday',
            $itemId,
            json_encode(array(
                'error'   => 'soft_delete_failed',
                'success' => false
            ), JSON_UNESCAPED_UNICODE)
        );
    }

    phDeleteRedirect('delete-fail');
}

/*
 * Assign template
 */
$template->assign('id', $itemId);

$template->assign('item', array(
    'id'   => $itemId,
    'title' => trim((string)$obj->getTitle()),
    'name'  => trim((string)$obj->getTitle()) . ' (' . $obj->getDisplayDdMm() . ')',
    'date'  => $obj->getDisplayDdMm(),
    'month' => (int)$obj->getHolidayMonth(),
    'day'   => (int)$obj->getHolidayDay(),
));

$template->assign('admin_clinic_action', 'delete');

$templateFile = 'public-holidays.tpl.html';