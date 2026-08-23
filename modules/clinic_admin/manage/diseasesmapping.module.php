<?php
/*************************************************************************
Diseases Mapping
----------------------------------------------------------------
DeraCMS 4.0 Project
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $request, $amessages, $messages, $db;

adminClinicSetTemplateContext($template);

if (!isset($clinicUserInfo) || !($clinicUserInfo instanceof ClinicUserInfo)) {
    header('Location: ' . (clinicIsAdminContext() ? '/' . clinicAdminScript() : '/login'));
    exit;
}

$clinicUserInfo->checkPermission('diseases', 'view');

include_once ROOT_PATH . 'classes/dao/clinic_diseases.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_drugs.class.php';

$diseasesDao = new ClinicDiseases();
$drugsDao    = new ClinicDrugs();

$id = (int)$request->element('id');

if ($id <= 0) {
    header('Location: ' . clinicEntityReturnUrl('diseases', '', 'op=clinic_admin&act=diseases&mod=list'));
    exit;
}

$itemObj = $diseasesDao->getObject($id);

if (!$itemObj) {
    header('Location: ' . clinicEntityReturnUrl('diseases', 'notice=not-found', 'op=clinic_admin&act=diseases&mod=list&notice=not-found'));
    exit;
}

function diseaseMappingRedirect($id, $notice = '')
{
    $url = clinicEntityReturnUrl(
        'diseases',
        'action=mapping&id=' . (int)$id,
        'op=clinic_admin&act=diseases&mod=mapping&id=' . (int)$id
    );

    if ($notice !== '') {
        $url .= '&notice=' . urlencode($notice);
    }

    header('Location: ' . $url);
    exit;
}

function diseaseMappingFetchAll($sql)
{
    global $db;

    $rows = array();
    $result = $db->query($sql);

    if (!$result) {
        return $rows;
    }

    while ($row = $db->fetchArray($result)) {
        $rows[] = $row;
    }

    $db->freeResult($result);

    return $rows;
}

/*
 * Notice
 */
$notice = strtolower(trim((string)$request->element('notice')));

if ($notice === 'add-success') {
    $template->assign('success_message', 'Thêm thuốc gợi ý thành công.');
} elseif ($notice === 'add-fail') {
    $template->assign('error_message', 'Không thể thêm thuốc gợi ý.');
} elseif ($notice === 'delete-success') {
    $template->assign('success_message', 'Đã xóa thuốc khỏi gợi ý.');
} elseif ($notice === 'delete-fail') {
    $template->assign('error_message', 'Không thể xóa thuốc gợi ý.');
}

/*
 * Delete mapping
 */
$deleteMapId = (int)$request->element('delete_map');

if ($deleteMapId > 0) {
    $clinicUserInfo->checkPermission('diseases', 'edit');

    $sql = "
        UPDATE `clinic_map_layer_3_dis_to_drug`
        SET `is_active` = 0
        WHERE `id` = '$deleteMapId'
          AND `disease_id` = '$id'
    ";

    $ok = $db->query($sql);

    if ($ok) {
        diseaseMappingRedirect($id, 'delete-success');
    }

    diseaseMappingRedirect($id, 'delete-fail');
}

/*
 * Add mapping
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (int)$request->element('add_drug_map') === 1) {
    $clinicUserInfo->checkPermission('diseases', 'edit');

    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $drugId   = (int)$request->element('drug_id');
    $priority = (int)$request->element('priority');

    if ($priority < 1) {
        $priority = 1;
    }

    if ($priority > 9) {
        $priority = 9;
    }

    if ($drugId <= 0) {
        diseaseMappingRedirect($id, 'add-fail');
    }

    $drugObj = $drugsDao->getObject($drugId);

    if (!$drugObj) {
        diseaseMappingRedirect($id, 'add-fail');
    }

    $clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
    $now = date('Y-m-d H:i:s');

    $sql = "
        INSERT INTO `clinic_map_layer_3_dis_to_drug`
            (`disease_id`, `drug_id`, `priority`, `is_active`, `created_by`, `created_at`)
        VALUES
            ('$id', '$drugId', '$priority', 1, '$clinicUserId', '$now')
        ON DUPLICATE KEY UPDATE
            `priority` = VALUES(`priority`),
            `is_active` = 1,
            `updated_at` = NOW()
    ";

    $ok = $db->query($sql);

    if ($ok) {
        diseaseMappingRedirect($id, 'add-success');
    }

    diseaseMappingRedirect($id, 'add-fail');
}

/*
 * Load disease item
 */
