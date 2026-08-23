<?php
$templateFile = 'appointments.tpl.html';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');
include_once(ROOT_PATH . 'includes/clinic_admin/functions.inc.php');
include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_patientinfo.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_specialtys.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctordegrees.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
// Lấy thông tin người dùng
$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$role = isset($_SESSION['clinic_role']) ? strtolower(trim((string)$_SESSION['clinic_role'])) : CLINIC_ROLE_GUEST;

// Gán dữ liêu cho template
$template->assign('current_user_role', $role);
$template->assign('booking_prefill', array());

$template->assign('appointments', array());
$template->assign('appointments_json', '[]');
$template->assign('total', 0);
$template->assign('page', 1);
$template->assign('count', array(
    'all' => 0,
    'pending' => 0,
    'confirmed' => 0,
    'doctor_waiting' => 0,
    'completed' => 0,
    'cancelled' => 0,
));
// lấy bộ lọc URL
$status = isset($_GET['status']) ? trim((string)$_GET['status']) : '';
$q      = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$date   = isset($_GET['date']) ? trim((string)$_GET['date']) : '';
$lang = isset($lang) ? $lang : 'vn';


if ($status === 'all') {
    $status = '';
}

$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
if ($page <= 0) {
    $page = 1;
}

$limit = DEFAULT_ROWS_PER_PAGE;

