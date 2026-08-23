<?php

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_patientinfo.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_userinfo.class.php';
include_once ROOT_PATH . 'classes/data/textfilter.class.php';
require_once ROOT_PATH . 'classes/PhpSpreadSheet/PhpOffice/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('patients', 'add');

$template->assign('success_message', '');
$template->assign('error_message', '');
$template->assign('patients_base_url', clinicEntityReturnUrl('patients'));

$tabLink = '/' . clinicAdminScript() . '?op=manage&act=patients';
$listTabs = array(
    $amessages['list_item'] => $tabLink . '&mod=list',
    $amessages['add_new'] => $tabLink . '&mod=add',
    'Import Excel' => $tabLink . '&mod=import',
    $amessages['clean_trash'] => $tabLink . '&mod=cleantrash'
);
$template->assign('listTabs', $listTabs);
$template->assign('currentTab', 3);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $request->element('doo') == 'submit') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    if (empty($_FILES['excel_file']['tmp_name'])) {
        $template->assign('error_message', 'Vui lòng chọn file Excel.');
    } else {
        $patientsDao = new ClinicPatients();
        $usersDao = new ClinicUsers();
        $textFilter = new TextFilter();

        $clinicStaffId = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;

        $success = 0;
        $failed = 0;
        $errors = array();

        try {
            $file = $_FILES['excel_file']['tmp_name'];
            $spreadsheet = IOFactory::load($file);
            $rows = $spreadsheet->getActiveSheet()->toArray();

            $headers = array_map(function ($v) {
                return strtolower(trim((string)$v));
            }, $rows[0] ?? array());

            $expectedHeaders = array(
                'full_name',
                'email',
                'phone',
                'birth_date',
                'gender',
                'cccd',
                'bhyt_code',
                'address',
                'medical_history',
                'drug_allergies',
                'password'
            );

            if ($headers !== $expectedHeaders) {
                $template->assign(
                    'error_message',
                    'File Excel không đúng mẫu import bệnh nhân. Vui lòng dùng đúng file mẫu.'
                );

                $template->assign('admin_clinic_action', 'import');
                $templateFile = 'patients.tpl.html';
                return;
            }

            foreach ($rows as $line => $row) {
                if ($line == 0) {
                    continue;
                }

                $excelLine = $line + 1;

                $fullName = trim((string)($row[0] ?? ''));
                $email = strtolower(trim((string)($row[1] ?? '')));
                $phone = trim((string)($row[2] ?? ''));
                $birthDate = trim((string)($row[3] ?? ''));
                $gender = strtolower(trim((string)($row[4] ?? 'other')));
                $cccd = trim((string)($row[5] ?? ''));
                $bhytCode = trim((string)($row[6] ?? ''));
                $address = trim((string)($row[7] ?? ''));
                $medicalHistory = trim((string)($row[8] ?? ''));
                $drugAllergies = trim((string)($row[9] ?? ''));
                $password = trim((string)($row[10] ?? ''));

                if ($password === '') {
                    $password = '123456';
                }

                if ($fullName === '') {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': thiếu họ tên.';
                    continue;
                }

                if ($phone === '' || !preg_match('/^0[0-9]{9}$/', $phone)) {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': số điện thoại không hợp lệ.';
                    continue;
                }

                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': email không hợp lệ.';
                    continue;
                }

                if (strlen($password) < 6) {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': mật khẩu phải từ 6 ký tự.';
                    continue;
                }

                if (!in_array($gender, array('male', 'female', 'other', 'nam', 'nữ', 'nu'), true)) {
                    $gender = 'other';
                }

                if ($gender === 'nam') {
                    $gender = 'male';
                } elseif ($gender === 'nữ' || $gender === 'nu') {
                    $gender = 'female';
                }

                if ($birthDate !== '') {
                    $time = strtotime($birthDate);
                    $birthDate = $time ? date('Y-m-d', $time) : null;
                } else {
                    $birthDate = null;
                }

                if ($email !== '' && $usersDao->getByEmail($email)) {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': email đã tồn tại.';
                    continue;
                }

                if ($usersDao->getByPhone($phone)) {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': số điện thoại đã tồn tại.';
                    continue;
                }

                $slug = $textFilter->urlize($fullName, false, '-');
                if ($slug === '') {
                    $slug = 'benh-nhan';
                }

                $baseSlug = $slug;
                $i = 0;
                while ((int)$patientsDao->checkDuplicate($slug, 'slug')) {
                    $i++;
                    $slug = $baseSlug . '-' . $i;
                }

                $newUser = new ClinicUserInfo(
                    CLINIC_ROLE_PATIENT,
                    $phone,
                    $email !== '' ? $email : null,
                    password_hash($password, PASSWORD_DEFAULT),
                    $fullName,
                    $birthDate,
                    1,
                    $clinicStaffId,
                    date('Y-m-d H:i:s')
                );

                $newUid = (int)$usersDao->addData($newUser);

                if ($newUid <= 0) {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': không tạo được tài khoản user.';
                    continue;
                }

                $patientInfo = new ClinicPatientInfo(
                    $newUid,
                    $cccd,
                    $fullName,
                    $birthDate,
                    $gender,
                    $bhytCode,
                    $phone,
                    $email,
                    $address,
                    $medicalHistory,
                    $drugAllergies,
                    1,
                    $clinicStaffId,
                    date('Y-m-d H:i:s'),
                    $slug
                );

                $newPid = $patientsDao->addData($patientInfo);

                if ($newPid) {
                    $success++;

                    if (function_exists('clinicWriteAuditLog')) {
                        clinicWriteAuditLog(
                            $clinicStaffId,
                            'import',
                            'patient',
                            (int)$newPid,
                            array(
                                'full_name' => $fullName,
                                'phone' => $phone,
                                'cccd' => $cccd,
                                'clinic_user_id' => $newUid
                            )
                        );
                    }
                } else {
                    $usersDao->delete("`id` = '" . (int)$newUid . "'");
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': tạo user được nhưng không tạo được hồ sơ bệnh nhân.';
                }
            }

            $msg = 'Import xong. Thành công: ' . $success . ', lỗi: ' . $failed;

            if (!empty($errors)) {
                $msg .= '<br>' . implode('<br>', array_slice($errors, 0, 10));
            }

            $template->assign('success_message', $msg);
        } catch (Throwable $e) {
            $template->assign('error_message', 'Không đọc được file Excel: ' . $e->getMessage());
        }
    }
}

$template->assign('admin_clinic_action', 'import');
$templateFile = 'patients.tpl.html';