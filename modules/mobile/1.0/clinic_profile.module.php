<?php

header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$action = trim((string)$request->element('action'));
$userId = (int)$request->element('user_id');
$role = trim((string)$request->element('role'));

if ($userId <= 0) {
    exit(json_encode(array(
        'error' => 1,
        'message' => $amessages['clinic_login_required'],
        'data' => array()
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

if ($action === 'get') {
    $result = clinicApiGetProfile($userId);

    exit(json_encode(array(
        'error' => $result['success'] ? 0 : 1,
        'message' => $result['message'],
        'data' => isset($result['data']) ? $result['data'] : array()
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

if ($action === 'update_info' || $action === 'info') {
    $data = array(
        'full_name' => trim((string)$request->element('full_name')),
        'phone' => trim((string)$request->element('phone')),
        'specialty' => trim((string)$request->element('specialty')),
        'degree' => trim((string)$request->element('degree')),
        'bio' => trim((string)$request->element('bio')),
        'birthday' => trim((string)$request->element('birthday')),
        'birth_date' => trim((string)$request->element('birth_date')),
        'gender' => trim((string)$request->element('gender')),
        'cccd' => trim((string)$request->element('cccd')),
        'bhyt_code' => trim((string)$request->element('bhyt_code')),
        'address' => trim((string)$request->element('address')),
        'medical_history' => trim((string)$request->element('medical_history')),
        'drug_allergies' => trim((string)$request->element('drug_allergies'))
    );

    $result = clinicApiUpdateProfileInfo($userId, $role, $data);

    exit(json_encode(array(
        'error' => $result['success'] ? 0 : 1,
        'message' => $result['message'],
        'data' => isset($result['data']) ? $result['data'] : array()
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

if ($action === 'health') {
    $result = clinicApiUpdatePatientHealth(
        $userId,
        trim((string)$request->element('medical_history'))
    );

    exit(json_encode(array(
        'error' => $result['success'] ? 0 : 1,
        'message' => $result['message'],
        'data' => array()
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

if ($action === 'allergy') {
    $result = clinicApiUpdatePatientAllergy(
        $userId,
        trim((string)$request->element('drug_allergies'))
    );

    exit(json_encode(array(
        'error' => $result['success'] ? 0 : 1,
        'message' => $result['message'],
        'data' => array()
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

if ($action === 'security' || $action === 'change_password') {
    $data = array(
        'current_password' => trim((string)$request->element('current_password')),
        'new_password' => trim((string)$request->element('new_password')),
        'confirm_password' => trim((string)$request->element('confirm_password'))
    );

    $result = clinicApiChangeProfilePassword($userId, $data);

    exit(json_encode(array(
        'error' => $result['success'] ? 0 : 1,
        'message' => $result['message'],
        'data' => array(
            'field' => isset($result['field']) ? $result['field'] : ''
        )
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

exit(json_encode(array(
    'error' => 1,
    'message' => $amessages['clinic_profile_invalid_action'],
    'data' => array()
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

?>