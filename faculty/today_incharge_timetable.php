<?php
session_start();
require_once __DIR__ . '/../config.php';

if (!isset($_SESSION['faculty_id'])) {
    header("Location: faculty_login.php");
    exit();
}

date_default_timezone_set("Asia/Kolkata");

$facultyID   = $_SESSION['faculty_id'];
$facultyName = $_SESSION['faculty_name'] ?? '';
$facultyDept = $_SESSION['faculty_department'] ?? '';

/* =========================================================
   1. GET TODAY DAY ORDER
========================================================= */
$today = date('Y-m-d');
$dayOrder = null;

$d = $conn->prepare("SELECT day_order FROM day_order WHERE date = ?");
$d->bind_param("s", $today);
$d->execute();
$res = $d->get_result()->fetch_assoc();
$d->close();

if ($res) {
    $dayOrder = $res['day_order'];
}

/* =========================================================
   2. GET INCHARGE CLASS (PRIMARY / SECONDARY TUTOR)
   (NO batch column here — matches your schema)
========================================================= */
$incharge = null;

$p = $conn->prepare("
    SELECT degree, department, year, tutor_priority
    FROM class_tutors
    WHERE faculty_id = ?
    LIMIT 1
");
$p->bind_param("s", $facultyID);
$p->execute();
$incharge = $p->get_result()->fetch_assoc();
$p->close();

/* =========================================================
   3. LOAD TODAY TIMETABLE FOR INCHARGE CLASS
   (Handles swap + substitute automatically)
========================================================= */
$classes = [];

if ($dayOrder && $incharge) {

$sql = "
SELECT
    t.id,

    /* DISPLAY HOUR (SWAP LOGIC) */
    CASE
        WHEN fhs.id IS NOT NULL THEN
            CASE
                WHEN fhs.faculty_id_1 = ? THEN t2.hour
                WHEN fhs.faculty_id_2 = ? THEN t1.hour
            END
        ELSE t.hour
    END AS display_hour,

    t.subject_name,
    t.subject_code,
    t.batch,

    COALESCE(c.RoomNo, 'Not Assigned') AS room_no,

    /* CLASS TYPE */
    CASE
        WHEN fhs.id IS NOT NULL THEN 'Swapped'
        WHEN sa.substitute_faculty_id IS NOT NULL THEN 'Substitute'
        ELSE 'Regular'
    END AS class_type,

    /* ACTUAL FACULTY ID */
    CASE
        WHEN fhs.id IS NOT NULL THEN
            CASE
                WHEN fhs.faculty_id_1 = ? THEN fhs.faculty_id_2
                WHEN fhs.faculty_id_2 = ? THEN fhs.faculty_id_1
            END
        WHEN sa.substitute_faculty_id IS NOT NULL THEN sa.substitute_faculty_id
        ELSE t.teacher_id
    END AS actual_faculty_id,

    /* ACTUAL FACULTY NAME */
    f.Name AS actual_faculty_name

FROM timetable t

LEFT JOIN faculty_hour_swaps fhs
    ON fhs.date = ?
   AND (fhs.timetable_id_1 = t.id OR fhs.timetable_id_2 = t.id)

LEFT JOIN timetable t1 ON t1.id = fhs.timetable_id_1
LEFT JOIN timetable t2 ON t2.id = fhs.timetable_id_2

LEFT JOIN substitute_assignments sa
    ON sa.timetable_id = t.id
   AND sa.date = ?
   AND sa.hour = t.hour

LEFT JOIN classrooms c
    ON c.Department = t.department
   AND c.Year = t.year

LEFT JOIN faculty f
    ON f.FacultyID =
        CASE
            WHEN fhs.id IS NOT NULL THEN
                CASE
                    WHEN fhs.faculty_id_1 = ? THEN fhs.faculty_id_2
                    WHEN fhs.faculty_id_2 = ? THEN fhs.faculty_id_1
                END
            WHEN sa.substitute_faculty_id IS NOT NULL THEN sa.substitute_faculty_id
            ELSE t.teacher_id
        END

WHERE t.day_order = ?
  AND t.department = ?
  AND t.year = ?

ORDER BY display_hour ASC, t.batch ASC
";


$q = $conn->prepare($sql);
$q->bind_param(
    "sssssssssss",   // ✅ 11 letters
    $facultyID,               // 1 display hour
    $facultyID,               // 2 display hour
    $facultyID,               // 3 actual faculty
    $facultyID,               // 4 actual faculty
    $today,                   // 5 swap date
    $today,                   // 6 substitute date
    $facultyID,               // 7 faculty join
    $facultyID,               // 8 faculty join
    $dayOrder,                // 9 day_order
    $incharge['department'],  // 10 department
    $incharge['year']         // 11 year
);



$q->execute();
$classes = $q->get_result()->fetch_all(MYSQLI_ASSOC);
$q->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Today's Incharge Class</title>

<style>
body {
    margin:0;
    font-family:Poppins,sans-serif;
    background:linear-gradient(135deg,#1e3c72,#2a5298);
    color:white;
}
.container {
    padding:40px;
}
h1 {
    margin-bottom:8px;
}
.table-box {
    margin-top:20px;
    background:rgba(255,255,255,0.15);
    backdrop-filter:blur(10px);
    border-radius:14px;
    padding:20px;
}
table {
    width:100%;
    border-collapse:collapse;
}
th, td {
    padding:14px;
    text-align:center;
}
th {
    background:rgba(0,0,0,0.35);
}
tr:nth-child(even) {
    background:rgba(255,255,255,0.08);
}
.badge {
    padding:6px 14px;
    border-radius:12px;
    font-size:13px;
    font-weight:600;
}
.regular { background:#4CAF50; }
.substitute { background:#ff9800; }
.swapped { background:#e91e63; }

.back {
    display:inline-block;
    margin-bottom:18px;
    color:white;
    text-decoration:none;
    background:#00000055;
    padding:10px 18px;
    border-radius:10px;
}
</style>
</head>

<body>
<div class="container">

<a href="faculty_dashboard.php" class="back">← Back to Dashboard</a>

<h1>Today's Class Timetable</h1>
<p>
Date: <?= date('d M Y') ?> |
Day Order: <?= $dayOrder ?: 'Not Set' ?>
</p>

<?php if (!$incharge): ?>
    <p>You are not assigned as Primary / Secondary Tutor.</p>

<?php elseif (!$dayOrder): ?>
    <p>Day order not set for today.</p>

<?php elseif (empty($classes)): ?>
    <p>No classes scheduled for your incharge class today.</p>

<?php else: ?>

<div class="table-box">
<table>
<tr>
    <th>Hour</th>
    <th>Subject</th>
    <th>Code</th>
    <th>Batch</th>
    <th>Room</th>
     <th>Faculty ID</th>
    <th>Faculty</th>

    <th>Type</th>
</tr>

<?php foreach ($classes as $c): ?>
<tr>
    <td><?= htmlspecialchars($c['display_hour']) ?></td>
    <td><?= htmlspecialchars($c['subject_name']) ?></td>
    <td><?= htmlspecialchars($c['subject_code']) ?></td>
    <td><?= htmlspecialchars($c['batch']) ?></td>
    <td><?= htmlspecialchars($c['room_no']) ?></td>
     <!-- FACULTY ID -->
    <td><?= htmlspecialchars($c['actual_faculty_id'] ?? 'N/A') ?></td>

    <td><?= htmlspecialchars($c['actual_faculty_name'] ?? 'Unknown') ?></td>

    <td>
        <span class="badge <?= strtolower($c['class_type']) ?>">
            <?= $c['class_type'] ?>
        </span>
    </td>
</tr>
<?php endforeach; ?>

</table>
</div>

<?php endif; ?>

</div>
</body>
</html>
