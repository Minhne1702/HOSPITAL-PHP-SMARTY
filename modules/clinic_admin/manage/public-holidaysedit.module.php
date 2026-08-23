<?php
/*************************************************************************
Public Holidays Edit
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

$clinicUserInfo->checkPermission('public-holidays', 'edit');

include_once ROOT_PATH . 'classes/dao/clinic_publicholidays.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_publicholidayinfo.class.php';

$dao = new ClinicPublicHolidays();

$template->assign('public_holidays_base_url', clinicEntityReturnUrl('public-holidays'));

function phEditRedirect($notice = '')
{
    $staffQuery = $notice !== '' ? 'notice=' . urlencode($notice) : '';
    $adminQuery = 'op=clinic_admin&act=public-holidays&mod=list' . ($notice !== '' ? '&notice=' . urlencode($notice) : '');
    clinicEntityReturnRedirect('public-holidays', $staffQuery, $adminQuery);
}

function phEditMessage($key, $fallback = '')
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
    $itemId = (int)$request->element('id');
    $template->assign(
        'public_holiday_form_action',
        clinicEntityReturnUrl('public-holidays', 'mod=edit&id=' . $itemId, 'op=clinic_admin&act=public-holidays&mod=edit&id=' . $itemId)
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

    $amessages['edit'] ?? 'Sửa'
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
    phEditRedirect('edit-fail');
}

/*
 * ClinicPublicHolidays không có getObject(),
 * nên lấy bằng select() rồi chuyển qua rowToInfo().
 */
$rows = $dao->select(
    '*',
    "`id` = '$itemId' AND `is_active` <> -1",
    array(),
    0,
    1
);

if (!$rows || !isset($rows[0])) {
    phEditRedirect('edit-fail');
}

$obj = $dao->rowToInfo($rows[0]);

/*
 * Form mặc định từ DB
 */
$item = array(
    'id'       => $itemId,
    'month'     => (int)$obj->getHolidayMonth(),
    'day'       => (int)$obj->getHolidayDay(),
    'title'     => trim((string)$obj->getTitle()),
    'is_active' => (int)$obj->getIsActive(),
    'slug'      => method_exists($obj, 'getSlug') ? trim((string)$obj->getSlug()) : '',
);

$error = array();

/*
 * Submit edit
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $postId = (int)$request->element('id');

    if ($postId !== $itemId) {
        phEditRedirect('edit-fail');
    }

    $month = (int)$request->element('holiday_month');
    $day   = (int)$request->element('holiday_day');
    $title = trim((string)$request->element('title'));

    /*
     * QUAN TRỌNG:
     * Nếu form không gửi is_active thì mặc định là 1.
     * Tránh edit xong bị lưu is_active = 0.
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

    $item = array(
        'id'       => $itemId,
        'month'     => $month,
        'day'       => $day,
        'title'     => $title,
        'is_active' => $active,
        'slug'      => '',
    );

    if ($month < 1 || $month > 12) {
        $error[] = phEditMessage('clinic_holiday_invalid_date', 'Tháng không hợp lệ.');
    }

    if ($day < 1 || $day > 31) {
        $error[] = phEditMessage('clinic_holiday_invalid_date', 'Ngày không hợp lệ.');
    }

    /*
     * Dùng năm 2024 để cho phép ngày 29/02.
     */
    if ($month >= 1 && $month <= 12 && $day >= 1 && $day <= 31 && !checkdate($month, $day, 2024)) {
        $error[] = phEditMessage('clinic_holiday_invalid_date', 'Ngày/tháng không tồn tại.');
    }

    if ($title === '') {
        $error[] = phEditMessage('clinic_holiday_invalid_input', 'Vui lòng nhập mô tả ngày lễ.');
    }

    /*
     * Không cho trùng ngày/tháng với bản ghi khác chưa xóa.
     */
    if (!$error) {
        $exists = $dao->select(
            'id',
            "`holiday_month` = '$month'
             AND `holiday_day` = '$day'
             AND `is_active` <> -1
             AND `id` <> '$itemId'",
            array(),
            0,
            1
        );

        if ($exists && isset($exists[0])) {
            $error[] = phEditMessage('clinic_holiday_duplicate', 'Ngày lễ này đã tồn tại.');
        }
    }

    if ($error) {
        if (function_exists('clinicWriteAuditLog')) {
            clinicWriteAuditLog(
                method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0,
                'update',
                'public_holiday',
                $itemId,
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

        $slugInput = trim((string)$request->element('slug'));

        if ($slugInput === '') {
            $slugInput = $title;
        }

        $slug = $textFilter->urlize($slugInput, false, '-');

        if ($slug === '') {
            $slug = 'ngay-le';
        }

        $i = 0;
        $dup = 1;

        while ($dup) {
            $test = $slug . ($i ? '-' . $i : '');
            $dup = $dao->checkDuplicate($test, 'slug', "`id` <> '$itemId'");

            if ($dup) {
                $i++;
            }
        }

        $slug .= $i ? '-' . $i : '';

        $createdAt = method_exists($obj, 'getCreatedAt')
            ? (string)$obj->getCreatedAt()
            : date('Y-m-d H:i:s');

        $upd = new ClinicPublicHolidayInfo(
            $month,
            $day,
            $title,
            $active,
            $createdAt,
            $itemId,
            $slug
        );

        $updated = $dao->updateData($upd, $itemId);

        if ($updated) {
            if (function_exists('clinicWriteAuditLog')) {
                clinicWriteAuditLog(
                    method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0,
                    'update',
                    'public_holiday',
                    $itemId,
                    json_encode(array(
                        'title'   => $title,
                        'month'   => $month,
                        'day'     => $day,
                        'active'  => $active,
                        'success' => true
                    ), JSON_UNESCAPED_UNICODE)
                );
            }

            phEditRedirect('edit-success');
        }

        $error[] = $amessages['save_error'] ?? phEditMessage('clinic_holiday_error', 'Không thể lưu dữ liệu.');
        if (function_exists('clinicWriteAuditLog')) {
            clinicWriteAuditLog(
                method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0,
                'update',
                'public_holiday',
                $itemId,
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

/*
 * Assign template
 */
$template->assign('id', $itemId);
$template->assign('item', $item);
$template->assign('admin_clinic_action', 'edit');

$templateFile = 'public-holidays.tpl.html';