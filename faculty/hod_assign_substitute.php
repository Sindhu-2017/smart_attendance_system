<?php
session_start();
require_once __DIR__ . '/../config.php';

/* ===============================
   AUTH & HOD CHECK
================================ */
if (!isset($_SESSION['faculty_id'])) {
    die("Unauthorized access");
}

$hodID   = $_SESSION['faculty_id'];
$hodDept = $_SESSION['faculty_department'];

if (!isHOD($conn, $hodID, $hodDept)) {
    die("Access denied – HOD only");
}

/* ===============================
   DATE & DAY ORDER
================================ */
$today = $_GET['date'] ?? date('Y-m-d');

$do = $conn->prepare("SELECT day_order FROM day_order WHERE date=?");
$do->bind_param("s", $today);
$do->execute();
$dor = $do->get_result()->fetch_assoc();
$do->close();

if (!$dor) {
    die("Day order not set for today");
}
$dayOrder = $dor['day_order'];

/* ===============================
   LOAD TIMETABLE
   (FACULTY = HOD DEPARTMENT)
================================ */
$q = $conn->prepare("
    SELECT 
        t.id,
        t.hour,
        t.subject_name,
        t.department       AS class_department,
        t.teacher_id,
        t.teacher_name,
        f.Department       AS faculty_department
    FROM timetable t
    JOIN faculty f ON f.FacultyID = t.teacher_id
    WHERE f.Department = ?
      AND t.day_order = ?
    ORDER BY t.hour
");
$q->bind_param("ss", $hodDept, $dayOrder);
$q->execute();
$slots = $q->get_result();

/* ===============================
   LOAD HOD DEPT FACULTY
================================ */
$f = $conn->prepare("
    SELECT FacultyID, Name
    FROM faculty
    WHERE Department = ?
    ORDER BY Name
");
$f->bind_param("s", $hodDept);
$f->execute();
$facultyList = $f->get_result()->fetch_all(MYSQLI_ASSOC);
$f->close();
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>HOD – Assign Substitute</title>

<style>
body{
    background:#0d1117;
    color:#e6edf3;
    font-family:Poppins;
    padding:30px
}
.card{
    background:#161b22;
    border:1px solid #30363d;
    padding:20px;
    border-radius:14px
}
table{
    width:100%;
    border-collapse:collapse;
    margin-top:15px
}
th,td{
    border:1px solid #30363d;
    padding:10px;
    text-align:center
}
th{background:#21262d}
select,button{
    padding:8px;
    border-radius:6px
}
button{
    background:#238636;
    color:white;
    border:none;
    cursor:pointer
}
button:hover{background:#2ea043}
.success{color:#3fb950}
.badge{color:#f85149;font-size:12px}
.info{color:#8b949e;font-size:12px}
.back-btn{
    display:inline-block;
    margin-bottom:15px;
    padding:8px 14px;
    background:#21262d;
    border:1px solid #30363d;
    border-radius:8px;
    color:#e6edf3;
    text-decoration:none
}
.back-btn:hover{
    background:#238636;
    color:white
}
</style>
</head>

<body>

<a href="faculty_dashboard.php" class="back-btn">← Back</a>

<h2><?= htmlspecialchars($hodDept) ?> – Assign Substitute</h2>
<p>Date: <?= $today ?> | Day Order: <?= $dayOrder ?></p>

<div class="card">
<form method="post">
<table>
<tr>
    <th>Hour</th>
    <th>Subject</th>
    <th>Class Dept</th>
    <th>Faculty</th>
    <th>Substitute</th>
    <th>Action</th>
</tr>

<?php while ($s = $slots->fetch_assoc()): ?>

<?php
$isExternalClass = ($s['class_department'] !== $hodDept);

/* CHECK EXISTING SUBSTITUTE */
$chk = $conn->prepare("
    SELECT f.Name
    FROM substitute_assignments sa
    JOIN faculty f ON f.FacultyID = sa.substitute_faculty_id
    WHERE sa.timetable_id = ?
      AND sa.date = ?
      AND sa.hour = ?
");
$chk->bind_param("isi", $s['id'], $today, $s['hour']);
$chk->execute();
$assigned = $chk->get_result()->fetch_assoc();
$chk->close();
?>

<tr>
<td><?= $s['hour'] ?></td>
<td><?= htmlspecialchars($s['subject_name']) ?></td>
<td><?= htmlspecialchars($s['class_department']) ?></td>

<td>
<?= htmlspecialchars($s['teacher_name']) ?>
<?php if ($isExternalClass): ?>
    <div class="badge">External Class</div>
<?php endif; ?>
</td>

<td>
<?php if ($assigned): ?>
    <span class="success"><?= htmlspecialchars($assigned['Name']) ?></span>

<?php elseif (!$isExternalClass): ?>
    <span class="info">Handled by Tutor</span>

<?php else: ?>
    <select name="sub[<?= $s['id'] ?>]" required>
        <option value="" disabled selected>-- Select --</option>
        <?php foreach ($facultyList as $fac): ?>
            <?php if ($fac['FacultyID'] !== $s['teacher_id']): ?>
                <option value="<?= $fac['FacultyID'] ?>">
                    <?= htmlspecialchars($fac['Name']) ?>
                </option>
            <?php endif; ?>
        <?php endforeach; ?>
    </select>
<?php endif; ?>
</td>

<td>
<?php if ($isExternalClass && !$assigned): ?>
    <button name="assign" value="<?= $s['id'] ?>">Assign</button>
<?php else: ?>
    —
<?php endif; ?>
</td>
</tr>

<?php endwhile; ?>
</table>
</form>
</div>

<?php
/* ===============================
   HANDLE ASSIGN
================================ */
if (isset($_POST['assign'])) {

    $ttid  = (int)$_POST['assign'];
    $subID = $_POST['sub'][$ttid] ?? '';

    if (!$subID) die("Substitute not selected");

    /* BACKEND VALIDATION */
    $v = $conn->prepare("
        SELECT t.department AS class_department, f.Department AS faculty_department
        FROM timetable t
        JOIN faculty f ON f.FacultyID = t.teacher_id
        WHERE t.id = ?
    ");
    $v->bind_param("i", $ttid);
    $v->execute();
    $vr = $v->get_result()->fetch_assoc();
    $v->close();

    if ($vr['faculty_department'] !== $hodDept) {
        die("Invalid faculty access");
    }

    if ($vr['class_department'] === $hodDept) {
        die("Substitute not allowed for internal class");
    }

    /* INSERT / UPDATE */
    $ins = $conn->prepare("
        INSERT INTO substitute_assignments
        (timetable_id, date, hour,
         original_faculty_id, substitute_faculty_id,
         assigned_by, assigned_role)
        SELECT 
            t.id,
            ?,
            t.hour,
            t.teacher_id,
            ?,
            ?,
            'HoD'
        FROM timetable t
        WHERE t.id = ?
        ON DUPLICATE KEY UPDATE
            substitute_faculty_id = VALUES(substitute_faculty_id),
            assigned_by = VALUES(assigned_by)
    ");

    $ins->bind_param("ssis", $today, $subID, $hodID, $ttid);
    $ins->execute();
    $ins->close();

    echo "<p class='success'>Substitute assigned successfully</p>";
}
?>

</body>
</html>
