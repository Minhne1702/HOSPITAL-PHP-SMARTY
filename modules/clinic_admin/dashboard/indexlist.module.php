<?php
/*************************************************************************
Dashboard index list
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon May 18 2026
Coder:
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo;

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

    $metricMeta = function ($current, $previous) {
        $c = (float)$current;
        $p = (float)$previous;
        if ($c === $p) {
            return array('class' => 'neutral', 'icon' => 'minus', 'text' => 'Không thay đổi');
        }
        if ($p <= 0) {
            if ($c <= 0) {
                return array('class' => 'neutral', 'icon' => 'minus', 'text' => 'Không thay đổi');
            }
            return array('class' => 'up', 'icon' => 'arrow-trend-up', 'text' => 'Tăng trưởng');
        }
        $pct = round((($c - $p) * 100) / $p, 1);
        if ($pct > 0) {
            return array('class' => 'up', 'icon' => 'arrow-trend-up', 'text' => 'Tăng ' . $pct . '%');
        }
        return array('class' => 'down', 'icon' => 'arrow-trend-down', 'text' => 'Giảm ' . abs($pct) . '%');
    };
    $patientsChange = $metricMeta($todayPatients, $yesterdayPatients);
    $appointmentsChange = $metricMeta((int)$todayApts, $yesterdayApts);
    $revenueChange = $metricMeta($todayRevenue, $yesterdayRevenue);

    $recentObjs = $aptsDao->getObjects(1, 'is_active = 1', array('created_at' => 'DESC'), 10);
    $recentApts = array();
    $sMap = array(
        CLINIC_APT_STATUS_PENDING_CONFIRMATION => array('warning', 'Chờ xác nhận'),
        CLINIC_APT_STATUS_WAITING_EXAM         => array('blue',    'Chờ khám'),
        CLINIC_APT_STATUS_IN_EXAM              => array('blue',    'Đang khám'),
        CLINIC_APT_STATUS_PENDING_PAYMENT      => array('orange',  'Chờ thanh toán'),
        CLINIC_APT_STATUS_PENDING_DISPENSE     => array('orange',  'Chờ phát thuốc'),
        CLINIC_APT_STATUS_COMPLETED            => array('success', 'Hoàn thành'),
        CLINIC_APT_STATUS_CANCELLED            => array('danger',  'Đã hủy'),
        CLINIC_APT_STATUS_CONFIRMED            => array('blue',    'Đã xác nhận'),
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
                'patient_name' => $pat ? (string)$pat->getFullName() : 'BN #' . $pid,
                'doctor_name'  => $doc ? (string)$doc->getFullName() : 'BS #' . $did,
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
            $spLabels[] = ($row['sp'] !== '' && $row['sp'] !== null) ? $row['sp'] : 'Chung';
            $spData[]   = (int)$row['cnt'];
        }
    }

    $template->assign('stats', array(
        'today_patients'      => $todayPatients,
        'today_appointments'  => (int)$todayApts,
        'today_revenue'       => number_format($todayRevenue, 0, ',', '.') . 'đ',
        'doctors_on_duty'     => 0,
        'total_patients'      => (int)$totalPatients,
        'total_doctors'       => (int)$totalDoctors,
        'month_appointments'  => (int)$monthApts,
        'month_revenue'       => number_format($monthRevenue, 0, ',', '.') . 'đ',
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
    $template->assign('specialty_labels', !empty($spLabels) ? json_encode($spLabels) : json_encode(array('Không có dữ liệu')));
    $template->assign('specialty_data',   !empty($spData)   ? json_encode($spData)   : '[0]');
} catch (Throwable $e) {
    error_log('[clinic-admin-dashboard] ' . $e->getMessage());
}

$templateFile = 'dashboard.tpl.html';
