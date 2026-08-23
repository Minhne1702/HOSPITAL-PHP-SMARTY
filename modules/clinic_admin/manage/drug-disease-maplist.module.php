<?php
/*************************************************************************
Drug Disease Map List
----------------------------------------------------------------
DeraCMS 4.0 Project
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'includes/admin/functions.inc.php';
global $clinicUserInfo, $template, $request, $amessages, $messages, $db;

adminClinicSetTemplateContext($template);

if (!isset($clinicUserInfo) || !($clinicUserInfo instanceof ClinicUserInfo)) {
    header('Location: /' . clinicAdminScript());
    exit;
}

$clinicUserInfo->checkPermission('drug-disease-map', 'view');

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

$mapBaseUrl = '/admin.php?op=clinic_admin&act=drug-disease-map&mod=list';

$tab = strtolower(trim((string)$request->element('tab')));
if (!in_array($tab, array('layer1', 'layer2', 'layer3'), true)) {
    $tab = 'layer3';
}

$canEdit = true;

/*
 * Helpers
 */
function ddmRedirect($tab = 'layer3', $notice = '')
{
    $url = '/admin.php?op=clinic_admin&act=drug-disease-map&mod=list&tab=' . urlencode($tab);

    if ($notice !== '') {
        $url .= '&notice=' . urlencode($notice);
    }

    header('Location: ' . $url);
    exit;
}

function ddmFetchAll($sql)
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

function ddmFetchCount($table)
{
    global $db;

    $table = addslashes($table);

    $sql = "SELECT COUNT(*) AS total FROM `$table` WHERE `is_active` = 1";
    $result = $db->query($sql);

    if (!$result) {
        return 0;
    }

    $row = $db->fetchArray($result);
    $db->freeResult($result);

    return isset($row['total']) ? (int)$row['total'] : 0;
}

/*
 * Top navigation
 */
$topNav = array(
    $amessages['dash_board'] ?? 'Bảng điều khiển'
        => '/' . clinicAdminScript() . '?op=dashboard',

    $amessages['manage_website'] ?? 'Quản lý website'
        => '/' . clinicAdminScript() . '?op=manage',

    'Mapping bệnh - thuốc'
        => $mapBaseUrl,

    'Danh sách'
        => ''
);

$template->assign('topNav', $topNav);

/*
 * Tabs top
 */
$listTabs = array(
    'Mapping bệnh - thuốc' => $mapBaseUrl . '&tab=layer3'
);

$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

/*
 * Notice
 */
$notice = strtolower(trim((string)$request->element('notice')));

if ($notice === 'add-success') {
    $template->assign('success_message', 'Thêm mapping thành công.');
} elseif ($notice === 'add-fail') {
    $template->assign('error_message', 'Không thể thêm mapping.');
} elseif ($notice === 'delete-success') {
    $template->assign('success_message', 'Xóa mapping thành công.');
} elseif ($notice === 'delete-fail') {
    $template->assign('error_message', 'Không thể xóa mapping.');
}

/*
 * Delete mapping
 */
$deleteId = (int)$request->element('delete');
$deleteLayer = strtolower(trim((string)$request->element('layer')));

if ($deleteId > 0 && in_array($deleteLayer, array('layer1', 'layer2', 'layer3'), true)) {
    $clinicUserInfo->checkPermission('drug-disease-map', 'delete');

    if ($deleteLayer === 'layer1') {
        $table = 'clinic_map_layer_1_cat_to_cat';
    } elseif ($deleteLayer === 'layer2') {
        $table = 'clinic_map_layer_2_dis_to_cat';
    } else {
        $table = 'clinic_map_layer_3_dis_to_drug';
    }

    $ok = $db->query("UPDATE `$table` SET `is_active` = 0 WHERE `id` = '$deleteId'");

    if ($ok) {
        ddmRedirect($deleteLayer, 'delete-success');
    }

    ddmRedirect($deleteLayer, 'delete-fail');
}

