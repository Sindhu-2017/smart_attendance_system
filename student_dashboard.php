<?php
session_start();
require_once __DIR__ . "/config.php";

date_default_timezone_set("Asia/Kolkata");
/* ============================
    TIME MAP (MATCH FACULTY)
============================ */
$time_map = [
    '8to1' => [
        1 => ['08:00','09:00'],
        2 => ['09:00','09:50'],
        3 => ['10:00','10:55'],
        4 => ['11:05','12:05'],
        5 => ['12:05','13:00'],
    ],
    '10to4' => [
        1 => ['10:00','10:55'],
        2 => ['11:05','12:05'],
        3 => ['12:05','13:00'],
        4 => ['14:00','15:00'],
        5 => ['15:00','16:00'],
    ],
];

/* AUTH CHECK */
if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit;
}

$student_id  = (int)$_SESSION['student_id'];
$studentName = $_SESSION['student_name'] ?? 'Student';
$regno       = $_SESSION['regno'] ?? '';

/* STUDENT DETAILS FROM DB */
$s = $conn->prepare("SELECT Department, Year, Status, InactiveReason FROM students WHERE StudentID=?");
$s->bind_param("i", $student_id);
$s->execute();
$stu = $s->get_result()->fetch_assoc();
$s->close();

$student_status  = $stu['Status'] ?? 'Active';
$inactive_reason = $stu['InactiveReason'] ?? '';
$is_inactive     = ($student_status === 'Inactive');

/* ACTIVE QR SESSION LOGIC */
$yearStr = (string)$stu['Year'];
$q = $conn->prepare("SELECT * FROM qr_sessions WHERE department = ? AND year = ? AND expires_at >= NOW() ORDER BY created_at DESC");
$q->bind_param("ss", $stu['Department'], $yearStr);
$q->execute();
$result = $q->get_result();

$active_qr = null;
$already_marked = false;
$now = new DateTime();

while ($qr = $result->fetch_assoc()) {
    if (!isset($time_map[$qr['batch']][$qr['hour']])) continue;
    [$start_hm, $end_hm] = $time_map[$qr['batch']][$qr['hour']];
    $slot_start = new DateTime(date('Y-m-d') . ' ' . $start_hm);
    $slot_end   = new DateTime(date('Y-m-d') . ' ' . $end_hm);

    if ($now >= $slot_start && $now <= $slot_end) {
        $active_qr = $qr;
        // Check if already marked
        $c = $conn->prepare("SELECT AttendanceID FROM attendance WHERE StudentID = ? AND QRSessionID = ?");
        $c->bind_param("ii", $student_id, $active_qr['id']);
        $c->execute();
        $already_marked = ($c->get_result()->num_rows > 0);
        $c->close();
        break; 
    }
}
$q->close();

/* UI TIME CALCULATION */
$session_start_time = '--';
$session_end_time   = '--';
$session_start_dt = null;
if ($active_qr) {
    [$start_hm, $end_hm] = $time_map[$active_qr['batch']][$active_qr['hour']];
    $session_start_dt = new DateTime(date('Y-m-d') . ' ' . $start_hm);
    $session_start_time = $session_start_dt->format("h:i A");
    $session_end_time   = date("h:i A", strtotime($end_hm));
}
$show_qr = ($active_qr && $now >= $session_start_dt && $now <= new DateTime($active_qr['expires_at']));

