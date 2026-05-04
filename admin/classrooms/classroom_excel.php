<?php
include '../../config.php';
include '../../excel_import.php';

$message = "";

/* ================= EXCEL UPLOAD (UNCHANGED) ================= */
if (isset($_POST['upload'])) {

    $rows = importExcel($_FILES['excel']['tmp_name']);
    $first = true;

    foreach ($rows as $r) {
        if ($first) { $first = false; continue; }

        $room = $conn->real_escape_string($r[0]);
        $deg  = $conn->real_escape_string($r[1]);
        $dept = $conn->real_escape_string($r[2]);
        $year = intval($r[3]);
        $lat  = floatval($r[4]);
        $lon  = floatval($r[5]);

        $conn->query("
           $type = $conn->real_escape_string($r[2]);

INSERT INTO classrooms (RoomNo, Degree, DeptType, Department, Year, Latitude, Longitude)
VALUES ('$room','$deg','$type','$dept',$year,$lat,$lon)

        ");
    }

    $message = "Classrooms Uploaded Successfully!";
}

/* ================= MANUAL ADD (UNCHANGED) ================= */
if (isset($_POST['add_manual'])) {

    $room   = $_POST['room'];
    $degree = $_POST['degree'];
    $type   = $_POST['type'];
    $deptID = (int)$_POST['department'];
    $year   = (int)$_POST['year'];
    $lat    = floatval($_POST['latitude']);
    $lon    = floatval($_POST['longitude']);

    $d = $conn->query("
        SELECT DeptName FROM departments WHERE DeptID=$deptID
    ")->fetch_assoc();

    if ($d) {
        $conn->query("
            INSERT INTO classrooms (RoomNo, Degree, DeptType, Department, Year, Latitude, Longitude)
VALUES ('$room','$degree','$type','".$d['DeptName']."',$year,$lat,$lon)

        ");
        $message = "Classroom Added Successfully!";
    } else {
        $message = "Department not found!";
    }
}

/* ================= AJAX FETCH (UNCHANGED) ================= */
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
<title>Manage Classrooms</title>

<!-- SAME FONT AS add_student.php -->
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

<style>
/* ===== NO BACKGROUND / UI CHANGE ===== */
body, html {
    margin: 0;
    height: 100%;
    font-family: 'Inter', sans-serif;
}

/* ORIGINAL BACKGROUND (UNCHANGED) */
.background {
    position: fixed;
    inset: 0;
    background: url("../../images/clg.jpg") center/cover no-repeat;
    filter: brightness(60%);
    z-index: -2;
}
.overlay {
    position: fixed;
    inset: 0;
    background: linear-gradient(-45deg,
        rgba(30,60,114,0.4),
        rgba(42,82,152,0.4),
        rgba(106,17,203,0.4),
        rgba(37,117,252,0.4)
    );
    background-size: 400% 400%;
    animation: gradientBG 12s ease infinite;
    z-index: -1;
}
@keyframes gradientBG {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

/* GLASS BOX (UNCHANGED LOOK, ONLY SCROLL FIX) */
.glass-box {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 600px;
    padding: 35px;
    background: rgba(255,255,255,0.15);
    border-radius: 18px;
    backdrop-filter: blur(12px);
    color: white;

    max-height: calc(100vh - 80px); /* SCROLL FIX */
    overflow-y: auto;
}

/* HEADINGS */
h2 {
    text-align: center;
    font-weight: 600;
    margin-bottom: 20px;
}

/* ===== SAME CONTROL SIZE AS add_student.php ===== */
input,
select,
button {
    width: 100%;
    height: 48px;              /* SAME HEIGHT */
    padding: 0 16px;
    margin: 10px 0;
    border-radius: 12px;
    border: none;
    font-size: 15px;           /* SAME FONT SIZE */
    font-weight: 500;
    box-sizing: border-box;
}

input, select {
    background: rgba(255,255,255,0.9);
}

button {
    background: white;
    color: #2a5298;
    font-weight: 600;
    cursor: pointer;
}
button:hover {
    background: #2a5298;
    color: white;
}

/* MESSAGE */
.success {
    background: rgba(0,255,0,0.25);
    padding: 10px;
    border-radius: 8px;
    text-align: center;
    margin-bottom: 12px;
}

hr {
    border: 0;
    height: 1px;
    background: rgba(255,255,255,0.4);
    margin: 20px 0;
}

.back {
    text-align: center;
    margin-top: 12px;
    display: block;
    color: white;
    text-decoration: underline;
}
</style>
</head>

<body>

<div class="background"></div>
<div class="overlay"></div>

<div class="glass-box">

<h2>Manage Classrooms</h2>

<?php if ($message) echo "<div class='success'>$message</div>"; ?>

<form method="POST">

    <input type="text" name="room" placeholder="Room Number" required>

    <select name="degree" id="degree" required>
        <option value="">Select Degree</option>
        <option>UG</option>
        <option>PG</option>
    </select>

    <select name="type" id="type" required>
        <option value="">Select Dept Type</option>
        <option>Aided</option>
        <option>Unaided</option>
    </select>

    <select name="department" id="department" required>
        <option value="">Select Department</option>
    </select>

    <select name="year" required>
        <option value="">Select Year</option>
        <option>1</option>
        <option>2</option>
        <option>3</option>
    </select>

    <input type="number" step="any" name="latitude" placeholder="Latitude" required>
    <input type="number" step="any" name="longitude" placeholder="Longitude" required>

    <button name="add_manual">Add Classroom</button>
</form>

<hr>

<a href="download_classroom_template.php"
   style="display:block;text-align:center;background:white;padding:12px;
          border-radius:12px;color:#2a5298;font-weight:600;text-decoration:none;">
⬇ Download Classroom Excel Template
</a>

<form method="POST" enctype="multipart/form-data">
    <input type="file" name="excel" required>
    <button name="upload">Upload Excel</button>
</form>

<a href="../../admin_dashboard.php" class="back">Back to Dashboard</a>

</div>

<script>
const d = document.getElementById("degree"),
      t = document.getElementById("type"),
      dp = document.getElementById("department");

function loadDept() {
    if (!d.value || !t.value) return;

    fetch(`classroom_excel.php?fetch=1&degree=${d.value}&type=${t.value}`)
        .then(r => r.json())
        .then(j => {
            dp.innerHTML = '<option value="">Select Department</option>';
            j.forEach(x => {
                dp.innerHTML += `<option value="${x.DeptID}">${x.DeptName}</option>`;
            });
        });
}

d.onchange = t.onchange = loadDept;
</script>

</body>
</html>
