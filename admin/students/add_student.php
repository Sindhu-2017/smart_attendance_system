<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include '../../config.php';
include '../../excel_import.php';

$message = "";
$errors  = [];

/* ================= REG NO GENERATOR ================= */
function generateRegNo($conn, $joiningYear, $degree, $deptCode) {
    $yy = substr($joiningYear, -2);
    $degCode = ($degree === 'UG') ? '1' : '2';
    $prefix = $yy . $degCode . $deptCode . '0';

    $q = $conn->prepare("
        SELECT RegNo FROM students
        WHERE RegNo LIKE CONCAT(?, '%')
        ORDER BY RegNo DESC LIMIT 1
    ");
    $q->bind_param("s", $prefix);
    $q->execute();
    $res = $q->get_result()->fetch_assoc();
    $q->close();

    $next = $res
        ? str_pad((int)substr($res['RegNo'], -2) + 1, 2, '0', STR_PAD_LEFT)
        : "01";

    return $prefix . $next;
}

/* ================= MANUAL ADD ================= */
if (isset($_POST['add'])) {

    $name   = trim($_POST['name']);
    $degree = $_POST['degree'];
    $type   = $_POST['type'];              // DeptType
    $deptID = (int)$_POST['department'];
    $year   = (int)$_POST['year'];
    $join   = (int)$_POST['joining_year'];

    $d = $conn->query("
        SELECT DeptName, DeptCode 
        FROM departments 
        WHERE DeptID=$deptID
    ")->fetch_assoc();

    if (!$d) {
        $message = "❌ Department not found!";
    } else {

        $regno = generateRegNo($conn, $join, $degree, $d['DeptCode']);
        $photo = "";

        if (!empty($_FILES['photo']['name'])) {
            $photo = $regno . ".jpg";
            move_uploaded_file(
                $_FILES['photo']['tmp_name'],
                __DIR__ . "/../../uploads/photos/" . $photo
            );
        }

        $stmt = $conn->prepare("
            INSERT INTO students
            (RegNo, JoiningYear, Name, Degree, DeptType, Department, Year, Photo)
            VALUES (?,?,?,?,?,?,?,?)
        ");
        $stmt->bind_param(
            "sissssis",
            $regno,
            $join,
            $name,
            $degree,
            $type,
            $d['DeptName'],
            $year,
            $photo
        );
        $stmt->execute();
        $stmt->close();

        $message = "✅ Student Added Successfully (Reg No: $regno)";
    }
}

/* ================= EXCEL UPLOAD =================
Excel Columns:
A JoiningYear | B Name | C Degree | D DeptType | E Department | F Year | G Photo
------------------------------------------------- */
if (isset($_POST['upload'])) {

    $rows  = importExcel($_FILES['excel']['tmp_name']);
    $first = true;
    $rowNo = 1;

    foreach ($rows as $r) {

        if ($first) { $first = false; continue; }
        $rowNo++;

        $joiningYear = (int)($r[0] ?? 0);
        $name        = trim($r[1] ?? '');
        $degree      = trim($r[2] ?? '');
        $type        = trim($r[3] ?? '');          // DeptType
        $deptName    = trim($r[4] ?? '');
        $year        = (int)($r[5] ?? 0);
        $photo       = trim($r[6] ?? '');

        if (
            $joiningYear == 0 ||
            $name == '' ||
            !in_array($degree, ['UG','PG']) ||
            !in_array($type, ['Aided','Unaided']) ||
            $deptName == '' ||
            $year == 0
        ) {
            $errors[] = "Row $rowNo : Invalid data";
            continue;
        }

        $stmt = $conn->prepare("
            SELECT DeptName, DeptCode
            FROM departments
            WHERE Degree=? AND DeptType=? AND DeptName=?
        ");
        $stmt->bind_param("sss", $degree, $type, $deptName);
        $stmt->execute();
        $d = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$d) {
            $errors[] = "Row $rowNo : Department not found ($deptName)";
            continue;
        }

        $regno = generateRegNo($conn, $joiningYear, $degree, $d['DeptCode']);

        $stmt = $conn->prepare("
            INSERT INTO students
            (RegNo, JoiningYear, Name, Degree, DeptType, Department, Year, Photo)
            VALUES (?,?,?,?,?,?,?,?)
        ");
        $stmt->bind_param(
            "sissssis",
            $regno,
            $joiningYear,
            $name,
            $degree,
            $type,
            $d['DeptName'],
            $year,
            $photo
        );
        $stmt->execute();
        $stmt->close();
    }

    $message = empty($errors)
        ? "✅ Excel upload successful!"
        : "⚠ Upload completed with some errors";
}

/* ================= AJAX FETCH ================= */
if (isset($_GET['fetch'])) {
    $degree = $_GET['degree'];
    $type   = $_GET['type'];

    $out = [];
    $q = $conn->query("
        SELECT DeptID, DeptName
        FROM departments
        WHERE Degree='$degree' AND DeptType='$type'
        ORDER BY DeptName
    ");
    while ($r = $q->fetch_assoc()) $out[] = $r;

    echo json_encode($out);
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Add Student</title>

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap');

html {
    scroll-behavior: smooth;
}

body {
    margin: 0;
    font-family: 'Inter', sans-serif;
    background: #000;
}

/* Background */
.background {
    position: fixed;
    inset: 0;
    background: url("../../images/clg.jpg") no-repeat center/cover;
    filter: brightness(70%) blur(1px);
    z-index: -2;
}

.overlay {
    position: fixed;
    inset: 0;
    background: linear-gradient(
        to right,
        rgba(60,72,107,0.85),
        rgba(60,72,107,0.55)
    );
    z-index: -1;
}

/* Glass Card */
.glass {
    width: 520px;
    margin: 40px auto;
    padding: 30px;
    background: rgba(255,255,255,0.20);
    backdrop-filter: blur(14px);
    border-radius: 16px;
    box-shadow: 0 20px 50px rgba(0,0,0,0.25);
    color: #fff;
}

/* Titles */
h2 {
    text-align: center;
    margin-bottom: 5px;
}

.subtitle {
    text-align: center;
    font-size: 15px;
    font-weight: 600;
    margin: 12px 0 18px;
    opacity: 0.9;
}

/* ================= UNIFORM FORM ELEMENTS ================= */
input,
select,
button,
.action-btn {
    width: 100%;
    height: 48px;                 /* SAME HEIGHT FOR ALL */
    padding: 0 16px;
    border-radius: 12px;
    border: none;
    font-size: 15px;              /* SAME FONT SIZE */
    font-weight: 500;
    box-sizing: border-box;
}

/* Text inputs & selects */
input:not([type="file"]),
select {
    background: rgba(255,255,255,0.95);
}

/* File input – forced to match others */
input[type="file"] {
    padding: 10px 16px;
    background: rgba(255,255,255,0.95);
    cursor: pointer;
}

/* ================= BUTTONS ================= */
button,
.action-btn {
    background: #ffffff;
    color: #2a5298;
    font-size: 15px;              /* SAME AS INPUTS */
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;          /* PERFECT VERTICAL CENTER */
    justify-content: center;
    text-align: center;
    text-decoration: none;
    margin: 12px 0;
    transition: all 0.25s ease;
}

button:hover,
.action-btn:hover {
    background: #2a5298;
    color: #ffffff;
}

/* ================= GREEN UPLOAD BUTTON ================= */
.btn-green {
    background: #2ecc71 !important;
    color: #ffffff !important;
}

.btn-green:hover {
    background: #27ae60 !important;
}

/* ================= SPACING CLEANUP ================= */
form input,
form select {
    margin: 10px 0;
}
/* ================= TOAST POPUP ================= */
.toast {
    position: fixed;
    top: 30px;
    left: 50%;
    transform: translateX(-50%);
    min-width: 320px;
    max-width: 520px;
    padding: 14px 20px;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 600;
    color: #ffffff;
    text-align: center;
    box-shadow: 0 10px 30px rgba(0,0,0,0.25);
    z-index: 9999;
    opacity: 0;
    animation: toastFade 3.5s ease forwards;
}

.toast.success {
    background: linear-gradient(135deg, #2ecc71, #27ae60);
}

.toast.error {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
}

@keyframes toastFade {
    0%   { opacity: 0; transform: translate(-50%, -20px); }
    10%  { opacity: 1; transform: translate(-50%, 0); }
    85%  { opacity: 1; }
    100% { opacity: 0; transform: translate(-50%, -20px); }
}


</style>
</head>

<body>
<?php if ($message): ?>
<div class="toast success">
    <?= htmlspecialchars($message) ?>
</div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
<div class="toast error">
    <?= implode("<br>", array_map('htmlspecialchars', $errors)) ?>
</div>
<?php endif; ?>

<div class="background"></div>
<div class="overlay"></div>

<div class="glass">
<h2>Manage Students</h2>
<div class="subtitle">Add Student</div>



<form method="POST" enctype="multipart/form-data">

<input type="text" placeholder="Register Number (Auto Generated)" readonly>

<input name="name" placeholder="Student Name" required>

<select name="joining_year" required>
<option value="">Joining Year</option>
<?php for($y=date('Y');$y>=2018;$y--) echo "<option>$y</option>"; ?>
</select>

<select name="degree" id="degree" required>
<option value="">Select Degree</option>
<option>UG</option><option>PG</option>
</select>

<select name="type" id="type" required>
<option value="">Select Dept Type</option>
<option>Aided</option><option>Unaided</option>
</select>

<select name="department" id="department" required>
<option value="">Select Department</option>
</select>

<select name="year" required>
<option value="">Study Year</option>
<option>1</option><option>2</option><option>3</option>
</select>

<input type="file" name="photo">

<button name="add">Add Student</button>
</form>

<hr>
<div class="subtitle">Excel Upload</div>

<a href="download_student_template.php" class="action-btn">
⬇ Download Excel Template
</a>

<form method="POST" enctype="multipart/form-data">
<input type="file" name="excel" required>
<button name="upload" class="btn-green">Upload Excel</button>

</form>

<a href="../../admin_dashboard.php" class="action-btn">
← Back to Dashboard
</a>

</div>

<script>
const d=document.getElementById("degree"),
      t=document.getElementById("type"),
      dp=document.getElementById("department");

function loadDept(){
 if(!d.value||!t.value)return;
 fetch(`add_student.php?fetch=1&degree=${d.value}&type=${t.value}`)
 .then(r=>r.json()).then(j=>{
   dp.innerHTML='<option value="">Select Department</option>';
   j.forEach(x=>dp.innerHTML+=`<option value="${x.DeptID}">${x.DeptName}</option>`);
 });
}
d.onchange=t.onchange=loadDept;
</script>

</body>
</html>
