<?php
/*************************************************************************
Doctors Clean Trash
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon May 18 2026
Coder:
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';

global $clinicUserInfo, $amessages;

$clinicUserInfo->checkPermission('doctors', 'clean');

# Top navigation
$topNav = array(
    $amessages['dash_board']     => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_doctors'] => '/' . clinicAdminScript() . '?op=manage&act=doctors',
    $amessages['clean_trash']    => ''
);
$template->assign('topNav', $topNav);

# Tabs
$tabLink = '/' . clinicAdminScript() . '?op=manage&act=doctors';
$listTabs = array(
    $amessages['list_item']   => $tabLink . '&mod=list',
    $amessages['add_new']     => $tabLink . '&mod=add',
    $amessages['clean_trash'] => $tabLink . '&mod=cleantrash'
);
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 3);

$doctorsDao = new ClinicDoctors();
$usersDao   = new ClinicUsers();

$clinicStaffId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

$itemId = (int)$request->element('id');
$action = strtolower(trim((string)$request->element('action')));

$template->assign('id', $itemId);
$template->assign('item', null);


if ($action === 'restore' && $itemId > 0) {
    $docObj = $doctorsDao->getObject($itemId);

    if ($docObj && is_object($docObj)) {
        $uid = (int)$docObj->getUserId();

        $okDoctor = $doctorsDao->changeStatus($itemId, 1);

        if ($uid > 0) {
            $usersDao->changeStatus($uid, 1);
        }

        if ($okDoctor) {
            if (function_exists('clinicWriteAuditLog')) {
                clinicWriteAuditLog($clinicStaffId, 'restore', 'doctor', $itemId, array(
                    'full_name' => (string)$docObj->getFullName(),
                    'user_id'   => $uid
                ));
            }

            header('Location: ' . clinicEntityReturnUrl('doctors', 'action=cleantrash&notice=restore-success'));
            exit;
        }
    }

    header('Location: ' . clinicEntityReturnUrl('doctors', 'action=cleantrash&notice=restore-fail'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $itemId = (int)$request->element('id');

    $confirmed = ((int)$request->element('confirm_clean') === 1)
              || ((int)$request->element('confirm_delete') === 1);

    if ($confirmed && $itemId > 0) {
        $docObj = $doctorsDao->getObject($itemId);

        if ($docObj && is_object($docObj)) {
            $uid      = (int)$docObj->getUserId();
            $fullName = (string)$docObj->getFullName();

            $deletedDoctor = $doctorsDao->delete("`id` = '" . (int)$itemId . "'");

            if ($deletedDoctor) {
                if ($uid > 0) {
                    $usersDao->delete("`id` = '" . (int)$uid . "'");
                }

                if (function_exists('clinicWriteAuditLog')) {
                    clinicWriteAuditLog($clinicStaffId, 'clean', 'doctor', $itemId, array(
                        'full_name' => $fullName,
                        'user_id'   => $uid
                    ));
                }

                header('Location: ' . clinicEntityReturnUrl('doctors', 'action=cleantrash&notice=clean-success'));
                exit;
            }
        }
    }

    header('Location: ' . clinicEntityReturnUrl('doctors', 'action=cleantrash&notice=clean-fail'));
    exit;
}

if ($itemId > 0) {
    $docObj = $doctorsDao->getObject($itemId);

    if (!$docObj || !is_object($docObj)) {
        header('Location: ' . clinicEntityReturnUrl('doctors', 'action=cleantrash&notice=clean-fail'));
        exit;
    }

    $email = '';
    $uid = (int)$docObj->getUserId();

    if ($uid > 0) {
        $userObj = $usersDao->getObject($uid);
        if ($userObj && is_object($userObj)) {
            $email = (string)$userObj->getEmail();
        }
    }

    $template->assign('id', $itemId);
    $template->assign('item', array(
        'id'       => $itemId,
        'full_name' => (string)$docObj->getFullName(),
        'email'     => $email,
        'user_id'   => $uid
    ));
    $template->assign('admin_clinic_action', 'cleantrash');

    $templateFile = 'doctors.tpl.html';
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

$condition = "`is_active` = 0";

if ($kw !== '') {
    $safeKw = addslashes($kw);
    $condition .= " AND (`full_name` LIKE '%$safeKw%' OR `doctor_code` LIKE '%$safeKw%' OR `degree` LIKE '%$safeKw%')";
}

$rowsPages = $doctorsDao->getNumItems('id', $condition, $itemsPerPage);
if (!$rowsPages || !is_array($rowsPages)) {
    $rowsPages = array('rows' => 0, 'pages' => 1);
}
$template->assign('rowsPages', $rowsPages);

if ($page > $rowsPages['pages']) {
    $page = (int)$rowsPages['pages'];
}
if ($page <= 0) {
    $page = 1;
}

$listItems = $doctorsDao->getObjects($page, $condition, array('id' => 'DESC'), $itemsPerPage);
if (!$listItems) {
    $listItems = array();
}

$doctors = array();

foreach ($listItems as $docObj) {
    if (!$docObj || !is_object($docObj)) {
        continue;
    }

    $docId = (int)$docObj->getId();
    $uid   = (int)$docObj->getUserId();

    $email = '';
    $phone = '';

    if ($uid > 0) {
        $userObj = $usersDao->getObject($uid);
        if ($userObj && is_object($userObj)) {
            $email = (string)$userObj->getEmail();
            $phone = (string)$userObj->getPhone();
        }
    }

    $doctors[] = array(
        'id'          => $docId,
        'user_id'      => $uid,
        'doctor_code'  => (string)$docObj->getDoctorCode(),
        'full_name'    => (string)$docObj->getFullName(),
        'email'        => $email,
        'phone'        => $phone,
        'specialty'    => (string)$docObj->getSpecialty(),
        'degree'       => (string)$docObj->getDegree(),
        'is_active'    => (int)$docObj->getIsActive(),
        'created_at'   => (string)$docObj->getCreatedAt()
    );
}

$template->assign('doctors', $doctors);
$template->assign('listItems', $listItems);


$pagination = '';
$totalPages = isset($rowsPages['pages']) ? max(1, (int)$rowsPages['pages']) : 1;

if ($totalPages > 1) {
    $baseParams = array(
        'op'  => 'clinic_admin',
        'act' => 'doctors',
        'mod' => 'cleantrash',
        'q'   => $kw,
        'ipp' => $itemsPerPage
    );

    foreach ($baseParams as $k => $v) {
        if ($v === '' || $v === null) {
            unset($baseParams[$k]);
        }
    }

    $pagination .= '<nav class="admin-pagination">';

    for ($i = 1; $i <= $totalPages; $i++) {
        $baseParams['pg'] = $i;
        $url = '/admin.php?' . http_build_query($baseParams);

        if ($i === (int)$page) {
            $pagination .= '<span class="active">' . $i . '</span>';
        } else {
            $pagination .= '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">' . $i . '</a>';
        }
    }

    $pagination .= '</nav>';
}

$template->assign('pagination', $pagination);
$template->assign('admin_clinic_action', 'cleantrash');

$templateFile = 'doctors.tpl.html';

?>