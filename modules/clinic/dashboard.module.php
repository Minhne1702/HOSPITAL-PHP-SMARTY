<?php
/*************************************************************************
Dashboard
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

$templateFile = 'dashboard.tpl.html';

include_once(ROOT_PATH . 'includes/clinic_admin/functions.inc.php');

if (!function_exists('_patientStatusLabel')) {
    function _patientStatusLabel($status) {
        $map = array(
            CLINIC_APT_STATUS_PENDING_CONFIRMATION => CLINIC_APT_LABEL_PENDING_CONFIRMATION,
            CLINIC_APT_STATUS_WAITING_EXAM         => CLINIC_APT_LABEL_WAITING_EXAM,
            CLINIC_APT_STATUS_IN_EXAM              => CLINIC_APT_LABEL_IN_EXAM,
            CLINIC_APT_STATUS_PENDING_PAYMENT      => CLINIC_APT_LABEL_PENDING_PAYMENT,
            CLINIC_APT_STATUS_PENDING_DISPENSE     => CLINIC_APT_LABEL_PENDING_DISPENSE,
            CLINIC_APT_STATUS_COMPLETED            => CLINIC_APT_LABEL_COMPLETED,
            CLINIC_APT_STATUS_CANCELLED            => CLINIC_APT_LABEL_CANCELLED,
        );
        return isset($map[$status]) ? $map[$status] : $status;
    }
}

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole  = isset($_SESSION['clinic_role'])    ? (string)$_SESSION['clinic_role']  : CLINIC_ROLE_GUEST;
$currentRole  = strtolower(trim($currentRole));
if ($clinicUserId <= 0) {
    if (isset($template)) {
        $template->assign('notification_count', 0);
        $template->assign('stats', array());
        $template->assign('recent_appointments', array());
    }
    return;
}



    try {
        include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_payments.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_inventoryitems.class.php');
        $aptsDao     = new ClinicAppointments();
        $paymentsDao = new ClinicPayments();
        $patientsDao = new ClinicPatients();
        $doctorsDao  = new ClinicDoctors();
        $prescDao    = new ClinicPrescriptions();
        $invDao      = new ClinicInventoryItems();

        $today     = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $thisMonth = date('Y-m');

     
        $todayApts     = $aptsDao->countItems('id',  "DATE(appointment_time) = '$today' AND is_active = 1");
        $totalPatients = $patientsDao->countItems('id', '1>0');
        $totalDoctors  = $doctorsDao->countItems('id',  'is_active = 1');
        $monthApts     = $aptsDao->countItems('id',  "LEFT(appointment_time,7) = '$thisMonth' AND is_active = 1");
        $todayPresc    = $prescDao->countItems('id',  "DATE(created_at) = '$today' AND is_active = 1");
        $lowStock      = $invDao->countItems('id',   'quantity <= 10 AND is_active = 1');

    
        $rawUpat = $aptsDao->query("SELECT COUNT(DISTINCT patient_id) AS v FROM clinic_appointments WHERE DATE(appointment_time) = '$today' AND is_active = 1");
        $todayPatients = ($rawUpat && isset($rawUpat[0]['v'])) ? (int)$rawUpat[0]['v'] : (int)$todayApts;

       
        $rawTR = $paymentsDao->query("SELECT IFNULL(SUM(amount),0) AS v FROM clinic_payments WHERE DATE(paid_at) = '$today' AND is_active = 1");
        $todayRevenue = ($rawTR && isset($rawTR[0]['v'])) ? (float)$rawTR[0]['v'] : 0;
        $rawAdvT = $paymentsDao->query("SELECT IFNULL(SUM(amount),0) AS v FROM clinic_advances WHERE DATE(used_at) = '$today' AND is_active = 1");
        if ($rawAdvT && isset($rawAdvT[0]['v'])) {
            $todayRevenue += (float)$rawAdvT[0]['v'];
        }

        $rawYR = $paymentsDao->query("SELECT IFNULL(SUM(amount),0) AS v FROM clinic_payments WHERE DATE(paid_at) = '$yesterday' AND is_active = 1");
        $yesterdayRevenue = ($rawYR && isset($rawYR[0]['v'])) ? (float)$rawYR[0]['v'] : 0;
        $rawAdvY = $paymentsDao->query("SELECT IFNULL(SUM(amount),0) AS v FROM clinic_advances WHERE DATE(used_at) = '$yesterday' AND is_active = 1");
        if ($rawAdvY && isset($rawAdvY[0]['v'])) {
            $yesterdayRevenue += (float)$rawAdvY[0]['v'];
        }

        $rawMR = $paymentsDao->query("SELECT IFNULL(SUM(amount),0) AS v FROM clinic_payments WHERE LEFT(paid_at,7) = '$thisMonth' AND is_active = 1");
        $monthRevenue = ($rawMR && isset($rawMR[0]['v'])) ? (float)$rawMR[0]['v'] : 0;
        $rawAdvM = $paymentsDao->query("SELECT IFNULL(SUM(amount),0) AS v FROM clinic_advances WHERE LEFT(used_at,7) = '$thisMonth' AND is_active = 1");
        if ($rawAdvM && isset($rawAdvM[0]['v'])) {
            $monthRevenue += (float)$rawAdvM[0]['v'];
        }

        $yesterdayApts = (int)$aptsDao->countItems('id', "DATE(appointment_time) = '$yesterday' AND is_active = 1");
        $rawYpat = $aptsDao->query("SELECT COUNT(DISTINCT patient_id) AS v FROM clinic_appointments WHERE DATE(appointment_time) = '$yesterday' AND is_active = 1");
        $yesterdayPatients = ($rawYpat && isset($rawYpat[0]['v'])) ? (int)$rawYpat[0]['v'] : $yesterdayApts;

        $metricMeta = function ($current, $previous) use ($messages) {
            $c = (float)$current;
            $p = (float)$previous;
            if ($c === $p) {
                return array('class' => 'neutral', 'icon' => 'minus', 'text' => $messages['clinic_dashboard_no_change']);
            }
            if ($p <= 0) {
                if ($c <= 0) {
                    return array('class' => 'neutral', 'icon' => 'minus', 'text' => $messages['clinic_dashboard_no_change']);
                }

                return array('class' => 'up', 'icon' => 'arrow-trend-up', 'text' => $messages['clinic_dashboard_change_full']);
            }
            $pct = round((($c - $p) * 100) / $p, 1);
            if ($pct > 0) {
                return array('class' => 'up', 'icon' => 'arrow-trend-up', 'text' => sprintf($messages['clinic_dashboard_change_up_fmt'], $pct));
            }

            return array('class' => 'down', 'icon' => 'arrow-trend-down', 'text' => sprintf($messages['clinic_dashboard_change_down_fmt'], $pct));
        };
        $patientsChange = $metricMeta($todayPatients, $yesterdayPatients);
        $appointmentsChange = $metricMeta((int)$todayApts, $yesterdayApts);
        $revenueChange = $metricMeta($todayRevenue, $yesterdayRevenue);

        
        $recentObjs = $aptsDao->getObjects(1, 'is_active = 1', array('created_at' => 'DESC'), 10);
        $recentApts = array();
        $sMap = array(
            CLINIC_APT_STATUS_PENDING_CONFIRMATION => array('warning', CLINIC_APT_LABEL_PENDING_CONFIRMATION),
            CLINIC_APT_STATUS_WAITING_EXAM         => array('blue',    CLINIC_APT_LABEL_WAITING_EXAM),
            CLINIC_APT_STATUS_IN_EXAM              => array('blue',    CLINIC_APT_LABEL_IN_EXAM),
             CLINIC_APT_STATUS_PENDING_PAYMENT      => array('orange',  $messages['clinic_dashboard_status_pending_payment_short']),
             CLINIC_APT_STATUS_PENDING_DISPENSE     => array('orange',  CLINIC_APT_LABEL_PENDING_DISPENSE),
             CLINIC_APT_STATUS_COMPLETED            => array('success', CLINIC_APT_LABEL_COMPLETED),
             CLINIC_APT_STATUS_CANCELLED            => array('danger',  CLINIC_APT_LABEL_CANCELLED),
             CLINIC_APT_STATUS_CONFIRMED            => array('blue',    $messages['clinic_dashboard_status_confirmed']),
        );
        if ($recentObjs) {
            foreach ($recentObjs as $apt) {
                $pid = (int)$apt->getPatientId();
                $did = (int)$apt->getDoctorId();
                $pat = $patientsDao->getObject($pid);
                $doc = $doctorsDao->getObject($did);
                $s   = (string)$apt->getStatus();
                $sc  = isset($sMap[$s]) ? $sMap[$s] : array('neutral', $s);
                $t   = (string)$apt->getAppointmentTime();
                $recentApts[] = array(
                    'patient_name' => $pat ? (string)$pat->getFullName() : $messages['clinic_dashboard_patient_prefix'] . $pid,
                    'doctor_name'  => $doc ? (string)$doc->getFullName() : $messages['clinic_dashboard_doctor_prefix'] . $did,
                    'specialty'    => $doc ? (string)$doc->getSpecialty() : '—',
                    'time'         => $t ? date('H:i', strtotime($t)) : '—',
                    'status_class' => $sc[0],
                    'status_label' => $sc[1],
                );
            }
        }

       
        $wdVi = array('CN','T2','T3','T4','T5','T6','T7');
        $chartLabels   = array();
        $chartRevenues = array();
        for ($i = 6; $i >= 0; $i--) {
            $d   = date('Y-m-d', strtotime("-$i days"));
            $dow = (int)date('w',  strtotime("-$i days"));
            $chartLabels[] = $wdVi[$dow];
            $r = $paymentsDao->query("SELECT IFNULL(SUM(amount),0) AS v FROM clinic_payments WHERE DATE(paid_at) = '$d' AND is_active = 1");
            $dayRevenue = ($r && isset($r[0]['v'])) ? (float)$r[0]['v'] : 0;
            $rAdv = $paymentsDao->query("SELECT IFNULL(SUM(amount),0) AS v FROM clinic_advances WHERE DATE(used_at) = '$d' AND is_active = 1");
            if ($rAdv && isset($rAdv[0]['v'])) {
                $dayRevenue += (float)$rAdv[0]['v'];
            }
            $chartRevenues[] = $dayRevenue;
        }

        // 
        $spRaw = $aptsDao->query(
            "SELECT d.specialty AS sp, COUNT(*) AS cnt FROM clinic_appointments a "
            . "JOIN clinic_doctors d ON a.doctor_id = d.id "
            . "WHERE a.is_active = 1 AND a.status != '" . CLINIC_APT_STATUS_CANCELLED . "' "
            . "GROUP BY d.specialty ORDER BY cnt DESC LIMIT 6"
        );
        $spLabels = array();
        $spData   = array();
        if ($spRaw) {
            foreach ($spRaw as $row) {
                $spLabels[] = ($row['sp'] !== '' && $row['sp'] !== null) ? $row['sp'] : $messages['clinic_dashboard_general_clinic'];
                $spData[]   = (int)$row['cnt'];
            }
        }

        $template->assign('stats', array(
            'today_patients'      => $todayPatients,
            'today_appointments'  => (int)$todayApts,
            'today_revenue'       => number_format($todayRevenue, 0, ',', '.') . $messages['clinic_dashboard_currency_suffix'],
            'doctors_on_duty'     => 0,
            'total_patients'      => (int)$totalPatients,
            'total_doctors'       => (int)$totalDoctors,
            'month_appointments'  => (int)$monthApts,
            'month_revenue'       => number_format($monthRevenue, 0, ',', '.') . $messages['clinic_dashboard_currency_suffix'],
            'today_prescriptions' => (int)$todayPresc,
            'low_stock_drugs'     => (int)$lowStock,
            'today_patients_change_class' => $patientsChange['class'],
            'today_patients_change_icon'  => $patientsChange['icon'],
            'today_patients_change_text'  => $patientsChange['text'],
            'today_appointments_change_class' => $appointmentsChange['class'],
            'today_appointments_change_icon'  => $appointmentsChange['icon'],
            'today_appointments_change_text'  => $appointmentsChange['text'],
            'today_revenue_change_class' => $revenueChange['class'],
            'today_revenue_change_icon'  => $revenueChange['icon'],
            'today_revenue_change_text'  => $revenueChange['text'],
        ));
        $template->assign('recent_appointments', $recentApts);
        $template->assign('chart_labels',     json_encode($chartLabels));
        $template->assign('chart_revenues',   json_encode($chartRevenues));
        $template->assign('specialty_labels', !empty($spLabels) ? json_encode($spLabels) : json_encode(array($messages['clinic_dashboard_no_data'])));
        $template->assign('specialty_data',   !empty($spData)   ? json_encode($spData)   : '[0]');

    } catch (Throwable $e) {
        error_log('[admin-dashboard] ' . $e->getMessage());
    }
    if ($currentRole === CLINIC_ROLE_ADMIN) {
        return;
    }


//  PATIENT DASHBOARD

if ($currentRole === CLINIC_ROLE_PATIENT) {
  
    $template->assign('today_visit',           null);
    $template->assign('upcoming_appointments', array());
    $template->assign('recent_records',        array());
    $template->assign('notifications',         array());
    $template->assign('notification_count',    0);
    $template->assign('stats', array(
        'upcoming'     => 0,
        'prescriptions'=> 0,
        'test_results' => 0,
        'records'      => 0,
    ));

    try {
        include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_notifications.class.php');

        $patientsDao      = new ClinicPatients();
        $appointmentsDao  = new ClinicAppointments();
        $doctorsDao       = new ClinicDoctors();
        $prescDao         = new ClinicPrescriptions();
        $recordsDao       = new ClinicMedicalRecords();
        $notificationsDao = new ClinicNotifications();

        $patientInfo = $patientsDao->getObject($clinicUserId, 'user_id');
        if (!$patientInfo) {
            error_log('[patient-dashboard] patient info not found for user_id=' . $clinicUserId);
            return;
        }
        $patientId = (int)$patientInfo->getId();

        $today = date('Y-m-d');
        $now   = date('Y-m-d H:i:s');

    
        $upcomingObjs = $appointmentsDao->getObjects(1,
            "`patient_id` = '$patientId' AND `appointment_time` >= '$now' "
            . "AND `status` NOT IN ('" . CLINIC_APT_STATUS_COMPLETED . "','" . CLINIC_APT_STATUS_CANCELLED . "') AND `is_active` = 1",
            array('appointment_time' => 'ASC'), 5);

        $upcomingData = array();
        $todayVisit   = null;
        if ($upcomingObjs && is_array($upcomingObjs)) {
            foreach ($upcomingObjs as $apt) {
                $doc     = $doctorsDao->getObject((int)$apt->getDoctorId());
                $aptDate = $apt->getAppointmentTime() ? substr($apt->getAppointmentTime(), 0, 10) : '';

                $item = array(
                    'appointment_date' => $aptDate,
                    'time_slot'        => $apt->getAppointmentTime() ? substr($apt->getAppointmentTime(), 11, 5) : '—',
                    'doctor_name'      => $doc ? (string)$doc->getFullName() : $messages['clinic_dashboard_doctor'],
                    'specialty_name'   => $doc ? (string)$doc->getSpecialty() : $messages['clinic_dashboard_general_clinic'],
                    'status'           => (string)$apt->getStatus(),
                    'code'             => (string)$apt->getBookingCode(),
                    '_id'              => (int)$apt->getId(),
                );

                if ($aptDate === $today && !$todayVisit) {
                    $todayVisit = array(
                        'specialty'    => $doc ? (string)$doc->getSpecialty() : $messages['clinic_dashboard_general_clinic'],
                        'doctor_name'  => $doc ? (string)$doc->getFullName() : '—',
                        'queue_number' => (string)$apt->getBookingCode(),
                        'status_text'  => _patientStatusLabel((string)$apt->getStatus()),
                        'qr_code'      => (string)$apt->getBookingCode(),
                    );
                }

                $upcomingData[] = $item;
            }
        }

        // Medical records
        $recObjs  = $recordsDao->getByPatient($patientId);
        $recCount = ($recObjs && is_array($recObjs)) ? count($recObjs) : 0;
        $rxCount  = 0;
        if ($recObjs && is_array($recObjs)) {
            foreach ($recObjs as $r) {
                $rx = $prescDao->getByMedicalRecord((int)$r->getId());
                if ($rx) $rxCount++;
            }
        }

  
        $recentObjs = $recordsDao->getObjects(1,
            "`patient_id` = '$patientId' AND `is_active` = 1",
            array('created_at' => 'DESC'), 5);
        $recentData = array();
        if ($recentObjs && is_array($recentObjs)) {
            foreach ($recentObjs as $r) {
                $recentData[] = array(
                    'id'           => (int)$r->getId(),
                    '_id'          => (int)$r->getId(),
                    'diagnosis'    => (string)$r->getDiagnosisNotes(),
                    'date_created' => (string)$r->getCreatedAt(),
                );
            }
        }


        $notifObjs = $notificationsDao->getObjects(1,
            "`user_id` = '$clinicUserId' AND `is_active` = 1",
            array('created_at' => 'DESC'), 5);
        $notifData = array();
        if ($notifObjs && is_array($notifObjs)) {
            foreach ($notifObjs as $n) {
                $notifData[] = array(
                    'message'    => (string)$n->getContent(),
                    'created_at' => (string)$n->getCreatedAt(),
                    'is_read'    => ((string)$n->getStatus() === 'read') ? 1 : 0,
                );
            }
        }

        $unreadCount = (int)$notificationsDao->countUnread($clinicUserId);


        $template->assign('today_visit',           $todayVisit);
        $template->assign('upcoming_appointments', $upcomingData);
        $template->assign('recent_records',        $recentData);
        $template->assign('notifications',         $notifData);
        $template->assign('notification_count',    $unreadCount);
        $template->assign('stats', array(
            'upcoming'     => count($upcomingData),
            'prescriptions'=> $rxCount,
            'test_results' => 0,
            'records'      => $recCount,
        ));

    } catch (Throwable $e) {
        error_log('[patient-dashboard] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    }
    return;
}


//  DOCTOR DASHBOARD

if ($currentRole === CLINIC_ROLE_DOCTOR) {
   
    $template->assign('stats', array(
        'today_queue'        => 0,
        'done_today'         => 0,
        'appointments_today' => 0,
        'prescriptions_today'=> 0,
    ));
    $template->assign('queue',              array());
    $template->assign('today_appointments', array());
    $template->assign('recent_records',     array());

    try {
        include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_queueentrys.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
        include_once(ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php');

        $doctorsDao      = new ClinicDoctors();
        $doctorInfo      = $doctorsDao->getByUserId($clinicUserId);
        if (!$doctorInfo) {
            error_log('[doctor-dashboard] doctor info not found for user_id=' . $clinicUserId);
            return;
        }

        $doctorId  = (int)$doctorInfo->getId();
        $clinicId  = (int)$doctorInfo->getClinicId();
        $today     = date('Y-m-d');

        $appointmentsDao = new ClinicAppointments();
        $queueDao        = new ClinicQueueEntrys();
        $prescDao        = new ClinicPrescriptions();
        $patientsDao     = new ClinicPatients();
        $recordsDao      = new ClinicMedicalRecords();

        $todayApptObjs = $appointmentsDao->getObjects(1,
            "`doctor_id` = '$doctorId' AND DATE(`appointment_time`) = '$today' AND `status` NOT IN ('"
                . CLINIC_APT_STATUS_PENDING_CONFIRMATION . "','"
                . CLINIC_APT_STATUS_CANCELLED . "') AND `is_active` = 1",
            array(), 9999);
        $appointmentsToday = ($todayApptObjs && is_array($todayApptObjs)) ? count($todayApptObjs) : 0;

        $doneObjs  = $appointmentsDao->getObjects(1,
            "`doctor_id` = '$doctorId' AND DATE(`appointment_time`) = '$today' AND `status` = '"
                . CLINIC_APT_STATUS_COMPLETED . "' AND `is_active` = 1",
            array(), 9999);
        $doneToday = ($doneObjs && is_array($doneObjs)) ? count($doneObjs) : 0;

        $rxObjs = $prescDao->getObjects(1,
            "`doctor_id` = '$doctorId' AND DATE(`created_at`) = '$today' AND `is_active` = 1",
            array(), 9999);
        $prescriptionsToday = ($rxObjs && is_array($rxObjs)) ? count($rxObjs) : 0;

        $queueObjs = $queueDao->getObjects(1,
            "`clinic_id` = '$clinicId' AND DATE(`created_at`) = '$today' AND `status` IN ('"
                . CLINIC_QUEUE_STATUS_WAITING . "','"
                . CLINIC_QUEUE_STATUS_IN_PROGRESS . "') AND `is_active` = 1",
            array('priority' => 'DESC', 'queue_number' => 'ASC'), 9999);

        $queueData    = array();
        $waitingCount = 0;
        $priorityMap  = array(3 => 'emergency', 2 => 'elderly', 1 => 'child', 0 => 'normal');

        if ($queueObjs && is_array($queueObjs)) {
            foreach ($queueObjs as $q) {
                $pat  = $patientsDao->getObject((int)$q->getPatientId());
                $appt = $appointmentsDao->getObject((int)$q->getAppointmentId());
                if ((string)$q->getStatus() === CLINIC_QUEUE_STATUS_WAITING) $waitingCount++;
                $pLabel = isset($priorityMap[(int)$q->getPriority()]) ? $priorityMap[(int)$q->getPriority()] : 'normal';
                $queueData[] = array(
                    '_id'          => (int)$q->getId(),
                    'queue_no'     => 'A' . str_pad((int)$q->getQueueNumber(), 2, '0', STR_PAD_LEFT),
                    'patient_name' => $pat  ? (string)$pat->getFullName() : $messages['clinic_dashboard_patient'],
                    'patient_code' => $pat  ? 'BN-' . str_pad((int)$pat->getId(), 4, '0', STR_PAD_LEFT) : '',
                    'patient_id'   => (int)$q->getPatientId(),
                    'symptoms'     => $appt ? (string)$appt->getSymptomsInitial() : '',
                    'priority'     => $pLabel,
                    'time'         => date('H:i', strtotime((string)$q->getCreatedAt())),
                    'status'       => (string)$q->getStatus(),
                );
            }
        }

        $aptData = array();
        if ($todayApptObjs && is_array($todayApptObjs)) {
            foreach ($todayApptObjs as $apt) {
                $pat = $patientsDao->getObject((int)$apt->getPatientId());
                $aptData[] = array(
                    '_id'          => (int)$apt->getId(),
                    'patient_name' => $pat ? (string)$pat->getFullName() : $messages['clinic_dashboard_patient'],
                    'time'         => $apt->getAppointmentTime() ? date('H:i', strtotime((string)$apt->getAppointmentTime())) : '—',
                    'date'         => $apt->getAppointmentTime() ? date('Y-m-d', strtotime((string)$apt->getAppointmentTime())) : $today,
                    'type'         => (string)($apt->getAppointmentType() ?: CLINIC_APT_TYPE_OFFLINE),
                    'status'       => (string)$apt->getStatus(),
                    'specialty'    => (string)$doctorInfo->getSpecialty(),
                );
            }
        }

        $recentObjs = $recordsDao->getObjects(1,
            "`doctor_id` = '$doctorId' AND `is_active` = 1",
            array('created_at' => 'DESC'), 5);
        $recsData = array();
        if ($recentObjs && is_array($recentObjs)) {
            foreach ($recentObjs as $r) {
                $pat = $patientsDao->getObject((int)$r->getPatientId());
                $recsData[] = array(
                    '_id'          => (int)$r->getId(),
                    'diagnosis'    => (string)$r->getDiagnosisNotes(),
                    'date_created' => (string)$r->getCreatedAt(),
                    'patient_name' => $pat ? (string)$pat->getFullName() : $messages['clinic_dashboard_patient'],
                );
            }
        }

        $template->assign('stats', array(
            'today_queue'        => $waitingCount,
            'done_today'         => $doneToday,
            'appointments_today' => $appointmentsToday,
            'prescriptions_today'=> $prescriptionsToday,
        ));
        $template->assign('queue',              $queueData);
        $template->assign('today_appointments', $aptData);
        $template->assign('recent_records',     $recsData);
    } catch (Throwable $e) {
        error_log('[doctor-dashboard] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    }
    return;
}


//  RECEPTIONIST / CASHIER / PHARMACIST DASHBOARD

if ($currentRole === CLINIC_ROLE_PHARMACIST) {
    $template->assign('stats', array(
        'new_rx'          => 0,
        'dispensed_today' => 0,
        'low_stock'       => 0,
        'expiring'        => 0,
    ));

    $template->assign('new_prescriptions', array());
    $template->assign('low_stock_drugs', array());

    try {
        include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
        include_once ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php';
        include_once ROOT_PATH . 'classes/dao/clinic_prescriptionitems.class.php';
        include_once ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php';
        include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
        include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
        include_once ROOT_PATH . 'classes/dao/clinic_appointments.class.php';

        if (file_exists(ROOT_PATH . 'classes/dao/clinic_dispensinglogs.class.php')) {
            include_once ROOT_PATH . 'classes/dao/clinic_dispensinglogs.class.php';
        }

        $prescriptionsDao = new ClinicPrescriptions();
        $itemsDao         = new ClinicPrescriptionItems();
        $recordsDao       = new ClinicMedicalRecords();
        $patientsDao      = new ClinicPatients();
        $doctorsDao       = new ClinicDoctors();
        $appointmentsDao  = new ClinicAppointments();

        if (function_exists('clinicPharmacyAssignCommonCounters')) {
            clinicPharmacyAssignCommonCounters($template, $clinicUserId);
        }

        $today = date('Y-m-d');

        /*
         * Snapshot tồn kho: thuốc sắp hết, thuốc sắp hết hạn.
         */
        $snapshot = array(
            'stats' => array(
                'low_stock' => 0,
                'expiring'  => 0,
            ),
            'low_stock_drugs' => array(),
        );

        if (function_exists('clinicPharmacyBuildInventorySnapshot')) {
            $tmpSnapshot = clinicPharmacyBuildInventorySnapshot(30);

            if ($tmpSnapshot && is_array($tmpSnapshot)) {
                $snapshot = $tmpSnapshot;
            }
        }

        /*
         * Status đơn thuốc mới / chờ dược sĩ xử lý.
         * Lưu ý: status done không tính là đơn mới.
         */
        $rxPendingStatuses = array(
            'new',
            'pending',
            'pending_dispense',
            'waiting_dispense',
            'ready_dispense',
            'processing',
            'in_progress'
        );

        if (function_exists('clinicPharmacyRxStatusList')) {
            $helperStatusIn = clinicPharmacyRxStatusList();

            if (is_string($helperStatusIn) && trim($helperStatusIn) !== '') {
                $rxNewIn = $helperStatusIn;
            } else {
                $quoted = array();

                foreach ($rxPendingStatuses as $st) {
                    $quoted[] = "'" . addslashes($st) . "'";
                }

                $rxNewIn = implode(',', $quoted);
            }
        } else {
            $quoted = array();

            foreach ($rxPendingStatuses as $st) {
                $quoted[] = "'" . addslashes($st) . "'";
            }

            $rxNewIn = implode(',', $quoted);
        }

        $rxCondition = "`is_active` = 1 AND LOWER(TRIM(`status`)) IN ($rxNewIn)";

        /*
         * Đếm tổng đơn thuốc mới / chờ phát.
         */
        $totalNewRx = 0;

        if (method_exists($prescriptionsDao, 'countItems')) {
            $totalNewRx = (int)$prescriptionsDao->countItems('id', $rxCondition);
        }

        /*
         * Lấy danh sách đơn thuốc mới nhất để hiển thị trên dashboard.
         */
        $pendingRxObjects = $prescriptionsDao->getObjects(
            1,
            $rxCondition,
            array('created_at' => 'DESC', 'id' => 'DESC'),
            20
        );

        if (!$pendingRxObjects || !is_array($pendingRxObjects)) {
            $pendingRxObjects = array();
        }

        $newRows = array();

        foreach ($pendingRxObjects as $rxObj) {
            $rxId = (int)$rxObj->getId();

            if ($rxId <= 0) {
                continue;
            }

            $recordObj = $recordsDao->getObject((int)$rxObj->getMedicalRecordId());

            $aptId = $recordObj ? (int)$recordObj->getAppointmentId() : 0;
            if ($aptId > 0) {
                $aptObj = $appointmentsDao->getObject($aptId);
                if ($aptObj) {
                    $aptStatus = (string)$aptObj->getStatus();
                    if (!in_array($aptStatus, array(
                        CLINIC_APT_STATUS_PENDING_DISPENSE,
                        CLINIC_APT_STATUS_COMPLETED,
                    ), true)) {
                        continue;
                    }
                }
            }

            $patientObj = null;

            if ($recordObj && method_exists($recordObj, 'getPatientId') && (int)$recordObj->getPatientId() > 0) {
                $patientObj = $patientsDao->getObject((int)$recordObj->getPatientId());
            }

            $doctorObj = null;

            if (method_exists($rxObj, 'getDoctorId') && (int)$rxObj->getDoctorId() > 0) {
                $doctorObj = $doctorsDao->getObject((int)$rxObj->getDoctorId());
            }

            $drugCount = 0;

            if (method_exists($itemsDao, 'countItems')) {
                $drugCount = (int)$itemsDao->countItems(
                    'id',
                    "`prescription_id` = '$rxId' AND `is_active` = 1"
                );
            }

            $rxStatus = (string)$rxObj->getStatus();

            if (function_exists('clinicPharmacyNormalizePrescriptionStatus')) {
                $rxStatus = clinicPharmacyNormalizePrescriptionStatus($rxStatus);
            }

            $newRows[] = array(
                '_id'          => $rxId,
                'code'         => 'RX-' . str_pad((string)$rxId, 6, '0', STR_PAD_LEFT),
                'patient_name' => $patientObj ? (string)$patientObj->getFullName() : 'Bệnh nhân',
                'doctor_name'  => $doctorObj ? (string)$doctorObj->getFullName() : 'Bác sĩ',
                'created_at'   => (string)$rxObj->getCreatedAt(),
                'drug_count'   => $drugCount,
                'status'       => $rxStatus,
            );

            if (count($newRows) >= 10) {
                break;
            }
        }

        /*
         * Đếm đơn đã phát hôm nay.
         * Ưu tiên đếm theo clinic_dispensing_logs.
         * Nếu logs không có dữ liệu hôm nay, fallback theo clinic_prescriptions.status = done hôm nay.
         */
        $dispensedToday = 0;

        try {
            if (class_exists('ClinicDispensingLogs')) {
                $dispensingDao = new ClinicDispensingLogs();

                $dispensedTodayRaw = $dispensingDao->query(
                    "SELECT COUNT(DISTINCT pi.prescription_id) AS v
                     FROM clinic_dispensing_logs dl
                     INNER JOIN clinic_prescription_items pi 
                        ON dl.prescription_item_id = pi.id
                     WHERE dl.is_active = 1
                       AND DATE(dl.dispensed_at) = '$today'"
                );

                $dispensedToday = (
                    $dispensedTodayRaw &&
                    is_array($dispensedTodayRaw) &&
                    isset($dispensedTodayRaw[0]['v'])
                )
                    ? (int)$dispensedTodayRaw[0]['v']
                    : 0;
            }
        } catch (Throwable $e) {
            error_log('[pharmacist-dashboard-dispensing-logs] ' . $e->getMessage());
            $dispensedToday = 0;
        }

        /*
         * Fallback cho DB hiện tại của bạn:
         * clinic_dispensing_logs không có log hôm nay,
         * nhưng clinic_prescriptions có status = done và created_at hôm nay.
         */
        if ($dispensedToday <= 0 && method_exists($prescriptionsDao, 'countItems')) {
            $dispensedToday = (int)$prescriptionsDao->countItems(
                'id',
                "`is_active` = 1
                 AND LOWER(TRIM(`status`)) IN ('done','dispensed','completed')
                 AND DATE(`created_at`) = '$today'"
            );
        }

        /*
         * Low stock / expiring.
         */
        $lowStock = 0;
        $expiring = 0;

        if (isset($snapshot['stats']) && is_array($snapshot['stats'])) {
            $lowStock = isset($snapshot['stats']['low_stock'])
                ? (int)$snapshot['stats']['low_stock']
                : 0;

            $expiring = isset($snapshot['stats']['expiring'])
                ? (int)$snapshot['stats']['expiring']
                : 0;
        }

        $lowStockDrugs = array();

        if (isset($snapshot['low_stock_drugs']) && is_array($snapshot['low_stock_drugs'])) {
            $lowStockDrugs = array_slice($snapshot['low_stock_drugs'], 0, 8);
        }

        $template->assign('stats', array(
            'new_rx'          => $totalNewRx,
            'dispensed_today' => $dispensedToday,
            'low_stock'       => $lowStock,
            'expiring'        => $expiring,
        ));

        $template->assign('new_prescriptions', $newRows);
        $template->assign('low_stock_drugs', $lowStockDrugs);

    } catch (Throwable $e) {
        error_log('[pharmacist-dashboard] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

        $template->assign('stats', array(
            'new_rx'          => 0,
            'dispensed_today' => 0,
            'low_stock'       => 0,
            'expiring'        => 0,
        ));

        $template->assign('new_prescriptions', array());
        $template->assign('low_stock_drugs', array());
    }

    return;
}

if (in_array($currentRole, array(CLINIC_ROLE_RECEPTIONIST, CLINIC_ROLE_CASHIER), true)) {
    $template->assign('stats', array(
        'today_revenue' => '0đ',
        'pending_count' => 0,
        'paid_today'    => 0,
        'advance_today' => '0đ',
    ));

    $template->assign('pending_bills', array());
    $template->assign('cashier_stats_today', array());

    try {
        include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

        if ($currentRole === CLINIC_ROLE_CASHIER) {
            clinicCashierAssignDashboardVars($template);
        }

    } catch (Throwable $e) {
        error_log('[cashier-dashboard] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    }

    return;
}

