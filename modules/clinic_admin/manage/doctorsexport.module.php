<?php

include_once ROOT_PATH . 'includes/clinic_admin/functions.inc.php';
include_once ROOT_PATH . 'classes/dao/clinic_doctors.class.php';
include_once ROOT_PATH . 'classes/dao/clinic_users.class.php';
require_once ROOT_PATH . 'classes/PhpSpreadSheet/PhpOffice/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

global $clinicUserInfo;

$clinicUserInfo->checkPermission('doctors', 'view');

$doctorsDao = new ClinicDoctors();
$usersDao = new ClinicUsers();

$items = $doctorsDao->getObjects(
    1,
    '1>0',
    array('id' => 'DESC'),
    10000
);

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$headers = array(
    'ID',
    'Mã bác sĩ',
    'Họ tên',
    'Chuyên khoa',
    'Bằng cấp',
    'Email',
    'Số điện thoại',
    'Trạng thái',
    'Ngày tạo'
);

foreach ($headers as $i => $header) {
    $sheet->setCellValueByColumnAndRow($i + 1, 1, $header);
}

$rowIndex = 2;

if ($items && is_array($items)) {
    foreach ($items as $doctor) {
        $user = null;
        $userId = (int)$doctor->getUserId();

        if ($userId > 0) {
            $user = $usersDao->getObject($userId);
        }

        $sheet->setCellValueByColumnAndRow(1, $rowIndex, $doctor->getId());
        $sheet->setCellValueByColumnAndRow(2, $rowIndex, $doctor->getDoctorCode());
        $sheet->setCellValueByColumnAndRow(3, $rowIndex, $doctor->getFullName());
        $sheet->setCellValueByColumnAndRow(4, $rowIndex, $doctor->getSpecialty());
        $sheet->setCellValueByColumnAndRow(5, $rowIndex, $doctor->getDegree());
        $sheet->setCellValueByColumnAndRow(6, $rowIndex, $user ? $user->getEmail() : '');
        $sheet->setCellValueByColumnAndRow(7, $rowIndex, $user ? $user->getPhone() : '');
        $sheet->setCellValueByColumnAndRow(8, $rowIndex, ((int)$doctor->getIsActive() === 1 ? 'Hoạt động' : 'Nghỉ việc'));
        $sheet->setCellValueByColumnAndRow(9, $rowIndex, $doctor->getCreatedAt());

        $rowIndex++;
    }
}

foreach (range('A', 'I') as $column) {
    $sheet->getColumnDimension($column)->setAutoSize(true);
}

$fileName = 'doctors_export_' . date('Ymd_His') . '.xlsx';

while (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;