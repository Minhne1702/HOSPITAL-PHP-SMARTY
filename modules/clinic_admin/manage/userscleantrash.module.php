<?php
/*************************************************************************
Users Clean Trash
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd                                  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';

global $clinicUserInfo, $amessages, $template, $request;
$clinicUserInfo->checkPermission('users', 'clean');

# Top navigation
$topNav = array($amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
                $amessages['manage_website'] => '/admin/users',
                $amessages['manage_users'] => '/admin/users/list',
                $amessages['clean_trash'] => '');
$template->assign('topNav', $topNav);
# Tabs
$listTabs = array($amessages['list_item'] => '/admin/users/list',
                $amessages['add_new'] => '/admin/users/add',
                $amessages['clean_trash'] => '/admin/users/cleantrash');
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 3);

$templateFile = 'users.tpl.html';

adminClinicUsersAssignTabs($template, 3);

$clinicUsers = new ClinicUsers();
$clinicDoctors = new ClinicDoctors();

$itemId = (int)$request->element('id');
$action = strtolower(trim((string)$request->element('action')));

$template->assign('id', $itemId);
$template->assign('item', null);

// RESTORE action
if ($action === 'restore' && $itemId > 0) {
    $item = $clinicUsers->getObject($itemId, 'id');

    if ($item && $clinicUsers->changeStatus($itemId, 1)) {
        // If this user is a doctor, also reactivate the doctor record
        $userRole = strtolower($item->getRole());
        if ($userRole === 'doctor') {
            $doctorObj = $clinicDoctors->getByUserId($itemId);
            if ($doctorObj && is_object($doctorObj)) {
                $clinicDoctors->changeStatus((int)$doctorObj->getId(), 1);
            }
        }
        if ($userRole === 'patient') {
            include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
            $clinicPatients = new ClinicPatients();
            $patientObj = $clinicPatients->getObject($itemId, 'user_id');
            if ($patientObj && is_object($patientObj)) {
                $clinicPatients->changeStatus((int)$patientObj->getId(), 1);
            }
        }

        if (function_exists('clinicWriteAuditLog')) {
            $staffId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

            clinicWriteAuditLog($staffId, 'restore', 'user', $itemId, array(
                'full_name' => (string)$item->getFullName(),
                'email' => (string)$item->getEmail(),
            ));
        }

        header('Location: /admin/users/cleantrash?notice=restore-success');
        exit;
    }

    header('Location: /admin/users/cleantrash?notice=restore-fail');
    exit;
}

// Notice messages
$notice = strtolower(trim((string)$request->element('notice')));
if ($notice === 'restore-success') {
    $template->assign('success_message', $amessages['restore_success'] ?? 'Khôi phục tài khoản thành công.');
} elseif ($notice === 'restore-fail') {
    $template->assign('error_message', $amessages['restore_fail'] ?? 'Không thể khôi phục tài khoản.');
} elseif ($notice === 'clean-success') {
    $template->assign('success_message', $amessages['clean_success'] ?? 'Đã xóa tài khoản vĩnh viễn.');
} elseif ($notice === 'clean-fail') {
    $template->assign('error_message', $amessages['clean_fail'] ?? 'Không thể xóa tài khoản vĩnh viễn.');
}

// CLEAN (permanent delete) via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $confirmed = (int)$request->element('confirm_clean') === 1 
              || (int)$request->element('confirm_delete') === 1;

    if ($confirmed && $itemId > 0) {
        $item = $clinicUsers->getObject($itemId, 'id');

        if ($item && $clinicUsers->delete("`id` = " . $itemId)) {
            // If this user is a doctor, also delete the doctor record
            $userRole = strtolower($item->getRole());
            if ($userRole === 'doctor') {
                $doctorObj = $clinicDoctors->getByUserId($itemId);
                if ($doctorObj && is_object($doctorObj)) {
                    $clinicDoctors->delete("`id` = " . (int)$doctorObj->getId());
                }
            }
            if ($userRole === 'patient') {
                include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
                $clinicPatients = new ClinicPatients();
                $patientObj = $clinicPatients->getObject($itemId, 'user_id');
                if ($patientObj && is_object($patientObj)) {
                    $clinicPatients->delete("`id` = " . (int)$patientObj->getId());
                }
            }

            if (function_exists('clinicWriteAuditLog')) {
                $staffId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

                clinicWriteAuditLog($staffId, 'clean', 'user', $itemId, array(
                    'full_name' => (string)$item->getFullName(),
                    'email' => (string)$item->getEmail(),
                ));
            }

            header('Location: /admin/users/cleantrash?notice=clean-success');
            exit;
        }
    }
    header('Location: /admin/users/cleantrash?notice=clean-fail');
    exit;
}

// Show single item confirmation when ID provided
if ($itemId > 0) {
    $item = $clinicUsers->getObject($itemId, 'id');

    if (!$item) {
        $template->assign('error_message', $amessages['user_not_found_in_trash'] ?? 'Không tìm thấy tài khoản trong thùng rác.');
    } else {
        $template->assign('id', $itemId);
        $template->assign('item', $item);
    }
    $template->assign('admin_clinic_action', 'cleantrash');
    return;
}

$itemsPerPage = $request->element('ipp') ? (int)$request->element('ipp') : DEFAULT_ADMIN_ROWS_PER_PAGE;
if ($itemsPerPage <= 0) {
    $itemsPerPage = DEFAULT_ADMIN_ROWS_PER_PAGE;
}

$page = $request->element('pg') ? (int)$request->element('pg') : 1;
if ($page <= 0) {
    $page = 1;
}

$kw = $request->element('kw') ? trim((string)$request->element('kw')) : trim((string)$request->element('q'));

$template->assign('ipp', $itemsPerPage);
$template->assign('pg', $page);
$template->assign('kw', $kw);

$rowsPages = $clinicUsers->getNumItems('id', '`is_active` = 0', $itemsPerPage);
if (!$rowsPages || !is_array($rowsPages)) {
    $rowsPages = array('rows' => 0, 'pages' => 1);
}
$template->assign('rowsPages', $rowsPages);
$pages = isset($rowsPages['pages']) ? max(1, (int)$rowsPages['pages']) : 1;
if ($page > $pages) {
    $page = $pages;
}

$makePageUrl = function($p) use ($kw, $itemsPerPage) {
    return '/admin/users/cleantrash'
        . '?q=' . urlencode($kw)
        . '&ipp=' . (int)$itemsPerPage
        . '&pg=' . (int)$p;
};

$pagination = '';
if ($pages > 1) {
    $startPage = max(1, $page - 2);
    $endPage   = min($pages, $page + 2);

    $pagination .= '<nav class="admin-pagination">';
    if ($page > 1) {
        $pagination .= '<a href="' . htmlspecialchars($makePageUrl($page - 1), ENT_QUOTES, 'UTF-8') . '">&laquo;</a>';
    }
    for ($i = $startPage; $i <= $endPage; $i++) {
        if ($i == $page) {
            $pagination .= '<span class="active">' . $i . '</span>';
        } else {
            $pagination .= '<a href="' . htmlspecialchars($makePageUrl($i), ENT_QUOTES, 'UTF-8') . '">' . $i . '</a>';
        }
    }
    if ($page < $pages) {
        $pagination .= '<a href="' . htmlspecialchars($makePageUrl($page + 1), ENT_QUOTES, 'UTF-8') . '">&raquo;</a>';
    }
    $pagination .= '</nav>';
}

$template->assign('pagination', $pagination);

$condition = '`is_active` = 0';

if ($kw !== '') {
    $safeKw = addslashes($kw);
    $safeKwInt = (int)$kw;

    $condition .= " AND ("
        . "`id` = $safeKwInt"
        . " OR `full_name` LIKE '%$safeKw%'"
        . " OR `email` LIKE '%$safeKw%'"
        . " OR `phone` LIKE '%$safeKw%'"
        . ")";
}

$listItems = $clinicUsers->getObjects($page, $condition, array('id' => 'DESC'), $itemsPerPage);

$roleLabels = adminClinicUsersRoleLabelMap();
$users = array();

if ($listItems && is_array($listItems)) {
    foreach ($listItems as $userObject) {
        $userId = (int)$userObject->getId();

        if ($userId <= 0) {
            continue;
        }

        $primaryRole = adminClinicUsersNormalizeRoleCode($userObject->getRole(), CLINIC_ROLE_PATIENT);

        $users[] = array(
            'id' => $userId,
            'full_name' => (string)$userObject->getFullName(),
            'email' => (string)$userObject->getEmail(),
            'phone' => (string)$userObject->getPhone(),
            'created_at' => (string)$userObject->getCreatedAt(),
            'is_active' => ((int)$userObject->getIsActive() === 1) ? 1 : 0,
            'role' => $primaryRole,
            'role_label' => isset($roleLabels[$primaryRole]) ? $roleLabels[$primaryRole] : ucfirst($primaryRole),
            'type_label' => method_exists($userObject, 'getTypeTextBackend') ? $userObject->getTypeTextBackend() : '',
            'can_assign_permissions' => 1,
            'can_toggle' => 0,
        );
    }
}

$template->assign('listItems', $listItems);
$template->assign('users', $users);
$template->assign('id', $itemId);
$template->assign('admin_clinic_action', 'cleantrash');

$templateFile = 'users.tpl.html';
