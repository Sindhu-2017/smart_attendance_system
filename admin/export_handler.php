<?php
session_start();
require_once __DIR__ . '/../config.php';

$tab = $_GET['tab'] ?? 'daily';
$dep = $_GET['department'];
$yr = $_GET['year'];

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="Report_'.$dep.'_'.$tab.'.csv"');

$output = fopen('php://output', 'w');

if($tab == 'daily') {
    fputcsv($output, ['Hour', 'Subject', 'Present', 'Absent', 'Percentage']);
    $date = $_GET['date'];
    $q = $conn->prepare("SELECT id,hour,subject_name FROM qr_sessions WHERE department=? AND year=? AND DATE(created_at)=?");
    $q->bind_param("sis", $dep, $yr, $date); $q->execute(); $r = $q->get_result();
    
    while($row = $r->fetch_assoc()) {
        $p = $conn->query("SELECT COUNT(*) c FROM attendance WHERE QRSessionID=".$row['id'])->fetch_assoc()['c'];
        $t = $conn->query("SELECT COUNT(*) c FROM students WHERE Department='$dep' AND Year=$yr")->fetch_assoc()['c'];
        $perc = $t ? round(($p/$t)*100, 2) . "%" : "0%";
        fputcsv($output, [$row['hour'], $row['subject_name'], $p, ($t-$p), $perc]);
    }
}
// Add similar blocks for 'monthly' if needed
fclose($output);