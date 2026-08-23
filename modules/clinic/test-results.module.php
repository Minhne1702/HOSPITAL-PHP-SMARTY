<?php
/*************************************************************************
Clinic Test Results
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/
$templateFile = 'test-results.tpl.html';
$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole  = isset($_SESSION['clinic_role']) ? strtolower((string)$_SESSION['clinic_role']) : CLINIC_ROLE_GUEST;
if ($clinicUserId <= 0 || $currentRole !== CLINIC_ROLE_PATIENT) return;

include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');

$patientsDao     = new ClinicPatients();
$recordsDao      = new ClinicMedicalRecords();
$doctorsDao      = new ClinicDoctors();
$appointmentsDao = new ClinicAppointments();

$patientInfo = $patientsDao->getObject($clinicUserId, 'user_id');
if (!$patientInfo) return;
$patientId = (int)$patientInfo->getId();

$filterQ        = addslashes(trim((string)($_GET['q']         ?? '')));
$filterDateFrom = addslashes(trim((string)($_GET['date_from'] ?? '')));
$filterDateTo   = addslashes(trim((string)($_GET['date_to']   ?? '')));

$cond = "`patient_id` = '$patientId' AND `is_active` = 1";
if ($filterDateFrom) $cond .= " AND DATE(`created_at`) >= '$filterDateFrom'";
if ($filterDateTo)   $cond .= " AND DATE(`created_at`) <= '$filterDateTo'";

$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;

if ($page <= 0) {
    $page = 1;
}

$allRecs = $recordsDao->getObjects(1, $cond, array('created_at' => 'DESC'), 9999);
$results = array();

if ($allRecs) {
    foreach ($allRecs as $r) {
        $diagRaw = $r->getDiagnosisNotes();
        $docObj  = $doctorsDao->getObject($r->getDoctorId());
        $aptObj  = $r->getAppointmentId() ? $appointmentsDao->getObject($r->getAppointmentId()) : null;

        $icdCode = '';
        if (preg_match('/\[ICD-10\]:\s*([^\n]+)/u', $diagRaw, $m)) {
            $icdCode = trim($m[1]);
        }
        $diagClean = preg_replace('/\n\[(?:ICD-10|Phan biet|Lam sang|Ghi chu)[^\n]*/u', '', $diagRaw);
        $diagClean = trim($diagClean);

        if ($filterQ) {
            $haystack = $diagClean . ' ' . ($docObj ? $docObj->getFullName() : '');
            if (mb_stripos($haystack, stripslashes($filterQ)) === false) continue;
        }

        $results[] = array(
            'id'          => $r->getId(),
            'date'        => $r->getCreatedAt(),
            'time'        => date('H:i', strtotime($r->getCreatedAt())),
            'doctor_name' => $docObj ? $docObj->getFullName() : '-',
            'specialty'   => $docObj ? $docObj->getSpecialty() : '-',
            'diagnosis'   => $diagClean,
            'icd_code'    => $icdCode,
            'apt_code'    => $aptObj ? $aptObj->getBookingCode() : '',
            'record_id'   => $r->getId(),
        );
    }
}
$total = count($results);
$pages = (int)ceil($total / DEFAULT_ROWS_PER_PAGE);

if ($pages <= 0) {
    $pages = 1;
}

if ($page > $pages) {
    $page = $pages;
}

$results = array_slice(
    $results,
    ($page - 1) * DEFAULT_ROWS_PER_PAGE,
    DEFAULT_ROWS_PER_PAGE
);

$pagerParams = array(
    'role' => 'patient',
    'page' => 'test-results',
);

if (stripslashes($filterQ) !== '') {
    $pagerParams['q'] = stripslashes($filterQ);
}

if ($filterDateFrom !== '') {
    $pagerParams['date_from'] = $filterDateFrom;
}

if ($filterDateTo !== '') {
    $pagerParams['date_to'] = $filterDateTo;
}

$pagerUrl = '/?';

if (!empty($pagerParams)) {
    $pagerUrl .= http_build_query($pagerParams) . '&';
}

$pagerUrl .= 'p=%d';

include_once ROOT_PATH . 'includes/functions.inc.php'; 
$template->assign( 'pager', LinkPager($pagerUrl, $pages, $page) );

$template->assign('total', $total);
$template->assign('page', $page);
$template->assign('pages', $pages);
$template->assign('limit', DEFAULT_ROWS_PER_PAGE);
$template->assign('test_results', $results);
$template->assign('filter', array(
    'q'         => stripslashes($filterQ),
    'date_from' => $filterDateFrom,
    'date_to'   => $filterDateTo,
));
