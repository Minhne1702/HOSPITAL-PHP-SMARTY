<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

date_default_timezone_set('Asia/Ho_Chi_Minh');

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', __DIR__ . '/');
}
include_once ROOT_PATH . 'includes/config.inc.php';
include_once ROOT_PATH . 'includes/constant.inc.php';
include_once ROOT_PATH . 'includes/functions.inc.php';
include_once ROOT_PATH . 'includes/admin/functions.inc.php';
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

include_once ROOT_PATH . 'classes/database/mysql.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_notifications.class.php';

$result = runClinicAppointmentReminderCron(24, 50);

echo 'Done. Sent=' . $result['sent'] . ', Failed=' . $result['failed'] . ', Skipped=' . $result['skipped'];
;
