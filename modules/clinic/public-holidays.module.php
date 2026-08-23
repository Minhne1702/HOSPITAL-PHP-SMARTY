<?php
/*************************************************************************
Clinic Public Holidays - Staff
**************************************************************************/

$templateFile = 'public-holidays.tpl.html';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

if ($clinicUserId <= 0) {
    return;
}

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $messages;

$_SESSION['template'] = 'clinic';
$userTemplate = 'clinic';
$template_dir = array(ROOT_PATH . TEMPLATE_PATH . '/clinic/');
$template->assign('userTemplate', 'clinic');

$clinicUserInfo->checkPermission('public-holidays', 'view');

include_once ROOT_PATH . 'classes/dao/clinic_publicholidays.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_publicholidayinfo.class.php';

$dao = new ClinicPublicHolidays();

$baseUrl = clinicEntityReturnUrl('public-holidays');
$template->assign('public_holidays_base_url', $baseUrl);

/* --------------------------------------------------
 * Permission
 * -------------------------------------------------- */

$canAdd    = false;
$canEdit   = false;
$canDelete = false;
$canClean  = false;

try {
    $clinicUserInfo->checkPermission('public-holidays', 'add');
    $canAdd = true;
} catch (Throwable $e) {}

try {
    $clinicUserInfo->checkPermission('public-holidays', 'edit');
    $canEdit = true;
} catch (Throwable $e) {}

try {
    $clinicUserInfo->checkPermission('public-holidays', 'delete');
    $canDelete = true;
} catch (Throwable $e) {}

try {
    $clinicUserInfo->checkPermission('public-holidays', 'clean');
    $canClean = true;
} catch (Throwable $e) {}

$uriQuery = array();
$uriParts = parse_url($_SERVER['REQUEST_URI']);

if (!empty($uriParts['query'])) {
    parse_str($uriParts['query'], $uriQuery);
}

$action = strtolower(trim((string)($uriQuery['action'] ?? '')));
$itemId = (int)($uriQuery['id'] ?? 0);



if ($action === 'create') {
    $clinicUserInfo->checkPermission('public-holidays', 'add');

    $_GET['mod'] = 'add';
    $template->assign('admin_clinic_action', 'add');
    $template->assign('public_holiday_form_action', '/public-holidays?action=create');
    $template->assign('public_holiday_back_url', '/public-holidays');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/public-holidaysadd.module.php';
    return;
}

if ($action === 'edit' && $itemId > 0) {
    $clinicUserInfo->checkPermission('public-holidays', 'edit');

    $_GET['id'] = $itemId;
    $_GET['mod'] = 'edit';
    $template->assign('admin_clinic_action', 'edit');
    $template->assign('public_holiday_form_action', '/public-holidays?action=edit&id=' . $itemId);
    $template->assign('public_holiday_back_url', '/public-holidays');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/public-holidaysedit.module.php';
    return;
}

if ($action === 'delete' && $itemId > 0) {
    $clinicUserInfo->checkPermission('public-holidays', 'delete');

    $_GET['id'] = $itemId;
    $_GET['mod'] = 'delete';
    $template->assign('admin_clinic_action', 'delete');
    $template->assign('public_holiday_delete_action', '/public-holidays?action=delete&id=' . $itemId);
    $template->assign('public_holiday_back_url', '/public-holidays');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/public-holidaysdelete.module.php';
    return;
}

if ($action === 'cleantrash') {
    $clinicUserInfo->checkPermission('public-holidays', 'clean');

    $_GET['mod'] = 'cleantrash';
    $template->assign('admin_clinic_action', 'cleantrash');
    $template->assign('public_holiday_cleantrash_url', '/public-holidays?action=cleantrash');
    $template->assign('public_holiday_restore_url', '/public-holidays?action=cleantrash');
    $template->assign('public_holiday_back_url', '/public-holidays');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/public-holidayscleantrash.module.php';
    return;
}

/* --------------------------------------------------
 * Notice
 * -------------------------------------------------- */

$successMessage = '';
$errorMessage   = '';

$uriQuery = array();
$uriParts = parse_url($_SERVER['REQUEST_URI']);

if (!empty($uriParts['query'])) {
    parse_str($uriParts['query'], $uriQuery);
}

$notice = isset($uriQuery['notice']) ? trim((string)$uriQuery['notice']) : '';

