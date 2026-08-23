<?php
/*************************************************************************
Clinic Drug-Disease Map
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    return;
}
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo, $amessages;
$clinicUserInfo->checkPermission('drug-disease-map', 'view');

$_mapCanEdit = ($clinicUserInfo instanceof ClinicUserInfo)
    ? $clinicUserInfo->getPermission('drug-disease-map', 'edit')
    : 0;
$template->assign('can_edit', $_mapCanEdit ? 1 : 0);
$templateFile = 'drug-disease-map.tpl.html';

include_once(ROOT_PATH . 'classes/dao/clinic_maplayer1s.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_maplayer2s.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_maplayer3s.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_diseases.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_diseasecategorys.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_drugs.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_drugcategorys.class.php');

$map1Dao    = new ClinicMapLayer1s();
$map2Dao    = new ClinicMapLayer2s();
$map3Dao    = new ClinicMapLayer3s();
$disDao     = new ClinicDiseases();
$disCatDao  = new ClinicDiseaseCategorys();
$drugDao    = new ClinicDrugs();
$drugCatDao = new ClinicDrugCategorys();


$mapBaseUrl = (!empty($_SESSION['template']) && (string)$_SESSION['template'] === 'clinic_admin')
    ? '/admin/drug-disease-map'
    : '/drug-disease-map';

$tab = strtolower(trim((string)(isset($_GET['tab']) ? $_GET['tab'] : 'layer3')));
if (!in_array($tab, array('layer1', 'layer2', 'layer3'), true)) $tab = 'layer3';

$successMessage = '';
$errorMessage   = '';
$mapMsg = function($key, $fallback) use ($messages, $amessages) {
    if (isset($messages[$key])) return $messages[$key];
    if (isset($amessages[$key])) return $amessages[$key];
    return $fallback;
};

if (!empty($_GET['notice'])) {
    $notice = (string)$_GET['notice'];
    if ($notice === 'success') {
        $successMessage = htmlspecialchars((string)($_GET['msg'] ?? $messages['clinic_drug_map_success_default']), ENT_QUOTES, 'UTF-8');
    } elseif ($notice === 'error') {
        $errorMessage = htmlspecialchars((string)($_GET['msg'] ?? $messages['clinic_drug_map_error_default']), ENT_QUOTES, 'UTF-8');
    } elseif ($notice === 'add-success') {
        $successMessage = $messages['clinic_drug_map_add_success'];
    }
}

if ($_mapCanEdit && isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $delLayer = strtolower(trim((string)(isset($_GET['layer']) ? $_GET['layer'] : $tab)));
    if ($delId > 0 && in_array($delLayer, array('layer1', 'layer2', 'layer3'), true)) {
        if ($delLayer === 'layer1') {
            $map1Dao->update(array('is_active' => 0), "`id` = '$delId'");
            clinicWriteAuditLog($clinicUserId, 'delete', 'map_layer1', $delId, array());
        } elseif ($delLayer === 'layer2') {
            $map2Dao->update(array('is_active' => 0), "`id` = '$delId'");
            clinicWriteAuditLog($clinicUserId, 'delete', 'map_layer2', $delId, array());
        } else {
            $map3Dao->update(array('is_active' => 0), "`id` = '$delId'");
            clinicWriteAuditLog($clinicUserId, 'delete', 'map_layer3', $delId, array());
        }
        $successMessage = $mapMsg('clinic_ajax_drug_disease_map_deleted', 'Đã xóa mapping.');
    } else {
        $errorMessage = $mapMsg('clinic_ajax_drug_disease_map_invalid_data', 'Dữ liệu không hợp lệ.');
    }
}

if ($_mapCanEdit && !empty($_POST['add_map'])) {
    clinicRequireCsrf();
    $postLayer = strtolower(trim((string)(isset($_POST['layer']) ? $_POST['layer'] : $tab)));
    if (!in_array($postLayer, array('layer1', 'layer2', 'layer3'), true)) $postLayer = 'layer3';
    $tab = $postLayer;
    $priority = max(0, min(9, (int)(isset($_POST['priority']) ? $_POST['priority'] : 0)));

    if ($postLayer === 'layer1') {
        $disCatId = (int)(isset($_POST['disease_category_id']) ? $_POST['disease_category_id'] : 0);
        $drugCatId = (int)(isset($_POST['drug_category_id']) ? $_POST['drug_category_id'] : 0);
        if ($disCatId > 0 && $drugCatId > 0) {
            $existing = $map1Dao->getObjects(1, "`disease_category_id` = '$disCatId' AND `drug_category_id` = '$drugCatId' AND `is_active` = 1", array(), 1);
            if ($existing) {
                $errorMessage = $mapMsg('clinic_ajax_drug_disease_map_exists', 'Mapping này đã tồn tại.');
            } else {
                include_once(ROOT_PATH . 'classes/dao/clinic_maplayer1info.class.php');
                $newId = $map1Dao->addData(new ClinicMapLayer1Info($disCatId, $drugCatId, $priority, 1, $clinicUserId, date('Y-m-d H:i:s')));
                clinicWriteAuditLog($clinicUserId, 'create', 'map_layer1', $newId, array('disease_cat' => $disCatId, 'drug_cat' => $drugCatId));
                $successMessage = $mapMsg('clinic_ajax_drug_disease_map_l1_added', 'Đã thêm mapping Nhóm bệnh → Nhóm thuốc.');
            }
        } else {
            $errorMessage = $mapMsg('clinic_ajax_drug_disease_map_l1_select_both', 'Vui lòng chọn đủ nhóm bệnh và nhóm thuốc.');
        }
    } elseif ($postLayer === 'layer2') {
        $diseaseId = (int)(isset($_POST['disease_id']) ? $_POST['disease_id'] : 0);
        $drugCatId = (int)(isset($_POST['drug_category_id']) ? $_POST['drug_category_id'] : 0);
        if ($diseaseId > 0 && $drugCatId > 0) {
            $existing = $map2Dao->getObjects(1, "`disease_id` = '$diseaseId' AND `drug_category_id` = '$drugCatId' AND `is_active` = 1", array(), 1);
            if ($existing) {
                $errorMessage = $mapMsg('clinic_ajax_drug_disease_map_exists', 'Mapping này đã tồn tại.');
            } else {
                include_once(ROOT_PATH . 'classes/dao/clinic_maplayer2info.class.php');
                $newId = $map2Dao->addData(new ClinicMapLayer2Info($diseaseId, $drugCatId, $priority, 1, $clinicUserId, date('Y-m-d H:i:s')));
                clinicWriteAuditLog($clinicUserId, 'create', 'map_layer2', $newId, array('disease_id' => $diseaseId, 'drug_cat' => $drugCatId));
                $successMessage = $mapMsg('clinic_ajax_drug_disease_map_l2_added', 'Đã thêm mapping Bệnh → Nhóm thuốc.');
            }
        } else {
            $errorMessage = $mapMsg('clinic_ajax_drug_disease_map_l2_select_both', 'Vui lòng chọn đủ bệnh và nhóm thuốc.');
        }
    } else {
        $diseaseId = (int)(isset($_POST['disease_id']) ? $_POST['disease_id'] : 0);
        $drugId = (int)(isset($_POST['drug_id']) ? $_POST['drug_id'] : 0);
        if ($diseaseId > 0 && $drugId > 0) {
            $existing = $map3Dao->getObjects(1, "`disease_id` = '$diseaseId' AND `drug_id` = '$drugId' AND `is_active` = 1", array(), 1);
            if ($existing) {
                $errorMessage = $mapMsg('clinic_ajax_drug_disease_map_exists', 'Mapping này đã tồn tại.');
            } else {
                include_once(ROOT_PATH . 'classes/dao/clinic_maplayer3info.class.php');
                $newId = $map3Dao->addData(new ClinicMapLayer3Info($diseaseId, $drugId, $priority, 1, $clinicUserId, date('Y-m-d H:i:s')));
                clinicWriteAuditLog($clinicUserId, 'create', 'map_layer3', $newId, array('disease_id' => $diseaseId, 'drug_id' => $drugId));
                $successMessage = $mapMsg('clinic_ajax_drug_disease_map_l3_added', 'Đã thêm mapping Bệnh → Thuốc.');
            }
        } else {
            $errorMessage = $mapMsg('clinic_ajax_drug_disease_map_l3_select_both', 'Vui lòng chọn đủ bệnh và thuốc.');
        }
    }
}

$filterDiseaseId  = (int)(isset($_GET['disease_id'])  ? $_GET['disease_id']  : 0);
$filterDrugCatId  = (int)(isset($_GET['drug_cat_id']) ? $_GET['drug_cat_id'] : 0);
$filterDisCatId   = (int)(isset($_GET['dis_cat_id'])  ? $_GET['dis_cat_id']  : 0);

$disCatObjects  = $disCatDao->getObjects(1, '`is_active` = 1', array('category_name' => 'ASC'), 200);
$drugCatObjects = $drugCatDao->getObjects(1, '`is_active` = 1', array('category_name' => 'ASC'), 200);

$disCatOptions  = array();
$drugCatOptions = array();

if ($disCatObjects && is_array($disCatObjects)) {
    foreach ($disCatObjects as $c) {
        $disCatOptions[] = array('_id' => (int)$c->getId(), 'name' => trim((string)$c->getCategoryName()));
    }
}
if ($drugCatObjects && is_array($drugCatObjects)) {
    foreach ($drugCatObjects as $c) {
        $drugCatOptions[] = array('_id' => (int)$c->getId(), 'name' => trim((string)$c->getCategoryName()));
    }
}

$disCatMap = array();
foreach ($disCatOptions as $c) { $disCatMap[$c['_id']] = $c['name']; }

$drugCatMap = array();
foreach ($drugCatOptions as $c) { $drugCatMap[$c['_id']] = $c['name']; }

$disObjects = $disDao->getObjects(1, '`is_active` = 1', array('disease_name' => 'ASC'), 5000);
$disMap = array();
if ($disObjects && is_array($disObjects)) {
    foreach ($disObjects as $d) {
        $disMap[(int)$d->getId()] = '[' . $d->getIcdCode() . '] ' . trim((string)$d->getDiseaseName());
    }
}

$drugObjects = $drugDao->getObjects(1, '`is_active` = 1', array('drug_name' => 'ASC'), 8000);
$drugMap = array();
if ($drugObjects && is_array($drugObjects)) {
    foreach ($drugObjects as $d) {
        $drugMap[(int)$d->getId()] = trim((string)$d->getDrugName()) . ' ' . trim((string)$d->getStrength());
    }
}

$layer1Rows = array();
$layer2Rows = array();
$layer3Rows = array();

if ($tab === 'layer1') {
    $cond = '`is_active` = 1';
    if ($filterDisCatId > 0)  $cond .= " AND `disease_category_id` = '$filterDisCatId'";
    if ($filterDrugCatId > 0) $cond .= " AND `drug_category_id` = '$filterDrugCatId'";
    $objs = $map1Dao->getObjects(1, $cond, array('disease_category_id' => 'ASC', 'priority' => 'DESC'), 1000);
    if ($objs && is_array($objs)) {
        foreach ($objs as $o) {
            $layer1Rows[] = array(
                '_id'               => (int)$o->getId(),
                'disease_cat_name'  => isset($disCatMap[(int)$o->getDiseaseCategoryId()]) ? $disCatMap[(int)$o->getDiseaseCategoryId()] : '#' . $o->getDiseaseCategoryId(),
                'drug_cat_name'     => isset($drugCatMap[(int)$o->getDrugCategoryId()])   ? $drugCatMap[(int)$o->getDrugCategoryId()]   : '#' . $o->getDrugCategoryId(),
                'priority'          => (int)$o->getPriority(),
            );
        }
    }
}
if ($tab === 'layer1') {
    $page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
    if ($page <= 0) $page = 1;

    $total = count($layer1Rows);
    $pages = (int)ceil($total / DEFAULT_ROWS_PER_PAGE);
    if ($pages <= 0) $pages = 1;
    if ($page > $pages) $page = $pages;

    $layer1Rows = array_slice(
        $layer1Rows,
        ($page - 1) * DEFAULT_ROWS_PER_PAGE,
        DEFAULT_ROWS_PER_PAGE
    );
}
if ($tab === 'layer2') {
    $cond = '`is_active` = 1';
    if ($filterDiseaseId > 0) $cond .= " AND `disease_id` = '$filterDiseaseId'";
    if ($filterDrugCatId > 0) $cond .= " AND `drug_category_id` = '$filterDrugCatId'";
    $objs = $map2Dao->getObjects(1, $cond, array('disease_id' => 'ASC', 'priority' => 'DESC'), 2000);
    if ($objs && is_array($objs)) {
        foreach ($objs as $o) {
            $layer2Rows[] = array(
                '_id'           => (int)$o->getId(),
                'disease_name'  => isset($disMap[(int)$o->getDiseaseId()])  ? $disMap[(int)$o->getDiseaseId()]  : '#' . $o->getDiseaseId(),
                'drug_cat_name' => isset($drugCatMap[(int)$o->getDrugCategoryId()]) ? $drugCatMap[(int)$o->getDrugCategoryId()] : '#' . $o->getDrugCategoryId(),
                'priority'      => (int)$o->getPriority(),
            );
        }
    }
}
if ($tab === 'layer2') {
    $page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
    if ($page <= 0) $page = 1;

    $total = count($layer2Rows);
    $pages = (int)ceil($total / DEFAULT_ROWS_PER_PAGE);
    if ($pages <= 0) $pages = 1;
    if ($page > $pages) $page = $pages;

    $layer2Rows = array_slice(
        $layer2Rows,
        ($page - 1) * DEFAULT_ROWS_PER_PAGE,
        DEFAULT_ROWS_PER_PAGE
    );
}
if ($tab === 'layer3') {
    $cond = '`is_active` = 1';
    if ($filterDiseaseId > 0) $cond .= " AND `disease_id` = '$filterDiseaseId'";
    $objs = $map3Dao->getObjects(1, $cond, array('disease_id' => 'ASC', 'priority' => 'DESC'), 5000);
    if ($objs && is_array($objs)) {
        foreach ($objs as $o) {
            $layer3Rows[] = array(
                '_id'          => (int)$o->getId(),
                'disease_name' => isset($disMap[(int)$o->getDiseaseId()]) ? $disMap[(int)$o->getDiseaseId()] : '#' . $o->getDiseaseId(),
                'drug_name'    => isset($drugMap[(int)$o->getDrugId()])   ? $drugMap[(int)$o->getDrugId()]   : '#' . $o->getDrugId(),
                'priority'     => (int)$o->getPriority(),
            );
        }
    }
}
if ($tab === 'layer3') {
    $page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
    if ($page <= 0) $page = 1;

    $total = count($layer3Rows);
    $pages = (int)ceil($total / DEFAULT_ROWS_PER_PAGE);
    if ($pages <= 0) $pages = 1;
    if ($page > $pages) $page = $pages;

    $layer3Rows = array_slice(
        $layer3Rows,
        ($page - 1) * DEFAULT_ROWS_PER_PAGE,
        DEFAULT_ROWS_PER_PAGE
    );
}
$statsL1 = (int)$map1Dao->countItems('id', '`is_active` = 1');
$statsL2 = (int)$map2Dao->countItems('id', '`is_active` = 1');
$statsL3 = (int)$map3Dao->countItems('id', '`is_active` = 1');
$pagerParams = array(
    'tab' => $tab
);

if ($filterDiseaseId > 0) {
    $pagerParams['disease_id'] = $filterDiseaseId;
}

if ($filterDrugCatId > 0) {
    $pagerParams['drug_cat_id'] = $filterDrugCatId;
}

if ($filterDisCatId > 0) {
    $pagerParams['dis_cat_id'] = $filterDisCatId;
}

$pagerUrl = $mapBaseUrl . '?';

if (!empty($pagerParams)) {
    $pagerUrl .= http_build_query($pagerParams) . '&';
}

$pagerUrl .= 'p=%d';

include_once ROOT_PATH . 'includes/functions.inc.php';

$template->assign('pager', LinkPager($pagerUrl, $pages, $page));
$template->assign('total', $total);
$template->assign('page', $page);
$template->assign('pages', $pages);
$template->assign('limit', DEFAULT_ROWS_PER_PAGE);
$template->assign('tab',              $tab);
$template->assign('layer1_rows',      $layer1Rows);
$template->assign('layer2_rows',      $layer2Rows);
$template->assign('layer3_rows',      $layer3Rows);
$template->assign('dis_cat_options',  $disCatOptions);
$template->assign('drug_cat_options', $drugCatOptions);
$template->assign('stats', array('layer1' => $statsL1, 'layer2' => $statsL2, 'layer3' => $statsL3));
$template->assign('map_base_url', $mapBaseUrl);
$template->assign('filter', array(
    'disease_id'  => $filterDiseaseId,
    'drug_cat_id' => $filterDrugCatId,
    'dis_cat_id'  => $filterDisCatId,
));
$template->assign('success_message', $successMessage);
$template->assign('error_message',   $errorMessage);
$template->assign('disease_options', $disMap);
$template->assign('drug_options',    $drugMap);
