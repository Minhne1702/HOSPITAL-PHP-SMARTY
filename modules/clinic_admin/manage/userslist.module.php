<?php
/*************************************************************************
Users List
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd                                  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
include_once ROOT_PATH . 'includes/admin/functions.inc.php';
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';

global $clinicUserInfo;
$clinicUserInfo->checkPermission('users', 'view');
global $amessages, $template, $request;

# Top navigation
$topNav = array($amessages['dash_board']  => '/' . clinicAdminScript() . '?op=dashboard',
                $amessages['sidebar_section_users'] => '/' . clinicAdminScript() . '?op=manage',
                $amessages['sidebar_menu_accounts'] => '');
$template->assign('topNav', $topNav);
# Tabs
$tabLink = '/' . clinicAdminScript() . '?op=manage&act=users';
$listTabs = array($amessages['list_item'] => $tabLink . '&mod=list',
                $amessages['add_new'] => $tabLink . '&mod=add',
                $amessages['clean_trash'] => $tabLink . '&mod=cleantrash');
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';


adminClinicUsersAssignTabs($template, 1);

$clinicUsers = new ClinicUsers();
$roleLabels = adminClinicUsersRoleLabelMap();

$allowedIpp = array(5, 10, 15, 20, 25, 50, 100, 200, 500);

$itemsPerPage = $request->element('ipp') ? (int)$request->element('ipp') : DEFAULT_ADMIN_ROWS_PER_PAGE;

if (!in_array($itemsPerPage, $allowedIpp)) {
    $itemsPerPage = DEFAULT_ADMIN_ROWS_PER_PAGE;
}

$template->assign('ipp', $itemsPerPage);

$page = $request->element('pg') ? (int)$request->element('pg') : 1;
if ($page <= 0) {
    $page = 1;
}
$template->assign('pg', $page);

# Allowed sort keys - prevent SQL injection
$allow_sort_keys = array('id','full_name','role','phone','email','is_active','created_at');
$sortKey = $request->element('sk','id');
if(!in_array($sortKey,$allow_sort_keys)) $sortKey='id';
$template->assign('sk',$sortKey);
$sortDirection = strtoupper((string)$request->element('sd','DESC'));
if (!in_array($sortDirection, array('ASC', 'DESC'), true)) {
    $sortDirection = 'DESC';
}
$template->assign('sd',$sortDirection);

$do = $request->element('doo') ? (string)$request->element('doo') : '';
$template->assign('doo', $do);

$kw = $request->element('kw') ? trim((string)$request->element('kw')) : trim((string)$request->element('q'));
// UI ở users.tpl.html dùng: q, filter_role, filter_status
$filterRole = adminClinicUsersNormalizeRoleCode($request->element('filter_role'), '');
$filterStatus = strtolower(trim((string)$request->element('filter_status')));
if (!in_array($filterStatus, array('', 'active', 'inactive'), true)) {
    $filterStatus = '';
}

// Nếu UI truyền nhầm tên key (search doctor), fallback để không bị “0 kết quả”
$doctorHint = strtolower(trim((string)$request->element('doctor')));
if ($filterRole === '' && in_array($doctorHint, array('1', 'doctor', 'true', 'yes', 'bacsi', 'bác sĩ'), true)) {
    $filterRole = CLINIC_ROLE_DOCTOR;
}

// Normalize các query params hay gặp
$qAlt = $request->element('search');
if ($kw === '' && $qAlt) {
    $kw = trim((string)$qAlt);
}

$filter = array(
    'q' => $kw,
    'role' => $filterRole,
    'status' => $filterStatus,
);
$template->assign('kw', $kw);
$template->assign('filter', $filter);

$resultCode = (int)$request->element('rcode');
$errorCode = (int)$request->element('ecode');
if ($resultCode) {
    $template->assign('result_code', $resultCode);
}
if ($errorCode) {
    $template->assign('error_code', $errorCode);
}

$notice = strtolower(trim((string)$request->element('notice')));
$noticeMap = array(
    'add-success'    => array('success', $amessages['user_add_success']),
    'edit-success'   => array('success', $amessages['user_edit_success']),
    'delete-success' => array('success', $amessages['user_hide_success']),
    'delete-fail'    => array('error', $amessages['user_hide_fail']),
    'clean-success'  => array('success', $amessages['user_clean_success']),
    'clean-fail'     => array('error', $amessages['user_clean_fail']),
    'toggle-fail'    => array('error', $amessages['user_toggle_fail']),
);
if ($notice !== '' && isset($noticeMap[$notice])) {
    if ($noticeMap[$notice][0] === 'success') {
        $template->assign('success_message', $noticeMap[$notice][1]);
    } else {
        $template->assign('error_message', $noticeMap[$notice][1]);
    }
}
if ($notice === '' && $resultCode) {
    if ($resultCode === 1) {
        $template->assign('success_message', $amessages['user_toggle_on']);
    } elseif ($resultCode === 2) {
        $template->assign('success_message', $amessages['user_toggle_off']);
    }
}

$mod = strtolower(trim((string)$request->element('mod', 'list')));
$template->assign('mod', $mod);

if ($mod === 'cleantrash') {
    $condition = "`is_active` = 0";
    $template->assign('currentTab', 3);
} else {
    $condition = "`is_active` = 1";
    $template->assign('currentTab', 1);
}

if ($kw !== '') {
    $kwLower = mb_strtolower($kw, 'UTF-8');

    if ($kwLower === 'bác sĩ' || $kwLower === 'bac si' || $kwLower === 'doctor') {
        $filterRole = CLINIC_ROLE_DOCTOR;
        $filter['role'] = $filterRole;
        $template->assign('filter', $filter);
    } else {
        $safeKw = addslashes($kw);
        $safeKwInt = (int)$kw;

        $condition .= " AND ("
            . "`id` = $safeKwInt"
            . " OR `full_name` LIKE '%$safeKw%'"
            . " OR `email` LIKE '%$safeKw%'"
            . " OR `phone` LIKE '%$safeKw%'"
            . ")";
    }
}
if ($filterRole !== '') {
    $condition .= " AND LOWER(`role`) = '" . addslashes($filterRole) . "'";
}

$rowsPages = $clinicUsers->getNumItems('id', $condition, $itemsPerPage);

if (!$rowsPages || !is_array($rowsPages)) {
    $rowsPages = array('rows' => 0, 'pages' => 1);
}

$rows = isset($rowsPages['rows']) ? (int)$rowsPages['rows'] : 0;
$pages = isset($rowsPages['pages']) ? (int)$rowsPages['pages'] : 1;

if ($pages < 1) $pages = 1;
if ($page < 1) $page = 1;
if ($page > $pages) $page = $pages;

$template->assign('rowsPages', $rowsPages);
$template->assign('rows', $rows);
$template->assign('pages', $pages);
$template->assign('pg', $page);

$baseParams = 'op=clinic_admin'
    . '&act=users'
    . '&mod=' . urlencode($mod)
    . '&q=' . urlencode($kw)
    . '&filter_role=' . urlencode($filterRole)
    . '&filter_status=' . urlencode($filterStatus)
    . '&ipp=' . (int)$itemsPerPage
    . '&sk=' . urlencode($sortKey)
    . '&sd=' . urlencode($sortDirection);

$pagerUrl = '/admin.php?' . $baseParams . '&pg=';
$rowsPageUrl = '/admin.php?op=clinic_admin'
    . '&act=users'
    . '&mod=' . urlencode($mod)
    . '&q=' . urlencode($kw)
    . '&filter_role=' . urlencode($filterRole)
    . '&filter_status=' . urlencode($filterStatus)
    . '&sk=' . urlencode($sortKey)
    . '&sd=' . urlencode($sortDirection)
    . '&pg=1'
    . '&ipp=';

$template->assign('optionPager', optionPager($pagerUrl, $pages, $page));
$template->assign('optionRowsPerPage', optionRowsPerPage($itemsPerPage));
$template->assign('rowsPageUrl', $rowsPageUrl);

$template->assign('pagerUrlFirst', $pagerUrl . 1);
$template->assign('pagerUrlPrev', $pagerUrl . max(1, $page - 1));
$template->assign('pagerUrlNext', $pagerUrl . min($pages, $page + 1));
$template->assign('pagerUrlLast', $pagerUrl . $pages);

$sort = array($sortKey => $sortDirection);
$listItems = $clinicUsers->getObjects($page, $condition, $sort, $itemsPerPage);
if ($listItems) {
    $template->assign('listItems', $listItems);
}

$users = array();
if ($listItems && is_array($listItems)) {
    foreach ($listItems as $userObject) {
        $userId = (int)$userObject->getId();
        if ($userId <= 0) {
            continue;
        }
        $primaryRole = adminClinicUsersNormalizeRoleCode($userObject->getRole(), CLINIC_ROLE_PATIENT);
        $users[] = array(
            '_id' => $userId,
            'full_name' => (string)$userObject->getFullName(),
            'email' => (string)$userObject->getEmail(),
            'phone' => (string)$userObject->getPhone(),
            'created_at' => (string)$userObject->getCreatedAt(),
            'is_active' => ((int)$userObject->getIsActive() === 1) ? 1 : 0,
            'role' => $primaryRole,
            'role_label' => isset($roleLabels[$primaryRole]) ? $roleLabels[$primaryRole] : ucfirst($primaryRole),
            'type_label' => method_exists($userObject, 'getTypeTextBackend') ? $userObject->getTypeTextBackend() : '',
            'can_assign_permissions' => 1,
            'can_toggle' => ($primaryRole !== CLINIC_ROLE_ADMIN) ? 1 : 0,
        );
    }
}
$template->assign('users', $users);

$startNum = ($page - 1) * $itemsPerPage + 1;
$template->assign('startNum', $startNum);

$action = strtolower(trim((string)$request->element('action')));
$itemId = (int)$request->element('id');
if ($action === 'toggle' && $itemId > 0) {
    $toggleUser = $clinicUsers->getObject($itemId);
    if ($toggleUser) {
        $newStatus = ((int)$toggleUser->getIsActive() === 1) ? 0 : 1;
        $clinicUsers->changeStatus($itemId, $newStatus);

        // Sync to clinic_doctors if this user is a doctor
        $userRole = strtolower($toggleUser->getRole());
        if ($userRole === 'doctor') {
            include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
            $clinicDoctors = new ClinicDoctors();
            $doctorObj = $clinicDoctors->getByUserId($itemId);
            if ($doctorObj && is_object($doctorObj)) {
                $clinicDoctors->changeStatus((int)$doctorObj->getId(), $newStatus);
            }
        }
        if ($userRole === 'patient') {
            include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
            $clinicPatients = new ClinicPatients();
            $patientObj = $clinicPatients->getObject($itemId, 'user_id');
            if ($patientObj && is_object($patientObj)) {
                $clinicPatients->changeStatus((int)$patientObj->getId(), $newStatus);
            }
        }

        clinicAdminRedirect('manage', 'act=users&rcode=' . ($newStatus ? 1 : 2));
    }
}

if ($_POST) {
    // Verify CSRF token for state-changing operations
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }
    switch ($do) {
        case 'enable':
            $id = (int)$request->element('id');
            if ($id > 0) {
                $clinicUsers->changeStatus($id, 1);
                $resultCode = 1;
            } else {
                $ids = $request->element('ids');
                if ($ids && is_array($ids)) {
                    foreach ($ids as $id) {
                        $clinicUsers->changeStatus((int)$id, 1);
                    }
                    $resultCode = 1;
                } else {
                    $errorCode = 5;
                }
            }
            break;
        case 'disable':
            $id = (int)$request->element('id');
            if ($id > 0) {
                $clinicUsers->changeStatus($id, 0);
                $resultCode = 2;
            } else {
                $ids = $request->element('ids');
                if ($ids && is_array($ids)) {
                    foreach ($ids as $id) {
                        $clinicUsers->changeStatus((int)$id, 0);
                    }
                    $resultCode = 2;
                } else {
                    $errorCode = 5;
                }
            }
            break;
        case 'delete':
            $id = (int)$request->element('id');
            if ($id > 0) {
                $clinicUsers->delete("`id` = " . $id);
                $resultCode = 3;
            } else {
                $ids = $request->element('ids');
                if ($ids && is_array($ids)) {
                    foreach ($ids as $delId) {
                        $delId = (int)$delId;
                        if ($delId > 0) {
                            $clinicUsers->delete("`id` = " . $delId);
                        }
                    }
                    $resultCode = 3;
                } else {
                    $errorCode = 5;
                }
            }
            break;
        case 'changerole':
            $ids = $request->element('ids');
            $role = adminClinicUsersNormalizeRoleCode($request->element('role'), '');
            if ($ids && is_array($ids) && $role !== '') {
                foreach ($ids as $id) {
                    $user = $clinicUsers->getObject((int)$id);
                    if (!$user) {
                        continue;
                    }
                    $user->setRole($role);
                    $clinicUsers->updateData($user, (int)$id);
                }
                $resultCode = 4;
            } else {
                $errorCode = 5;
            }
            break;
    }

    clinicAdminRedirect('manage', 'act=users&doo=' . rawurlencode($do)
        . '&q=' . rawurlencode($kw)
        . '&ipp=' . (int)$itemsPerPage
        . '&sk=' . rawurlencode($sortKey)
        . '&sd=' . rawurlencode($sortDirection)
        . '&pg=' . (int)$page
        . '&ecode=' . (int)$errorCode
        . '&rcode=' . (int)$resultCode);
}

$templateFile = 'users.tpl.html';

