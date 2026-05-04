<?php
require '../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

/* ================= CREATE SPREADSHEET ================= */
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Students');

/*
 FINAL Excel Column Mapping (MATCHES IMPORT CODE)

 A → JoiningYear
 B → Name
 C → Degree
 D → DeptType
 E → Department Name
 F → Study Year
 G → Photo
*/
$headers = [
    'Joining Year',
    'Student Name',
    'Degree (UG / PG)',
    'Dept Type (Aided / Unaided)',
    'Department Name',
    'Study Year',
    'Photo (eg: 231CT001.jpg)'
];

$col = 'A';
foreach ($headers as $header) {
    $sheet->setCellValue($col.'1', $header);
    $sheet->getStyle($col.'1')->getFont()->setBold(true);
    $sheet->getColumnDimension($col)->setWidth(26);
    $col++;
}

/* ================= SAMPLE DATA ================= */
$sheet->fromArray([
    [2023, 'Ravi Kumar', 'UG', 'Aided',   'Computer Technology', 1, '231CT003.jpg'],
    [2023, 'Anitha S',   'UG', 'Unaided', 'Computer Technology', 3, '231CT004.jpg'],
], null, 'A2');

/* ================= DEGREE DROPDOWN ================= */
$degreeValidation = new DataValidation();
$degreeValidation->setType(DataValidation::TYPE_LIST);
$degreeValidation->setErrorStyle(DataValidation::STYLE_STOP);
$degreeValidation->setAllowBlank(false);
$degreeValidation->setShowDropDown(true);
$degreeValidation->setFormula1('"UG,PG"');

for ($row = 2; $row <= 500; $row++) {
    $sheet->getCell("C$row")->setDataValidation(clone $degreeValidation);
}

/* ================= DEPT TYPE DROPDOWN ================= */
$typeValidation = new DataValidation();
$typeValidation->setType(DataValidation::TYPE_LIST);
$typeValidation->setErrorStyle(DataValidation::STYLE_STOP);
$typeValidation->setAllowBlank(false);
$typeValidation->setShowDropDown(true);
$typeValidation->setFormula1('"Aided,Unaided"');

for ($row = 2; $row <= 500; $row++) {
    $sheet->getCell("D$row")->setDataValidation(clone $typeValidation);
}

/* ================= DOWNLOAD ================= */
$filename = 'student_upload_template.xlsx';

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
