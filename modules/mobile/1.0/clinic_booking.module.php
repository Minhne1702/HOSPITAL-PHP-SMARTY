<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

if (!isset($amessages) || !is_array($amessages)) {
    $amessages = array();
}

$action = trim((string)$request->element('action'));

if ($action == '') {
    $action = trim((string)$request->element('act'));
}

if ($action == 'slots') {
    $doctorId = (int)$request->element('doctor_id');
    $date     = trim((string)$request->element('date'));

    $result = clinicApiGetBookingSlots($doctorId, $date);

    if (empty($result['success'])) {
        echo json_encode(array(
            'error' => 1,
            'message' => $result['message'] ?? 'Không lấy được khung giờ.',
            'doctor_id' => $doctorId,
            'date' => $date,
            'slots' => array()
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    echo json_encode(array(
        'error' => 0,
        'message' => 'OK',
        'doctor_id' => isset($result['doctor_id']) ? (int)$result['doctor_id'] : $doctorId,
        'date' => isset($result['date']) ? $result['date'] : $date,
        'slots' => isset($result['slots']) ? $result['slots'] : array()
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($action == 'reserve') {
    $patientId = (int)$request->element('patient_id');
    $doctorId  = (int)$request->element('doctor_id');
    $slotStart = trim((string)$request->element('slot_start'));

    $result = clinicApiReserveBookingSlot($patientId, $doctorId, $slotStart, 15);

    if (empty($result['success'])) {
        echo json_encode(array(
            'error' => 1,
            'message' => $result['message'] ?? 'Không giữ được chỗ.',
            'hold_id' => 0,
            'doctor_id' => $doctorId,
            'patient_id' => $patientId,
            'slot_start' => $slotStart
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    echo json_encode(array(
        'error' => 0,
        'message' => $result['message'] ?? 'Đã giữ chỗ tạm thời.',
        'hold_id' => isset($result['hold_id']) ? (int)$result['hold_id'] : 0,
        'doctor_id' => isset($result['doctor_id']) ? (int)$result['doctor_id'] : $doctorId,
        'patient_id' => isset($result['patient_id']) ? (int)$result['patient_id'] : $patientId,
        'slot_start' => isset($result['slot_start']) ? $result['slot_start'] : $slotStart
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($action == 'create') {
    $patientId        = (int)$request->element('patient_id');
    $doctorId         = (int)$request->element('doctor_id');
    $date             = trim((string)$request->element('date'));
    $timeslotId       = (int)$request->element('timeslot_id');
    $appointmentType  = trim((string)$request->element('type'));
    $symptoms         = trim((string)$request->element('symptoms'));
    $userId           = (int)$request->element('user_id');

    if ($appointmentType == '') {
        $appointmentType = 'offline';
    }

    $result = clinicApiCreateBooking(
        $patientId,
        $doctorId,
        $date,
        $timeslotId,
        $appointmentType,
        $symptoms,
        $userId
    );

    if (empty($result['success'])) {
        echo json_encode(array(
            'error' => 1,
            'message' => $result['message'] ?? 'Không thể tạo lịch hẹn.',
            'appointment_id' => 0,
            'booking_code' => '',
            'patient_id' => $patientId,
            'doctor_id' => $doctorId,
            'date' => $date,
            'timeslot_id' => $timeslotId,
            'type' => $appointmentType,
            'symptoms' => $symptoms,
            'redirect' => ''
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    echo json_encode(array(
        'error' => 0,
        'message' => $result['message'] ?? 'Đặt lịch thành công.',
        'appointment_id' => isset($result['appointment_id']) ? (int)$result['appointment_id'] : 0,
        'booking_code' => isset($result['booking_code']) ? $result['booking_code'] : '',
        'patient_id' => $patientId,
        'doctor_id' => $doctorId,
        'date' => $date,
        'timeslot_id' => $timeslotId,
        'type' => $appointmentType,
        'symptoms' => $symptoms,
        'redirect' => isset($result['redirect']) ? $result['redirect'] : '/appointments'
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

echo json_encode(array(
    'error' => 1,
    'message' => $amessages['clinic_request_invalid'] ?? 'Yêu cầu không hợp lệ.',
    'data' => array()
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
?>