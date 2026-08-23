<?php
/*************************************************************************
Prescriptions
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon May 18 2026
Coder:
**************************************************************************/

$templateFile = 'prescriptions.tpl.html';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
 * Include helper sớm vì cả patient/pharmacist/doctor đều có thể dùng
 * clinicPharmacyNormalizePrescriptionStatus().
 */
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole  = isset($_SESSION['clinic_role']) ? strtolower(trim((string)$_SESSION['clinic_role'])) : CLINIC_ROLE_GUEST;

/*
 * Assign mặc định để template không bị warning/trắng khi dữ liệu rỗng.
 */
$template->assign('current_user_role', $currentRole);

$canDispense = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('dispensing', 'edit') === 1;
$template->assign('can_dispense_perm', $canDispense ? 1 : 0);
$template->assign('prescriptions', array());
$template->assign('prescription', null);
$template->assign('filter', array(
    'q'         => '',
    'date'      => '',
    'date_from' => '',
    'date_to'   => '',
    'status'    => '',
));
$template->assign('count', array(
    'all' => 0,
    CLINIC_RX_STATUS_PENDING    => 0,
    CLINIC_RX_STATUS_DISPENSING => 0,
    CLINIC_RX_STATUS_DONE       => 0,
));

if ($clinicUserId <= 0) {
    return;
}
/*
 * Patient được xem đơn của chính mình.
 * Các role còn lại cần quyền prescriptions/view.
 */
global $clinicUserInfo;

if ($currentRole !== CLINIC_ROLE_PATIENT) {
    if (!$clinicUserInfo) {
        header('Location: /login');
        exit;
    }

    $clinicUserInfo->checkPermission('prescriptions', 'view');
}

/* ================================================================
 * PATIENT - My prescriptions
 * ================================================================ */
