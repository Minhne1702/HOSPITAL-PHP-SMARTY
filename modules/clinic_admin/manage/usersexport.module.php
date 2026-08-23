<?php

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';
require_once ROOT_PATH . 'classes/PhpSpreadSheet/PhpOffice/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

global $clinicUserInfo;

$clinicUserInfo->checkPermission('users', 'view');

$usersDao = new ClinicUsers();

$items = $usersDao->getObjects(
    1,
    '1>0',
    array('id' => 'DESC'),
    10000
);

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$headers = array(
    'ID',
    'Họ tên',
    'Email',
    'Số điện thoại',
    'Vai trò',
    'Trạng thái',
    'Ngày tạo'
);

$col = 1;
foreach ($headers as $header) {
    $sheet->setCellValueByColumnAndRow($col, 1, $header);
    $col++;
}

$rowIndex = 2;

if ($items && is_array($items)) {
    foreach ($items as $user) {
        $sheet->setCellValueByColumnAndRow(1, $rowIndex, $user->getId());
        $sheet->setCellValueByColumnAndRow(2, $rowIndex, $user->getFullName());
        $sheet->setCellValueByColumnAndRow(3, $rowIndex, $user->getEmail());
        $sheet->setCellValueByColumnAndRow(4, $rowIndex, $user->getPhone());
        $sheet->setCellValueByColumnAndRow(5, $rowIndex, $user->getRole());
        $sheet->setCellValueByColumnAndRow(6, $rowIndex, ((int)$user->getIsActive() === 1 ? 'Hoạt động' : 'Vô hiệu hóa'));
        $sheet->setCellValueByColumnAndRow(7, $rowIndex, $user->getCreatedAt());

        $rowIndex++;
    }
}

foreach (range('A', 'G') as $column) {
    $sheet->getColumnDimension($column)->setAutoSize(true);
}

$fileName = 'users_export_' . date('Ymd_His') . '.xlsx';

while (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;