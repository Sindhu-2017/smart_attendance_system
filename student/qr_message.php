<?php
session_start();

$type = $_GET['type'] ?? 'error';

$messages = [
    'ALREADY_MARKED' => 'Attendance already marked for this hour.',
    'QR_EXPIRED'     => 'QR code has expired.',
    'INVALID_QR'     => 'Invalid QR code.',
    'WRONG_CLASS'    => 'This QR is not for your class.',
    'INVALID_REQUEST'=> 'Invalid request.'
];

$msg = $messages[$type] ?? 'Something went wrong.';
?>
<!DOCTYPE html>
<html>
<head>
<title>QR Status</title>
<style>
body{
    margin:0;
    height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    background:#0d1117;
    font-family:Poppins;
}
.box{
    background:#21262d;
    padding:30px 40px;
    border-radius:14px;
    color:#e6edf3;
    text-align:center;
    min-width:320px;
}
.box.error{border-left:6px solid #da3633}
.box.success{border-left:6px solid #238636}
h2{margin-top:0}
a{
    display:inline-block;
    margin-top:20px;
    padding:10px 18px;
    background:#238636;
    color:white;
    border-radius:8px;
    text-decoration:none;
}
</style>
</head>
<body>

<div class="box error">
    <h2>⚠ Message</h2>
    <p><?= htmlspecialchars($msg) ?></p>
    <a href="../student_dashboard.php">Go Back</a>
</div>

</body>
</html>
