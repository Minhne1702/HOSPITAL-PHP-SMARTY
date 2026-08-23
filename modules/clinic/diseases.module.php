<?php
$templateFile = 'diseases.tpl.html';

$_roleD = isset($_SESSION['clinic_role']) ? strtolower((string)$_SESSION['clinic_role']) : 'guest';

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
if ($clinicUserId <= 0) {
    return;
}

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
global $clinicUserInfo;

$clinicUserInfo->checkPermission('diseases', 'view');

include_once(ROOT_PATH . 'classes/dao/clinic_diseases.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_diseasecategorys.class.php');

$diseasesDao  = new ClinicDiseases();
$categorysDao = new ClinicDiseaseCategorys();

$action    = strtolower(trim((string)(isset($_GET['action']) ? $_GET['action'] : '')));

$diseaseId = (int)(isset($_GET['id']) ? $_GET['id'] : 0);

$canAdd    = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('diseases', 'add') === 1;
$canEdit   = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('diseases', 'edit') === 1;
$canDelete = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('diseases', 'delete') === 1;
$canClean  = $clinicUserInfo->isClinicAdmin() || (int)$clinicUserInfo->getPermission('diseases', 'clean') === 1;


if ($action === 'create') {
    $clinicUserInfo->checkPermission('diseases', 'add');

    $template->assign('disease_form_action', '/diseases?action=create');
    $template->assign('disease_back_url', '/diseases');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/diseasesadd.module.php';
    return;
}

if ($action === 'edit' && $diseaseId > 0) {
    $clinicUserInfo->checkPermission('diseases', 'edit');

    $_GET['id']  = $diseaseId;
    $_GET['mod'] = 'edit';

    $template->assign('admin_clinic_action', 'edit');
    $template->assign('disease_form_action', '/diseases?action=edit&id=' . $diseaseId);
    $template->assign('disease_back_url', '/diseases');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/diseasesedit.module.php';
    return;
}

if ($action === 'delete' && $diseaseId > 0) {
    $clinicUserInfo->checkPermission('diseases', 'delete');

    $_GET['id']  = $diseaseId;
    $_GET['mod'] = 'delete';

    $template->assign('admin_clinic_action', 'delete');
    $template->assign('disease_delete_action', '/diseases?action=delete&id=' . $diseaseId);
    $template->assign('disease_back_url', '/diseases');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/diseasesdelete.module.php';
    return;
}

if ($action === 'cleantrash') {
    $clinicUserInfo->checkPermission('diseases', 'clean');

    $_GET['mod'] = 'cleantrash';

    $template->assign('admin_clinic_action', 'cleantrash');
    $template->assign('disease_cleantrash_url', '/diseases?action=cleantrash');
    $template->assign('disease_restore_url', '/diseases?action=cleantrash');
    $template->assign('disease_back_url', '/diseases');

    include_once ROOT_PATH . 'modules/clinic_admin/manage/diseasescleantrash.module.php';
    return;
}

function _loadDiseaseGroups($categorysDao) {
    $cats = $categorysDao->getObjects(1, '1>0', array('category_name' => 'ASC'), 200);
    $out  = array();

    if ($cats) {
        foreach ($cats as $c) {
            $out[] = array(
                'id'  => $c->getId(),
                'name' => $c->getCategoryName()
            );
        }
    }

    return $out;
}

if ($action === 'mapping' && $diseaseId > 0) {
    include_once(ROOT_PATH . 'classes/dao/clinic_maplayer3s.class.php');
    include_once(ROOT_PATH . 'classes/dao/clinic_drugs.class.php');

    $dObj = $diseasesDao->getObject($diseaseId);
    if (!$dObj) {
        clinicRedirect('/diseases');
    }

    $map3Dao  = new ClinicMapLayer3s();
    $drugsDao = new ClinicDrugs();

    $mapObjects = $map3Dao->getObjects(
        1,
        "`disease_id` = '$diseaseId' AND `is_active` = 1",
        array('priority' => 'DESC', 'id' => 'ASC'),
        50
    );

    $mappedDrugs = array();

    if ($mapObjects && is_array($mapObjects)) {
        foreach ($mapObjects as $m) {
            $drugObj = $drugsDao->getObject((int)$m->getDrugId());

            $mappedDrugs[] = array(
                'map_id'   => (int)$m->getId(),
                'drug_id'  => (int)$m->getDrugId(),
                'name'     => $drugObj ? trim((string)$drugObj->getDrugName()) : '#' . $m->getDrugId(),
                'strength' => $drugObj ? trim((string)$drugObj->getStrength()) : '',
                'unit'     => $drugObj ? trim((string)$drugObj->getUnit()) : '',
                'priority' => (int)$m->getPriority(),
            );
        }
    }

    if (!empty($_GET['notice'])) {
        $mn = array(
            'map-add' => $messages['clinic_diseases_map_add'],
            'map-del' => $messages['clinic_diseases_map_del']
        );

        if (isset($mn[(string)$_GET['notice']])) {
            $template->assign('success_message', $mn[(string)$_GET['notice']]);
        }
    }

    $template->assign('admin_clinic_action', 'mapping');
    $template->assign('disease_mapping_url', '/diseases?action=mapping&id=' . $diseaseId);
    $template->assign('disease_back_url', '/diseases');
    $template->assign('id', $diseaseId);
    $template->assign('item', array(
        'id'          => $diseaseId,
        'icd_code'     => $dObj->getIcdCode(),
        'disease_name' => $dObj->getDiseaseName(),
    ));
    $template->assign('mapped_drugs', $mappedDrugs);

    return;
}

