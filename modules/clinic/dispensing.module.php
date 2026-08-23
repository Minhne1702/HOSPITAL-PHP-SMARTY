<?php
/*************************************************************************
Dispensing
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd
Last updated: Mon May 18 2026
Coder:
**************************************************************************/

$templateFile = 'dispensing.tpl.html';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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

$clinicUserInfo->checkPermission('dispensing', 'view');

include_once ROOT_PATH . 'classes/dao/clinic_prescriptions.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_prescriptionitems.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_medicalrecords.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_drugs.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_inventoryitems.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_dispensinglogs.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_dispensingloginfo.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_appointments.class.php';

$prescriptionsDao = new ClinicPrescriptions();
$itemsDao         = new ClinicPrescriptionItems();
$recordsDao       = new ClinicMedicalRecords();
$patientsDao      = new ClinicPatients();
$doctorsDao       = new ClinicDoctors();
$drugsDao         = new ClinicDrugs();
$inventoryDao     = new ClinicInventoryItems();
$dispensingDao    = new ClinicDispensingLogs();
$appointmentsDao  = new ClinicAppointments();

$canDispense = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('dispensing', 'edit') === 1;
$template->assign('can_dispense_perm', $canDispense ? 1 : 0);

clinicPharmacyAssignCommonCounters($template, $clinicUserId);

/*
 * Status constants fallback.
 */
$rxStatusPending    = defined('CLINIC_RX_STATUS_PENDING') ? CLINIC_RX_STATUS_PENDING : 'pending';
$rxStatusNew        = defined('CLINIC_RX_STATUS_NEW') ? CLINIC_RX_STATUS_NEW : 'new';
$rxStatusCreated    = defined('CLINIC_RX_STATUS_CREATED') ? CLINIC_RX_STATUS_CREATED : 'created';
$rxStatusDispensing = defined('CLINIC_RX_STATUS_DISPENSING') ? CLINIC_RX_STATUS_DISPENSING : 'dispensing';
$rxStatusDone       = defined('CLINIC_RX_STATUS_DONE') ? CLINIC_RX_STATUS_DONE : 'done';

$aptStatusPendingDispense = defined('CLINIC_APT_STATUS_PENDING_DISPENSE') ? CLINIC_APT_STATUS_PENDING_DISPENSE : 'pending_dispense';
$aptStatusCompleted       = defined('CLINIC_APT_STATUS_COMPLETED') ? CLINIC_APT_STATUS_COMPLETED : 'completed';

$successMessage = '';
$errorMessage   = '';

if (isset($_GET['ok']) && (string)$_GET['ok'] === '1') {
    $successMessage = clinicDispensingMsg('clinic_dispensing_success', 'Đã phát thuốc thành công.');
}

if (isset($_GET['error']) && (string)$_GET['error'] !== '') {
    $errorCode = trim((string)$_GET['error']);

    $errorMap = array(
        'invalid_rx'   => clinicDispensingMsg('clinic_dispensing_error_invalid_rx', 'Đơn thuốc không hợp lệ.'),
        'no_items'     => clinicDispensingMsg('clinic_dispensing_error_no_items', 'Đơn thuốc chưa có thuốc.'),
        'missing_drug' => clinicDispensingMsg('clinic_dispensing_error_missing_drug', 'Có thuốc không hợp lệ trong đơn.'),
        'out_of_stock' => clinicDispensingMsg('clinic_dispensing_error_out_of_stock', 'Không đủ tồn kho để phát thuốc.'),
        'already_done' => clinicDispensingMsg('clinic_dispensing_error_already_done', 'Đơn thuốc này đã được phát.'),
        'save_fail'    => clinicDispensingMsg('clinic_dispensing_error_save_fail', 'Không lưu được thông tin phát thuốc.'),
    );

    $errorMessage = isset($errorMap[$errorCode])
        ? $errorMap[$errorCode]
        : clinicDispensingMsg('clinic_dispensing_error_generic', 'Có lỗi xảy ra. Vui lòng thử lại.');
}

