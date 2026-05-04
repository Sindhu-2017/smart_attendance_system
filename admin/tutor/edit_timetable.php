<?php
session_start();
require_once __DIR__ . '/../../config.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset("utf8mb4");

/* -----------------------------------------
   ACCESS CONTROL – TUTOR ONLY
----------------------------------------- */
if (!isset($_SESSION['faculty_id']) || ($_SESSION['faculty_role'] ?? '') !== 'Tutor') {
    header("Location: ../../faculty_login.php");
    exit;
}

$tutorID     = $_SESSION['faculty_id'];
$facultyName = $_SESSION['faculty_name'] ?? 'Tutor';
$facultyRole = $_SESSION['faculty_role'] ?? 'Tutor';
$tutorPriority = null;

$tp = $conn->prepare("
    SELECT tutor_priority
    FROM class_tutors
    WHERE faculty_id = ?
    LIMIT 1
");
$tp->bind_param("s", $facultyID);
$tp->execute();
$r = $tp->get_result()->fetch_assoc();
$tp->close();

if ($r) {
    $tutorPriority = (int)$r['tutor_priority'];
}


/* FLASH */
function flash($m){ $_SESSION['tt_flash']=$m; }
function get_flash(){ $m=$_SESSION['tt_flash']??''; unset($_SESSION['tt_flash']); return $m; }

/* -----------------------------------------
   LOAD CLASS TUTOR (REPLACED tutor_assignment)
----------------------------------------- */
$c = $conn->prepare("
    SELECT degree, department, year, tutor_priority
    FROM class_tutors
    WHERE faculty_id=?
    LIMIT 1
");
$c->bind_param("s",$tutorID);
$c->execute();
$class = $c->get_result()->fetch_assoc();
$c->close();

if (!$class) {
    flash("Tutor class not assigned.");
    header("Location: view_timetable.php");
    exit;
}

/* -----------------------------------------
   PRIMARY TUTOR CHECK
----------------------------------------- */
if ((int)$class['tutor_priority'] !== 1) {
    flash("Only Primary Tutor can edit timetable.");
    header("Location: view_timetable.php");
    exit;
}

$department = $class['department'];
$year_v     = (string)$class['year'];

/* -----------------------------------------
   LOAD SUBJECTS ASSIGNED BY THIS TUTOR
----------------------------------------- */
$s = $conn->prepare("
    SELECT *
    FROM subject_teachers
    WHERE tutor_id=?
    ORDER BY subject_name
");
$s->bind_param("s",$tutorID);
$s->execute();
$subjects = $s->get_result()->fetch_all(MYSQLI_ASSOC);
$s->close();

/* -----------------------------------------
   DAY ORDER
----------------------------------------- */
$day_order = $_GET['day_order'] ?? '';

/* -----------------------------------------
   LOAD EXISTING TIMETABLE
----------------------------------------- */
$existing = [];
if ($day_order) {
    $q = $conn->prepare("
        SELECT *
        FROM timetable
        WHERE department=? AND year=? AND day_order=?
    ");
    $q->bind_param("sss",$department,$year_v,$day_order);
    $q->execute();
    $res = $q->get_result();
    while ($r = $res->fetch_assoc()) {
        $existing[$r['hour']] = $r;
    }
    $res->free();
    $q->close();
}

/* -----------------------------------------
   UPDATE TIMETABLE
----------------------------------------- */
if ($_SERVER['REQUEST_METHOD']==='POST') {

    foreach (range(1,5) as $h) {

        if (!isset($_POST["hour_$h"])) continue;
        $sid = $_POST["hour_$h"];

        if ($sid === '') continue;

        $q = $conn->prepare("SELECT * FROM subject_teachers WHERE id=?");
        $q->bind_param("i",$sid);
        $q->execute();
        $sub = $q->get_result()->fetch_assoc();
        $q->close();

        if (!$sub) continue;

        $u = $conn->prepare("
            UPDATE timetable
            SET subject_name=?, subject_code=?, teacher_id=?, teacher_name=?
            WHERE department=? AND year=? AND day_order=? AND hour=?
        ");
        $u->bind_param(
            "sssssssi",
            $sub['subject_name'],
            $sub['subject_code'],
            $sub['teacher_id'],
            $sub['teacher_name'],
            $department,
            $year_v,
            $day_order,
            $h
        );
        $u->execute();
        $u->close();
    }

    flash("Timetable updated successfully.");
    header("Location: edit_timetable.php?day_order=".$day_order);
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Edit Timetable (Tutor)</title>

<style>
/* ===== SAME UI AS ORIGINAL ===== */
body, html {
    margin: 0;
    padding: 0;
    font-family: "Poppins", sans-serif;
    background: #0d1117;
    color: #e6edf3;
}
.sidebar {
    position: fixed;
    left: 0; top: 0;
    width: 260px;
    height: 100%;
    background: #161b22;
    border-right: 1px solid #30363d;
    padding-top: 25px;
}
.sidebar a {
    display:block;
    padding:12px 15px;
    margin:10px 15px;
    background:#21262d;
    border:1px solid #30363d;
    border-radius:8px;
    color:#e6edf3;
    text-decoration:none;
}
.sidebar a:hover {
    background:#2ea043;
    color:#fff;
}
.content { margin-left:290px; padding:30px; }
.flash {
    background:#238636;
    border:1px solid #3fb950;
    padding:12px;
    border-radius:8px;
    margin-bottom:15px;
    color:white;
}
.card {
    background:#21262d;
    border:1px solid #30363d;
    padding:20px;
    border-radius:10px;
}
select {
    width:100%;
    padding:10px;
    border-radius:6px;
    border:1px solid #30363d;
    background:#0d1117;
    color:#e6edf3;
    margin-bottom:12px;
}
.btn {
    padding:10px 15px;
    border-radius:6px;
    background:#1f6feb;
    border:1px solid #388bfd;
    color:#fff;
    cursor:pointer;
}
.btn-back {
    background:#21262d;
    border:1px solid #30363d;
    margin-bottom:15px;
}
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}
.back-link {
    padding: 6px 12px;
    border-radius: 6px;
    background: #21262d;
    border: 1px solid #30363d;
    color: #e6edf3;
    text-decoration: none;
}
.back-link:hover {
    background: #2ea043;
    color: #fff;
}
</style>
</head>

<body>

<div class="sidebar">
    <h2>Faculty Panel</h2>

    <div class="user">
        <?= htmlspecialchars($facultyName) ?><br>
        <small><?= htmlspecialchars($facultyRole) ?></small>
    </div>

    <a href="../../faculty/faculty_dashboard.php">Dashboard</a>
    <a href="../../faculty/generate_qr.php">Generate QR</a>
    <a href="../../faculty/view_attendance.php">View Attendance</a>
    <a href="view_timetable.php">View Timetable</a>

    <?php if ($tutorPriority === 1): ?>
        <hr>
        <a href="set_subject_teacher.php" class="active">Assign Subject Faculty</a>
        <a href="insert_timetable.php">Insert Timetable</a>
        <a href="set_day_order.php">Set Day Order</a>
    <?php endif; ?>

    <br>
    <a href="../../login.html">Logout</a>
</div>


<div class="content">

<div class="page-header">
    <h2>Edit Timetable</h2>
    <a href="insert_timetable.php" class="back-link">← Back</a>
</div>

<?php if($m=get_flash()): ?>
    <div class="flash"><?= $m ?></div>
<?php endif; ?>

<div class="card">
    <label>Select Day Order</label>
    <select onchange="location='?day_order='+this.value">
        <option value="">Select</option>
        <?php foreach(['I','II','III','IV','V','VI'] as $d): ?>
            <option <?= $day_order==$d?'selected':'' ?>><?= $d ?></option>
        <?php endforeach; ?>
    </select>

<?php if($day_order): ?>
<form method="POST">
<?php for($h=1;$h<=5;$h++): ?>
    <label>Hour <?= $h ?></label>
    <select name="hour_<?= $h ?>">
        <option value="">Select Subject</option>
        <?php foreach($subjects as $sub): ?>
            <option value="<?= $sub['id'] ?>"
            <?= isset($existing[$h]) && $existing[$h]['subject_code']==$sub['subject_code']?'selected':'' ?>>
                <?= $sub['subject_name'] ?> (<?= $sub['subject_code'] ?>)
                - <?= $sub['teacher_name'] ?>
            </option>
        <?php endforeach; ?>
    </select>
<?php endfor; ?>

<button class="btn">Update Timetable</button>
</form>
<?php endif; ?>
</div>

</div>
</body>
</html>
