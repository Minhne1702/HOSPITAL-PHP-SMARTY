<?php

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_diseases.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_diseasecategorys.class.php';
require_once ROOT_PATH . 'classes/PhpSpreadSheet/PhpOffice/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

global $clinicUserInfo;

$clinicUserInfo->checkPermission('diseases', 'view');

$diseasesDao = new ClinicDiseases();
$categoryDao = new ClinicDiseaseCategorys();

$categoryObjects = $categoryDao->getObjects(1, '1>0', array('category_name' => 'ASC'), 1000);
$categoryMap = array();

if ($categoryObjects && is_array($categoryObjects)) {
    foreach ($categoryObjects as $cat) {
        $categoryMap[(int)$cat->getId()] = trim((string)$cat->getCategoryName());
    }
}

$items = $diseasesDao->getObjects(
    1,
    '1>0',
    array('id' => 'DESC'),
    10000
);

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$headers = array(
    'ID',
    'Mã ICD-10',
    'Tên bệnh',
    'Nhóm bệnh',
    'Triệu chứng',
    'Mô tả',
    'Trạng thái',
    'Ngày tạo'
);

foreach ($headers as $i => $header) {
    $sheet->setCellValueByColumnAndRow($i + 1, 1, $header);
}

$rowIndex = 2;

if ($items && is_array($items)) {
    foreach ($items as $item) {
        $categoryId = (int)$item->getCategoryId();

        $sheet->setCellValueByColumnAndRow(1, $rowIndex, $item->getId());
        $sheet->setCellValueByColumnAndRow(2, $rowIndex, $item->getIcdCode());
        $sheet->setCellValueByColumnAndRow(3, $rowIndex, $item->getDiseaseName());
        $sheet->setCellValueByColumnAndRow(4, $rowIndex, $categoryMap[$categoryId] ?? 'Chưa phân loại');
        $sheet->setCellValueByColumnAndRow(5, $rowIndex, $item->getCommonSymptoms());
        $sheet->setCellValueByColumnAndRow(6, $rowIndex, $item->getDescription());
        $sheet->setCellValueByColumnAndRow(7, $rowIndex, ((int)$item->getIsActive() === 1 ? 'Hoạt động' : 'Ẩn'));
        $sheet->setCellValueByColumnAndRow(8, $rowIndex, $item->getCreatedAt());

        $rowIndex++;
    }
}

foreach (range('A', 'H') as $column) {
    $sheet->getColumnDimension($column)->setAutoSize(true);
}

$fileName = 'diseases_export_' . date('Ymd_His') . '.xlsx';

while (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;