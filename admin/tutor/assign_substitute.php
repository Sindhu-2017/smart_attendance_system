<?php
session_start();
require_once __DIR__ . '/../../config.php';

/* -----------------------------------------
   ACCESS CONTROL – TUTOR / DEPT STAFF ONLY
----------------------------------------- */
if (!isset($_SESSION['faculty_id'])) {
    header("Location: ../../faculty_login.php");
    exit();
}

$facultyID   = $_SESSION['faculty_id'];
$facultyName = $_SESSION['faculty_name'] ?? 'Faculty';
$facultyRole = $_SESSION['faculty_role'] ?? '';

/* -----------------------------------------
   INPUTS
----------------------------------------- */
$timetable_id = (int)($_GET['timetable_id'] ?? 0);
$date         = $_GET['date'] ?? date('Y-m-d');
$hour         = (int)($_GET['hour'] ?? 0);

if (!$timetable_id || !$hour) {
    die("Invalid request.");
}

/* -----------------------------------------
   LOAD TIMETABLE INFO
----------------------------------------- */
$stmt = $conn->prepare("
    SELECT *
    FROM timetable
    WHERE id = ?
");
$stmt->bind_param("i", $timetable_id);
$stmt->execute();
$tt = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$tt) {
    die("Timetable record not found.");
}
// Check subject faculty department
$sf = $conn->prepare("
    SELECT Department
    FROM faculty
    WHERE FacultyID = ?
");
$sf->bind_param("s", $tt['teacher_id']);
$sf->execute();
$sfRow = $sf->get_result()->fetch_assoc();
$sf->close();

$subjectFacultyDept = $sfRow['Department'] ?? '';


/* -----------------------------------------
   CHECK EXISTING SUBSTITUTE (BLOCK DUPLICATE)
----------------------------------------- */
$chk = $conn->prepare("
    SELECT sa.id, f.Name
    FROM substitute_assignments sa
    JOIN faculty f ON f.FacultyID = sa.substitute_faculty_id
    WHERE sa.timetable_id = ?
      AND sa.date = ?
      AND sa.hour = ?
");
$chk->bind_param("isi", $timetable_id, $date, $hour);
$chk->execute();
$existing = $chk->get_result()->fetch_assoc();
$chk->close();

if ($existing) {
    die("Substitute already assigned: " . htmlspecialchars($existing['Name']));
}

/* -----------------------------------------
   DETERMINE ASSIGN ROLE
----------------------------------------- */
$assignedRole = ($facultyRole === 'Tutor') ? 'Tutor' : 'HoD';

/* -----------------------------------------
   LOAD AVAILABLE FACULTY (SAME DEPARTMENT)
----------------------------------------- */
$fac = $conn->prepare("
    SELECT FacultyID, Name
    FROM faculty
    WHERE Department = ?
      AND FacultyID <> ?
    ORDER BY Name
");
$fac->bind_param("ss", $tt['department'], $tt['teacher_id']);
$fac->execute();
$facultyList = $fac->get_result();
$fac->close();
// Tutor cannot assign if subject faculty is from another department

   $permissionError = false;

if ($facultyRole === 'Tutor' && $subjectFacultyDept !== $tt['department']) {
    $permissionError = true;
}




/* -----------------------------------------
   HANDLE SAVE
----------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $substitute_id = $_POST['substitute_faculty'] ?? '';

    if ($substitute_id === '') {
        die("Please select a substitute faculty.");
    }

    $ins = $conn->prepare("
        INSERT INTO substitute_assignments (
            timetable_id,
            date,
            hour,
            original_faculty_id,
            substitute_faculty_id,
            assigned_by,
            assigned_role
        ) VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $ins->bind_param(
        "isissss",
        $timetable_id,
        $date,
        $hour,
        $tt['teacher_id'],
        $substitute_id,
        $facultyID,
        $assignedRole
    );
    $ins->execute();
    $ins->close();
    /* ===============================
   INSERT TOMORROW COMPENSATION
================================ */
$tomorrow = date('Y-m-d', strtotime($date . ' +1 day'));

$comp = $conn->prepare("
    INSERT INTO faculty_compensation
    (from_date, to_date, timetable_id, from_faculty_id, to_faculty_id)
    VALUES (?, ?, ?, ?, ?)
");

$comp->bind_param(
    "ssiss",
    $date,               // today
    $tomorrow,           // tomorrow
    $timetable_id,
    $tt['teacher_id'],   // original faculty
    $substitute_id       // substitute faculty
);

$comp->execute();
$comp->close();


    header("Location: view_timetable.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Assign Substitute</title>

<style>
body {
    margin:0;
    font-family:Poppins,sans-serif;
    background:#0d1117;
    color:#e6edf3;
}
.sidebar {
    position:fixed;
    left:0;top:0;
    width:260px;height:100%;
    background:#161b22;
    border-right:1px solid #30363d;
    padding-top:30px;
}
.sidebar h2 {
    text-align:center;
}
.sidebar a {
    display:block;
    margin:10px 14px;
    padding:12px;
    background:#21262d;
    border:1px solid #30363d;
    border-radius:8px;
    color:#e6edf3;
    text-decoration:none;
}
.sidebar a:hover {
    background:#238636;
}
.content {
    margin-left:300px;
    padding:30px;
}
.card {
    background:#21262d;
    padding:20px;
    border-radius:10px;
    border:1px solid #30363d;
    max-width:500px;
}
label {
    display:block;
    margin-top:12px;
}
select, button {
    width:100%;
    padding:10px;
    margin-top:6px;
    background:#0d1117;
    color:#e6edf3;
    border:1px solid #30363d;
    border-radius:6px;
}
button {
    background:#238636;
    cursor:pointer;
}
button:hover {
    background:#2ea043;
}
</style>
</head>

<body>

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

    <hr style="width:80%; margin:auto; margin-bottom:10px; border:none; height:1px; background:rgba(255,255,255,0.25);">

    <a href="set_subject_teacher.php">Assign Subject Faculty</a>
    <a href="insert_timetable.php">Insert Timetable</a>
    <a href="set_day_order.php">Set Day Order</a>
    <a href="view_timetable.php">View Timetable</a>

    <a href="../../login.html">Logout</a>
</div>


<div class="content">
    <h2>Assign Substitute</h2>
    <?php if (!empty($permissionError)): ?>
    <div class="card" style="
        border-left:5px solid #d73a49;
        background:#2d0f14;
        color:#ffdce0;
        max-width:600px;
    ">
        <h3 style="margin-top:0;">Permission Restricted</h3>

        <p style="font-size:15px;">
            Only <b>Head of the Department (HOD)</b> is allowed to assign a substitute
            for subjects handled by faculty from another department.
        </p>

        <p style="margin-top:15px;">
            Please contact your HOD for further action.
        </p>

        <a href="view_timetable.php"
           style="
            display:inline-block;
            margin-top:15px;
            padding:10px 16px;
            background:#238636;
            color:white;
            text-decoration:none;
            border-radius:6px;
           ">
           ← Back to Timetable
        </a>
    </div>
<?php return; endif; ?>


    <div class="card">
        <p><b>Date:</b> <?= htmlspecialchars($date) ?></p>
        <p><b>Hour:</b> <?= $hour ?></p>
        <p><b>Subject:</b> <?= htmlspecialchars($tt['subject_name']) ?></p>
        <p><b>Original Faculty:</b> <?= htmlspecialchars($tt['teacher_name']) ?></p>

        <form method="post">
            <label>Select Substitute Faculty</label>
            <select name="substitute_faculty" required>
                <option value="">-- Select Faculty --</option>
                <?php while ($f = $facultyList->fetch_assoc()): ?>
                    <option value="<?= htmlspecialchars($f['FacultyID']) ?>">
                        <?= htmlspecialchars($f['Name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <button type="submit">Assign Substitute</button>
        </form>
    </div>
</div>

</body>
</html>
