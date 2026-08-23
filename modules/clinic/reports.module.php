<?php
/*************************************************************************
Reports
----------------------------------------------------------------
DeraCMS 4.0 Project
**************************************************************************/

$templateFile = 'reports.tpl.html';

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $messages, $db;

$currentRole = isset($_SESSION['clinic_role'])
    ? strtolower(trim((string)$_SESSION['clinic_role']))
    : CLINIC_ROLE_GUEST;

$clinicUserId = isset($_SESSION['clinic_user_id'])
    ? (int)$_SESSION['clinic_user_id']
    : 0;

if ($clinicUserId <= 0) {
    header('Location: /login');
    exit;
}

if (!isset($clinicUserInfo) || !$clinicUserInfo) {
    header('Location: /login');
    exit;
}

$clinicUserInfo->checkPermission('reports', 'view');

$template->assign('current_user_role', $currentRole);

if (!function_exists('_clinicReportsFmtVnd')) {
    function _clinicReportsFmtVnd($amount)
    {
        global $messages;

        $suffix = isset($messages['clinic_reports_currency'])
            ? $messages['clinic_reports_currency']
            : 'đ';

        return number_format((float)$amount, 0, ',', '.') . $suffix;
    }
}

if (!function_exists('_clinicReportsGetParam')) {
    function _clinicReportsGetParam($key, $default = '')
    {
        return isset($_GET[$key]) ? $_GET[$key] : $default;
    }
}

/*
 * ADMIN REPORTS
 */
if ($currentRole === CLINIC_ROLE_ADMIN) {
    if (!isset($request) || !is_object($request) || !method_exists($request, 'element')) {
        if (!class_exists('ClinicSimpleRequest', false)) {
            class ClinicSimpleRequest {
                function element($key)
                {
                    return isset($_REQUEST[$key]) ? $_REQUEST[$key] : '';
                }
            }
        }

        $request = new ClinicSimpleRequest();
    }

    if (function_exists('clinicAdminAssignReportsData')) {
        clinicAdminAssignReportsData($template, $request, $clinicUserId);
    } else {
        $template->assign('error_message', 'Thiếu hàm clinicAdminAssignReportsData().');

        $template->assign('report', array(
            'total_revenue'  => _clinicReportsFmtVnd(0),
            'total_invoices' => 0,
            'cash_total'     => _clinicReportsFmtVnd(0),
            'transfer_total' => _clinicReportsFmtVnd(0),
            'qr_total'       => _clinicReportsFmtVnd(0),
        ));
    }

    return;
}

/*
 * DOCTOR REPORTS
 */
