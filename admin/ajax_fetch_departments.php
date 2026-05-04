<?php
require_once "../config.php";

$degree = $_GET['degree'] ?? '';
$type   = $_GET['type'] ?? '';

if ($degree=='' || $type=='') {
    echo json_encode([]);
    exit;
}

$stmt = $conn->prepare("
    SELECT DISTINCT DeptName
    FROM departments
    WHERE Degree=? AND DeptType=?
    ORDER BY DeptName
");
$stmt->bind_param("ss",$degree,$type);
$stmt->execute();
$res = $stmt->get_result();

$depts = [];
while($r = $res->fetch_assoc()){
    $depts[] = $r['DeptName'];
}

echo json_encode($depts);