$item = array(
    'id'          => (int)$itemObj->getId(),
    'icd_code'     => method_exists($itemObj, 'getIcdCode') ? trim((string)$itemObj->getIcdCode()) : '',
    'name'         => method_exists($itemObj, 'getDiseaseName') ? trim((string)$itemObj->getDiseaseName()) : '',
    'disease_name' => method_exists($itemObj, 'getDiseaseName') ? trim((string)$itemObj->getDiseaseName()) : '',
);

/*
 * Load mapped drugs
 */
$mappedRows = diseaseMappingFetchAll("
    SELECT
        m.`id` AS map_id,
        m.`priority`,
        d.`id` AS drug_id,
        d.`drug_name`,
        d.`strength`,
        d.`unit`
    FROM `clinic_map_layer_3_dis_to_drug` m
    INNER JOIN `clinic_drugs` d
        ON d.`id` = m.`drug_id`
    WHERE m.`disease_id` = '$id'
      AND m.`is_active` = 1
      AND d.`is_active` = 1
    ORDER BY m.`priority` DESC, d.`drug_name` ASC
");

$mappedDrugs = array();

foreach ($mappedRows as $r) {
    $mappedDrugs[] = array(
        'map_id'   => (int)$r['map_id'],
        'drug_id'  => (int)$r['drug_id'],
        'name'     => trim((string)$r['drug_name']),
        'strength' => trim((string)$r['strength']),
        'unit'     => trim((string)$r['unit']),
        'priority' => (int)$r['priority'],
    );
}

/*
 * Load all active drugs for JS search
 */
$drugRows = diseaseMappingFetchAll("
    SELECT
        `id`,
        `drug_name`,
        `strength`,
        `unit`
    FROM `clinic_drugs`
    WHERE `is_active` = 1
    ORDER BY `drug_name` ASC
");

$drugOptions = array();

foreach ($drugRows as $r) {
    $drugOptions[] = array(
        'id'       => (int)$r['id'],
        'name'     => trim((string)$r['drug_name']),
        'strength' => trim((string)$r['strength']),
        'unit'     => trim((string)$r['unit']),
    );
}

/*
 * Top nav
 */
$listUrl    = clinicEntityReturnUrl('diseases', '', 'op=clinic_admin&act=diseases&mod=list');
$mappingUrl = clinicEntityReturnUrl(
    'diseases',
    'action=mapping&id=' . (int)$id,
    'op=clinic_admin&act=diseases&mod=mapping&id=' . (int)$id
);

$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển'
        => '/' . clinicAdminScript() . '?op=dashboard',

    $amessages['manage_website'] ?? 'Quản lý website'
        => '/' . clinicAdminScript() . '?op=manage',

    'Quản lý bệnh'
        => $listUrl,

    'Mapping thuốc'
        => ''
);

$template->assign('topNav', $topNav);

$listTabs = array(
    'Danh sách' => $listUrl,
    'Mapping thuốc' => $mappingUrl
);

$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 2);

$template->assign('admin_clinic_action', 'mapping');
$template->assign('id', $id);
$template->assign('item', $item);
$template->assign('mapped_drugs', $mappedDrugs);
$template->assign('drug_options_json', json_encode($drugOptions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

$templateFile = 'diseases.tpl.html';