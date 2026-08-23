<?php
$templateFile = 'book.tpl.html';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'includes/clinic_admin/functions.inc.php');
include_once(ROOT_PATH . 'classes/dao/clinic_patients.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctors.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_specialtys.class.php');
include_once(ROOT_PATH . 'classes/dao/clinic_doctordegrees.class.php');

$clinicUserId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
$currentRole = isset($_SESSION['clinic_role']) ? strtolower((string)$_SESSION['clinic_role']) : CLINIC_ROLE_GUEST;

if ($clinicUserId <= 0 || $currentRole !== CLINIC_ROLE_PATIENT) {
    return;
}

$patientsDao = new ClinicPatients();
$doctorsDao = new ClinicDoctors();
$specsDao = new ClinicSpecialtys();
$degreesDao = new ClinicDoctorDegrees();

$lang = isset($lang) ? $lang : 'vn';
$isEn = ($lang == 'en');
// Lấy thông tin hồ sơ bệnh nhân theo tài khoản đăng nhập
$patientInfo = $patientsDao->getObject($clinicUserId, 'user_id');
$patientId = $patientInfo ? (int)$patientInfo->getId() : 0;
// Kiểm tra bệnh nhân đã có hồ sơ hay chưa
// Nếu chưa có sẽ yêu cầu cập nhật hồ sơ trước khi đặt lịch
$needProfile = 0;

if (!$patientId) {
    $needProfile = 1;
}
// Lấy danh sách chuyên khoa đang hoạt động
$specObjs = $specsDao->getObjects(1, '`is_active` = 1', array('name' => 'ASC'), 500);
$specialties = array();

if ($specObjs) {
    foreach ($specObjs as $spec) {
        $name = trim($spec->getName());

        if ($name == '') {
            continue;
        }

        $specialties[] = array(
            '_id' => $spec->getId(),
            'value' => $name,
            'name' => trim($spec->getName($lang)),
            'icon' => 'fa-solid fa-stethoscope'
        );
    }
}
// Lấy toàn bộ bác sĩ đang hoạt động
$doctorObjs = $doctorsDao->getObjects(1, '`is_active` = 1', array('full_name' => 'ASC'), 9999);
$doctors = array();

if ($doctorObjs) {
    foreach ($doctorObjs as $doctor) {
        $specialty = method_exists($doctor, 'getSpecialty') ? trim($doctor->getSpecialty()) : '';
        $degree = method_exists($doctor, 'getDegree') ? trim($doctor->getDegree()) : '';
        $avatar = method_exists($doctor, 'getAvatar') ? trim($doctor->getAvatar()) : '';
        $feeHintVnd = 0;

        if ($degree !== '') {
            $degreeObj = $degreesDao->getObject($degree, 'name');

            if ($degreeObj) {
                if (method_exists($degreeObj, 'getPriceRegularVnd')) {
                    $feeHintVnd = (int)$degreeObj->getPriceRegularVnd();
                }

                if ($feeHintVnd <= 0 && method_exists($degreeObj, 'getPriceMinVnd')) {
                    $feeHintVnd = (int)$degreeObj->getPriceMinVnd();
                }
            }
        }
        if (method_exists($specsDao, 'getLocalizedNameByName')) {
            $displaySpec = $specsDao->getLocalizedNameByName($specialty, $lang);
        } else {
            $displaySpec = $specialty;
        }

        if (method_exists($degreesDao, 'getLocalizedNameByName')) {
            $displayDegree = $degreesDao->getLocalizedNameByName($degree, $lang);
        } else {
            $displayDegree = $degree;
        }

        if ($displayDegree == '') {
            $displayDegree = $messages['clinic_doctor_default'];
        }

        $doctors[] = array(
            'id' => $doctor->getId(),
            'full_name' => $doctor->getFullName(),
            'specialty' => $displaySpec,
            'specialty_value' => $specialty,
            'degree' => $displayDegree,
            'avatar' => $avatar != '' ? $avatar : '/assets/img/default-doc.png',
            'bio' => method_exists($doctor, 'getBio') ? trim($doctor->getBio($lang)) : '',
            'fee_hint_vnd' => $feeHintVnd
        );
    }
}
// Tạo danh sách ngày cho phép đặt lịch trong 14 ngày tới
$availableDates = array();

for ($i = 0; $i < 14; $i++) {
    $time = strtotime("+$i day");
    $dow = date('N', $time);

    $weekdayMap = array(
        1 => $messages['clinic_book_weekday_mon'],
        2 => $messages['clinic_book_weekday_tue'],
        3 => $messages['clinic_book_weekday_wed'],
        4 => $messages['clinic_book_weekday_thu'],
        5 => $messages['clinic_book_weekday_fri'],
        6 => $messages['clinic_book_weekday_sat'],
        7 => $messages['clinic_book_weekday_sun']
    );

    $availableDates[] = array(
        'value' => date('Y-m-d', $time),
        'label' => date('d/m', $time),
        'weekday' => $weekdayMap[$dow]
    );
}

$bookingPrefill = array(
    'full_name' => '',
    'phone' => '',
    'email' => '',
    'birth_date' => '',
    'gender' => '',
    'cccd' => '',
    'bhyt_code' => '',
    'address' => '',
    'emergency_name' => '',
    'emergency_phone' => ''
);

if ($patientInfo) {
    $bookingPrefill['full_name'] = trim($patientInfo->getFullName());
    $bookingPrefill['phone'] = trim($patientInfo->getPhone());
    $bookingPrefill['email'] = trim($patientInfo->getEmail());
    $bookingPrefill['birth_date'] = trim($patientInfo->getBirthDate());
    $bookingPrefill['gender'] = trim($patientInfo->getGender());
    $bookingPrefill['cccd'] = trim($patientInfo->getCccd());
    $bookingPrefill['bhyt_code'] = trim($patientInfo->getBhytCode());
    $bookingPrefill['address'] = trim($patientInfo->getAddress());
}
// Nếu bệnh nhân đã có hồ sơ thì tự động điền thông tin vào form
$errorMessage = '';

if (!$patientId) {
    $errorMessage = $messages['clinic_book_complete_profile_desc'] ?? 'Bạn phải cập nhật thông tin cá nhân trước khi đặt lịch.';
}

$template->assign('need_profile', $needProfile);
$template->assign('error_message', $errorMessage);
$template->assign('specialties', $specialties);
$template->assign('doctors', $doctors);
$template->assign('available_dates', $availableDates);
$template->assign('booking_prefill', $bookingPrefill);
$template->assign('booking_hold_minutes', 15);
