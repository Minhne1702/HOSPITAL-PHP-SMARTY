<?php
/*************************************************************************
Patients List
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd                                  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'includes/admin/functions.inc.php';
global $clinicUserInfo, $amessages, $template, $request;
$clinicUserInfo->checkPermission('patients', 'view');

# Allowed sort keys - prevent SQL injection
$allow_sort_keys = array('id','full_name','phone','email','is_active','created_at');
$sort_key = $request->element('sk','id');
if(!in_array($sort_key,$allow_sort_keys)) $sort_key='id';
$template->assign('sk',$sort_key);
$sort_direction = $request->element('sd','DESC');
$template->assign('sd',$sort_direction);

# Top navigation
$topNav = array($amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
                $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
                $amessages['manage_patients'] => '/' . clinicAdminScript() . '?op=manage&act=patients',
                $amessages['list_item'] => '');
$template->assign('topNav', $topNav);

# Tabs
$tabLink = '/' . clinicAdminScript() . '?op=manage&act=patients';
$listTabs = array($amessages['list_item'] => $tabLink . '&mod=list',
                $amessages['add_new'] => $tabLink . '&mod=add',
                'Import Excel' => $tabLink . '&mod=import',
                $amessages['clean_trash'] => $tabLink . '&mod=cleantrash');
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');


$notice = strtolower(trim((string)$request->element('notice')));
$noticeMap = array(
    'add-success'    => array('success', 'Tạo hồ sơ bệnh nhân mới thành công.'),
    'add-fail'       => array('error',   'Không thể tao hồ sơ bệnh nhân. Vui lòng thu lai.'),
    'edit-success'   => array('success', 'Cập nhật hồ sơ bệnh nhân thành công.'),
    'edit-fail'      => array('error',   'Không thể cap nhat hồ sơ bệnh nhân. Vui lòng thu lai.'),
    'delete-success' => array('success', 'Đã xóa hồ sơ bệnh nhân thành công.'),
    'delete-fail'    => array('error',   'Không thể xoa hồ sơ bệnh nhân. Vui lòng thu lai.'),
);
if ($notice && isset($noticeMap[$notice])) {
    if ($noticeMap[$notice][0] === 'success') {
        $template->assign('success_message', $noticeMap[$notice][1]);
    } else {
        $template->assign('error_message', $noticeMap[$notice][1]);
    }
}

$patientsDao = new ClinicPatients();
$appointmentsDao = new ClinicAppointments();

$filterGender = strtolower(trim((string)$request->element('gender')));
if (!in_array($filterGender, array('', 'male', 'female', 'other'), true)) {
    $filterGender = '';
}
$filterStatus = strtolower(trim((string)$request->element('status')));
if (!in_array($filterStatus, array('', 'active', 'inactive', 'all'), true)) $filterStatus = '';
// Default: show only active patients unless explicitly filtering
if ($filterStatus === '' && $request->element('status') === null) {
    $filterStatus = 'active';
}

$filter = array(
    'q' => trim((string)$request->element('q')),
    'gender' => $filterGender,
    'status' => $filterStatus,
);

$condition = '1>0';
if ($filter['q'] !== '') {
    $q = addslashes($filter['q']);
    $condition .= " AND (full_name LIKE '%$q%' OR cccd LIKE '%$q%' OR phone LIKE '%$q%')";
}
if ($filter['gender'] !== '' && $filter['gender'] !== 'other') {
    $condition .= " AND gender = '" . $filter['gender'] . "'";
}
if ($filter['status'] === 'active') {
    $condition .= " AND is_active = 1";
} elseif ($filter['status'] === 'inactive') {
    $condition .= " AND is_active = 0";
}

$kw = $filter['q'];

$allowedIpp = array(5, 10, 15, 20, 25, 50, 100, 200, 500);

$items_per_page = $request->element('ipp') ? (int)$request->element('ipp') : 20;
if (!in_array($items_per_page, $allowedIpp)) {
    $items_per_page = 20;
}

$page = $request->element('pg') ? (int)$request->element('pg') : 1;
if ($page < 1) {
    $page = 1;
}

$rowsPages = $patientsDao->getNumItems('id', $condition, $items_per_page);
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
    . '&act=patients'
    . '&mod=list'
    . '&q=' . urlencode($kw)
    . '&gender=' . urlencode($filter['gender'])
    . '&status=' . urlencode($filter['status'])
    . '&ipp=' . (int)$items_per_page
    . '&sk=' . urlencode($sort_key)
    . '&sd=' . urlencode($sort_direction);

$pagerUrl = '/admin.php?' . $baseParams . '&pg=';

$rowsPageUrl = '/admin.php?op=clinic_admin'
    . '&act=patients'
    . '&mod=list'
    . '&q=' . urlencode($kw)
    . '&gender=' . urlencode($filter['gender'])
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

$patientObjects = $patientsDao->getObjects($page,$condition,array($sort_key=>$sort_direction),$items_per_page);
if (!$patientObjects) {
    $patientObjects = array();
}

$lastVisitByPatient = array();
if ($patientObjects) {
    $patientIds = array();
    foreach ($patientObjects as $patientObject) {
        $patientIds[] = (int)$patientObject->getId();
    }
    if (!empty($patientIds)) {
        $aptCondition = 'patient_id IN (' . implode(',', $patientIds) . ') AND is_active = 1';
        $aptObjects = $appointmentsDao->getObjects(1, $aptCondition, array('appointment_time' => 'DESC'), 10000);
        if ($aptObjects) {
            foreach ($aptObjects as $aptObject) {
                $pid = (int)$aptObject->getPatientId();
                $aptTime = trim((string)$aptObject->getAppointmentTime());
                if ($aptTime === '') $aptTime = trim((string)$aptObject->getBookTime());
                $dateOnly = substr($aptTime, 0, 10);
                if ($dateOnly !== '' && !isset($lastVisitByPatient[$pid])) {
                    $lastVisitByPatient[$pid] = $dateOnly;
                }
            }
        }
    }
}

$patients = array();
foreach ($patientObjects as $patientObject) {
    $id = (int)$patientObject->getId();
    $genderRaw = strtolower(trim((string)$patientObject->getGender()));
    $gender = 'other';
    if (in_array($genderRaw, array('m', 'male', 'nam'), true)) $gender = 'male';
    elseif (in_array($genderRaw, array('f', 'female', 'nu', 'nữ'), true)) $gender = 'female';

    $row = array(
        '_id' => $id,
        'patient_code' => 'BN-' . str_pad($id, 6, '0', STR_PAD_LEFT),
        'full_name' => trim((string)$patientObject->getFullName()),
        'email' => trim((string)$patientObject->getEmail()),
        'birthday' => trim((string)$patientObject->getBirthDate()),
        'gender' => $gender,
        'cccd' => trim((string)$patientObject->getCccd()),
        'phone' => trim((string)$patientObject->getPhone()),
        'bhyt' => trim((string)$patientObject->getBhytCode()) !== '' ? 1 : 0,
        'bhyt_code' => trim((string)$patientObject->getBhytCode()),
        'address' => trim((string)$patientObject->getAddress()),
        'medical_history' => trim((string)$patientObject->getMedicalHistory()),
        'last_visit' => isset($lastVisitByPatient[$id]) ? $lastVisitByPatient[$id] : '',
        'is_active' => (int)$patientObject->getIsActive(),
    );

    $patients[] = $row;
}

$currentId = (int)$request->element('id');
$item = array();
if ($currentId > 0) {
    $itemObject = $patientsDao->getObject($currentId);
    if ($itemObject) {
        $genderRaw = strtolower(trim((string)$itemObject->getGender()));
        $gender = 'other';
        if (in_array($genderRaw, array('m', 'male', 'nam'), true)) $gender = 'male';
        elseif (in_array($genderRaw, array('f', 'female', 'nu', 'nữ'), true)) $gender = 'female';

        $item = array(
            '_id' => $currentId,
            'full_name' => trim((string)$itemObject->getFullName()),
            'email' => trim((string)$itemObject->getEmail()),
            'phone' => trim((string)$itemObject->getPhone()),
            'birthday' => trim((string)$itemObject->getBirthDate()),
            'gender' => $gender,
            'cccd' => trim((string)$itemObject->getCccd()),
            'address' => trim((string)$itemObject->getAddress()),
            'blood_type' => '',
            'bhyt_code' => trim((string)$itemObject->getBhytCode()),
            'bhyt_expiry' => '',
            'medical_history' => trim((string)$itemObject->getMedicalHistory()),
        );
    }
}

$template->assign('patients', $patients);
$template->assign('filter', $filter);
$template->assign('item', $item);
$template->assign('id', $currentId);


$templateFile = 'patients.tpl.html';

