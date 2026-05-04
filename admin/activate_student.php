<?php
session_start();
require_once "../config.php";

if (!isset($_SESSION['admin_id'])) {
    exit("Unauthorized");
}

$regno = $_POST['regno'] ?? '';

if ($regno === '') {
    exit("Invalid request");
}

/* Check reason */
$stmt = $conn->prepare("
    SELECT InactiveReason 
    FROM students 
    WHERE RegNo=? AND Status='Inactive'
");
$stmt->bind_param("s", $regno);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();

if (!$res) {
    exit("Student not found or already active");
}

if ($res['InactiveReason'] === 'Discontinued') {
    exit("Discontinued students cannot be activated");
}

/* Activate */
$up = $conn->prepare("
    UPDATE students 
    SET Status='Active', InactiveReason=NULL 
    WHERE RegNo=?
");
$up->bind_param("s", $regno);

if ($up->execute()) {
    echo "Student activated successfully";
} else {
    echo "Activation failed";
}
