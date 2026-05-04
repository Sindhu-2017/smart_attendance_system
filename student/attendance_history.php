<?php
session_start();
require_once "../config.php";

// 1. Student Login Check
if (!isset($_SESSION['student_id'])) {
    header("Location: ../student_login.php");
    exit;
}

$student_id   = (int) $_SESSION['student_id'];
$student_name = $_SESSION['student_name'] ?? '';
$regno         = $_SESSION['regno'] ?? '';

// 2. Fetch Student Details (Dept & Year needed for QR Sessions)
$stu_stmt = $conn->prepare("SELECT Department, Year FROM students WHERE StudentID = ?");
$stu_stmt->bind_param("i", $student_id);
$stu_stmt->execute();
$student = $stu_stmt->get_result()->fetch_assoc();
$dep = $student['Department'];
$yr = $student['Year'];

/* ---------------------------------------------------------
   CALCULATION LOGIC: WORKING HOURS (5 Hours per Day)
--------------------------------------------------------- */
// Total Working Days calculation
$work_days_query = $conn->prepare("SELECT COUNT(DISTINCT DATE(created_at)) AS c FROM qr_sessions WHERE department=? AND year=?");
$work_days_query->bind_param("ss", $dep, $yr);
$work_days_query->execute();
$total_days = (int) $work_days_query->get_result()->fetch_assoc()['c'];
$work_days_query->close();

$total_hours = $total_days * 5; // As per image: 2 Days x 5hr = 10 Hours

// Attended Hours (Total Scanned 'Present' entries)
$present_stmt = $conn->prepare("SELECT COUNT(*) as present FROM attendance WHERE StudentID = ? AND Status = 'Present'");
$present_stmt->bind_param("i", $student_id);
$present_stmt->execute();
$attended_hours = $present_stmt->get_result()->fetch_assoc()['present'];

$missed_hours = max(0, $total_hours - $attended_hours);
$percentage = ($total_hours > 0) ? round(($attended_hours / $total_hours) * 100, 2) : 0;

/* ---------------------------------------------------------
   CHART DATA PREPARATION (Last 6 Months)
--------------------------------------------------------- */
$chartLabels = []; $chartData = [];
for ($i = 5; $i >= 0; $i--) {
    $m = new DateTime("first day of -{$i} month");
    $chartLabels[] = $m->format("M Y");
    $ms = $m->format("Y-m-01"); 
    $me = $m->format("Y-m-t");

    // Monthly Present Hours
    $stmt_p = $conn->prepare("SELECT COUNT(*) as c FROM attendance WHERE StudentID=? AND Status='Present' AND Date BETWEEN ? AND ?");
    $stmt_p->bind_param("iss", $student_id, $ms, $me);
    $stmt_p->execute();
    $p_count = $stmt_p->get_result()->fetch_assoc()['c'];

    // Monthly Total Hours
    $stmt_t = $conn->prepare("SELECT COUNT(DISTINCT DATE(created_at)) as c FROM qr_sessions WHERE department=? AND year=? AND DATE(created_at) BETWEEN ? AND ?");
    $stmt_t->bind_param("ssss", $dep, $yr, $ms, $me);
    $stmt_t->execute();
    $t_days = $stmt_t->get_result()->fetch_assoc()['c'];
    
    $total_monthly_h = $t_days * 5;
    $chartData[] = ($total_monthly_h > 0) ? round(($p_count / $total_monthly_h) * 100, 2) : 0;
}

