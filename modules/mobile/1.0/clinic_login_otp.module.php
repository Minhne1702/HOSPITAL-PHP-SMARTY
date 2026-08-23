<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'includes/functions.inc.php');
include_once(ROOT_PATH . 'includes/admin/functions.inc.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$action = isset($_POST['action']) ? trim($_POST['action']) : '';


$token = isset($_POST['token']) ? trim($_POST['token']) : '';

if ($action == 'send') {

    $login = isset($_POST['login']) ? trim($_POST['login']) : '';

    $result = clinicApiLoginOtpSend($login);

    if (!$result['success']) {
        exit(json_encode(array(
            'error' => 1,
            'message' => $result['message'],
            'data' => array(
                'session_name' => session_name(),
                'session_id'   => session_id()
            )
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    exit(json_encode(array(
        'error' => 0,
        'message' => $result['message'],
        'data' => array(
            'session_name' => session_name(),
            'session_id'   => session_id()
        )
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

if ($action == 'verify') {

    $otpCode = isset($_POST['otp_code']) ? trim($_POST['otp_code']) : '';

    $result = clinicApiLoginOtpVerify($otpCode);

    if (!$result['success']) {
        exit(json_encode(array(
            'error' => 1,
            'message' => $result['message'],
            'data' => array()
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    $user = $result['user'];

if ($token != '') {
    clinicApiSaveDeviceToken($user, $token);

    $clinicUsersDao = new ClinicUsers();
    $user = $clinicUsersDao->getObject($user->getId());
}

$data = clinicApiUserData($user);

    exit(json_encode(array(
        'error' => 0,
        'message' => $result['message'],
        'data' => $data
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

exit(json_encode(array(
    'error' => 1,
    'message' => 'Action không hợp lệ'
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));