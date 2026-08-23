<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$input = array(
    'tab' => trim((string)$request->element('tab')),
    'clinic_name' => trim((string)$request->element('clinic_name')),
    'hotline' => trim((string)$request->element('hotline')),
    'address' => trim((string)$request->element('address')),
    'email' => trim((string)$request->element('email')),
    'website' => trim((string)$request->element('website')),
    'description' => trim((string)$request->element('description')),
    'default_duration' => (int)$request->element('default_duration'),
    'max_patients_per_day' => (int)$request->element('max_patients_per_day'),
    'advance_booking_days' => (int)$request->element('advance_booking_days'),
    'cancel_before_hours' => (int)$request->element('cancel_before_hours'),
    'auto_confirm' => (int)$request->element('auto_confirm'),
    'notify_sms' => (int)$request->element('notify_sms'),
    'notify_email' => (int)$request->element('notify_email'),
    'reminder_1h' => (int)$request->element('reminder_1h'),
    'reminder_24h' => (int)$request->element('reminder_24h'),
    'sms_api_key' => trim((string)$request->element('sms_api_key')),
    'mfa_admin' => (int)$request->element('mfa_admin'),
    'mfa_doctor' => (int)$request->element('mfa_doctor'),
    'session_timeout' => (int)$request->element('session_timeout'),
    'max_login_attempts' => (int)$request->element('max_login_attempts')
);

$result = clinicApiSaveSettings($input, (int)$request->element('user_id'));

echo json_encode(array(
    'error' => $result['success'] ? 0 : 1,
    'message' => $result['message'] ?? '',
    'data' => $result
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