// 3. Fetch Detailed History
$history_stmt = $conn->prepare("
    SELECT a.Date, a.Status, a.FaceVerified, q.subject_name, q.hour, f.Name as teacher_name
    FROM attendance a
    JOIN qr_sessions q ON q.id = a.QRSessionID
    LEFT JOIN faculty f ON q.teacher_id = f.FacultyID
    WHERE a.StudentID = ? ORDER BY a.Date DESC, q.hour ASC
");
$history_stmt->bind_param("i", $student_id);
$history_stmt->execute();
$history_res = $history_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance History - <?= htmlspecialchars($student_name) ?></title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { background: #000; color: white; min-height: 100vh; overflow-x: hidden; }
        .background { position: fixed; inset: 0; background: url("../images/clg.jpg") center/cover no-repeat; filter: brightness(25%); z-index: -1; }
        .container { max-width: 900px; margin: 50px auto; padding: 20px; }
        
        /* Profile Card - Same as Admin View */
        .profile-card { background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(20px); padding: 40px; border-radius: 30px; border: 1px solid rgba(255, 255, 255, 0.2); text-align: center; margin-bottom: 30px; }
        .avatar-icon { width: 70px; height: 70px; background: #00d2ff; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; font-size: 30px; color: #000; }
        
        /* Circular Progress Bar */
        .percentage-circle { width: 160px; height: 160px; border-radius: 50%; background: conic-gradient(#00d2ff <?= $percentage; ?>%, #222 0); display: flex; align-items: center; justify-content: center; margin: 25px auto; position: relative; }
        .percentage-circle::before { content: "<?= $percentage; ?>%"; position: absolute; width: 135px; height: 135px; background: #111; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 30px; font-weight: 700; color: #00d2ff; }
        
        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-top: 30px; }
        .stat-item { background: rgba(0,0,0,0.5); padding: 20px; border-radius: 18px; border: 1px solid rgba(255,255,255,0.1); }
        .stat-item h3 { color: #00d2ff; font-size: 24px; margin-bottom: 5px; }
        .stat-item p { font-size: 10px; color: #aaa; text-transform: uppercase; letter-spacing: 1px; }

        .section-box { background: rgba(255, 255, 255, 0.05); backdrop-filter: blur(15px); border-radius: 24px; padding: 25px; border: 1px solid rgba(255,255,255,0.1); margin-bottom: 30px; }
        
        /* History Table */
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { text-align: left; padding: 15px; color: #00d2ff; font-size: 14px; border-bottom: 2px solid rgba(255,255,255,0.1); }
        td { padding: 15px; font-size: 14px; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .status-present { color: #00ff88; font-weight: 600; }
        
        .btn-back { display: inline-block; padding: 12px 30px; background: #fff; color: #000; text-decoration: none; border-radius: 12px; font-weight: 600; margin-top: 20px; transition: 0.3s; }
        .btn-back:hover { background: #00d2ff; transform: translateY(-3px); }
    </style>
</head>
<body>

<div class="background"></div>
<div class="container">
    <div class="profile-card">
        <div class="avatar-icon"><i class="fas fa-user-graduate"></i></div>
        <h2 style="letter-spacing: 1px;"><?= htmlspecialchars($student_name); ?></h2>
        <p style="color:#aaa;"><?= htmlspecialchars($regno); ?> | Computer Technology - Year <?= $yr ?></p>
        
        <div class="percentage-circle"></div>
        <p style="font-size: 13px; color: #888;">Overall Attendance</p>

        <div class="stats-grid">
            <div class="stat-item">
                <h3><?= $total_hours ?></h3>
                <p>Working Hours (<?= $total_days ?> Days x 5hr)</p>
            </div>
            <div class="stat-item">
                <h3><?= $attended_hours ?></h3>
                <p>Attended (QR Scanned)</p>
            </div>
            <div class="stat-item">
                <h3><?= $missed_hours ?></h3>
                <p>Missed Hours</p>
            </div>
        </div>
        <a href="../student_dashboard.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    </div>

    <div class="section-box">
        <h3 style="font-size: 18px; margin-bottom: 15px;"><i class="fas fa-chart-bar" style="color:#00d2ff; margin-right:10px;"></i> Monthly Progress</h3>
        <div style="height: 300px; width: 100%; position: relative;">
            <canvas id="studentAttChart"></canvas>
        </div>
    </div>
<div class="section-box">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <h3 style="font-size: 18px;"><i class="fas fa-list-ul" style="color:#00d2ff; margin-right:10px;"></i> Attendance Logs</h3>
        <div>
            <a href="download_excel.php" class="btn-back" style="font-size: 12px; padding: 8px 15px; background: #28a745; color: white;">
                <i class="fas fa-file-excel"></i> Excel
            </a>
            <a href="download_pdf.php" class="btn-back" style="font-size: 12px; padding: 8px 15px; background: #dc3545; color: white;">
                <i class="fas fa-file-pdf"></i> PDF
            </a>
        </div>
    </div>
    </div>
    <div class="section-box">
        <h3 style="font-size: 18px; margin-bottom: 15px;"><i class="fas fa-list-ul" style="color:#00d2ff; margin-right:10px;"></i> Attendance Logs</h3>
        <table>
            <thead>
                <tr>
                    <th>Date</th><th>Subject</th><th>Hour</th><th>Status</th><th>Face</th>
                </tr>
            </thead>
            <tbody>
                <?php if($history_res->num_rows > 0): ?>
                    <?php while($row = $history_res->fetch_assoc()): ?>
                    <tr>
                        <td><?= date('d-m-Y', strtotime($row['Date'])); ?></td>
                        <td><?= htmlspecialchars($row['subject_name']); ?></td>
                        <td><?= $row['hour']; ?></td>
                        <td><span class="status-present"><?= $row['Status']; ?></span></td>
                        <td><?= $row['FaceVerified'] ? '✅' : '❌' ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align: center; opacity: 0.5;">No attendance records found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Chart Initialization after Window Load
window.onload = function() {
    const ctx = document.getElementById('studentAttChart').getContext('2d');
    new Chart(ctx, {
        type: "bar",
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
                label: "Attendance %",
                data: <?= json_encode($chartData) ?>,
                backgroundColor: "#00d2ff",
                borderRadius: 8,
                barThickness: 30
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    grid: { color: "rgba(255,255,255,0.1)" },
                    ticks: { color: "#fff" }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: "#fff" }
                }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });
};
</script>
</body>
</html>