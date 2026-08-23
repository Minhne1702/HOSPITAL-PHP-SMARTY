<?php
/*************************************************************************
Debt Module
----------------------------------------------------------------
DeraCMS 4.0 Project
**************************************************************************/

$templateFile = 'debt.tpl.html';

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

$clinicUserInfo->checkPermission('debt', 'view');

include_once ROOT_PATH . 'classes/dao/clinic_debts.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_debt_payments.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';

$debtsDao       = new ClinicDebts();
$debtPayDao     = new ClinicDebtPayments();
$patientsDao    = new ClinicPatients();
$usersDao       = new ClinicUsers();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_debt') {
    $canAddPost = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('debt', 'add') === 1;
    if ($canAddPost) {
        $patientId   = (int)(isset($_POST['patient_id']) ? $_POST['patient_id'] : 0);
        $patientName = trim((string)(isset($_POST['patient_name']) ? $_POST['patient_name'] : ''));
        $patientCode = trim((string)(isset($_POST['patient_code']) ? $_POST['patient_code'] : ''));
        $amountRaw   = trim((string)(isset($_POST['total_amount']) ? $_POST['total_amount'] : '0'));
        $amount      = (float)str_replace(array('.', ',', 'đ', ' '), '', $amountRaw);
        $reason      = trim((string)(isset($_POST['reason']) ? $_POST['reason'] : ''));

        if ($patientId <= 0 || $amount <= 0) {
            $template->assign('error_message', 'Vui lòng chọn bệnh nhân và nhập số tiền hợp lệ.');
        } else {
            $patObj = $patientsDao->getObject($patientId);
            if ($patObj) {
                $patientName = (string)$patObj->getFullName();
                $patientCode = 'BN-' . str_pad($patientId, 4, '0', STR_PAD_LEFT);
            }

            $debtInfo = new ClinicDebtInfo(
                $patientId,
                $patientName,
                $patientCode,
                0,
                $amount,
                0,
                $reason,
                'open',
                1,
                $clinicUserId,
                date('Y-m-d H:i:s')
            );

            $newId = $debtsDao->addData($debtInfo);

            if ($newId) {
                    clinicWriteAuditLog(
                        $clinicUserId,
                        'create',
                        'debt',
                        $newId,
                        json_encode(array(
                            'patient_id'   => $patientId,
                            'total_amount' => $amount,
                            'reason'       => $reason,
                        ), JSON_UNESCAPED_UNICODE)
                    );

                $template->assign(
                    'success_message',
                    'Đã ghi nhận công nợ ' . number_format($amount, 0, ',', '.') . 'đ cho ' . $patientName . '.'
                );
            } else {
                $template->assign('error_message', 'Không thể lưu công nợ. Vui lòng thử lại.');
            }
        }
    }
}

$viewAction = strtolower(trim((string)(isset($_GET['act']) ? $_GET['act'] : '')));
$viewId     = (int)(isset($_GET['id']) ? $_GET['id'] : 0);

if ($viewAction === 'detail' && $viewId > 0) {
    $debtObj = $debtsDao->getObject($viewId);
    if ($debtObj) {
        $payments = $debtPayDao->getByDebt($viewId);
        $paymentRows = array();
        if ($payments && is_array($payments)) {
            foreach ($payments as $p) {
                $cashierName = '';
                $cId = (int)$p->getCashierId();
                if ($cId > 0) {
                    $cUser = $usersDao->getObject($cId);
                    if ($cUser) {
                        $cashierName = (string)$cUser->getFullName();
                    }
                }
                $paymentRows[] = array(
                    '_id'            => (int)$p->getId(),
                    'amount'         => (float)$p->getAmount(),
                    'payment_method' => (string)$p->getPaymentMethod(),
                    'note'           => (string)$p->getNote(),
                    'cashier_name'   => $cashierName,
                    'created_at'     => (string)$p->getCreatedAt(),
                );
            }
        }

        $template->assign('debt_detail', array(
            '_id'            => (int)$debtObj->getId(),
            'patient_id'     => (int)$debtObj->getPatientId(),
            'patient_name'   => (string)$debtObj->getPatientName(),
            'patient_code'   => (string)$debtObj->getPatientCode(),
            'total_amount'   => (float)$debtObj->getTotalAmount(),
            'paid_amount'    => (float)$debtObj->getPaidAmount(),
            'remaining'      => (float)$debtObj->getRemainingAmount(),
            'reason'         => (string)$debtObj->getReason(),
            'status'         => (string)$debtObj->getStatus(),
            'created_at'     => (string)$debtObj->getCreatedAt(),
        ));
        $template->assign('debt_payments', $paymentRows);
        $template->assign('view_mode', 'detail');

        $canPay = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('debt', 'edit') === 1;
        $template->assign('can_pay', $canPay ? 1 : 0);

        clinicCashierAssignShared($template);
        return;
    }
}

