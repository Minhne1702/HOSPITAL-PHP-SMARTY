<?php
/*************************************************************************
Billing
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon May 18 2026
Coder:
**************************************************************************/

$templateFile = 'billing.tpl.html';

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $messages;

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

if ($clinicUserId <= 0) {
    header('Location: /login');
    exit;
}

if (!isset($clinicUserInfo) || !$clinicUserInfo) {
    header('Location: /login');
    exit;
}

$clinicUserInfo->checkPermission('billing', 'view');

include_once ROOT_PATH . 'classes/dao/clinic_invoices.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_invoiceitems.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_invoiceinfo.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_payments.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_paymentinfo.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_appointments.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_prescriptionitems.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_drugs.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_advances.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctordegrees.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_debts.class.php';

$invoicesDao     = new ClinicInvoices();
$itemsDao        = new ClinicInvoiceItems();
$paymentsDao     = new ClinicPayments();
$patientsDao     = new ClinicPatients();
$doctorsDao      = new ClinicDoctors();
$recordsDao      = new ClinicMedicalRecords();
$appointmentsDao = new ClinicAppointments();
$usersDao        = new ClinicUsers();
$prescDao        = new ClinicPrescriptions();
$prescItemsDao   = new ClinicPrescriptionItems();
$drugsDao        = new ClinicDrugs();
$advancesDao     = new ClinicAdvances();
$degreesDao      = new ClinicDoctorDegrees();
$debtsDao        = new ClinicDebts();

$billId  = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$searchQ = trim((string)(isset($_GET['q']) ? $_GET['q'] : ''));

/*
 * Trường hợp mở trực tiếp /billing?id=...
 */
