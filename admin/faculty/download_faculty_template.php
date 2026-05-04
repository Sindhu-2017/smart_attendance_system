<?php
require '../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle("Faculty");

/* HEADERS */
$headers = [
    'Name',
    'Email',
    'Degree',
    'Dept Type',
    'Department',
    'Phone',
    'Role',
    'Year (Tutor Only)',
    'Tutor Priority (1 or 2)'
];

$col = 'A';
foreach ($headers as $h) {
    $sheet->setCellValue($col.'1', $h);
    $sheet->getStyle($col.'1')->getFont()->setBold(true);
    $sheet->getColumnDimension($col)->setWidth(28);
    $col++;
}

/* DEGREE DROPDOWN */
$degreeValidation = new DataValidation();
$degreeValidation->setType(DataValidation::TYPE_LIST);
$degreeValidation->setFormula1('"UG,PG"');
$degreeValidation->setShowDropDown(true);

/* DEPT TYPE DROPDOWN */
$typeValidation = new DataValidation();
$typeValidation->setType(DataValidation::TYPE_LIST);
$typeValidation->setFormula1('"Aided,Unaided"');
$typeValidation->setShowDropDown(true);

/* ROLE DROPDOWN */
$roleValidation = new DataValidation();
$roleValidation->setType(DataValidation::TYPE_LIST);
$roleValidation->setFormula1('"Tutor,Department Staff"');
$roleValidation->setShowDropDown(true);

/* APPLY VALIDATION */
for ($i = 2; $i <= 500; $i++) {
    $sheet->getCell("C$i")->setDataValidation(clone $degreeValidation);
    $sheet->getCell("D$i")->setDataValidation(clone $typeValidation);
    $sheet->getCell("G$i")->setDataValidation(clone $roleValidation);
}

/* SAMPLE ROW */
$sheet->fromArray([
    [
        'Faculty Name',
        'faculty@college.edu',
        'UG',
        'Unaided',
        'Computer Science',
        '9876543210',
        'Tutor',
        2,
        1
    ]
], null, 'A2');

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="Faculty_Excel_Template.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
