<?php
require_once __DIR__ . '/../config.php';
$degree = $_GET['degree'] ?? '';
$type = $_GET['type'] ?? '';

$q = $conn->prepare("SELECT DeptName FROM departments WHERE Degree=? AND DeptType=?");
$q->bind_param("ss", $degree, $type);
$q->execute();
$res = $q->get_result();
$depts = [];
while($r = $res->fetch_assoc()) $depts[] = $r;
echo json_encode($depts);