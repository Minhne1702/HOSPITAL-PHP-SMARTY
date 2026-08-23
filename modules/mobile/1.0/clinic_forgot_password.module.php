<?php

header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$email = isset($_POST['email']) ? trim($_POST['email']) : '';

$result = clinicApiForgotPassword($email);

if (!$result['success']) {
    exit(json_encode(array(
        'error' => 1,
        'message' => $result['message'],
        'data' => array()
    ), JSON_UNESCAPED_UNICODE));
}

exit(json_encode(array(
    'error' => 0,
    'message' => $result['message'],
    'data' => array()
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

?>