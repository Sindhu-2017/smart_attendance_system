<?php
require '../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

/* ================= CREATE EXCEL ================= */
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle("Classrooms");

/* ================= HEADERS ================= */
$headers = [
    'Room Number',
    'Degree (UG / PG)',
    'Dept Type (Aided / Unaided)',
    'Department Name',
    'Year',
    'Latitude',
    'Longitude'
];

$col = 'A';
foreach ($headers as $h) {
    $sheet->setCellValue($col . '1', $h);
    $sheet->getStyle($col . '1')->getFont()->setBold(true);
    $sheet->getColumnDimension($col)->setWidth(28);
    $col++;
}

/* ================= SAMPLE ROW ================= */
$sheet->fromArray([
    ['A101', 'UG', 'Aided', 'Computer Technology', 2, 11.016844, 76.955832],
], null, 'A2');

/* ================= DROPDOWNS ================= */

/* Degree */
$degreeDV = new DataValidation();
$degreeDV->setType(DataValidation::TYPE_LIST);
$degreeDV->setErrorStyle(DataValidation::STYLE_STOP);
$degreeDV->setAllowBlank(false);
$degreeDV->setShowDropDown(true);
$degreeDV->setFormula1('"UG,PG"');

/* Dept Type */
$typeDV = new DataValidation();
$typeDV->setType(DataValidation::TYPE_LIST);
$typeDV->setErrorStyle(DataValidation::STYLE_STOP);
$typeDV->setAllowBlank(false);
$typeDV->setShowDropDown(true);
$typeDV->setFormula1('"Aided,Unaided"');

/* Apply dropdowns (rows 2–500) */
for ($r = 2; $r <= 500; $r++) {
    $sheet->getCell("B$r")->setDataValidation(clone $degreeDV);
    $sheet->getCell("C$r")->setDataValidation(clone $typeDV);
}

/* ================= NOTES ================= */
$sheet->setCellValue('A4', 'NOTE:');
$sheet->setCellValue(
    'B4',
    'Do not change column order. Department Name must match the system exactly. Latitude/Longitude must be decimal.'
);
$sheet->mergeCells('B4:G4');
$sheet->getStyle('A4')->getFont()->setBold(true);

/* ================= DOWNLOAD ================= */
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="Classroom_Excel_Template.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
