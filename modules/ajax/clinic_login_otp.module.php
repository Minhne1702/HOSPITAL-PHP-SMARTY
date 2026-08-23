<?php

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$action = isset($_POST['action']) ? trim($_POST['action']) : '';

if ($action == 'send') {
    $login = isset($_POST['login']) ? trim($_POST['login']) : '';

    $result = clinicApiLoginOtpSend($login);

    exit(json_encode(array(
        'success' => $result['success'],
        'message' => $result['message']
    ), JSON_UNESCAPED_UNICODE));
}

if ($action == 'verify') {
    $otpCode = isset($_POST['otp_code']) ? trim($_POST['otp_code']) : '';

    $result = clinicApiLoginOtpVerify($otpCode);

    if (!$result['success']) {
        exit(json_encode(array(
            'success' => false,
            'message' => $result['message']
        ), JSON_UNESCAPED_UNICODE));
    }

    $user = $result['user'];

    $_SESSION['clinic_user_id'] = $user->getId();
    $_SESSION['clinic_role'] = $user->getRole();
    $_SESSION['clinic_full_name'] = $user->getFullName();
    $_SESSION['clinic_email'] = $user->getEmail();
    $_SESSION['clinic_phone'] = $user->getPhone();

    exit(json_encode(array(
        'success' => true,
        'message' => $result['message'],
        'redirect' => '/dashboard'
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

exit(json_encode(array(
    'success' => false,
    'message' => $amessages['clinic_request_invalid']
), JSON_UNESCAPED_UNICODE));

?>