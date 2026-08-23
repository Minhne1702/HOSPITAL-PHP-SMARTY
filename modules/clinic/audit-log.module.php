<?php
$templateFile = 'audit-log.tpl.html';
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo;
$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$_roleAudit = isset($_SESSION['clinic_role']) ? strtolower((string)$_SESSION['clinic_role']) : 'guest';

if ($clinicUserId <= 0) {
    return;
}

$clinicUserInfo->checkPermission('audit-log', 'view');

if ($_roleAudit === 'admin') {
    clinicPortalRedirectManageEntity('audit-log');
}

include_once ROOT_PATH . 'classes/dao/clinic_auditlogs.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';

$auditDao = new ClinicAuditLogs();
$usersDao = new ClinicUsers();

$filterAction = trim((string)(isset($_GET['action']) ? $_GET['action'] : ''));
$filterEntity = trim((string)(isset($_GET['entity']) ? $_GET['entity'] : ''));
$filterDate   = trim((string)(isset($_GET['date']) ? $_GET['date'] : ''));

$condition = '1>0';
if ($filterAction !== '') {
    $condition .= " AND `action` = '" . addslashes($filterAction) . "'";
}
if ($filterEntity !== '') {
    $condition .= " AND `entity_type` = '" . addslashes($filterEntity) . "'";
}
if ($filterDate !== '') {
    $condition .= " AND DATE(`created_at`) = '" . addslashes($filterDate) . "'";
}

$logs = $auditDao->getObjects(1, $condition, array('created_at' => 'DESC'), 200);
$auditRows = array();
if ($logs && is_array($logs)) {
    foreach ($logs as $log) {
        $userId = method_exists($log, 'getUserId') ? (int)$log->getUserId() : 0;
        $userName = '';
        if ($userId > 0) {
            $u = $usersDao->getObject($userId);
            if ($u) {
                $userName = method_exists($u, 'getFullName') ? (string)$u->getFullName() : '';
            }
        }
        $auditRows[] = array(
            '_id'         => method_exists($log, 'getId') ? (int)$log->getId() : 0,
            'user_id'     => $userId,
            'user_name'   => $userName,
            'action'      => method_exists($log, 'getAction') ? (string)$log->getAction() : '',
            'entity_type' => method_exists($log, 'getEntityType') ? (string)$log->getEntityType() : '',
            'entity_id'   => method_exists($log, 'getEntityId') ? (int)$log->getEntityId() : 0,
            'details'     => method_exists($log, 'getDetails') ? (string)$log->getDetails() : '',
            'created_at'  => method_exists($log, 'getCreatedAt') ? (string)$log->getCreatedAt() : '',
        );
    }
}

$template->assign('audit_logs', $auditRows);
$template->assign('filter', array(
    'action' => $filterAction,
    'entity' => $filterEntity,
    'date'   => $filterDate,
));
