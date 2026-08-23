<?php

header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
$role = isset($_POST['role']) ? trim($_POST['role']) : 'patient';

$result = clinicApiGetDashboardStats($userId, $role);

if (isset($result['error']) && (string)$result['error'] === '0') {
    exit(json_encode(array(
        'success' => true,
        'message' => $result['message'],
        'data' => isset($result['data']) ? $result['data'] : array()
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

exit(json_encode(array(
    'success' => false,
    'message' => isset($result['message']) ? $result['message'] : $amessages['clinic_dashboard_data_error'],
    'data' => array()
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

?>