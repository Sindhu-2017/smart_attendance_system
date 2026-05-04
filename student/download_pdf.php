<?php
session_start();
require_once "../config.php";

if (!isset($_SESSION['student_id'])) { exit; }

$student_id = (int)$_SESSION['student_id'];
$student_name = $_SESSION['student_name'];

// --- Re-calculate Percentage (Same logic as above) ---
$stu_stmt = $conn->prepare("SELECT Department, Year FROM students WHERE StudentID = ?");
$stu_stmt->bind_param("i", $student_id);
$stu_stmt->execute();
$stu = $stu_stmt->get_result()->fetch_assoc();

$work_days_query = $conn->prepare("SELECT COUNT(DISTINCT DATE(created_at)) AS c FROM qr_sessions WHERE department=? AND year=?");
$work_days_query->bind_param("ss", $stu['Department'], $stu['Year']);
$work_days_query->execute();
$total_days = (int)$work_days_query->get_result()->fetch_assoc()['c'];
$total_hours = $total_days * 5;

$present_stmt = $conn->prepare("SELECT COUNT(*) as present FROM attendance WHERE StudentID = ? AND Status = 'Present'");
$present_stmt->bind_param("i", $student_id);
$present_stmt->execute();
$attended_hours = $present_stmt->get_result()->fetch_assoc()['present'];
$percentage = ($total_hours > 0) ? round(($attended_hours / $total_hours) * 100, 2) : 0;

// Data Fetch
$history_stmt = $conn->prepare("SELECT a.Date, a.Status, q.subject_name, q.hour FROM attendance a JOIN qr_sessions q ON q.id = a.QRSessionID WHERE a.StudentID = ? ORDER BY a.Date DESC");
$history_stmt->bind_param("i", $student_id);
$history_stmt->execute();
$res = $history_stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Report_<?= $student_name ?>_<?= date('Y-m-d') ?></title>
    <style>
        body { font-family: sans-serif; padding: 20px; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 20px; }
        .summary { margin-bottom: 20px; padding: 15px; background: #f9f9f9; border-radius: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #007bff; color: white; }
        .present { color: green; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h2>Attendance Report</h2>
        <p>Date: <?= date('d-M-Y') ?></p>
    </div>

    <div class="summary">
        <strong>Name:</strong> <?= $student_name ?><br>
        <strong>Total Working Hours:</strong> <?= $total_hours ?><br>
        <strong>Attended Hours:</strong> <?= $attended_hours ?><br>
        <strong>Overall Percentage:</strong> <span style="font-size: 1.2em; color: #007bff;"><?= $percentage ?>%</span>
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th><th>Subject</th><th>Hour</th><th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $res->fetch_assoc()): ?>
            <tr>
                <td><?= date('d-m-Y', strtotime($row['Date'])) ?></td>
                <td><?= $row['subject_name'] ?></td>
                <td><?= $row['hour'] ?></td>
                <td class="present"><?= $row['Status'] ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <script>
        window.onload = function() {
            window.print(); // Browser print will allow saving as PDF
        }
    </script>
</body>
</html>