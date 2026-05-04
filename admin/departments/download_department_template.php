<?php
require '../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

/* ---------- CREATE SPREADSHEET ---------- */
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle("Departments");

/*
COLUMN MAPPING (MUST MATCH add_department.php)
A = Degree
B = Department Name
C = Department Code
D = Department Type
*/

/* ---------- HEADERS ---------- */
$sheet->setCellValue('A1', 'Degree');
$sheet->setCellValue('B1', 'Department Name');
$sheet->setCellValue('C1', 'Department Code');
$sheet->setCellValue('D1', 'Department Type');

$sheet->getStyle('A1:D1')->getFont()->setBold(true);

$sheet->getColumnDimension('A')->setWidth(15);
$sheet->getColumnDimension('B')->setWidth(40);
$sheet->getColumnDimension('C')->setWidth(20);
$sheet->getColumnDimension('D')->setWidth(25);

/* ---------- DEGREE DROPDOWN (UG / PG) ---------- */
$degreeValidation = new DataValidation();
$degreeValidation->setType(DataValidation::TYPE_LIST);
$degreeValidation->setAllowBlank(false);
$degreeValidation->setShowDropDown(true);
$degreeValidation->setFormula1('"UG,PG"');

/* ---------- DEPT TYPE DROPDOWN (Aided / Unaided) ---------- */
$typeValidation = new DataValidation();
$typeValidation->setType(DataValidation::TYPE_LIST);
$typeValidation->setAllowBlank(false);
$typeValidation->setShowDropDown(true);
$typeValidation->setFormula1('"Aided,Unaided"');

/* ---------- APPLY VALIDATION ---------- */
for ($i = 2; $i <= 500; $i++) {
    $sheet->getCell("A$i")->setDataValidation(clone $degreeValidation);
    $sheet->getCell("D$i")->setDataValidation(clone $typeValidation);
}

/* ---------- SAMPLE ROW ---------- */
$sheet->setCellValue('A2', 'UG');
$sheet->setCellValue('B2', 'Computer Science');
$sheet->setCellValue('C2', 'CS');
$sheet->setCellValue('D2', 'Aided');

/* ---------- NOTE ---------- */
$sheet->setCellValue('A4', 'NOTE:');
$sheet->setCellValue(
    'B4',
    'DeptCode must be UPPERCASE (2–5 letters). Same DeptCode is allowed for UG and PG, but cannot repeat within the same Degree.'
);
$sheet->mergeCells('B4:D4');
$sheet->getStyle('A4')->getFont()->setBold(true);

/* ---------- DOWNLOAD ---------- */
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="Department_Excel_Template.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
