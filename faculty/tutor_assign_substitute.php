<?php
session_start();
require_once __DIR__ . '/../config.php';

if (!isset($_SESSION['faculty_id']) || $_SESSION['faculty_role'] !== 'Tutor') {
    die("Unauthorized");
}

$tutorID = $_SESSION['faculty_id'];
$today = $_GET['date'] ?? date('Y-m-d');

/* Tutor class */
$t = $conn->prepare("
    SELECT Degree, Department, Year
    FROM tutor_assignment
    WHERE FacultyID = ?
");
$t->bind_param("s", $tutorID);
$t->execute();
$class = $t->get_result()->fetch_assoc();
$t->close();

if (!$class) die("Tutor class not assigned");

$classDept = $class['Department'];
$classYear = $class['Year'];

/* Core subjects only */
$q = $conn->prepare("
    SELECT tt.id AS timetable_id, tt.hour,
           tt.subject_name, tt.subject_code,
           tt.teacher_id, tt.teacher_name
    FROM timetable tt
    WHERE tt.department = ?
      AND tt.year = ?
");
$q->bind_param("si", $classDept, $classYear);
$q->execute();
$slots = $q->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<title>Tutor – Assign Substitute</title>
<style>
body{background:#0d1117;color:#e6edf3;font-family:Poppins;padding:30px}
.card{background:#161b22;border:1px solid #30363d;padding:20px;border-radius:14px;margin-bottom:20px}
select,button{padding:8px;border-radius:6px}
button{background:#2ea043;color:white;border:none}
</style>
</head>
<body>

<h2>Assign Substitute (Core Subjects)</h2>

<div class="card">
<form method="post">
<input type="date" name="date" value="<?= $today ?>">

<table width="100%">
<tr><th>Hour</th><th>Subject</th><th>Original</th><th>Substitute</th><th>Action</th></tr>

<?php while($s=$slots->fetch_assoc()): ?>
<tr>
<td><?= $s['hour'] ?></td>
<td><?= $s['subject_name'] ?></td>
<td><?= $s['teacher_name'] ?></td>
<td>
<select name="sub[<?= $s['timetable_id'] ?>]">
<option value="">Select</option>
<?php
$f = $conn->prepare("
SELECT FacultyID, Name
FROM faculty
WHERE Department = ?
");
$f->bind_param("s",$classDept);
$f->execute();
$r=$f->get_result();
while($x=$r->fetch_assoc()):
?>
<option value="<?= $x['FacultyID'] ?>"><?= $x['Name'] ?></option>
<?php endwhile; $f->close(); ?>
</select>
</td>
<td>
<button name="assign" value="<?= $s['timetable_id'] ?>">Assign</button>
</td>
</tr>
<?php endwhile; ?>

</table>
</form>
</div>

<?php
/* SAVE */
if (isset($_POST['assign'])) {

    $ttid = $_POST['assign'];
    $subID = $_POST['sub'][$ttid] ?? '';

    if ($subID) {

        $ins = $conn->prepare("
        INSERT INTO substitute_assignments
        (timetable_id,date,hour,original_faculty_id,
         substitute_faculty_id,assigned_by,assigned_role)
        SELECT id, ?, hour, teacher_id, ?, ?, 'Tutor'
        FROM timetable WHERE id=?
        ON DUPLICATE KEY UPDATE
        substitute_faculty_id=VALUES(substitute_faculty_id),
        assigned_by=VALUES(assigned_by)
        ");
        $ins->bind_param("sssi",$today,$subID,$tutorID,$ttid);
        $ins->execute();
        $ins->close();

        echo "<p>Substitute assigned.</p>";
    }
}
?>

</body>
</html>
