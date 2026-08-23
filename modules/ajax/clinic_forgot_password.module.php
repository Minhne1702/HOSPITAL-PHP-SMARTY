<?php

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$email = isset($_POST['email']) ? trim($_POST['email']) : '';

$result = clinicApiForgotPassword($email);

if (!$result['success']) {
    exit(json_encode(array(
        'success' => false,
        'message' => $result['message']
    ), JSON_UNESCAPED_UNICODE));
}

exit(json_encode(array(
    'success' => true,
    'message' => $result['message'],
    'redirect' => '/login'
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

?>