if ($currentRole === CLINIC_ROLE_PATIENT) {
    include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_prescriptionitems.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_drugs.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_appointments.class.php';

    $patientsDao      = new ClinicPatients();
    $recordsDao       = new ClinicMedicalRecords();
    $prescriptionsDao = new ClinicPrescriptions();
    $itemsDao         = new ClinicPrescriptionItems();
    $doctorsDao       = new ClinicDoctors();
    $drugsDao         = new ClinicDrugs();
    $appointmentsDao  = new ClinicAppointments();

    $patientInfo = $patientsDao->getObject($clinicUserId, 'user_id');

    if (!$patientInfo) {
        return;
    }

    $patientId = (int)$patientInfo->getId();

    $detailId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $recordId = isset($_GET['record_id']) ? (int)$_GET['record_id'] : 0;

    if ($detailId <= 0 && $recordId > 0) {
        $rxFromRecord = $prescriptionsDao->getByMedicalRecord($recordId);

        if ($rxFromRecord) {
            $detailId = (int)$rxFromRecord->getId();
        }
    }

    /*
     * Xem chi tiết đơn thuốc.
     */
    if ($detailId > 0) {
        $rxObj = $prescriptionsDao->getObject($detailId);

        if ($rxObj) {
            $recordObj = $recordsDao->getObject((int)$rxObj->getMedicalRecordId());

            if (!$recordObj || (int)$recordObj->getPatientId() !== $patientId) {
                $rxObj = null;
            }
        }

        if ($rxObj) {
            $recordObj = $recordsDao->getObject((int)$rxObj->getMedicalRecordId());
            $doctorObj = $doctorsDao->getObject((int)$rxObj->getDoctorId());

            $aptObj = ($recordObj && (int)$recordObj->getAppointmentId() > 0)
                ? $appointmentsDao->getObject((int)$recordObj->getAppointmentId())
                : null;

            $drugRows = array();

            $itemObjects = $itemsDao->getObjects(
                1,
                "`prescription_id` = '$detailId' AND `is_active` = 1",
                array(),
                500
            );

            if ($itemObjects && is_array($itemObjects)) {
                foreach ($itemObjects as $itemObj) {
                    $drugId  = (int)$itemObj->getDrugId();
                    $drugObj = $drugId > 0 ? $drugsDao->getObject($drugId) : null;

                    $instruction = (string)$itemObj->getDosageInstruction();

                    $drugRows[] = array(
                        'name'              => $drugObj ? (string)$drugObj->getDrugName() : ('Thuốc #' . $drugId),
                        'active_ingredient' => $drugObj ? (string)$drugObj->getStrength() : '',
                        'concentration'     => $drugObj ? (string)$drugObj->getStrength() : '',
                        'qty'               => (int)$itemObj->getQuantity(),
                        'unit'              => $drugObj ? (string)$drugObj->getUnit() : 'viên',
                        'dosage'            => $instruction,
                        'days'              => '',
                        'instruction'       => $instruction,
                    );
                }
            }

            $rxNorm = clinicPrescriptionNormalizeStatusSafe($rxObj->getStatus());

            $template->assign('prescription', array(
                'id'                => (int)$rxObj->getId(),
                'code'              => clinicPrescriptionCode($rxObj->getId()),
                'date'              => (string)$rxObj->getCreatedAt(),
                'doctor_name'       => $doctorObj ? (string)$doctorObj->getFullName() : '-',
                'specialty'         => $doctorObj ? (string)$doctorObj->getSpecialty() : '-',
                'diagnosis'         => $recordObj ? (string)$recordObj->getDiagnosisNotes() : '',
                'status'            => (string)$rxObj->getStatus(),
                'status_norm'       => $rxNorm,
                'dispensed'         => ($rxNorm === CLINIC_RX_STATUS_DONE),
                'notes'             => (string)$rxObj->getNotes(),
                'prescription_note' => (string)$rxObj->getNotes(),
                'drugs'             => $drugRows,
                'apt_code'          => $aptObj ? (string)$aptObj->getBookingCode() : '',
                'patient_name'      => $patientInfo ? (string)$patientInfo->getFullName() : '',
                'patient_gender'    => $patientInfo ? (string)$patientInfo->getGender() : '',
                'patient_birthday'  => $patientInfo ? (string)$patientInfo->getBirthDate() : '',
                'followup_days'     => '',
                'followup_date'     => '',
            ));

            $template->assign('prescriptions', array());
            return;
        }
    }

    /*
     * Danh sách đơn thuốc của bệnh nhân.
     */
    $filterQ      = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
    $filterDate   = isset($_GET['date']) ? trim((string)$_GET['date']) : '';
    $filterStatus = isset($_GET['status']) ? strtolower(trim((string)$_GET['status'])) : '';

    if ($filterStatus === 'all') {
        $filterStatus = '';
    }

    $allowedStatus = array(
        '',
        CLINIC_RX_STATUS_PENDING,
        CLINIC_RX_STATUS_DISPENSING,
        CLINIC_RX_STATUS_DONE,
    );

    if (!in_array($filterStatus, $allowedStatus, true)) {
        $filterStatus = '';
    }

    $rows = array();

    $recordObjects = $recordsDao->getByPatient($patientId);

    if ($recordObjects && is_array($recordObjects)) {
        foreach ($recordObjects as $recordObj) {
            $rxObj = $prescriptionsDao->getByMedicalRecord((int)$recordObj->getId());

            if (!$rxObj) {
                continue;
            }

            $rxId      = (int)$rxObj->getId();
            $rxNorm    = clinicPrescriptionNormalizeStatusSafe($rxObj->getStatus());
            $doctorObj = $doctorsDao->getObject((int)$recordObj->getDoctorId());

            $createdAt = (string)$rxObj->getCreatedAt();
            $rxDate    = substr($createdAt, 0, 10);

            if ($filterDate !== '' && $rxDate !== $filterDate) {
                continue;
            }

            if ($filterStatus !== '' && $rxNorm !== $filterStatus) {
                continue;
            }

            $rxCode     = clinicPrescriptionCode($rxId);
            $doctorName = $doctorObj ? (string)$doctorObj->getFullName() : '-';
            $diagnosis  = (string)$recordObj->getDiagnosisNotes();

            $searchText = $rxCode . ' ' . $doctorName . ' ' . $diagnosis;

            if (!clinicPrescriptionContainsKeyword($searchText, $filterQ)) {
                continue;
            }

            $rows[] = array(
                'id'          => $rxId,
                'code'        => $rxCode,
                'date'        => $createdAt,
                'doctor_name' => $doctorName,
                'specialty'   => $doctorObj ? (string)$doctorObj->getSpecialty() : '-',
                'diagnosis'   => $diagnosis,
                'drug_count'  => (int)$itemsDao->countItems('id', "`prescription_id` = '$rxId' AND `is_active` = 1"),
                'status'      => (string)$rxObj->getStatus(),
                'status_norm' => $rxNorm,
                'dispensed'   => ($rxNorm === CLINIC_RX_STATUS_DONE),
            );
        }
    }

    $counter = array(
        'all' => count($rows),
        CLINIC_RX_STATUS_PENDING    => 0,
        CLINIC_RX_STATUS_DISPENSING => 0,
        CLINIC_RX_STATUS_DONE       => 0,
    );

    foreach ($rows as $row) {
        if (isset($counter[$row['status_norm']])) {
            $counter[$row['status_norm']]++;
        }
    }

    $page = isset($_GET['p']) ? (int)$_GET['p'] : 1;

    if ($page <= 0) {
        $page = 1;
    }

    $total = count($rows);
    $pages = (int)ceil($total / DEFAULT_ROWS_PER_PAGE);

    if ($pages <= 0) {
        $pages = 1;
    }

    if ($page > $pages) {
        $page = $pages;
    }

    $rows = array_slice(
        $rows,
        ($page - 1) * DEFAULT_ROWS_PER_PAGE,
        DEFAULT_ROWS_PER_PAGE
    );

    $pagerParams = array();

    if (!empty($filterQ)) {
        $pagerParams['q'] = $filterQ;
    }

    if (!empty($filterDate)) {
        $pagerParams['date'] = $filterDate;
    }

    if (!empty($filterDateFrom)) {
        $pagerParams['date_from'] = $filterDateFrom;
    }

    if (!empty($filterDateTo)) {
        $pagerParams['date_to'] = $filterDateTo;
    }

    if (!empty($filterStatus)) {
        $pagerParams['status'] = $filterStatus;
    }

    $url = '/prescriptions?p=%d';

    if (!empty($pagerParams)) {
        $url = '/prescriptions?' . http_build_query($pagerParams) . '&p=%d';
    }

    $pagerUrl = $url;

    include_once ROOT_PATH . 'includes/functions.inc.php'; 
$template->assign( 'pager', LinkPager($pagerUrl, $pages, $page) );

    $template->assign('total', $total);
    $template->assign('page', $page);
    $template->assign('pages', $pages);
    $template->assign('prescriptions', $rows);
    $template->assign('prescription', null);
    $template->assign('filter', array(
        'q'      => $filterQ,
        'date'   => $filterDate,
        'status' => $filterStatus,
    ));
    $template->assign('count', $counter);

    return;
}