if ($currentRole === CLINIC_ROLE_DOCTOR) {
    $template->assign('stats', array(
        'today_queue'         => 0,
        'done_today'          => 0,
        'appointments_today'  => 0,
        'prescriptions_today' => 0,
    ));

    $template->assign('queue', array());
    $template->assign('today_appointments', array());

    try {
        include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
        include_once ROOT_PATH . 'classes/dao/clinic_appointments.class.php';
        include_once ROOT_PATH . 'classes/dao/clinic_queueentrys.class.php';
        include_once ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php';
        include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
        include_once ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php';

        $doctorsDao = new ClinicDoctors();
        $doctorInfo = $doctorsDao->getByUserId($clinicUserId);

        if ($doctorInfo) {
            $doctorId = (int)$doctorInfo->getId();
            $clinicId = (int)$doctorInfo->getClinicId();
            $today = date('Y-m-d');

            $appointmentsDao = new ClinicAppointments();
            $queueDao = new ClinicQueueEntrys();
            $prescDao = new ClinicPrescriptions();
            $patientsDao = new ClinicPatients();

            $todayApptObjs = $appointmentsDao->getObjects(
                1,
                "`doctor_id` = '$doctorId'
                 AND DATE(`appointment_time`) = '$today'
                 AND `status` NOT IN ('" . CLINIC_APT_STATUS_PENDING_CONFIRMATION . "','" . CLINIC_APT_STATUS_CANCELLED . "')
                 AND `is_active` = 1",
                array('appointment_time' => 'ASC'),
                9999
            );

            $appointmentsToday = ($todayApptObjs && is_array($todayApptObjs))
                ? count($todayApptObjs)
                : 0;

            $doneObjs = $appointmentsDao->getObjects(
                1,
                "`doctor_id` = '$doctorId'
                 AND DATE(`appointment_time`) = '$today'
                 AND `status` = '" . CLINIC_APT_STATUS_COMPLETED . "'
                 AND `is_active` = 1",
                array(),
                9999
            );

            $doneToday = ($doneObjs && is_array($doneObjs))
                ? count($doneObjs)
                : 0;

            $rxObjs = $prescDao->getObjects(
                1,
                "`doctor_id` = '$doctorId'
                 AND DATE(`created_at`) = '$today'
                 AND `is_active` = 1",
                array(),
                9999
            );

            $prescriptionsToday = ($rxObjs && is_array($rxObjs))
                ? count($rxObjs)
                : 0;

            $queueObjs = $queueDao->getObjects(
                1,
                "`clinic_id` = '$clinicId'
                 AND DATE(`created_at`) = '$today'
                 AND `status` IN ('" . CLINIC_QUEUE_STATUS_WAITING . "','" . CLINIC_QUEUE_STATUS_IN_PROGRESS . "')
                 AND `is_active` = 1",
                array('priority' => 'DESC', 'queue_number' => 'ASC'),
                9999
            );

            $queueData = array();
            $waitingCount = 0;
            $priorityMap = array(
                3 => 'emergency',
                2 => 'elderly',
                1 => 'child',
                0 => 'normal'
            );

            if ($queueObjs && is_array($queueObjs)) {
                foreach ($queueObjs as $q) {
                    $pat = $patientsDao->getObject((int)$q->getPatientId());
                    $appt = $appointmentsDao->getObject((int)$q->getAppointmentId());

                    if ((string)$q->getStatus() === CLINIC_QUEUE_STATUS_WAITING) {
                        $waitingCount++;
                    }

                    $priority = (int)$q->getPriority();
                    $pLabel = isset($priorityMap[$priority]) ? $priorityMap[$priority] : 'normal';

                    $queueData[] = array(
                        '_id'          => (int)$q->getId(),
                        'queue_no'     => 'A' . str_pad((int)$q->getQueueNumber(), 2, '0', STR_PAD_LEFT),
                        'patient_name' => $pat ? (string)$pat->getFullName() : ($messages['clinic_reports_patient'] ?? 'Bệnh nhân'),
                        'patient_code' => $pat ? 'BN-' . str_pad((int)$pat->getId(), 4, '0', STR_PAD_LEFT) : '',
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
                        'patient_name' => $pat ? (string)$pat->getFullName() : ($messages['clinic_reports_patient'] ?? 'Bệnh nhân'),
                        'time'         => $apt->getAppointmentTime() ? date('H:i', strtotime((string)$apt->getAppointmentTime())) : '—',
                        'date'         => $apt->getAppointmentTime() ? date('Y-m-d', strtotime((string)$apt->getAppointmentTime())) : $today,
                        'type'         => (string)($apt->getAppointmentType() ?: 'offline'),
                        'status'       => (string)$apt->getStatus(),
                        'specialty'    => (string)$doctorInfo->getSpecialty(),
                    );
                }
            }

            $template->assign('stats', array(
                'today_queue'         => $waitingCount,
                'done_today'          => $doneToday,
                'appointments_today'  => $appointmentsToday,
                'prescriptions_today' => $prescriptionsToday,
            ));

            $template->assign('queue', $queueData);
            $template->assign('today_appointments', $aptData);
        }
    } catch (Throwable $e) {
        error_log('[doctor-reports] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    }

    return;
}

if (in_array($currentRole, array(CLINIC_ROLE_CASHIER, CLINIC_ROLE_RECEPTIONIST), true)) {
    $period = (int)_clinicReportsGetParam('period', 1);


    if (!in_array($period, array(0, 1, 7, 30, 90), true)) {
        $period = 1;
    }

    $dateFrom = trim((string)_clinicReportsGetParam('date_from', ''));
    $dateTo   = trim((string)_clinicReportsGetParam('date_to', ''));

    if ($dateTo === '') {
        $dateTo = date('Y-m-d');
    }

 
    if ($dateFrom === '') {
        if ($period === 1) {
            $dateFrom = $dateTo;
        } elseif ($period === 0) {
            $dateFrom = date('Y-m-d', strtotime($dateTo . ' -29 day'));
        } else {
            $dateFrom = date('Y-m-d', strtotime($dateTo . ' -' . ($period - 1) . ' day'));
        }
    }

    if (strtotime($dateFrom) > strtotime($dateTo)) {
        $tmp = $dateFrom;
        $dateFrom = $dateTo;
        $dateTo = $tmp;
    }

    $totalRevenue  = 0.0;
    $cashTotal     = 0.0;
    $transferTotal = 0.0;
    $qrTotal       = 0.0;
    $invoiceCount  = 0;

    /*
     * Lấy từ clinic_invoices paid + LEFT JOIN payments.
     * Như vậy invoice đã paid nhưng chưa có payment record vẫn được tính.
     */
    $sql = "
        SELECT
            i.`id` AS invoice_id,
            i.`total_amount`,
            i.`created_at` AS invoice_created_at,

            p.`id` AS payment_id,
            p.`amount` AS payment_amount,
            p.`method` AS payment_method,
            p.`paid_at`
        FROM `clinic_invoices` i
        LEFT JOIN `clinic_payments` p
            ON p.`invoice_id` = i.`id`
            AND p.`is_active` = 1
        WHERE i.`is_active` = 1
          AND LOWER(TRIM(i.`status`)) = 'paid'
          AND DATE(IFNULL(p.`paid_at`, i.`created_at`)) >= '" . addslashes($dateFrom) . "'
          AND DATE(IFNULL(p.`paid_at`, i.`created_at`)) <= '" . addslashes($dateTo) . "'
        ORDER BY IFNULL(p.`paid_at`, i.`created_at`) DESC, i.`id` DESC
    ";

    $result = $db->query($sql);

    if ($result) {
        while ($row = $db->fetchArray($result)) {
            $invoiceCount++;

            $amount = isset($row['payment_amount']) && $row['payment_amount'] !== null
                ? (float)$row['payment_amount']
                : (float)$row['total_amount'];

            $totalRevenue += $amount;

            $method = strtolower(trim((string)$row['payment_method']));

            /*
             * Nếu invoice paid nhưng chưa có payment method,
             * tạm tính vào tiền mặt để không bị mất doanh thu.
             */
            if ($method === '') {
                $method = 'cash';
            }

            if (strpos($method, 'qr') !== false) {
                $qrTotal += $amount;
            } elseif (
                strpos($method, 'chuyen') !== false ||
                strpos($method, 'transfer') !== false ||
                strpos($method, 'bank') !== false ||
                $method === 'ck'
            ) {
                $transferTotal += $amount;
            } else {
                $cashTotal += $amount;
            }
        }

        $db->freeResult($result);
    }

    $template->assign('report', array(
        'total_revenue'  => _clinicReportsFmtVnd($totalRevenue),
        'total_invoices' => $invoiceCount,
        'cash_total'     => _clinicReportsFmtVnd($cashTotal),
        'transfer_total' => _clinicReportsFmtVnd($transferTotal),
        'qr_total'       => _clinicReportsFmtVnd($qrTotal),
    ));

    $template->assign('filter', array(
        'date_from' => $dateFrom,
        'date_to'   => $dateTo,
        'period'    => (string)$period,
    ));

    return;
}

/*
 * PHARMACIST REPORTS
 */
if ($currentRole !== CLINIC_ROLE_PHARMACIST) {
    /*
     * RECEPTIONIST REPORTS - appointment statistics
     */
    if ($currentRole === CLINIC_ROLE_RECEPTIONIST) {
        include_once ROOT_PATH . 'classes/dao/clinic_appointments.class.php';
        include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
        include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';

        $appointmentsDao = new ClinicAppointments();
        $patientsDao = new ClinicPatients();
        $doctorsDao = new ClinicDoctors();

        $period = (int)_clinicReportsGetParam('period', 7);
        if (!in_array($period, array(1, 7, 30, 90), true)) {
            $period = 7;
        }

        $dateTo = date('Y-m-d');
        $dateFrom = date('Y-m-d', strtotime($dateTo . ' -' . ($period - 1) . ' day'));

        $totalAppts = 0;
        $completedAppts = 0;
        $cancelledAppts = 0;
        $pendingAppts = 0;
        $newPatients = 0;

        $apptObjs = $appointmentsDao->getObjects(1,
            "`is_active` = 1 AND DATE(`appointment_time`) >= '" . addslashes($dateFrom) . "' AND DATE(`appointment_time`) <= '" . addslashes($dateTo) . "'",
            array(), 10000);

        if ($apptObjs && is_array($apptObjs)) {
            $totalAppts = count($apptObjs);
            foreach ($apptObjs as $apt) {
                $st = strtolower(trim((string)$apt->getStatus()));
                if ($st === 'completed') $completedAppts++;
                elseif ($st === 'cancelled') $cancelledAppts++;
                elseif (in_array($st, array('pending', 'pending_confirmation'))) $pendingAppts++;
            }
        }

        $patObjs = $patientsDao->getObjects(1,
            "`is_active` = 1 AND DATE(`created_at`) >= '" . addslashes($dateFrom) . "' AND DATE(`created_at`) <= '" . addslashes($dateTo) . "'",
            array(), 10000);
        $newPatients = $patObjs ? count($patObjs) : 0;

        $template->assign('report', array(
            'total_appointments' => $totalAppts,
            'completed' => $completedAppts,
            'cancelled' => $cancelledAppts,
            'pending' => $pendingAppts,
            'new_patients' => $newPatients,
        ));

        $template->assign('filter', array(
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'period' => (string)$period,
        ));

        return;
    }

    return;
}

try {
    include_once ROOT_PATH . 'classes/dao/clinic_dispensinglogs.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_prescriptionitems.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_inventoryitems.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_drugs.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_drugcategorys.class.php';

    if (function_exists('clinicPharmacyAssignCommonCounters')) {
        clinicPharmacyAssignCommonCounters($template, $clinicUserId);
    }

    $period = (int)_clinicReportsGetParam('period', 30);

    if (!in_array($period, array(7, 30, 90), true)) {
        $period = 30;
    }

    $dateFrom = trim((string)_clinicReportsGetParam('date_from', ''));
    $dateTo = trim((string)_clinicReportsGetParam('date_to', ''));

    if ($dateTo === '') {
        $dateTo = date('Y-m-d');
    }

    if ($dateFrom === '') {
        $dateFrom = date('Y-m-d', strtotime($dateTo . ' -' . ($period - 1) . ' day'));
    }

    if (strtotime($dateFrom) > strtotime($dateTo)) {
        $tmp = $dateFrom;
        $dateFrom = $dateTo;
        $dateTo = $tmp;
    }

    $dispensingDao = new ClinicDispensingLogs();
    $itemsDao = new ClinicPrescriptionItems();
    $inventoryDao = new ClinicInventoryItems();
    $drugsDao = new ClinicDrugs();
    $categoriesDao = new ClinicDrugCategorys();

    $itemObjects = $itemsDao->getObjects(1, '`is_active` = 1', array('id' => 'ASC'), 20000);
    $inventoryObjects = $inventoryDao->getObjects(1, '`is_active` = 1', array('id' => 'ASC'), 50000);
    $dispenseObjects = $dispensingDao->getObjects(1, '`is_active` = 1', array('dispensed_at' => 'DESC', 'id' => 'DESC'), 50000);
    $drugObjects = $drugsDao->getObjects(1, '`is_active` = 1', array('id' => 'ASC'), 10000);
    $categoryObjects = $categoriesDao->getObjects(1, '`is_active` = 1', array('id' => 'ASC'), 2000);

    if (!$itemObjects || !is_array($itemObjects)) $itemObjects = array();
    if (!$inventoryObjects || !is_array($inventoryObjects)) $inventoryObjects = array();
    if (!$dispenseObjects || !is_array($dispenseObjects)) $dispenseObjects = array();
    if (!$drugObjects || !is_array($drugObjects)) $drugObjects = array();
    if (!$categoryObjects || !is_array($categoryObjects)) $categoryObjects = array();

    $itemMap = array();

    foreach ($itemObjects as $itemObj) {
        $itemMap[(int)$itemObj->getId()] = array(
            'prescription_id' => (int)$itemObj->getPrescriptionId(),
            'drug_id'         => (int)$itemObj->getDrugId(),
        );
    }

    $drugMap = array();

    foreach ($drugObjects as $drugObj) {
        $drugMap[(int)$drugObj->getId()] = array(
            'name'        => trim((string)$drugObj->getDrugName()),
            'unit'        => trim((string)$drugObj->getUnit()),
            'category_id' => (int)$drugObj->getCategoryId(),
        );
    }

    $categoryMap = array();

    foreach ($categoryObjects as $catObj) {
        $categoryMap[(int)$catObj->getId()] = trim((string)$catObj->getCategoryName());
    }

    $dateFromTs = strtotime($dateFrom . ' 00:00:00');
    $dateToTs = strtotime($dateTo . ' 23:59:59');

    $dispensedPrescriptionIds = array();
    $totalQtyOut = 0;
    $topDrugQty = array();
    $topDrugRx = array();

    foreach ($dispenseObjects as $logObj) {
        $dispensedAt = trim((string)$logObj->getDispensedAt());
        $ts = strtotime($dispensedAt);

        if ($ts === false || $ts < $dateFromTs || $ts > $dateToTs) {
            continue;
        }

        $itemId = (int)$logObj->getPrescriptionItemId();

        if (!isset($itemMap[$itemId])) {
            continue;
        }

        $rxId = (int)$itemMap[$itemId]['prescription_id'];
        $drugId = (int)$itemMap[$itemId]['drug_id'];
        $qty = (int)$logObj->getQuantityDispensed();

        if ($rxId > 0) {
            $dispensedPrescriptionIds[$rxId] = 1;
        }

        $totalQtyOut += $qty;

        if ($drugId > 0) {
            if (!isset($topDrugQty[$drugId])) {
                $topDrugQty[$drugId] = 0;
            }

            $topDrugQty[$drugId] += $qty;

            if (!isset($topDrugRx[$drugId])) {
                $topDrugRx[$drugId] = array();
            }

            if ($rxId > 0) {
                $topDrugRx[$drugId][$rxId] = 1;
            }
        }
    }

    $totalQtyIn = 0;
    $totalStock = 0;

    foreach ($inventoryObjects as $invObj) {
        $qty = (int)$invObj->getQuantity();

        if ($qty < 0) {
            $qty = 0;
        }

        $totalStock += $qty;

        $importDate = trim((string)$invObj->getImportDate());
        $ts = strtotime($importDate . ' 00:00:00');

        if ($ts !== false && $ts >= $dateFromTs && $ts <= $dateToTs) {
            $totalQtyIn += $qty;
        }
    }

    arsort($topDrugQty);

    $topDrugs = array();

    foreach (array_slice($topDrugQty, 0, 20, true) as $drugId => $qty) {
        $drugId = (int)$drugId;

        $drugMeta = isset($drugMap[$drugId])
            ? $drugMap[$drugId]
            : array(
                'name' => ($messages['clinic_reports_drug_prefix'] ?? 'Thuốc #') . $drugId,
                'unit' => '',
                'category_id' => 0
            );

        $catName = isset($categoryMap[(int)$drugMeta['category_id']])
            ? $categoryMap[(int)$drugMeta['category_id']]
            : '—';

        $topDrugs[] = array(
            '_id'                => $drugId,
            'name'               => $drugMeta['name'],
            'category_name'      => $catName,
            'total_qty'          => (int)$qty,
            'unit'               => $drugMeta['unit'] !== '' ? $drugMeta['unit'] : ($messages['clinic_reports_unit_default'] ?? 'đơn vị'),
            'prescription_count' => isset($topDrugRx[$drugId]) ? count($topDrugRx[$drugId]) : 0,
        );
    }

    $template->assign('report', array(
        'total_dispensed' => count($dispensedPrescriptionIds),
        'total_qty_out'   => (int)$totalQtyOut,
        'total_qty_in'    => (int)$totalQtyIn,
        'total_stock'     => (int)$totalStock,
    ));

    $template->assign('top_drugs', $topDrugs);

    $template->assign('filter', array(
        'date_from' => $dateFrom,
        'date_to'   => $dateTo,
        'period'    => (string)$period,
    ));
} catch (Throwable $e) {
    error_log('[pharmacist-reports] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

    $template->assign('error_message', 'Không thể tải báo cáo dược sĩ.');

    $template->assign('report', array(
        'total_dispensed' => 0,
        'total_qty_out'   => 0,
        'total_qty_in'    => 0,
        'total_stock'     => 0,
    ));

    $template->assign('top_drugs', array());

    $template->assign('filter', array(
        'date_from' => date('Y-m-d', strtotime('-29 day')),
        'date_to'   => date('Y-m-d'),
        'period'    => '30',
    ));
}