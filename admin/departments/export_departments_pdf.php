<?php
require_once "../../config.php";
require_once "../../vendor/autoload.php";

$degree = $_GET['degree'] ?? '';
$type   = $_GET['type'] ?? '';

class PDF extends TCPDF {
    public function Header() {
        if (file_exists(__DIR__ . '/../../assets/logo.png')) {
            $this->Image(__DIR__ . '/../../assets/logo.png', 15, 10, 22);
        }
        $this->SetFont('helvetica','B',14);
        $this->Cell(0,8,'SMART ATTENDANCE SYSTEM',0,1,'C');
        $this->SetFont('helvetica','',12);
        $this->Cell(0,7,'Department List',0,1,'C');
        $this->Ln(6);
    }
}

$pdf = new PDF('P','mm','A4');
$pdf->SetMargins(15,32,15);
$pdf->AddPage();
$pdf->SetFont('helvetica','',11);

/* FILTER INFO */
$labelW=30; $colonW=6; $valueW=60;

$pdf->Cell($labelW,7,'Degree',0,0);
$pdf->Cell($colonW,7,':',0,0);
$pdf->Cell($valueW,7,$degree ?: 'All',0,1);

$pdf->Cell($labelW,7,'Dept Type',0,0);
$pdf->Cell($colonW,7,':',0,0);
$pdf->Cell($valueW,7,$type ?: 'All',0,1);

$pdf->Ln(6);

/* TABLE HEADER */
$pdf->SetFont('helvetica','B',11);
$pdf->Cell(40,8,'Degree',1,0,'C');
$pdf->Cell(90,8,'Department Name',1,0,'C');
$pdf->Cell(45,8,'Type',1,1,'C');

$pdf->SetFont('helvetica','',11);

$sql = "SELECT Degree, DeptName, DeptType FROM departments WHERE 1=1";
if ($degree) $sql .= " AND Degree='".$conn->real_escape_string($degree)."'";
if ($type)   $sql .= " AND DeptType='".$conn->real_escape_string($type)."'";
$sql .= " ORDER BY Degree, DeptName";

$r = $conn->query($sql);

while ($d = $r->fetch_assoc()) {
    $pdf->Cell(40,8,$d['Degree'],1,0,'C');
    $pdf->Cell(90,8,$d['DeptName'],1,0,'L');
    $pdf->Cell(45,8,$d['DeptType'],1,1,'C');
}

$pdf->Ln(12);
$pdf->Cell(0,8,'ADMIN SIGNATURE',0,1,'R');

$pdf->Output("Departments.pdf","D");
exit;
