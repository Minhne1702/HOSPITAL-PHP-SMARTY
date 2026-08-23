<?php
/*************************************************************************
Public Holidays Add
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

$clinicUserInfo->checkPermission('public-holidays', 'add');

include_once ROOT_PATH . 'classes/dao/clinic_publicholidays.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_publicholidayinfo.class.php';

$dao = new ClinicPublicHolidays();

$template->assign('public_holidays_base_url', clinicEntityReturnUrl('public-holidays'));

function phAddRedirect($notice = '')
{
    $staffQuery = $notice !== '' ? 'notice=' . urlencode($notice) : '';
    $adminQuery = 'op=clinic_admin&act=public-holidays&mod=list' . ($notice !== '' ? '&notice=' . urlencode($notice) : '');
    clinicEntityReturnRedirect('public-holidays', $staffQuery, $adminQuery);
}

function phAddMessage($key, $fallback = '')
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
if (!$template->getTemplateVars('public_holiday_form_action')) {
    $template->assign('public_holiday_form_action', $addUrl);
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

    $amessages['add_new'] ?? 'Thêm mới'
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
$template->assign('currentTab', 2);

/*
 * Default form
 */
$form = array(
    'holiday_month' => (int)date('m'),
    'holiday_day'   => (int)date('d'),
    'title'         => '',
    'is_active'     => 1,
);

$error = array();

/*
 * Submit add
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $month = (int)$request->element('holiday_month');
    $day   = (int)$request->element('holiday_day');
    $title = trim((string)$request->element('title'));

    /*
     * Quan trọng:
     * Nếu form không gửi is_active thì mặc định là 1.
     * Tránh bị lưu is_active = 0 rồi list không hiện.
     */
    $activeRaw = $request->element('is_active');

    if ($activeRaw === '' || $activeRaw === null) {
        $active = 1;
    } else {
        $active = (int)$activeRaw;
    }

    if ($active !== 0 && $active !== 1) {
        $active = 1;
    }

    $form = array(
        'holiday_month' => $month,
        'holiday_day'   => $day,
        'title'         => $title,
        'is_active'     => $active,
    );

    if ($month < 1 || $month > 12) {
        $error[] = phAddMessage('clinic_holiday_invalid_date', 'Tháng không hợp lệ.');
    }

    if ($day < 1 || $day > 31) {
        $error[] = phAddMessage('clinic_holiday_invalid_date', 'Ngày không hợp lệ.');
    }

    /*
     * Dùng năm 2024 để cho phép 29/02.
     */
    if ($month >= 1 && $month <= 12 && $day >= 1 && $day <= 31 && !checkdate($month, $day, 2024)) {
        $error[] = phAddMessage('clinic_holiday_invalid_date', 'Ngày/tháng không tồn tại.');
    }

    if ($title === '') {
        $error[] = phAddMessage('clinic_holiday_invalid_input', 'Vui lòng nhập mô tả ngày lễ.');
    }

    /*
     * Không cho trùng ngày/tháng nếu bản ghi chưa bị xóa mềm.
     */
    if (!$error) {
        $exists = $dao->select(
            'id',
            "`holiday_month` = '$month' AND `holiday_day` = '$day' AND `is_active` <> -1",
            array(),
            0,
            1
        );

        if ($exists && isset($exists[0])) {
            $error[] = phAddMessage('clinic_holiday_duplicate', 'Ngày lễ này đã tồn tại.');
        }
    }

    if ($error) {
        if (function_exists('clinicWriteAuditLog')) {
            clinicWriteAuditLog(
                method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0,
                'create',
                'public_holiday',
                0,
                json_encode(array(
                    'month' => $month,
                    'day' => $day,
                    'title' => $title,
                    'errors' => $error,
                    'success' => false
                ), JSON_UNESCAPED_UNICODE)
            );
        }
    }

    if (!$error) {
        include_once ROOT_PATH . 'classes/data/textfilter.class.php';

        $textFilter = new TextFilter();

        $slug = $textFilter->urlize($title, false, '-');

        if ($slug === '') {
            $slug = 'ngay-le';
        }

        $i = 0;
        $dup = 1;

        while ($dup) {
            $test = $slug . ($i ? '-' . $i : '');
            $dup = $dao->checkDuplicate($test, 'slug');

            if ($dup) {
                $i++;
            }
        }

        $slug .= $i ? '-' . $i : '';

        $info = new ClinicPublicHolidayInfo(
            $month,
            $day,
            $title,
            $active,
            date('Y-m-d H:i:s'),
            0,
            $slug
        );

        $newId = $dao->addData($info);

        if ($newId) {
            if (function_exists('clinicWriteAuditLog')) {
                clinicWriteAuditLog(
                    method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0,
                    'create',
                    'public_holiday',
                    $newId,
                    json_encode(array(
                        'title'   => $title,
                        'month'   => $month,
                        'day'     => $day,
                        'active'  => $active,
                        'success' => true
                    ), JSON_UNESCAPED_UNICODE)
                );
            }

            phAddRedirect('add-success');
        }

        $error[] = $amessages['save_error'] ?? phAddMessage('clinic_holiday_error', 'Không thể lưu dữ liệu.');
        if (function_exists('clinicWriteAuditLog')) {
            clinicWriteAuditLog(
                method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0,
                'create',
                'public_holiday',
                0,
                json_encode(array(
                    'title'   => $title,
                    'month'   => $month,
                    'day'     => $day,
                    'active'  => $active,
                    'success' => false
                ), JSON_UNESCAPED_UNICODE)
            );
        }
    }

    $template->assign('error', $error);
}

$template->assign('form', $form);
$template->assign('admin_clinic_action', 'add');

$templateFile = 'public-holidays.tpl.html';