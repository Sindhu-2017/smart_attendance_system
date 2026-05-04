<?php
session_start();
require_once __DIR__ . '/../../config.php';

/* =========================================================
   ACCESS CONTROL – TUTOR ONLY
========================================================= */
if (!isset($_SESSION['faculty_id']) || ($_SESSION['faculty_role'] ?? '') !== 'Tutor') {
    header("Location: ../../faculty_login.php");
    exit();
}

$facultyID   = $_SESSION['faculty_id'];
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


/* =========================================================
   FLASH MESSAGE
========================================================= */
function flash($msg) {
    $_SESSION['sst_flash'] = $msg;
}
function get_flash() {
    if (isset($_SESSION['sst_flash'])) {
        $m = $_SESSION['sst_flash'];
        unset($_SESSION['sst_flash']);
        return $m;
    }
    return "";
}

/* =========================================================
   🔴 LOAD CLASS TUTOR (REPLACED tutor_assignment)
========================================================= */
$stmt = $conn->prepare("
    SELECT 
        ct.degree,
        ct.department,
        ct.year,
        ct.tutor_priority,
        f.DeptType
    FROM class_tutors ct
    JOIN faculty f ON f.FacultyID = ct.faculty_id
    WHERE ct.faculty_id = ?
    LIMIT 1
");
$stmt->bind_param("s", $facultyID);
$stmt->execute();
$tutorAssign = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$tutorAssign) {
    $noAssignment = true;
}

/* =========================================================
   🔴 PRIMARY TUTOR CHECK
========================================================= */
if (isset($tutorAssign) && (int)$tutorAssign['tutor_priority'] !== 1) {
    flash("Only Primary Tutor can assign subject faculty.");
    header("Location: view_timetable.php");
    exit();
}

