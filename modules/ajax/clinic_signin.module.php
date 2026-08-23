<?php
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'includes/functions.inc.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$action = isset($_POST['action']) ? trim($_POST['action']) : '';

if ($action == 'send_otp') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';

    $result = clinicApiSigninSendOtp($email, $phone);

    $response = array(
        'success' => $result['success'],
        'message' => $result['message']
    );

    if (!$result['success'] && defined('DEBUG') && DEBUG && !empty($result['mail_error'])) {
        $response['mail_error'] = $result['mail_error'];
    }
    exit(json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

if ($action == 'create') {
    $result = clinicApiSigninCreate($_POST);

    if (!$result['success']) {
        exit(json_encode(array(
            'success' => false,
            'message' => $result['message']
        ), JSON_UNESCAPED_UNICODE));
    }

    $newUser = $result['user'];

    if ($newUser) {
        $_SESSION['clinic_user_id'] = $newUser->getId();
        $_SESSION['clinic_role'] = $newUser->getRole();
        $_SESSION['clinic_full_name'] = $newUser->getFullName();
        $_SESSION['clinic_email'] = $newUser->getEmail();
        $_SESSION['clinic_phone'] = $newUser->getPhone();
    }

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