/* ================================================================
 * PHARMACIST - Incoming prescriptions
 * Filter HTML cần dùng:
 * - q
 * - date
 * - status
 * ================================================================ */
if ($currentRole === CLINIC_ROLE_PHARMACIST) {
    include_once ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_prescriptionitems.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_appointments.class.php';

    $prescriptionsDao = new ClinicPrescriptions();
    $itemsDao         = new ClinicPrescriptionItems();
    $recordsDao       = new ClinicMedicalRecords();
    $patientsDao      = new ClinicPatients();
    $doctorsDao       = new ClinicDoctors();
    $appointmentsDao  = new ClinicAppointments();

    if (function_exists('clinicPharmacyAssignCommonCounters')) {
        clinicPharmacyAssignCommonCounters($template, $clinicUserId);
    }

    $filterQ      = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
    $filterDate   = isset($_GET['date']) ? trim((string)$_GET['date']) : '';
    $filterStatus = isset($_GET['status']) ? strtolower(trim((string)$_GET['status'])) : '';

    if ($filterStatus === 'all') {
        $filterStatus = '';
    }

    $allowedStatus = array(
        '',
        CLINIC_RX_STATUS_PENDING,
        CLINIC_RX_STATUS_DISPENSING,
        CLINIC_RX_STATUS_DONE,
    );

    if (!in_array($filterStatus, $allowedStatus, true)) {
        $filterStatus = '';
    }

    $condition = "`is_active` = 1";

    if ($filterDate !== '') {
        $dateSafe = addslashes($filterDate);
        $condition .= " AND DATE(`created_at`) = '$dateSafe'";
    }

    $rxObjects = $prescriptionsDao->getObjects(
        1,
        $condition,
        array('created_at' => 'DESC', 'id' => 'DESC'),
        6000
    );

    if (!$rxObjects || !is_array($rxObjects)) {
        $rxObjects = array();
    }

    $paidAppointmentIds = array();

    $rowsAll = array();

    $counter = array(
        'all' => 0,
        CLINIC_RX_STATUS_PENDING    => 0,
        CLINIC_RX_STATUS_DISPENSING => 0,
        CLINIC_RX_STATUS_DONE       => 0,
    );

    foreach ($rxObjects as $rxObj) {
        $rxId = (int)$rxObj->getId();

        if ($rxId <= 0) {
            continue;
        }

        $status = clinicPrescriptionNormalizeStatusSafe($rxObj->getStatus());

        $recordObj = $recordsDao->getObject((int)$rxObj->getMedicalRecordId());

        $patientObj = ($recordObj && (int)$recordObj->getPatientId() > 0)
            ? $patientsDao->getObject((int)$recordObj->getPatientId())
            : null;

        $doctorObj = ((int)$rxObj->getDoctorId() > 0)
            ? $doctorsDao->getObject((int)$rxObj->getDoctorId())
            : null;

        $aptId = $recordObj ? (int)$recordObj->getAppointmentId() : 0;
        $isPaid = false;

        if ($aptId > 0) {
            if (isset($paidAppointmentIds[$aptId])) {
                $isPaid = $paidAppointmentIds[$aptId];
            } else {
                $aptObj = $appointmentsDao->getObject($aptId);
                if ($aptObj) {
                    $aptStatus = (string)$aptObj->getStatus();
                    $isPaid = in_array($aptStatus, array(
                        CLINIC_APT_STATUS_PENDING_DISPENSE,
                        CLINIC_APT_STATUS_COMPLETED,
                    ), true);
                }
                $paidAppointmentIds[$aptId] = $isPaid;
            }
        }

        if (!$isPaid) {
            continue;
        }

        $patientId   = $patientObj ? (int)$patientObj->getId() : 0;
        $patientName = $patientObj ? trim((string)$patientObj->getFullName()) : 'Bệnh nhân';
        $patientCode = $patientId > 0 ? ('BN-' . str_pad((string)$patientId, 4, '0', STR_PAD_LEFT)) : '';

        $doctorName = $doctorObj ? trim((string)$doctorObj->getFullName()) : 'Bác sĩ';
        $rxCode     = clinicPrescriptionCode($rxId);
        $diagnosis  = $recordObj ? trim((string)$recordObj->getDiagnosisNotes()) : '';
        $createdAt  = (string)$rxObj->getCreatedAt();

        $drugCount = (int)$itemsDao->countItems(
            'id',
            "`prescription_id` = '$rxId' AND `is_active` = 1"
        );

        $searchText = $rxCode . ' ' . $patientName . ' ' . $patientCode . ' ' . $doctorName . ' ' . $diagnosis;

        if (!clinicPrescriptionContainsKeyword($searchText, $filterQ)) {
            continue;
        }

        $row = array(
            'id'           => $rxId,
            'code'         => $rxCode,
            'patient_name' => $patientName,
            'patient_code' => $patientCode,
            'doctor_name'  => $doctorName,
            'diagnosis'    => $diagnosis,
            'created_at'   => $createdAt,
            'date'         => $createdAt,
            'status'       => $status,
            'drug_count'   => $drugCount,
        );

        $rowsAll[] = $row;

        $counter['all']++;

        if (isset($counter[$status])) {
            $counter[$status]++;
        }
    }

    $rows = array();

    foreach ($rowsAll as $row) {
        if ($filterStatus !== '' && $row['status'] !== $filterStatus) {
            continue;
        }

        $rows[] = $row;
    }

    $template->assign('prescriptions', $rows);
    $template->assign('prescription', null);
    $template->assign('count', $counter);
    $template->assign('filter', array(
        'q'      => $filterQ,
        'date'   => $filterDate,
        'status' => $filterStatus,
    ));

    return;
}

