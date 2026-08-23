<?php
/*************************************************************************
Clinic Pending Bills
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

$templateFile = 'pending.tpl.html';

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    header('Location: /login');
    exit;
}

global $clinicUserInfo;

if (!$clinicUserInfo) {
    header('Location: /login');
    exit;
}

$clinicUserInfo->checkPermission('pending', 'view');

include_once(ROOT_PATH . 'classes/dao/clinic_invoices.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');

$invoicesDao     = new ClinicInvoices();
$patientsDao     = new ClinicPatients();
$doctorsDao      = new ClinicDoctors();
$recordsDao      = new ClinicMedicalRecords();
$appointmentsDao = new ClinicAppointments();

// Flash từ billing.module.php: payment done → redirect về đây
if (isset($_GET['paid'])) {
    $template->assign(
        'success_message',
        isset($messages['clinic_pending_recorded'])
            ? $messages['clinic_pending_recorded']
            : 'Đã ghi nhận thanh toán thành công.'
    );
}

// Tham số tìm kiếm
$searchQ    = strtolower(trim((string)(isset($_GET['q']) ? $_GET['q'] : '')));
$filterDate = trim((string)(isset($_GET['date']) ? $_GET['date'] : ''));

// Lấy toàn bộ HĐ chưa thanh toán
$invObjs = $invoicesDao->getObjects(
    1,
    clinicCashierUnpaidCondition(),
    array('created_at' => 'DESC'),
    1000
);

$rows = array();

if ($invObjs && is_array($invObjs)) {
    foreach ($invObjs as $inv) {
        list($pn, $pc, $dn, $diag, $bhyt) = clinicCashierResolvePersona(
            $inv,
            $patientsDao,
            $doctorsDao,
            $recordsDao,
            $appointmentsDao
        );

        // Lọc theo ngày tạo
        $invDate = substr((string)$inv->getCreatedAt(), 0, 10);
        if ($filterDate !== '' && $invDate !== $filterDate) {
            continue;
        }

        // Tìm kiếm theo tên / mã BN / mã HĐ / bác sĩ
        if ($searchQ !== '') {
            $invIdStr = (string)$inv->getId();

            $blob = strtolower(
                $pn . ' ' .
                $pc . ' ' .
                'HD-' . str_pad($invIdStr, 6, '0', STR_PAD_LEFT) . ' ' .
                $invIdStr . ' ' .
                $dn
            );

            if (strpos($blob, $searchQ) === false) {
                continue;
            }
        }

        $ts = strtotime((string)$inv->getCreatedAt());

        $rows[] = array(
            '_id'            => (int)$inv->getId(),
            'patient_name'   => $pn,
            'patient_code'   => $pc,
            'doctor_name'    => $dn,
            'diagnosis'      => $diag,
            'service_fee'    => (float)$inv->getExamFee(),
            'drug_fee'       => (float)$inv->getDrugFee(),
            'bhyt_disc'      => (float)$inv->getBhytDiscount(),
            'total_amount'   => (float)$inv->getTotalAmount(),
            'created_at'     => (string)$inv->getCreatedAt(),
            'wait_time'      => clinicCashierHumanWait($ts !== false ? $ts : 0),
            'invoice_status' => strtolower(trim((string)$inv->getStatus())),
        );
    }
}

$template->assign('pending_bills', $rows);
$template->assign('filter', array(
    'q'    => isset($_GET['q']) ? (string)$_GET['q'] : '',
    'date' => $filterDate,
));
$template->assign('total_pending', count($rows));

$canPay = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('billing', 'edit') === 1;
$template->assign('can_pay', $canPay ? 1 : 0);

clinicCashierAssignShared($template);