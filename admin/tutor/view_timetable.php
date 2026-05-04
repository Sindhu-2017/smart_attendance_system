<?php
session_start();
require_once __DIR__ . '/../../config.php';
$today = date('Y-m-d');
$todayDayOrder = null;

$stmt = $conn->prepare("
    SELECT day_order
    FROM day_order
    WHERE date = ?
    LIMIT 1
");
$stmt->bind_param("s", $today);
$stmt->execute();
$r = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($r) {
    $todayDayOrder = $r['day_order'];
}

/* -----------------------------------------
   ACCESS CONTROL – ONLY TUTORS & STAFF
----------------------------------------- */
if (!isset($_SESSION['faculty_id'])) {
    header("Location: ../../faculty_login.php");
    exit();
}

$facultyID   = $_SESSION['faculty_id'];
$facultyName = $_SESSION['faculty_name'] ?? 'Faculty';
$facultyRole = $_SESSION['faculty_role'] ?? '';
/* -----------------------------------------
   FETCH TUTOR PRIORITY
   1 = Primary Tutor
   2 = Secondary Tutor
----------------------------------------- */
$tutorPriority = null;

$tp = $conn->prepare("
    SELECT tutor_priority
    FROM class_tutors
    WHERE faculty_id = ?
    LIMIT 1
");
$tp->bind_param("s", $facultyID);
$tp->execute();
$tr = $tp->get_result()->fetch_assoc();
$tp->close();

if ($tr) {
    $tutorPriority = (int)$tr['tutor_priority'];
}


$dayOrders = ['I','II','III','IV','V','VI'];

/* -----------------------------------------
   1. GET CLASS FROM class_tutors (UPDATED)
----------------------------------------- */
$stmt = $conn->prepare("
    SELECT degree, department, year
    FROM class_tutors
    WHERE faculty_id = ?
    LIMIT 1
");
$stmt->bind_param("s", $facultyID);
$stmt->execute();
$class = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$class) {
    die("Tutor class not assigned. Contact admin.");
}

$department = $class['department'];
$year       = $class['year'];

/* -----------------------------------------
   GET BATCH FROM TIMETABLE (PRIMARY + SECONDARY)
----------------------------------------- */
$batch = null;

$stmt = $conn->prepare("
    SELECT DISTINCT batch
    FROM timetable
    WHERE department = ?
      AND year = ?
    ORDER BY batch
    LIMIT 1
");
$stmt->bind_param("ss", $department, $year);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($row) {
    $batch = $row['batch'];
}

if (!$batch) {
    die("Batch not found for this class. Contact admin.");
}

/* ---------------------------------------------------
   AUTO-DETECT BATCH IF MISSING (UNCHANGED)
--------------------------------------------------- */
if (!$batch) {
    $b2 = $conn->prepare("
        SELECT batch 
        FROM subject_teachers
        WHERE tutor_id = ?
        AND batch IS NOT NULL AND batch <> ''
        LIMIT 1
    ");
    $b2->bind_param("s", $facultyID);
    $b2->execute();
    $b2r = $b2->get_result()->fetch_assoc();
    $b2->close();

    if (!empty($b2r['batch'])) {
        $batch = $b2r['batch'];
    }
}

/* FINAL FALLBACK */
if (!$batch) {
    $batch = "10to4";
}

/* -----------------------------------------
   3. LOAD TIMETABLE
----------------------------------------- */
$timetables = [];

$stmt = $conn->prepare("
    SELECT *
    FROM timetable
    WHERE department = ? AND year = ? AND batch = ?
    ORDER BY FIELD(day_order,'I','II','III','IV','V','VI'), hour
");
$stmt->bind_param("sss", $department, $year, $batch);
$stmt->execute();
$res = $stmt->get_result();

while ($r = $res->fetch_assoc()) {
    $timetables[$r['day_order']][$r['hour']] = $r;
}

$stmt->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>View Timetable</title>
    <meta charset="utf-8">

<style>
/* GLOBAL */
body, html {
    margin: 0;
    padding: 0;
    font-family: Poppins, sans-serif;
    background: #0d1117;
    color: #e6edf3;
}

/* Remove old background image */
.background, .overlay { display: none !important; }

/* SIDEBAR */
.sidebar {
    position: fixed;
    left: 0; top: 0;
    width: 260px; height: 100%;
    background: #161b22;
    border-right: 1px solid #30363d;
    padding-top: 30px;
}

.sidebar h2 {
    color: #e6edf3;
    text-align: center;
    margin-bottom: 10px;
}

.sidebar .user {
    text-align: center;
    color: #e6edf3;
    opacity: .85;
    margin-bottom: 16px;
}

.sidebar hr {
    height: 1px;
    border: none;
    background: #30363d;
    margin: 12px 16px;
}

.sidebar a {
    display: block;
    margin: 10px 14px;
    padding: 12px 14px;
    text-decoration: none;
    border-radius: 8px;
    background: #21262d;
    border: 1px solid #30363d;
    color: #e6edf3;
    transition: .25s;
}

.sidebar a:hover,
.sidebar a.active,
.sidebar a[style*="background:rgba(255,255,255,0.25)"] {
    background: #2ea043 !important;
    border-color: #3fb950;
    color: #fff;
    transform: scale(1.03);
}

/* CONTENT */
.content {
    margin-left: 300px;
    padding: 30px;
    min-height: 100vh;
}

.content h2 {
    font-size: 26px;
    margin-bottom: 8px;
}

.content h3 {
    opacity: 0.9;
    margin-bottom: 12px;
}

/* CARD */
.card {
    background: #21262d;
    padding: 20px;
    border-radius: 10px;
    border: 1px solid #30363d;
    margin-top: 25px;
}

/* TABLE */
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 16px;
}

th, td {
    border: 1px solid #30363d;
    padding: 10px;
    text-align: center;
    color: #e6edf3;
}

th {
    background: #161b22;
    font-weight: 600;
}
.sidebar a:hover,
.sidebar a.active {
    background: #238636;
    border-color: #3fb950;
}
</style>

</head>
<body>

<div class="background"></div>
<div class="overlay"></div>

<!-- Sidebar -->
<div class="sidebar">
    <h2 style="color:white; text-align:center;">Faculty Panel</h2>

    <div style="text-align:center; color:white;">
        <?= htmlspecialchars($facultyName) ?><br>
        <small><?= htmlspecialchars($facultyRole) ?></small>
    </div>
    <a href="../../faculty/faculty_dashboard.php">Dashboard</a>
<a href="../../faculty/generate_qr.php">Generate QR Code</a>
<a href="../../faculty/view_attendance.php">View Attendance</a>
<a href="view_timetable.php" class="active">View Timetable</a>
 <a href="../tutor/interchange_hours.php">Interchange Hours</a>
  <a href="../../faculty/today_incharge_timetable.php">
    Today’s Timetable
</a>

<?php if ($tutorPriority === 1): ?>
    <hr>
    <a href="set_subject_teacher.php">Assign Subject Faculty</a>
    <a href="insert_timetable.php">Insert Timetable</a>
    <a href="set_day_order.php">Set Day Order</a>
<?php endif; ?>

<a href="../../login.html">Logout</a>
</div>

<!-- Content -->
<div class="content">

    <h2>Your Class Timetable</h2>
    <h3><?= htmlspecialchars($department) ?> - Year <?= htmlspecialchars($year) ?> (Batch: <?= htmlspecialchars($batch) ?>)</h3>

    <?php foreach ($dayOrders as $day): ?>
        <div class="card">
            <h3>Day Order: <?= htmlspecialchars($day) ?></h3>

            <table>
                <tr>
                    <th>Hour</th>
                    <th>Subject</th>
                    <th>Code</th>
                    <th>Subject Faculty</th>
                </tr>

                <?php for ($h = 1; $h <= 5; $h++): ?>
                    <tr>
                        <td><?= $h ?></td>

                        <?php if (isset($timetables[$day][$h])): 
                            $row = $timetables[$day][$h];
                        ?>
                            <td><?= htmlspecialchars($row['subject_name']) ?></td>
                            <td><?= htmlspecialchars($row['subject_code']) ?></td>
                            <td>
    <?= htmlspecialchars($row['teacher_name']) ?>

    
    <?php if ($day === $todayDayOrder): ?>

<?php
$sub = $conn->prepare("
    SELECT sa.substitute_faculty_id, f.Name
    FROM substitute_assignments sa
    JOIN faculty f ON f.FacultyID = sa.substitute_faculty_id
    WHERE sa.timetable_id = ?
      AND sa.date = ?
      AND sa.hour = ?
");
$sub->bind_param("isi", $row['id'], $today, $h);
$sub->execute();
$srow = $sub->get_result()->fetch_assoc();
$sub->close();
?>

<?php if ($srow): ?>
    <div style="color:#3fb950;font-size:13px;margin-top:4px;">
        Substitute: <?= htmlspecialchars($srow['Name']) ?>
    </div>
<?php else: ?>
    <div style="margin-top:4px;">
        <a href="assign_substitute.php?timetable_id=<?= $row['id'] ?>&date=<?= $today ?>&hour=<?= $h ?>"
           style="color:#58a6ff;font-size:13px;text-decoration:none;">
            Assign Substitute
        </a>
    </div>
<?php endif; ?>

<?php endif; ?>

</td>

                        <?php else: ?>
                            <td colspan="3" style="color:#ccc;">No class</td>
                        <?php endif; ?>

                    </tr>
                <?php endfor; ?>
            </table>
        </div>
    <?php endforeach; ?>

</div>

</body>
</html>
