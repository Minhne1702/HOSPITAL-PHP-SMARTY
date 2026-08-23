<?php
/*************************************************************************
Module Name
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

$templateFile = 'queue.tpl.html';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
        $currentRole  = isset($_SESSION['clinic_role'])    ? (string)$_SESSION['clinic_role']  : CLINIC_ROLE_GUEST;
        if ($clinicUserId <= 0) {
            return;
        }
        include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
        global $clinicUserInfo;
        $clinicUserInfo->checkPermission('queue', 'view');

        include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_queueentrys.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');


        $doctorsDao = new ClinicDoctors();
        $doctorInfo = $doctorsDao->getByUserId($clinicUserId);
        
        if ($currentRole === CLINIC_ROLE_DOCTOR) {
            if (!$doctorInfo) return;
            $clinicId = (int)$doctorInfo->getClinicId();
        } else {
            $clinicId = 0;
        }

        $queueDao        = new ClinicQueueEntrys();
        $appointmentsDao = new ClinicAppointments();
        $patientsDao     = new ClinicPatients();

        $selectedDate = trim((string)($_GET['date'] ?? ''));
        if ($selectedDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate) || strtotime($selectedDate) === false) {
            $selectedDate = date('Y-m-d');
        }
        $prevDate = date('Y-m-d', strtotime($selectedDate . ' -1 day'));
        $nextDate = date('Y-m-d', strtotime($selectedDate . ' +1 day'));
        $selectedDateLabel = date('d/m/Y', strtotime($selectedDate));
        $isTodayQueue = $selectedDate === date('Y-m-d');
        
        if ($currentRole === CLINIC_ROLE_DOCTOR) {
            // Lấy toàn bộ hàng chờ đang hoạt động
    $allQueue = $queueDao->getObjects(
        1,
        "is_active = 1",
        array('priority' => 'DESC', 'queue_number' => 'ASC'),
        9999
    );
        } else {
            $allQueue = $queueDao->getObjects(1, "is_active = 1", array('priority' => 'DESC', 'queue_number' => 'ASC'), 9999);
        }
        
        if ($currentRole === CLINIC_ROLE_DOCTOR && $doctorInfo) {
            $appointmentObjects = $appointmentsDao->getObjects(
                1,
                "`doctor_id` = '" . (int)$doctorInfo->getId() . "' AND `is_active` = 1",
                array('appointment_time' => 'ASC', 'id' => 'ASC'),
                9999
            );
        } else {
           // Nếu là bác sĩ thì chỉ lấy lịch hẹn của bác sĩ đó
            $appointmentObjects = $appointmentsDao->getObjects(
                1,
                "`is_active` = 1",
                array('appointment_time' => 'ASC', 'id' => 'ASC'),
                99999
            );
        }

        $queueData   = array();
        $count       = array(
            CLINIC_QUEUE_STATUS_WAITING      => 0,
            CLINIC_QUEUE_STATUS_IN_PROGRESS => 0,
            CLINIC_QUEUE_STATUS_DONE        => 0,
        );
        $priorityMap = array(3 => 'emergency', 2 => 'elderly', 1 => 'child', 0 => 'normal');
        $queueByAppointmentId = array();
        $queueNoByAppointmentId = array();
        $queueIdsByDate = array();

        if ($allQueue) {
            foreach ($allQueue as $q) {
                // Lấy lịch hẹn tương ứng với queue entry
                $appt = $appointmentsDao->getObject($q->getAppointmentId());
        if (!$appt) {
            continue;
        }

        if ($currentRole === CLINIC_ROLE_DOCTOR && $doctorInfo) {
            if ((int)$appt->getDoctorId() !== (int)$doctorInfo->getId()) {
                continue;
            }
        }
        // Xác định ngày và giờ hiển thị dựa trên appointment_time
                $effectiveDate = '';
                $effectiveTime = '';
                if ($appt && $appt->getAppointmentTime()) {
                    $aptTime = (string)$appt->getAppointmentTime();
                    if (strtotime($aptTime) !== false) {
                        $effectiveDate = date('Y-m-d', strtotime($aptTime));
                        $effectiveTime = date('H:i', strtotime($aptTime));
                    }
                }
                if ($effectiveDate === '') {
                    $createdAt = (string)$q->getCreatedAt();
                    if (strtotime($createdAt) !== false) {
                        $effectiveDate = date('Y-m-d', strtotime($createdAt));
                        $effectiveTime = date('H:i', strtotime($createdAt));
                    }
                }
                // Chỉ lấy queue đúng ngày đang chọn
                if ($effectiveDate !== $selectedDate) {
                    continue;
                }
                // Đánh dấu lịch hẹn này đã có queue entry
                $queueIdsByDate[] = (int)$q->getId();
                if ($appt) {
                    $queueByAppointmentId[(int)$q->getAppointmentId()] = true;
                    $queueNoByAppointmentId[(int)$q->getAppointmentId()] = (int)$q->getQueueNumber();
                }
                // Lấy thông tin bệnh nhân và triệu chứng ban đầu
                $pat      = $patientsDao->getObject($q->getPatientId());
                $symptoms = $appt ? (string)$appt->getSymptomsInitial() : '';
                if (strpos($symptoms, '[priority:emergency]') !== false) {
                    $symptoms = trim(str_replace('[priority:emergency]', '', $symptoms));
                }
                $status   = (string)$q->getStatus();
                $pLabel   = isset($priorityMap[(int)$q->getPriority()]) ? $priorityMap[(int)$q->getPriority()] : 'normal';

                if (isset($count[$status])) $count[$status]++;

                $birthDate = $pat ? (string)$pat->getBirthDate() : '';
                $age = '';
                // Tính tuổi bệnh nhân để hiển thị
                if ($birthDate) {
                    $age = (int)floor((time() - strtotime($birthDate)) / (365.25 * 86400));
                }
                // Lấy tên bệnh nhân, nếu trống thì dùng mã bệnh nhân
                $patientName = '';
                if ($pat) {
                    $patientName = trim((string)$pat->getFullName());

                    if ($patientName === '') {
                        $patientName = 'BN-' . str_pad($pat->getId(), 4, '0', STR_PAD_LEFT);
                    }
                }
                    
                $queueData[] = array(
                    'id'             => $q->getId(),
                    'queue_no'       => (int)$q->getQueueNumber(),
                    'appointment_start' => $appt ? date('H:i', strtotime($appt->getAppointmentTime())) : '',
                    'appointment_type' => $appt ? $appt->getAppointmentType() : '',
                    'booking_code'   => $appt ? $appt->getBookingCode() : '',
                    'booking_source' => $appt && method_exists($appt, 'getBookingSource') ? $appt->getBookingSource() : 'web',
                    'patient_name'   => $patient,
                    'patient_code'   => $pat ? 'BN-' . str_pad($pat->getId(), 4, '0', STR_PAD_LEFT) : '',
                    'patient_id'     => $q->getPatientId(),
                    'age'            => $age,
                    'gender'         => $pat ? (string)$pat->getGender() : '',
                    'symptoms'       => $symptoms,
                    'priority'       => $pLabel,
                    'time'           => $effectiveTime,
                    'start_time'     => $status === CLINIC_QUEUE_STATUS_IN_PROGRESS ? date('H:i', strtotime($q->getCreatedAt())) : '',
                    'status'         => $status,
                    'appointment_id' => $q->getAppointmentId(),
                    'effective_date' => $effectiveDate,
                );
            }
        }
// Duyệt danh sách lịch hẹn để bổ sung các lịch chưa có queue entry
        if ($appointmentObjects) {
            $todayTs = strtotime($selectedDate);
            foreach ($appointmentObjects as $appt) {
                $aptTime = (string)$appt->getAppointmentTime();
                if ($aptTime === '' || strtotime($aptTime) === false) {
                    continue;
                }
// Chỉ lấy lịch hẹn đúng ngày đang chọn
                if (date('Y-m-d', strtotime($aptTime)) !== $selectedDate) {
                    continue;
                }

                $status = (string)$appt->getStatus();
                // Chỉ lấy các lịch đang nằm trong quy trình khám
                if (!in_array($status, array(
                    CLINIC_APT_STATUS_WAITING_EXAM,
                    CLINIC_APT_STATUS_IN_EXAM,
                    CLINIC_APT_STATUS_PENDING_PAYMENT,
                    CLINIC_APT_STATUS_PENDING_DISPENSE,
                ), true)) {
                    continue;
                }

                if (!empty($queueByAppointmentId[(int)$appt->getId()])) {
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
// Lấy thông tin bệnh nhân và tính tuổi
                $pat = $patientsDao->getObject($appt->getPatientId());
                $birthDate = $pat ? (string)$pat->getBirthDate() : '';
                $age = '';
                if ($birthDate) {
                    $age = (int)floor((time() - strtotime($birthDate)) / (365.25 * 86400));
                }

                $symptomsInitial = (string)$appt->getSymptomsInitial();
                $isEmergency = strpos($symptomsInitial, '[priority:emergency]') !== false;
                $displaySymptoms = trim(str_replace('[priority:emergency]', '', $symptomsInitial));

                $priority = 0;
                if ($isEmergency) {
                    $priority = 3;
                } elseif ($age !== '' && $age >= 60) {
                    $priority = 2;
                } elseif ($age !== '' && $age <= 12) {
                    $priority = 1;
                }

                $countStatus = $queueStatus;
                if (!isset($count[$countStatus])) {
                    $count[$countStatus] = 0;
                }
                $count[$countStatus]++;
                $patientName = '';
                if ($pat) {
                    $patientName = trim((string)$pat->getFullName());

                    if ($patientName === '') {
                        $patientName = 'BN-' . str_pad($pat->getId(), 4, '0', STR_PAD_LEFT);
                    }
                }

                $queueData[] = array(
                    'id'            => 'apt-' . $appt->getId(),
                    'queue_no' => isset($queueNoByAppointmentId[(int)$appt->getId()])
                        ? $queueNoByAppointmentId[(int)$appt->getId()]
                        : 'Lịch hẹn',
                    'booking_code'   => $appt->getBookingCode(),
                    'appointment'    => $appt -> getAppointmentTime(),
                    'appointment_type' => $appt ? $appt->getAppointmentType() : '',
                    'patient_name' => $patientName,
                    'booking_source' => $appt && method_exists($appt, 'getBookingSource') ? $appt->getBookingSource() : 'web',
                    'patient_code'   => $pat ? 'BN-' . str_pad($pat->getId(), 4, '0', STR_PAD_LEFT) : '',
                    'patient_id'     => (int)$appt->getPatientId(),
                    'age'            => $age,
                    'gender'         => $pat ? (string)$pat->getGender() : '',
                    'symptoms'       => $displaySymptoms,
                    'priority'       => $priority === 3 ? 'emergency' : ($priority === 2 ? 'elderly' : ($priority === 1 ? 'child' : 'normal')),
                    'time'           => date('H:i', strtotime($aptTime)),
                    'start_time'     => '',
                    'status'         => $queueStatus,
                    'appointment_id' => $appt->getId(),
                    'effective_date' => $selectedDate,
                );
            }
        }

usort($queueData, function ($a, $b) {
    // 1. Ca/giờ hẹn trước
    $timeA = isset($a['time']) ? (string)$a['time'] : '';
    $timeB = isset($b['time']) ? (string)$b['time'] : '';

    if ($timeA !== $timeB) {
        return strcmp($timeA, $timeB);
    }

    // 2. Cùng ca: đặt qua web trước, walk-in/tại chỗ sau
    $sourceA = isset($a['booking_source']) ? (string)$a['booking_source'] : 'web';
    $sourceB = isset($b['booking_source']) ? (string)$b['booking_source'] : 'web';

    $isWebA = ($sourceA === 'web') ? 1 : 0;
    $isWebB = ($sourceB === 'web') ? 1 : 0;

    if ($isWebA !== $isWebB) {
        return $isWebB - $isWebA;
    }

    if ($isWebA !== $isWebB) {
        return $isWebB - $isWebA;
    }

    // 3. Cùng nhóm mới xét ưu tiên
    $priorityRank = array(
        'emergency' => 3,
        'elderly'   => 2,
        'child'     => 1,
        'normal'    => 0
    );

    $priorityA = isset($priorityRank[$a['priority'] ?? 'normal']) ? $priorityRank[$a['priority']] : 0;
    $priorityB = isset($priorityRank[$b['priority'] ?? 'normal']) ? $priorityRank[$b['priority']] : 0;

    if ($priorityA !== $priorityB) {
        return $priorityB - $priorityA;
    }

    // 4. Cuối cùng mới tới số chờ
    $qa = isset($a['queue_no']) && is_numeric($a['queue_no']) ? (int)$a['queue_no'] : 999999;
    $qb = isset($b['queue_no']) && is_numeric($b['queue_no']) ? (int)$b['queue_no'] : 999999;

    return $qa - $qb;
});

        
        if ($currentRole === CLINIC_ROLE_RECEPTIONIST) {
            include_once(ROOT_PATH . 'classes/dao/clinic_specialtys.class.php');
            $specialtysDao = new ClinicSpecialtys();
            $specObjs = $specialtysDao->getObjects(1, '`is_active` = 1', array('name' => 'ASC'), 999);
            $specialties = array();
            if ($specObjs) {
                foreach ($specObjs as $s) {
                    $n = trim((string)$s->getName());
                    if ($n !== '') $specialties[] = array('_id' => $s->getId(), 'id' => $s->getId(), 'name' => $n);
                }
            }

           
            $allDoctors = $doctorsDao->getObjects(1, '1>0', array('full_name' => 'ASC'), 9999);
            $doctorsBySpec = array();
            $doctorsList = array();
            if ($allDoctors) {
                foreach ($allDoctors as $d) {
                    $spec = trim((string)$d->getSpecialty());
                    $docRec = array('_id' => $d->getId(), 'full_name' => $d->getFullName(), 'specialty' => $spec, 'is_active' => (int)$d->getIsActive());
                    $doctorsList[] = $docRec;
                    $key = $spec === '' ? $messages['clinic_queue_other'] : $spec;
                    if (!isset($doctorsBySpec[$key])) $doctorsBySpec[$key] = array();
                    $doctorsBySpec[$key][] = $docRec;
                }
            }

            
            $patientsByDoctor = array();
            
            foreach ($queueData as $row) {
                $did = '';
                
                $aptId = isset($row['appointment_id']) ? (int)$row['appointment_id'] : 0;
                if ($aptId > 0) {
                    $aptObj = $appointmentsDao->getObject($aptId);
                    if ($aptObj) $did = (int)$aptObj->getDoctorId();
                }
                
                $docKey = $did > 0 ? (string)$did : 'unknown';
                if (!isset($patientsByDoctor[$docKey])) $patientsByDoctor[$docKey] = array();
                $patientsByDoctor[$docKey][] = $row;
            }

            $template->assign('specialties', $specialties);
            $template->assign('doctors_list', $doctorsList);
            $template->assign('doctors_by_spec', $doctorsBySpec);
            $template->assign('patients_by_doctor', $patientsByDoctor);
            $template->assign('queue', $queueData);
            $template->assign('count', $count);
            $template->assign('clinic_user_id', $clinicUserId);
            $template->assign('selected_date', $selectedDate);
            $template->assign('selected_date_label', $selectedDateLabel);
            $template->assign('is_today_queue', $isTodayQueue);
            $template->assign('prev_date', $prevDate);
            $template->assign('next_date', $nextDate);
            return;
        }

        
        $template->assign('queue', $queueData);
        $template->assign('count', $count);
        $template->assign('clinic_user_id', $clinicUserId);
        $template->assign('selected_date', $selectedDate);
        $template->assign('selected_date_label', $selectedDateLabel);
        $template->assign('is_today_queue', $isTodayQueue);
        $template->assign('prev_date', $prevDate);
        $template->assign('next_date', $nextDate);

