<?php
/*************************************************************************
Patients Clean Trash
----------------------------------------------------------------
DeraCMS 4.0 Project
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_appointments.class.php';

global $clinicUserInfo, $amessages, $template, $request;

$clinicUserInfo->checkPermission('patients', 'clean');

$patientsDao = new ClinicPatients();
$usersDao    = new ClinicUsers();
$appointmentsDao = new ClinicAppointments();

$clinicStaffId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

$patientsBaseUrl = clinicEntityReturnUrl('patients');
$template->assign('patients_base_url', $patientsBaseUrl);

$listUrl  = clinicEntityReturnUrl('patients', '', 'op=clinic_admin&act=patients&mod=list');
$cleanUrl = clinicEntityReturnUrl('patients', 'action=cleantrash', 'op=clinic_admin&act=patients&mod=cleantrash');

$topNav = array(
    $amessages['dash_board']     => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_patients'] => $listUrl,
    $amessages['clean_trash']    => ''
);
$template->assign('topNav', $topNav);

$listTabs = array(
    $amessages['list_item']   => $listUrl,
    $amessages['add_new']     => clinicEntityReturnUrl('patients', '', 'op=clinic_admin&act=patients&mod=add'),
    $amessages['clean_trash'] => $cleanUrl
);
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 3);

$notice = strtolower(trim((string)$request->element('notice')));
$noticeMap = array(
    'restore-success' => array('success', 'Khôi phục bệnh nhân thành công.'),
    'restore-fail'   => array('error', 'Không thể khôi phục bệnh nhân.'),
    'clean-success'  => array('success', 'Đã xóa vĩnh viễn bệnh nhân khỏi DB.'),
    'clean-fail'     => array('error', 'Không thể xóa vĩnh viễn bệnh nhân.')
);

if ($notice && isset($noticeMap[$notice])) {
    if ($noticeMap[$notice][0] === 'success') {
        $template->assign('success_message', $noticeMap[$notice][1]);
    } else {
        $template->assign('error_message', $noticeMap[$notice][1]);
    }
}

$itemId = (int)$request->element('id');
$action = strtolower(trim((string)$request->element('action')));
$do     = strtolower(trim((string)$request->element('do')));

$template->assign('id', $itemId);
$template->assign('item', null);

/*
 * Restore patient
 */
if ($do === 'restore' && $itemId > 0) {
    $patientObj = $patientsDao->getObject($itemId);

    if ($patientObj && is_object($patientObj)) {
        $uid = (int)$patientObj->getUserId();

        if (method_exists($patientsDao, 'updateData')) {
            $okPatient = $patientsDao->updateData(array(
                'is_active' => 1
            ), $itemId);
        } else {
            $okPatient = $patientsDao->changeStatus($itemId, 1);
        }

        if ($uid > 0) {
            if (method_exists($usersDao, 'updateData')) {
                $usersDao->updateData(array(
                    'is_active' => 1
                ), $uid);
            } else {
                $usersDao->changeStatus($uid, 1);
            }
        }

        if ($okPatient) {
            if (function_exists('clinicWriteAuditLog')) {
                clinicWriteAuditLog($clinicStaffId, 'restore', 'patient', $itemId, array(
                    'full_name' => (string)$patientObj->getFullName(),
                    'user_id'   => $uid
                ));
            }

            header('Location: ' . clinicEntityReturnUrl('patients', 'action=cleantrash&notice=restore-success'));
            exit;
        }
    }

    header('Location: ' . clinicEntityReturnUrl('patients', 'action=cleantrash&notice=restore-fail'));
    exit;
}

/*
 * Permanent delete
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $itemId = (int)$request->element('id');

    $confirmed = ((int)$request->element('confirm_clean') === 1)
              || ((int)$request->element('confirm_delete') === 1);

    if ($confirmed && $itemId > 0) {
        $patientObj = $patientsDao->getObject($itemId);

        if ($patientObj && is_object($patientObj)) {
            $uid      = (int)$patientObj->getUserId();
            $fullName = (string)$patientObj->getFullName();

            $deletedPatient = $patientsDao->delete("`id` = '" . (int)$itemId . "'");

            if ($deletedPatient) {
                if ($uid > 0) {
                    $usersDao->delete("`id` = '" . (int)$uid . "'");
                }

                if (function_exists('clinicWriteAuditLog')) {
                    clinicWriteAuditLog($clinicStaffId, 'clean', 'patient', $itemId, array(
                        'full_name' => $fullName,
                        'user_id'   => $uid
                    ));
                }

                header('Location: ' . clinicEntityReturnUrl('patients', 'action=cleantrash&notice=clean-success'));
                exit;
            }
        }
    }

    header('Location: ' . clinicEntityReturnUrl('patients', 'action=cleantrash&notice=clean-fail'));
    exit;
}

/*
 * Show confirm clean page
 */
