<?php
/*************************************************************************
Patient New
----------------------------------------------------------------
DeraCMS 4.0 Project
**************************************************************************/

$templateFile = 'patient-new.tpl.html';

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';

$clinicUserId = isset($_SESSION['clinic_user_id'])
    ? (int)$_SESSION['clinic_user_id']
    : 0;

if ($clinicUserId <= 0) {
    header('Location: /login');
    exit;
}

global $clinicUserInfo;

if (!$clinicUserInfo) {
    header('Location: /login');
    exit;
}

$clinicUserInfo->checkPermission('patient-new', 'add');

$patientsDao = new ClinicPatients();

$today = date('Y-m-d');
$template->assign('today', $today);

$form = array(
    'full_name'       => '',
    'phone'           => '',
    'email'           => '',
    'birth_date'      => '',
    'gender'          => '',
    'cccd'            => '',
    'bhyt_code'       => '',
    'address'         => '',
    'medical_history' => '',
    'drug_allergies'  => '',
);

$errorMessage = '';

if ($_POST && isset($_POST['save_patient'])) {
    $form['full_name']       = trim((string)($_POST['full_name'] ?? ''));
    $form['phone']           = trim((string)($_POST['phone'] ?? ''));
    $form['email']           = strtolower(trim((string)($_POST['email'] ?? '')));
    $form['birth_date']      = trim((string)($_POST['birth_date'] ?? ''));
    $form['gender']          = trim((string)($_POST['gender'] ?? ''));
    $form['cccd']            = trim((string)($_POST['cccd'] ?? ''));
    $form['bhyt_code']       = trim((string)($_POST['bhyt_code'] ?? ''));
    $form['address']         = trim((string)($_POST['address'] ?? ''));
    $form['medical_history'] = trim((string)($_POST['medical_history'] ?? ''));
    $form['drug_allergies']  = trim((string)($_POST['drug_allergies'] ?? ''));

    $form['phone'] = preg_replace('/\D+/', '', $form['phone']);
    $form['cccd']  = preg_replace('/\D+/', '', $form['cccd']);

    if ($form['full_name'] === '') {
        $errorMessage = 'Vui lòng nhập họ tên bệnh nhân.';

    } elseif (mb_strlen($form['full_name'], 'UTF-8') < 2) {
        $errorMessage = 'Họ tên bệnh nhân phải có ít nhất 2 ký tự.';

    } elseif (!preg_match('/^(03|05|07|08|09)\d{8}$/', $form['phone'])) {
        $errorMessage = 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 03, 05, 07, 08 hoặc 09.';

    } elseif (
        $form['cccd'] !== '' &&
        !preg_match('/^\d{12}$/', $form['cccd'])
    ) {
        $errorMessage = 'CCCD phải gồm đúng 12 chữ số.';

    } elseif (
        $form['email'] !== '' &&
        !filter_var($form['email'], FILTER_VALIDATE_EMAIL)
    ) {
        $errorMessage = 'Email không hợp lệ.';

    } elseif (
        !in_array($form['gender'], array('male', 'female', 'other'), true)
    ) {
        $errorMessage = 'Vui lòng chọn giới tính.';

    } elseif ($form['birth_date'] !== '') {
        $birthObject = DateTime::createFromFormat(
            'Y-m-d',
            $form['birth_date']
        );

        $birthErrors = DateTime::getLastErrors();

        $invalidBirth =
            !$birthObject ||
            (
                is_array($birthErrors) &&
                (
                    (int)$birthErrors['warning_count'] > 0 ||
                    (int)$birthErrors['error_count'] > 0
                )
            ) ||
            (
                $birthObject &&
                $birthObject->format('Y-m-d') !== $form['birth_date']
            );

        if ($invalidBirth) {
            $errorMessage = 'Ngày sinh không hợp lệ.';
        } elseif ($birthObject > new DateTime('today')) {
            $errorMessage = 'Ngày sinh không được lớn hơn ngày hiện tại.';
        }
    }

    if ($errorMessage === '') {
        $escapedPhone = addslashes($form['phone']);

        $phoneExists = $patientsDao->getObjects(
            1,
            "`is_active` = 1 AND `phone` = '{$escapedPhone}'",
            array('id' => 'DESC'),
            1
        );

        if ($phoneExists && isset($phoneExists[0])) {
            $errorMessage = 'Số điện thoại này đã tồn tại trong hệ thống.';
        }
    }

    if ($errorMessage === '' && $form['cccd'] !== '') {
        $escapedCccd = addslashes($form['cccd']);

        $cccdExists = $patientsDao->getObjects(
            1,
            "`is_active` = 1 AND `cccd` = '{$escapedCccd}'",
            array('id' => 'DESC'),
            1
        );

        if ($cccdExists && isset($cccdExists[0])) {
            $errorMessage = 'CCCD này đã tồn tại trong hệ thống.';
        }
    }

    if ($errorMessage === '') {
        $birthDate = $form['birth_date'] !== ''
            ? $form['birth_date']
            : null;

        $data = array(
            'full_name'       => $form['full_name'],
            'phone'           => $form['phone'],
            'email'           => $form['email'],
            'birth_date'      => $birthDate,
            'gender'          => $form['gender'],
            'cccd'            => $form['cccd'],
            'bhyt_code'       => $form['bhyt_code'],
            'address'         => $form['address'],
            'medical_history' => $form['medical_history'],
            'drug_allergies'  => $form['drug_allergies'],
            'is_active'       => 1,
            'created_at'      => date('Y-m-d H:i:s'),
            'updated_at'      => date('Y-m-d H:i:s'),
        );

        $newId = 0;

        if (method_exists($patientsDao, 'addData')) {
            $newId = (int)$patientsDao->addData($data);
        } elseif (method_exists($patientsDao, 'add')) {
            $newId = (int)$patientsDao->add($data);
        }

        if ($newId > 0) {
            header('Location: /patients');
            exit;
        }

        $errorMessage =
            'Không lưu được bệnh nhân. Vui lòng kiểm tra lại dữ liệu hoặc hàm lưu trong ClinicPatients.';
    }
}

if ($errorMessage !== '') {
    $template->assign('error_message', $errorMessage);
}

$template->assign('form', $form);