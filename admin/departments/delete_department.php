<?php
session_start();
require_once "../../config.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../../admin_login.php");
    exit();
}

$id = (int)($_GET['id'] ?? 0);
$conn->query("DELETE FROM departments WHERE DeptID=$id");

header("Location: view_departments.php");
exit();
