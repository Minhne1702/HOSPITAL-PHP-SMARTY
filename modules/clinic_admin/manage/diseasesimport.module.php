<?php

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_diseases.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_diseaseinfo.class.php';
include_once ROOT_PATH . 'classes/data/textfilter.class.php';
require_once ROOT_PATH . 'classes/PhpSpreadSheet/PhpOffice/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('diseases', 'add');

$template->assign('success_message', '');
$template->assign('error_message', '');

$tabLink = '/admin.php?op=clinic_admin&act=diseases';

$listTabs = array(
    'Danh sách' => $tabLink . '&mod=list',
    'Thêm mới' => $tabLink . '&mod=add',
    'Import Excel' => $tabLink . '&mod=import',
    'Dọn rác'  => $tabLink . '&mod=cleantrash'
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
        $dao = new ClinicDiseases();
        $textFilter = new TextFilter();

        $createdBy = method_exists($clinicUserInfo, 'getId') ? (int)$clinicUserInfo->getId() : 0;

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
                'icd_code',
                'disease_name',
                'category_id',
                'description',
                'common_symptoms',
                'is_active'
            );

            if ($headers !== $expectedHeaders) {
                $template->assign(
                    'error_message',
                    'File Excel không đúng mẫu import bệnh ICD-10. Vui lòng dùng đúng file mẫu.'
                );

                $template->assign('admin_clinic_action', 'import');
                $templateFile = 'diseases.tpl.html';
                return;
            }

            foreach ($rows as $line => $row) {
                if ($line == 0) {
                    continue;
                }

                $excelLine = $line + 1;

                $icdCode = strtoupper(trim((string)($row[0] ?? '')));
                $diseaseName = trim((string)($row[1] ?? ''));
                $categoryId = (int)trim((string)($row[2] ?? '0'));
                $description = trim((string)($row[3] ?? ''));
                $commonSymptoms = trim((string)($row[4] ?? ''));
                $isActive = trim((string)($row[5] ?? '1'));

                if ($icdCode === '') {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': thiếu mã ICD-10.';
                    continue;
                }

                if ($diseaseName === '') {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': thiếu tên bệnh.';
                    continue;
                }

                if ($categoryId < 0) {
                    $categoryId = 0;
                }

                $isActive = ((int)$isActive === 0) ? 0 : 1;

                $exist = $dao->getObjects(
                    1,
                    "`icd_code` = '" . addslashes($icdCode) . "'",
                    array(),
                    1
                );

                if ($exist) {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': mã ICD-10 đã tồn tại.';
                    continue;
                }

                $slug = $textFilter->urlize($diseaseName, false, '-');

                if ($slug === '') {
                    $slug = 'benh';
                }

                $baseSlug = $slug;
                $i = 0;

                while ($dao->checkDuplicate($slug, 'slug')) {
                    $i++;
                    $slug = $baseSlug . '-' . $i;
                }

                $info = new ClinicDiseaseInfo(
                    $categoryId,
                    $icdCode,
                    $diseaseName,
                    $description,
                    $commonSymptoms,
                    $isActive,
                    $createdBy,
                    date('Y-m-d H:i:s'),
                    $slug
                );

                $newId = $dao->addData($info);

                if ($newId) {
                    $success++;

                    if (function_exists('clinicWriteAuditLog')) {
                        clinicWriteAuditLog(
                            $createdBy,
                            'import',
                            'disease',
                            (int)$newId,
                            array(
                                'icd_code' => $icdCode,
                                'disease_name' => $diseaseName
                            )
                        );
                    }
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
$templateFile = 'diseases.tpl.html';