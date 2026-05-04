<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../vendor/autoload.php';

$degree = $_GET['degree'] ?? '';
$type   = $_GET['type'] ?? '';
$dept   = $_GET['department'] ?? '';

if(!$degree || !$type || !$dept){
    die("Invalid filters");
}

class PDF extends TCPDF {
    public function Header(){
        if(file_exists(__DIR__.'/../assets/logo.png')){
            $this->Image(__DIR__.'/../assets/logo.png', 15, 10, 22);
        }
        $this->SetFont('helvetica','B',14);
        $this->Cell(0,8,'SMART ATTENDANCE SYSTEM',0,1,'C');
        $this->SetFont('helvetica','',12);
        $this->Cell(0,7,'Faculty List',0,1,'C');
        $this->Ln(6);
    }
}

$pdf = new PDF('L','mm','A4');
$pdf->SetMargins(15,32,15);
$pdf->AddPage();
$pdf->SetFont('helvetica','',11);

/* FILTER INFO */
$labelW=28; $colonW=6; $valueW=60; $gap=12;

$pdf->Cell($labelW,7,'Degree',0,0);
$pdf->Cell($colonW,7,':',0,0);
$pdf->Cell($valueW,7,$degree,0,0);
$pdf->Cell($gap,7,'',0,0);
$pdf->Cell($labelW,7,'Dept Type',0,0);
$pdf->Cell($colonW,7,':',0,0);
$pdf->Cell($valueW,7,$type,0,1);

$pdf->Cell($labelW,7,'Department',0,0);
$pdf->Cell($colonW,7,':',0,0);
$pdf->Cell($valueW,7,$dept,0,1);

$pdf->Ln(6);

/* TABLE HEADER */
$pdf->SetFont('helvetica','B',11);
$pdf->Cell(45,8,'Faculty ID',1,0,'C');
$pdf->Cell(60,8,'Name',1,0,'C');
$pdf->Cell(70,8,'Email',1,0,'C');
$pdf->Cell(35,8,'Phone',1,0,'C');
$pdf->Cell(35,8,'Role',1,1,'C');

$pdf->SetFont('helvetica','',11);

$q = $conn->prepare("
    SELECT FacultyID, Name, Email, Phone, Role
    FROM faculty
    WHERE Degree=? AND DeptType=? AND Department=?
    ORDER BY FacultyID
");
$q->bind_param("sss", $degree, $type, $dept);
$q->execute();
$r = $q->get_result();

while($row = $r->fetch_assoc()){
    $pdf->Cell(45,8,$row['FacultyID'],1,0,'C');
    $pdf->Cell(60,8,$row['Name'],1,0,'L');
    $pdf->Cell(70,8,$row['Email'],1,0,'L');
    $pdf->Cell(35,8,$row['Phone'],1,0,'C');
    $pdf->Cell(35,8,$row['Role'],1,1,'C');
}

$pdf->Ln(12);
$pdf->Cell(0,8,'ADMIN SIGNATURE',0,1,'R');

$pdf->Output("Faculty_$dept.pdf","D");
exit;