$searchQ    = strtolower(trim((string)(isset($_GET['q']) ? $_GET['q'] : '')));
$filterDate = trim((string)(isset($_GET['date']) ? $_GET['date'] : ''));
$filterSt   = trim((string)(isset($_GET['status']) ? $_GET['status'] : ''));

$condition = '`is_active` = 1';

if ($filterSt === 'open' || $filterSt === 'partial') {
    $condition .= " AND `status` = '" . addslashes($filterSt) . "'";
} elseif ($filterSt === 'closed') {
    $condition .= " AND `status` = 'closed'";
}

if ($filterDate !== '') {
    $fd = addslashes($filterDate);
    $condition .= " AND DATE(`created_at`) = '$fd'";
}

$debtObjs = $debtsDao->getObjects(
    1,
    $condition,
    array('created_at' => 'DESC', 'id' => 'DESC'),
    500
);

$debts = array();
$totalRemaining = 0.0;
$totalPaid      = 0.0;
$totalDebt      = 0.0;

if ($debtObjs && is_array($debtObjs)) {
    foreach ($debtObjs as $d) {
        $patientName = method_exists($d, 'getPatientName') ? (string)$d->getPatientName() : '';
        $patientCode = method_exists($d, 'getPatientCode') ? (string)$d->getPatientCode() : '';

        if ($searchQ !== '') {
            $blob = strtolower($patientName . ' ' . $patientCode);
            if (strpos($blob, $searchQ) === false) {
                continue;
            }
        }

        $totalAmt  = method_exists($d, 'getTotalAmount') ? (float)$d->getTotalAmount() : 0;
        $paidAmt   = method_exists($d, 'getPaidAmount') ? (float)$d->getPaidAmount() : 0;
        $remainAmt = max(0, $totalAmt - $paidAmt);

        $status = method_exists($d, 'getStatus') ? (string)$d->getStatus() : 'open';

        $debts[] = array(
            '_id'            => method_exists($d, 'getId') ? (int)$d->getId() : 0,
            'patient_id'     => method_exists($d, 'getPatientId') ? (int)$d->getPatientId() : 0,
            'patient_name'   => $patientName,
            'patient_code'   => $patientCode,
            'total_amount'   => $totalAmt,
            'paid_amount'    => $paidAmt,
            'remaining'      => $remainAmt,
            'reason'         => method_exists($d, 'getReason') ? (string)$d->getReason() : '',
            'status'         => $status,
            'created_at'     => method_exists($d, 'getCreatedAt') ? (string)$d->getCreatedAt() : '',
        );

        $totalDebt      += $totalAmt;
        $totalPaid      += $paidAmt;
        $totalRemaining += $remainAmt;
    }
}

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

$template->assign('debts', $debts);
$template->assign('total_remaining', $totalRemaining);
$template->assign('total_paid', $totalPaid);
$template->assign('total_debt', $totalDebt);
$template->assign('patient_list', $patientList);
$template->assign('view_mode', 'list');

$template->assign('filter', array(
    'q'      => isset($_GET['q']) ? (string)$_GET['q'] : '',
    'date'   => $filterDate,
    'status' => $filterSt,
));

$canAdd = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('debt', 'add') === 1;
$template->assign('can_add', $canAdd ? 1 : 0);

$canPay = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('debt', 'edit') === 1;
$template->assign('can_pay', $canPay ? 1 : 0);

clinicCashierAssignShared($template);
