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
$clinicUserInfo->checkPermission('settings', 'edit');

clinicSettingSet('clinic_name', $clinicName);
clinicSettingSet('hotline', trim((string)(isset($_POST['hotline']) ? $_POST['hotline'] : '')));
$tab = strtolower(trim((string)(isset($_POST['tab']) ? $_POST['tab'] : 'general')));

if ($tab === 'general') {
    $clinicName = trim((string)(isset($_POST['clinic_name']) ? $_POST['clinic_name'] : ''));
    clinicSettingSet('clinic_name',  $clinicName);
    clinicSettingSet('hotline',      trim((string)(isset($_POST['hotline'])     ? $_POST['hotline']     : '')));
    clinicSettingSet('address',      trim((string)(isset($_POST['address'])     ? $_POST['address']     : '')));
    clinicSettingSet('email',        trim((string)(isset($_POST['email'])       ? $_POST['email']       : '')));
    clinicSettingSet('website',      trim((string)(isset($_POST['website'])     ? $_POST['website']     : '')));
    clinicSettingSet('description',  trim((string)(isset($_POST['description']) ? $_POST['description'] : '')));
    echo json_encode([
        'success' => true,
        'field'   => '',
        'message' => $amessages['clinic_settings_saved_general'],
    ]);
    exit;
}

if ($tab === 'schedule') {
    $days = ['monday','tuesday','wednesday','thursday','friday','saturday','sunday'];
    foreach ($days as $day) {
        clinicSettingSet("open_{$day}",      isset($_POST["open_{$day}"]) ? '1' : '0');
        clinicSettingSet("open_from_{$day}", trim((string)(isset($_POST["open_from_{$day}"]) ? $_POST["open_from_{$day}"] : '07:30')));
        clinicSettingSet("open_to_{$day}",   trim((string)(isset($_POST["open_to_{$day}"])   ? $_POST["open_to_{$day}"]   : '17:00')));
    }
    echo json_encode([
        'success' => true,
        'field'   => '',
        'message' => $amessages['clinic_settings_saved_schedule'],
    ]);
    exit;
}

if ($tab === 'appointment') {
    clinicSettingSet('default_duration',      (int)(isset($_POST['default_duration'])      ? $_POST['default_duration']      : 30));
    clinicSettingSet('max_patients_per_day',  (int)(isset($_POST['max_patients_per_day'])  ? $_POST['max_patients_per_day']  : 30));
    clinicSettingSet('advance_booking_days',  (int)(isset($_POST['advance_booking_days'])  ? $_POST['advance_booking_days']  : 30));
    clinicSettingSet('cancel_before_hours',   (int)(isset($_POST['cancel_before_hours'])   ? $_POST['cancel_before_hours']   : 2));
    clinicSettingSet('auto_confirm',          isset($_POST['auto_confirm']) ? '1' : '0');
    echo json_encode([
        'success' => true,
        'field'   => '',
        'message' => $amessages['clinic_settings_saved_appointment'],
    ]);
    exit;
}

if ($tab === 'notification') {
    clinicSettingSet('notify_sms',    isset($_POST['notify_sms'])    ? '1' : '0');
    clinicSettingSet('notify_email',  isset($_POST['notify_email'])  ? '1' : '0');
    clinicSettingSet('reminder_1h',   isset($_POST['reminder_1h'])   ? '1' : '0');
    clinicSettingSet('reminder_24h',  isset($_POST['reminder_24h'])  ? '1' : '0');
    clinicSettingSet('sms_api_key',   trim((string)(isset($_POST['sms_api_key']) ? $_POST['sms_api_key'] : '')));
    echo json_encode([
        'success' => true,
        'field'   => '',
        'message' => $amessages['clinic_settings_saved_notification'],
    ]);
    exit;
}

if ($tab === 'security') {
    clinicSettingSet('mfa_admin',          isset($_POST['mfa_admin'])  ? '1' : '0');
    clinicSettingSet('mfa_doctor',         isset($_POST['mfa_doctor']) ? '1' : '0');
    clinicSettingSet('session_timeout',    (int)(isset($_POST['session_timeout'])    ? $_POST['session_timeout']    : 60));
    clinicSettingSet('max_login_attempts', (int)(isset($_POST['max_login_attempts']) ? $_POST['max_login_attempts'] : 5));
    echo json_encode([
        'success' => true,
        'field'   => '',
        'message' => $amessages['clinic_settings_saved_security'],
    ]);
    exit;
}

echo json_encode([
    'success' => false,
    'field'   => 'tab',
    'message' => $amessages['clinic_settings_invalid_tab'],
]);
exit;