/*
 * Add mapping
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (int)$request->element('add_map') === 1) {
    $clinicUserInfo->checkPermission('drug-disease-map', 'add');

    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $layer = strtolower(trim((string)$request->element('layer')));
    if (!in_array($layer, array('layer1', 'layer2', 'layer3'), true)) {
        ddmRedirect('layer3', 'add-fail');
    }

    $priority = (int)$request->element('priority');
    if ($priority < 0) {
        $priority = 0;
    }
    if ($priority > 9) {
        $priority = 9;
    }

    $now = date('Y-m-d H:i:s');
    $createdBy = (int)$clinicUserId;

    if ($layer === 'layer1') {
        $diseaseCategoryId = (int)$request->element('disease_category_id');
        $drugCategoryId    = (int)$request->element('drug_category_id');

        if ($diseaseCategoryId <= 0 || $drugCategoryId <= 0) {
            ddmRedirect($layer, 'add-fail');
        }

        $sql = "
            INSERT INTO `clinic_map_layer_1_cat_to_cat`
                (`disease_category_id`, `drug_category_id`, `priority`, `is_active`, `created_by`, `created_at`)
            VALUES
                ('$diseaseCategoryId', '$drugCategoryId', '$priority', 1, '$createdBy', '$now')
            ON DUPLICATE KEY UPDATE
                `priority` = VALUES(`priority`),
                `is_active` = 1,
                `updated_at` = NOW()
        ";
    } elseif ($layer === 'layer2') {
        $diseaseId      = (int)$request->element('disease_id');
        $drugCategoryId = (int)$request->element('drug_category_id');

        if ($diseaseId <= 0 || $drugCategoryId <= 0) {
            ddmRedirect($layer, 'add-fail');
        }

        $sql = "
            INSERT INTO `clinic_map_layer_2_dis_to_cat`
                (`disease_id`, `drug_category_id`, `priority`, `is_active`, `created_by`, `created_at`)
            VALUES
                ('$diseaseId', '$drugCategoryId', '$priority', 1, '$createdBy', '$now')
            ON DUPLICATE KEY UPDATE
                `priority` = VALUES(`priority`),
                `is_active` = 1,
                `updated_at` = NOW()
        ";
    } else {
        $diseaseId = (int)$request->element('disease_id');
        $drugId    = (int)$request->element('drug_id');

        if ($diseaseId <= 0 || $drugId <= 0) {
            ddmRedirect($layer, 'add-fail');
        }

        $sql = "
            INSERT INTO `clinic_map_layer_3_dis_to_drug`
                (`disease_id`, `drug_id`, `priority`, `is_active`, `created_by`, `created_at`)
            VALUES
                ('$diseaseId', '$drugId', '$priority', 1, '$createdBy', '$now')
            ON DUPLICATE KEY UPDATE
                `priority` = VALUES(`priority`),
                `is_active` = 1,
                `updated_at` = NOW()
        ";
    }

    $ok = $db->query($sql);

    if ($ok) {
        ddmRedirect($layer, 'add-success');
    }

    ddmRedirect($layer, 'add-fail');
}

/*
 * Options
 */
