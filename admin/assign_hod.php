<?php
session_start();
require_once "../config.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin_login.php");
    exit();
}

$message = "";

/* ================= FETCH DEPARTMENTS (TYPE + DEGREE) ================= */
$departments = [];
$res = $conn->query("
    SELECT DeptName, DeptType, Degree
    FROM departments
    ORDER BY DeptName
");
while ($r = $res->fetch_assoc()) {
    $departments[$r['DeptType']][$r['Degree']][] = $r['DeptName'];
}

/* ================= FETCH FACULTY ================= */
$facultyMap = [];
$res = $conn->query("
    SELECT FacultyID, Name, Department, DeptType
    FROM faculty
    ORDER BY Name
");
while ($r = $res->fetch_assoc()) {
    $facultyMap[$r['DeptType']][$r['Department']][] = $r;
}

/* ================= ASSIGN HoD ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $deptType   = $_POST['dept_type'] ?? '';
    $degree     = $_POST['degree'] ?? '';
    $department = $_POST['department'] ?? '';
    $faculty_id = $_POST['faculty_id'] ?? '';

    if (!$deptType || !$degree || !$department || !$faculty_id) {
        $message = "Please select all fields";
    } else {

        $conn->begin_transaction();

        try {
            // Disable previous HoD
            $stmt = $conn->prepare("
                UPDATE department_heads
                SET is_active = 0, to_date = CURDATE()
                WHERE department = ? AND is_active = 1
            ");
            $stmt->bind_param("s", $department);
            $stmt->execute();

            // Assign new HoD
            $stmt = $conn->prepare("
                INSERT INTO department_heads
                (department, faculty_id, from_date, is_active)
                VALUES (?, ?, CURDATE(), 1)
            ");
            $stmt->bind_param("ss", $department, $faculty_id);
            $stmt->execute();

            $conn->commit();
            $message = "HoD assigned successfully";

        } catch (Exception $e) {
            $conn->rollback();
            $message = "Failed to assign HoD";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Assign HoD</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

<style>
body,html{margin:0;height:100%;font-family:Inter,sans-serif;}
.background{position:fixed;inset:0;background:url("../images/clg.jpg") center/cover no-repeat;filter:brightness(60%);z-index:-2}
.overlay{position:fixed;inset:0;background:linear-gradient(-45deg,rgba(30,60,114,.4),rgba(42,82,152,.4),rgba(106,17,203,.4),rgba(37,117,252,.4));z-index:-1}
.glass-box{
    position:absolute;top:50%;left:50%;
    transform:translate(-50%,-50%);
    width:540px;padding:35px;
    background:rgba(255,255,255,.15);
    border-radius:18px;
    backdrop-filter:blur(12px);
    color:white;
}
select,button{
    width:100%;height:48px;
    padding:0 16px;
    border-radius:12px;
    border:none;
    font-size:15px;
    margin:10px 0;
}
select{background:rgba(255,255,255,.9)}
button{background:white;color:#2a5298;font-weight:600;cursor:pointer}
button:hover{background:#2a5298;color:white}
.msg{text-align:center;padding:10px;border-radius:8px;margin-bottom:10px;background:rgba(0,255,0,.25)}
.back{text-align:center;margin-top:12px;display:block;color:white;text-decoration:underline}
</style>
</head>

<body>

<div class="background"></div>
<div class="overlay"></div>

<div class="glass-box">
<h2>Assign Head of Department</h2>

<?php if($message): ?>
<div class="msg"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<form method="POST">

<!-- Dept Type -->
<select name="dept_type" id="deptType" required>
    <option value="">Select Department Type</option>
    <option value="Aided">Aided</option>
    <option value="Unaided">Unaided</option>
</select>

<!-- Degree -->
<select name="degree" id="degree" required>
    <option value="">Select Degree</option>
    <option value="UG">UG</option>
    <option value="PG">PG</option>
</select>

<!-- Department -->
<select name="department" id="dept" required>
    <option value="">Select Department</option>
</select>

<!-- Faculty -->
<select name="faculty_id" id="faculty" required>
    <option value="">Select Faculty</option>
</select>

<button type="submit">Assign HoD</button>
</form>

<a href="../admin_dashboard.php" class="back">Back to Dashboard</a>
</div>

<script>
const departments = <?= json_encode($departments) ?>;
const facultyMap  = <?= json_encode($facultyMap) ?>;

const deptTypeSel = document.getElementById("deptType");
const degreeSel   = document.getElementById("degree");
const deptSel     = document.getElementById("dept");
const facSel      = document.getElementById("faculty");

function resetBelow(level){
    if(level <= 1) degreeSel.selectedIndex = 0;
    if(level <= 2) deptSel.innerHTML = '<option value="">Select Department</option>';
    if(level <= 3) facSel.innerHTML  = '<option value="">Select Faculty</option>';
}

deptTypeSel.onchange = () => resetBelow(1);

degreeSel.onchange = () => {
    resetBelow(2);
    const t = deptTypeSel.value;
    const d = degreeSel.value;

    if (departments[t] && departments[t][d]) {
        departments[t][d].forEach(dep => {
            deptSel.innerHTML += `<option value="${dep}">${dep}</option>`;
        });
    }
};

deptSel.onchange = () => {
    resetBelow(3);
    const t = deptTypeSel.value;
    const dep = deptSel.value;

    if (facultyMap[t] && facultyMap[t][dep]) {
        facultyMap[t][dep].forEach(f => {
            facSel.innerHTML += `<option value="${f.FacultyID}">
                ${f.Name} (${f.FacultyID})
            </option>`;
        });
    }
};
</script>

</body>
</html>
