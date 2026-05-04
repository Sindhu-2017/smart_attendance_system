<?php
session_start();
require_once "../config.php";
if (!isset($_SESSION['admin_id'])) exit;

$id = $_POST['faculty_id'];

$conn->begin_transaction();

$conn->query("DELETE FROM qr_sessions WHERE teacher_id='$id'");
$conn->query("DELETE FROM subject_teachers WHERE teacher_id='$id'");
$conn->query("DELETE FROM tutor_assignment WHERE FacultyID='$id'");
$conn->query("DELETE FROM faculty WHERE FacultyID='$id'");

$conn->commit();

echo "REMOVED";
