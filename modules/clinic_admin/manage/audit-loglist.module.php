<?php
/*************************************************************************
Audit Log
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd  
Last updated: Mon May 18 2026
Coder: 
**************************************************************************/

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'includes/admin/functions.inc.php';

global $clinicUserInfo, $amessages, $template, $request;



$clinicUserInfo->checkPermission('audit-log', 'view');

# Top navigation
$topNav = array(
    $amessages['dash_board'] => '/' . clinicAdminScript() . '?op=dashboard',
    $amessages['manage_website'] => '/' . clinicAdminScript() . '?op=manage',
    $amessages['manage_audit_log'] => '/' . clinicAdminScript() . '?op=manage&act=audit-log',
    $amessages['list_item'] => ''
);
$template->assign('topNav', $topNav);

# Tabs
$tabLink = '/' . clinicAdminScript() . '?op=manage&act=audit-log';
$listTabs = array(
    $amessages['list_item'] => $tabLink . '&mod=list'
);
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 1);

# Allowed sort keys - prevent SQL injection
$allow_sort_keys = array('id', 'user_id', 'action', 'entity_type', 'created_at');

$sort_key = $request->element('sk', 'id');
if (!in_array($sort_key, $allow_sort_keys)) {
    $sort_key = 'id';
}
$template->assign('sk', $sort_key);

$sort_direction = $request->element('sd', 'DESC');
$template->assign('sd', $sort_direction);

include_once ROOT_PATH . 'classes/dao/clinic_auditlogs.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';

$auditLogsDao = new ClinicAuditLogs();
$usersDao = new ClinicUsers();



$filter = array(
    'q'           => trim((string)$request->element('q')),
    'action_type' => strtolower(trim((string)$request->element('action_type'))),
    'user_role'   => strtolower(trim((string)$request->element('user_role'))),
    'date_from'   => trim((string)$request->element('date_from')),
    'date_to'     => trim((string)$request->element('date_to')),
    'outcome'     => strtolower(trim((string)$request->element('outcome'))),
);

$exportAction = isset($_GET['action'])
    ? trim((string)$_GET['action'])
    : trim((string)$request->element('action'));

