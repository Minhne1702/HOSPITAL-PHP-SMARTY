<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

/**
 * Trả JSON chuẩn cho mobile.
 */
function clinicApiExamJson($error, $message, $data = array(), $field = '')
{
    $response = array(
        'error' => (int)$error,
        'message' => (string)$message,
        'data' => is_array($data) ? $data : array()
    );

    if ($field !== '') {
        $response['field'] = $field;
    }

    exit(json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}


function clinicApiExamInput()
{
    $input = array();

    if (!empty($_GET)) {
        foreach ($_GET as $k => $v) {
            $input[$k] = $v;
        }
    }

    if (!empty($_POST)) {
        foreach ($_POST as $k => $v) {
            $input[$k] = $v;
        }
    }

    $raw = file_get_contents('php://input');
    $contentType = isset($_SERVER['CONTENT_TYPE']) ? strtolower($_SERVER['CONTENT_TYPE']) : '';

    if ($raw !== '' && strpos($contentType, 'application/json') !== false) {
        $json = json_decode($raw, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
            foreach ($json as $k => $v) {
                $input[$k] = $v;
            }
        }
    }

    return $input;
}

/**
 * Lấy text an toàn.
 */
function clinicApiExamText($input, $key, $default = '')
{
    if (!isset($input[$key])) {
        return $default;
    }

    if (is_array($input[$key])) {
        return $default;
    }

    return trim((string)$input[$key]);
}

/**
 * Lấy int an toàn.
 */
function clinicApiExamInt($input, $key, $default = 0)
{
    if (!isset($input[$key]) || is_array($input[$key])) {
        return (int)$default;
    }

    return (int)$input[$key];
}

/**
 * Chuẩn hóa field dạng mảng.
 * Hỗ trợ:
 * - drug_name[]=...
 * - drug_name: ["..."]
 * - drug_name: "Paracetamol,Alpha Choay"
 */
function clinicApiExamArray($input, $key)
{
    if (!isset($input[$key])) {
        return array();
    }

    $value = $input[$key];

    if (is_array($value)) {
        return $value;
    }

    $value = trim((string)$value);

    if ($value === '') {
        return array();
    }

    $json = json_decode($value, true);

    if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
        return $json;
    }

    if (strpos($value, ',') !== false) {
        return array_map('trim', explode(',', $value));
    }

    return array($value);
}

/**
 * Chuẩn hóa thuốc.
 *
 * Mobile có thể gửi kiểu 1:
 * drug_name[]=Paracetamol
 * drug_qty[]=10
 *
 * Hoặc kiểu 2 JSON:
 * drugs: [
 *   {
 *     "id": 1,
 *     "name": "Paracetamol",
 *     "qty": 10,
 *     "dosage": "500mg",
 *     "instruction": "Uống sau ăn",
 *     "concentration": "500mg",
 *     "days": 3,
 *     "unit": "viên"
 *   }
 * ]
 */
