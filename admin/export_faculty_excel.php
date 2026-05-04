<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$degree = $_GET['degree'] ?? '';
$type   = $_GET['type'] ?? '';
$dept   = $_GET['department'] ?? '';

if(!$degree || !$type || !$dept){
    die("Invalid filters");
}

$q = $conn->prepare("
    SELECT FacultyID, Name, Email, Phone, Role
    FROM faculty
    WHERE Degree=? AND DeptType=? AND Department=?
    ORDER BY FacultyID
");
$q->bind_param("sss", $degree, $type, $dept);
$q->execute();
$res = $q->get_result();

$sheet = new Spreadsheet();
$s = $sheet->getActiveSheet();

$headers = ["Faculty ID","Name","Email","Phone","Role"];
$col = 'A';
foreach($headers as $h){
    $s->setCellValue($col.'1', $h);
    $s->getStyle($col.'1')->getFont()->setBold(true);
    $s->getColumnDimension($col)->setWidth(28);
    $col++;
}

$r = 2;
while($row = $res->fetch_assoc()){
    $s->fromArray(array_values($row), null, "A$r");
    $r++;
}

header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
header("Content-Disposition: attachment; filename=Faculty_$dept.xlsx");
header("Cache-Control: max-age=0");

(new Xlsx($sheet))->save("php://output");
exit;
