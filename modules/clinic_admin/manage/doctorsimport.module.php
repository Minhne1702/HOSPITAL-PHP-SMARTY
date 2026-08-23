<?php

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_userinfo.class.php';
require_once ROOT_PATH . 'classes/PhpSpreadSheet/PhpOffice/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('doctors', 'add');

$template->assign('success_message', '');
$template->assign('error_message', '');

$tabLink = '/' . clinicAdminScript() . '?op=manage&act=doctors';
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
        $doctorsDao = new ClinicDoctors();
        $usersDao   = new ClinicUsers();

        include_once ROOT_PATH . 'classes/data/textfilter.class.php';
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
                'specialty',
                'degree',
                'password'
            );

            if ($headers !== $expectedHeaders) {
                $template->assign(
                    'error_message',
                    'File Excel không đúng mẫu import bác sĩ. Vui lòng dùng đúng file mẫu.'
                );

                $template->assign('admin_clinic_action', 'import');
                $templateFile = 'doctors.tpl.html';
                return;
            }

            foreach ($rows as $line => $row) {
                if ($line == 0) {
                    continue;
                }

                $excelLine = $line + 1;

                $fullName  = trim((string)($row[0] ?? ''));
                $email     = strtolower(trim((string)($row[1] ?? '')));
                $phone     = trim((string)($row[2] ?? ''));
                $specialty = trim((string)($row[3] ?? ''));
                $degree    = trim((string)($row[4] ?? ''));
                $password  = trim((string)($row[5] ?? ''));

                if ($password === '') {
                    $password = '123456';
                }

                if ($fullName === '') {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': thiếu họ tên.';
                    continue;
                }

                if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': email không hợp lệ.';
                    continue;
                }

                if ($phone === '') {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': thiếu số điện thoại.';
                    continue;
                }

                if ($specialty === '') {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': thiếu chuyên khoa.';
                    continue;
                }

                if ($degree === '') {
                    $degree = 'BS';
                }

                if (strlen($password) < 6) {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': mật khẩu phải từ 6 ký tự.';
                    continue;
                }

                if ($usersDao->getByEmail($email)) {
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
                    $slug = 'bac-si';
                }

                $baseSlug = $slug;
                $i = 0;
                while ((int)$doctorsDao->checkDuplicate($slug, 'slug', '')) {
                    $i++;
                    $slug = $baseSlug . '-' . $i;
                }

                $userFields = array(
                    'role' => defined('CLINIC_ROLE_DOCTOR') ? CLINIC_ROLE_DOCTOR : 'doctor',
                    'phone' => $phone,
                    'email' => $email,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'full_name' => $fullName,
                    'is_active' => 1,
                    'created_by' => $clinicStaffId,
                    'created_at' => date('Y-m-d H:i:s'),
                    'properties' => serialize(array())
                );

                $newUserId = $usersDao->addData($userFields);

                if (!$newUserId) {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': không tạo được tài khoản user.';
                    continue;
                }

                $code = 'BS-' . str_pad((int)$newUserId, 6, '0', STR_PAD_LEFT);

                $doctorFields = array(
                    'user_id' => (int)$newUserId,
                    'clinic_id' => 0,
                    'doctor_code' => $code,
                    'full_name' => $fullName,
                    'specialty' => $specialty,
                    'degree' => $degree,
                    'degree_id' => null,
                    'avatar' => '',
                    'bio' => '',
                    'slug' => $slug,
                    'is_active' => 1,
                    'created_by' => $clinicStaffId,
                    'created_at' => date('Y-m-d H:i:s')
                );

                $newDoctorId = $doctorsDao->addData($doctorFields);

                if ($newDoctorId) {
                    $success++;

                    if (function_exists('clinicWriteAuditLog')) {
                        clinicWriteAuditLog(
                            $clinicStaffId,
                            'import',
                            'doctor',
                            (int)$newDoctorId,
                            array(
                                'full_name' => $fullName,
                                'email' => $email,
                                'specialty' => $specialty
                            )
                        );
                    }
                } else {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': tạo user được nhưng không tạo được hồ sơ bác sĩ.';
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
$templateFile = 'doctors.tpl.html';