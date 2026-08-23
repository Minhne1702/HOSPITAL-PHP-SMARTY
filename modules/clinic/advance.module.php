<?php
/*************************************************************************
Advance Module
----------------------------------------------------------------
DeraCMS 4.0 Project
**************************************************************************/

$templateFile = 'advance.tpl.html';

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $db;

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

if ($clinicUserId <= 0) {
    header('Location: /login');
    exit;
}

if (!isset($clinicUserInfo) || !$clinicUserInfo) {
    header('Location: /login');
    exit;
}

$clinicUserInfo->checkPermission('advance', 'view');

include_once ROOT_PATH . 'classes/dao/clinic_advances.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_debts.class.php';

$advancesDao = new ClinicAdvances();
$patientsDao = new ClinicPatients();
$debtsDao    = new ClinicDebts();

/*
 * Xử lý POST: ghi nhận tạm ứng
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $canAdd = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('advance', 'add') === 1;

    if (!$canAdd) {
        $template->assign('error_message', 'Bạn không có quyền tạo tạm ứng.');
    } else {
        $patientId   = (int)(isset($_POST['patient_id']) ? $_POST['patient_id'] : 0);
        $patientName = trim((string)(isset($_POST['patient_name']) ? $_POST['patient_name'] : ''));
        $patientCode = trim((string)(isset($_POST['patient_code']) ? $_POST['patient_code'] : ''));
        $amountRaw   = trim((string)(isset($_POST['amount']) ? $_POST['amount'] : '0'));
        $amount      = (float)str_replace(array('.', ',', 'đ', ' '), '', $amountRaw);
        $method      = strtolower(trim((string)(isset($_POST['payment_method']) ? $_POST['payment_method'] : 'cash')));
        $note        = trim((string)(isset($_POST['note']) ? $_POST['note'] : ''));

        if (!in_array($method, array('cash', 'transfer', 'qr'), true)) {
            $method = 'cash';
        }

        if ($patientId <= 0 || $amount <= 0) {
            $template->assign('error_message', 'Vui lòng chọn bệnh nhân và nhập số tiền hợp lệ.');
        } else {
            $patObj = $patientsDao->getObject($patientId);

            if ($patObj) {
                $patientName = (string)$patObj->getFullName();
                $patientCode = 'BN-' . str_pad($patientId, 4, '0', STR_PAD_LEFT);
            }

            /*
             * Constructor cũ của ClinicAdvanceInfo đang dùng:
             * patient_id, patient_name, patient_code, amount,
             * payment_method, note, cashier_id, is_active, created_by, created_at
             */
            $advInfo = new ClinicAdvanceInfo(
                $patientId,
                $patientName,
                $patientCode,
                $amount,
                $method,
                $note,
                $clinicUserId,
                1,
                $clinicUserId,
                date('Y-m-d H:i:s')
            );

            $newId = $advancesDao->addData($advInfo);

            if ($newId) {
                if (function_exists('clinicWriteAuditLog')) {
                    clinicWriteAuditLog(
                        $clinicUserId,
                        'create',
                        'advance',
                        $newId,
                        json_encode(array(
                            'patient_id' => $patientId,
                            'amount'     => $amount,
                            'method'     => $method,
                        ), JSON_UNESCAPED_UNICODE)
                    );
                }

                $template->assign(
                    'success_message',
                    'Đã ghi nhận tạm ứng ' . number_format($amount, 0, ',', '.') . 'đ cho ' . $patientName . '.'
                );
            } else {
                $template->assign('error_message', 'Không thể lưu tạm ứng. Vui lòng thử lại.');
            }
        }
    }
}

/*
 * Filter danh sách
 */
$searchQ    = strtolower(trim((string)(isset($_GET['q']) ? $_GET['q'] : '')));
$filterDate = trim((string)(isset($_GET['date']) ? $_GET['date'] : ''));

$condition = '`is_active` = 1';

if ($filterDate !== '') {
    $fd = addslashes($filterDate);
    $condition .= " AND DATE(`created_at`) = '$fd'";
}

$advObjs = $advancesDao->getObjects(
    1,
    $condition,
    array('created_at' => 'DESC', 'id' => 'DESC'),
    500
);

$advances = array();
$totalToday = 0.0;
$today = date('Y-m-d');

$debtsByPatient = array();
$debtObjs = $debtsDao->getObjects(1, '`is_active` = 1 AND `status` IN (\'open\', \'partial\')', array(), 500);
if ($debtObjs && is_array($debtObjs)) {
    foreach ($debtObjs as $d) {
        $pid = method_exists($d, 'getPatientId') ? (int)$d->getPatientId() : 0;
        if ($pid > 0) {
            $totalAmt  = method_exists($d, 'getTotalAmount') ? (float)$d->getTotalAmount() : 0;
            $paidAmt   = method_exists($d, 'getPaidAmount') ? (float)$d->getPaidAmount() : 0;
            if (!isset($debtsByPatient[$pid])) {
                $debtsByPatient[$pid] = 0;
            }
            $debtsByPatient[$pid] += max(0, $totalAmt - $paidAmt);
        }
    }
}

