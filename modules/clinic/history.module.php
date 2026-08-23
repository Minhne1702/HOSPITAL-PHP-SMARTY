<?php
/*************************************************************************
History
----------------------------------------------------------------
DeraCMS 4.0 Project
**************************************************************************/

$templateFile = 'history.tpl.html';

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $messages, $db;

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

if ($clinicUserId <= 0) {
    header('Location: /login');
    exit;
}

if (!isset($clinicUserInfo) || !$clinicUserInfo) {
    header('Location: /login');
    exit;
}

$clinicUserInfo->checkPermission('history', 'view');

include_once ROOT_PATH . 'classes/dao/clinic_invoices.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_appointments.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';

$invoicesDao     = new ClinicInvoices();
$patientsDao     = new ClinicPatients();
$doctorsDao      = new ClinicDoctors();
$recordsDao      = new ClinicMedicalRecords();
$appointmentsDao = new ClinicAppointments();
$usersDao        = new ClinicUsers();

$dateFrom = trim((string)$request->element('date_from'));
$dateTo   = trim((string)$request->element('date_to'));
$method   = strtolower(trim((string)$request->element('method')));
$qRaw     = strtolower(trim((string)$request->element('q')));
$action   = strtolower(trim((string)$request->element('action')));
$id       = (int)$request->element('id');

$allowedMethods = array('', 'cash', 'transfer', 'qr');

if (!in_array($method, $allowedMethods, true)) {
    $method = '';
}

/*
 * Lấy lịch sử đúng nghiệp vụ:
 * - clinic_invoices là hóa đơn
 * - clinic_payments là giao dịch thanh toán
 * - invoice paid nhưng chưa có payment vẫn hiển thị
 */
$where = array();
$where[] = "i.`is_active` = 1";
$where[] = "LOWER(TRIM(i.`status`)) = 'paid'";

if ($dateFrom !== '') {
    $where[] = "DATE(IFNULL(p.`paid_at`, i.`created_at`)) >= '" . addslashes($dateFrom) . "'";
}

if ($dateTo !== '') {
    $where[] = "DATE(IFNULL(p.`paid_at`, i.`created_at`)) <= '" . addslashes($dateTo) . "'";
}

if ($method !== '') {
    $where[] = "LOWER(TRIM(IFNULL(p.`method`, ''))) = '" . addslashes($method) . "'";
}

$condition = implode(' AND ', $where);

$sql = "
    SELECT
        i.`id` AS invoice_id,
        i.`medical_record_id`,
        i.`appointment_id`,
        i.`patient_id`,
        i.`exam_fee`,
        i.`drug_fee`,
        i.`bhyt_discount`,
        i.`voucher_discount`,
        i.`total_amount`,
        i.`status` AS invoice_status,
        i.`created_by` AS invoice_created_by,
        i.`created_at` AS invoice_created_at,

        p.`id` AS payment_id,
        p.`amount` AS payment_amount,
        p.`method` AS payment_method,
        p.`cashier_id`,
        p.`paid_at`,
        p.`created_at` AS payment_created_at
    FROM `clinic_invoices` i
    LEFT JOIN `clinic_payments` p
        ON p.`invoice_id` = i.`id`
        AND p.`is_active` = 1
    WHERE $condition
    ORDER BY IFNULL(p.`paid_at`, i.`created_at`) DESC, i.`id` DESC
    LIMIT 5000
";

$result = $db->query($sql);

$rows = array();

if ($result) {
    while ($r = $db->fetchArray($result)) {
        $invoiceId = (int)$r['invoice_id'];
        $paymentId = isset($r['payment_id']) ? (int)$r['payment_id'] : 0;

        $invoiceObj = $invoicesDao->getObject($invoiceId);

        $patientName = 'Bệnh nhân';
        $patientCode = '';
        $doctorName  = '—';

        if ($invoiceObj && function_exists('clinicCashierResolvePersona')) {
            $persona = clinicCashierResolvePersona(
                $invoiceObj,
                $patientsDao,
                $doctorsDao,
                $recordsDao,
                $appointmentsDao
            );

            if (is_array($persona)) {
                $patientName = isset($persona[0]) ? (string)$persona[0] : $patientName;
                $patientCode = isset($persona[1]) ? (string)$persona[1] : $patientCode;
                $doctorName  = isset($persona[2]) ? (string)$persona[2] : $doctorName;
            }
        }

        $invoiceCode = 'HD-' . str_pad((string)$invoiceId, 6, '0', STR_PAD_LEFT);

        if ($qRaw !== '') {
            $hay = strtolower(
                $invoiceCode . ' ' .
                $patientName . ' ' .
                $patientCode . ' ' .
                $doctorName
            );

            if (strpos($hay, $qRaw) === false) {
                continue;
            }
        }

        /*
         * QUAN TRỌNG:
         * Thu ngân chỉ lấy từ clinic_payments.cashier_id.
         * Không lấy invoice_created_by vì dễ bị nhầm bác sĩ/người tạo hóa đơn.
         */
        $cashierName = '—';
        $cashierId = isset($r['cashier_id']) ? (int)$r['cashier_id'] : 0;

        if ($paymentId > 0 && $cashierId > 0) {
            $cashierObj = $usersDao->getObject($cashierId);

            if ($cashierObj) {
                if (method_exists($cashierObj, 'getFullName')) {
                    $cashierName = trim((string)$cashierObj->getFullName());
                }

                if ($cashierName === '' && method_exists($cashierObj, 'getEmail')) {
                    $cashierName = trim((string)$cashierObj->getEmail());
                }

                if ($cashierName === '') {
                    $cashierName = '—';
                }
            }
        }

        $paidAt = trim((string)($r['paid_at'] ?? ''));

        if ($paidAt === '') {
            $paidAt = trim((string)($r['payment_created_at'] ?? ''));
        }

        if ($paidAt === '') {
            $paidAt = trim((string)($r['invoice_created_at'] ?? ''));
        }

        $paymentMethod = strtolower(trim((string)($r['payment_method'] ?? '')));

        /*
         * Nếu invoice paid nhưng chưa có payment, chưa biết phương thức thật.
         * Không tự ép là cash nữa.
         */
        if ($paymentMethod === '') {
            $paymentMethod = '—';
        }

        $amount = ($paymentId > 0 && isset($r['payment_amount']) && $r['payment_amount'] !== null)
            ? (float)$r['payment_amount']
            : (float)$r['total_amount'];

        $rows[] = array(
            'id'            => $invoiceId,
            'invoice_id'     => $invoiceId,
            'payment_id'     => $paymentId,
            'invoice_code'   => $invoiceCode,
            'patient_name'   => $patientName,
            'patient_code'   => $patientCode,
            'doctor_name'    => $doctorName,
            'paid_at'        => $paidAt,
            'payment_method' => $paymentMethod,
            'total_amount'   => $amount,
            'cashier_name'   => $cashierName,
            'has_payment'    => $paymentId > 0 ? 1 : 0,
        );
    }

    $db->freeResult($result);
}

