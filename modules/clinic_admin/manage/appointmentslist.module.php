<?php
/*************************************************************************
Appointments List
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon May 18 2026
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'includes/admin/functions.inc.php';
global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('appointments', 'view');

include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');

$appointmentsDao = new ClinicAppointments();
$patientsDao     = new ClinicPatients();
$doctorsDao      = new ClinicDoctors();

/*
 * Quick actions: confirm / cancel
 * Link sẽ đi qua mod=list&action=confirm hoặc cancel.
 */
$action = strtolower(trim((string)$request->element('action')));
$actionId = (int)$request->element('id');

if ($actionId > 0 && in_array($action, array('confirm', 'cancel'), true)) {
    if ($action === 'confirm') {
        $clinicUserInfo->checkPermission('appointments', 'edit');

        $appointmentsDao->update(
            array('status' => 'confirmed'),
            "`id` = '$actionId'"
        );

        clinicAdminRedirect('manage', 'act=appointments&notice=confirm-success');
    }

    if ($action === 'cancel') {
        $clinicUserInfo->checkPermission('appointments', 'edit');

        $appointmentsDao->update(
            array('status' => 'cancelled'),
            "`id` = '$actionId'"
        );

        clinicAdminRedirect('manage', 'act=appointments&notice=cancel-success');
    }
}

/*
 * Sort
 */
$allow_sort_keys = array(
    'id',
    'appointment_time',
    'book_time',
    'status',
    'doctor_id',
    'patient_id',
    'created_at'
);

$sort_key = $request->element('sk', 'appointment_time');

if (!in_array($sort_key, $allow_sort_keys)) {
    $sort_key = 'appointment_time';
}

$template->assign('sk', $sort_key);

$sort_direction = strtoupper((string)$request->element('sd', 'DESC'));

if (!in_array($sort_direction, array('ASC', 'DESC'))) {
    $sort_direction = 'DESC';
}

$template->assign('sd', $sort_direction);

/*
 * Top navigation
 */
$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển'
        => '/' . clinicAdminScript() . '?op=dashboard',

    $amessages['manage_website'] ?? 'Quản lý website'
        => '/' . clinicAdminScript() . '?op=manage',

    $amessages['manage_appointments'] ?? 'Quản lý lịch hẹn'
        => '/admin.php?op=clinic_admin&act=appointments',

    $amessages['list_item'] ?? 'Danh sách'
        => ''
);

$template->assign('topNav', $topNav);

/*
 * Tabs
 */
$tabLink = '/admin.php?op=clinic_admin&act=appointments';

$listTabs = array(
    'Danh sách' => $tabLink . '&mod=list',
    'Thêm mới' => $tabLink . '&mod=add',
    'Dọn rác'  => $tabLink . '&mod=cleantrash'
);

$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

/*
 * Notice
 */
$notice = strtolower(trim((string)$request->element('notice')));

$noticeMap = array(
    'add-success'     => array('success', 'Tạo lịch khám mới thành công.'),
    'add-fail'        => array('error',   'Không thể tạo lịch khám. Vui lòng thử lại.'),

    'edit-success'    => array('success', 'Cập nhật lịch khám thành công.'),
    'edit-fail'       => array('error',   'Không thể cập nhật lịch khám. Vui lòng thử lại.'),

    'delete-success'  => array('success', 'Đã chuyển lịch hẹn vào thùng rác.'),
    'delete-fail'     => array('error',   'Không thể xóa lịch hẹn. Vui lòng thử lại.'),

    'confirm-success' => array('success', 'Đã xác nhận lịch hẹn.'),
    'cancel-success'  => array('success', 'Đã hủy lịch hẹn.'),

    'clean-success'   => array('success', 'Đã xóa vĩnh viễn lịch hẹn.'),
    'clean-fail'      => array('error',   'Không thể xóa vĩnh viễn lịch hẹn.'),
);

if ($notice && isset($noticeMap[$notice])) {
    if ($noticeMap[$notice][0] === 'success') {
        $template->assign('success_message', $noticeMap[$notice][1]);
    } else {
        $template->assign('error_message', $noticeMap[$notice][1]);
    }
}

/*
 * Filter
 */
$filterStatus = strtolower(trim((string)$request->element('status')));

if (!in_array($filterStatus, array('', 'pending', 'confirmed', 'completed', 'cancelled'), true)) {
    $filterStatus = '';
}

$filter = array(
    'q'         => trim((string)$request->element('q')),
    'date_from' => trim((string)$request->element('date_from')),
    'date_to'   => trim((string)$request->element('date_to')),
    'doctor_id' => (int)$request->element('doctor_id'),
    'status'    => $filterStatus,
);

/*
 * Base condition
 */
$condition = '`is_active` = 1';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole  = strtolower(trim((string)($_SESSION['clinic_role'] ?? CLINIC_ROLE_ADMIN)));

/*
 * Doctor chỉ xem lịch của mình
 */