if ($exportAction == 'export') {
    @set_time_limit(60);

    $df = isset($_GET['date_from'])
    ? trim((string)$_GET['date_from'])
    : trim((string)$filter['date_from']);

$dt = isset($_GET['date_to'])
    ? trim((string)$_GET['date_to'])
    : trim((string)$filter['date_to']);

$filter['date_from'] = $df;
$filter['date_to'] = $dt;

    if ($df === '' || $dt === '') {
        die('Vui lòng chọn đầy đủ ngày bắt đầu và ngày kết thúc trước khi xuất Excel.');
    }

    $t1 = strtotime($df);
    $t2 = strtotime($dt);

    if (!$t1 || !$t2) {
        die('Ngày xuất Excel không hợp lệ.');
    }

    if ($t1 > $t2) {
        $tmp = $df;
        $df = $dt;
        $dt = $tmp;

        $filter['date_from'] = $df;
        $filter['date_to'] = $dt;

        $t1 = strtotime($df);
        $t2 = strtotime($dt);
    }

    $days = (int)floor(($t2 - $t1) / 86400);

    if ($days > 30) {
        die('Chỉ được xuất Excel tối đa trong khoảng 30 ngày để tránh quá tải server.');
    }

    $exportLimit = 5000;

    $builtExport = clinicAuditLogApplyFiltersAndFetch(
        $auditLogsDao,
        $usersDao,
        $filter,
        $exportLimit
    );

    $exportLogs = isset($builtExport['logs']) && is_array($builtExport['logs'])
        ? $builtExport['logs']
        : array();

    $filename = 'audit-log-' . $df . '-to-' . $dt . '.xls';

    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "\xEF\xBB\xBF";

    echo '<table border="1">';
    echo '<tr>';
    echo '<th colspan="8">Audit Log từ ' . htmlspecialchars($df, ENT_QUOTES, 'UTF-8') . ' đến ' . htmlspecialchars($dt, ENT_QUOTES, 'UTF-8') . ' - tối đa ' . $exportLimit . ' dòng</th>';
    echo '</tr>';

    echo '<tr>';
    echo '<th>ID</th>';
    echo '<th>Thời gian</th>';
    echo '<th>Người dùng</th>';
    echo '<th>Vai trò</th>';
    echo '<th>Hành động</th>';
    echo '<th>Kết quả</th>';
    echo '<th>IP</th>';
    echo '<th>Thiết bị</th>';
    echo '</tr>';

    foreach ($exportLogs as $log) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars(isset($log['_id']) ? $log['_id'] : '', ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars(isset($log['created_at']) ? $log['created_at'] : '', ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars(isset($log['user_name']) ? $log['user_name'] : '', ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars(isset($log['user_role_vi']) ? $log['user_role_vi'] : '', ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars(isset($log['action_label_vi']) ? $log['action_label_vi'] : '', ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars(isset($log['outcome_label_vi']) ? $log['outcome_label_vi'] : '', ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars(isset($log['ip']) ? $log['ip'] : '', ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars(isset($log['device']) ? $log['device'] : '', ENT_QUOTES, 'UTF-8') . '</td>';
        echo '</tr>';
    }

    echo '</table>';
    exit;
}

$allowedIpp = array(5, 10, 15, 20, 25, 50, 100, 200, 500);

$items_per_page = $request->element('ipp')
    ? (int)$request->element('ipp')
    : DEFAULT_ADMIN_ROWS_PER_PAGE;

if (!in_array($items_per_page, $allowedIpp)) {
    $items_per_page = DEFAULT_ADMIN_ROWS_PER_PAGE;
}

$page = $request->element('pg') ? (int)$request->element('pg') : 1;

if ($page < 1) {
    $page = 1;
}

$template->assign('ipp', $items_per_page);
$template->assign('pg', $page);

$builtAll = clinicAuditLogApplyFiltersAndFetch($auditLogsDao, $usersDao, $filter, 10000);

$allLogs = isset($builtAll['logs']) && is_array($builtAll['logs'])
    ? $builtAll['logs']
    : array();

$totalRows = count($allLogs);

$pages = ($items_per_page > 0)
    ? (int)ceil($totalRows / $items_per_page)
    : 1;

if ($pages < 1) {
    $pages = 1;
}

if ($page > $pages) {
    $page = $pages;
}

$offset = ($page - 1) * $items_per_page;

$built = $builtAll;
$built['logs'] = array_slice($allLogs, $offset, $items_per_page);

$start_num = ($page - 1) * $items_per_page + 1;

$template->assign('startNum', $start_num);
$template->assign('rows', $totalRows);
$template->assign('pages', $pages);
$template->assign('rowsPages', array(
    'rows' => $totalRows,
    'pages' => $pages
));

$baseParams = 'op=clinic_admin'
    . '&act=audit-log'
    . '&mod=list'
    . '&q=' . urlencode($filter['q'])
    . '&action_type=' . urlencode($filter['action_type'])
    . '&user_role=' . urlencode($filter['user_role'])
    . '&date_from=' . urlencode($filter['date_from'])
    . '&date_to=' . urlencode($filter['date_to'])
    . '&outcome=' . urlencode($filter['outcome'])
    . '&ipp=' . (int)$items_per_page;

$pagerUrl = '/admin.php?' . $baseParams . '&pg=';

$rowsPageUrl = '/admin.php?op=clinic_admin'
    . '&act=audit-log'
    . '&mod=list'
    . '&q=' . urlencode($filter['q'])
    . '&action_type=' . urlencode($filter['action_type'])
    . '&user_role=' . urlencode($filter['user_role'])
    . '&date_from=' . urlencode($filter['date_from'])
    . '&date_to=' . urlencode($filter['date_to'])
    . '&outcome=' . urlencode($filter['outcome'])
    . '&pg=1'
    . '&ipp=';

$template->assign('optionPager', optionPager($pagerUrl, $pages, $page));
$template->assign('optionRowsPerPage', optionRowsPerPage($items_per_page));
$template->assign('rowsPageUrl', $rowsPageUrl);

$template->assign('pagerUrlFirst', $pagerUrl . 1);
$template->assign('pagerUrlPrev', $pagerUrl . max(1, $page - 1));
$template->assign('pagerUrlNext', $pagerUrl . min($pages, $page + 1));
$template->assign('pagerUrlLast', $pagerUrl . $pages);

$template->assign('logs', $built['logs']);
$template->assign('filter', $built['filter']);
$template->assign('audit_log_count', $totalRows);
$template->assign('audit_log_row_cap', $items_per_page);
$template->assign('audit_log_clear_url', function_exists('clinicAdminUrl') ? clinicAdminUrl('role=admin&page=audit-log') : '');
$template->assign('audit_log_export_url', '/admin.php?op=clinic_admin&act=audit-log&mod=list&action=export'
    . '&q=' . urlencode($filter['q'])
    . '&action_type=' . urlencode($filter['action_type'])
    . '&user_role=' . urlencode($filter['user_role'])
    . '&outcome=' . urlencode($filter['outcome'])
    . '&date_from=' . urlencode($filter['date_from'])
    . '&date_to=' . urlencode($filter['date_to'])
);

$templateFile = 'audit-log.tpl.html';