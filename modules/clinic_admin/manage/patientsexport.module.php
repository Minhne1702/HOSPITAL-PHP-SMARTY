<?php

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_patients.class.php';
require_once ROOT_PATH . 'classes/PhpSpreadSheet/PhpOffice/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

global $clinicUserInfo;

$clinicUserInfo->checkPermission('patients', 'view');

$patientsDao = new ClinicPatients();

$items = $patientsDao->getObjects(
    1,
    '1>0',
    array('id' => 'DESC'),
    10000
);

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$headers = array(
    'ID',
    'Mã BN',
    'Họ tên',
    'Ngày sinh',
    'Giới tính',
    'CCCD',
    'BHYT',
    'SĐT',
    'Email',
    'Địa chỉ',
    'Tiền sử bệnh',
    'Dị ứng thuốc',
    'Trạng thái',
    'Ngày tạo'
);

foreach ($headers as $i => $header) {
    $sheet->setCellValueByColumnAndRow($i + 1, 1, $header);
}

$rowIndex = 2;

if ($items && is_array($items)) {
    foreach ($items as $patient) {
        $id = (int)$patient->getId();

        $sheet->setCellValueByColumnAndRow(1, $rowIndex, $id);
        $sheet->setCellValueByColumnAndRow(2, $rowIndex, 'BN-' . str_pad($id, 6, '0', STR_PAD_LEFT));
        $sheet->setCellValueByColumnAndRow(3, $rowIndex, $patient->getFullName());
        $sheet->setCellValueByColumnAndRow(4, $rowIndex, $patient->getBirthDate());
        $sheet->setCellValueByColumnAndRow(5, $rowIndex, $patient->getGender());
        $sheet->setCellValueByColumnAndRow(6, $rowIndex, $patient->getCccd());
        $sheet->setCellValueByColumnAndRow(7, $rowIndex, $patient->getBhytCode());
        $sheet->setCellValueByColumnAndRow(8, $rowIndex, $patient->getPhone());
        $sheet->setCellValueByColumnAndRow(9, $rowIndex, $patient->getEmail());
        $sheet->setCellValueByColumnAndRow(10, $rowIndex, $patient->getAddress());
        $sheet->setCellValueByColumnAndRow(11, $rowIndex, $patient->getMedicalHistory());
        $sheet->setCellValueByColumnAndRow(12, $rowIndex, method_exists($patient, 'getDrugAllergies') ? $patient->getDrugAllergies() : '');
        $sheet->setCellValueByColumnAndRow(13, $rowIndex, ((int)$patient->getIsActive() === 1 ? 'Hoạt động' : 'Đã delete'));
        $sheet->setCellValueByColumnAndRow(14, $rowIndex, $patient->getCreatedAt());

        $rowIndex++;
    }
}

foreach (range('A', 'N') as $column) {
    $sheet->getColumnDimension($column)->setAutoSize(true);
}

$fileName = 'patients_export_' . date('Ymd_His') . '.xlsx';

while (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;