<?php

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_drugcategorys.class.php';
require_once ROOT_PATH . 'classes/PhpSpreadSheet/PhpOffice/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

global $clinicUserInfo;

$clinicUserInfo->checkPermission('drug-categories', 'view');

$dao = new ClinicDrugCategorys();

$items = $dao->getObjects(
    1,
    '1>0',
    array('id' => 'DESC'),
    10000
);

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$headers = array(
    'ID',
    'Mã nhóm',
    'Tên nhóm',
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

        $sheet->setCellValueByColumnAndRow(1, $rowIndex, $item->getId());
        $sheet->setCellValueByColumnAndRow(2, $rowIndex, $item->getCategoryCode());
        $sheet->setCellValueByColumnAndRow(3, $rowIndex, $item->getCategoryName());
        $sheet->setCellValueByColumnAndRow(4, $rowIndex, $item->getDescription());
        $sheet->setCellValueByColumnAndRow(
            5,
            $rowIndex,
            $item->getIsActive() ? 'Hoạt động' : 'Ẩn'
        );
        $sheet->setCellValueByColumnAndRow(6, $rowIndex, $item->getCreatedAt());

        $rowIndex++;
    }
}

foreach (range('A', 'F') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

$fileName = 'drug_categories_export_' . date('Ymd_His') . '.xlsx';

while (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;