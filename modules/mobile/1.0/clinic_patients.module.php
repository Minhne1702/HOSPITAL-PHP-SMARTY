<?php
header('Content-Type: application/json; charset=utf-8');

global $amessages;

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'includes/clinic_admin/functions.inc.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

if (!isset($amessages) || !is_array($amessages)) {
    $amessages = array();
}

$act = trim((string)$request->element('action'));
if ($act == '') {
    $act = trim((string)$request->element('act'));
}
$userId = (int)$request->element('user_id');
$role = strtolower(trim((string)$request->element('role')));

if ($userId <= 0) {
    echo json_encode(array(
        'error' => 1,
        'message' => $amessages['clinic_user_invalid'] ?? '',
        'data' => array()
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($act == 'list') {
    if (!in_array($role, array('admin', 'receptionist'), true)) {
        echo json_encode(array(
            'error' => 1,
            'message' => $amessages['clinic_patient_no_list_permission'] ?? '',
            'data' => array()
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $q = trim((string)$request->element('q'));
    $gender = trim((string)$request->element('gender'));
    $status = trim((string)$request->element('status'));
    $limit = (int)$request->element('limit');

    $result = clinicApiGetPatients($q, $gender, $status, $limit);

    echo json_encode(array(
        'error' => $result['success'] ? 0 : 1,
        'message' => $result['message'],
        'data' => $result
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($act == 'view') {
    $patientId = (int)$request->element('id');

    $result = clinicApiGetPatientDetail($patientId);

    echo json_encode(array(
        'error' => $result['success'] ? 0 : 1,
        'message' => $result['message'],
        'data' => $result
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($act == 'history') {
    $patientId = (int)$request->element('id');

    $result = clinicApiGetPatientHistory($patientId);

    echo json_encode(array(
        'error' => $result['success'] ? 0 : 1,
        'message' => $result['message'],
        'data' => $result
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($act == 'create') {
    if (!in_array($role, array('admin', 'receptionist'), true)) {
        echo json_encode(array(
            'error' => 1,
            'message' => $amessages['clinic_patient_no_create_permission'] ?? '',
            'data' => array()
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $input = array(
        'full_name' => trim((string)$request->element('full_name')),
        'phone' => trim((string)$request->element('phone')),
        'email' => trim((string)$request->element('email')),
        'birth_date' => trim((string)$request->element('birth_date')),
        'gender' => trim((string)$request->element('gender')),
        'cccd' => trim((string)$request->element('cccd')),
        'bhyt_code' => trim((string)$request->element('bhyt_code')),
        'address' => trim((string)$request->element('address')),
        'medical_history' => trim((string)$request->element('medical_history')),
        'drug_allergies' => trim((string)$request->element('drug_allergies')),
        'password' => (string)$request->element('password'),
        'confirm_password' => (string)$request->element('confirm_password')
    );

    $result = clinicApiCreatePatient($input, $userId);

    echo json_encode(array(
        'error' => $result['success'] ? 0 : 1,
        'message' => $result['message'],
        'data' => $result
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($act == 'update') {
    if (!in_array($role, array('admin', 'receptionist'), true)) {
        echo json_encode(array(
            'error' => 1,
            'message' => $amessages['clinic_patient_no_update_permission'] ?? '',
            'data' => array()
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $patientId = (int)$request->element('id');

    $input = array(
        'full_name' => trim((string)$request->element('full_name')),
        'phone' => trim((string)$request->element('phone')),
        'email' => trim((string)$request->element('email')),
        'birth_date' => trim((string)$request->element('birth_date')),
        'gender' => trim((string)$request->element('gender')),
        'cccd' => trim((string)$request->element('cccd')),
        'bhyt_code' => trim((string)$request->element('bhyt_code')),
        'address' => trim((string)$request->element('address')),
        'medical_history' => trim((string)$request->element('medical_history')),
        'drug_allergies' => trim((string)$request->element('drug_allergies'))
    );

    $result = clinicApiUpdatePatient($patientId, $input, $userId);

    echo json_encode(array(
        'error' => $result['success'] ? 0 : 1,
        'message' => $result['message'],
        'data' => $result
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($act == 'delete') {
    if ($role != 'admin') {
        echo json_encode(array(
            'error' => 1,
            'message' => $amessages['clinic_patient_no_delete_permission'] ?? '',
            'data' => array()
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $patientId = (int)$request->element('id');

    $result = clinicApiDeletePatient($patientId, $userId);

    echo json_encode(array(
        'error' => $result['success'] ? 0 : 1,
        'message' => $result['message'],
        'data' => $result
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

echo json_encode(array(
    'error' => 1,
    'message' => $amessages['clinic_request_invalid'] ?? '',
    'data' => array()
), JSON_UNESCAPED_UNICODE);
exit;