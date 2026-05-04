<?php
// revoke_qr.php
session_start();
require_once __DIR__ . '/../config.php';

// only faculty allowed to revoke
if (!isset($_SESSION['faculty_id'])) {
    header("Location: ../faculty_login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['qr_id'])) {
    header("Location: generate_qr.php");
    exit();
}

$qr_id = (int) $_POST['qr_id'];
$teacher_id = $_SESSION['faculty_id'];

// Verify record and ownership (teacher_id)
$s = $conn->prepare("SELECT qr_path, teacher_id FROM qr_sessions WHERE id = ? LIMIT 1");
$s->bind_param("i", $qr_id);
$s->execute();
$res = $s->get_result();
$row = $res->fetch_assoc();
$s->close();

if (!$row) {
    $_SESSION['genqr_flash'] = "QR not found.";
    header("Location: generate_qr.php");
    exit();
}

// Allow revoke only by same teacher OR department staff (you can extend rules)
if ($row['teacher_id'] != $teacher_id && ($_SESSION['faculty_role'] ?? '') !== 'Department Staff') {
    $_SESSION['genqr_flash'] = "Not authorized to revoke.";
    header("Location: generate_qr.php");
    exit();
}

// Delete file
$webpath = $row['qr_path']; // e.g. uploads/qr_sessions/filename.png
$full = realpath(__DIR__ . '/../' . $webpath);
if ($full && file_exists($full)) {
    @unlink($full);
}

// Remove DB row (or mark revoked; here we delete)
$d = $conn->prepare("DELETE FROM qr_sessions WHERE id = ? LIMIT 1");
$d->bind_param("i", $qr_id);
if ($d->execute()) {
    $_SESSION['genqr_flash'] = "QR revoked successfully.";
} else {
    $_SESSION['genqr_flash'] = "Failed to revoke: " . $conn->error;
}
$d->close();

header("Location: generate_qr.php");
exit();
