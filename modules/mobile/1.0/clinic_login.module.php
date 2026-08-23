<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$password = trim($request->element("password"));
$username = trim($request->element("username"));

$token = trim($request->element("token"));
if ($token == '') {
    $token = trim($request->element("device_token"));
}

$result = clinicApiLoginCheck($username, $password);

if (!$result['success']) {
    exit(json_encode(array(
        'error' => 1,
        'message' => $result['message'],
        'data' => array(
            'field' => $result['field']
        )
    ), JSON_UNESCAPED_UNICODE));
}

$user = $result['user'];

clinicApiSaveDeviceToken($user, $token);

$clinicUsersDao = new ClinicUsers();
$user = $clinicUsersDao->getObject($user->getId());

$data = clinicApiUserData($user);

exit(json_encode(array(
    'error' => 0,
    'message' => $result['message'],
    'data' => $data
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));