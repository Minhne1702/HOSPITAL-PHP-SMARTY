<?php

if (session_status() === PHP_SESSION_NONE) { session_start(); }

global $amessages;

include_once(ROOT_PATH.'includes/clinic_admin/functions.inc.php');
include_once(ROOT_PATH.'classes/dao/clinic_prescriptions.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_prescriptionitems.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_medicalrecords.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_drugs.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_inventoryitems.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_dispensinglogs.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_dispensingloginfo.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_appointments.class.php');

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole  = isset($_SESSION['clinic_role']) ? strtolower(trim((string)$_SESSION['clinic_role'])) : CLINIC_ROLE_GUEST;
if ($clinicUserId <= 0) {
    echo json_encode(['success' => false, 'field' => 'session', 'message' => $amessages['ajax_login_required']]);
    exit;
}

if ($currentRole !== CLINIC_ROLE_ADMIN && $currentRole !== CLINIC_ROLE_PHARMACIST) {
    echo json_encode(['success' => false, 'field' => 'role', 'message' => $amessages['access_denied'] ?? 'Access denied']);
    exit;
}

global $clinicUserInfo;
$clinicUserInfo->checkPermission('dispensing', 'view');

$prescriptionsDao = new ClinicPrescriptions();
$itemsDao = new ClinicPrescriptionItems();
$recordsDao = new ClinicMedicalRecords();
$patientsDao = new ClinicPatients();
$doctorsDao = new ClinicDoctors();
$drugsDao = new ClinicDrugs();
$inventoryDao = new ClinicInventoryItems();
$dispensingDao = new ClinicDispensingLogs();
$appointmentsDao = new ClinicAppointments();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || (string)($_POST['action'] ?? '') !== 'dispense') {
    echo json_encode(['success' => false, 'field' => 'action', 'message' => $amessages['ajax_invalid_request']]);
    exit;
}

$prescriptionId = (int)(isset($_POST['prescription_id']) ? $_POST['prescription_id'] : 0);
if ($prescriptionId <= 0) {
    echo json_encode(['success' => false, 'field' => 'prescription_id', 'message' => $amessages['ajax_dispensing_invalid_prescription']]);
    exit;
}

$rxObj = $prescriptionsDao->getObject($prescriptionId);
if (!$rxObj || (int)$rxObj->getIsActive() !== 1) {
    echo json_encode(['success' => false, 'field' => 'prescription_id', 'message' => $amessages['ajax_dispensing_invalid_prescription']]);
    exit;
}

$recordObj = $recordsDao->getObject((int)$rxObj->getMedicalRecordId());
$aptId = $recordObj ? (int)$recordObj->getAppointmentId() : 0;
if ($aptId > 0) {
    $aptObj = $appointmentsDao->getObject($aptId);
    if ($aptObj) {
        $aptStatus = (string)$aptObj->getStatus();
        if (!in_array($aptStatus, array(
            CLINIC_APT_STATUS_PENDING_DISPENSE,
            CLINIC_APT_STATUS_COMPLETED,
        ), true)) {
            echo json_encode(['success' => false, 'field' => 'prescription_id', 'message' => $amessages['ajax_dispensing_not_paid'] ?? 'Đơn thuốc chưa được thanh toán']);
            exit;
        }
    }
}

$rxStatus = clinicPharmacyNormalizePrescriptionStatus($rxObj->getStatus());
if ($rxStatus === CLINIC_RX_STATUS_DONE) {
    echo json_encode(['success' => false, 'field' => 'prescription_id', 'message' => $amessages['ajax_dispensing_already_dispensed']]);
    exit;
}

$itemObjects = $itemsDao->getObjects(1, "`prescription_id` = '$prescriptionId' AND `is_active` = 1", ['id' => 'ASC'], 200);
if (!$itemObjects || !is_array($itemObjects)) {
    echo json_encode(['success' => false, 'field' => 'prescription_id', 'message' => $amessages['ajax_dispensing_no_items']]);
    exit;
}

$today = date('Y-m-d');
$dispensePlan = [];
$outOfStock = [];