/* ================================================================
 * DOCTOR - Prescriptions created by current doctor
 * Filter HTML cần dùng:
 * - q
 * - date_from
 * - date_to
 * ================================================================ */
if ($currentRole === CLINIC_ROLE_DOCTOR) {
    include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_prescriptionitems.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php';
    include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';

    $doctorsDao = new ClinicDoctors();

    if (method_exists($doctorsDao, 'getByUserId')) {
        $doctorInfo = $doctorsDao->getByUserId($clinicUserId);
    } else {
        $doctorObjects = $doctorsDao->getObjects(
            1,
            "`user_id` = '$clinicUserId' AND `is_active` = 1",
            array(),
            1
        );

        $doctorInfo = ($doctorObjects && isset($doctorObjects[0])) ? $doctorObjects[0] : null;
    }

    if (!$doctorInfo) {
        return;
    }

    $doctorId = (int)$doctorInfo->getId();

    $prescriptionsDao = new ClinicPrescriptions();
    $itemsDao         = new ClinicPrescriptionItems();
    $recordsDao       = new ClinicMedicalRecords();
    $patientsDao      = new ClinicPatients();

    $filterQ        = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
    $filterDateFrom = isset($_GET['date_from']) ? trim((string)$_GET['date_from']) : '';
    $filterDateTo   = isset($_GET['date_to']) ? trim((string)$_GET['date_to']) : '';
    $filterStatus   = isset($_GET['status']) ? strtolower(trim((string)$_GET['status'])) : '';

    if ($filterStatus === 'all') {
        $filterStatus = '';
    }

    $allowedStatus = array(
        '',
        CLINIC_RX_STATUS_PENDING,
        CLINIC_RX_STATUS_DISPENSING,
        CLINIC_RX_STATUS_DONE,
    );

    if (!in_array($filterStatus, $allowedStatus, true)) {
        $filterStatus = '';
    }

    $condition = "`doctor_id` = '$doctorId' AND `is_active` = 1";

    if ($filterDateFrom !== '') {
        $condition .= " AND DATE(`created_at`) >= '" . addslashes($filterDateFrom) . "'";
    }

    if ($filterDateTo !== '') {
        $condition .= " AND DATE(`created_at`) <= '" . addslashes($filterDateTo) . "'";
    }

    $rxObjects = $prescriptionsDao->getObjects(
        1,
        $condition,
        array('created_at' => 'DESC', 'id' => 'DESC'),
        4000
    );

    if (!$rxObjects || !is_array($rxObjects)) {
        $rxObjects = array();
    }

    $rowsAll = array();

    $counter = array(
        'all' => 0,
        CLINIC_RX_STATUS_PENDING    => 0,
        CLINIC_RX_STATUS_DISPENSING => 0,
        CLINIC_RX_STATUS_DONE       => 0,
    );

    foreach ($rxObjects as $rxObj) {
        $recordObj = $recordsDao->getObject((int)$rxObj->getMedicalRecordId());

        $patientObj = ($recordObj && (int)$recordObj->getPatientId() > 0)
            ? $patientsDao->getObject((int)$recordObj->getPatientId())
            : null;

        $patientName = $patientObj ? (string)$patientObj->getFullName() : 'Bệnh nhân';
        $diagnosis   = $recordObj ? (string)$recordObj->getDiagnosisNotes() : '';

        $rxId      = (int)$rxObj->getId();
        $rxCode    = clinicPrescriptionCode($rxId);
        $status    = clinicPrescriptionNormalizeStatusSafe($rxObj->getStatus());
        $createdAt = (string)$rxObj->getCreatedAt();

        $searchText = $rxCode . ' ' . $patientName . ' ' . $diagnosis . ' ' . (string)$rxObj->getNotes();

        if (!clinicPrescriptionContainsKeyword($searchText, $filterQ)) {
            continue;
        }

        $row = array(
            'id'           => $rxId,
            'code'         => $rxCode,
            'patient_name' => $patientName,
            'patient_id'   => $patientObj ? (int)$patientObj->getId() : 0,
            'diagnosis'    => $diagnosis,
            'date'         => $createdAt,
            'created_at'   => $createdAt,
            'drug_count'   => (int)$itemsDao->countItems('id', "`prescription_id` = '$rxId' AND `is_active` = 1"),
            'status'       => $status,
            'raw_status'   => (string)$rxObj->getStatus(),
            'notes'        => (string)$rxObj->getNotes(),
        );

        $rowsAll[] = $row;

        $counter['all']++;

        if (isset($counter[$status])) {
            $counter[$status]++;
        }
    }

    $rows = array();

    foreach ($rowsAll as $row) {
        if ($filterStatus !== '' && $row['status'] !== $filterStatus) {
            continue;
        }

        $rows[] = $row;
    }
    $page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
    if ($page <= 0) {
        $page = 1;
    }

    $total = count($rows);
    $pages = (int)ceil($total / DEFAULT_ROWS_PER_PAGE);
    if ($pages <= 0) {
        $pages = 1;
    }

    if ($page > $pages) {
        $page = $pages;
    }

    $rows = array_slice(
        $rows,
        ($page - 1) * DEFAULT_ROWS_PER_PAGE,
        DEFAULT_ROWS_PER_PAGE
    );

    $pagerParams = array();

    if ($filterQ !== '') {
        $pagerParams['q'] = $filterQ;
    }

    if ($filterDateFrom !== '') {
        $pagerParams['date_from'] = $filterDateFrom;
    }

    if ($filterDateTo !== '') {
        $pagerParams['date_to'] = $filterDateTo;
    }

    if ($filterStatus !== '') {
        $pagerParams['status'] = $filterStatus;
    }

    $pagerUrl = '/prescriptions?';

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
    $template->assign('prescriptions', $rows);
    $template->assign('prescription', null);
    $template->assign('count', $counter);
    $template->assign('filter', array(
        'q'         => $filterQ,
        'date_from' => $filterDateFrom,
        'date_to'   => $filterDateTo,
        'status'    => $filterStatus,
    ));

    return;
}