/*
 * View / Print theo invoice_id
 */
if (($action === 'view' || $action === 'print') && $id > 0) {
    foreach ($rows as $r) {
        if ((int)$r['invoice_id'] === $id) {

            if ($action === 'print') {
                $template->assign('detail', $r);
                $templateFile = 'historyprint.tpl.html';
                return;
            }

            /*
             * View detail dùng Smarty để không mất CSS/layout.
             */
            $template->assign('detail', $r);
            $template->assign('clinic_user_id', $clinicUserId);

$canExport = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('history', 'view') === 1;
$template->assign('can_export', $canExport ? 1 : 0);


clinicCashierAssignShared($template);

            $templateFile = 'historydetail.tpl.html';
            return;
        }
    }

    header('Location: /history');
    exit;
}
if ($action === 'export') {
    /*
     * Export PDF qua HTML print-friendly.
     * Tối ưu: giới hạn 1000 records, không load thư viện nặng,
     * browser tự render và save as PDF.
     */
    $maxExportRows = 1000;
    $exportRows = array_slice($rows, 0, $maxExportRows);

    $totalAmount = 0;
    foreach ($exportRows as $r) {
        $totalAmount += (float)$r['total_amount'];
    }

    $dateFromLabel = $dateFrom !== '' ? date('d/m/Y', strtotime($dateFrom)) : '...';
    $dateToLabel = $dateTo !== '' ? date('d/m/Y', strtotime($dateTo)) : '...';
    $methodLabel = $method !== '' ? strtoupper($method) : 'Tất cả';

    $template->assign('export_rows', $exportRows);
    $template->assign('export_total_amount', $totalAmount);
    $template->assign('export_max_rows', $maxExportRows);
    $template->assign('export_total_rows', count($rows));
    $template->assign('export_date_from', $dateFromLabel);
    $template->assign('export_date_to', $dateToLabel);
    $template->assign('export_method', $methodLabel);
    $template->assign('export_now', date('d/m/Y H:i'));

    $templateFile = 'historyexport.tpl.html';
    return;
}

$items_per_page = DEFAULT_ROWS_PER_PAGE;

$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
if ($page <= 0) {
    $page = 1;
}

$total = count($rows);
$pages = (int)ceil($total / $items_per_page);
if ($pages <= 0) {
    $pages = 1;
}

if ($page > $pages) {
    $page = $pages;
}

$rows = array_slice(
    $rows,
    ($page - 1) * $items_per_page,
    $items_per_page
);

$template->assign('page', $page);
$template->assign('pages', $pages);
$template->assign('total', $total);
$template->assign('limit', $items_per_page);

$pagerParams = array();

if ($dateFrom !== '') {
    $pagerParams['date_from'] = $dateFrom;
}

if ($dateTo !== '') {
    $pagerParams['date_to'] = $dateTo;
}

if ($method !== '') {
    $pagerParams['method'] = $method;
}

if ((string)$request->element('q') !== '') {
    $pagerParams['q'] = (string)$request->element('q');
}

$pagerUrl = '/history?';

if (!empty($pagerParams)) {
    $pagerUrl .= http_build_query($pagerParams) . '&';
}

$pagerUrl .= 'p=%d';

include_once ROOT_PATH . 'includes/functions.inc.php';

$template->assign('pager', LinkPager($pagerUrl, $pages, $page));
/*
 * Assign template
 */
$template->assign('history', $rows);

$template->assign('filter', array(
    'date_from' => $dateFrom,
    'date_to'   => $dateTo,
    'method'    => $method,
    'q'         => (string)$request->element('q'),
));

$template->assign('clinic_user_id', $clinicUserId);

clinicCashierAssignShared($template);