$disCatRows = ddmFetchAll("
    SELECT `id`, `category_name`
    FROM `clinic_disease_categories`
    WHERE `is_active` = 1
    ORDER BY `category_name` ASC
");

$drugCatRows = ddmFetchAll("
    SELECT `id`, `category_name`
    FROM `clinic_drug_categories`
    WHERE `is_active` = 1
    ORDER BY `category_name` ASC
");

$diseaseRows = ddmFetchAll("
    SELECT `id`, `icd_code`, `disease_name`
    FROM `clinic_diseases`
    WHERE `is_active` = 1
    ORDER BY `disease_name` ASC
");

$drugRows = ddmFetchAll("
    SELECT `id`, `drug_name`, `strength`
    FROM `clinic_drugs`
    WHERE `is_active` = 1
    ORDER BY `drug_name` ASC
");

$disCatOptions = array();
foreach ($disCatRows as $r) {
    $disCatOptions[] = array(
        '_id' => (int)$r['id'],
        'name' => trim((string)$r['category_name'])
    );
}

$drugCatOptions = array();
foreach ($drugCatRows as $r) {
    $drugCatOptions[] = array(
        '_id' => (int)$r['id'],
        'name' => trim((string)$r['category_name'])
    );
}

$diseaseOptions = array();
foreach ($diseaseRows as $r) {
    $label = trim((string)$r['disease_name']);
    $icd = trim((string)$r['icd_code']);

    if ($icd !== '') {
        $label = $icd . ' - ' . $label;
    }

    $diseaseOptions[(int)$r['id']] = $label;
}

$drugOptions = array();
foreach ($drugRows as $r) {
    $label = trim((string)$r['drug_name']);
    $strength = trim((string)$r['strength']);

    if ($strength !== '') {
        $label .= ' - ' . $strength;
    }

    $drugOptions[(int)$r['id']] = $label;
}

/*
 * Stats
 */
$stats = array(
    'layer1' => ddmFetchCount('clinic_map_layer_1_cat_to_cat'),
    'layer2' => ddmFetchCount('clinic_map_layer_2_dis_to_cat'),
    'layer3' => ddmFetchCount('clinic_map_layer_3_dis_to_drug'),
);

$allowedIpp = array(5, 10, 15, 20, 25, 50, 100, 200, 500);

$items_per_page = $request->element('ipp')
    ? (int)$request->element('ipp')
    : DEFAULT_ADMIN_ROWS_PER_PAGE;

if (!in_array($items_per_page, $allowedIpp)) {
    $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE;
}

$page = (int)$request->element('pg', 1);

if ($page <= 0) {
    $page = 1;
}

$template->assign('ipp', $items_per_page);
$template->assign('pg', $page);

$totalRows = isset($stats[$tab]) ? (int)$stats[$tab] : 0;
$totalPages = (int)ceil($totalRows / $items_per_page);

if ($totalPages <= 0) {
    $totalPages = 1;
}

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $items_per_page;
/*
 * Rows layer 1
 */
$layer1Rows = ddmFetchAll("
    SELECT
        m.`id`,
        m.`priority`,
        dc.`category_name` AS disease_cat_name,
        gc.`category_name` AS drug_cat_name
    FROM `clinic_map_layer_1_cat_to_cat` m
    INNER JOIN `clinic_disease_categories` dc
        ON dc.`id` = m.`disease_category_id`
    INNER JOIN `clinic_drug_categories` gc
        ON gc.`id` = m.`drug_category_id`
    WHERE m.`is_active` = 1
    ORDER BY m.`priority` DESC, dc.`category_name` ASC, gc.`category_name` ASC
LIMIT $offset, $items_per_page
");

$layer1Data = array();
foreach ($layer1Rows as $r) {
    $layer1Data[] = array(
        '_id' => (int)$r['id'],
        'disease_cat_name' => trim((string)$r['disease_cat_name']),
        'drug_cat_name' => trim((string)$r['drug_cat_name']),
        'priority' => (int)$r['priority'],
    );
}

/*
 * Rows layer 2
 */
$layer2Rows = ddmFetchAll("
    SELECT
        m.`id`,
        m.`priority`,
        d.`icd_code`,
        d.`disease_name`,
        gc.`category_name` AS drug_cat_name
    FROM `clinic_map_layer_2_dis_to_cat` m
    INNER JOIN `clinic_diseases` d
        ON d.`id` = m.`disease_id`
    INNER JOIN `clinic_drug_categories` gc
        ON gc.`id` = m.`drug_category_id`
    WHERE m.`is_active` = 1
    ORDER BY m.`priority` DESC, d.`disease_name` ASC, gc.`category_name` ASC
LIMIT $offset, $items_per_page
");

$layer2Data = array();
foreach ($layer2Rows as $r) {
    $name = trim((string)$r['disease_name']);
    $icd = trim((string)$r['icd_code']);

    if ($icd !== '') {
        $name = $icd . ' - ' . $name;
    }

    $layer2Data[] = array(
        '_id' => (int)$r['id'],
        'disease_name' => $name,
        'drug_cat_name' => trim((string)$r['drug_cat_name']),
        'priority' => (int)$r['priority'],
    );
}

/*
 * Rows layer 3
 */
$layer3Rows = ddmFetchAll("
    SELECT
        m.`id`,
        m.`priority`,
        d.`icd_code`,
        d.`disease_name`,
        dr.`drug_name`,
        dr.`strength`,
        dr.`unit`
    FROM `clinic_map_layer_3_dis_to_drug` m
    INNER JOIN `clinic_diseases` d
        ON d.`id` = m.`disease_id`
    INNER JOIN `clinic_drugs` dr
        ON dr.`id` = m.`drug_id`
    WHERE m.`is_active` = 1
    ORDER BY m.`priority` DESC, d.`disease_name` ASC, dr.`drug_name` ASC
LIMIT $offset, $items_per_page
");

$layer3Data = array();
foreach ($layer3Rows as $r) {
    $diseaseName = trim((string)$r['disease_name']);
    $icd = trim((string)$r['icd_code']);

    if ($icd !== '') {
        $diseaseName = $icd . ' - ' . $diseaseName;
    }

    $drugName = trim((string)$r['drug_name']);
    $strength = trim((string)$r['strength']);

    if ($strength !== '') {
        $drugName .= ' - ' . $strength;
    }

    $layer3Data[] = array(
        '_id' => (int)$r['id'],
        'disease_name' => $diseaseName,
        'drug_name' => $drugName,
        'unit' => trim((string)$r['unit']),
        'priority' => (int)$r['priority'],
    );
}
$rows = $totalRows;
$pages = $totalPages;

$baseParams = 'op=clinic_admin'
    . '&act=drug-disease-map'
    . '&mod=list'
    . '&tab=' . urlencode($tab)
    . '&ipp=' . (int)$items_per_page;

$pagerUrl = '/admin.php?' . $baseParams . '&pg=';

$rowsPageUrl = '/admin.php?op=clinic_admin'
    . '&act=drug-disease-map'
    . '&mod=list'
    . '&tab=' . urlencode($tab)
    . '&pg=1'
    . '&ipp=';

$template->assign('optionPager', optionPager($pagerUrl, $pages, $page));
$template->assign('optionRowsPerPage', optionRowsPerPage($items_per_page));
$template->assign('rowsPageUrl', $rowsPageUrl);

$template->assign('pagerUrlFirst', $pagerUrl . 1);
$template->assign('pagerUrlPrev', $pagerUrl . max(1, $page - 1));
$template->assign('pagerUrlNext', $pagerUrl . min($pages, $page + 1));
$template->assign('pagerUrlLast', $pagerUrl . $pages);

$template->assign('rows', $rows);
$template->assign('pages', $pages);
$template->assign('rowsPages', array(
    'rows' => $rows,
    'pages' => $pages
));
/*
 * Assign
 */
$template->assign('can_edit', $canEdit);
$template->assign('tab', $tab);
$template->assign('map_base_url', $mapBaseUrl);

$template->assign('dis_cat_options', $disCatOptions);
$template->assign('drug_cat_options', $drugCatOptions);
$template->assign('disease_options', $diseaseOptions);
$template->assign('drug_options', $drugOptions);

$template->assign('stats', $stats);
$template->assign('layer1_rows', $layer1Data);
$template->assign('layer2_rows', $layer2Data);
$template->assign('layer3_rows', $layer3Data);

$templateFile = 'drug-disease-map.tpl.html';