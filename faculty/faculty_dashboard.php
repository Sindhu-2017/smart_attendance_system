<?php
session_start();
require_once __DIR__ . '/../config.php';



// Redirect if not logged in
if (!isset($_SESSION['faculty_id'])) {
    header("Location: faculty_login.php");
    exit();
}

// LOAD SESSION VALUES
$facultyID   = $_SESSION['faculty_id'];
$facultyName = $_SESSION['faculty_name'] ?? '';
$facultyRole = $_SESSION['faculty_role'] ?? '';
$facultyDept = $_SESSION['faculty_department'] ?? '';

date_default_timezone_set("Asia/Kolkata");

$isHOD = isHOD($conn, $facultyID, $facultyDept);

// ---------------- TUTOR PRIORITY ----------------
$tutorPriority = null;

if ($facultyRole === 'Tutor') {
    $p = $conn->prepare("
        SELECT tutor_priority 
        FROM class_tutors 
        WHERE faculty_id = ?
        LIMIT 1
    ");
    $p->bind_param("s", $facultyID);
    $p->execute();
    $pr = $p->get_result()->fetch_assoc();
    $p->close();

    if ($pr) {
        $tutorPriority = (int)$pr['tutor_priority']; // 1 or 2
    }
}
$tutorLabel = '';

if ($facultyRole === 'Tutor') {
    if ($tutorPriority === 1) {
        $tutorLabel = 'Primary Tutor';
    } elseif ($tutorPriority === 2) {
        $tutorLabel = 'Secondary Tutor';
    }
}



// ---------------- TODAY DAY ORDER ----------------
$today = date('Y-m-d');
$dayOrder = null;

$d = $conn->prepare("SELECT day_order FROM day_order WHERE date = ?");
$d->bind_param("s", $today);
$d->execute();
$dr = $d->get_result()->fetch_assoc();
$d->close();

if ($dr) {
    $dayOrder = $dr['day_order'];
}

// ---------------- TODAY TIMETABLE + ROOM (INCLUDING SUBSTITUTES) ----------------
$timetable = [];

if ($dayOrder) {

 
    $sql = "
SELECT
    t.id AS timetable_id,

    /* ✅ DISPLAY HOUR LOGIC */
    CASE
        WHEN fhs.id IS NOT NULL THEN
            CASE
                WHEN fhs.faculty_id_1 = ? THEN t2.hour
                WHEN fhs.faculty_id_2 = ? THEN t1.hour
            END
        ELSE t.hour
    END AS display_hour,

    /* ✅ ALWAYS OWN SUBJECT */
    t.subject_name,
    t.subject_code,

    t.department,
    t.year,
    t.batch,

    COALESCE(c.RoomNo, 'Not Assigned') AS room_no,

    CASE
        WHEN fhs.id IS NOT NULL THEN 'Swapped'
        WHEN sa.substitute_faculty_id IS NOT NULL THEN 'Substitute'
        ELSE 'Regular'
    END AS class_type

FROM timetable t

/* 🔁 SWAP TABLE */
LEFT JOIN faculty_hour_swaps fhs
    ON fhs.date = ?
   AND (
        (fhs.timetable_id_1 = t.id AND fhs.faculty_id_1 = ?)
     OR (fhs.timetable_id_2 = t.id AND fhs.faculty_id_2 = ?)
   )

/* 🔁 OTHER SIDE TIMETABLE (FOR HOUR ONLY) */
LEFT JOIN timetable t1 ON t1.id = fhs.timetable_id_1
LEFT JOIN timetable t2 ON t2.id = fhs.timetable_id_2

/* 🔄 SUBSTITUTE */
LEFT JOIN substitute_assignments sa
    ON sa.timetable_id = t.id
   AND sa.date = ?
   AND sa.hour = t.hour

/* 🏫 CLASSROOM */
LEFT JOIN classrooms c
    ON c.Department = t.department
   AND c.Year = t.year

WHERE t.day_order = ?
  AND (
        t.teacher_id = ?
     OR sa.substitute_faculty_id = ?
     OR fhs.faculty_id_1 = ?
     OR fhs.faculty_id_2 = ?
  )

ORDER BY display_hour ASC
";



$q = $conn->prepare($sql);
$q->bind_param(
    "sssssssssss",
    $facultyID,   // CASE faculty_id_1
    $facultyID,   // CASE faculty_id_2

    $today,       // fhs.date
    $facultyID,   // fhs.faculty_id_1
    $facultyID,   // fhs.faculty_id_2

    $today,       // sa.date
    $dayOrder,    // day order

    $facultyID,   // t.teacher_id
    $facultyID,   // substitute
    $facultyID,   // swap side 1
    $facultyID    // swap side 2
);
$q->execute();
$timetable = $q->get_result()->fetch_all(MYSQLI_ASSOC);
$q->close();



}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Faculty Dashboard</title>

<style>
body, html {
    margin: 0; padding: 0;
    height: 100%; width: 100%;
    font-family: "Poppins", sans-serif;
    overflow: hidden;
}

.background {
    position: fixed;
    width: 100%; height: 100%;
    background: url("../images/clg.jpg") no-repeat center/cover;
    filter: brightness(60%);
    z-index: -2;
}

.overlay {
    position: fixed;
    width: 100%; height: 100%;
    background: linear-gradient(-45deg,
        rgba(30,60,114,0.4),
        rgba(42,82,152,0.4),
        rgba(106,17,203,0.4),
        rgba(37,117,252,0.4));
    background-size: 400% 400%;
    animation: gradientBG 12s ease infinite;
    z-index: -1;
}

@keyframes gradientBG {
    0% {background-position: 0% 50%;}
    50% {background-position: 100% 50%;}
    100% {background-position: 0% 50%;}
}

/* SIDEBAR */
.sidebar {
    position: fixed;
    left: 0; top: 0;
    width: 260px;
    height: 100%;
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(10px);
    padding-top: 30px;
    box-shadow: 2px 0 12px rgba(0,0,0,0.35);
}

.sidebar h2 {
    color: white;
    text-align: center;
    margin-bottom: 16px;
    font-size: 22px;
}

.user {
    text-align:center;
    color:white;
    margin-bottom:12px;
}

.sidebar a {
    display: block;
    margin: 12px 20px;
    padding: 12px 20px;
    border-radius: 10px;
    text-decoration: none;
    color: white;
    font-size: 17px;
    background: rgba(255,255,255,0.20);
    transition: .3s;
}

.sidebar a:hover {
    background: #2a5298;
    transform: scale(1.03);
}

/* MAIN CONTENT */
.content {
    margin-left: 280px;
    padding: 40px;
    color: white;
}

.content h1 {
    font-size: 36px;
    margin-bottom: 8px;
}

.schedule-box {
    margin-top: 25px;
    background: rgba(255,255,255,0.18);
    backdrop-filter: blur(12px);
    border-radius: 14px;
    padding: 22px;
    max-width: 900px;
}

.class-card {
    background: rgba(0,0,0,0.25);
    padding: 16px;
    border-radius: 12px;
    margin-bottom: 14px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.hour {
    background: #2a5298;
    padding: 10px 16px;
    border-radius: 10px;
    font-weight: bold;
}
.user small {
    font-size: 14px;
}

.user small:contains("Head of the Department") {
    color: #ffd700;
    font-weight: 600;
}

</style>
</head>

<body>

<div class="background"></div>
<div class="overlay"></div>

<!-- SIDEBAR (UNCHANGED) -->
<div class="sidebar">
    <h2>Faculty Panel</h2>

    <div class="user">
        <strong><?= htmlspecialchars($facultyName) ?></strong><br>
        <small>
<?php if ($facultyRole === 'Tutor'): ?>
    <?= htmlspecialchars($tutorLabel) ?>
<?php elseif ($isHOD): ?>
    Head of the Department
<?php else: ?>
    <?= htmlspecialchars($facultyRole) ?>
<?php endif; ?>
</small><br>

        <small><?= htmlspecialchars($facultyDept) ?></small>
    </div>
<?php if ($isHOD): ?>
<hr style="width:80%; border:none; height:1px; background:rgba(255,255,255,0.25)">
<a href="hod_assign_substitute.php">
    HOD – Assign Substitute
</a>
<?php endif; ?>
<a href="generate_qr.php">Generate QR Code</a>
    <?php if ($facultyRole === 'Tutor'): ?>

    <!-- COMMON FOR BOTH PRIMARY & SECONDARY -->
    
    <a href="view_attendance.php">View Attendance</a>
    <a href="../admin/tutor/view_timetable.php">View Timetable</a>
    <a href="../admin/tutor/interchange_hours.php">
    Interchange Hours
</a>
 <a href="today_incharge_timetable.php">
    Today’s Timetable
</a>



    <?php if ($tutorPriority === 1): ?>
        <!-- ONLY PRIMARY TUTOR -->
        <hr style="width:80%; border:none; height:1px; background:rgba(255,255,255,0.12)">
        <a href="../admin/tutor/set_subject_teacher.php">Assign Subject Faculty</a>
        <a href="../admin/tutor/insert_timetable.php">Insert Timetable</a>
        <a href="../admin/tutor/set_day_order.php">Set Day Order</a>
    <?php endif; ?>

<?php else: ?>

    <a href="view_attendance.php">View Attendance (Department)</a>

<?php endif; ?>

        
   

    <br><br>
    <a href="../login.html">Logout</a>
</div>

<!-- MAIN CONTENT -->
<div class="content">
    <h1>Welcome, <?= htmlspecialchars($facultyName) ?></h1>
    <p>
Role:
<?php if ($isHOD): ?>
    <span style="color:#ffd700;font-weight:600;">
        Head of the Department
    </span>
<?php else: ?>
    <?= htmlspecialchars($facultyRole) ?>
<?php endif; ?>
|
Department: <?= htmlspecialchars($facultyDept) ?>
</p>


    <!-- ✅ ADDED SECTION ONLY -->
    <div class="schedule-box">
        <h2>Today's Teaching Schedule</h2>
        <p>Date: <?= date('d M Y') ?> | Day Order: <?= $dayOrder ?: 'Not Set' ?></p>

        <?php if (!$dayOrder): ?>
            <p>No day order set for today.</p>
        <?php elseif (empty($timetable)): ?>
            <p>No classes scheduled today.</p>
        <?php else: ?>
            <?php foreach ($timetable as $tt): ?>
                <div class="class-card">
                    <div>
                        <strong><?= htmlspecialchars($tt['subject_name']) ?></strong>
                        (<?= htmlspecialchars($tt['subject_code']) ?>)<br>
                        <?= htmlspecialchars($tt['department']) ?> |
                        Year <?= htmlspecialchars($tt['year']) ?> |
                        Batch <?= htmlspecialchars($tt['batch']) ?><br>
                        Room: <?= htmlspecialchars($tt['room_no']) ?>
                    </div>
                    <div class="hour">
   Hour <?= $tt['display_hour'] ?>
<br>
    <small style="font-size:12px; opacity:0.85;">
        <?= $tt['class_type'] ?>
    </small>
</div>

                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>

</body>
</html>
