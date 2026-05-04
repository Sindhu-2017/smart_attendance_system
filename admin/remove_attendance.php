<?php
session_start();
require_once "../config.php";
if (!isset($_SESSION['faculty_id'])) exit;

$attendance_id = (int)$_POST['attendance_id'];

$conn->query("DELETE FROM attendance WHERE AttendanceID=$attendance_id");

echo "REMOVED";