if ($itemId > 0) {
    $patientObj = $patientsDao->getObject($itemId);

    if (!$patientObj || !is_object($patientObj)) {
        header('Location: ' . clinicEntityReturnUrl('patients', 'action=cleantrash&notice=clean-fail'));
        exit;
    }

    $email = '';
    $uid = (int)$patientObj->getUserId();

    if ($uid > 0) {
        $userObj = $usersDao->getObject($uid);
        if ($userObj && is_object($userObj)) {
            $email = (string)$userObj->getEmail();
        }
    }

    $template->assign('id', $itemId);
    $template->assign('item', array(
        'id'        => $itemId,
        'full_name' => (string)$patientObj->getFullName(),
        'email'     => $email,
        'user_id'   => $uid
    ));

    $template->assign('admin_clinic_action', 'cleantrash');
    $templateFile = 'patients.tpl.html';
    return;
}

/*
 * List deleted patients
 */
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
    $condition .= " AND (`full_name` LIKE '%$safeKw%' OR `phone` LIKE '%$safeKw%' OR `cccd` LIKE '%$safeKw%')";
}

$rowsPages = $patientsDao->getNumItems('id', $condition, $itemsPerPage);
if (!$rowsPages || !is_array($rowsPages)) {
    $rowsPages = array('rows' => 0, 'pages' => 1);
}

$totalPages = isset($rowsPages['pages']) ? max(1, (int)$rowsPages['pages']) : 1;

if ($page > $totalPages) {
    $page = $totalPages;
}

$template->assign('rowsPages', $rowsPages);
$template->assign('pg', $page);

$listItems = $patientsDao->getObjects($page, $condition, array('id' => 'DESC'), $itemsPerPage);
if (!$listItems) {
    $listItems = array();
}

$lastVisitByPatient = array();

if ($listItems && is_array($listItems)) {
    $patientIds = array();

    foreach ($listItems as $pObj) {
        if ($pObj && is_object($pObj)) {
            $patientIds[] = (int)$pObj->getId();
        }
    }

    if (!empty($patientIds)) {
        $aptCondition = '`patient_id` IN (' . implode(',', $patientIds) . ') AND `is_active` = 1';
        $aptObjects = $appointmentsDao->getObjects(1, $aptCondition, array('appointment_time' => 'DESC'), 10000);

        if ($aptObjects) {
            foreach ($aptObjects as $aptObj) {
                $pid = (int)$aptObj->getPatientId();
                $aptTime = trim((string)$aptObj->getAppointmentTime());

                if ($aptTime === '') {
                    $aptTime = trim((string)$aptObj->getBookTime());
                }

                $dateOnly = substr($aptTime, 0, 10);

                if ($dateOnly !== '' && !isset($lastVisitByPatient[$pid])) {
                    $lastVisitByPatient[$pid] = $dateOnly;
                }
            }
        }
    }
}

$patients = array();

foreach ($listItems as $pObj) {
    if (!$pObj || !is_object($pObj)) {
        continue;
    }

    $id = (int)$pObj->getId();

    $genderRaw = strtolower(trim((string)$pObj->getGender()));
    $gender = 'other';

    if (in_array($genderRaw, array('m', 'male', 'nam'), true)) {
        $gender = 'male';
    } elseif (in_array($genderRaw, array('f', 'female', 'nu', 'nữ'), true)) {
        $gender = 'female';
    }

    $patients[] = array(
        'id'           => $id,
        'patient_code' => 'BN-' . str_pad($id, 6, '0', STR_PAD_LEFT),
        'full_name'    => trim((string)$pObj->getFullName()),
        'email'        => trim((string)$pObj->getEmail()),
        'birthday'     => trim((string)$pObj->getBirthDate()),
        'gender'       => $gender,
        'phone'        => trim((string)$pObj->getPhone()),
        'bhyt'         => trim((string)$pObj->getBhytCode()) !== '' ? 1 : 0,
        'last_visit'   => isset($lastVisitByPatient[$id]) ? $lastVisitByPatient[$id] : '',
        'created_at'   => trim((string)$pObj->getCreatedAt()),
        'is_active'    => (int)$pObj->getIsActive()
    );
}

$template->assign('patients', $patients);

/*
 * Pagination
 */
$pagination = '';

if ($totalPages > 1) {
    $baseParams = array(
        'op'     => 'clinic_admin',
        'act'    => 'patients',
        'mod'    => 'cleantrash',
        'action' => 'cleantrash',
        'q'      => $kw,
        'ipp'    => $itemsPerPage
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

$templateFile = 'patients.tpl.html';