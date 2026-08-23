<?php
/*************************************************************************
Public Holidays List
----------------------------------------------------------------
DeraCMS 4.0 Project
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages;

adminClinicSetTemplateContext($template);

if (!isset($mod) || $mod === '') {
    $mod = 'list';
}

if (!isset($clinicUserInfo) || !($clinicUserInfo instanceof ClinicUserInfo)) {
    header('Location: /' . clinicAdminScript());
    exit;
}

$clinicUserInfo->checkPermission('public-holidays', 'view');

include_once ROOT_PATH . 'classes/dao/clinic_publicholidays.class.php';

$dao = new ClinicPublicHolidays();

$adminListUrl  = clinicEntityReturnUrl('public-holidays', '', 'op=clinic_admin&act=public-holidays&mod=list');
$adminAddUrl   = clinicEntityReturnUrl('public-holidays', 'mod=add', 'op=clinic_admin&act=public-holidays&mod=add');
$adminCleanUrl = clinicEntityReturnUrl('public-holidays', 'mod=cleantrash', 'op=clinic_admin&act=public-holidays&mod=cleantrash');

/*
 * Top navigation
 */
$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển'
        => '/' . clinicAdminScript() . '?op=dashboard',

    $amessages['manage_website'] ?? 'Quản lý website'
        => '/' . clinicAdminScript() . '?op=manage',

    $amessages['manage_public_holidays'] ?? 'Ngày lễ'
        => $adminListUrl,

    $amessages['list_item'] ?? 'Danh sách'
        => ''
);

$template->assign('topNav', $topNav);

/*
 * Tabs
 */
$listTabs = array(
    $amessages['list_item'] ?? 'Danh sách' => $adminListUrl,
    $amessages['add_new'] ?? 'Thêm mới'    => $adminAddUrl,
    $amessages['clean_trash'] ?? 'Dọn rác' => $adminCleanUrl
);

$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

/*
 * Notice
 */
$notice = strtolower(trim((string)$request->element('notice')));

$phMessages = function ($key, $fallback = '') use ($amessages, $messages) {
    if (isset($amessages[$key]) && $amessages[$key] !== '') {
        return $amessages[$key];
    }
    if (isset($messages[$key]) && $messages[$key] !== '') {
        return $messages[$key];
    }
    return $fallback;
};

if ($notice === 'add-success') {
    $template->assign('success_message', $phMessages('clinic_holiday_saved', 'Thêm ngày lễ thành công.'));
} elseif ($notice === 'edit-success') {
    $template->assign('success_message', $phMessages('clinic_holiday_updated', 'Cập nhật ngày lễ thành công.'));
} elseif ($notice === 'delete-success') {
    $template->assign('success_message', $phMessages('clinic_holiday_deleted', 'Đã chuyển ngày lễ vào thùng rác.'));
} elseif ($notice === 'restore-success') {
    $template->assign('success_message', $phMessages('clinic_holiday_restored', 'Đã khôi phục ngày lễ.'));
} elseif ($notice === 'clean-success') {
    $template->assign('success_message', $phMessages('clinic_holiday_cleaned', 'Đã xóa vĩnh viễn ngày lễ.'));
} elseif ($notice === 'add-fail') {
    $template->assign('error_message', $phMessages('clinic_holiday_error', 'Không thể thêm ngày lễ.'));
} elseif ($notice === 'edit-fail') {
    $template->assign('error_message', $phMessages('clinic_holiday_error', 'Không thể cập nhật ngày lễ.'));
} elseif ($notice === 'delete-fail') {
    $template->assign('error_message', $phMessages('clinic_holiday_error', 'Không thể xóa ngày lễ.'));
} elseif ($notice === 'restore-fail') {
    $template->assign('error_message', $phMessages('clinic_holiday_restore_failed', 'Không thể khôi phục ngày lễ.'));
} elseif ($notice === 'clean-fail') {
    $template->assign('error_message', $phMessages('clinic_holiday_clean_failed', 'Không thể dọn thùng rác.'));
}

/*
 * Sort
 */
$allowSortKeys = array('id', 'holiday_month', 'holiday_day', 'title', 'is_active');

$sortKey = trim((string)$request->element('sk'));

if ($sortKey === '') {
    $sortKey = 'holiday_month';
}

if (!in_array($sortKey, $allowSortKeys)) {
    $sortKey = 'holiday_month';
}

$sortDirection = strtoupper(trim((string)$request->element('sd')));

if ($sortDirection !== 'ASC' && $sortDirection !== 'DESC') {
    $sortDirection = 'ASC';
}

$template->assign('sk', $sortKey);
$template->assign('sd', $sortDirection);
$items_per_page = (int)$request->element('ipp');

if ($items_per_page <= 0) {
    $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE;
}

$page = (int)$request->element('pg', 1);

if ($page <= 0) {
    $page = 1;
}

$template->assign('ipp', $items_per_page);
$template->assign('pg', $page);

$condition = '`is_active` = 1';

$rowsPages = $dao->getNumItems('id', $condition, $items_per_page);

