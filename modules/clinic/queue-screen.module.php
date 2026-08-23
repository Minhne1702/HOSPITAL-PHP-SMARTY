<?php

$templateFile = 'queue-screen.tpl.html';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole  = isset($_SESSION['clinic_role']) ? (string)$_SESSION['clinic_role'] : CLINIC_ROLE_GUEST;

if ($clinicUserId <= 0) {
    return;
}

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_queueentrys.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');

global $clinicUserInfo;
if ($clinicUserInfo && is_object($clinicUserInfo)) {
    $clinicUserInfo->checkPermission('queue', 'view');
}

$doctorsDao      = new ClinicDoctors();
$queueDao        = new ClinicQueueEntrys();
$appointmentsDao = new ClinicAppointments();
$patientsDao     = new ClinicPatients();

if ($currentRole !== CLINIC_ROLE_DOCTOR) {
    $template->assign('screen_error', 'Chỉ bác sĩ mới được mở màn hình hàng chờ.');
    return;
}

$doctorInfo = $doctorsDao->getByUserId($clinicUserId);
if (!$doctorInfo) {
    $template->assign('screen_error', 'Không tìm thấy thông tin bác sĩ.');
    return;
}

$doctorId = (int)$doctorInfo->getId();
$clinicId = (int)$doctorInfo->getClinicId();
// Lấy ngày được chọn từ URL, nếu không hợp lệ thì mặc định là hôm nay
$selectedDate = trim((string)($_GET['date'] ?? ''));
if ($selectedDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate) || strtotime($selectedDate) === false) {
    $selectedDate = date('Y-m-d');
}

$allQueue = $queueDao->getObjects(
    1,
    "`is_active` = 1",
    array('priority' => 'DESC', 'queue_number' => 'ASC'),
    9999
);


$queueData = array();

$count = array(
    CLINIC_QUEUE_STATUS_WAITING      => 0,
    CLINIC_QUEUE_STATUS_IN_PROGRESS => 0,
    CLINIC_QUEUE_STATUS_DONE        => 0,
);

$priorityMap = array(
    3 => 'emergency',
    2 => 'elderly',
    1 => 'child',
    0 => 'normal'
);

$queueByAppointmentId = array();
// Duyệt các queue entry đã có trong hệ thống
if ($allQueue) {
    foreach ($allQueue as $q) {
        $appt = $appointmentsDao->getObject($q->getAppointmentId());

        if (!$appt) {
            continue;
        }
        // Chỉ lấy hàng chờ thuộc bác sĩ đang đăng nhập
        if ((int)$appt->getDoctorId() !== $doctorId) {
            continue;
        }

        $effectiveDate = '';
        $effectiveTime = '';
        // Ưu tiên lấy ngày giờ từ appointment_time
        if ($appt->getAppointmentTime()) {
            $aptTime = (string)$appt->getAppointmentTime();

            if (strtotime($aptTime) !== false) {
                $effectiveDate = date('Y-m-d', strtotime($aptTime));
                $effectiveTime = date('H:i', strtotime($aptTime));
            }
        }
        // Nếu lịch hẹn không có appointment_time thì lấy theo thời gian tạo queue
        if ($effectiveDate === '') {
            $createdAt = (string)$q->getCreatedAt();

            if (strtotime($createdAt) !== false) {
                $effectiveDate = date('Y-m-d', strtotime($createdAt));
                $effectiveTime = date('H:i', strtotime($createdAt));
            }
        }
        // Chỉ hiển thị hàng chờ đúng ngày đang chọn
        if ($effectiveDate !== $selectedDate) {
            continue;
        }

        $queueByAppointmentId[(int)$q->getAppointmentId()] = true;

        $pat = $patientsDao->getObject($q->getPatientId());

        $status = (string)$q->getStatus();

        if (!isset($count[$status])) {
            $count[$status] = 0;
        }
        $count[$status]++;

        $pLabel = isset($priorityMap[(int)$q->getPriority()])
            ? $priorityMap[(int)$q->getPriority()]
            : 'normal';

        $queueData[] = array(
            'id'             => (int)$q->getId(),
            'queue'          => (int)$q->getQueueNumber(),
            'booking_code'   => $appt ->getBookingCode(),
            'patient_code'   => $pat ? 'BN-' . str_pad($pat->getId(), 4, '0', STR_PAD_LEFT) : 'BN-0000',
            'patient_id'     => (int)$q->getPatientId(),
            'priority'       => $pLabel,
            'patient_name'   => $pat ? (string)$pat->getFullName() : '',
            'time'           => $effectiveTime,
            'start_time'     => $status === CLINIC_QUEUE_STATUS_IN_PROGRESS ? date('H:i', strtotime($q->getCreatedAt())) : '',
            'status'         => $status,
            'appointment_id' => (int)$q->getAppointmentId(),
            'effective_date' => $effectiveDate
        );
    }
}

