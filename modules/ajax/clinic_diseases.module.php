<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once(ROOT_PATH.'includes/clinic_admin/functions.inc.php');
include_once(ROOT_PATH.'classes/dao/clinic_diseases.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_diseasecategorys.class.php');

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    echo json_encode(['success' => false, 'message' => $amessages['ajax_login_required']]);
    exit;
}

$_roleD = isset($_SESSION['clinic_role']) ? strtolower((string)$_SESSION['clinic_role']) : 'guest';
if ($_roleD !== 'admin') {
    echo json_encode(['success' => false, 'message' => $amessages['ajax_no_permission']]);
    exit;
}

global $clinicUserInfo;
$clinicUserInfo->checkPermission('diseases', 'view');

$diseasesDao  = new ClinicDiseases();
$categorysDao = new ClinicDiseaseCategorys();

// ── add_drug_map ─────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_drug_map'])) {
    $diseaseId = (int)($_POST['disease_id'] ?? 0);
    $drugId    = (int)($_POST['drug_id']    ?? 0);
    $priority  = max(0, min(9, (int)($_POST['priority'] ?? 5)));

    if ($diseaseId <= 0) {
        echo json_encode(['success' => false, 'field' => 'disease_id', 'message' => $amessages['clinic_ajax_diseases_invalid_id']]);
        exit;
    }

    $dObj = $diseasesDao->getObject($diseaseId);
    if (!$dObj) {
        echo json_encode(['success' => false, 'field' => 'disease_id', 'message' => $amessages['clinic_ajax_diseases_not_found']]);
        exit;
    }

    include_once(ROOT_PATH.'classes/dao/clinic_maplayer3s.class.php');
    include_once(ROOT_PATH.'classes/dao/clinic_drugs.class.php');

    $map3Dao  = new ClinicMapLayer3s();
    $drugsDao = new ClinicDrugs();

    if ($drugId <= 0) {
        echo json_encode(['success' => false, 'field' => 'drug_id', 'message' => $amessages['clinic_ajax_diseases_select_drug']]);
        exit;
    }

    $existing = $map3Dao->getObjects(1,
        "`disease_id` = '$diseaseId' AND `drug_id` = '$drugId' AND `is_active` = 1", [], 1);
    if ($existing) {
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_diseases_drug_already_mapped']]);
        exit;
    }

    include_once(ROOT_PATH.'classes/dao/clinic_maplayer3info.class.php');
    $map3Dao->addData(new ClinicMapLayer3Info(
        $diseaseId, $drugId, $priority, 1, $clinicUserId, date('Y-m-d H:i:s')
    ));
    $mapAddAudit = ['drug_id' => $drugId, 'priority' => $priority];
    clinicWriteAuditLog($clinicUserId, 'create', 'map_layer3', $diseaseId, $mapAddAudit);

    echo json_encode(['success' => true, 'message' => $amessages['clinic_ajax_diseases_map_added'], 'redirect' => '/diseases?action=mapping&id=' . $diseaseId . '&notice=map-add']);
    exit;
}

// ── delete_map ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_map'])) {
    $mapId     = (int)$_POST['delete_map'];
    $diseaseId = (int)($_POST['disease_id'] ?? 0);

    if ($mapId <= 0 || $diseaseId <= 0) {
        echo json_encode(['success' => false, 'message' => $amessages['clinic_ajax_diseases_invalid_data']]);
        exit;
    }

    include_once(ROOT_PATH.'classes/dao/clinic_maplayer3s.class.php');
    $map3Dao = new ClinicMapLayer3s();
    $map3Dao->update(['is_active' => 0], "id = '$mapId' AND disease_id = '$diseaseId'");
    $mapDelAudit = ['disease_id' => $diseaseId];
    clinicWriteAuditLog($clinicUserId, 'delete', 'map_layer3', $mapId, $mapDelAudit);

    echo json_encode(['success' => true, 'message' => $amessages['clinic_ajax_diseases_map_deleted'], 'redirect' => '/diseases?action=mapping&id=' . $diseaseId . '&notice=map-del']);
    exit;
}

echo json_encode(['success' => false, 'message' => $amessages['ajax_invalid_request']]);
exit;