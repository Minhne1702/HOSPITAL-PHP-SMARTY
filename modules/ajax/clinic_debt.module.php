<?php
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once(ROOT_PATH.'classes/dao/clinic_debts.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_debt_payments.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH.'languages/clinic_admin/vn.php');
include_once(ROOT_PATH.'includes/clinic_admin/functions.inc.php');
global $clinicUserInfo;
$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    echo json_encode(['success' => false, 'field' => 'session', 'message' => 'Vui lòng đăng nhập.']);
    exit;
}
if (!isset($clinicUserInfo) || !($clinicUserInfo instanceof ClinicUserInfo)) {
    include_once(ROOT_PATH.'classes/dao/clinic_users.class.php');
    $usersDao = new ClinicUsers();
    $clinicUserInfo = $usersDao->getObject($clinicUserId, 'id');
}
if (!($clinicUserInfo instanceof ClinicUserInfo)) {
    echo json_encode(['success' => false, 'message' => 'Không tìm thấy thông tin người dùng.']);
    exit;
}

try {
    $clinicUserInfo->checkPermission('debt', 'view');
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Bạn không có quyền truy cập chức năng này.']);
    exit;
}

$debtsDao    = new ClinicDebts();
$debtPayDao  = new ClinicDebtPayments();
$patientsDao = new ClinicPatients();

$action = strtolower(trim((string)($_POST['action'] ?? '')));

$validActions = ['add', 'pay'];
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($action, $validActions, true)) {
    echo json_encode(['success' => false, 'field' => 'action', 'message' => $amessages['ajax_invalid_request']]);
    exit;
}

if ($action === 'add') {
    if (!$clinicUserInfo->isClinicAdmin() && (int)$clinicUserInfo->getPermission('debt', 'add') !== 1) {
        echo json_encode(['success' => false, 'message' => 'Bạn không có quyền ghi nhận công nợ.']);
        exit;
    }

    $patientIdPost = (int)($_POST['patient_id'] ?? 0);
    $namePost      = trim((string)($_POST['patient_name'] ?? ''));
    $codePost      = trim((string)($_POST['patient_code'] ?? ''));
    $amountRaw     = (string)($_POST['total_amount'] ?? '0');
    $amountPost    = max(0, (float)preg_replace('/[^\d]/', '', $amountRaw));
    $reasonPost    = trim((string)($_POST['reason'] ?? ''));

    if ($patientIdPost > 0) {
        $patObj = $patientsDao->getObject($patientIdPost);
        if ($patObj) {
            $namePost = trim((string)$patObj->getFullName());
            $codePost = 'BN-' . str_pad($patObj->getId(), 4, '0', STR_PAD_LEFT);
        }
    }

    if ($namePost === '' || $amountPost <= 0) {
        $errField = ($namePost === '' ? 'patient_name' : 'total_amount');
        echo json_encode(['success' => false, 'field' => $errField, 'message' => $amessages['ajax_debt_name_amount']]);
        exit;
    }

    $obj = new ClinicDebtInfo(
        $patientIdPost,
        $namePost,
        $codePost,
        0,
        $amountPost,
        0,
        $reasonPost,
        'open',
        1,
        $clinicUserId,
        date('Y-m-d H:i:s')
    );
    $newId = $debtsDao->addData($obj);
    if ($newId) {
        $auditData = [
            'patient_name'  => $namePost,
            'total_amount'  => $amountPost,
            'reason'        => $reasonPost
        ];

        clinicWriteAuditLog($clinicUserId, 'create', 'debt', (int)$newId, $auditData);
        echo json_encode(['success' => true, 'message' => $amessages['ajax_debt_recorded'], 'debt_id' => $newId]);
        exit;
    }
    echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['ajax_debt_save_error']]);
    exit;
}

if ($action === 'pay') {
    if (!$clinicUserInfo->isClinicAdmin() && (int)$clinicUserInfo->getPermission('debt', 'edit') !== 1) {
        echo json_encode(['success' => false, 'message' => 'Bạn không có quyền thanh toán công nợ.']);
        exit;
    }

    $debtId     = (int)($_POST['debt_id'] ?? 0);
    $payAmtRaw  = (string)($_POST['pay_amount'] ?? '0');
    $payAmount  = max(0, (float)preg_replace('/[^\d]/', '', $payAmtRaw));
    $pmPost     = strtolower(trim((string)($_POST['payment_method'] ?? 'cash')));
    $notePost   = trim((string)($_POST['note'] ?? ''));

    $validMethods = ['cash', 'transfer', 'qr'];
    if (!in_array($pmPost, $validMethods, true)) {
        $pmPost = 'cash';
    }

    if ($debtId <= 0) {
        echo json_encode(['success' => false, 'field' => 'debt_id', 'message' => $amessages['ajax_debt_not_found']]);
        exit;
    }

    $debtObj = $debtsDao->getObject($debtId);
    if (!$debtObj) {
        echo json_encode(['success' => false, 'field' => 'debt_id', 'message' => $amessages['ajax_debt_not_found']]);
        exit;
    }

    $curStatus = (string)$debtObj->getStatus();
    if ($curStatus === 'closed') {
        echo json_encode(['success' => false, 'field' => 'debt_id', 'message' => $amessages['ajax_debt_already_closed']]);
        exit;
    }

    $remaining = (float)$debtObj->getRemainingAmount();
    if ($payAmount <= 0) {
        echo json_encode(['success' => false, 'field' => 'pay_amount', 'message' => $amessages['ajax_debt_invalid_amount']]);
        exit;
    }

    if ($payAmount > $remaining) {
        echo json_encode(['success' => false, 'field' => 'pay_amount', 'message' => $amessages['ajax_debt_overpay']]);
        exit;
    }

    $payObj = new ClinicDebtPaymentInfo(
        $debtId,
        $payAmount,
        $pmPost,
        $notePost,
        $clinicUserId,
        1,
        $clinicUserId,
        date('Y-m-d H:i:s')
    );
    $payId = $debtPayDao->addData($payObj);
    if ($payId) {
        $newPaidAmount = (float)$debtObj->getPaidAmount() + $payAmount;
        $newStatus = ($newPaidAmount >= (float)$debtObj->getTotalAmount()) ? 'closed' : 'partial';

        $debtsDao->updateData(array(
            'paid_amount' => $newPaidAmount,
            'status'      => $newStatus,
        ), $debtId);

            $auditData = [
                'debt_id'    => $debtId,
                'pay_amount' => $payAmount,
                'method'     => $pmPost,
                'new_status' => $newStatus
            ];
            clinicWriteAuditLog($clinicUserId, 'update', 'debt', $debtId, $auditData);

        echo json_encode([
            'success'      => true,
            'message'      => $amessages['ajax_debt_payment_recorded'],
            'payment_id'   => $payId,
            'new_status'   => $newStatus,
            'paid_amount'  => $newPaidAmount,
            'remaining'    => max(0, (float)$debtObj->getTotalAmount() - $newPaidAmount),
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['ajax_debt_payment_error']]);
    exit;
}
exit;
