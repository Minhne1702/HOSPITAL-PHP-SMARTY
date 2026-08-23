<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    $postedSessionName = isset($_POST['session_name']) ? trim($_POST['session_name']) : '';
    $postedSessionId = isset($_POST['session_id']) ? trim($_POST['session_id']) : '';

    if ($postedSessionName !== '' && preg_match('/^[A-Za-z0-9,-]{1,128}$/', $postedSessionName)) {
        session_name($postedSessionName);
    }

    if ($postedSessionId !== '' && preg_match('/^[A-Za-z0-9,-]{16,128}$/', $postedSessionId)) {
        session_id($postedSessionId);
    }

    session_start();
}

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'includes/functions.inc.php');
include_once(ROOT_PATH . 'includes/admin/functions.inc.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');
$action = isset($_POST['action']) ? trim($_POST['action']) : '';

if ($action == 'send_otp') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    
    $result = clinicApiSigninSendOtp($email, $phone);

    if (!$result['success']) {
        $data = array(
            'session_name' => session_name(),
            'session_id' => session_id()
        );

        if (defined('DEBUG') && DEBUG && !empty($result['mail_error'])) {
            $data['mail_error'] = $result['mail_error'];
        }

        exit(json_encode(array(
            'error' => 1,
            'message' => $result['message'],
            'data' => $data
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    exit(json_encode(array(
        'error' => 0,
        'message' => $result['message'],
        'data' => array(
            'session_name' => session_name(),
            'session_id' => session_id()
        )
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

if ($action == 'create') {
    $result = clinicApiSigninCreate($_POST);

    if (!$result['success']) {
        exit(json_encode(array(
            'error' => 1,
            'message' => $result['message'],
            'data' => array()
        ), JSON_UNESCAPED_UNICODE));
    }

    $user = $result['user'];
    $data = array();

    if ($user) {
        $data = clinicApiUserData($user);
    }

    exit(json_encode(array(
        'error' => 0,
        'message' => $result['message'],
        'data' => $data
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

exit(json_encode(array(
    'error' => 1,
    'message' => $amessages['clinic_request_invalid'],
    'data' => array()
), JSON_UNESCAPED_UNICODE));

?>
