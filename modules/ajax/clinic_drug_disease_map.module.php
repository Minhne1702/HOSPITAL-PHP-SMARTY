<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

global $amessages;

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    echo json_encode([
        'success' => false,
        'field'   => 'auth',
        'message' => $amessages['ajax_login_required_msg'],
        'redirect' => '/login',
    ]);
    exit;
}

include_once(ROOT_PATH.'includes/clinic_admin/functions.inc.php');
global $clinicUserInfo;
$_mapCanEdit = ($clinicUserInfo instanceof ClinicUserInfo)
    ? $clinicUserInfo->getPermission('drug-disease-map', 'edit')
    : 0;

if (!$_mapCanEdit) {
    echo json_encode([
        'success' => false,
        'field'   => 'form',
        'message' => $amessages['clinic_ajax_drug_disease_map_view_only'],
    ]);
    exit;
}

include_once(ROOT_PATH.'classes/dao/clinic_maplayer1s.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_maplayer2s.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_maplayer3s.class.php');

$map1Dao = new ClinicMapLayer1s();
$map2Dao = new ClinicMapLayer2s();
$map3Dao = new ClinicMapLayer3s();

$action = (string)($_POST['action'] ?? '');

if ($action === 'delete') {
    $delId    = (int)($_POST['delete_id'] ?? 0);
    $delLayer = (string)($_POST['layer'] ?? '');
    if ($delId <= 0 || !in_array($delLayer, ['layer1', 'layer2', 'layer3'], true)) {
        echo json_encode([
            'success' => false,
            'field'   => 'form',
            'message' => $amessages['clinic_ajax_drug_disease_map_invalid_data'],
        ]);
        exit;
    }
    if ($delLayer === 'layer1') {
        $map1Dao->update(['is_active' => 0], "id = '$delId'");
        clinicWriteAuditLog($clinicUserId, 'delete', 'map_layer1', $delId, []);
    } elseif ($delLayer === 'layer2') {
        $map2Dao->update(['is_active' => 0], "id = '$delId'");
        clinicWriteAuditLog($clinicUserId, 'delete', 'map_layer2', $delId, []);
    } elseif ($delLayer === 'layer3') {
        $map3Dao->update(['is_active' => 0], "id = '$delId'");
        clinicWriteAuditLog($clinicUserId, 'delete', 'map_layer3', $delId, []);
    }
    echo json_encode([
        'success'  => true,
        'field'    => '',
        'message'  => $amessages['clinic_ajax_drug_disease_map_deleted'],
        'redirect' => '/drug-disease-map',
    ]);
    exit;
}

$layer    = (string)($_POST['layer'] ?? '');
$priority = max(0, min(9, (int)($_POST['priority'] ?? 0)));

if ($layer === 'layer1') {
    $disCatId  = (int)($_POST['disease_category_id'] ?? 0);
    $drugCatId = (int)($_POST['drug_category_id'] ?? 0);
    if ($disCatId > 0 && $drugCatId > 0) {
        include_once(ROOT_PATH.'classes/dao/clinic_maplayer1info.class.php');
        $existing = $map1Dao->getObjects(1, "`disease_category_id` = '$disCatId' AND `drug_category_id` = '$drugCatId'", [], 1);
        if ($existing) {
            echo json_encode([
                'success' => false,
                'field'   => 'drug_category_id',
                'message' => $amessages['clinic_ajax_drug_disease_map_exists'],
            ]);
            exit;
        }
        $map1Dao->addData(new ClinicMapLayer1Info($disCatId, $drugCatId, $priority, 1, $clinicUserId, date('Y-m-d H:i:s')));
        clinicWriteAuditLog($clinicUserId, 'create', 'map_layer1', 0, ['disease_cat' => $disCatId, 'drug_cat' => $drugCatId]);
        echo json_encode([
            'success' => true,
            'field'   => '',
            'message' => $amessages['clinic_ajax_drug_disease_map_l1_added'],
        ]);
        exit;
    }
    echo json_encode([
        'success' => false,
        'field'   => $disCatId <= 0 ? 'disease_category_id' : 'drug_category_id',
        'message' => $amessages['clinic_ajax_drug_disease_map_l1_select_both'],
    ]);
    exit;
}

if ($layer === 'layer2') {
    $diseaseId = (int)($_POST['disease_id'] ?? 0);
    $drugCatId = (int)($_POST['drug_category_id'] ?? 0);
    if ($diseaseId > 0 && $drugCatId > 0) {
        include_once(ROOT_PATH.'classes/dao/clinic_maplayer2info.class.php');
        $existing = $map2Dao->getObjects(1, "`disease_id` = '$diseaseId' AND `drug_category_id` = '$drugCatId'", [], 1);
        if ($existing) {
            echo json_encode([
                'success' => false,
                'field'   => 'drug_category_id',
                'message' => $amessages['clinic_ajax_drug_disease_map_exists'],
            ]);
            exit;
        }
        $map2Dao->addData(new ClinicMapLayer2Info($diseaseId, $drugCatId, $priority, 1, $clinicUserId, date('Y-m-d H:i:s')));
        clinicWriteAuditLog($clinicUserId, 'create', 'map_layer2', 0, ['disease_id' => $diseaseId, 'drug_cat' => $drugCatId]);
        echo json_encode([
            'success' => true,
            'field'   => '',
            'message' => $amessages['clinic_ajax_drug_disease_map_l2_added'],
        ]);
        exit;
    }
    echo json_encode([
        'success' => false,
        'field'   => $diseaseId <= 0 ? 'disease_id' : 'drug_category_id',
        'message' => $amessages['clinic_ajax_drug_disease_map_l2_select_both'],
    ]);
    exit;
}

if ($layer === 'layer3') {
    $diseaseId = (int)($_POST['disease_id'] ?? 0);
    $drugId    = (int)($_POST['drug_id'] ?? 0);
    if ($diseaseId > 0 && $drugId > 0) {
        include_once(ROOT_PATH.'classes/dao/clinic_maplayer3info.class.php');
        $existing = $map3Dao->getObjects(1, "`disease_id` = '$diseaseId' AND `drug_id` = '$drugId'", [], 1);
        if ($existing) {
            echo json_encode([
                'success' => false,
                'field'   => 'drug_id',
                'message' => $amessages['clinic_ajax_drug_disease_map_exists'],
            ]);
            exit;
        }
        $map3Dao->addData(new ClinicMapLayer3Info($diseaseId, $drugId, $priority, 1, $clinicUserId, date('Y-m-d H:i:s')));
        clinicWriteAuditLog($clinicUserId, 'create', 'map_layer3', 0, ['disease_id' => $diseaseId, 'drug_id' => $drugId]);
        echo json_encode([
            'success' => true,
            'field'   => '',
            'message' => $amessages['clinic_ajax_drug_disease_map_l3_added'],
        ]);
        exit;
    }
    echo json_encode([
        'success' => false,
        'field'   => $diseaseId <= 0 ? 'disease_id' : 'drug_id',
        'message' => $amessages['clinic_ajax_drug_disease_map_l3_select_both'],
    ]);
    exit;
}

echo json_encode([
    'success' => false,
    'field'   => 'layer',
    'message' => $amessages['clinic_ajax_drug_disease_map_invalid_layer'],
]);
exit;