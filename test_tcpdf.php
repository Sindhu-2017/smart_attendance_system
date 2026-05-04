<?php
require_once __DIR__ . '/vendor/autoload.php';

$pdf = new TCPDF();
$pdf->AddPage();
$pdf->SetFont('helvetica', '', 12);
$pdf->Cell(0, 10, 'TCPDF OK', 0, 1);
$pdf->Output();
