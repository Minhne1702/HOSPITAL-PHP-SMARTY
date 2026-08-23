<?php

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_drugcategorys.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_drugcategoryinfo.class.php';
include_once ROOT_PATH . 'classes/data/textfilter.class.php';
require_once ROOT_PATH . 'classes/PhpSpreadSheet/PhpOffice/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

global $clinicUserInfo, $template, $request, $amessages;

$clinicUserInfo->checkPermission('drug-categories', 'add');

$template->assign('success_message', '');
$template->assign('error_message', '');

$tabLink = '/' . clinicAdminScript() . '?op=manage&act=drug-categories';

$listTabs = array(
    $amessages['list_item'] ?? 'Danh sách' => $tabLink . '&mod=list',
    $amessages['add_new'] ?? 'Thêm mới' => $tabLink . '&mod=add',
    'Import Excel' => $tabLink . '&mod=import',
    $amessages['clean_trash'] ?? 'Dọn rác' => $tabLink . '&mod=cleantrash'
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
        $dao = new ClinicDrugCategorys();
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
                'category_name',
                'category_code',
                'description',
                'is_active'
            );

            if ($headers !== $expectedHeaders) {
                $template->assign(
                    'error_message',
                    'File Excel không đúng mẫu import nhóm thuốc. Vui lòng dùng đúng file mẫu.'
                );

                $template->assign('admin_clinic_action', 'import');
                $templateFile = 'drug-categories.tpl.html';
                return;
            }

            foreach ($rows as $line => $row) {
                if ($line == 0) {
                    continue;
                }

                $excelLine = $line + 1;

                $categoryName = trim((string)($row[0] ?? ''));
                $categoryCode = strtoupper(trim((string)($row[1] ?? '')));
                $description  = trim((string)($row[2] ?? ''));
                $isActive     = trim((string)($row[3] ?? '1'));

                if ($categoryName === '') {
                    $failed++;
                    $errors[] = 'Dòng ' . $excelLine . ': thiếu tên nhóm thuốc.';
                    continue;
                }

                $isActive = ((int)$isActive === 0) ? 0 : 1;

                if ($categoryCode !== '') {
                    $exist = $dao->getObjects(
                        1,
                        "`category_code` = '" . addslashes($categoryCode) . "'",
                        array(),
                        1
                    );

                    if ($exist) {
                        $failed++;
                        $errors[] = 'Dòng ' . $excelLine . ': mã nhóm đã tồn tại.';
                        continue;
                    }
                }

                $slug = $textFilter->urlize($categoryName, false, '-');

                if ($slug === '') {
                    $slug = 'nhom-thuoc';
                }

                $baseSlug = $slug;
                $i = 0;

                while ($dao->checkDuplicate($slug, 'slug')) {
                    $i++;
                    $slug = $baseSlug . '-' . $i;
                }

                $info = new ClinicDrugCategoryInfo(
                    $categoryCode,
                    $categoryName,
                    $description,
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
                            'drug-category',
                            (int)$newId,
                            array(
                                'category_name' => $categoryName,
                                'category_code' => $categoryCode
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
$templateFile = 'drug-categories.tpl.html';