$totalPages = isset($rowsPages['pages']) ? (int)$rowsPages['pages'] : 1;

if ($totalPages <= 0) {
    $totalPages = 1;
}

if ($page > $totalPages) {
    $page = $totalPages;
}

$pagination = '';

if ($totalPages > 1) {
    $adminPagerBase = 'op=clinic_admin&act=public-holidays&mod=list'
        . '&ipp=' . (int)$items_per_page
        . '&sk=' . urlencode($sortKey)
        . '&sd=' . urlencode($sortDirection);

    $makePageUrl = function ($targetPage) use ($adminPagerBase) {
        return clinicEntityReturnUrl(
            'public-holidays',
            '',
            $adminPagerBase . '&pg=' . max(1, (int)$targetPage)
        );
    };

    $startPage = max(1, $page - 2);
    $endPage = min($totalPages, $page + 2);

    $pagination .= '<nav class="admin-pagination" aria-label="Phân trang ngày lễ">';

    if ($page > 1) {
        $pagination .= '<a href="' . htmlspecialchars($makePageUrl($page - 1), ENT_QUOTES, 'UTF-8') . '">&laquo;</a>';
    }

    if ($startPage > 1) {
        $pagination .= '<a href="' . htmlspecialchars($makePageUrl(1), ENT_QUOTES, 'UTF-8') . '">1</a>';

        if ($startPage > 2) {
            $pagination .= '<span class="admin-pagination__ellipsis">...</span>';
        }
    }

    for ($i = $startPage; $i <= $endPage; $i++) {
        if ($i === (int)$page) {
            $pagination .= '<span class="active">' . $i . '</span>';
        } else {
            $pagination .= '<a href="' . htmlspecialchars($makePageUrl($i), ENT_QUOTES, 'UTF-8') . '">' . $i . '</a>';
        }
    }

    if ($endPage < $totalPages) {
        if ($endPage < $totalPages - 1) {
            $pagination .= '<span class="admin-pagination__ellipsis">...</span>';
        }

        $pagination .= '<a href="' . htmlspecialchars($makePageUrl($totalPages), ENT_QUOTES, 'UTF-8') . '">' . $totalPages . '</a>';
    }

    if ($page < $totalPages) {
        $pagination .= '<a href="' . htmlspecialchars($makePageUrl($page + 1), ENT_QUOTES, 'UTF-8') . '">&raquo;</a>';
    }

    $pagination .= '</nav>';
}

$template->assign('pagination', $pagination);
$template->assign('rowsPages', $rowsPages);
/*
 * Load list
 * Quan trọng: list chính chỉ lấy is_active = 1
 */
$holidayRows = array();

$rows = $dao->select(
    '*',
    $condition,
    array(
        'holiday_month' => 'ASC',
        'holiday_day'   => 'ASC',
        'id'            => 'DESC'
    ),
    ($page - 1) * $items_per_page,
    $items_per_page
);

if ($rows && is_array($rows)) {
    foreach ($rows as $r) {
        $obj = $dao->rowToInfo($r);

        $month = (int)$obj->getHolidayMonth();
        $day   = (int)$obj->getHolidayDay();

        $id = (int)$obj->getId();

        $holidayRows[] = array(
            'id'         => $id,
            'date'       => str_pad($day, 2, '0', STR_PAD_LEFT) . '/' . str_pad($month, 2, '0', STR_PAD_LEFT),
            'title'      => trim((string)$obj->getTitle()),
            'month'      => $month,
            'day'        => $day,
            'is_active'  => (int)$obj->getIsActive(),
            'edit_url'   => clinicEntityReturnUrl('public-holidays', 'mod=edit&id=' . $id, 'op=clinic_admin&act=public-holidays&mod=edit&id=' . $id),
            'delete_url' => clinicEntityReturnUrl('public-holidays', 'mod=delete&id=' . $id, 'op=clinic_admin&act=public-holidays&mod=delete&id=' . $id),
        );
    }
}

$template->assign('holiday_rows', $holidayRows);
$template->assign('admin_clinic_action', 'list');

$canAdd    = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('public-holidays', 'add') === 1;
$canEdit   = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('public-holidays', 'edit') === 1;
$canDelete = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('public-holidays', 'delete') === 1;
$canClean  = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('public-holidays', 'clean') === 1;
$template->assign('can_add', $canAdd ? 1 : 0);
$template->assign('can_edit', $canEdit ? 1 : 0);
$template->assign('can_delete', $canDelete ? 1 : 0);
$template->assign('can_clean', $canClean ? 1 : 0);

if (!$template->getTemplateVars('public_holiday_form_action')) {
    $template->assign('public_holiday_form_action', $adminAddUrl);
}
if (!$template->getTemplateVars('public_holiday_back_url')) {
    $template->assign('public_holiday_back_url', $adminListUrl);
}
if (!$template->getTemplateVars('public_holiday_cleantrash_url')) {
    $template->assign('public_holiday_cleantrash_url', $adminCleanUrl);
}

$templateFile = 'public-holidays.tpl.html';