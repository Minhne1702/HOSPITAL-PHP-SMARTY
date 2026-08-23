<?php

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_userinfo.class.php';
require_once ROOT_PATH . 'classes/PhpSpreadSheet/PhpOffice/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

global $clinicUserInfo, $template, $request, $amessages;

$template->assign('success_message', '');
$template->assign('error_message', '');

$clinicUserInfo->checkPermission('users', 'add');

adminClinicUsersAssignTabs($template, 3);

if ($_POST && $request->element('doo') == 'submit') {
    if (function_exists('clinicRequireCsrf')) {
        clinicRequireCsrf();
    }

    if (empty($_FILES['excel_file']['tmp_name'])) {
        $template->assign('error_message', 'Vui lòng chọn file Excel.');
    } else {
        $clinicUsers = new ClinicUsers();

        include_once ROOT_PATH . 'classes/data/textfilter.class.php';
        $textFilter = new TextFilter();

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
                'role',
                'password'
            );

            if ($headers !== $expectedHeaders) {
                $template->assign(
                    'error_message',
                    'File Excel không đúng mẫu import tài khoản. Vui lòng dùng đúng file mẫu.'
                );

                $template->assign('admin_clinic_action', 'import');
                $templateFile = 'users.tpl.html';
                return;
            }

            $success = 0;
            $failed = 0;
            $errors = array();

            foreach ($rows as $line => $row) {
                if ($line == 0) {
                    continue;
                }

                $excelLine = $line + 1;

                $fullName = trim($row[0] ?? '');
                $email    = strtolower(trim($row[1] ?? ''));
                $phone    = trim($row[2] ?? '');
                $role     = adminClinicUsersNormalizeRoleCode($row[3] ?? '', CLINIC_ROLE_PATIENT);
                $password = trim($row[4] ?? '');

                if ($password == '') {
                    $password = '123456';
                }

                if ($fullName == '' || $email == '' || strlen($password) < 6) {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': thiếu họ tên/email hoặc mật khẩu dưới 6 ký tự.';
                    continue;
                }

                if ($clinicUsers->getByEmail($email)) {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': email đã tồn tại.';
                    continue;
                }

                if ($phone !== '' && $clinicUsers->getByPhone($phone)) {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': số điện thoại đã tồn tại.';
                    continue;
                }

                if ($role === CLINIC_ROLE_ADMIN && !$clinicUserInfo->isClinicAdmin()) {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': không có quyền import tài khoản admin.';
                    continue;
                }

                $slug = $textFilter->urlize($fullName, false, '-');
                if ($slug === '') {
                    $slug = 'user';
                }

                $i = 0;
                $baseSlug = $slug;
                while ($clinicUsers->checkDuplicate($slug, 'slug', '')) {
                    $i++;
                    $slug = $baseSlug . '-' . $i;
                }

                $createdBy = isset($_SESSION['clinic_user_id']) ? (int)$_SESSION['clinic_user_id'] : 0;
                $verifyToken = clinicAdminUsersGenerateVerifyToken();
                $verifyExpiredAt = date('Y-m-d H:i:s', strtotime('+24 hours'));

                $newInfo = new ClinicUserInfo(
                    $role,
                    $phone,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT),
                    $fullName,
                    null,
                    1,
                    $createdBy,
                    date('Y-m-d H:i:s'),
                    $slug,
                    0,
                    '',
                    '',
                    '',
                    $verifyToken,
                    $verifyExpiredAt
                );

                $newId = $clinicUsers->addData($newInfo);

                if ($newId) {
                    if (function_exists('clinicAdminUsersSendVerificationEmail')) {
                        clinicAdminUsersSendVerificationEmail((int)$newId, $email, $fullName, $verifyToken);
                    }

                    if ($role === 'doctor') {
                        include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
                        $clinicDoctors = new ClinicDoctors();
                        $code = 'BS-' . str_pad($newId, 6, '0', STR_PAD_LEFT);

                        $clinicDoctors->addData(array(
                            'user_id'     => (int)$newId,
                            'doctor_code' => $code,
                            'full_name'   => $fullName,
                            'slug'        => $slug,
                            'is_active'   => 1,
                            'created_by'  => $createdBy,
                            'created_at'  => date('Y-m-d H:i:s'),
                        ));
                    }

                    if ($role === 'patient') {
                        include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
                        $clinicPatients = new ClinicPatients();

                        $clinicPatients->addData(array(
                            'user_id'    => (int)$newId,
                            'full_name'  => $fullName,
                            'phone'      => $phone,
                            'email'      => $email,
                            'birth_date' => null,
                            'slug'       => $slug,
                            'is_active'  => 1,
                            'created_by' => $createdBy,
                            'created_at' => date('Y-m-d H:i:s'),
                        ));
                    }

                    $success++;
                } else {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': không lưu được vào database.';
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
$templateFile = 'users.tpl.html';