foreach ($itemObjects as $itemObj) {
    $itemId = (int)$itemObj->getId();
    $drugId = (int)$itemObj->getDrugId();
    $requiredQty = (int)$itemObj->getQuantity();
    if ($requiredQty <= 0) continue;

    if ($drugId <= 0) {
        echo json_encode(['success' => false, 'field' => 'drug_id', 'message' => $amessages['ajax_dispensing_unknown_drug']]);
        exit;
    }

    $cond = "`drug_id` = '$drugId' AND `is_active` = 1 AND `quantity` > 0";
    $cond .= " AND (`expiry_date` = '' OR `expiry_date` = '0000-00-00' OR `expiry_date` IS NULL OR `expiry_date` >= '$today')";
    $batches = $inventoryDao->getObjects(1, $cond, ['expiry_date' => 'ASC', 'import_date' => 'ASC', 'id' => 'ASC'], 1000);
    if (!$batches || !is_array($batches)) $batches = [];

    $totalStock = 0;
    foreach ($batches as $batchObj) {
        $totalStock += (int)$batchObj->getQuantity();
    }
    if ($totalStock < $requiredQty) {
        $drugObj = $drugsDao->getObject($drugId);
        $outOfStock[] = ($drugObj ? $drugObj->getDrugName() : ('Thuoc #' . $drugId));
        continue;
    }

    $remain = $requiredQty;
    foreach ($batches as $batchObj) {
        if ($remain <= 0) break;
        $batchQty = (int)$batchObj->getQuantity();
        if ($batchQty <= 0) continue;

        $useQty = ($batchQty >= $remain) ? $remain : $batchQty;
        $dispensePlan[] = [
            'item_id' => $itemId,
            'drug_id' => $drugId,
            'inventory_id' => (int)$batchObj->getId(),
            'use_qty' => $useQty,
        ];
        $remain -= $useQty;
    }
}

if (!empty($outOfStock)) {
    $drugList = implode(', ', $outOfStock);
    echo json_encode(['success' => false, 'field' => 'stock', 'message' => ($amessages['ajax_dispensing_out_of_stock'] ?? 'Thuốc hết hàng') . ': ' . $drugList]);
    exit;
}

if (empty($dispensePlan)) {
    echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['ajax_dispensing_no_drugs'] ?? 'Không có thuốc để phát']);
    exit;
}

$saved = 0;
$prescriptionsDao->update(['status' => CLINIC_RX_STATUS_DISPENSING], "id = '$prescriptionId'");
$dispensedAt = date('Y-m-d H:i:s');

global $db;
$useTransaction = isset($db) && $db && method_exists($db, 'query');
if ($useTransaction) {
    $db->query('START TRANSACTION');
}

try {
    foreach ($dispensePlan as $plan) {
        $invObj = $inventoryDao->getObject((int)$plan['inventory_id']);
        if (!$invObj) {
            throw new RuntimeException('Inventory batch not found');
        }
        $newQty = (int)$invObj->getQuantity() - (int)$plan['use_qty'];
        if ($newQty < 0) {
            throw new RuntimeException('Insufficient inventory');
        }

        $okInventory = $inventoryDao->update(['quantity' => $newQty], "id = '" . (int)$plan['inventory_id'] . "'");
        if (!$okInventory) {
            throw new RuntimeException('Failed to update inventory');
        }

        $logInfo = new ClinicDispensingLogInfo(
            (int)$plan['item_id'],
            (int)$plan['inventory_id'],
            (int)$plan['use_qty'],
            (int)$clinicUserId,
            $dispensedAt,
            1,
            (int)$clinicUserId,
            $dispensedAt
        );
        if (!$dispensingDao->addData($logInfo)) {
            throw new RuntimeException('Failed to log dispensing');
        }
    }
    $saved = 1;
    if ($useTransaction) {
        $db->query('COMMIT');
    }
} catch (Exception $e) {
    if ($useTransaction) {
        $db->query('ROLLBACK');
    }
    $saved = 0;
    error_log('[clinic-dispensing] ' . $e->getMessage());
}

if ($saved) {
    $prescriptionsDao->update(['status' => CLINIC_RX_STATUS_DONE], "id = '$prescriptionId'");

    $recordObj = $recordsDao->getObject((int)$rxObj->getMedicalRecordId());
    if ($recordObj && (int)$recordObj->getAppointmentId() > 0) {
        $appointmentId = (int)$recordObj->getAppointmentId();
        $appointmentObj = $appointmentsDao->getObject($appointmentId);
        if ($appointmentObj) {
            $apStatus = strtolower(trim((string)$appointmentObj->getStatus()));
            $doneStatuses = [CLINIC_APT_STATUS_COMPLETED, CLINIC_APT_STATUS_CANCELLED];
            if (!in_array($apStatus, $doneStatuses, true)) {
                $appointmentsDao->setStatus($appointmentId, CLINIC_APT_STATUS_COMPLETED);
            }
        }
    }

    $dispenseAuditData = [
        'plan_count' => count($dispensePlan),
        'dispensed_at' => $dispensedAt,
    ];
    clinicWriteAuditLog($clinicUserId, 'dispense', 'prescription', $prescriptionId, $dispenseAuditData);

    echo json_encode(['success' => true, 'message' => $amessages['ajax_dispensing_success']]);
    exit;
}

echo json_encode(['success' => false, 'field' => 'form', 'message' => $amessages['ajax_dispensing_save_error']]);
exit;