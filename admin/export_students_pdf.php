<?php
ob_start();

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../vendor/autoload.php';

/* ===========================
   GET FILTER PARAMETERS
   =========================== */
$degree = $_GET['degree'] ?? '';
$type   = $_GET['type'] ?? '';
$dept   = $_GET['department'] ?? '';
$year   = $_GET['year'] ?? '';
$status = $_GET['status'] ?? 'Active'; // DEFAULT ACTIVE

if (!$degree || !$type || !$dept || !$year) {
    ob_end_clean();
    die("Invalid filters");
}

/* ===========================
   PDF CLASS
   =========================== */
class PDF extends TCPDF {
    public function Header(){
        if (file_exists(__DIR__.'/../assets/logo.png')) {
            $this->Image(__DIR__.'/../assets/logo.png', 15, 10, 22);
        }
        $this->SetFont('helvetica','B',14);
        $this->Cell(0,8,'SMART ATTENDANCE SYSTEM',0,1,'C');
        $this->SetFont('helvetica','',12);
        $this->Cell(0,7,'Student List',0,1,'C');
        $this->Ln(6);
    }
}

/* ===========================
   INIT PDF
   =========================== */
$pdf = new PDF('L','mm','A4');
$pdf->SetMargins(15,32,15);
$pdf->AddPage();
$pdf->SetFont('helvetica','',11);

/* ===========================
   FILTER INFO
   =========================== */
$labelW = 28;
$colonW = 6;
$valueW = 60;
$gap    = 12;

$pdf->Cell($labelW,7,'Degree',0,0);
$pdf->Cell($colonW,7,':',0,0);
$pdf->Cell($valueW,7,$degree,0,0);
$pdf->Cell($gap,7,'',0,0);
$pdf->Cell($labelW,7,'Dept Type',0,0);
$pdf->Cell($colonW,7,':',0,0);
$pdf->Cell($valueW,7,$type,0,1);

$pdf->Cell($labelW,7,'Department',0,0);
$pdf->Cell($colonW,7,':',0,0);
$pdf->Cell($valueW,7,$dept,0,0);
$pdf->Cell($gap,7,'',0,0);
$pdf->Cell($labelW,7,'Year',0,0);
$pdf->Cell($colonW,7,':',0,0);
$pdf->Cell($valueW,7,$year,0,1);

$pdf->Cell($labelW,7,'Status',0,0);
$pdf->Cell($colonW,7,':',0,0);
$pdf->Cell($valueW,7,$status,0,1);

$pdf->Ln(6);

/* ===========================
   TABLE HEADER
   =========================== */
$pdf->SetFont('helvetica','B',11);
$pdf->Cell(45,8,'Register No',1,0,'C');
$pdf->Cell(70,8,'Student Name',1,0,'C');
$pdf->Cell(35,8,'Degree',1,0,'C');
$pdf->Cell(35,8,'Dept Type',1,0,'C');
$pdf->Cell(60,8,'Department',1,0,'C');
$pdf->Cell(25,8,'Year',1,1,'C');

$pdf->SetFont('helvetica','',11);

/* ===========================
   FETCH STUDENTS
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
$r = $q->get_result();

/* ===========================
   TABLE DATA
   =========================== */
if ($r->num_rows === 0) {
    $pdf->Cell(270,10,'No students found for selected filters',1,1,'C');
} else {
    while ($row = $r->fetch_assoc()) {
        $pdf->Cell(45,8,$row['RegNo'],1,0,'C');
        $pdf->Cell(70,8,$row['Name'],1,0,'L');
        $pdf->Cell(35,8,$row['Degree'],1,0,'C');
        $pdf->Cell(35,8,$row['DeptType'],1,0,'C');
        $pdf->Cell(60,8,$row['Department'],1,0,'L');
        $pdf->Cell(25,8,$row['Year'],1,1,'C');
    }
}

/* ===========================
   FOOTER
   =========================== */
$pdf->Ln(12);
$pdf->Cell(0,8,'ADMIN SIGNATURE',0,1,'R');

/* ===========================
   OUTPUT
   =========================== */
ob_end_clean();
$pdf->Output("Students_{$dept}_Y{$year}_{$status}.pdf", "D");
exit;