if ($billId > 0) {
    $inv = $invoicesDao->getObject($billId);
    $st  = $inv ? strtolower(trim((string)$inv->getStatus())) : '';

    if ($inv && in_array($st, array('unpaid', 'pending', 'draft', 'advance_paid'), true)) {
        $bill = clinicCashierBuildBill(
            $inv,
            $patientsDao,
            $doctorsDao,
            $recordsDao,
            $appointmentsDao,
            $itemsDao,
            $usersDao,
            null
        );

        $patientId = (int)$inv->getPatientId();

        /*
         * Lấy các tạm ứng đã gắn với invoice này nhưng chưa dùng.
         * Các dòng này sẽ được checked sẵn trên giao diện.
         */
        $linkedAdvs = array();

        $linkedObjs = $advancesDao->getObjects(
            1,
            "`invoice_id` = '$billId'
             AND `is_active` = 1
             AND (`used_at` IS NULL OR `used_at` = '' OR `used_at` = '0000-00-00 00:00:00')",
            array('created_at' => 'ASC', 'id' => 'ASC'),
            50
        );

        $advList  = array();
        $advTotal = 0.0;

        if ($linkedObjs && is_array($linkedObjs)) {
            foreach ($linkedObjs as $adv) {
                $advId = (int)$adv->getId();

                $linkedAdvs[$advId] = true;

                $advList[] = array(
                    '_id'         => $advId,
                    'amount'      => (float)$adv->getAmount(),
                    'note'        => (string)$adv->getNote(),
                    'date'        => substr((string)$adv->getCreatedAt(), 0, 10),
                    'method'      => (string)$adv->getPaymentMethod(),
                    'pre_checked' => true,
                );

                $advTotal += (float)$adv->getAmount();
            }
        }

        /*
         * Lấy các tạm ứng chưa dùng của bệnh nhân.
         */
        $advObjs = $advancesDao->getUnusedByPatient($patientId);

        if ($advObjs && is_array($advObjs)) {
            foreach ($advObjs as $adv) {
                $advId = (int)$adv->getId();

                if (isset($linkedAdvs[$advId])) {
                    continue;
                }

                $advList[] = array(
                    '_id'         => $advId,
                    'amount'      => (float)$adv->getAmount(),
                    'note'        => (string)$adv->getNote(),
                    'date'        => substr((string)$adv->getCreatedAt(), 0, 10),
                    'method'      => (string)$adv->getPaymentMethod(),
                    'pre_checked' => false,
                );

                $advTotal += (float)$adv->getAmount();
            }
        }

        $examFee  = (float)$inv->getExamFee();
        $drugFee  = (float)$inv->getDrugFee();
        $subtotal = $examFee + $drugFee;
        $bhytDisc = (float)$inv->getBhytDiscount();

        $bhytRate = ($subtotal > 0 && $bhytDisc > 0)
            ? round($bhytDisc / $subtotal * 100)
            : 0;

        /*
         * Lấy danh sách công nợ chưa thanh toán của bệnh nhân.
         */
        $outstandingDebts = array();
        $totalDebtRemaining = 0.0;

        $debtObjs = $debtsDao->getByPatient($patientId);
        if ($debtObjs && is_array($debtObjs)) {
            foreach ($debtObjs as $debt) {
                $debtStatus = (string)$debt->getStatus();
                if ($debtStatus === 'closed') {
                    continue;
                }

                $remaining = (float)$debt->getRemainingAmount();
                if ($remaining <= 0) {
                    continue;
                }

                $outstandingDebts[] = array(
                    '_id'            => (int)$debt->getId(),
                    'total_amount'   => (float)$debt->getTotalAmount(),
                    'paid_amount'    => (float)$debt->getPaidAmount(),
                    'remaining'      => $remaining,
                    'reason'         => (string)$debt->getReason(),
                    'status'         => $debtStatus,
                    'created_at'     => (string)$debt->getCreatedAt(),
                );

                $totalDebtRemaining += $remaining;
            }
        }

        $template->assign('bill', $bill);
        $template->assign('advance_list', $advList);
        $template->assign('advance_total', $advTotal);
        $template->assign('bhyt_rate', $bhytRate);
        $template->assign('voucher_disc', (float)$inv->getVoucherDiscount());
        $template->assign('outstanding_debts', $outstandingDebts);
        $template->assign('total_debt_remaining', $totalDebtRemaining);

        /*
         * Không update clinic_advances ở đây.
         * Trang billing chỉ hiển thị.
         * Khi bấm thanh toán, file AJAX /ajax.php?op=clinic_billing mới update:
         * invoice_id + used_at.
         */
    } else {
        $template->assign(
            'error_message',
            isset($messages['clinic_billing_not_found'])
                ? $messages['clinic_billing_not_found']
                : 'Không tìm thấy hóa đơn hoặc hóa đơn không thể thanh toán.'
        );
    }

/*
 * Trường hợp tìm hóa đơn
 */
} elseif ($searchQ !== '') {
    $all = $invoicesDao->getObjects(
        1,
        clinicCashierUnpaidCondition(),
        array('id' => 'DESC'),
        500
    );

    $results = array();
    $sq = strtolower($searchQ);

    if ($all && is_array($all)) {
        foreach ($all as $inv) {
            list($pn, $pc, $dn,) = clinicCashierResolvePersona(
                $inv,
                $patientsDao,
                $doctorsDao,
                $recordsDao,
                $appointmentsDao
            );

            $idStr = (string)$inv->getId();

            $blob = strtolower(
                $pn . ' ' .
                $pc . ' ' .
                'HD-' . str_pad($idStr, 6, '0', STR_PAD_LEFT) . ' ' .
                $idStr . ' ' .
                $dn
            );

            if (strpos($blob, $sq) === false) {
                continue;
            }

            $results[] = array(
                '_id'          => (int)$inv->getId(),
                'patient_name' => $pn,
                'patient_code' => $pc,
                'doctor_name'  => $dn,
                'total_amount' => (float)$inv->getTotalAmount(),
            );
        }
    }

    $template->assign('search_q', $searchQ);
    $template->assign('search_results', $results);

/*
 * Trường hợp vào /billing không có id, không có q
 */
} else {
    $pendingApts = $appointmentsDao->getObjects(
        1,
        "`status` = '" . CLINIC_APT_STATUS_PENDING_PAYMENT . "' AND `is_active` = 1",
        array('appointment_time' => 'DESC'),
        200
    );

    $needBilling = array();

    if ($pendingApts && is_array($pendingApts)) {
        foreach ($pendingApts as $apt) {
            $aptId = (int)$apt->getId();

            $existInv = $invoicesDao->getByAppointment($aptId);
            $existSt  = $existInv ? strtolower(trim((string)$existInv->getStatus())) : '';

            if ($existInv && in_array($existSt, array('unpaid', 'pending', 'draft'), true)) {
                continue;
            }

            if ($existInv && $existSt === 'paid') {
                continue;
            }

            $patObj    = $patientsDao->getObject((int)$apt->getPatientId());
            $docObj    = $doctorsDao->getObject((int)$apt->getDoctorId());
            $recordObj = $recordsDao->getObject($aptId, 'appointment_id');

            $drugFeeEst = 0.0;
            $bhytEst    = 0.0;

            if ($recordObj) {
                $rxObj = $prescDao->getByMedicalRecord((int)$recordObj->getId());

                if ($rxObj) {
                    $rxItems = $prescItemsDao->getObjects(
                        1,
                        "`prescription_id` = '" . (int)$rxObj->getId() . "' AND `is_active` = 1",
                        array(),
                        999
                    );

                    if ($rxItems && is_array($rxItems)) {
                        foreach ($rxItems as $rxi) {
                            $dObj   = $drugsDao->getObject((int)$rxi->getDrugId());
                            $dPrice = $dObj ? (float)$dObj->getPrice() : 0;
                            $qty    = max(1, (int)$rxi->getQuantity());

                            $drugFeeEst += $dPrice * $qty;
                        }
                    }
                }
            }

            $examFeeEst = 150000;

            $isPrePaid = method_exists($apt, 'getIsPaid') && (int)$apt->getIsPaid() === 1;
            if ($isPrePaid) {
                $examFeeEst = 0;
            } elseif (method_exists($apt, 'getConsultFeeVnd') && (int)$apt->getConsultFeeVnd() > 0) {
                $examFeeEst = (int)$apt->getConsultFeeVnd();
            } elseif ($docObj) {
                $lookupFee = clinicBookingConsultFeeFromDoctorDegree($docObj, $degreesDao);
                if ($lookupFee > 0) $examFeeEst = $lookupFee;
            }

            if ($patObj && trim((string)$patObj->getBhytCode()) !== '') {
                $bhytEst = round(($examFeeEst + $drugFeeEst) * 0.8, 0);
            }

            $totalEst = max(0, $examFeeEst + $drugFeeEst - $bhytEst);
            $aptTime  = (string)$apt->getAppointmentTime();

            $patientName = $patObj
                ? (string)$patObj->getFullName()
                : (
                    isset($messages['clinic_billing_patient_prefix'])
                        ? $messages['clinic_billing_patient_prefix'] . $apt->getPatientId()
                        : 'Bệnh nhân #' . $apt->getPatientId()
                );

            $needBilling[] = array(
                'apt_id'       => $aptId,
                'patient_name' => $patientName,
                'patient_code' => $patObj ? ('BN-' . str_pad($patObj->getId(), 4, '0', STR_PAD_LEFT)) : '',
                'bhyt_code'    => $patObj ? trim((string)$patObj->getBhytCode()) : '',
                'doctor_name'  => $docObj ? (string)$docObj->getFullName() : '-',
                'apt_time'     => $aptTime ? substr($aptTime, 0, 16) : '-',
                'exam_fee'     => $examFeeEst,
                'drug_fee'     => $drugFeeEst,
                'bhyt_disc'    => $bhytEst,
                'total_est'    => $totalEst,
            );
        }
    }

    $template->assign('need_billing', $needBilling);
}

$canPay = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('billing', 'edit') === 1;
$template->assign('can_pay', $canPay ? 1 : 0);

clinicCashierAssignShared($template);