/* FACE DATASET CHECK */
$model_check = $conn->prepare("SELECT trained FROM face_datasets WHERE student_id=? LIMIT 1");
$model_check->bind_param("i", $student_id);
$model_check->execute();
$model_data = $model_check->get_result()->fetch_assoc();
$model_check->close();
$face_ready = ($model_data && $model_data['trained'] == 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}
        body{margin:0;font-family:'Poppins',sans-serif;min-height:100vh;background:linear-gradient(135deg,#0f2027,#203a43,#2c5364);color:#fff;}
        
        /* SIDEBAR */
        .sidebar{position:fixed;left:0; top:0;width:260px;height:100%;padding:30px 22px;background:rgba(0,0,0,.35);backdrop-filter:blur(14px);}
        .sidebar h2{margin:0 0 5px;font-weight:600}.profile{margin-bottom:25px;font-size:14px}
        .sidebar a{display:block;margin:12px 0;padding:12px 16px;background:rgba(255,255,255,.12);color:#fff;text-decoration:none;border-radius:10px;transition:0.3s;}
        .sidebar a:hover{background:rgba(0,230,118,.35)}

        /* MAIN CONTENT */
        .container{margin-left:300px;padding:45px;}
        h1{margin-top:0;font-weight:600;font-size:32px;margin-bottom:40px;}

        .qr-wrapper{display:flex;gap:35px;flex-wrap:wrap;}

        /* CARDS */
        .card, .details-card{
            flex:1;
            min-width:400px;
            background:rgba(255,255,255,.12);
            backdrop-filter:blur(18px);
            border-radius:24px;
            padding:35px;
            box-shadow:0 20px 50px rgba(0,0,0,.3);
            border:1px solid rgba(255,255,255,0.1);
        }

        .card h2, .details-card h3{
            margin-top:0;
            font-weight:700;
            text-align:center;
            letter-spacing:1px;
            text-transform:uppercase;
            margin-bottom:30px;
            font-size:22px;
        }

        /* QR AREA */
        .qr-box{text-align:center}
        .qr-box img{width:230px;border-radius:14px;border:4px solid rgba(255,255,255,.5);margin:15px 0;background:#fff;padding:5px;}
        
        /* SESSION DETAILS LIST - BOLD STYLING */
        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .detail-row:last-child { border-bottom: none; }
        
        .detail-row span:first-child {
            font-weight: 700; /* BOLD LABELS */
            font-size: 15px;
            color: rgba(255, 255, 255, 0.9);
            text-transform: capitalize;
        }
        .detail-row span:last-child {
            font-weight: 600;
            font-size: 15px;
            color: #fff;
            text-align: right;
        }

        /* BUTTONS */
        .btn{width:100%;padding:16px;border:none;border-radius:12px;background:linear-gradient(135deg,#00e676,#1de9b6);color:#000;font-size:16px;font-weight:700;cursor:pointer;transition:0.3s;}
        .btn:hover{transform:translateY(-2px);box-shadow:0 10px 20px rgba(0,230,118,0.3);}
        .btn:disabled{background:#444;color:#888;cursor:not-allowed;transform:none;box-shadow:none;}

        .status-box {
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            margin: 20px 0;
            border: 2px dashed;
        }
    </style>
    <script>
    function startVerification(btn){
        if(!confirm("Start verification with Face & Location?")){ return; }
        btn.disabled = true; btn.innerText = "Processing...";
        setTimeout(() => { btn.form.submit(); }, 300);
    }
    </script>
</head>
<body>

<div class="sidebar">
    <h2>Student Panel</h2>
    <div class="profile"><b><?=htmlspecialchars($studentName)?></b><br><?=htmlspecialchars($regno)?></div>
    <a href="student_dashboard.php">Dashboard</a>
    <a href="student/attendance_history.php">Attendance History</a>
    <a href="update_face.php">Update Face Dataset</a>
    <a href="academic_calendar_view.php">Academic Calendar</a>
    <a href="login.html" style="color:#ff5252; margin-top:20px;">Logout</a>
</div>

<div class="container">
    <h1>Welcome, <?=htmlspecialchars($studentName)?></h1>

    <div class="qr-wrapper">
        <div class="card">
            <h2>Active Attendance QR</h2>
            
            <?php if($is_inactive): ?>
                <div style="color:#ff5252; text-align:center; padding:20px;">⚠ Account Inactive: <?=htmlspecialchars($inactive_reason)?></div>
            <?php elseif($show_qr && $face_ready): ?>
                <div class="qr-box">
                    <p style="font-size:18px; font-weight:700; margin:0;"><?=htmlspecialchars($active_qr['subject_name'])?></p>
                    
                    <?php if($already_marked): ?>
                        <div class="status-box" style="background:rgba(0,230,118,0.1); border-color:#00e676; color:#00e676;">
                            <h3 style="margin:0;">✔ MARKED</h3>
                            <p style="margin:5px 0 0; font-size:13px; opacity:0.8;">Attendance recorded for this session.</p>
                        </div>
                        <button class="btn" disabled>Already Present</button>
                    <?php else: ?>
                        <img src="<?=htmlspecialchars($active_qr['qr_path'])?>">
                        <p style="font-size:14px; color:#00e676; font-weight:600;">Valid till <?=date("h:i A",strtotime($active_qr['expires_at']))?></p>
                        <form method="post" action="student/verify_qr.php">
                            <input type="hidden" name="token" value="<?=htmlspecialchars($active_qr['qr_token'])?>">
                            <button type="button" class="btn" onclick="startVerification(this)">Start Attendance Verification</button>
                        </form>
                    <?php endif; ?>
                    
                    <p style="font-size:12px; opacity:0.7; margin-top:15px;">• Face & Location verification required</p>
                </div>
            <?php else: ?>
                <div style="text-align:center; opacity:0.6; padding:50px 0;">
                    <?php if(!$face_ready): ?>
                        <p style="color:#ff5252;">Face dataset not ready. Please update face data.</p>
                    <?php else: ?>
                        <p>No active QR session for this hour.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="details-card">
            <h3>Session Details</h3>
            <div class="detail-row"><span>Subject</span><span><?=htmlspecialchars($active_qr['subject_name'] ?? '--')?></span></div>
            <div class="detail-row"><span>Subject Code</span><span><?=htmlspecialchars($active_qr['subject_code'] ?? '--')?></span></div>
            <div class="detail-row"><span>Day Order</span><span><?=htmlspecialchars($active_qr['day_order'] ?? '--')?></span></div>
            <div class="detail-row"><span>Hour</span><span><?=htmlspecialchars($active_qr['hour'] ?? '--')?></span></div>
            <div class="detail-row"><span>Batch</span><span><?=htmlspecialchars($active_qr['batch'] ?? '--')?></span></div>
            <div class="detail-row"><span>Session Start</span><span><?= $session_start_time ?></span></div>
            <div class="detail-row"><span>Session End</span><span><?= $session_end_time ?></span></div>
        </div>
    </div>
</div>

</body>
</html>