if ($currentRole === CLINIC_ROLE_DOCTOR && $clinicUserId > 0) {
    $doctorSelf = $doctorsDao->getByUserId($clinicUserId);

    if ($doctorSelf) {
        $doctorId = (int)$doctorSelf->getId();
        $condition .= " AND doctor_id = $doctorId";
    }
}

/*
 * Date from
 */
if ($filter['date_from'] !== '') {
    $df = addslashes($filter['date_from']);

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $df)) {
        $condition .= " AND appointment_time >= '$df 00:00:00'";
    }
}

/*
 * Date to
 */
if ($filter['date_to'] !== '') {
    $dt = addslashes($filter['date_to']);

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dt)) {
        $condition .= " AND appointment_time <= '$dt 23:59:59'";
    }
}

/*
 * Doctor filter
 */
if ($filter['doctor_id'] > 0 && $currentRole !== CLINIC_ROLE_DOCTOR) {
    $condition .= " AND doctor_id = " . (int)$filter['doctor_id'];
}

/*
 * Keyword
 */
if ($filter['q'] !== '') {
    $q = addslashes($filter['q']);

    $condition .= " AND (
        booking_code LIKE '%$q%'
        OR (SELECT full_name FROM clinic_patients WHERE id = patient_id) LIKE '%$q%'
        OR (SELECT full_name FROM clinic_doctors WHERE id = doctor_id) LIKE '%$q%'
    )";
}

/*
 * Base condition for counting (excludes status filter so counts reflect all statuses)
 */
$baseCondition = $condition;

/*
 * Status filter
 */
if ($filter['status'] !== '') {
    $st = addslashes($filter['status']);
    $condition .= " AND status = '$st'";
}

/*
 * Count by status (across all pages, honouring non-status filters)
 */
$count = array(
    'all'       => 0,
    'pending'   => 0,
    'confirmed' => 0,
    'completed' => 0,
    'cancelled' => 0,
);

$countMap = array(
    'all'       => '',
    'pending'   => 'pending',
    'confirmed' => 'confirmed',
    'completed' => 'completed',
    'cancelled' => 'cancelled',
);

foreach ($countMap as $key => $st) {
    $cond = $baseCondition;
    if ($st !== '') {
        $cond .= " AND status = '$st'";
    }
    $num = $appointmentsDao->getNumItems('id', $cond, 1);
    $count[$key] = isset($num['rows']) ? (int)$num['rows'] : 0;
}

/*
 * Pagination
 */
$kw = $filter['q'];

$allowedIpp = array(5, 10, 15, 20, 25, 50, 100, 200, 500);

$items_per_page = $request->element('ipp')
    ? (int)$request->element('ipp')
    : DEFAULT_ADMIN_ROWS_PER_PAGE;

if (!in_array($items_per_page, $allowedIpp)) {
    $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE;
}

$page = $request->element('pg')
    ? (int)$request->element('pg')
    : 1;

if ($page < 1) {
    $page = 1;
}

$rowsPages = $appointmentsDao->getNumItems('id', $condition, $items_per_page);

if (!$rowsPages || !is_array($rowsPages)) {
    $rowsPages = array(
        'rows' => 0,
        'pages' => 1
    );
}

$rows = isset($rowsPages['rows']) ? (int)$rowsPages['rows'] : 0;

$pages = ($items_per_page > 0)
    ? (int)ceil($rows / $items_per_page)
    : 1;

if ($pages < 1) {
    $pages = 1;
}

if ($page > $pages) {
    $page = $pages;
}

$start_num = ($page - 1) * $items_per_page + 1;

$template->assign('ipp', $items_per_page);
$template->assign('pg', $page);
$template->assign('rowsPages', $rowsPages);
$template->assign('rows', $rows);
$template->assign('pages', $pages);
$template->assign('startNum', $start_num);

$baseParams = 'op=clinic_admin'
    . '&act=appointments'
    . '&mod=list'
    . '&q=' . urlencode($kw)
    . '&date_from=' . urlencode($filter['date_from'])
    . '&date_to=' . urlencode($filter['date_to'])
    . '&doctor_id=' . (int)$filter['doctor_id']
    . '&status=' . urlencode($filter['status'])
    . '&ipp=' . (int)$items_per_page
    . '&sk=' . urlencode($sort_key)
    . '&sd=' . urlencode($sort_direction);

$pagerUrl = '/admin.php?' . $baseParams . '&pg=';

$rowsPageUrl = '/admin.php?'
    . $baseParams
    . '&pg=1'
    . '&ipp=';

$template->assign('optionPager', optionPager($pagerUrl, $pages, $page));
$template->assign('optionRowsPerPage', optionRowsPerPage($items_per_page));
$template->assign('rowsPageUrl', $rowsPageUrl);

$template->assign('pagerUrlFirst', $pagerUrl . 1);
$template->assign('pagerUrlPrev', $pagerUrl . max(1, $page - 1));
$template->assign('pagerUrlNext', $pagerUrl . min($pages, $page + 1));
$template->assign('pagerUrlLast', $pagerUrl . $pages);
/*
 * Get appointment objects
 */
$appointmentObjects = $appointmentsDao->getObjects(
    $page,
    $condition,
    array($sort_key => $sort_direction),
    $items_per_page
);

