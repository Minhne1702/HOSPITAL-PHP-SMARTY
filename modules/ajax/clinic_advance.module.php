<?php
// Đảm bảo luôn trả về JSON
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once(ROOT_PATH.'classes/dao/clinic_advances.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH.'languages/clinic_admin/vn.php');
include_once(ROOT_PATH.'includes/clinic_admin/functions.inc.php');
// Khởi tạo $clinicUserInfo cho AJAX context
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

// Kiểm tra permission - trả JSON thay vì redirect
try {
    $clinicUserInfo->checkPermission('advance', 'view');
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Bạn không có quyền truy cập chức năng này.']);
    exit;
}

$advancesDao = new ClinicAdvances();
$patientsDao = new ClinicPatients();

$action = strtolower(trim((string)($_POST['action'] ?? '')));

$validActions = ['add', 'refund'];
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($action, $validActions, true)) {
    echo json_encode(['success' => false, 'field' => 'action', 'message' => $amessages['ajax_invalid_request']]);
    exit;
}

if ($action === 'add') {
    $patientIdPost = (int)($_POST['patient_id']      ?? 0);
    $namePost      = trim((string)($_POST['patient_name']   ?? ''));
    $codePost      = trim((string)($_POST['patient_code']   ?? ''));
    $amountRaw     = (string)($_POST['amount'] ?? '0');
    $amountPost    = max(0, (float)preg_replace('/[^\d]/', '', $amountRaw));
    $pmPost        = strtolower(trim((string)($_POST['payment_method'] ?? 'cash')));
    $notePost      = trim((string)($_POST['note'] ?? ''));

    $validMethods = ['cash', 'transfer', 'qr'];
    if (!in_array($pmPost, $validMethods, true)) {
        $pmPost = 'cash';
    }

    if ($patientIdPost > 0) {
        $patObj = $patientsDao->getObject($patientIdPost);
        if ($patObj) {
            $namePost = trim((string)$patObj->getFullName());
            $codePost = 'BN-' . str_pad($patObj->getId(), 4, '0', STR_PAD_LEFT);
        }
    }

    if ($namePost === '' || $amountPost <= 0) {
        $errField = ($namePost === '' ? 'patient_name' : 'amount');
        echo json_encode(['success' => false, 'field' => $errField, 'message' => $amessages['ajax_advance_name_amount']]);
        exit;
    }

    $finalCode = $codePost !== '' ? $codePost : ('TU-' . date('ymdHis'));
    $obj = new ClinicAdvanceInfo(
        $patientIdPost,
        $namePost,
        $finalCode,
        $amountPost,
        $pmPost,
        $notePost,
        $clinicUserId,
        1,
        $clinicUserId,
        date('Y-m-d H:i:s')
    );
    $newId = $advancesDao->addData($obj);
    if ($newId) {
        $linkedInvId = 0;
        if ($patientIdPost > 0) {
            include_once(ROOT_PATH.'classes/dao/clinic_invoices.class.php');
            $invDao       = new ClinicInvoices();
            $pendingInvs  = $invDao->getObjects(1,
                "`patient_id` = '$patientIdPost' AND is_active = 1 AND "
                . "LOWER(TRIM(status)) IN ('unpaid','pending','draft')",
                ['id' => 'DESC'], 5);
            if ($pendingInvs && count($pendingInvs) === 1) {
                $linkedInv   = $pendingInvs[0];
                $linkedInvId = (int)$linkedInv->getId();
                $advancesDao->update(
                    ['invoice_id' => $linkedInvId],
                    "`id` = '$newId'"
                );
                $invDao->update(
                    ['status' => 'advance_paid'],
                    "`id` = '$linkedInvId'"
                );
            }
        }

        $advAuditData = [
            'patient_name'    => $namePost,
            'amount'          => $amountPost,
            'method'          => $pmPost,
            'linked_invoice'  => $linkedInvId
        ];

    clinicWriteAuditLog($clinicUserId, 'create', 'advance', (int)$newId, $advAuditData);
    echo json_encode(['success' => true, 'message' => $amessages['ajax_advance_recorded'], 'advance_id' => $newId, 'linked_invoice' => $linkedInvId]);
    exit;
}
    echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['ajax_advance_save_error']]);
    exit;
}

if ($action === 'refund') {
    $refundId = (int)($_POST['advance_id'] ?? 0);
    if ($refundId <= 0) {
        echo json_encode(['success' => false, 'field' => 'advance_id', 'message' => $amessages['ajax_advance_not_found']]);
        exit;
    }
    $advObj = $advancesDao->getObject($refundId);
    if (!$advObj) {
        echo json_encode(['success' => false, 'field' => 'advance_id', 'message' => $amessages['ajax_advance_not_found']]);
        exit;
    }
    $usedAt = trim((string)$advObj->getUsedAt());
    if ($usedAt !== '' && $usedAt !== '0000-00-00 00:00:00') {
        echo json_encode(['success' => false, 'field' => 'advance_id', 'message' => $amessages['ajax_advance_used_cannot_refund']]);
        exit;
    }
    $advancesDao->update(['is_active' => 0], "`id` = '$refundId'");
    $refundAuditData = ['action' => 'refund'];
    clinicWriteAuditLog($clinicUserId, 'delete', 'advance', $refundId, $refundAuditData);
    echo json_encode(['success' => true, 'message' => $amessages['ajax_advance_refunded']]);
    exit;
}
exit;
