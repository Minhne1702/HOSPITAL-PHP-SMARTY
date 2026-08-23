<?php
/*************************************************************************
Clinic Billing AJAX
----------------------------------------------------------------
DeraCMS 4.0 Project
**************************************************************************/

ob_start();

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

register_shutdown_function(function () {
    $error = error_get_last();

    if ($error && in_array($error['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR))) {
        while (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/json; charset=utf-8');

        echo json_encode(array(
            'success' => false,
            'message' => 'PHP Fatal Error: ' . $error['message'],
            'file'    => $error['file'],
            'line'    => $error['line'],
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        exit;
    }
});

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_userinfo.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_invoices.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_invoiceitems.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_invoiceinfo.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_payments.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_paymentinfo.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_appointments.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_prescriptionitems.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_drugs.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_advances.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_advanceinfo.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_debts.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_debtpaymentinfo.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_debt_payments.class.php';

if (file_exists(ROOT_PATH . 'languages/clinic_admin/vn.php')) {
    include_once ROOT_PATH . 'languages/clinic_admin/vn.php';
}

global $clinicUserInfo, $amessages;

if (!isset($amessages) || !is_array($amessages)) {
    $amessages = array();
}

if (!function_exists('clinicAjaxMsg')) {
    function clinicAjaxMsg($key, $fallback)
    {
        global $amessages;

        return isset($amessages[$key]) && $amessages[$key] !== ''
            ? $amessages[$key]
            : $fallback;
    }
}

if (!function_exists('clinicAjaxJson')) {
    function clinicAjaxJson($data)
    {
        while (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/json; charset=utf-8');

        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

if ($clinicUserId <= 0) {
    clinicAjaxJson(array(
        'success' => false,
        'message' => 'Vui lòng đăng nhập.'
    ));
}

if (!isset($clinicUserInfo) || !($clinicUserInfo instanceof ClinicUserInfo)) {
    $usersDao = new ClinicUsers();
    $clinicUserInfo = $usersDao->getObject($clinicUserId, 'id');
}

if (!($clinicUserInfo instanceof ClinicUserInfo)) {
    clinicAjaxJson(array(
        'success' => false,
        'message' => 'Không tìm thấy thông tin người dùng.'
    ));
}

/*
 * Kiểm tra quyền.
 * Chỉ cho billing view/edit hoặc admin thanh toán.
 */
$hasPermission = false;

if (method_exists($clinicUserInfo, 'getPermission')) {
    $hasPermission =
        (int)$clinicUserInfo->getPermission('billing', 'view') === 1 ||
        (int)$clinicUserInfo->getPermission('billing', 'edit') === 1;
}

if (method_exists($clinicUserInfo, 'isClinicAdmin') && $clinicUserInfo->isClinicAdmin()) {
    $hasPermission = true;
}

if (!$hasPermission) {
    clinicAjaxJson(array(
        'success' => false,
        'message' => 'Bạn không có quyền truy cập chức năng này.'
    ));
}

$invoicesDao     = new ClinicInvoices();
$itemsDao        = new ClinicInvoiceItems();
$paymentsDao     = new ClinicPayments();
$recordsDao      = new ClinicMedicalRecords();
$appointmentsDao = new ClinicAppointments();
$prescDao        = new ClinicPrescriptions();
$prescItemsDao   = new ClinicPrescriptionItems();
$drugsDao        = new ClinicDrugs();
$advancesDao     = new ClinicAdvances();
$doctorsDao      = new ClinicDoctors();
$patientsDao     = new ClinicPatients();
$debtsDao        = new ClinicDebts();
$debtPaymentsDao = new ClinicDebtPayments();

$action = strtolower(trim((string)(isset($_POST['action']) ? $_POST['action'] : '')));

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($action, array('pay', 'create_inv'), true)) {
    clinicAjaxJson(array(
        'success' => false,
        'field'   => 'action',
        'message' => clinicAjaxMsg('ajax_invalid_request', 'Yêu cầu không hợp lệ.')
    ));
}

/*
|--------------------------------------------------------------------------
| ACTION: PAY
|--------------------------------------------------------------------------
*/
if ($action === 'pay') {
    $billId = (int)(isset($_POST['bill_id']) ? $_POST['bill_id'] : 0);

    $method = strtolower(trim((string)(isset($_POST['payment_method']) ? $_POST['payment_method'] : 'cash')));

    $bhytRate = max(0, min(100, (int)(isset($_POST['bhyt_rate']) ? $_POST['bhyt_rate'] : 0)));

    $voucherRaw = isset($_POST['voucher_discount']) ? (string)$_POST['voucher_discount'] : '0';
    $voucherDisc = max(0, (float)str_replace(array('.', ','), array('', '.'), $voucherRaw));

    /*
     * Nhận advance_ids linh hoạt:
     * advance_ids[] = [3,4]
     * advance_ids = "3"
     * advance_ids = "3,4"
     */
    $advanceIds = array();

    if (isset($_POST['advance_ids'])) {
        if (is_array($_POST['advance_ids'])) {
            foreach ($_POST['advance_ids'] as $aid) {
                $aid = (int)$aid;

                if ($aid > 0) {
                    $advanceIds[] = $aid;
                }
            }
        } else {
            $rawAdvanceIds = trim((string)$_POST['advance_ids']);

            if ($rawAdvanceIds !== '') {
                $parts = preg_split('/[,\s]+/', $rawAdvanceIds);

                foreach ($parts as $aid) {
                    $aid = (int)$aid;

                    if ($aid > 0) {
                        $advanceIds[] = $aid;
                    }
                }
            }
        }
    }

    $advanceIds = array_values(array_unique($advanceIds));

    if (!in_array($method, array('cash', 'transfer', 'qr'), true)) {
        $method = 'cash';
    }

    $inv = $billId > 0 ? $invoicesDao->getObject($billId) : null;
    $st  = $inv ? strtolower(trim((string)$inv->getStatus())) : '';

    if (!$inv || !in_array($st, array('unpaid', 'pending', 'draft', 'advance_paid'), true)) {
        clinicAjaxJson(array(
            'success' => false,
            'field'   => 'bill_id',
            'message' => clinicAjaxMsg('ajax_billing_invalid_invoice', 'Hóa đơn không hợp lệ hoặc đã thanh toán.')
        ));
    }

    $patientId = (int)$inv->getPatientId();

    $examFee  = (float)$inv->getExamFee();
    $drugFee  = (float)$inv->getDrugFee();
    $subtotal = $examFee + $drugFee;

    $bhytDisc = ($bhytRate > 0 && $subtotal > 0)
        ? round($subtotal * $bhytRate / 100, 0)
        : (float)$inv->getBhytDiscount();

    $maxDue = max(0, $subtotal - $bhytDisc - $voucherDisc);

    /*
     * Gom thêm các tạm ứng đã linked với invoice nhưng chưa used_at.
     */
    $linkedIds = array();

    $linkedObjs = $advancesDao->getObjects(
        1,
        "`invoice_id` = '$billId'
         AND `is_active` = 1
         AND (`used_at` IS NULL OR `used_at` = '' OR `used_at` = '0000-00-00 00:00:00')",
        array('created_at' => 'ASC', 'id' => 'ASC'),
        200
    );

    if ($linkedObjs && is_array($linkedObjs)) {
        foreach ($linkedObjs as $adv) {
            $advId = (int)$adv->getId();

            if ($advId > 0) {
                $linkedIds[] = $advId;
                $advanceIds[] = $advId;
            }
        }
    }

    $advanceIds = array_values(array_unique(array_map('intval', $advanceIds)));

    $advanceApplied = 0.0;
    $validAdvIds = array();
    $advanceActions = array();
    $remainingDue = $maxDue;

    if (!empty($advanceIds) && $remainingDue > 0) {
        foreach ($advanceIds as $aid) {
            $aid = (int)$aid;

            if ($aid <= 0 || $remainingDue <= 0) {
                continue;
            }

            $adv = $advancesDao->getObject($aid);

            if (!$adv) {
                continue;
            }

            $advId    = (int)$adv->getId();
            $advInvId = (int)$adv->getInvoiceId();
            $usedAt   = trim((string)$adv->getUsedAt());

            if ((int)$adv->getPatientId() !== $patientId) {
                continue;
            }

            if ((int)$adv->getIsActive() !== 1) {
                continue;
            }

            if ($advInvId !== 0 && $advInvId !== $billId) {
                continue;
            }

            if ($usedAt !== '' && $usedAt !== '0000-00-00 00:00:00') {
                continue;
            }

            $amount = (float)$adv->getAmount();

            if ($amount <= 0) {
                continue;
            }

            $apply = ($amount <= $remainingDue) ? $amount : $remainingDue;
            $leftover = $amount - $apply;

            if ($apply <= 0) {
                continue;
            }

            $advanceApplied += $apply;
            $validAdvIds[] = $advId;

            $advanceActions[] = array(
                'id'             => $advId,
                'apply'          => $apply,
                'leftover'       => $leftover,
                'amount'         => $amount,
                'patient_id'     => (int)$adv->getPatientId(),
                'patient_name'   => (string)$adv->getPatientName(),
                'patient_code'   => (string)$adv->getPatientCode(),
                'payment_method' => (string)$adv->getPaymentMethod(),
                'note'           => (string)$adv->getNote(),
                'cashier_id'     => (int)$adv->getCashierId(),
            );

            $remainingDue -= $apply;
        }
    }

    $totalAmt = max(0, $maxDue - $advanceApplied);
    $now = date('Y-m-d H:i:s');

    /*
     * Tạo payment trước. Nếu payment lỗi thì invoice chưa bị chuyển paid.
     */
    $paymentNotes = json_encode(array(
    'bhyt_rate'       => $bhytRate,
    'bhyt_disc'       => $bhytDisc,
    'voucher_disc'    => $voucherDisc,
    'advance_applied' => $advanceApplied,
    'advance_ids'     => $validAdvIds,
), JSON_UNESCAPED_UNICODE);

$billIdSql       = (int)$billId;
$totalAmtSql     = (float)$totalAmt;
$methodSql       = addslashes($method);
$clinicUserIdSql = (int)$clinicUserId;
$nowSql          = addslashes($now);
$notesSql        = addslashes($paymentNotes);

$sqlPayment = "
    INSERT INTO `clinic_payments`
    (
        `invoice_id`,
        `amount`,
        `method`,
        `cashier_id`,
        `paid_at`,
        `notes`,
        `is_active`,
        `created_by`,
        `created_at`
    )
    VALUES
    (
        '$billIdSql',
        '$totalAmtSql',
        '$methodSql',
        '$clinicUserIdSql',
        '$nowSql',
        '$notesSql',
        1,
        '$clinicUserIdSql',
        '$nowSql'
    )
";

global $db;

$insertPaymentOk = false;

if (isset($db) && is_object($db) && method_exists($db, 'query')) {
    $insertPaymentOk = $db->query($sqlPayment);
}

if (!$insertPaymentOk) {
    clinicAjaxJson(array(
        'success' => false,
        'field'   => 'form',
        'message' => 'Không thể lưu thanh toán vào clinic_payments.'
    ));
}

$paymentId = (isset($db) && is_object($db) && method_exists($db, 'getInsertId'))
        ? (int)$db->getInsertId()
        : 0;

    if (!$paymentId) {
        clinicAjaxJson(array(
            'success' => false,
            'field'   => 'form',
            'message' => clinicAjaxMsg('ajax_billing_payment_save_error', 'Không thể lưu thanh toán.')
        ));
    }

    /*
     * Update tạm ứng sau khi payment tạo thành công.
     */
    try {
        if (!empty($advanceActions)) {
            foreach ($advanceActions as $act) {
                $advId     = (int)$act['id'];
                $apply     = (float)$act['apply'];
                $leftover  = (float)$act['leftover'];
                $cashierId = (int)$act['cashier_id'];

                if ($cashierId <= 0) {
                    $cashierId = $clinicUserId;
                }

                if ($leftover > 0) {
                    $oldNote = trim((string)$act['note']);
                    $append  = 'partial apply; applied ' . $apply . ', remain ' . $leftover;
                    $newNote = $oldNote !== '' ? ($oldNote . ' | ' . $append) : $append;

                    $advancesDao->update(array(
                        'amount'     => $apply,
                        'invoice_id' => $billId,
                        'used_at'    => $now,
                        'note'       => $newNote,
                    ), "`id` = '$advId'");

                    /*
                     * Tạo dòng tạm ứng dư.
                     */
                    $newAdv = new ClinicAdvanceInfo(
                        (int)$act['patient_id'],
                        (string)$act['patient_name'],
                        (string)$act['patient_code'],
                        $leftover,
                        (string)$act['payment_method'],
                        'du tam ung tu ma #' . $advId,
                        $cashierId,
                        1,
                        $clinicUserId,
                        $now
                    );

                    $advancesDao->addData($newAdv);
                } else {
                    $advancesDao->update(array(
                        'invoice_id' => $billId,
                        'used_at'    => $now,
                    ), "`id` = '$advId'");
                }
            }
        }

        if (!empty($linkedIds)) {
            $usedMap = array_flip($validAdvIds);

            foreach ($linkedIds as $linkedId) {
                $linkedId = (int)$linkedId;

                if (isset($usedMap[$linkedId])) {
                    continue;
                }

                $adv = $advancesDao->getObject($linkedId);

                if (!$adv) {
                    continue;
                }

                $usedAt = trim((string)$adv->getUsedAt());

                if ($usedAt !== '' && $usedAt !== '0000-00-00 00:00:00') {
                    continue;
                }

                $advancesDao->update(array(
                    'invoice_id' => 0
                ), "`id` = '$linkedId'");
            }
        }
    } catch (Exception $e) {
        error_log('[billing ajax] advance error: ' . $e->getMessage());
    } catch (Throwable $e) {
        error_log('[billing ajax] advance fatal: ' . $e->getMessage());
    }

    /*
     * Chuyển invoice sang paid sau khi payment đã lưu.
     * Giữ total_amount là tổng phải thu (sau BHYT/voucher, trước tạm ứng)
     * để báo cáo doanh thu không bị thiếu phần tạm ứng đã dùng.
     */
    $invoicesDao->update(array(
        'bhyt_discount'    => $bhytDisc,
        'voucher_discount' => $voucherDisc,
        'total_amount'     => $maxDue,
        'status'           => 'paid',
    ), "`id` = '$billId'");

    /*
     * Xử lý thanh toán công nợ nếu có.
     */
    $debtIds = array();

    if (isset($_POST['debt_ids'])) {
        if (is_array($_POST['debt_ids'])) {
            foreach ($_POST['debt_ids'] as $did) {
                $did = (int)$did;
                if ($did > 0) {
                    $debtIds[] = $did;
                }
            }
        } else {
            $rawDebtIds = trim((string)$_POST['debt_ids']);
            if ($rawDebtIds !== '') {
                $parts = preg_split('/[,\s]+/', $rawDebtIds);
                foreach ($parts as $did) {
                    $did = (int)$did;
                    if ($did > 0) {
                        $debtIds[] = $did;
                    }
                }
            }
        }
    }

    $debtIds = array_values(array_unique($debtIds));
    $debtPaidTotal = 0.0;
    $debtPaymentIds = array();

    if (!empty($debtIds)) {
        try {
            foreach ($debtIds as $debtId) {
                $debtId = (int)$debtId;
                if ($debtId <= 0) continue;

                $debtObj = $debtsDao->getObject($debtId);
                if (!$debtObj) continue;

                $debtStatus = (string)$debtObj->getStatus();
                if ($debtStatus === 'closed') continue;

                $remaining = (float)$debtObj->getRemainingAmount();
                if ($remaining <= 0) continue;

                $debtPayObj = new ClinicDebtPaymentInfo(
                    $debtId,
                    $remaining,
                    $method,
                    'Thanh toán cùng hóa đơn #' . $billId,
                    $clinicUserId,
                    1,
                    $clinicUserId,
                    $now
                );

                $debtPayId = $debtPaymentsDao->addData($debtPayObj);
                if ($debtPayId) {
                    $newPaidAmount = (float)$debtObj->getPaidAmount() + $remaining;
                    $debtsDao->updateData(array(
                        'paid_amount' => $newPaidAmount,
                        'status'      => 'closed',
                    ), $debtId);

                    $debtPaidTotal += $remaining;
                    $debtPaymentIds[] = $debtPayId;
                }
            }
        } catch (Exception $e) {
            error_log('[billing ajax] debt payment error: ' . $e->getMessage());
        } catch (Throwable $e) {
            error_log('[billing ajax] debt payment fatal: ' . $e->getMessage());
        }
    }

    /*
     * Update appointment an toàn.
     */
    $aptId = (int)$inv->getAppointmentId();

    if ($aptId > 0) {
        try {
            $medRec = $recordsDao->getObject($aptId, 'appointment_id');
            $hasPrescription = false;

            if ($medRec) {
                $rx = $prescDao->getByMedicalRecord((int)$medRec->getId());

                if ($rx && (int)$rx->getIsActive() === 1) {
                    $hasPrescription = true;
                }
            }

            $nextAptStatus = $hasPrescription
                ? (defined('CLINIC_APT_STATUS_PENDING_DISPENSE') ? CLINIC_APT_STATUS_PENDING_DISPENSE : 'pending_dispense')
                : (defined('CLINIC_APT_STATUS_COMPLETED') ? CLINIC_APT_STATUS_COMPLETED : 'completed');

            if (method_exists($appointmentsDao, 'setStatus')) {
                $appointmentsDao->setStatus($aptId, $nextAptStatus);
            }

            if (method_exists($appointmentsDao, 'markPaid')) {
                $appointmentsDao->markPaid($aptId);
            }
        } catch (Exception $e) {
            error_log('[billing ajax] appointment error: ' . $e->getMessage());
        } catch (Throwable $e) {
            error_log('[billing ajax] appointment fatal: ' . $e->getMessage());
        }
    }

    /*
     * Audit log an toàn.
     */
    try {
        if (function_exists('clinicWriteAuditLog')) {
            clinicWriteAuditLog($clinicUserId, 'payment', 'invoice', $billId, array(
                'method'          => $method,
                'total'           => $totalAmt,
                'bhyt_disc'       => $bhytDisc,
                'voucher_disc'    => $voucherDisc,
                'advance_applied' => $advanceApplied,
                'advance_ids'     => $validAdvIds,
                'debt_paid'       => $debtPaidTotal,
                'debt_payment_ids' => $debtPaymentIds,
            ));
        }
    } catch (Exception $e) {
        error_log('[billing ajax] audit error: ' . $e->getMessage());
    } catch (Throwable $e) {
        error_log('[billing ajax] audit fatal: ' . $e->getMessage());
    }

    /*
     * Realtime an toàn.
     */
    try {
        if (function_exists('clinicPushRealtimeToRole')) {
            if (defined('CLINIC_ROLE_PHARMACIST')) {
                clinicPushRealtimeToRole(CLINIC_ROLE_PHARMACIST, 'ready_dispense', array(
                    'invoice_id'     => $billId,
                    'appointment_id' => $aptId,
                ));
            }

            if (defined('CLINIC_ROLE_CASHIER')) {
                clinicPushRealtimeToRole(CLINIC_ROLE_CASHIER, 'payment_recorded', array(
                    'invoice_id' => $billId,
                ));
            }
        }
    } catch (Exception $e) {
        error_log('[billing ajax] realtime error: ' . $e->getMessage());
    } catch (Throwable $e) {
        error_log('[billing ajax] realtime fatal: ' . $e->getMessage());
    }

    clinicAjaxJson(array(
        'success'          => true,
        'message'          => clinicAjaxMsg('ajax_billing_payment_success', 'Thanh toán thành công.'),
        'invoice_id'       => $billId,
        'payment_id'       => (int)$paymentId,
        'advance_applied'  => $advanceApplied,
        'advance_ids_used' => $validAdvIds,
        'debt_paid'        => $debtPaidTotal,
        'debt_payment_ids' => $debtPaymentIds,
    ));
}

/*
|--------------------------------------------------------------------------
| ACTION: CREATE INVOICE
|--------------------------------------------------------------------------
*/
if ($action === 'create_inv') {
    $aptId = (int)(isset($_POST['apt_id']) ? $_POST['apt_id'] : 0);

    $examFeeRaw  = isset($_POST['exam_fee']) ? (string)$_POST['exam_fee'] : '150000';
    $drugFeeRaw  = isset($_POST['drug_fee']) ? (string)$_POST['drug_fee'] : '0';
    $bhytDiscRaw = isset($_POST['bhyt_disc']) ? (string)$_POST['bhyt_disc'] : '0';

    $examFee  = max(0, (float)str_replace(array(',', '.'), array('', ''), $examFeeRaw));
    $drugFee  = max(0, (float)str_replace(array(',', '.'), array('', ''), $drugFeeRaw));
    $bhytDisc = max(0, (float)str_replace(array(',', '.'), array('', ''), $bhytDiscRaw));
    $totalAmt = max(0, $examFee + $drugFee - $bhytDisc);

    if ($aptId <= 0) {
        clinicAjaxJson(array(
            'success' => false,
            'field'   => 'apt_id',
            'message' => clinicAjaxMsg('ajax_billing_no_appointment', 'Thiếu lịch hẹn.')
        ));
    }

    $apt = $appointmentsDao->getObject($aptId);

    if (!$apt) {
        clinicAjaxJson(array(
            'success' => false,
            'field'   => 'apt_id',
            'message' => clinicAjaxMsg('ajax_billing_appointment_not_found', 'Không tìm thấy lịch hẹn.')
        ));
    }

    if ($examFee <= 0 && !isset($_POST['exam_fee'])) {
        $isPrePaid = method_exists($apt, 'getIsPaid') && (int)$apt->getIsPaid() === 1;
        if (!$isPrePaid) {
            if (method_exists($apt, 'getConsultFeeVnd') && (int)$apt->getConsultFeeVnd() > 0) {
                $examFee = (int)$apt->getConsultFeeVnd();
            } else {
                $docForFee = (int)$apt->getDoctorId() > 0 ? $doctorsDao->getObject((int)$apt->getDoctorId()) : null;
                if ($docForFee && function_exists('clinicBookingConsultFeeFromDoctorDegree')) {
                    include_once(ROOT_PATH.'classes/dao/clinic_doctordegrees.class.php');
                    $degDao = new ClinicDoctorDegrees();
                    $lookupFee = clinicBookingConsultFeeFromDoctorDegree($docForFee, $degDao);
                    if ($lookupFee > 0) $examFee = $lookupFee;
                }
                if ($examFee <= 0) $examFee = 150000;
            }
        }
        $totalAmt = max(0, $examFee + $drugFee - $bhytDisc);
    }

    $existingInv = $invoicesDao->getByAppointment($aptId);

    if ($existingInv) {
        $existInvSt = strtolower(trim((string)$existingInv->getStatus()));
        $activeStatuses = array('unpaid', 'pending', 'draft');

        if (in_array($existInvSt, $activeStatuses, true)) {
            clinicAjaxJson(array(
                'success' => false,
                'field'   => 'apt_id',
                'message' => clinicAjaxMsg('ajax_billing_invoice_exists', 'Hóa đơn đã tồn tại.')
            ));
        }
    }

    $patientId = (int)$apt->getPatientId();
    $recordObj = $recordsDao->getObject($aptId, 'appointment_id');
    $recordId  = $recordObj ? (int)$recordObj->getId() : 0;

    $now = date('Y-m-d H:i:s');

    $invObj = new ClinicInvoiceInfo(
        $recordId,
        $aptId,
        $patientId,
        $examFee,
        $drugFee,
        $bhytDisc,
        0.0,
        $totalAmt,
        'unpaid',
        1,
        $clinicUserId,
        $now
    );

    $newInvId = (int)$invoicesDao->addData($invObj);

    if ($newInvId > 0) {
        if ($examFee > 0) {
            $serviceItem = array(array(
                'item_type'  => 'service',
                'item_name'  => 'Phi kham benh',
                'ref_id'     => 0,
                'quantity'   => 1,
                'unit_price' => $examFee,
            ));

            $itemsDao->addBulk($newInvId, $serviceItem);
        }

        if ($recordId > 0) {
            $rxObj = $prescDao->getByMedicalRecord($recordId);

            if ($rxObj) {
                $rxItems = $prescItemsDao->getObjects(
                    1,
                    "`prescription_id` = '" . (int)$rxObj->getId() . "' AND `is_active` = 1",
                    array(),
                    999
                );

                if ($rxItems && is_array($rxItems)) {
                    $drugItems = array();

                    foreach ($rxItems as $rxi) {
                        $dObj = $drugsDao->getObject((int)$rxi->getDrugId());
                        $dPrice = $dObj ? (float)$dObj->getPrice() : 0;
                        $qty = max(1, (int)$rxi->getQuantity());

                        $drugItems[] = array(
                            'item_type'  => 'drug',
                            'item_name'  => $dObj
                                ? trim((string)$dObj->getDrugName())
                                : 'Thuoc #' . $rxi->getDrugId(),
                            'ref_id'     => (int)$rxi->getDrugId(),
                            'quantity'   => $qty,
                            'unit_price' => $dPrice,
                        );
                    }

                    if ($drugItems) {
                        $itemsDao->addBulk($newInvId, $drugItems);
                    }
                }
            }
        }

        try {
            if (function_exists('clinicWriteAuditLog')) {
                clinicWriteAuditLog($clinicUserId, 'create', 'invoice', $newInvId, array(
                    'appointment_id' => $aptId,
                    'total'          => $totalAmt,
                    'source'         => 'manual',
                ));
            }
        } catch (Exception $e) {
            error_log('[billing ajax] create invoice audit error: ' . $e->getMessage());
        } catch (Throwable $e) {
            error_log('[billing ajax] create invoice audit fatal: ' . $e->getMessage());
        }

        clinicAjaxJson(array(
            'success'    => true,
            'message'    => clinicAjaxMsg('ajax_billing_invoice_created', 'Đã tạo hóa đơn.'),
            'invoice_id' => $newInvId,
        ));
    }

    clinicAjaxJson(array(
        'success' => false,
        'field'   => 'form',
        'message' => clinicAjaxMsg('ajax_billing_invoice_create_error', 'Không thể tạo hóa đơn.')
    ));
}

clinicAjaxJson(array(
    'success' => false,
    'message' => 'Không có hành động phù hợp.'
));