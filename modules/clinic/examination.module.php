<?php
/*************************************************************************
Examination
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

$templateFile = 'examination.tpl.html';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    return;
}
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo;
$clinicUserInfo->checkPermission('examination', 'view');

include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_appointments.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_queueentrys.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_prescriptionitems.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_drugs.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_diseases.class.php');

$doctorsDao = new ClinicDoctors();
$doctorInfo = $doctorsDao->getByUserId($clinicUserId);
if (!$doctorInfo) return;
$doctorId = (int)$doctorInfo->getId();


$patientsDao          = new ClinicPatients();
$appointmentsDao      = new ClinicAppointments();
$queueDao             = new ClinicQueueEntrys();
$recordsDao           = new ClinicMedicalRecords();
$prescriptionsDao     = new ClinicPrescriptions();
$prescriptionItemsDao = new ClinicPrescriptionItems();
$drugsDao             = new ClinicDrugs();

// ── Load view data ────────────────────────────────────────────────────────────
$patientId     = (int)(isset($_GET['patient_id']) ? $_GET['patient_id'] : 0);
$queueId       = (int)(isset($_GET['queue_id'])   ? $_GET['queue_id']   : 0);
$appointmentId = (int)(isset($_GET['appointment_id']) ? $_GET['appointment_id'] : 0);

$successMessage = '';
$errorMessage   = '';
if (!empty($_GET['notice'])) {
    $notice = (string)$_GET['notice'];
    if ($notice === 'success') {
        $successMessage = htmlspecialchars((string)($_GET['msg'] ?? $messages['clinic_examination_success_default']), ENT_QUOTES, 'UTF-8');
    } elseif ($notice === 'error') {
        $errorMessage = htmlspecialchars((string)($_GET['msg'] ?? $messages['clinic_examination_error_default']), ENT_QUOTES, 'UTF-8');
    } elseif ($notice === 'saved') {
        $successMessage = $messages['clinic_examination_saved'];
    }
}

if ($patientId > 0) {
    $patientObj = $patientsDao->getObject($patientId);
    if (!$patientObj) {
        $template->assign('patient', null);
        return;
    }

    // Resolve appointment from queue
    if ($queueId > 0) {
        $qe = $queueDao->getObject($queueId);
        if ($qe) $appointmentId = (int)$qe->getAppointmentId();
    }
    if (!$appointmentId) {
        $activeAppts = $appointmentsDao->getObjects(1,
            "patient_id = '$patientId' AND status IN ('" . CLINIC_APT_STATUS_WAITING_EXAM . "','" . CLINIC_APT_STATUS_IN_EXAM . "')",
            array('book_time' => 'DESC'), 1);
        if ($activeAppts) {
            $appointmentId = (int)$activeAppts[0]->getId();
            if (!$queueId) {
                $qeObjs = $queueDao->getObjects(1,
                    "appointment_id = '$appointmentId' AND is_active = 1",
                    array(), 1);
                if ($qeObjs) $queueId = (int)$qeObjs[0]->getId();
            }
        }
    }

    // Load existing record
    $existingRecord = null;
    if ($appointmentId > 0) {
        $existingRecord = $recordsDao->getByAppointment($appointmentId);
    }

    // Recent records (last 5, excluding current)
    $recentObjs = $recordsDao->getByPatient($patientId);
    $recsData   = array();
    if ($recentObjs) {
        $cnt = 0;
        foreach ($recentObjs as $r) {
            if ($cnt >= 5) break;
            if ($existingRecord && $r->getId() == $existingRecord->getId()) continue;
            $recsData[] = array(
                'id'       => $r->getId(),
                'diagnosis' => $r->getDiagnosisNotes(),
                'date'      => $r->getCreatedAt(),
                'doctor_name' => $messages['clinic_examination_doctor_fallback'],
            );
            $cnt++;
        }
    }

    $queueSymptoms = '';
    if ($appointmentId > 0) {
        $apptForSymptoms = $appointmentsDao->getObject($appointmentId);
        if ($apptForSymptoms) $queueSymptoms = (string)$apptForSymptoms->getSymptomsInitial();
    }

    $examData = array();
    if ($existingRecord) {
        $examData = array(
            'symptoms'          => $existingRecord->getSymptoms(),
            'diagnosis_primary' => $existingRecord->getDiagnosisNotes(),
        );
    }

    $template->assign('patient', array(
        'id'             => $patientObj->getId(),
        'full_name'       => $patientObj->getFullName(),
        'patient_code'    => 'BN-' . str_pad($patientObj->getId(), 4, '0', STR_PAD_LEFT),
        'birthday'        => $patientObj->getBirthDate(),
        'gender'          => $patientObj->getGender(),
        'bhyt_code'       => $patientObj->getBhytCode(),
        'drug_allergies'  => $patientObj->getDrugAllergies(),
        'medical_history' => $patientObj->getMedicalHistory(),
        'blood_type'      => '',
        'weight'          => '',
    ));
    $template->assign('exam',            $examData);
    $template->assign('queue_id',        $queueId);
    $template->assign('appointment_id',  $appointmentId);
    $template->assign('recent_records',  $recsData);
    $template->assign('queue_symptoms',  $queueSymptoms);
} else {
    $template->assign('patient', null);
}

$canEdit = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('examination', 'edit') === 1;
$template->assign('can_edit', $canEdit ? 1 : 0);

$template->assign('success_message', $successMessage);
$template->assign('error_message', $errorMessage);