/* =========================================================
   LOAD DEPARTMENTS
========================================================= */
$departmentsByDegree = [];
$res = $conn->query("
    SELECT Degree, DeptType, DeptName
    FROM departments
    ORDER BY DeptName
");
while ($row = $res->fetch_assoc()) {
    $departmentsByDegree[$row['Degree']][$row['DeptType']][] = $row['DeptName'];
}

/* =========================================================
   LOAD FACULTY LIST
========================================================= */
$facultyByDept = [];
$res = $conn->query("
    SELECT FacultyID, Name, Department
    FROM faculty
    ORDER BY Name
");
while ($r = $res->fetch_assoc()) {
    $facultyByDept[$r['Department']][] = [
        'id'   => $r['FacultyID'],
        'name' => $r['Name']
    ];
}

/* =========================================================
   SAVE SUBJECT FACULTY
========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_subjects'])) {

    if (!$tutorAssign) {
        flash("Tutor assignment not found.");
        header("Location: set_subject_teacher.php");
        exit();
    }

    $classDept = $tutorAssign['department'];
    $degree    = $tutorAssign['degree'];
    $year      = $tutorAssign['year'];

    $inserted = 0;
    $skipped  = 0;

    $stmt = $conn->prepare("
        INSERT INTO subject_teachers
        (
            degree, department, year, batch,
            subject_name, subject_code, semester,
            teacher_degree, teacher_department,
            teacher_id, teacher_name,
            tutor_id
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($_POST['rows'] ?? [] as $row) {

       $subject_name = strtoupper(trim($row['subject_name'] ?? ''));
$subject_code = strtoupper(trim($row['subject_code'] ?? ''));

        $semester     = trim($row['semester'] ?? '');
        $batch        = trim($row['batch'] ?? '');

        $t_degree     = trim($row['teacher_degree'] ?? '');
        $t_department = trim($row['teacher_department'] ?? '');
        $t_id         = trim($row['teacher_id'] ?? '');

        /*if ($t_department !== $classDept) {
            flash("You cannot assign faculty for $t_department subjects.");
            header("Location: set_subject_teacher.php");
            exit();
        }*/

        if ($subject_name=='' || $semester=='' || $t_id=='') {
            $skipped++;
            continue;
        }

        $q = $conn->prepare("SELECT Name FROM faculty WHERE FacultyID=?");
        $q->bind_param("s", $t_id);
        $q->execute();
        $teacher_name = $q->get_result()->fetch_assoc()['Name'] ?? '';
        $q->close();

        $stmt->bind_param(
            "ssisssssssss",
            $degree,
            $t_department,
            $year,
            $batch,
            $subject_name,
            $subject_code,
            $semester,
            $t_degree,
            $t_department,
            $t_id,
            $teacher_name,
            $facultyID
        );

        $stmt->execute();
        $inserted++;
    }

    flash("Saved $inserted subjects | Skipped $skipped incomplete rows");
    header("Location: set_subject_teacher.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Assign Subject Faculty</title>

<style>
/* =========================================================
   GLOBAL STYLES (UNCHANGED LOOK & FEEL)
========================================================= */
body, html {
    margin: 0;
    padding: 0;
    font-family: "Poppins", sans-serif;
    background: #0d1117;
    color: #e6edf3;
}

/* =========================================================
   SIDEBAR
========================================================= */
.sidebar {
    width: 260px;
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    background: #161b22;
    border-right: 1px solid #30363d;
    padding-top: 25px;
}

.sidebar h2 {
    text-align: center;
    color: #fff;
    margin-bottom: 8px;
}

.sidebar div {
    text-align: center;
    color: #c9d1d9;
    margin-bottom: 20px;
}

.sidebar a {
    display: block;
    padding: 12px 16px;
    margin: 8px 18px;
    color: #e6edf3;
    text-decoration: none;
    border-radius: 8px;
    background: #21262d;
    border: 1px solid #30363d;
}

.sidebar a:hover,
.sidebar a.active {
    background: #238636;
    border-color: #3fb950;
}

/* =========================================================
   CONTENT
========================================================= */
.content {
    margin-left: 290px;
    padding: 30px;
}

.card {
    background: #21262d;
    border: 1px solid #30363d;
    border-radius: 10px;
    padding: 20px;
}

.row-block {
    background: #161b22;
    border: 1px solid #30363d;
    padding: 15px;
    border-radius: 10px;
    margin-top: 15px;
}

label {
    display: block;
    margin-top: 10px;
}

input, select {
    width: 100%;
    padding: 8px;
    background: #0d1117;
    color: #e6edf3;
    border: 1px solid #30363d;
    border-radius: 6px;
}

.btn {
    margin-top: 15px;
    padding: 10px 14px;
    background: #238636;
    color: white;
    border: none;
    border-radius: 6px;
}

.btn-outline {
    margin-top: 15px;
    padding: 10px 14px;
    background: transparent;
    color: #3fb950;
    border: 1px solid #3fb950;
    border-radius: 6px;
}

.flash {
    background: #238636;
    border: 1px solid #3fb950;
    padding: 10px;
    border-radius: 6px;
    margin-bottom: 15px;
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
     <a href="../tutor/interchange_hours.php">Interchange Hours</a>
      <a href="../../faculty/today_incharge_timetable.php">
    Today’s Timetable
</a>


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
<h2>Assign Subject Faculty</h2>

<?php if ($m = get_flash()): ?>
<div class="flash"><?= $m ?></div>
<?php endif; ?>

<?php if (!isset($noAssignment)): ?>
<div class="card">
<p>
<strong>Your Class:</strong>
<?= $tutorAssign['degree'] ?> |
<?= $tutorAssign['DeptType'] ?> |
<?= $tutorAssign['department'] ?> |
Year <?= $tutorAssign['year'] ?>

</p>

<form method="POST">
<div id="rows"></div>

<button type="button" id="addBtn" class="btn">+ Add Subject</button>
<button type="submit" name="assign_subjects" class="btn-outline">Save</button>
</form>
</div>
<?php else: ?>
<div class="flash">No Tutor Assignment Found</div>
<?php endif; ?>
</div>

<script>
const departmentsByDegree = <?= json_encode($departmentsByDegree) ?>;
const facultyByDept = <?= json_encode($facultyByDept) ?>;
const tutorDeptType = "<?= $tutorAssign['DeptType'] ?? '' ?>";

let rowIndex = 0;

function createRow() {
    const i = rowIndex++;
    const div = document.createElement("div");
    div.className = "row-block";

    div.innerHTML = `
        <label>Subject Name</label>
<input name="rows[${i}][subject_name]"
       style="text-transform:uppercase"
       oninput="this.value = this.value.toUpperCase()">

<label>Subject Code</label>
<input name="rows[${i}][subject_code]"
       style="text-transform:uppercase"
       oninput="this.value = this.value.toUpperCase()">


        <label>Semester</label>
        <select name="rows[${i}][semester]">
            <option value="">Select</option>
            <option>I</option><option>II</option><option>III</option>
            <option>IV</option><option>V</option><option>VI</option>
        </select>

        <label>Batch</label>
        <select name="rows[${i}][batch]">
            <option value="">Select</option>
            <option value="8to1">8 to 1</option>
            <option value="10to4">10 to 4</option>
        </select>

        <label>Degree</label>
        <select class="deg" name="rows[${i}][teacher_degree]">
            <option value="">Select</option>
            <option value="UG">UG</option>
            <option value="PG">PG</option>
        </select>

        <label>Department</label>
        <select class="dept" name="rows[${i}][teacher_department]">
            <option value="">Select Degree</option>
        </select>

        <label>Subject Faculty</label>
        <select class="fac" name="rows[${i}][teacher_id]">
            <option value="">Select Faculty</option>
        </select>
    `;

    const deg  = div.querySelector(".deg");
    const dept = div.querySelector(".dept");
    const fac  = div.querySelector(".fac");

    deg.onchange = () => {
        dept.innerHTML = '<option value="">Select Department</option>';
        fac.innerHTML  = '<option value="">Select Faculty</option>';

        if (departmentsByDegree[deg.value] &&
            departmentsByDegree[deg.value][tutorDeptType]) {

            departmentsByDegree[deg.value][tutorDeptType].forEach(d => {
                dept.innerHTML += `<option value="${d}">${d}</option>`;
            });
        }
    };

    dept.onchange = () => {
        fac.innerHTML = '<option value="">Select Faculty</option>';
        if (facultyByDept[dept.value]) {
            facultyByDept[dept.value].forEach(f => {
                fac.innerHTML += `<option value="${f.id}">${f.name} (${f.id})</option>`;
            });
        }
    };

    return div;
}

document.getElementById("rows").appendChild(createRow());
document.getElementById("addBtn").onclick = () => {
    document.getElementById("rows").appendChild(createRow());
};
</script>

</body>
</html>
