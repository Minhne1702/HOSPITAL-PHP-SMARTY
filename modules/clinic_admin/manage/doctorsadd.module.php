<?php
include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';

global $clinicUserInfo, $template, $amessages;

$clinicUserInfo->checkPermission('doctors', 'add');

include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctordegrees.class.php';

$doctorsDao = new ClinicDoctors();
$usersDao   = new ClinicUsers();

$clinicStaffId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

$template->assign('specialties', adminClinicLoadSpecialtyPickerRows(false));

$degreeOptions = array();
if (class_exists('ClinicDoctorDegrees', false)) {
    $degreeDao  = new ClinicDoctorDegrees();
    $degreeObjs = $degreeDao->getObjects(1, '`is_active` = 1', array('name' => 'ASC'), 500);

    if ($degreeObjs && is_array($degreeObjs)) {
        $seenDegree = array();

        foreach ($degreeObjs as $deg) {
            $degName = trim((string)$deg->getName());

            if ($degName === '' || isset($seenDegree[$degName])) {
                continue;
            }

            $seenDegree[$degName] = true;
            $degreeOptions[] = array(
                'value' => $degName,
                'label' => $degName
            );
        }
    }
}

$template->assign('degree_options', $degreeOptions);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    $validate = validateData();

    if ($validate['invalid']) {
        $template->assign('error', $validate);
        $template->assign('error_message', $amessages['invalid_data'] ?? 'Dữ liệu không hợp lệ. Vui lòng kiểm tra các ô nhập.');
    } else {
        $fullName    = trim($_POST['full_name'] ?? '');
        $specialtyId = trim($_POST['specialty_id'] ?? '');
        $specialty   = adminClinicSpecialtyNameFromPickerPost($specialtyId);
        $email       = strtolower(trim($_POST['email'] ?? ''));
        $phone       = trim($_POST['phone'] ?? '');
        $degree      = trim($_POST['degree'] ?? '');
        $password    = $_POST['password'] ?? '';
        $isActive    = ((int)($_POST['is_active'] ?? 1) === 0) ? 0 : 1;

        include_once ROOT_PATH . 'classes/data/textfilter.class.php';
        $textFilter = new TextFilter();

        $slug = $textFilter->urlize(trim($_POST['slug'] ?? ''), false, '-');

        if ($slug === '') {
            $slug = $textFilter->urlize($fullName, false, '-');
        }

        if ($slug === '') {
            $slug = 'bac-si';
        }

        $baseSlug = $slug;
        $i = 0;

        while ((int)$doctorsDao->checkDuplicate($slug, 'slug', '')) {
            $i++;
            $slug = $baseSlug . '-' . $i;
        }

        if ($usersDao->getByEmail($email)) {
            $validate['INPUT']['email'] = array(
                'error' => 1,
                'message' => $amessages['email_duplicated'] ?? 'Email đã tồn tại.'
            );
            $validate['invalid'] = 1;

            $template->assign('error', $validate);
            $template->assign('error_message', $amessages['email_duplicated'] ?? 'Email đã tồn tại.');
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $userRole = defined('CLINIC_ROLE_DOCTOR') ? CLINIC_ROLE_DOCTOR : 'doctor';

            $userFields = array(
                'role' => $userRole,
                'phone' => $phone,
                'email' => $email,
                'password_hash' => $hash,
                'full_name' => $fullName,
                'is_active' => $isActive,
                'created_by' => $clinicStaffId,
                'created_at' => date('Y-m-d H:i:s'),
                'properties' => serialize(array())
            );

            $newId = $usersDao->addData($userFields);

            if ($newId) {
                $code = 'BS-' . str_pad((int)$newId, 6, '0', STR_PAD_LEFT);

                $doctorFields = array(
                    'user_id' => (int)$newId,
                    'clinic_id' => 0,
                    'doctor_code' => $code,
                    'full_name' => $fullName,
                    'specialty' => $specialty,
                    'degree' => $degree,
                    'avatar' => '',
                    'bio' => '',
                    'slug' => $slug,
                    'is_active' => $isActive,
                    'created_by' => $clinicStaffId,
                    'created_at' => date('Y-m-d H:i:s')
                );

                $docId = $doctorsDao->addData($doctorFields);

                if ($docId) {
                    if (function_exists('clinicWriteAuditLog')) {
                        clinicWriteAuditLog(
                            $clinicStaffId,
                            'create',
                            'doctor',
                            (int)$docId,
                            array(
                                'full_name' => $fullName,
                                'specialty' => $specialty,
                                'email' => $email,
                                'clinic_user_id' => (int)$newId
                            )
                        );
                    }

                    header('Location: ' . clinicEntityReturnUrl('doctors', 'notice=add-success'));
                    exit;
                }
            }

            $template->assign('error_message', $amessages['save_error'] ?? 'Không thể lưu bác sĩ.');
        }
    }
}

function validateData() {
    $error = array(
        'invalid' => 0,
        'INPUT' => array()
    );

    $fullName    = trim($_POST['full_name'] ?? '');
    $specialtyId = trim($_POST['specialty_id'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $phone       = trim($_POST['phone'] ?? '');
    $degree      = trim($_POST['degree'] ?? '');
    $password    = trim($_POST['password'] ?? '');

    $error['INPUT']['full_name'] = array(
        'value' => $fullName,
        'error' => $fullName === '' ? 1 : 0,
        'message' => $fullName === '' ? 'Vui lòng nhập họ tên.' : ''
    );

    $error['INPUT']['specialty_id'] = array(
        'value' => $specialtyId,
        'error' => $specialtyId === '' ? 1 : 0,
        'message' => $specialtyId === '' ? 'Vui lòng chọn chuyên khoa.' : ''
    );

    $error['INPUT']['email'] = array(
        'value' => $email,
        'error' => !filter_var($email, FILTER_VALIDATE_EMAIL) ? 1 : 0,
        'message' => !filter_var($email, FILTER_VALIDATE_EMAIL) ? 'Email không hợp lệ.' : ''
    );

    $error['INPUT']['phone'] = array(
        'value' => $phone,
        'error' => $phone === '' ? 1 : 0,
        'message' => $phone === '' ? 'Vui lòng nhập số điện thoại.' : ''
    );

    $error['INPUT']['degree'] = array(
        'value' => $degree,
        'error' => $degree === '' ? 1 : 0,
        'message' => $degree === '' ? 'Vui lòng chọn bằng cấp.' : ''
    );

    $error['INPUT']['password'] = array(
        'value' => $password,
        'error' => strlen($password) < 6 ? 1 : 0,
        'message' => strlen($password) < 6 ? 'Mật khẩu phải có ít nhất 6 ký tự.' : ''
    );

    foreach ($error['INPUT'] as $input) {
        if (!empty($input['error'])) {
            $error['invalid'] = 1;
            break;
        }
    }

    return $error;
}

$template->assign('admin_clinic_action', 'add');
$templateFile = 'doctors.tpl.html';