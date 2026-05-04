<?php
header("Content-Type: application/json"); session_start(); include "../config.php";
if(!isset($_SESSION['RegNo'])){ echo json_encode(["status"=>"error","message"=>"NOT_LOGGED_IN"]); exit; }
$reg = $_SESSION['RegNo'];
$qr_payload = $_POST['qr_payload'] ?? null;
$lat = $_POST['lat'] ?? '';
$lon = $_POST['lon'] ?? '';
if(!$qr_payload){ echo json_encode(["status"=>"error","message"=>"QR_PAYLOAD_MISSING"]); exit; }
if(!isset($_FILES['selfie'])){ echo json_encode(["status"=>"error","message"=>"SELFIE_MISSING"]); exit; }
$selfieTmp = $_FILES['selfie']['tmp_name']; $selfieName = "selfie_".time().".jpg"; @mkdir(__DIR__."/../uploads/selfies",0777,true); $savePath = __DIR__."/../uploads/selfies/".$selfieName; move_uploaded_file($selfieTmp,$savePath);
$qrFile = __DIR__."/../uploads/qr/qr_payload_".time().".json"; @mkdir(__DIR__."/../uploads/qr",0777,true); file_put_contents($qrFile,$qr_payload);
$cmd = "python3 ../python/verify_attendance.py " . escapeshellarg($qrFile) . " " . escapeshellarg($savePath) . " " . escapeshellarg($reg) . " " . escapeshellarg($lat) . " " . escapeshellarg($lon);
$out = trim(shell_exec($cmd));
if($out === "SUCCESS"){ $res = $conn->query("SELECT StudentID FROM students WHERE RegNo='$reg' LIMIT 1"); if($res && $res->num_rows){ $sid = $res->fetch_assoc()['StudentID']; $qr = $conn->query("SELECT QRID FROM attendance_qr ORDER BY QRID DESC LIMIT 1"); $qrid = $qr->fetch_assoc()['QRID']; $conn->query("INSERT INTO attendance(StudentID,QRID,Date,Time,Status,VerifiedBy) VALUES($sid,$qrid,CURDATE(),CURTIME(),'Present','System')"); echo json_encode(["status"=>"success","message"=>"ATTENDANCE_MARKED"]); exit; } echo json_encode(["status"=>"error","message"=>"STUDENT_NOT_FOUND"]); exit; } echo json_encode(["status"=>"error","message"=>$out]); ?>