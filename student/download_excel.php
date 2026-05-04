<?php
session_start();
require_once "../config.php";

if (!isset($_SESSION['student_id'])) { exit; }

$student_id = (int)$_SESSION['student_id'];
$student_name = $_SESSION['student_name'];
$dep = $_SESSION['dept'] ?? 'CT'; 

// --- Percentage Calculation ---
$work_days_query = $conn->prepare("SELECT COUNT(DISTINCT DATE(created_at)) AS c FROM qr_sessions WHERE department=(SELECT Department FROM students WHERE StudentID=?)");
$work_days_query->bind_param("i", $student_id);
$work_days_query->execute();
$total_days = (int)$work_days_query->get_result()->fetch_assoc()['c'];
$total_hours = $total_days * 5;

$present_stmt = $conn->prepare("SELECT COUNT(*) as present FROM attendance WHERE StudentID = ? AND Status = 'Present'");
$present_stmt->bind_param("i", $student_id);
$present_stmt->execute();
$attended_hours = $present_stmt->get_result()->fetch_assoc()['present'];

$percentage = ($total_hours > 0) ? round(($attended_hours / $total_hours) * 100, 2) : 0;

// Filename with Date (e.g., Attendance_John_2024-05-20.csv)
$filename = "Attendance_" . str_replace(' ', '_', $student_name) . "_" . date('Y-m-d') . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');

// Summary Info
fputcsv($output, ["Student Name:", $student_name]);
fputcsv($output, ["Report Date:", date('d-m-Y')]);
fputcsv($output, ["Overall Attendance %:", $percentage . "%"]);
fputcsv($output, []); // Empty row for spacing

// Table Headers
fputcsv($output, ['Date', 'Subject', 'Hour', 'Status', 'Face Verified']);

// Data Rows
$query = "SELECT a.Date, a.Status, a.FaceVerified, q.subject_name, q.hour 
          FROM attendance a 
          JOIN qr_sessions q ON q.id = a.QRSessionID 
          WHERE a.StudentID = ? ORDER BY a.Date DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        date('d-m-Y', strtotime($row['Date'])),
        $row['subject_name'],
        $row['hour'],
        $row['Status'],
        ($row['FaceVerified'] ? 'Verified' : 'Not Verified')
    ]);
}
fclose($output);
exit;