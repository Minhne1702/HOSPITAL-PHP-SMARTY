<?php
/*************************************************************************
Doctors List
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd                                  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'includes/admin/functions.inc.php';
global $clinicUserInfo;
$clinicUserInfo->checkPermission('doctors', 'view');

# Allowed sort keys - prevent SQL injection
$allow_sort_keys = array('id','full_name','specialty','is_active','created_at');
$sort_key = $request->element('sk','id');
if(!in_array($sort_key,$allow_sort_keys)) $sort_key='id';
$template->assign('sk',$sort_key);
$sort_direction = $request->element('sd','DESC');
$template->assign('sd',$sort_direction);

# Top navigation
$topNav = array($amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
                $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
                $amessages['manage_doctors'] => '/' . clinicAdminScript() . '?op=manage&act=doctors',
                $amessages['list_item'] => '');
$template->assign('topNav', $topNav);
# Tabs
$tabLink = '/' . clinicAdminScript() . '?op=manage&act=doctors';
$listTabs = array($amessages['list_item'] => $tabLink . '&mod=list',
                $amessages['add_new'] => $tabLink . '&mod=add',
                'Import Excel' => $tabLink . '&mod=import',
                $amessages['clean_trash'] => $tabLink . '&mod=cleantrash');
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_users.class.php');

$doctorsDao = new ClinicDoctors();
$usersDao = new ClinicUsers();

$successMessage = '';
$errorMessage = '';

// Handle notice from redirect
$notice = trim((string)$request->element('notice'));
if ($notice !== '') {
    $noticeMap = array(
        'add-success'    => $amessages['doctor_add_success'] ?? 'Đã thêm bác sĩ thành công.',
        'edit-success'   => $amessages['doctor_edit_success'] ?? 'Đã cập nhật thông tin bác sĩ.',
        'delete-success' => $amessages['doctor_delete_success'] ?? 'Đã ẩn bác sĩ khỏi danh sách.',
        'delete-fail'    => $amessages['doctor_delete_fail'] ?? 'Không thể ẩn bác sĩ.',
        'restore-success'=> $amessages['doctor_restore_success'] ?? 'Đã khôi phục bác sĩ.',
        'restore-fail'   => $amessages['doctor_restore_fail'] ?? 'Không thể khôi phục bác sĩ.',
        'clean-success'  => $amessages['doctor_clean_success'] ?? 'Đã xóa vĩnh viễn bác sĩ.',
        'clean-fail'     => $amessages['doctor_clean_fail'] ?? 'Không thể xóa bác sĩ.',
    );
    if (isset($noticeMap[$notice])) {
        if (strpos($notice, 'fail') !== false) {
            $errorMessage = $noticeMap[$notice];
        } else {
            $successMessage = $noticeMap[$notice];
        }
    }
}

$filter = array(
    'q' => trim((string)$request->element('q')),
    'specialty' => trim((string)$request->element('specialty')),
    'status' => strtolower(trim((string)$request->element('status'))),
);

// Mặc định danh sách chính chỉ hiện bác sĩ đang hoạt động
if ($filter['status'] === '') {
    $filter['status'] = 'active';
}

if (!in_array($filter['status'], array('active', 'inactive', 'all'), true)) {
    $filter['status'] = 'active';
}

if ($filter['status'] === 'inactive') {
    $sqlCondition = "`is_active` = 0";
} elseif ($filter['status'] === 'all') {
    $sqlCondition = "1>0";
} else {
    $sqlCondition = "`is_active` = 1";
}
if ($filter['q'] !== '') {
    $q = addslashes($filter['q']);
    $sqlCondition .= " AND (`full_name` LIKE '%$q%' OR `doctor_code` LIKE '%$q%' OR `degree` LIKE '%$q%')";
}

$kw = $filter['q'];

$allowedIpp = array(5, 10, 15, 20, 25, 50, 100, 200, 500);

$items_per_page = $request->element('ipp') ? (int)$request->element('ipp') : DEFAULT_ADMIN_ROWS_PER_PAGE;

if (!in_array($items_per_page, $allowedIpp)) {
    $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE;
}

$page = $request->element('pg') ? (int)$request->element('pg') : 1;
if ($page < 1) {
    $page = 1;
}

$rowsPages = $doctorsDao->getNumItems('id', $sqlCondition, $items_per_page);
if (!$rowsPages || !is_array($rowsPages)) {
    $rowsPages = array('rows' => 0, 'pages' => 1);
}

$rows = isset($rowsPages['rows']) ? (int)$rowsPages['rows'] : 0;
$pages = isset($rowsPages['pages']) ? (int)$rowsPages['pages'] : 1;

if ($pages < 1) $pages = 1;
if ($page > $pages) $page = $pages;

$start_num = ($page - 1) * $items_per_page + 1;

$template->assign('ipp', $items_per_page);
$template->assign('pg', $page);
$template->assign('rowsPages', $rowsPages);
$template->assign('rows', $rows);
$template->assign('pages', $pages);
$template->assign('startNum', $start_num);

$baseParams = 'op=clinic_admin'
    . '&act=doctors'
    . '&mod=list'
    . '&q=' . urlencode($kw)
    . '&specialty=' . urlencode($filter['specialty'])
    . '&status=' . urlencode($filter['status'])
    . '&ipp=' . (int)$items_per_page
    . '&sk=' . urlencode($sort_key)
    . '&sd=' . urlencode($sort_direction);

$pagerUrl = '/admin.php?' . $baseParams . '&pg=';

$rowsPageUrl = '/admin.php?op=clinic_admin'
    . '&act=doctors'
    . '&mod=list'
    . '&q=' . urlencode($kw)
    . '&specialty=' . urlencode($filter['specialty'])
    . '&status=' . urlencode($filter['status'])
    . '&sk=' . urlencode($sort_key)
    . '&sd=' . urlencode($sort_direction)
    . '&pg=1'
    . '&ipp=';

$template->assign('optionPager', optionPager($pagerUrl, $pages, $page));
$template->assign('optionRowsPerPage', optionRowsPerPage($items_per_page));
$template->assign('rowsPageUrl', $rowsPageUrl);

$template->assign('pagerUrlFirst', $pagerUrl . 1);
$template->assign('pagerUrlPrev', $pagerUrl . max(1, $page - 1));
$template->assign('pagerUrlNext', $pagerUrl . min($pages, $page + 1));
$template->assign('pagerUrlLast', $pagerUrl . $pages);

$doctorObjects = $doctorsDao->getObjects($page,$sqlCondition,array($sort_key=>$sort_direction),$items_per_page);
if (!$doctorObjects) {
    $doctorObjects = array();
}

$specRows = adminClinicLoadSpecialtyPickerRows();
$specialtyOptions = $specRows;
$usersCache = array();
$doctors = array();

foreach ($doctorObjects as $doctorObject) {
    $doctorId = (int)$doctorObject->getId();
    if ($doctorId <= 0) {
        continue;
    }

    $specPick = adminClinicDoctorSpecialtyDisplayAndPickerId((string)$doctorObject->getSpecialty(), $specRows);
    $specialtyLabel = trim((string)$specPick['display']);
    if ($specialtyLabel === '') {
        $specialtyLabel = 'Chưa phân loại';
    }
    $specialtyFilterId = (int)$specPick['picker_id'];

    $fullName = trim((string)$doctorObject->getFullName());
    $doctorCode = trim((string)$doctorObject->getDoctorCode());
    $degree = trim((string)$doctorObject->getDegree());
    $isActive = ((int)$doctorObject->getIsActive() === 1) ? 1 : 0;
    $userId = (int)$doctorObject->getUserId();

    if ($filter['specialty'] !== '') {
        $fs = trim((string)$filter['specialty']);
        if ($fs !== '' && ctype_digit($fs)) {
            if ((string)$specialtyFilterId !== (string)(int)$fs) {
                continue;
            }
        } elseif (strcasecmp($specialtyLabel, $fs) !== 0) {
            continue;
        }
    }
    $linkedUser = null;
    if ($userId > 0) {
        if (!isset($usersCache[$userId])) {
            $usersCache[$userId] = $usersDao->getObject($userId);
        }
        $linkedUser = $usersCache[$userId];
    }

    $phone = '';
    if ($linkedUser) {
        $phone = trim((string)$linkedUser->getPhone());
    }

    $doctors[] = array(
        '_id' => $doctorId,
        'doctor_code' => $doctorCode,
        'full_name' => $fullName ? $fullName : 'Bác sĩ',
        'specialty' => $specialtyLabel,
        'degree' => $degree !== '' ? $degree : 'BS',
        'phone' => $phone,
        'rating' => '5.0',
        'review_count' => 0,
        'is_active' => $isActive,
        'avatar' => '',
    );
}

$doctorScheduleRequests = array();

$template->assign('doctors', $doctors);
$template->assign('filter', $filter);
$template->assign('specialties', $specialtyOptions);
$template->assign('doctor_schedule_requests', $doctorScheduleRequests);

if ($successMessage !== '') {
    $template->assign('success_message', $successMessage);
}
if ($errorMessage !== '') {
    $template->assign('error_message', $errorMessage);
}

$canAdd    = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('doctors', 'add') === 1;
$canEdit   = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('doctors', 'edit') === 1;
$canDelete = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('doctors', 'delete') === 1;
$canClean  = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('doctors', 'clean') === 1;
$template->assign('can_add', $canAdd ? 1 : 0);
$template->assign('can_edit', $canEdit ? 1 : 0);
$template->assign('can_delete', $canDelete ? 1 : 0);
$template->assign('can_clean', $canClean ? 1 : 0);

$templateFile = 'doctors.tpl.html';

