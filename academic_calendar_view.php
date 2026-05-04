<?php
session_start();
require_once __DIR__ . "/config.php";

if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit;
}

$student_id  = (int)$_SESSION['student_id'];
$studentName = $_SESSION['student_name'] ?? 'Student';
$regno       = $_SESSION['regno'] ?? '';

/* ACADEMIC CALENDAR LOGIC */
$cal_query = $conn->query("SELECT * FROM academic_calendar WHERE is_active = 1 LIMIT 1");
$active_cal = $cal_query->fetch_assoc();
$calendar_dates = [];
$today_str = date('Y-m-d'); // Innaikana date comparison-ku

if ($active_cal) {
    $c_id = $active_cal['id'];
    $start = new DateTime($active_cal['semester_start']);
    $end = new DateTime($active_cal['semester_end']);
    $period = new DatePeriod($start, new DateInterval('P1D'), $end->modify('+1 day'));

    $holiday_map = array_column($conn->query("SELECT holiday_date, reason FROM academic_holidays WHERE academic_calendar_id = $c_id")->fetch_all(MYSQLI_ASSOC), 'reason', 'holiday_date');
    $day_order_map = array_column($conn->query("SELECT date, day_order FROM day_order")->fetch_all(MYSQLI_ASSOC), 'day_order', 'date');

    foreach ($period as $date) {
        $dStr = $date->format('Y-m-d');
        $isSunday = ($date->format('N') == 7); // 7 na Sunday
        
        $calendar_dates[] = [
            'raw_date' => $dStr,
            'date' => $date->format('d-m-Y'),
            'day_name' => $date->format('l'),
            'holiday' => ($isSunday && !isset($holiday_map[$dStr])) ? "Sunday" : ($holiday_map[$dStr] ?? null),
            'day_order' => $day_order_map[$dStr] ?? null,
            'is_today' => ($dStr == $today_str)
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Academic Calendar</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}
        body{ margin:0; font-family:'Poppins',sans-serif; min-height:100vh; background:linear-gradient(135deg,#0f2027,#203a43,#2c5364); color:#fff; }
        
        .sidebar{ position:fixed; left:0; top:0; width:260px; height:100%; padding:30px 22px; background:rgba(0,0,0,.35); backdrop-filter:blur(14px); }
        .sidebar a{ display:block; margin:14px 0; padding:12px 16px; background:rgba(255,255,255,.12); color:#fff; text-decoration:none; border-radius:10px; }
        .sidebar a:hover, .sidebar a.active{ background:rgba(0,230,118,.35); }
        
        .container{ margin-left:300px; padding:45px; }
        
        .calendar-section{ background:rgba(255,255,255,.14); backdrop-filter:blur(16px); border-radius:22px; padding:28px; box-shadow:0 20px 50px rgba(0,0,0,.35); }
        
        .sem-details { display: flex; justify-content: space-around; background: rgba(0,0,0,0.2); padding: 15px; border-radius: 12px; margin-bottom: 25px; border: 1px solid rgba(255,255,255,0.1); }
        .sem-details div b { color: #1de9b6; display: block; font-size: 12px; text-transform: uppercase; }

        .calendar-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px; max-height: 65vh; overflow-y: auto; padding: 10px; }
        .calendar-grid::-webkit-scrollbar { width: 8px; }
        .calendar-grid::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 10px; }

        .date-card { background: rgba(255,255,255,0.05); padding: 15px; border-radius: 15px; border-left: 5px solid #fff; transition: 0.3s; position: relative; }
        .date-card.working { border-left-color: #00e676; }
        .date-card.holiday { border-left-color: #ff5252; background: rgba(255, 82, 82, 0.05); }
        
        /* TODAY HIGHLIGHT */
        .date-card.today { 
            background: rgba(29, 233, 182, 0.15); 
            border: 2px solid #1de9b6; 
            transform: scale(1.02);
            box-shadow: 0 10px 20px rgba(0,0,0,0.4);
        }
        .today-badge { 
            position: absolute; top: -10px; right: 10px; 
            background: #1de9b6; color: #000; 
            font-size: 10px; font-weight: 800; 
            padding: 2px 8px; border-radius: 10px; 
        }

        .date-card:hover { transform: translateY(-3px); background: rgba(255,255,255,0.1); }

        .d-num { font-size: 18px; font-weight: 700; display: block; margin-top: 5px; }
        .d-day { font-size: 11px; opacity: 0.6; text-transform: uppercase; letter-spacing: 1px; }
        
        .d-tag { margin-top: 10px; font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 6px; display: inline-block; }
        .tag-holiday { background: rgba(255,82,82,0.2); color: #ff5252; }
        .tag-order { background: rgba(0,230,118,0.2); color: #00e676; }
        .tag-none { color: rgba(255,255,255,0.3); font-weight: normal; }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>Student Panel</h2>
    <div class="profile"><b><?=htmlspecialchars($studentName)?></b><br><?=htmlspecialchars($regno)?></div>
    <a href="student_dashboard.php">Dashboard</a>
    <a href="student/attendance_history.php">Attendance History</a>
    <a href="update_face.php">Update Face Dataset</a>
    <a href="academic_calendar_view.php" class="active">Academic Calendar</a>
    <a href="login.html">Logout</a>
</div>

<div class="container">
    <h1>Academic Calendar</h1>

    <div class="calendar-section">
        <?php if($active_cal): ?>
            <div class="sem-details">
                <div><b>Academic Year</b><?=$active_cal['academic_year']?></div>
                <div><b>Semester</b><?=$active_cal['semester']?></div>
                <div><b>Working Days</b><?=$active_cal['working_days']?></div>
                <div><b>Starts From</b><?=date('d M Y', strtotime($active_cal['semester_start']))?></div>
            </div>

            <div class="calendar-grid">
                <?php foreach($calendar_dates as $d): ?>
                    <div class="date-card <?= $d['holiday'] ? 'holiday' : ($d['day_order'] ? 'working' : '') ?> <?= $d['is_today'] ? 'today' : '' ?>">
                        
                        <?php if($d['is_today']): ?>
                            <span class="today-badge">TODAY</span>
                        <?php endif; ?>

                        <span class="d-day"><?=$d['day_name']?></span>
                        <span class="d-num"><?=$d['date']?></span>
                        
                        <?php if($d['holiday']): ?>
                            <div class="d-tag tag-holiday">H: <?=htmlspecialchars($d['holiday'])?></div>
                        <?php elseif($d['day_order']): ?>
                            <div class="d-tag tag-order">Day Order: <?=$d['day_order']?></div>
                        <?php else: ?>
                            <div class="d-tag tag-none">No Sessions</div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="text-align:center; padding: 50px;">
                <p>No active academic calendar found for this semester.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>