if (!empty($_GET['notice'])) {
    $m = array(
        'add-success'    => $messages['clinic_diseases_add_success'],
        'edit-success'   => $messages['clinic_diseases_edit_success'],
        'delete-success' => $messages['clinic_diseases_delete_success']
    );

    $n = (string)$_GET['notice'];

    if (isset($m[$n])) {
        $template->assign('success_message', $m[$n]);
    }
}

$template->assign('admin_clinic_action', 'list');

$filter = array(
    'q'     => trim((string)(isset($_GET['q']) ? $_GET['q'] : '')),
    'group' => trim((string)(isset($_GET['group']) ? $_GET['group'] : '')),
);

$condition = '`is_active` <> -1';

if ($filter['q'] !== '') {
    $q = addslashes($filter['q']);
    $condition .= " AND (icd_code LIKE '%$q%' OR disease_name LIKE '%$q%')";
}

if ($filter['group'] !== '') {
    $grp = (int)$filter['group'];
    $condition .= " AND category_id = '$grp'";
}

$diseaseObjects = $diseasesDao->getObjects(
    1,
    $condition,
    array('icd_code' => 'ASC'),
    300
);

$mappingCountByDisease = array();

if ($clinicUserInfo->isClinicAdmin()) {
    include_once(ROOT_PATH . 'classes/dao/clinic_maplayer3s.class.php');

    $map3Dao = new ClinicMapLayer3s();
    $allMaps = $map3Dao->getObjects(1, '`is_active` = 1', array(), 5000);

    if ($allMaps && is_array($allMaps)) {
        foreach ($allMaps as $m) {
            $did = (int)$m->getDiseaseId();

            if (!isset($mappingCountByDisease[$did])) {
                $mappingCountByDisease[$did] = 0;
            }

            $mappingCountByDisease[$did]++;
        }
    }
}

$catObjects = $categorysDao->getObjects(
    1,
    '1>0',
    array('category_name' => 'ASC'),
    200
);

$catMap = array();
$diseaseGroups = array();

if ($catObjects) {
    foreach ($catObjects as $c) {
        $catMap[$c->getId()] = $c->getCategoryName();

        $diseaseGroups[] = array(
            'id'  => $c->getId(),
            'name' => $c->getCategoryName()
        );
    }
}

$diseases = array();

if ($diseaseObjects) {
    foreach ($diseaseObjects as $d) {
        $did = (int)$d->getId();

        $diseases[] = array(
            'id'           => $did,
            'icd_code'      => $d->getIcdCode(),
            'name'          => $d->getDiseaseName(),
            'group_name'    => isset($catMap[$d->getCategoryId()]) ? $catMap[$d->getCategoryId()] : '—',
            'symptoms'      => $d->getCommonSymptoms(),
            'is_active'     => (int)$d->getIsActive(),
            'mapping_count' => isset($mappingCountByDisease[$did]) ? $mappingCountByDisease[$did] : 0,
        );
    }
}
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
if ($page <= 0) {
    $page = 1;
}

$total = count($diseases);

$pages = (int)ceil($total / DEFAULT_ROWS_PER_PAGE);
if ($pages <= 0) {
    $pages = 1;
}

if ($page > $pages) {
    $page = $pages;
}

$diseases = array_slice(
    $diseases,
    ($page - 1) * DEFAULT_ROWS_PER_PAGE,
    DEFAULT_ROWS_PER_PAGE
);

$pagerParams = array();

if ($filter['q'] !== '') {
    $pagerParams['q'] = $filter['q'];
}

if ($filter['group'] !== '') {
    $pagerParams['group'] = $filter['group'];
}

$pagerUrl = '/diseases?';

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
$template->assign('diseases', $diseases);
$template->assign('disease_groups', $diseaseGroups);
$template->assign('filter', $filter);
$template->assign('can_add', $canAdd ? 1 : 0);
$template->assign('can_edit', $canEdit ? 1 : 0);
$template->assign('can_delete', $canDelete ? 1 : 0);
$template->assign('can_clean', $canClean ? 1 : 0);
?>