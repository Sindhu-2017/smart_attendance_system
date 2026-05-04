<?php
require "../config.php";
require "../vendor/autoload.php";

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/* ===========================
   GET FILTER PARAMETERS
   =========================== */
$degree = $_GET['degree'] ?? '';
$type   = $_GET['type'] ?? '';
$dept   = $_GET['department'] ?? '';
$year   = $_GET['year'] ?? '';
$status = $_GET['status'] ?? 'Active'; // DEFAULT = ACTIVE

if (!$degree || !$type || !$dept || !$year) {
    die("Invalid filters");
}

/* ===========================
   FETCH STUDENTS (STATUS FIX)
   =========================== */
$q = $conn->prepare("
    SELECT RegNo, Name, Degree, DeptType, Department, Year
    FROM students
    WHERE Degree = ?
      AND DeptType = ?
      AND Department = ?
      AND Year = ?
      AND Status = ?
    ORDER BY RegNo
");

$q->bind_param("sssis", $degree, $type, $dept, $year, $status);
$q->execute();
$res = $q->get_result();

/* ===========================
   CREATE EXCEL
   =========================== */
$sheet = new Spreadsheet();
$s = $sheet->getActiveSheet();

/* HEADERS */
$headers = ["Register No", "Name", "Degree", "Dept Type", "Department", "Year"];
$col = 'A';

foreach ($headers as $h) {
    $s->setCellValue($col . '1', $h);
    $s->getStyle($col . '1')->getFont()->setBold(true);
    $s->getColumnDimension($col)->setWidth(22);
    $col++;
}

/* DATA */
$r = 2;
if ($res->num_rows === 0) {
    $s->setCellValue("A$r", "No students found for selected filters");
    $s->mergeCells("A$r:F$r");
} else {
    while ($row = $res->fetch_assoc()) {
        $s->fromArray(array_values($row), null, "A$r");
        $r++;
    }
}

/* ===========================
   OUTPUT
   =========================== */
header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
header("Content-Disposition: attachment; filename=Students_{$dept}_Y{$year}_{$status}.xlsx");
header("Cache-Control: max-age=0");

(new Xlsx($sheet))->save("php://output");
exit;
