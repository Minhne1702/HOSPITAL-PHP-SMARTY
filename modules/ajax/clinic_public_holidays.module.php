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
$clinicUserInfo->checkPermission('public-holidays', 'edit');

include_once(ROOT_PATH.'classes/dao/clinic_publicholidays.class.php');
include_once(ROOT_PATH.'classes/dao/clinic_publicholidayinfo.class.php');
include_once(ROOT_PATH.'classes/data/textfilter.class.php');

$dao = new ClinicPublicHolidays();

$action = (string)($_POST['action'] ?? '');

if ($action === 'delete') {
    $delId = (int)($_POST['delete_id'] ?? 0);
    if ($delId <= 0) {
        echo json_encode([
            'success' => false,
            'field'   => 'form',
            'message' => $amessages['clinic_holiday_invalid_id'],
        ]);
        exit;
    }
    try {
        $dao->delete("`id` = '$delId'");
        echo json_encode([
            'success'  => true,
            'field'    => '',
            'message'  => $amessages['clinic_holiday_deleted'],
            'redirect' => '/admin/public-holidays',
        ]);
        exit;
    } catch (Throwable $e) {
        echo json_encode([
            'success' => false,
            'field'   => 'form',
            'message' => $amessages['clinic_holiday_delete_fail'],
        ]);
        exit;
    }
}

$mon   = (int)($_POST['holiday_month'] ?? 0);
$day   = (int)($_POST['holiday_day'] ?? 0);
$title = trim((string)($_POST['title'] ?? ''));

if ($mon < 1 || $mon > 12 || $day < 1 || $day > 31) {
    echo json_encode([
        'success' => false,
        'field'   => 'holiday_month',
        'message' => $amessages['clinic_holiday_invalid_date'],
    ]);
    exit;
}

$lastDayOfMonth = 31;
if ($mon === 2) {
    $lastDayOfMonth = 29;
} elseif (in_array($mon, [4, 6, 9, 11], true)) {
    $lastDayOfMonth = 30;
}
if ($day > $lastDayOfMonth) {
    $msg = sprintf($amessages['clinic_holiday_month_max_days'], $mon, $lastDayOfMonth);
    if ($mon === 2) {
        $msg .= $amessages['clinic_holiday_feb_leap_note'];
    }
    echo json_encode([
        'success' => false,
        'field'   => 'holiday_day',
        'message' => $msg,
    ]);
    exit;
}

if (!checkdate($mon, $day, 2020)) {
    echo json_encode([
        'success' => false,
        'field'   => 'holiday_day',
        'message' => $amessages['clinic_holiday_invalid_calendar'],
    ]);
    exit;
}

if ($title === '') {
    $title = 'Ngày lễ';
}

try {
    $existing = $dao->getByMonthDay($mon, $day);
    if ($existing && is_object($existing) && (int)$existing->getId() > 0) {
        echo json_encode([
            'success' => false,
            'field'   => 'holiday_month',
            'message' => $amessages['clinic_holiday_duplicate'],
        ]);
        exit;
    }

    $textFilter = new TextFilter();
    $slugInput = $title;
    $slug = $textFilter->urlize($slugInput, false, '-');
    if ($slug === '') $slug = 'item';
    $i = 0; $dup = 1;
    while ($dup) {
        $test = $slug . ($i ? '-' . $i : '');
        $dup = $dao->checkDuplicate($test, 'slug');
        if ($dup) $i++;
    }
    $slug .= $i ? '-' . $i : '';

    $info = new ClinicPublicHolidayInfo($mon, $day, $title, 1, date('Y-m-d H:i:s'), 0, $slug);
    $newId = $dao->addData($info);

    echo json_encode([
        'success' => true,
        'field'   => '',
        'message' => $amessages['clinic_holiday_added'],
        'redirect' => '/admin/public-holidays',
    ]);
    exit;
} catch (Throwable $e) {
    error_log('[public-holidays-ajax] ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'field'   => 'form',
        'message' => $amessages['clinic_holiday_db_error'],
    ]);
    exit;
}
exit;
