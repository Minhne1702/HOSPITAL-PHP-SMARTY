<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

include_once(ROOT_PATH . 'modules/mobile/functions/send_notification.php');

// $deviceToken = isset($_POST['device_token']) ? trim($_POST['device_token']) : '';
$deviceToken = 'faOrVWGdSKe4tu1ZNWM1MG:APA91bGutfOSv1T2KAtoNIeWaEsgj4LZQwLJfDJxuMhRhPgjwTPP5fjqp2VLHCQ8Ti_54AjbFQZDUOI8qwkJRSEUbBPC-2YG5xoBeJZLMJ16o-YA0YvvTq0';

if (!$deviceToken) {
    echo json_encode(array(
        'error' => 1,
        'message' => 'Thiếu device_token'
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

$data = array(
    'type' => 'appointment',
    'clinic_id' => '1',
    'user_id' => '77'
);

$result = funcSendNotification(
    'Test Clinic Notification',
    $deviceToken,
    $data
);

echo '<pre>';
print_r($result);
echo '</pre>';

exit;