$patientMap = array();
$doctorMap  = array();
$appointments = array();

if ($appointmentObjects && is_array($appointmentObjects)) {
    foreach ($appointmentObjects as $appointmentObject) {
        $id  = (int)$appointmentObject->getId();
        $pid = (int)$appointmentObject->getPatientId();
        $did = (int)$appointmentObject->getDoctorId();

        /*
         * Patient
         */
        if ($pid > 0 && !isset($patientMap[$pid])) {
            $p = $patientsDao->getObject($pid);

            $patientMap[$pid] = $p
                ? array(
                    'name'  => trim((string)$p->getFullName()),
                    'phone' => trim((string)$p->getPhone())
                )
                : array(
                    'name'  => 'BN #' . $pid,
                    'phone' => ''
                );
        }

        /*
         * Doctor
         */
        if ($did > 0 && !isset($doctorMap[$did])) {
            $d = $doctorsDao->getObject($did);

            $doctorMap[$did] = $d
                ? array(
                    'name'      => trim((string)$d->getFullName()),
                    'specialty' => trim((string)$d->getSpecialty())
                )
                : array(
                    'name'      => 'BS #' . $did,
                    'specialty' => ''
                );
        }

        $status = strtolower(trim((string)$appointmentObject->getStatus()));

        if ($status === '') {
            $status = 'pending';
        }

        $aptTime = trim((string)$appointmentObject->getAppointmentTime());

        if ($aptTime === '') {
            $aptTime = trim((string)$appointmentObject->getBookTime());
        }

        $datePart = substr($aptTime, 0, 10);
        $timePart = substr($aptTime, 11, 5);

        $appointments[] = array(
            'id'            => $id,
            'code'          => $appointmentObject->getBookingCode()
                                ? $appointmentObject->getBookingCode()
                                : ('APT-' . str_pad($id, 6, '0', STR_PAD_LEFT)),

            'patient_name'  => $patientMap[$pid]['name'] ?? '',
            'patient_phone' => $patientMap[$pid]['phone'] ?? '',

            'doctor_name'   => $doctorMap[$did]['name'] ?? '',
            'specialty'     => $doctorMap[$did]['specialty'] ?? '',

            'date'          => $datePart,
            'time'          => $timePart,

            'type'          => strtolower(trim((string)$appointmentObject->getAppointmentType())),
            'status'        => $status,

            'patient_id'    => $pid,
            'doctor_id'     => $did,

            'reason'        => (string)$appointmentObject->getSymptomsInitial(),
            'note'          => (string)$appointmentObject->getCancelReason(),
        );
    }
}

/*
 * Doctors filter
 */
$doctorObjects = $doctorsDao->getObjects(
    1,
    '`is_active` = 1',
    array('full_name' => 'ASC'),
    100
);

$doctors = array();

if ($doctorObjects && is_array($doctorObjects)) {
    foreach ($doctorObjects as $d) {
        $doctors[] = array(
            'id'        => (int)$d->getId(),
            'full_name' => trim((string)$d->getFullName())
        );
    }
}

/*
 * Current item
 */
$currentId = (int)$request->element('id');
$item = array();

if ($currentId > 0) {
    $itemObject = $appointmentsDao->getObject($currentId);

    if ($itemObject) {
        $pid = (int)$itemObject->getPatientId();
        $did = (int)$itemObject->getDoctorId();

        $aptTime = trim((string)$itemObject->getAppointmentTime());

        if ($aptTime === '') {
            $aptTime = trim((string)$itemObject->getBookTime());
        }

        $datePart = substr($aptTime, 0, 10);
        $timePart = substr($aptTime, 11, 5);

        $item = array(
            'id'               => $currentId,
            'code'             => $itemObject->getBookingCode(),
            'patient_id'       => $pid,
            'doctor_id'        => $did,
            'appointment_date' => $datePart,
            'appointment_time' => $timePart,
            'type'             => strtolower(trim((string)$itemObject->getAppointmentType())),
            'status'           => strtolower(trim((string)$itemObject->getStatus())),
            'reason'           => (string)$itemObject->getSymptomsInitial(),
            'note'             => (string)$itemObject->getCancelReason(),
            'patient_name'     => $patientMap[$pid]['name'] ?? '',
        );
    }
}

/*
 * Assign
 */
$template->assign('appointments', $appointments);
$template->assign('doctors', $doctors);
$template->assign('filter', $filter);
$template->assign('count', $count);
$template->assign('item', $item);
$template->assign('id', $currentId);

$canAdd    = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('appointments', 'add') === 1;
$canEdit   = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('appointments', 'edit') === 1;
$canDelete = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('appointments', 'delete') === 1;
$canClean  = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('appointments', 'clean') === 1;
$template->assign('can_add', $canAdd ? 1 : 0);
$template->assign('can_edit', $canEdit ? 1 : 0);
$template->assign('can_delete', $canDelete ? 1 : 0);
$template->assign('can_clean', $canClean ? 1 : 0);

$templateFile = 'appointments.tpl.html';