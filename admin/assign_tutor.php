<?php
session_start();
require_once "../config.php";
if (!isset($_SESSION['admin_id'])) exit;

$fid = $_POST['faculty_id'];
$degree = $_POST['degree'];
$dept = $_POST['department'];
$year = $_POST['year'];

$conn->query("
INSERT INTO tutor_assignment (FacultyID,Degree,Department,Year)
VALUES ('$fid','$degree','$dept',$year)
ON DUPLICATE KEY UPDATE
Degree='$degree', Department='$dept', Year=$year
");

echo "ASSIGNED";
