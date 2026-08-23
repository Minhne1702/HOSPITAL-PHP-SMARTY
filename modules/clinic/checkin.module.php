<?php
/*************************************************************************
Module Name
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

$templateFile = 'checkin.tpl.html';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole  = isset($_SESSION['clinic_role']) ? strtolower((string)$_SESSION['clinic_role']) : CLINIC_ROLE_GUEST;
// Nếu chưa đăng nhập thì không cho truy cập trang Check-in
if ($clinicUserId <= 0) {
    return;
}
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo;
$clinicUserInfo->checkPermission('checkin', 'view');

include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_queueentrys.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_notifications.class.php');

$appointmentsDao = new ClinicAppointments();
$patientsDao     = new ClinicPatients();
$doctorsDao      = new ClinicDoctors();
$queueDao        = new ClinicQueueEntrys();
$notificationsDao = new ClinicNotifications();
// Lấy điều kiện tìm kiếm và bộ lọc từ request
$searchQuery = trim((string)($_REQUEST['q'] ?? ''));
$filterDate = trim((string)($_GET['date'] ?? ''));
$filterCheckinStatus = trim((string)($_GET['checkin_status'] ?? 'not_checked'));
// Nếu trạng thái lọc không hợp lệ thì mặc định hiển thị các lịch chưa Check-in
if (!in_array($filterCheckinStatus, array('all', 'not_checked', 'checked'), true)) {
	$filterCheckinStatus = 'not_checked';
}


$todayDate = date('Y-m-d');
$pendingAppointments = array();
$foundPatient = null;
$foundAppointment = null;
$doctorRows = array();
$doctorCache = array();
$patientCache = array();
$appointmentByPatientId = array();

// Hàm tạo điều kiện truy vấn lịch hẹn theo ngày và trạng thái Check-in
$buildCheckinCondition = function ($date, $checkinStatus) {
	$conditions = array("`is_active` = 1");

	if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
		$conditions[] = "`appointment_time` >= '" . addslashes($date) . " 00:00:00'";
		$conditions[] = "`appointment_time` <= '" . addslashes($date) . " 23:59:59'";
	}

	if ($checkinStatus === 'not_checked') {
		$conditions[] = "`status` IN ('" . CLINIC_APT_STATUS_PENDING_CONFIRMATION . "','" . CLINIC_APT_STATUS_CONFIRMED . "')";
	} elseif ($checkinStatus === 'checked') {
		$conditions[] = "`status` NOT IN ('" . CLINIC_APT_STATUS_PENDING_CONFIRMATION . "','" . CLINIC_APT_STATUS_CONFIRMED . "','" . CLINIC_APT_STATUS_CANCELLED . "')";
	} else {
		$conditions[] = "`status` <> '" . CLINIC_APT_STATUS_CANCELLED . "'";
	}

	return implode(' AND ', $conditions);
};
// Lấy toàn bộ bác sĩ đang hoạt động để hiển thị danh sách lựa chọn
$doctorObjects = $doctorsDao->getObjects(1, "`is_active` = 1", array('full_name' => 'ASC', 'id' => 'ASC'), 5000);
if ($doctorObjects && is_array($doctorObjects)) {
	foreach ($doctorObjects as $doctorObject) {
		$doctorId = (int)$doctorObject->getId();
		if ($doctorId <= 0) {
			continue;
		}
		$doctorCache[$doctorId] = $doctorObject;
		$doctorRows[] = array(
			'id' => $doctorId,
			'full_name' => $doctorObject->getFullName(),
			'specialty' => $doctorObject->getSpecialty(),
		);
	}
}
// Chuẩn hóa thông tin bệnh nhân để sử dụng cho giao diện
$buildPatientRow = function ($patientObject) {
	if (!$patientObject) {
		return null;
	}

	$patientId = (int)$patientObject->getId();
	if ($patientId <= 0) {
		return null;
	}

	$genderRaw = strtolower(trim((string)$patientObject->getGender()));
	if (in_array($genderRaw, array('m', 'male', 'nam'), true)) {
		$gender = 'male';
	} elseif (in_array($genderRaw, array('f', 'female', 'nu', 'nữ'), true)) {
		$gender = 'female';
	} else {
		$gender = $genderRaw !== '' ? $genderRaw : 'other';
	}

	return array(
		'id' => $patientId,
		'patient_code' => 'BN-' . str_pad($patientId, 6, '0', STR_PAD_LEFT),
		'full_name' => trim((string)$patientObject->getFullName()),
		'birthday' => trim((string)$patientObject->getBirthDate()),
		'gender' => $gender,
		'cccd' => trim((string)$patientObject->getCccd()),
		'phone' => trim((string)$patientObject->getPhone()),
		'bhyt_code' => trim((string)$patientObject->getBhytCode()),
		'drug_allergies' => trim((string)$patientObject->getDrugAllergies()),
	);
};
// Chuẩn hóa dữ liệu lịch hẹn trước khi gửi sang template
$buildAppointmentRow = function ($appointmentObject) use ($patientsDao, $doctorsDao, $doctorCache, $buildPatientRow, $messages, $todayDate) {
	if (!$appointmentObject) {
		return null;
	}

	$appointmentId = (int)$appointmentObject->getId();
	$patientId = (int)$appointmentObject->getPatientId();
	$doctorId = (int)$appointmentObject->getDoctorId();
	$appointmentTime = (string)$appointmentObject->getAppointmentTime();
	$timestamp = $appointmentTime !== '' ? strtotime($appointmentTime) : false;

	$patientObject = $patientsDao->getObject($patientId);
	$doctorObject = isset($doctorCache[$doctorId]) ? $doctorCache[$doctorId] : $doctorsDao->getObject($doctorId);
	$statusMeta = clinicCheckinStatusMeta($appointmentObject->getStatus());
	$isToday = ($timestamp && date('Y-m-d', $timestamp) === $todayDate) ? 1 : 0;
	$patientRow = $buildPatientRow($patientObject);

	return array(
		'id' => $appointmentId,
		'code' => clinicCheckinAppointmentNumericCode($appointmentObject->getBookingCode(), $appointmentId),
		'booking_code' => (string)$appointmentObject->getBookingCode(),
		'patient_id' => $patientId,
		'patient_code' => $patientRow ? $patientRow['patient_code'] : 'BN-' . str_pad($patientId, 6, '0', STR_PAD_LEFT),
		'patient_name' => $patientRow ? $patientRow['full_name'] : $messages['clinic_patients'],
		'patient_phone' => $patientRow ? $patientRow['phone'] : '',
		'doctor_id' => $doctorId,
		'doctor_name' => $doctorObject ? $doctorObject->getFullName() : $messages['clinic_doctor_default'],
		'specialty' => $doctorObject ? $doctorObject->getSpecialty() : $messages['clinic_checkin_general_clinic'],
		'date' => $timestamp ? date('Y-m-d', $timestamp) : substr($appointmentTime, 0, 10),
		'time' => $timestamp ? date('H:i', $timestamp) : substr($appointmentTime, 11, 5),
		'status' => $appointmentObject->getStatus(),
		'status_meta' => $statusMeta,
		'is_today' => $isToday,
		'can_checkin' => ($statusMeta['can_checkin'] == 1 && $isToday == 1) ? 1 : 0,
		'status_can_checkin' => $statusMeta['can_checkin'],
		'symptoms' => $appointmentObject->getSymptomsInitial(),
		'clinic_id' => (int)$appointmentObject->getClinicId(),
	);
};
// Hiển thị thông báo Check-in thành công sau khi duyệt
// Hiển thị thông báo Check-in thành công sau khi duyệt
if (isset($_GET['approved'])) {
    $approvedCode = trim((string)($_GET['code'] ?? ''));
    $queueNumber = (int)($_GET['queue_no'] ?? 0);

    if ($queueNumber > 0) {
        $approvedMessage =
            'Check-in thành công. Mã lịch: <strong>'
            . htmlspecialchars($approvedCode)
            . '</strong>. Số thứ tự: <strong>'
            . $queueNumber
            . '</strong>.';
    } else {
        $approvedMessage = 'Check-in thành công.';

        if ($approvedCode !== '') {
            $approvedMessage .=
                ' Mã lịch: <strong>'
                . htmlspecialchars($approvedCode)
                . '</strong>.';
        }
    }

    $template->assign('success_message', $approvedMessage);
}
// Lấy danh sách lịch hẹn theo điều kiện lọc hiện tại
$appointmentObjects = $appointmentsDao->getObjects(
	1,
	$buildCheckinCondition($filterDate, $filterCheckinStatus),
	array('appointment_time' => 'ASC', 'id' => 'ASC'),
	5000
);

$searchAppointmentObjects = array();
// Nếu có từ khóa tìm kiếm thì lấy toàn bộ lịch để phục vụ tìm kiếm
if ($searchQuery !== '') {
	$searchAppointmentObjects = $appointmentsDao->getObjects(
		1,
		$buildCheckinCondition('', 'all'),
		array('appointment_time' => 'ASC', 'id' => 'ASC'),
		5000
	);
}

$checkinCounts = array('all' => 0, 'not_checked' => 0, 'checked' => 0);
$countObjects = $appointmentsDao->getObjects(1,
	$buildCheckinCondition($filterDate, 'all'),
	array('appointment_time' => 'ASC', 'id' => 'ASC'),
	5000
);
if ($countObjects && is_array($countObjects)) {
	foreach ($countObjects as $countObject) {
		$meta = clinicCheckinStatusMeta($countObject->getStatus());
		$checkinCounts['all']++;
		if ($meta['group'] === 'not_checked') {
			$checkinCounts['not_checked']++;
		} elseif ($meta['group'] === 'checked') {
			$checkinCounts['checked']++;
		}
	}
}

if ($appointmentObjects && is_array($appointmentObjects)) {
	foreach ($appointmentObjects as $appointmentObject) {
		$row = $buildAppointmentRow($appointmentObject);
		if (!$row) {
			continue;
		}

		$pendingAppointments[] = $row;
		$appointmentByPatientId[(int)$row['patient_id']] = $row;

		
	}
}
// Tìm lịch hẹn phù hợp với từ khóa tìm kiếm
if ($searchAppointmentObjects && is_array($searchAppointmentObjects)) {
	foreach ($searchAppointmentObjects as $appointmentObject) {
		$row = $buildAppointmentRow($appointmentObject);
		if (!$row) {
			continue;
		}

		if ($foundAppointment !== null) {
			break;
		}

		$patientMatch = false;
		$searchNeedle = strtolower($searchQuery);

		$haystacks = array(
			strtolower((string)$row['code']),
			strtolower((string)$row['booking_code']),
			strtolower((string)$row['patient_name']),
			strtolower((string)$row['patient_phone']),
			strtolower((string)$row['patient_code']),
			strtolower((string)$row['doctor_name']),
		);

		foreach ($haystacks as $haystack) {
			if ($haystack !== '' && strpos($haystack, $searchNeedle) !== false) {
				$patientMatch = true;
				break;
			}
		}

		if ($patientMatch) {
			$foundAppointment = $row;
			$patientObject = $patientsDao->getObject((int)$row['patient_id']);
			$foundPatient = $buildPatientRow($patientObject);

			$priorityMeta = clinicCheckinPriorityMeta($foundPatient ? $foundPatient['birthday'] : '');
			$template->assign('auto_priority_label', $priorityMeta['label']);
			$template->assign('auto_priority_age', $priorityMeta['age']);
			$template->assign('auto_priority_value', $priorityMeta['priority']);
			break;
		}
	}
}
// Nếu không tìm thấy lịch thì tiếp tục tìm trong danh sách bệnh nhân
if ($searchQuery !== '' && $foundPatient === null) {
	$patientObjects = $patientsDao->getObjects(1, "`is_active` = 1", array('full_name' => 'ASC', 'id' => 'ASC'), 5000);
	if ($patientObjects && is_array($patientObjects)) {
		$searchNeedle = strtolower($searchQuery);
		foreach ($patientObjects as $patientObject) {
			$patientRow = $buildPatientRow($patientObject);
			if (!$patientRow) {
				continue;
			}

			$haystacks = array(
				strtolower((string)$patientRow['full_name']),
				strtolower((string)$patientRow['patient_code']),
				strtolower((string)$patientRow['phone']),
				strtolower((string)$patientRow['cccd']),
				strtolower((string)$patientRow['bhyt_code']),
			);
			$matched = false;
			foreach ($haystacks as $haystack) {
				if ($haystack !== '' && strpos($haystack, $searchNeedle) !== false) {
					$matched = true;
					break;
				}
			}

			if ($matched) {
				$foundPatient = $patientRow;
				$priorityMeta = clinicCheckinPriorityMeta($patientRow['birthday']);
				$template->assign('auto_priority_label', $priorityMeta['label']);
				$template->assign('auto_priority_age', $priorityMeta['age']);
				$template->assign('auto_priority_value', $priorityMeta['priority']);
				if ($searchAppointmentObjects && is_array($searchAppointmentObjects)) {
					foreach ($searchAppointmentObjects as $appointmentObject) {
						$row = $buildAppointmentRow($appointmentObject);
						if ($row && (int)$row['patient_id'] === (int)$patientRow['id']) {
							$foundAppointment = $row;
							break;
						}
					}
				}
				break;
			}
		}
	}
}

$template->assign('search_q', $searchQuery);
$template->assign('found_patient', $foundPatient);
$template->assign('found_appointment', $foundAppointment);
$template->assign('pending_appointments', $pendingAppointments);
$template->assign('pending_count', count($pendingAppointments));
$template->assign('checkin_filter', array(
	'date' => $filterDate,
	'checkin_status' => $filterCheckinStatus,
));
$template->assign('is_today_checkin_filter', $filterDate === '' || $filterDate === $todayDate);
$template->assign('checkin_counts', $checkinCounts);
$template->assign('auto_priority_label', isset($priorityMeta) ? $priorityMeta['label'] : $messages['clinic_checkin_priority_normal']);
$template->assign('auto_priority_age', isset($priorityMeta) ? $priorityMeta['age'] : '');
$template->assign('auto_priority_value', isset($priorityMeta) ? $priorityMeta['priority'] : 0);
$template->assign('doctors', $doctorRows);

