<?php

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_drugs.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_druginfo.class.php';
include_once ROOT_PATH . 'classes/data/textfilter.class.php';
require_once ROOT_PATH . 'classes/PhpSpreadSheet/PhpOffice/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('drugs', 'add');

$template->assign('success_message', '');
$template->assign('error_message', '');

$tabLink = '/' . clinicAdminScript() . '?op=manage&act=drugs';

$listTabs = array(
    ($amessages['list_item'] ?? 'Danh sách') => $tabLink . '&mod=list',
    ($amessages['add_new'] ?? 'Thêm mới') => $tabLink . '&mod=add',
    'Import Excel' => $tabLink . '&mod=import',
    ($amessages['clean_trash'] ?? 'Thùng rác') => $tabLink . '&mod=cleantrash'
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
        $dao = new ClinicDrugs();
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
                'drug_name',
                'drug_code',
                'category_id',
                'dosage_form',
                'unit',
                'strength',
                'side_effects',
                'contraindications',
                'price',
                'is_active'
            );

            if ($headers !== $expectedHeaders) {
                $template->assign(
                    'error_message',
                    'File Excel không đúng mẫu import thuốc. Vui lòng dùng đúng file mẫu.'
                );

                $template->assign('admin_clinic_action', 'import');
                $templateFile = 'drugs.tpl.html';
                return;
            }

            foreach ($rows as $line => $row) {
                if ($line == 0) {
                    continue;
                }

                $excelLine = $line + 1;

                $drugName = trim((string)($row[0] ?? ''));
                $drugCode = strtoupper(trim((string)($row[1] ?? '')));
                $categoryId = (int)trim((string)($row[2] ?? '0'));
                $dosageForm = trim((string)($row[3] ?? ''));
                $unit = trim((string)($row[4] ?? ''));
                $strength = trim((string)($row[5] ?? ''));
                $sideEffects = trim((string)($row[6] ?? ''));
                $contraindications = trim((string)($row[7] ?? ''));
                $price = trim((string)($row[8] ?? '0'));
                $isActive = trim((string)($row[9] ?? '1'));

                if ($drugName === '') {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': thiếu tên thuốc.';
                    continue;
                }

                if ($categoryId <= 0) {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': thiếu nhóm thuốc category_id.';
                    continue;
                }

                if ($dosageForm === '') {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': thiếu dạng bào chế.';
                    continue;
                }

                if ($unit === '') {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': thiếu đơn vị.';
                    continue;
                }

                if ($strength === '') {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': thiếu hàm lượng.';
                    continue;
                }

                $price = str_replace(',', '', $price);
                $price = is_numeric($price) ? (float)$price : 0;

                $isActive = ((int)$isActive === 0) ? 0 : 1;

                if ($drugCode !== '') {
                    $exist = $dao->getObjects(
                        1,
                        "`drug_code` = '" . addslashes($drugCode) . "'",
                        array(),
                        1
                    );

                    if ($exist) {
                        $failed++;
                        $errors[] = 'Dòng ' . $excelLine . ': mã thuốc đã tồn tại.';
                        continue;
                    }
                }

                $slug = $textFilter->urlize($drugName, false, '-');

                if ($slug === '') {
                    $slug = 'thuoc';
                }

                $baseSlug = $slug;
                $i = 0;

                while ($dao->checkDuplicate($slug, 'slug')) {
                    $i++;
                    $slug = $baseSlug . '-' . $i;
                }

                $info = new ClinicDrugInfo(
                    $categoryId,
                    $drugCode,
                    $drugName,
                    $dosageForm,
                    $unit,
                    $strength,
                    $sideEffects,
                    $contraindications,
                    $price,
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
                            'drug',
                            (int)$newId,
                            array(
                                'drug_name' => $drugName,
                                'drug_code' => $drugCode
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
$templateFile = 'drugs.tpl.html';