if ($notice !== '') {

    switch ($notice) {

        case 'add-success':
            $successMessage = $messages['clinic_holiday_saved'] ?? 'Thêm ngày lễ thành công.';
            break;

        case 'edit-success':
            $successMessage = $messages['clinic_holiday_updated'] ?? 'Cập nhật ngày lễ thành công.';
            break;

        case 'delete-success':
            $successMessage = $messages['clinic_holiday_deleted'] ?? 'Đã chuyển ngày lễ vào thùng rác.';
            break;

        case 'restore-success':
            $successMessage = $messages['clinic_holiday_restored'] ?? 'Đã khôi phục ngày lễ.';
            break;

        case 'clean-success':
            $successMessage = $messages['clinic_holiday_cleaned'] ?? 'Đã dọn thùng rác.';
            break;

        case 'add-fail':
            $errorMessage = $messages['clinic_holiday_error'] ?? 'Không thể thêm ngày lễ.';
            break;

        case 'edit-fail':
            $errorMessage = $messages['clinic_holiday_error'] ?? 'Không thể cập nhật ngày lễ.';
            break;

        case 'delete-fail':
            $errorMessage = $messages['clinic_holiday_error'] ?? 'Không thể xóa ngày lễ.';
            break;

        case 'restore-fail':
            $errorMessage = $messages['clinic_holiday_restore_failed'] ?? 'Không thể khôi phục ngày lễ.';
            break;

        case 'clean-fail':
            $errorMessage = $messages['clinic_holiday_clean_failed'] ?? 'Không thể dọn thùng rác.';
            break;
    }
}

/* --------------------------------------------------
 * Pagination
 * -------------------------------------------------- */

$items_per_page = (int)$request->element('ipp');

if ($items_per_page <= 0) {
    $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE;
}

$page = (int)$request->element('pg', 1);

if ($page <= 0) {
    $page = 1;
}

$condition = "`is_active` = 1";

$rowsPages = $dao->getNumItems(
    'id',
    $condition,
    $items_per_page
);

$totalRows = isset($rowsPages['rows']) ? (int)$rowsPages['rows'] : 0;

$totalPages = isset($rowsPages['pages']) ? (int)$rowsPages['pages'] : 1;

if ($totalPages <= 0) {
    $totalPages = 1;
}

if ($page > $totalPages) {
    $page = $totalPages;
}

/* --------------------------------------------------
 * List
 * -------------------------------------------------- */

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

if ($rows) {

    foreach ($rows as $r) {

        $obj = $dao->rowToInfo($r);

        $holidayRows[] = array(

            'id'       => $obj->getId(),
'edit_url'   => '/public-holidays?action=edit&id=' . (int)$obj->getId(),
'delete_url' => '/public-holidays?action=delete&id=' . (int)$obj->getId(),
            'date'      => sprintf(
                '%02d/%02d',
                $obj->getHolidayDay(),
                $obj->getHolidayMonth()
            ),

            'title'     => $obj->getTitle(),

            'is_active' => $obj->getIsActive()

        );
    }
}

/* --------------------------------------------------
 * Pagination HTML
 * -------------------------------------------------- */

$pagination = '';

if ($totalPages > 1) {

    $baseParams = array(
        'ipp' => $items_per_page
    );

    $makePageUrl = function ($targetPage) use ($baseParams, $baseUrl) {

        $params = $baseParams;
        $params['pg'] = $targetPage;

        return $baseUrl . '?' . http_build_query($params);
    };

    $startPage = max(1, $page - 2);
    $endPage   = min($totalPages, $page + 2);

    $pagination .= '<nav class="admin-pagination">';

    if ($page > 1) {

        $pagination .= '<a href="' .
            htmlspecialchars($makePageUrl($page - 1), ENT_QUOTES, 'UTF-8')
            . '">&laquo;</a>';
    }

    if ($startPage > 1) {

        $pagination .= '<a href="' .
            htmlspecialchars($makePageUrl(1), ENT_QUOTES, 'UTF-8')
            . '">1</a>';

        if ($startPage > 2) {
            $pagination .= '<span class="admin-pagination__ellipsis">...</span>';
        }
    }

    for ($i = $startPage; $i <= $endPage; $i++) {

        if ($i == $page) {

            $pagination .= '<span class="active">' . $i . '</span>';

        } else {

            $pagination .= '<a href="' .
                htmlspecialchars($makePageUrl($i), ENT_QUOTES, 'UTF-8')
                . '">' . $i . '</a>';
        }
    }

    if ($endPage < $totalPages) {

        if ($endPage < ($totalPages - 1)) {

            $pagination .= '<span class="admin-pagination__ellipsis">...</span>';
        }

        $pagination .= '<a href="' .
            htmlspecialchars($makePageUrl($totalPages), ENT_QUOTES, 'UTF-8')
            . '">' . $totalPages . '</a>';
    }

    if ($page < $totalPages) {

        $pagination .= '<a href="' .
            htmlspecialchars($makePageUrl($page + 1), ENT_QUOTES, 'UTF-8')
            . '">&raquo;</a>';
    }

    $pagination .= '</nav>';
}

/* --------------------------------------------------
 * Assign
 * -------------------------------------------------- */

$template->assign('holiday_rows', $holidayRows);

$template->assign('pagination', $pagination);

$template->assign('rowsPages', $rowsPages);

$template->assign('success_message', $successMessage);

$template->assign('error_message', $errorMessage);

$template->assign('can_add', $canAdd ? 1 : 0);

$template->assign('can_edit', $canEdit ? 1 : 0);

$template->assign('can_delete', $canDelete ? 1 : 0);

$template->assign('can_clean', $canClean ? 1 : 0);



$template->assign('admin_clinic_action', 'list');