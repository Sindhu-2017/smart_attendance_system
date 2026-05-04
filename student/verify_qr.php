<?php
session_start();
require_once __DIR__ . "/../config.php";

if (!isset($_SESSION['student_id'])) {
    header("Location: ../student_login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['token'])) {
    die("Invalid Request");
}

$student_id = (int)$_SESSION['student_id'];
$token = $_POST['token'];

// Get session ID
$q = $conn->prepare("SELECT id FROM qr_sessions WHERE qr_token=?");
$q->bind_param("s", $token);
$q->execute();
$qr = $q->get_result()->fetch_assoc();
$q->close();

if(!$qr){
    die("Session not found");
}

// Check duplicate again for safety
$check = $conn->prepare("SELECT AttendanceID FROM attendance WHERE StudentID=? AND QRSessionID=?");
$check->bind_param("ii", $student_id, $qr['id']);
$check->execute();
if($check->get_result()->num_rows > 0){
    echo "<script>alert('Already Marked!'); window.location.href='../student_dashboard.php';</script>";
    exit;
}

$_SESSION['qr_token'] = $token;
header("Location: verify_location.php");
exit;
?>