<?php

if (session_status() === PHP_SESSION_NONE) { session_start(); }

global $amessages;

include_once(ROOT_PATH.'includes/clinic_admin/functions.inc.php');
include_once(ROOT_PATH.'classes/dao/clinic_diseases.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_drugs.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_drugcategorys.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_maplayer1s.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_maplayer2s.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_maplayer3s.class.php');

$diseaseIds = array();
if (isset($_GET['disease_ids']) && is_array($_GET['disease_ids'])) {
    $diseaseIds = array_values(array_unique(array_map('intval', $_GET['disease_ids'])));
} elseif (isset($_GET['disease_id'])) {
    $did = (int)$_GET['disease_id'];
    if ($did > 0) $diseaseIds = array($did);
}

if (empty($diseaseIds)) {
    echo json_encode([
        'success' => false,
        'field'   => 'disease_ids',
        'message' => $amessages['clinic_exam_disease_invalid_id']
    ]);
    exit;
}

$diseasesDao = new ClinicDiseases();
$drugsDao    = new ClinicDrugs();
$catsDao     = new ClinicDrugCategorys();
$map1Dao     = new ClinicMapLayer1s();
$map2Dao     = new ClinicMapLayer2s();
$map3Dao     = new ClinicMapLayer3s();

$catCache   = [];
$seenGlobal = [];

$getCatName = function($catId) use ($catsDao, &$catCache, $amessages) {
    $catId = (int)$catId;
    if (isset($catCache[$catId])) return $catCache[$catId];
    $catObj = $catId > 0 ? $catsDao->getObject($catId) : 0;
    $catCache[$catId] = $catObj ? $catObj->getCategoryName() : ($amessages['clinic_exam_drug_default_cat'] ?? 'Khac');
    return $catCache[$catId];
};
var_dump($diseaseIds);
die('Debugging clinic_examination_suggest.module.php');
$resultDiseases = [];

foreach ($diseaseIds as $diseaseId) {
    $diseaseObj = $diseasesDao->getObject($diseaseId);
    if (!$diseaseObj) continue;

    $diseaseName    = (string)$diseaseObj->getDiseaseName();
    $icdCode        = (string)$diseaseObj->getIcdCode();
    $diseaseCategoryId = (int)$diseaseObj->getCategoryId();

    $groups = [];
    $seen   = [];

    $addDrug = function($drugObj, $priority, $source) use (&$groups, &$seen, &$seenGlobal, $getCatName) {
        if (!$drugObj || (int)$drugObj->getIsActive() !== 1) return;
        $drugId = (int)$drugObj->getId();
        if ($drugId <= 0 || isset($seen[$drugId])) return;

        $catId = (int)$drugObj->getCategoryId();
        if (!isset($groups[$catId])) {
            $groups[$catId] = [
                'category_id' => $catId,
                'category'    => $getCatName($catId),
                'cat_name'    => $getCatName($catId),
                'priority'    => (int)$priority,
                'drugs'       => [],
            ];
        }
        $groups[$catId]['priority'] = max((int)$groups[$catId]['priority'], (int)$priority);
        $groups[$catId]['drugs'][] = [
            'id'              => $drugId,
            'name'            => $drugObj->getDrugName(),
            'unit'            => $drugObj->getUnit(),
            'strength'        => $drugObj->getStrength(),
            'ham_luong'       => $drugObj->getStrength(),
            'price'           => (float)$drugObj->getPrice(),
            'source'          => $source,
            'priority'        => (int)$priority,
        ];
        $seen[$drugId]       = true;
        $seenGlobal[$drugId] = true;
    };

    // Layer 3: 1 disease -> many explicit drugs
    $layer3Maps = $map3Dao->getByDisease($diseaseId);
    if ($layer3Maps) {
        foreach ($layer3Maps as $m) {
            $addDrug($drugsDao->getObject((int)$m->getDrugId()), (int)$m->getPriority(), 'layer3');
        }
    }

    // Layer 2: 1 disease -> many drug categories
    $layer2Maps = $map2Dao->getByDisease($diseaseId);
    if ($layer2Maps) {
        foreach ($layer2Maps as $m) {
            $priority = (int)$m->getPriority();
            $drugObjs = $drugsDao->getByCategory((int)$m->getDrugCategoryId(), 1);
            if ($drugObjs) {
                foreach ($drugObjs as $drugObj) {
                    $addDrug($drugObj, $priority, 'layer2');
                }
            }
        }
    }

    // Layer 1: disease category -> drug categories
    if ($diseaseCategoryId > 0) {
        $layer1Maps = $map1Dao->getByDiseaseCategory($diseaseCategoryId);
        if ($layer1Maps) {
            foreach ($layer1Maps as $m) {
                $priority = (int)$m->getPriority();
                $drugObjs = $drugsDao->getByCategory((int)$m->getDrugCategoryId(), 1);
                if ($drugObjs) {
                    foreach ($drugObjs as $drugObj) {
                        $addDrug($drugObj, $priority, 'layer1');
                    }
                }
            }
        }
    }

    $data = array_values($groups);
    usort($data, function($a, $b) {
        if ((int)$a['priority'] === (int)$b['priority']) {
            return strcasecmp((string)$a['category'], (string)$b['category']);
        }
        return (int)$b['priority'] - (int)$a['priority'];
    });
    foreach ($data as &$group) {
        usort($group['drugs'], function($a, $b) {
            if ((int)$a['priority'] === (int)$b['priority']) {
                return strcasecmp((string)$a['name'], (string)$b['name']);
            }
            return (int)$b['priority'] - (int)$a['priority'];
        });
    }
    unset($group);

    $resultDiseases[] = [
        'disease_id'   => $diseaseId,
        'disease_name' => $diseaseName,
        'icd_code'     => $icdCode,
        'groups'       => $data,
    ];
}

echo json_encode([
    'success' => true,
    'message' => 'OK',
    'data'    => $resultDiseases
]);
exit;
