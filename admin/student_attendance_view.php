<?php
session_start();
require_once "../config.php";

if (!isset($_SESSION['admin_id'])) { 
    header("Location: ../admin_login.php"); 
    exit(); 
}

$regno = $_GET['regno'] ?? '';

// 1. Fetch Student Details
$stmt = $conn->prepare("SELECT StudentID, Name, Degree, Department, Year FROM students WHERE RegNo = ?");
$stmt->bind_param("s", $regno);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    die("Student not found.");
}

/**
 * 2. Total Working Hours Calculation
 * FIX: Using DATE(created_at) because 'date' column doesn't exist in qr_sessions
 */
$working_days_stmt = $conn->prepare("SELECT COUNT(DISTINCT DATE(created_at)) as total_days FROM qr_sessions WHERE department = ? AND year = ?");
$working_days_stmt->bind_param("ss", $student['Department'], $student['Year']);
$working_days_stmt->execute();
$working_days_data = $working_days_stmt->get_result()->fetch_assoc();

$total_days = $working_days_data['total_days'] ?? 0;
$total_hours = $total_days * 5; // Fixed 5 hours per day logic as requested

// 3. Attended Hours (Count entries in attendance table for this student)
$present_stmt = $conn->prepare("SELECT COUNT(*) as present FROM attendance WHERE StudentID = ? AND Status = 'Present'");
$present_stmt->bind_param("i", $student['StudentID']);
$present_stmt->execute();
$present_hours = $present_stmt->get_result()->fetch_assoc()['present'];

// Calculation Logic
$absent_hours = $total_hours - $present_hours;
if ($absent_hours < 0) $absent_hours = 0; 

$percentage = ($total_hours > 0) ? round(($present_hours / $total_hours) * 100, 2) : 0;

// 4. Fetch Detailed History 
$history_stmt = $conn->prepare("
    SELECT 
        a.Date, 
        a.Time, 
        a.Status, 
        a.FaceVerified, 
        q.subject_name, 
        q.hour,
        f.Name as teacher_full_name
    FROM attendance a
    JOIN qr_sessions q ON a.QRSessionID = q.id
    LEFT JOIN faculty f ON q.teacher_id = f.FacultyID
    WHERE a.StudentID = ?
    ORDER BY a.Date DESC, q.hour DESC
");
$history_stmt->bind_param("i", $student['StudentID']);
$history_stmt->execute();
$history_result = $history_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance View - <?php echo htmlspecialchars($regno); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { background: #000; color: white; min-height: 100vh; overflow-x: hidden; }
        .background { position: fixed; inset: 0; background: url("../images/clg.jpg") center/cover no-repeat; filter: brightness(30%); z-index: -1; }
        .container { max-width: 1000px; margin: 50px auto; padding: 20px; }
        .profile-card { background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(20px); padding: 30px; border-radius: 24px; border: 1px solid rgba(255, 255, 255, 0.2); text-align: center; margin-bottom: 30px; }
        .avatar-circle { width: 80px; height: 80px; background: #00d2ff; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; font-size: 35px; color: #000; }
        .percentage-circle { width: 150px; height: 150px; border-radius: 50%; background: conic-gradient(#00d2ff <?php echo $percentage; ?>%, #333 0); display: flex; align-items: center; justify-content: center; margin: 20px auto; position: relative; }
        .percentage-circle::before { content: "<?php echo $percentage; ?>%"; position: absolute; width: 130px; height: 130px; background: #111; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; font-weight: 700; color: #00d2ff; }
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-top: 25px; }
        .stat-item { background: rgba(0,0,0,0.4); padding: 15px; border-radius: 15px; border: 1px solid rgba(255,255,255,0.1); }
        .stat-item h3 { color: #00d2ff; font-size: 24px; }
        .stat-item p { font-size: 11px; color: #aaa; text-transform: uppercase; }
        .history-section { background: rgba(255, 255, 255, 0.05); backdrop-filter: blur(15px); border-radius: 20px; padding: 20px; border: 1px solid rgba(255,255,255,0.1); }
        .history-section h2 { margin-bottom: 20px; font-size: 20px; border-left: 4px solid #00d2ff; padding-left: 15px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 12px; color: #00d2ff; font-size: 14px; border-bottom: 2px solid rgba(255,255,255,0.1); }
        td { padding: 12px; font-size: 14px; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .status-present { color: #2ecc71; font-weight: 600; }
        .back-btn { display: inline-block; padding: 12px 25px; background: #fff; color: #000; text-decoration: none; border-radius: 10px; font-weight: 600; margin-top: 20px; transition: 0.3s; }
        .back-btn:hover { background: #00d2ff; transform: translateY(-3px); }
    </style>
</head>
<body>

<div class="background"></div>
<div class="container">
    <div class="profile-card">
        <div class="avatar-circle"><i class="fas fa-user-graduate"></i></div>
        <h2><?php echo htmlspecialchars($student['Name']); ?></h2>
        <p><?php echo htmlspecialchars($regno); ?> | <?php echo htmlspecialchars($student['Department']); ?> - Year <?php echo $student['Year']; ?></p>
        
        <div class="percentage-circle"></div>
        <p style="color: #aaa;">Overall Attendance</p>

        <div class="stats-grid">
            <div class="stat-item">
                <h3><?php echo $total_hours; ?></h3>
                <p>Working Hours (<?php echo $total_days; ?> Days x 5hr)</p>
            </div>
            <div class="stat-item">
                <h3><?php echo $present_hours; ?></h3>
                <p>Attended (QR Scanned)</p>
            </div>
            <div class="stat-item">
                <h3><?php echo $absent_hours; ?></h3>
                <p>Missed Hours</p>
            </div>
        </div>
        
        <a href="view_students_department.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to List</a>
    </div>

    <div class="history-section">
        <h2>Attendance History (QR Scans)</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Subject</th>
                    <th>Hour</th>
                    <th>Faculty</th>
                    <th>Status</th>
                    <th>Face</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($history_result->num_rows > 0): ?>
                    <?php while($row = $history_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo date('d-m-Y', strtotime($row['Date'])); ?></td>
                        <td><?php echo htmlspecialchars($row['subject_name']); ?></td>
                        <td><?php echo $row['hour']; ?></td>
                        <td><?php echo htmlspecialchars($row['teacher_full_name'] ?? 'N/A'); ?></td>
                        <td><span class="status-present"><?php echo $row['Status']; ?></span></td>
                        <td>
                            <?php if($row['FaceVerified']): ?>
                                <i class="fas fa-check-circle" style="color: #2ecc71;"></i>
                            <?php else: ?>
                                <i class="fas fa-times-circle" style="color: #ff4757;"></i>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align: center; color: #888;">No QR attendance records.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>