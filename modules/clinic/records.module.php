<?php
/*************************************************************************
Medical Records
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

$templateFile = 'records.tpl.html';
$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole  = isset($_SESSION['clinic_role']) ? strtolower((string)$_SESSION['clinic_role']) : CLINIC_ROLE_GUEST;
if ($clinicUserId <= 0 || $currentRole !== CLINIC_ROLE_PATIENT) return;

include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_prescriptionitems.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_drugs.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');

$patientsDao          = new ClinicPatients();
$recordsDao           = new ClinicMedicalRecords();
$prescriptionsDao     = new ClinicPrescriptions();
$prescriptionItemsDao = new ClinicPrescriptionItems();
$doctorsDao           = new ClinicDoctors();
$drugsDao             = new ClinicDrugs();
$appointmentsDao      = new ClinicAppointments();

$patientInfo = $patientsDao->getObject($clinicUserId, 'user_id');
if (!$patientInfo) return;
$patientId = (int)$patientInfo->getId();

$detailId = (int)(isset($_GET['id']) ? $_GET['id'] : 0);

if ($detailId > 0) {
    $rec = $recordsDao->getObject($detailId);
    if (!$rec || (int)$rec->getPatientId() !== $patientId) {
        $template->assign('record', null);
        return;
    }

    $docObj = $doctorsDao->getObject($rec->getDoctorId());
    $aptObj = $rec->getAppointmentId() ? $appointmentsDao->getObject($rec->getAppointmentId()) : null;

    $symptomsRaw = $rec->getSymptoms();
    $diagRaw     = $rec->getDiagnosisNotes();

    $icdCode = '';
    if (preg_match('/\[ICD-10\]:\s*([^\n]+)/u', $diagRaw, $m)) {
        $icdCode = trim($m[1]);
    }
    $diagClean = preg_replace('/\n\[(?:ICD-10|Phan biet|Lam sang|Ghi chu)[^\n]*/u', '', $diagRaw);
    $diagClean = trim($diagClean);

    $doctorNote = '';
    if (preg_match('/\[Ghi chu\]:\s*([^\n]+)/u', $diagRaw, $m)) {
        $doctorNote = trim($m[1]);
    }

    $rx       = $prescriptionsDao->getByMedicalRecord($detailId);
    $prescData = null;
    if ($rx) {
        $items    = $prescriptionItemsDao->getObjects(1,
            "`prescription_id` = '" . (int)$rx->getId() . "' AND `is_active` = 1",
            array(), 9999);
        $drugRows = array();
        if ($items) {
            foreach ($items as $it) {
                $drugObj = $it->getDrugId() ? $drugsDao->getObject($it->getDrugId()) : null;
                $drugRows[] = array(
                    'name'             => $drugObj ? $drugObj->getDrugName() : 'Thuoc #' . $it->getDrugId(),
                    'active_ingredient'=> $drugObj ? $drugObj->getStrength() : '',
                    'concentration'    => $drugObj ? $drugObj->getStrength() : '',
                    'qty'              => $it->getQuantity(),
                    'unit'             => $drugObj ? $drugObj->getUnit() : 'vien',
                    'dosage'           => $it->getDosageInstruction(),
                    'days'             => '',
                    'instruction'      => $it->getDosageInstruction(),
                );
            }
        }
        $prescData = array(
            'id'               => $rx->getId(),
            'drugs'             => $drugRows,
            'prescription_note' => $rx->getNotes(),
        );
    }

    $record = array(
        'id'          => $rec->getId(),
        'date'        => $rec->getCreatedAt(),
        'time'        => date('H:i', strtotime($rec->getCreatedAt())),
        'doctor_name' => $docObj ? $docObj->getFullName() : '-',
        'specialty'   => $docObj ? $docObj->getSpecialty() : '-',
        'apt_code'    => $aptObj ? $aptObj->getBookingCode() : '',
        'symptoms'    => $symptomsRaw,
        'icd_code'    => $icdCode,
        'diagnosis'   => $diagClean,
        'doctor_note' => $doctorNote,
        'prescription'=> $prescData,
        'lab_results' => array(),
        'images'      => array(),
    );

    $template->assign('record',  $record);
    $template->assign('records', array());
    return;
}
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
if ($page <= 0) {
    $page = 1;
}

$condition = "`patient_id` = '$patientId' AND `is_active` = 1";

$rowsPages = $recordsDao->getNumItems('id', $condition, DEFAULT_ROWS_PER_PAGE);
$total = ($rowsPages && isset($rowsPages['rows'])) ? (int)$rowsPages['rows'] : 0;
$pages = ($rowsPages && isset($rowsPages['pages'])) ? (int)$rowsPages['pages'] : 1;

if ($pages <= 0) {
    $pages = 1;
}

if ($page > $pages) {
    $page = $pages;
}

$allRecs = $recordsDao->getObjects(
    $page,
    $condition,
    array('created_at' => 'DESC'),
    DEFAULT_ROWS_PER_PAGE
);
$recData = array();

if ($allRecs) {
    foreach ($allRecs as $r) {
        $docObj = $doctorsDao->getObject($r->getDoctorId());
        $rx     = $prescriptionsDao->getByMedicalRecord($r->getId());

        $diagRaw = $r->getDiagnosisNotes();
        $icdCode = '';
        if (preg_match('/\[ICD-10\]:\s*([^\n]+)/u', $diagRaw, $m)) {
            $icdCode = trim($m[1]);
        }
        $diagClean = preg_replace('/\n\[(?:ICD-10|Phan biet|Lam sang|Ghi chu)[^\n]*/u', '', $diagRaw);
        $diagClean = trim($diagClean);

        $recData[] = array(
            'id'              => $r->getId(),
            'date'            => $r->getCreatedAt(),
            'time'            => date('H:i', strtotime($r->getCreatedAt())),
            'doctor_name'     => $docObj ? $docObj->getFullName() : '-',
            'specialty'       => $docObj ? $docObj->getSpecialty() : '-',
            'diagnosis'       => $diagClean,
            'icd_code'        => $icdCode,
            'has_prescription' => $rx ? 1 : 0,
            'lab_count'       => 0,
            'image_count'     => 0,
        );
    }
}

$template->assign('record',  null);
$template->assign('records', $recData);

$pagerUrl = '/records?p=%d';

include_once ROOT_PATH . 'includes/functions.inc.php'; 
$template->assign( 'pager', LinkPager($pagerUrl, $pages, $page) );

$template->assign('total', $total);
$template->assign('page', $page);
$template->assign('limit', DEFAULT_ROWS_PER_PAGE);
$template->assign('pages', $pages);

