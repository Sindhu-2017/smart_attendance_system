<?php
require_once __DIR__ . '/../../config.php';

$date = $_GET['date'] ?? '';

$q = $conn->prepare("SELECT day_order FROM day_order WHERE date=?");
$q->bind_param("s",$date);
$q->execute();
$r = $q->get_result()->fetch_assoc();
$q->close();

echo json_encode($r ? ['status'=>'success','day_order'=>$r['day_order']] : ['status'=>'not_found']);