if ($advObjs && is_array($advObjs)) {
    foreach ($advObjs as $adv) {
        $patientName = method_exists($adv, 'getPatientName') ? (string)$adv->getPatientName() : '';
        $patientCode = method_exists($adv, 'getPatientCode') ? (string)$adv->getPatientCode() : '';

        if ($searchQ !== '') {
            $blob = strtolower($patientName . ' ' . $patientCode);

            if (strpos($blob, $searchQ) === false) {
                continue;
            }
        }

        $createdAt = method_exists($adv, 'getCreatedAt') ? (string)$adv->getCreatedAt() : '';

        $invoiceId = 0;
        if (method_exists($adv, 'getInvoiceId')) {
            $invoiceId = (int)$adv->getInvoiceId();
        }

        $usedAt = '';
        if (method_exists($adv, 'getUsedAt')) {
            $usedAt = trim((string)$adv->getUsedAt());
        }

        /*
         * DB của bạn không có is_used.
         * Trạng thái đã dùng tính theo:
         * - invoice_id > 0
         * HOẶC
         * - used_at khác rỗng
         */
        $isUsed = ($invoiceId > 0 || $usedAt !== '') ? 1 : 0;

        $amount = method_exists($adv, 'getAmount') ? (float)$adv->getAmount() : 0;

        $advances[] = array(
            '_id'            => method_exists($adv, 'getId') ? (int)$adv->getId() : 0,
            'patient_id'     => method_exists($adv, 'getPatientId') ? (int)$adv->getPatientId() : 0,
            'patient_name'   => $patientName,
            'patient_code'   => $patientCode,
            'amount'         => $amount,
            'payment_method' => method_exists($adv, 'getPaymentMethod') ? (string)$adv->getPaymentMethod() : 'cash',
            'note'           => method_exists($adv, 'getNote') ? (string)$adv->getNote() : '',
            'invoice_id'     => $invoiceId,
            'used_at'        => $usedAt,
            'created_at'     => $createdAt,
            'is_used'        => $isUsed,
            'debt_remaining' => isset($debtsByPatient[method_exists($adv, 'getPatientId') ? (int)$adv->getPatientId() : 0]) ? $debtsByPatient[method_exists($adv, 'getPatientId') ? (int)$adv->getPatientId() : 0] : 0,
        );

        /*
         * Tổng tạm ứng hôm nay:
         * Chỉ tính tiền tạm ứng được tạo hôm nay.
         */
        if ($createdAt !== '' && substr($createdAt, 0, 10) === $today) {
            $totalToday += $amount;
        }
    }
}

/*
 * Danh sách bệnh nhân cho autocomplete
 */
$patientObjs = $patientsDao->getObjects(
    1,
    '`is_active` = 1',
    array('full_name' => 'ASC'),
    500
);

$patientList = array();

if ($patientObjs && is_array($patientObjs)) {
    foreach ($patientObjs as $p) {
        $patientList[] = array(
            '_id'       => (int)$p->getId(),
            'full_name' => (string)$p->getFullName(),
            'code'      => 'BN-' . str_pad((int)$p->getId(), 4, '0', STR_PAD_LEFT),
        );
    }
}

$template->assign('advances', $advances);
$template->assign('total_today', $totalToday);
$template->assign('patient_list', $patientList);

$totalDebtRemaining = 0;
$debtSummary = array();
foreach ($debtsByPatient as $pid => $remaining) {
    $totalDebtRemaining += $remaining;
    $patObj = $patientsDao->getObject($pid);
    $debtSummary[] = array(
        'patient_id'   => $pid,
        'patient_name' => $patObj ? (string)$patObj->getFullName() : 'BN#' . $pid,
        'patient_code' => 'BN-' . str_pad($pid, 4, '0', STR_PAD_LEFT),
        'remaining'    => $remaining,
    );
}
usort($debtSummary, function ($a, $b) { return $b['remaining'] <=> $a['remaining']; });

$template->assign('debt_summary', $debtSummary);
$template->assign('total_debt_remaining', $totalDebtRemaining);

$template->assign('filter', array(
    'q'    => isset($_GET['q']) ? (string)$_GET['q'] : '',
    'date' => $filterDate,
));

$canAdd = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('advance', 'add') === 1;
$template->assign('can_add', $canAdd ? 1 : 0);

if (function_exists('clinicCashierAssignShared')) {
    clinicCashierAssignShared($template);
}