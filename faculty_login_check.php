<?php
session_start();
require_once __DIR__ . '/config.php';



if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: faculty_login.php");
    exit();
}

$faculty_id = trim($_POST['faculty_id']);
$password   = trim($_POST['password']);

// 1. COMMON PASSWORD CHECK
if ($password !== "kasc123") {
    header("Location: faculty_login.php?error=1");
    exit();
}

// 2. FETCH FACULTY DETAILS
$stmt = $conn->prepare("
    SELECT FacultyID, Name, Role, Department
    FROM faculty
    WHERE FacultyID = ?
    LIMIT 1
");
$stmt->bind_param("s", $faculty_id);
$stmt->execute();
$res = $stmt->get_result();

if (!($row = $res->fetch_assoc())) {
    header("Location: faculty_login.php?error=1");
    exit();
}

// 3. SET SESSION VALUES
$_SESSION['faculty_id']        = $row['FacultyID'];
$_SESSION['faculty_name']      = $row['Name'];
$_SESSION['faculty_role']      = $row['Role'];
$_SESSION['faculty_department'] = $row['Department'];   // FIXED — REQUIRED

// 4. LOAD SUBJECTS ASSIGNED TO STAFF/TUTOR
$q = $conn->prepare("
    SELECT DISTINCT subject_code, department
    FROM subject_teachers
    WHERE teacher_id = ?
");
$q->bind_param("s", $row['FacultyID']);
$q->execute();
$result = $q->get_result();

$assigned_subjects = [];
$assigned_departments = [];

while ($r = $result->fetch_assoc()) {
    if (!empty($r['subject_code'])) {
        $assigned_subjects[] = $r['subject_code'];
    }
    if (!empty($r['department'])) {
        $assigned_departments[] = $r['department'];
    }
}

$_SESSION['assigned_subjects'] = $assigned_subjects;
$_SESSION['assigned_departments'] = $assigned_departments;

// 5. REDIRECT TO DASHBOARD
header("Location: faculty/faculty_dashboard.php");
exit();
?>
