<?php
require_once "../../config.php";
require_once "../../vendor/autoload.php";

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$degree = $_GET['degree'] ?? '';
$type   = $_GET['type'] ?? '';

$sql = "SELECT Degree, DeptName, DeptType FROM departments WHERE 1=1";
if ($degree) $sql .= " AND Degree='".$conn->real_escape_string($degree)."'";
if ($type)   $sql .= " AND DeptType='".$conn->real_escape_string($type)."'";
$sql .= " ORDER BY Degree, DeptName";

$r = $conn->query($sql);

$sheet = new Spreadsheet();
$s = $sheet->getActiveSheet();

$headers = ["Degree", "Department Name", "Department Type"];
$col = 'A';
foreach ($headers as $h) {
    $s->setCellValue($col.'1', $h);
    $s->getStyle($col.'1')->getFont()->setBold(true);
    $s->getColumnDimension($col)->setWidth(30);
    $col++;
}

$row = 2;
while ($d = $r->fetch_assoc()) {
    $s->setCellValue("A$row", $d['Degree']);
    $s->setCellValue("B$row", $d['DeptName']);
    $s->setCellValue("C$row", $d['DeptType']);
    $row++;
}

header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
header("Content-Disposition: attachment; filename=Departments.xlsx");
header("Cache-Control: max-age=0");

(new Xlsx($sheet))->save("php://output");
exit;