/*
 * Thêm các lịch hẹn chưa có queue entry.
 * Đoạn này giúp màn hình vẫn hiện bệnh nhân đã đặt lịch nhưng chưa được tạo queue entry.
 */
$appointmentObjects = $appointmentsDao->getObjects(
    1,
    "`doctor_id` = '$doctorId' AND `is_active` = 1",
    array('appointment_time' => 'ASC', 'id' => 'ASC'),
    9999
);
// Lấy toàn bộ lịch hẹn đang hoạt động của bác sĩ đang đăng nhập
if ($appointmentObjects) {
    foreach ($appointmentObjects as $appt) {
        $aptTime = (string)$appt->getAppointmentTime();
        // Lấy thời gian khám của lịch hẹn
        if ($aptTime === '' || strtotime($aptTime) === false) {
            continue;
        }

        if (date('Y-m-d', strtotime($aptTime)) !== $selectedDate) {
            continue;
        }
        // Bỏ qua nếu lịch hẹn đã có queue entry
        if (!empty($queueByAppointmentId[(int)$appt->getId()])) {
            continue;
        }

        $status = (string)$appt->getStatus();

        if (!in_array($status, array(
            CLINIC_APT_STATUS_WAITING_EXAM,
            CLINIC_APT_STATUS_IN_EXAM,
            CLINIC_APT_STATUS_PENDING_PAYMENT,
            CLINIC_APT_STATUS_PENDING_DISPENSE,
        ), true)) {
            continue;
        }

        $queueStatus = CLINIC_QUEUE_STATUS_WAITING;

        if ($status === CLINIC_APT_STATUS_IN_EXAM) {
            $queueStatus = CLINIC_QUEUE_STATUS_IN_PROGRESS;
        } elseif (in_array($status, array(
            CLINIC_APT_STATUS_PENDING_PAYMENT,
            CLINIC_APT_STATUS_PENDING_DISPENSE,
            CLINIC_APT_STATUS_COMPLETED,
        ), true)) {
            $queueStatus = CLINIC_QUEUE_STATUS_DONE;
        }

        if (!isset($count[$queueStatus])) {
            $count[$queueStatus] = 0;
        }
        $count[$queueStatus]++;

        $pat = $patientsDao->getObject($appt->getPatientId());
        // Tính mức ưu tiên dựa trên triệu chứng hoặc tuổi bệnh nhân
        $priority = 'normal';
        $birthDate = $pat ? (string)$pat->getBirthDate() : '';
        $age = '';

        if ($birthDate && strtotime($birthDate) !== false) {
            $age = (int)floor((time() - strtotime($birthDate)) / (365.25 * 86400));
        }

        $symptomsInitial = (string)$appt->getSymptomsInitial();
        if (strpos($symptomsInitial, '[priority:emergency]') !== false) {
            $priority = 'emergency';
        } elseif ($age !== '' && $age >= 60) {
            $priority = 'elderly';
        } elseif ($age !== '' && $age <= 12) {
            $priority = 'child';
        }

        $queueData[] = array(
            'id'             => 'apt-' . $appt->getId(),
            'patient_code'   => $pat ? 'BN-' . str_pad($pat->getId(), 4, '0', STR_PAD_LEFT) : 'BN-0000',
            'patient_id'     => (int)$appt->getPatientId(),
            'patient_name'   => $pat ? (string)$pat->getFullName() : '',
            'priority'       => $priority,
            'time'           => date('H:i', strtotime($aptTime)),
            'start_time'     => '',
            'status'         => $queueStatus,
            'appointment_id' => (int)$appt->getId(),
            'effective_date' => $selectedDate
        );
    }
}
// Sắp xếp danh sách hàng chờ theo số thứ tự queue trước,
// nếu chưa có queue number thì xếp theo giờ khám
usort($queueData, function ($a, $b) {
    $qa = isset($a['queue']) ? (int)$a['queue'] : 999999;
    $qb = isset($b['queue']) ? (int)$b['queue'] : 999999;

    if ($qa !== $qb) {
        return $qa - $qb;
    }

    $timeA = isset($a['time']) ? (string)$a['time'] : '';
    $timeB = isset($b['time']) ? (string)$b['time'] : '';

    return strcmp($timeA, $timeB);
});

$template->assign('screen_queue', $queueData);
$template->assign('count', $count);
$template->assign('selected_date', $selectedDate);
$template->assign('selected_date_label', date('d/m/Y', strtotime($selectedDate)));
$template->assign('doctor_name', (string)$doctorInfo->getFullName());
$template->assign('now_time', date('H:i'));