$template->assign('filter', array(
    'status' => $status,
    'q'      => $q,
    'date'   => $date,
));
// Lấy danh sách khung còn trống của bác sĩ theo ngày
if (isset($_GET['ajax']) && $_GET['ajax'] === 'slots') {
    header('Content-Type: application/json; charset=utf-8');
    
    $doctorId = isset($_GET['doctorid']) ? (int)$_GET['doctorid'] : (isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0);
    $slotDate = isset($_GET['date']) ? trim((string)$_GET['date']) : '';

    $slots = clinicAppointmentsGuestWeekdaySlots($doctorId, $slotDate);

    $appointmentsDao = new ClinicAppointments();

    $bookedRows = $appointmentsDao->getObjects(
        1,
        "`doctor_id` = '$doctorId'
         AND DATE(`appointment_time`) = '" . addslashes($slotDate) . "'
         AND `is_active` = 1
         AND `status` NOT IN ('" . CLINIC_APT_STATUS_CANCELLED . "')",
        array(),
        9999
    );

    $bookedMap = array();
    // Tạo bản đồ các khung giờ đã được đặt
    if ($bookedRows) {
        foreach ($bookedRows as $apt) {
            $aptTime = method_exists($apt, 'getAppointmentTime') ? $apt->getAppointmentTime() : '';
            if ($aptTime !== '') {
                $bookedMap[date('Y-m-d H:i:s', strtotime($aptTime))] = 1;
            }
        }
    }

    $now = time();
    $filteredSlots = array();

    if (is_array($slots)) {
        foreach ($slots as $slot) {
            $slotStart = '';

            if (!empty($slot['slot_start'])) {
                $slotStart = $slot['slot_start'];
            } elseif (!empty($slot['timestart'])) {
                $slotStart = $slot['timestart'];
            } elseif (!empty($slot['time_start'])) {
                $slotStart = $slot['time_start'];
            } elseif (!empty($slot['start_time'])) {
                $slotStart = $slotDate . ' ' . substr($slot['start_time'], 0, 5) . ':00';
            } elseif (!empty($slot['start'])) {
                $slotStart = $slotDate . ' ' . substr($slot['start'], 0, 5) . ':00';
            }

            if ($slotStart === '') {
                continue;
            }

            $slotTimestamp = strtotime(str_replace('T', ' ', $slotStart));

            if ($slotTimestamp === false) {
                continue;
            }

            $slotStartNormalized = date('Y-m-d H:i:s', $slotTimestamp);

            if ($slotTimestamp <= $now) {
                continue;
            }

            if (isset($bookedMap[$slotStartNormalized])) {
                continue;
            }

            if (isset($slot['available']) && (int)$slot['available'] !== 1) {
                continue;
            }

            $slot['available'] = 1;
            $slot['slot_start'] = $slotStartNormalized;

            $filteredSlots[] = $slot;
        }
    }

    echo json_encode(array(
        'success' => true,
        'slots' => $filteredSlots
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
// Lấy bác sĩ theo chuyên khoa
if (isset($_GET['ajax']) && $_GET['ajax'] === 'doctors') {
    header('Content-Type: application/json; charset=utf-8');

    $specialty = isset($_GET['specialty']) ? trim((string)$_GET['specialty']) : '';
    list(, $doctors) = clinicAppointmentsGuestData($lang, $specialty);

    echo json_encode(array(
        'success' => true,
        'specialty' => $specialty,
        'doctors' => $doctors
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
// Xủ lý đặt lịch hẹn của khách vãng lai (không đăng nhập)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'guest_submit') {
    $prefill = array(
        'full_name' => isset($_POST['full_name']) ? trim((string)$_POST['full_name']) : '',
        'phone' => isset($_POST['phone']) ? trim((string)$_POST['phone']) : '',
        'email' => isset($_POST['email']) ? trim((string)$_POST['email']) : '',
        'birth_date' => isset($_POST['birth_date']) ? trim((string)$_POST['birth_date']) : '',
        'gender' => isset($_POST['gender']) ? trim((string)$_POST['gender']) : '',
        'cccd' => isset($_POST['cccd']) ? trim((string)$_POST['cccd']) : '',
        'bhyt_code' => isset($_POST['bhyt_code']) ? trim((string)$_POST['bhyt_code']) : '',
        'address' => isset($_POST['address']) ? trim((string)$_POST['address']) : ''
    );

    $doctorId = isset($_POST['doctorid']) ? (int)$_POST['doctorid'] : 0;
    $slotDate = isset($_POST['date']) ? trim((string)$_POST['date']) : '';
    $time = isset($_POST['time']) ? substr(trim((string)$_POST['time']), 0, 5) : '';
    $timeslotId = isset($_POST['timeslot_id']) ? (int)$_POST['timeslot_id'] : 0;
    $appointmentType = isset($_POST['type']) ? trim((string)$_POST['type']) : 'offline';
    $note = isset($_POST['note']) ? trim((string)$_POST['note']) : '';

    if ($doctorId <= 0 || $slotDate === '' || $time === '' || $timeslotId <= 0) {
        clinicAppointmentsRedirectGuestError('Vui lòng chọn bác sĩ và khung giờ khám.', $prefill);
    }

    if ($prefill['full_name'] === '' || $prefill['phone'] === '') {
        clinicAppointmentsRedirectGuestError('Vui lòng nhập họ tên và số điện thoại.', $prefill);
    }

    $slotStart = $slotDate . ' ' . $time . ':00';

    if (strtotime($slotStart) !== false && strtotime($slotStart) <= time()) {
        clinicAppointmentsRedirectGuestError('Khung giờ đã qua. Vui lòng chọn khung giờ khác.', $prefill);
    }

    $patientId = 0;
    $patientsDao = new ClinicPatients();
    $patient = false;

    if ($prefill['cccd'] !== '') {
        $patient = $patientsDao->getByCCCD($prefill['cccd']);
    }

    if (!$patient && $prefill['phone'] !== '') {
        $patient = $patientsDao->getByPhone($prefill['phone']);
    }

    $birthDate = $prefill['birth_date'] !== '' ? $prefill['birth_date'] : null;
    $gender = in_array($prefill['gender'], array('male', 'female', 'other'), true) ? $prefill['gender'] : 'other';

    if ($patient && is_object($patient) && (int)$patient->getId() > 0) {
        $patientId = (int)$patient->getId();

        $patientsDao->updateData(array(
            'cccd' => $prefill['cccd'],
            'full_name' => $prefill['full_name'],
            'birth_date' => $birthDate,
            'gender' => $gender,
            'bhyt_code' => $prefill['bhyt_code'],
            'phone' => $prefill['phone'],
            'email' => $prefill['email'],
            'address' => $prefill['address'],
            'is_active' => 1
        ), $patientId);
    } else {
        $patientInfo = new ClinicPatientInfo(
            0,
            $prefill['cccd'],
            $prefill['full_name'],
            $birthDate,
            $gender,
            $prefill['bhyt_code'],
            $prefill['phone'],
            $prefill['email'],
            $prefill['address'],
            '',
            '',
            1,
            0,
            date('Y-m-d H:i:s')
        );

        $patientId = (int)$patientsDao->addData($patientInfo);
    }

    if ($patientId <= 0) {
        clinicAppointmentsRedirectGuestError('Không tạo được hồ sơ bệnh nhân. Vui lòng thử lại.', $prefill);
    }

    $holdResult = clinicApiReserveBookingSlot($patientId, $doctorId, $slotStart, 15);

    if (empty($holdResult['success'])) {
        clinicAppointmentsRedirectGuestError(
            isset($holdResult['message']) ? $holdResult['message'] : 'Không giữ được khung giờ. Vui lòng chọn ca khác.',
            $prefill
        );
    }

    $bookingResult = clinicApiCreateBooking(
        $patientId,
        $doctorId,
        $slotDate,
        $timeslotId,
        $appointmentType,
        $note,
        0
    );

    if (empty($bookingResult['success'])) {
        clinicAppointmentsRedirectGuestError(
            isset($bookingResult['message']) ? $bookingResult['message'] : 'Không tạo được lịch hẹn. Vui lòng thử lại.',
            $prefill
        );
    }

    $appointmentId = isset($bookingResult['appointment_id']) ? (int)$bookingResult['appointment_id'] : 0;
    $code = isset($bookingResult['booking_code']) ? trim((string)$bookingResult['booking_code']) : '';

    if ($appointmentId > 0) {
        header(
            'Location: /appointment-pay?apt_id=' .
            $appointmentId .
            '&new=1&code=' .
            urlencode($code)
        );
        exit;
    }

    header('Location: /appointments?guest_success=1&code=' . urlencode($code));
    exit;
}
// Nếu là khách thì hiển thị form đặt lịch
if ($clinicUserId <= 0) {
    list($specialties, $doctors) = clinicAppointmentsGuestData($lang);

    $bookingPrefill = array(
        'full_name' => '',
        'phone' => '',
        'email' => '',
        'birth_date' => '',
        'gender' => '',
        'cccd' => '',
        'bhyt_code' => '',
        'address' => ''
    );

    if (!empty($_SESSION['guest_booking_prefill']) && is_array($_SESSION['guest_booking_prefill'])) {
        $bookingPrefill = array_merge($bookingPrefill, $_SESSION['guest_booking_prefill']);
        unset($_SESSION['guest_booking_prefill']);
    }

    if (!empty($_SESSION['guest_booking_error'])) {
        $template->assign('error_message', $_SESSION['guest_booking_error']);
        unset($_SESSION['guest_booking_error']);
    }

    if (!empty($_GET['guest_success'])) {
        $code = isset($_GET['code']) ? trim((string)$_GET['code']) : '';
        $msg = 'Đặt lịch thành công.';
        if ($code !== '') {
            $msg .= ' Mã lịch: ' . $code;
        }
        $template->assign('success_message', $msg);
    }

    $template->assign('specialties', $specialties);
    $template->assign('doctors', $doctors);
    $template->assign('booking_prefill', $bookingPrefill);
    return;
}

$userIdForAppointment = $clinicUserId;
// Đăng nhập
if ($role == CLINIC_ROLE_PATIENT) {
    $patientsDao = new ClinicPatients();

    $patientObjects = $patientsDao->getObjects(
        1,
        "`user_id` = '$clinicUserId' AND `is_active` = 1",
        array(),
        1
    );

    if ($patientObjects && isset($patientObjects[0])) {
        $userIdForAppointment = (int)$patientObjects[0]->getId();
    }
}

if ($role == CLINIC_ROLE_DOCTOR) {
    $doctorsDao = new ClinicDoctors();

    $doctorObjects = $doctorsDao->getObjects(
        1,
        "`user_id` = '$clinicUserId' AND `is_active` = 1",
        array(),
        1
    );

    if ($doctorObjects && isset($doctorObjects[0])) {
        $userIdForAppointment = (int)$doctorObjects[0]->getId();
    }
}
// Lấy danh sách lịch hẹn từ
$result = clinicApiGetAppointments(
    $userIdForAppointment,
    $role,
    $status,
    $page,
    $limit
);

$appointments = array();
$total = 0;

if (isset($result['success']) && $result['success']) {
    $appointments = isset($result['data']) && is_array($result['data']) ? $result['data'] : array();
    $total = isset($result['total']) ? (int)$result['total'] : count($appointments);
}

if ($q !== '') {
    $keyword = mb_strtolower($q, 'UTF-8');

    $appointments = array_values(array_filter($appointments, function ($apt) use ($keyword) {
        $blob = '';

        $fields = array(
            'patient_name',
            'patient_code',
            'doctor_name',
            'code',
            'booking_code',
            'apt_id',
            'id',
            'symptoms',
            'symptoms_initial'
        );

        foreach ($fields as $field) {
            if (isset($apt[$field])) {
                $blob .= ' ' . $apt[$field];
            }
        }

        $blob = mb_strtolower($blob, 'UTF-8');

        return mb_strpos($blob, $keyword, 0, 'UTF-8') !== false;
    }));
}

/*
 * Lọc theo ngày.
 * Template có thể dùng date hoặc appointment_date.
 */
if ($date !== '') {
    $appointments = array_values(array_filter($appointments, function ($apt) use ($date) {
        $aptDate = '';

        if (!empty($apt['date'])) {
            $aptDate = substr((string)$apt['date'], 0, 10);
        } elseif (!empty($apt['appointment_date'])) {
            $aptDate = substr((string)$apt['appointment_date'], 0, 10);
        } elseif (!empty($apt['appointment_time'])) {
            $aptDate = substr((string)$apt['appointment_time'], 0, 10);
        }

        return $aptDate === $date;
    }));
}

if ($q !== '' || $date !== '') {
    $total = count($appointments);
}

$countResult = clinicApiGetAppointments(
    $userIdForAppointment,
    $role,
    '',
    1,
    10000
);

$countAppointments = array();

if (!empty($countResult['success']) && isset($countResult['data']) && is_array($countResult['data'])) {
    $countAppointments = $countResult['data'];
}
/*
 * Count cho tab.
 * Tính trên danh sách sau khi lấy từ API.
 */
$count = array(
    'all' => 0,
    'pending' => 0,
    'confirmed' => 0,
    'doctor_waiting' => 0,
    'completed' => 0,
    'cancelled' => 0,
);
// Đếm số lịch theo trạng thái
foreach ($$countAppointments as $apt) {
    $st = isset($apt['status']) ? strtolower(trim((string)$apt['status'])) : '';

    $count['all']++;

    if ($st == 'pending' || $st == 'pending_confirmation' || $st == 'pending_special_approval') {
        $count['pending']++;
    }

    if ($st == 'confirmed') {
        $count['confirmed']++;
    }

    if ($st == 'waiting' || $st == 'waiting_exam' || $st == 'confirmed') {
        $count['doctor_waiting']++;
    }

    if ($st == 'completed') {
        $count['completed']++;
    }

    if ($st == 'cancelled') {
        $count['cancelled']++;
    }
}
$pages = (int)ceil($total / DEFAULT_ROWS_PER_PAGE);

if ($pages <= 0) {
    $pages = 1;
}

$pagerUrl = '/appointments?'
    . ($status !== '' ? 'status=' . urlencode($status) . '&' : '')
    . ($q !== '' ? 'q=' . urlencode($q) . '&' : '')
    . ($date !== '' ? 'date=' . urlencode($date) . '&' : '')
    . 'p=%d';

include_once ROOT_PATH . 'includes/functions.inc.php'; 
$template->assign( 'pager', LinkPager($pagerUrl, $pages, $page) );
$template->assign('appointments', $appointments);
$template->assign('appointments_json', json_encode($appointments, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

$canEdit    = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('appointments', 'edit') === 1;
$canCheckin = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('checkin', 'view') === 1;
$template->assign('can_edit', $canEdit ? 1 : 0);
$template->assign('can_checkin', $canCheckin ? 1 : 0);

$template->assign('total', $total);
$template->assign('page', $page);
$template->assign('limit', $limit);
$template->assign('count', $count);