/* ================================================================
 * POST - Xác nhận phát thuốc
 * ================================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'dispense') {
    $rxId = isset($_POST['prescription_id']) ? (int)$_POST['prescription_id'] : 0;

    if ($rxId <= 0) {
        header('Location: /dispensing?error=invalid_rx');
        exit;
    }

    $rxObj = $prescriptionsDao->getObject($rxId);

    if (!$rxObj || (int)$rxObj->getIsActive() !== 1) {
        header('Location: /dispensing?error=invalid_rx');
        exit;
    }

    $rxStatus = clinicPharmacyNormalizePrescriptionStatus($rxObj->getStatus());

    if ($rxStatus === $rxStatusDone) {
        header('Location: /dispensing?id=' . $rxId . '&error=already_done');
        exit;
    }

    $itemObjects = $itemsDao->getObjects(
        1,
        "`prescription_id` = '$rxId' AND `is_active` = 1",
        array('id' => 'ASC'),
        500
    );

    if (!$itemObjects || !is_array($itemObjects)) {
        header('Location: /dispensing?id=' . $rxId . '&error=no_items');
        exit;
    }

    $today = date('Y-m-d');

    /*
     * Check tồn kho trước.
     */
    foreach ($itemObjects as $itemObj) {
        $drugId  = (int)$itemObj->getDrugId();
        $needQty = (int)$itemObj->getQuantity();

        if ($drugId <= 0) {
            header('Location: /dispensing?id=' . $rxId . '&error=missing_drug');
            exit;
        }

        $stockCond = "`drug_id` = '$drugId' AND `is_active` = 1 AND `quantity` > 0";
        $stockCond .= " AND (`expiry_date` = '' OR `expiry_date` = '0000-00-00' OR `expiry_date` IS NULL OR `expiry_date` >= '$today')";

        $stockRows = $inventoryDao->query("SELECT IFNULL(SUM(quantity),0) AS qty FROM clinic_inventory_items WHERE $stockCond");
        $stockQty  = ($stockRows && isset($stockRows[0]['qty'])) ? (int)$stockRows[0]['qty'] : 0;

        if ($stockQty < $needQty) {
            header('Location: /dispensing?id=' . $rxId . '&error=out_of_stock');
            exit;
        }
    }

    /*
     * Trừ tồn kho theo FIFO: hạn dùng gần nhất trước.
     */
    foreach ($itemObjects as $itemObj) {
        $drugId  = (int)$itemObj->getDrugId();
        $needQty = (int)$itemObj->getQuantity();

        $stockCond = "`drug_id` = '$drugId' AND `is_active` = 1 AND `quantity` > 0";
        $stockCond .= " AND (`expiry_date` = '' OR `expiry_date` = '0000-00-00' OR `expiry_date` IS NULL OR `expiry_date` >= '$today')";

        $lotRows = $inventoryDao->query("
            SELECT id, quantity
            FROM clinic_inventory_items
            WHERE $stockCond
            ORDER BY
                CASE
                    WHEN expiry_date IS NULL OR expiry_date = '' OR expiry_date = '0000-00-00' THEN 1
                    ELSE 0
                END ASC,
                expiry_date ASC,
                id ASC
        ");

        if (!$lotRows || !is_array($lotRows)) {
            header('Location: /dispensing?id=' . $rxId . '&error=out_of_stock');
            exit;
        }

        foreach ($lotRows as $lot) {
            if ($needQty <= 0) {
                break;
            }

            $lotId  = isset($lot['id']) ? (int)$lot['id'] : 0;
            $lotQty = isset($lot['quantity']) ? (int)$lot['quantity'] : 0;

            if ($lotId <= 0 || $lotQty <= 0) {
                continue;
            }

            $deduct = ($lotQty >= $needQty) ? $needQty : $lotQty;
            $newQty = $lotQty - $deduct;

            $inventoryDao->_db->query("
                UPDATE clinic_inventory_items
                SET quantity = '$newQty',
                    updated_at = '" . date('Y-m-d H:i:s') . "'
                WHERE id = '$lotId'
            ");

            $needQty -= $deduct;
        }

        if ($needQty > 0) {
            header('Location: /dispensing?id=' . $rxId . '&error=out_of_stock');
            exit;
        }
    }

    /*
     * Cập nhật trạng thái đơn thuốc.
     */
    $updated = false;

    if (method_exists($prescriptionsDao, 'updateData')) {
        $updated = $prescriptionsDao->updateData(array(
            'status'     => $rxStatusDone,
            'updated_at' => date('Y-m-d H:i:s'),
        ), $rxId);
    } else {
        $prescriptionsDao->query("
            UPDATE clinic_prescriptions
            SET status = '$rxStatusDone',
                updated_at = '" . date('Y-m-d H:i:s') . "'
            WHERE id = '$rxId'
        ");
        $updated = true;
    }

    if (!$updated) {
        header('Location: /dispensing?id=' . $rxId . '&error=save_fail');
        exit;
    }

    /*
     * Nếu đơn thuốc gắn với lịch hẹn, cập nhật lịch hẹn hoàn thành.
     */
    $recordObj = $recordsDao->getObject((int)$rxObj->getMedicalRecordId());

    if ($recordObj && (int)$recordObj->getAppointmentId() > 0) {
        $aptId = (int)$recordObj->getAppointmentId();

        if (method_exists($appointmentsDao, 'updateData')) {
            $appointmentsDao->updateData(array(
                'status'     => $aptStatusCompleted,
                'updated_at' => date('Y-m-d H:i:s'),
            ), $aptId);
        } else {
            $appointmentsDao->query("
                UPDATE clinic_appointments
                SET status = '$aptStatusCompleted',
                    updated_at = '" . date('Y-m-d H:i:s') . "'
                WHERE id = '$aptId'
            ");
        }
    }

    header('Location: /dispensing?id=' . $rxId . '&ok=1');
    exit;
}

/* ================================================================
 * GET - Danh sách đơn thuốc chờ phát
 * ================================================================ */
$prescriptionId   = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$prescriptionView = null;

if ($prescriptionId <= 0) {
    $searchQ      = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
    $searchQLower = mb_strtolower($searchQ, 'UTF-8');

    $pendingStatuses = array(
        addslashes($rxStatusPending),
        addslashes($rxStatusNew),
        addslashes($rxStatusCreated),
        addslashes($rxStatusDispensing),
        'paid'
    );

    $pendingStatusSql = "'" . implode("','", $pendingStatuses) . "'";

    $pendingRxObjs = $prescriptionsDao->getObjects(
        1,
        "`is_active` = 1 AND LOWER(TRIM(`status`)) IN ($pendingStatusSql)",
        array('created_at' => 'DESC', 'id' => 'DESC'),
        500
    );

    $pendingList = array();

    if ($pendingRxObjs && is_array($pendingRxObjs)) {
        foreach ($pendingRxObjs as $rxObj) {
            $rxId = (int)$rxObj->getId();

            $recObj = $recordsDao->getObject((int)$rxObj->getMedicalRecordId());

            $patObj = ($recObj && (int)$recObj->getPatientId() > 0)
                ? $patientsDao->getObject((int)$recObj->getPatientId())
                : null;

            $docObj = ((int)$rxObj->getDoctorId() > 0)
                ? $doctorsDao->getObject((int)$rxObj->getDoctorId())
                : null;

            $aptStatus = '';
            $aptId     = $recObj ? (int)$recObj->getAppointmentId() : 0;
            $isPaid    = false;

            if ($aptId > 0) {
                $aptObj = $appointmentsDao->getObject($aptId);

                if ($aptObj) {
                    $aptStatus = (string)$aptObj->getStatus();
                    $isPaid = in_array($aptStatus, array(
                        $aptStatusPendingDispense,
                        $aptStatusCompleted,
                    ), true);
                }
            }

            $patName = $patObj ? (string)$patObj->getFullName() : clinicDispensingMsg('clinic_dispensing_patient', 'Bệnh nhân');
            $patCode = $patObj ? ('BN-' . str_pad((string)$patObj->getId(), 4, '0', STR_PAD_LEFT)) : '';
            $docName = $docObj ? (string)$docObj->getFullName() : '-';

            $rxCode = clinicDispensingRxCode($rxId);

            if ($searchQ !== '') {
                $blob = $rxCode . ' ' . $patName . ' ' . $patCode . ' ' . $docName;
                $blobLower = mb_strtolower($blob, 'UTF-8');

                if (mb_strpos($blobLower, $searchQLower, 0, 'UTF-8') === false) {
                    continue;
                }
            }

            if (!$isPaid) {
                continue;
            }

            $cntRow = $itemsDao->query("
                SELECT COUNT(*) AS cnt
                FROM clinic_prescription_items
                WHERE `prescription_id` = '$rxId'
                  AND `is_active` = 1
            ");

            $drugCount = ($cntRow && isset($cntRow[0]['cnt'])) ? (int)$cntRow[0]['cnt'] : 0;

            $pendingList[] = array(
                '_id'          => $rxId,
                'id'           => $rxId,
                'code'         => $rxCode,
                'patient_name' => $patName,
                'patient_code' => $patCode,
                'doctor_name'  => $docName,
                'drug_count'   => $drugCount,
                'created_at'   => (string)$rxObj->getCreatedAt(),
                'apt_status'   => $aptStatus,
                'is_paid'      => $isPaid ? 1 : 0,
                'status'       => clinicPharmacyNormalizePrescriptionStatus($rxObj->getStatus()),
            );
        }
    }

    usort($pendingList, function ($a, $b) {
        if ($a['is_paid'] !== $b['is_paid']) {
            return $b['is_paid'] - $a['is_paid'];
        }

        return strcmp($b['created_at'], $a['created_at']);
    });

    $template->assign('pending_list', $pendingList);
    $template->assign('search_q', $searchQ);
    $template->assign('success_message', $successMessage);
    $template->assign('error_message', $errorMessage);
    $template->assign('prescription', null);

    return;
}

/* ================================================================
 * GET - Chi tiết đơn thuốc
 * ================================================================ */
if ($prescriptionId > 0) {
    $rxObj = $prescriptionsDao->getObject($prescriptionId);

    if ($rxObj && (int)$rxObj->getIsActive() === 1) {
        $recordObj = $recordsDao->getObject((int)$rxObj->getMedicalRecordId());

        $patientObj = ($recordObj && (int)$recordObj->getPatientId() > 0)
            ? $patientsDao->getObject((int)$recordObj->getPatientId())
            : null;

        $doctorObj = ((int)$rxObj->getDoctorId() > 0)
            ? $doctorsDao->getObject((int)$rxObj->getDoctorId())
            : null;

        $itemObjects = $itemsDao->getObjects(
            1,
            "`prescription_id` = '$prescriptionId' AND `is_active` = 1",
            array('id' => 'ASC'),
            500
        );

        if (!$itemObjects || !is_array($itemObjects)) {
            $itemObjects = array();
        }

        $drugRows = array();
        $today = date('Y-m-d');

        foreach ($itemObjects as $itemObj) {
            $drugId  = (int)$itemObj->getDrugId();
            $drugObj = $drugId > 0 ? $drugsDao->getObject($drugId) : null;
            $stockQty = 0;

            if ($drugId > 0) {
                $stockCond = "`drug_id` = '$drugId' AND `is_active` = 1 AND `quantity` > 0";
                $stockCond .= " AND (`expiry_date` = '' OR `expiry_date` = '0000-00-00' OR `expiry_date` IS NULL OR `expiry_date` >= '$today')";

                $stockRows = $inventoryDao->query("
                    SELECT IFNULL(SUM(quantity),0) AS qty
                    FROM clinic_inventory_items
                    WHERE $stockCond
                ");

                $stockQty = ($stockRows && isset($stockRows[0]['qty'])) ? (int)$stockRows[0]['qty'] : 0;
            }

            $drugRows[] = array(
                'name'              => $drugObj ? (string)$drugObj->getDrugName() : (clinicDispensingMsg('clinic_dispensing_drug_prefix', 'Thuốc #') . $drugId),
                'active_ingredient' => $drugObj ? (string)$drugObj->getStrength() : '',
                'concentration'     => $drugObj ? (string)$drugObj->getStrength() : '',
                'qty'               => (int)$itemObj->getQuantity(),
                'unit'              => $drugObj ? (string)$drugObj->getUnit() : clinicDispensingMsg('clinic_dispensing_unit_default', 'viên'),
                'dosage'            => (string)$itemObj->getDosageInstruction(),
                'instruction'       => (string)$itemObj->getDosageInstruction(),
                'stock_qty'         => $stockQty,
            );
        }

        $patientId = $patientObj ? (int)$patientObj->getId() : 0;

        $prescriptionView = array(
            '_id'                    => $prescriptionId,
            'id'                     => $prescriptionId,
            'code'                   => clinicDispensingRxCode($prescriptionId),
            'status'                 => clinicPharmacyNormalizePrescriptionStatus($rxObj->getStatus()),
            'created_at'             => (string)$rxObj->getCreatedAt(),
            'doctor_name'            => $doctorObj ? (string)$doctorObj->getFullName() : clinicDispensingMsg('clinic_dispensing_doctor', 'Bác sĩ'),
            'patient_name'           => $patientObj ? (string)$patientObj->getFullName() : clinicDispensingMsg('clinic_dispensing_patient', 'Bệnh nhân'),
            'patient_code'           => $patientId > 0 ? ('BN-' . str_pad((string)$patientId, 4, '0', STR_PAD_LEFT)) : '',
            'patient_drug_allergies' => $patientObj ? (string)$patientObj->getDrugAllergies() : '',
            'diagnosis'              => $recordObj ? (string)$recordObj->getDiagnosisNotes() : '',
            'prescription_note'      => (string)$rxObj->getNotes(),
            'drugs'                  => $drugRows,
        );
    }
}

$template->assign('pending_list', array());
$template->assign('search_q', isset($_GET['q']) ? (string)$_GET['q'] : '');
$template->assign('success_message', $successMessage);
$template->assign('error_message', $errorMessage);
$template->assign('prescription', $prescriptionView);