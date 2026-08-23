<?php
/*************************************************************************
Module Name
----------------------------------------------------------------
DeraCMS 4.0 Project
**************************************************************************/

$templateFile = 'insurance.tpl.html';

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

$clinicUserInfo->checkPermission('insurance', 'view');

include_once(ROOT_PATH . 'classes/dao/clinic_invoices.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');

$invoicesDao = new ClinicInvoices();
$patientsDao = new ClinicPatients();
$doctorsDao = new ClinicDoctors();
$recordsDao = new ClinicMedicalRecords();
$appointmentsDao = new ClinicAppointments();

$q = strtolower(trim((string)(isset($_GET['q']) ? $_GET['q'] : '')));

$invObjs = $invoicesDao->getObjects(
    1,
    clinicCashierUnpaidCondition(),
    array('created_at' => 'DESC'),
    500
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
        // Không lọc theo bhyt_code – tất cả HĐ pending đều hiển thị
        // (thu ngân xác nhận BHYT tại trang thanh toán)
        if ($q !== '') {
            $hay = strtolower($pn . ' ' . $pc . ' ' . $bhyt);
            if (strpos($hay, $q) === false) {
                continue;
            }
        }
        $examFee = (float)$inv->getExamFee();
        $drugFee = (float)$inv->getDrugFee();
        $bhytAmt = (float)$inv->getBhytDiscount();
        $totalAmt = (float)$inv->getTotalAmount();
        $subtotal = $examFee + $drugFee;
        $rows[] = array(
            '_id' => (int)$inv->getId(),
            'patient_name' => $pn,
            'patient_code' => $pc,
            'doctor_name' => $dn,
            'diagnosis' => $diag,
            'bhyt_code' => $bhyt,
            'subtotal' => $subtotal > 0 ? $subtotal : ($totalAmt + $bhytAmt),
            'bhyt_amount' => $bhytAmt,
            'total_amount' => $totalAmt,
        );
    }
}

$template->assign('insurance_bills', $rows);
$template->assign('filter', array('q' => isset($_GET['q']) ? (string)$_GET['q'] : ''));
$canPay = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('billing', 'edit') === 1;
$template->assign('can_pay', $canPay ? 1 : 0);

clinicCashierAssignShared($template);

