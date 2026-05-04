<?php
session_start();
require_once __DIR__ . '/../../config.php';

/* -----------------------------------------
   FORCE MYSQL ERRORS (NO SILENT FAILURES)
----------------------------------------- */
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset("utf8mb4");

/* -----------------------------------------
   ACCESS CONTROL – TUTOR ONLY
----------------------------------------- */
if (!isset($_SESSION['faculty_id']) || ($_SESSION['faculty_role'] ?? '') !== 'Tutor') {
    header("Location: ../../faculty_login.php");
    exit();
}

$tutorID     = $_SESSION['faculty_id'];
$facultyName = $_SESSION['faculty_name'] ?? 'Tutor';
$facultyRole = $_SESSION['faculty_role'] ?? 'Tutor';

/* FLASH helpers */
function flash($msg){ $_SESSION['tt_flash'] = $msg; }
function get_flash(){ $m = $_SESSION['tt_flash'] ?? ""; unset($_SESSION['tt_flash']); return $m; }

/* -----------------------------------------
   LOAD SUBJECTS ASSIGNED TO THIS TUTOR
----------------------------------------- */
$stmt = $conn->prepare("
    SELECT *
    FROM subject_teachers
    WHERE tutor_id = ?
    ORDER BY subject_name
");
$stmt->bind_param("s", $tutorID);
$stmt->execute();
$subjects = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* -----------------------------------------
   🔴 REPLACED tutor_assignment → class_tutors
----------------------------------------- */
$ta = $conn->prepare("
    SELECT degree, department, year, tutor_priority
    FROM class_tutors
    WHERE faculty_id = ?
    LIMIT 1
");
$ta->bind_param("s", $tutorID);
$ta->execute();
$tutorClass = $ta->get_result()->fetch_assoc();
$ta->close();

if (!$tutorClass) {
    flash("Tutor class not assigned.");
    header("Location: insert_timetable.php");
    exit;
}

/* -----------------------------------------
   🔴 PRIMARY TUTOR CHECK (NEW)
----------------------------------------- */
if ((int)$tutorClass['tutor_priority'] !== 1) {
    flash("Only Primary Tutor can insert timetable.");
    header("Location: view_timetable.php");
    exit;
}

$degree     = $tutorClass['degree'];
$department = $tutorClass['department'];
$year_v     = (string)$tutorClass['year']; // timetable.year is VARCHAR

/* -----------------------------------------
   LOAD CLASSROOM (ID + RoomNo)
----------------------------------------- */
$cs = $conn->prepare("
    SELECT ID, RoomNo
    FROM classrooms
    WHERE Degree=? AND Department=? AND Year=?
    LIMIT 1
");
$cs->bind_param("ssi", $degree, $department, $tutorClass['year']);
$cs->execute();
$classroom = $cs->get_result()->fetch_assoc();
$cs->close();

if (!$classroom) {
    flash("No classroom found for your class.");
    header("Location: insert_timetable.php");
    exit;
}

/* ✅ BOTH VALUES */
$classroom_ref = (int)$classroom['ID'];   // classrooms.ID
$classroom_id  = $classroom['RoomNo'];    // classrooms.RoomNo
$classroom_no  = $classroom['RoomNo'];    // UI display only

/* -----------------------------------------
   SAVE TIMETABLE
----------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_timetable'])) {

    $day_order = $_POST['day_order'] ?? '';

    /* CHECK IF TIMETABLE ALREADY EXISTS FOR THIS DAY */
    $chk = $conn->prepare("
        SELECT COUNT(*) AS cnt
        FROM timetable
        WHERE department=? AND year=? AND day_order=?
    ");
    $chk->bind_param("sss", $department, $year_v, $day_order);
    $chk->execute();
    $exists = $chk->get_result()->fetch_assoc()['cnt'];
    $chk->close();

    if ($exists > 0) {
        flash("Timetable already exists for Day Order $day_order. Please edit instead.");
        header("Location: edit_timetable.php?day_order=".$day_order);
        exit;
    }

    if ($day_order === '') {
        flash("Please select a Day Order.");
        header("Location: insert_timetable.php");
        exit;
    }

    for ($hour = 1; $hour <= 5; $hour++) {

        $subID = $_POST["hour_$hour"] ?? '';
        if ($subID === '') continue;

        /* LOAD SUBJECT */
        $q = $conn->prepare("SELECT * FROM subject_teachers WHERE id=?");
        $q->bind_param("i", $subID);
        $q->execute();
        $s = $q->get_result()->fetch_assoc();
        $q->close();

        if (!$s) continue;

        $batch_v        = $s['batch'];
        $subject_name_v = $s['subject_name'];
        $subject_code_v = $s['subject_code'];
        $teacher_id_v   = $s['teacher_id'];
        $teacher_name_v = $s['teacher_name'];

        if ($batch_v === null || $batch_v === '') {
            flash("Batch not set for subject: ".$subject_name_v);
            header("Location: insert_timetable.php");
            exit;
        }

        /* INSERT (BOTH classroom_id & classroom_ref) */
        $stmt = $conn->prepare("
            INSERT INTO timetable
            (department, year, batch, day_order, hour,
             subject_name, subject_code,
             teacher_id, teacher_name,
             classroom_id, classroom_ref)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "ssssisssssi",
            $department,
            $year_v,
            $batch_v,
            $day_order,
            $hour,
            $subject_name_v,
            $subject_code_v,
            $teacher_id_v,
            $teacher_name_v,
            $classroom_id,
            $classroom_ref
        );

        $stmt->execute();
        $stmt->close();
    }

    flash("Timetable saved successfully.");
    header("Location: insert_timetable.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Insert Timetable (Tutor)</title>

<style>
/* ===== UI UNCHANGED ===== */
body, html {
    margin: 0;
    padding: 0;
    font-family: "Poppins", sans-serif;
    background: #0d1117;
    color: #e6edf3;
}
.background, .overlay { display:none!important; }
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
table { width:100%; border-collapse:collapse; margin-top:15px; }
th,td { padding:12px; border-bottom:1px solid #30363d; }
select {
    width:100%;
    padding:10px;
    border-radius:6px;
    border:1px solid #30363d;
    background:#0d1117;
    color:#e6edf3;
}
.btn {
    padding:10px 15px;
    border-radius:6px;
    background:#238636;
    border:1px solid #3fb950;
    color:#fff;
    cursor:pointer;
}
.sidebar a:hover,
.sidebar a.active {
    background: #238636;
    border-color: #3fb950;
}
</style>
</head>

<body>

<div class="sidebar">
    <h2 style="text-align:center;">Faculty Panel</h2>
    <div style="text-align:center;">
        <?= $facultyName ?><br><small><?= $facultyRole ?></small>
    </div>

    <a href="../../faculty/faculty_dashboard.php">Dashboard</a>
    <a href="../../faculty/generate_qr.php">Generate QR Code</a>
    <a href="../../faculty/view_attendance.php">View Attendance</a>
     <a href="../tutor/interchange_hours.php">Interchange Hours</a>
      <a href="../../faculty/today_incharge_timetable.php">
    Today’s Timetable
</a>

    <hr style="width:80%;margin:auto;opacity:.3">

    <a href="set_subject_teacher.php">Assign Subject Faculty</a>
    <a href="insert_timetable.php" class="active">Insert Timetable</a>
    <a href="set_day_order.php">Set Day Order</a>
    <a href="view_timetable.php">View Timetable</a>
    <br><br>
    <a href="../../login.html">Logout</a>
</div>

<div class="content">
    <h2>Insert Timetable (Tutor)</h2>

    <?php if ($m = get_flash()): ?>
        <div class="flash"><?= $m ?></div>
    <?php endif; ?>

    <div class="card">
        <form method="POST">

            <label>Select Day Order</label>
            <select name="day_order" required>
                <option value="">Select</option>
                <option>I</option><option>II</option><option>III</option>
                <option>IV</option><option>V</option><option>VI</option>
            </select>

            <div style="margin:8px 0; color:#9da7b3;">
                Already created timetable?
                <a href="edit_timetable.php" style="color:#58a6ff;">Edit Timetable</a>
            </div>

            <label>Classroom (Auto Selected)</label>
            <select disabled>
                <option><?= $classroom_no ?></option>
            </select>

            <table>
                <thead>
                    <tr>
                        <th>Hour</th>
                        <th>Subject Assigned by You</th>
                    </tr>
                </thead>
                <tbody>
                <?php for($h=1;$h<=5;$h++): ?>
                    <tr>
                        <td>Hour <?= $h ?></td>
                        <td>
                            <select name="hour_<?= $h ?>">
                                <option value="">Select Subject</option>
                                <?php foreach($subjects as $sub): ?>
                                    <option value="<?= $sub['id'] ?>">
                                        <?= $sub['subject_name'] ?>
                                        (<?= $sub['subject_code'] ?>)
                                        - <?= $sub['teacher_name'] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                <?php endfor; ?>
                </tbody>
            </table>

            <button type="submit" name="save_timetable" class="btn">
                Save Timetable
            </button>
        </form>
    </div>
</div>

</body>
</html>