function clinicApiExamNormalizeDrugs(&$input)
{
    if (isset($input['drugs']) && is_array($input['drugs'])) {
        $drugIds = array();
        $drugNames = array();
        $drugQtys = array();
        $drugDosages = array();
        $drugInstructions = array();
        $drugConcentrations = array();
        $drugDays = array();
        $drugUnits = array();

        foreach ($input['drugs'] as $row) {
            if (!is_array($row)) {
                continue;
            }

            $drugIds[] = isset($row['id']) ? $row['id'] : (isset($row['drug_id']) ? $row['drug_id'] : 0);
            $drugNames[] = isset($row['name']) ? $row['name'] : (isset($row['drug_name']) ? $row['drug_name'] : '');
            $drugQtys[] = isset($row['qty']) ? $row['qty'] : (isset($row['quantity']) ? $row['quantity'] : 1);
            $drugDosages[] = isset($row['dosage']) ? $row['dosage'] : (isset($row['drug_dosage']) ? $row['drug_dosage'] : '');
            $drugInstructions[] = isset($row['instruction']) ? $row['instruction'] : (isset($row['drug_instruction']) ? $row['drug_instruction'] : '');
            $drugConcentrations[] = isset($row['concentration']) ? $row['concentration'] : (isset($row['drug_concentration']) ? $row['drug_concentration'] : '');
            $drugDays[] = isset($row['days']) ? $row['days'] : (isset($row['drug_days']) ? $row['drug_days'] : 1);
            $drugUnits[] = isset($row['unit']) ? $row['unit'] : (isset($row['drug_unit']) ? $row['drug_unit'] : 'viên');
        }

        $input['drug_id'] = $drugIds;
        $input['drug_name'] = $drugNames;
        $input['drug_qty'] = $drugQtys;
        $input['drug_dosage'] = $drugDosages;
        $input['drug_instruction'] = $drugInstructions;
        $input['drug_concentration'] = $drugConcentrations;
        $input['drug_days'] = $drugDays;
        $input['drug_unit'] = $drugUnits;
    } else {
        $input['drug_id'] = clinicApiExamArray($input, 'drug_id');
        $input['drug_name'] = clinicApiExamArray($input, 'drug_name');
        $input['drug_qty'] = clinicApiExamArray($input, 'drug_qty');
        $input['drug_dosage'] = clinicApiExamArray($input, 'drug_dosage');
        $input['drug_instruction'] = clinicApiExamArray($input, 'drug_instruction');
        $input['drug_concentration'] = clinicApiExamArray($input, 'drug_concentration');
        $input['drug_days'] = clinicApiExamArray($input, 'drug_days');
        $input['drug_unit'] = clinicApiExamArray($input, 'drug_unit');
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    clinicApiExamJson(1, 'API này chỉ hỗ trợ phương thức POST.');
}

$input = clinicApiExamInput();
clinicApiExamNormalizeDrugs($input);

$userId = clinicApiExamInt($input, 'user_id');
$action = clinicApiExamText($input, 'action', 'save');

if ($userId <= 0) {
    clinicApiExamJson(1, 'Thiếu user_id bác sĩ.', array(), 'user_id');
}

$data = array(
    'action' => $action,

    'doctor_id' => clinicApiExamInt($input, 'doctor_id'),
    'queue_id' => clinicApiExamInt($input, 'queue_id'),
    'appointment_id' => clinicApiExamInt($input, 'appointment_id'),
    'patient_id' => clinicApiExamInt($input, 'patient_id'),

    'exam_status' => clinicApiExamText($input, 'exam_status', 'draft'),

    'symptoms' => clinicApiExamText($input, 'symptoms'),
    'clinical_exam' => clinicApiExamText($input, 'clinical_exam'),
    'diagnosis_primary' => clinicApiExamText($input, 'diagnosis_primary'),
    'icd_code' => clinicApiExamText($input, 'icd_code'),
    'diagnosis_secondary' => clinicApiExamText($input, 'diagnosis_secondary'),
    'doctor_note' => clinicApiExamText($input, 'doctor_note'),
    'prescription_note' => clinicApiExamText($input, 'prescription_note'),

    'blood_pressure' => clinicApiExamText($input, 'blood_pressure'),
    'pulse' => clinicApiExamText($input, 'pulse'),
    'temperature' => clinicApiExamText($input, 'temperature'),
    'spo2' => clinicApiExamText($input, 'spo2'),
    'weight' => clinicApiExamText($input, 'weight'),
    'respiration' => clinicApiExamText($input, 'respiration'),

    'drug_id' => isset($input['drug_id']) && is_array($input['drug_id']) ? $input['drug_id'] : array(),
    'drug_name' => isset($input['drug_name']) && is_array($input['drug_name']) ? $input['drug_name'] : array(),
    'drug_qty' => isset($input['drug_qty']) && is_array($input['drug_qty']) ? $input['drug_qty'] : array(),
    'drug_dosage' => isset($input['drug_dosage']) && is_array($input['drug_dosage']) ? $input['drug_dosage'] : array(),
    'drug_instruction' => isset($input['drug_instruction']) && is_array($input['drug_instruction']) ? $input['drug_instruction'] : array(),
    'drug_concentration' => isset($input['drug_concentration']) && is_array($input['drug_concentration']) ? $input['drug_concentration'] : array(),
    'drug_days' => isset($input['drug_days']) && is_array($input['drug_days']) ? $input['drug_days'] : array(),
    'drug_unit' => isset($input['drug_unit']) && is_array($input['drug_unit']) ? $input['drug_unit'] : array()
);

try {
    $result = clinicApiSaveExamination($data, $userId);

    $responseData = array(
        'action' => $action,
        'queue_id' => isset($result['queue_id']) ? (int)$result['queue_id'] : (int)$data['queue_id'],
        'appointment_id' => isset($result['appointment_id']) ? (int)$result['appointment_id'] : (int)$data['appointment_id'],
        'patient_id' => (int)$data['patient_id'],
        'record_id' => isset($result['record_id']) ? (int)$result['record_id'] : 0,
        'prescription_id' => isset($result['prescription_id']) ? (int)$result['prescription_id'] : 0,
        'drug_item_count' => isset($result['drug_item_count']) ? (int)$result['drug_item_count'] : 0
    );

    if (isset($result['warnings']) && is_array($result['warnings'])) {
        $responseData['warnings'] = $result['warnings'];
    }

    if (isset($result['data']) && is_array($result['data'])) {
        $responseData = array_merge($responseData, $result['data']);
    }

    $response = array(
    'error' => !empty($result['success']) ? 0 : 1,
    'message' => isset($result['message']) ? $result['message'] : '',
    'data' => $responseData
);

if (isset($result['cashier_notification'])) {
    $response['cashier_notification'] = $result['cashier_notification'];
}

if (!empty($result['field'])) {
    $response['field'] = $result['field'];
}

exit(json_encode(
    $response,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
));
} catch (Throwable $e) {
    clinicApiExamJson(1, 'Lỗi server: ' . $e->getMessage());
}