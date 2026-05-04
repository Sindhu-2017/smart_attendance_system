<?php
include '../../config.php';
include '../../excel_import.php';

$message = "";
$errors  = [];

/* ---------- Manual Add ---------- */
if (isset($_POST['add'])) {

    $degree   = $_POST['degree'];
    $name     = trim($_POST['name']);
    $deptcode = strtoupper(trim($_POST['deptcode']));
    $type     = $_POST['type'];

    if (
        !in_array($degree, ['UG','PG']) ||
        $name === "" ||
        $deptcode === "" ||
        !preg_match('/^[A-Z]{2,5}$/', $deptcode) ||
        !in_array($type, ['Aided','Unaided'])
    ) {
        $message = "❌ Invalid department details!";
    } else {

        $stmt = $conn->prepare("
            INSERT INTO departments (Degree, DeptName, DeptCode, DeptType)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param("ssss", $degree, $name, $deptcode, $type);

        try {
            $stmt->execute();
            $message = "Department Added Successfully!";
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $message = "❌ Department Code already exists for this Degree!";
            } else {
                $message = "❌ Error adding department!";
            }
        }
    }
}

/* ---------- Excel Upload ---------- */
if (isset($_POST['upload'])) {

    $rows  = importExcel($_FILES['excel']['tmp_name']);
    $first = true;
    $rowNo = 1;

    foreach ($rows as $r) {

        if ($first) { $first = false; continue; }
        $rowNo++;

        // A = Degree | B = DeptName | C = DeptCode | D = DeptType
        $degree   = trim($r[0] ?? '');
        $name     = trim($r[1] ?? '');
        $deptcode = strtoupper(trim($r[2] ?? ''));
        $type     = trim($r[3] ?? '');

        if (
            !in_array($degree, ['UG','PG']) ||
            $name === "" ||
            $deptcode === "" ||
            !preg_match('/^[A-Z]{2,5}$/', $deptcode) ||
            !in_array($type, ['Aided','Unaided'])
        ) {
            $errors[] = "Row $rowNo : Invalid data";
            continue;
        }

        $stmt = $conn->prepare("
            INSERT INTO departments (Degree, DeptName, DeptCode, DeptType)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param("ssss", $degree, $name, $deptcode, $type);

        try {
            $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            $errors[] = "Row $rowNo : Duplicate DeptCode for this Degree";
        }
    }

    $message = empty($errors)
        ? "Departments Uploaded Successfully!"
        : "Upload completed with some errors.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Departments</title>

<style>
body, html {
    margin: 0; padding: 0;
    height: 100%; width: 100%;
    font-family: "Poppins", sans-serif;
    overflow: hidden;
}

.background {
    position: absolute;
    width: 100%; height: 100%;
    background: url("../../images/clg.jpg") no-repeat center/cover;
    filter: brightness(60%);
    z-index: -2;
}

.overlay {
    position: absolute;
    width: 100%; height: 100%;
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

.glass-box {
    position: absolute;
    top: 50%; left: 50%;
    transform: translate(-50%, -50%);
    width: 450px;
    padding: 35px;
    background: rgba(255,255,255,0.15);
    border-radius: 18px;
    backdrop-filter: blur(12px);
    color: white;
    box-shadow: 0 0 25px rgba(0,0,0,0.35);
}

h2 {
    text-align: center;
    margin-bottom: 20px;
    font-size: 28px;
}

/* === UNIFORM FORM CONTROLS === */
input,
select,
button {
    width: 100%;
    height: 50px;                 /* SAME HEIGHT */
    padding: 0 16px;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 500;
    margin: 10px 0;
    border: none;
    outline: none;
    box-sizing: border-box;
    display: block;
}

/* Input & Select */
input,
select {
    background: rgba(255,255,255,0.9);
    color: #333;
}

/* Select arrow fix (important) */
select {
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    background-image:
        linear-gradient(45deg, transparent 50%, #555 50%),
        linear-gradient(135deg, #555 50%, transparent 50%);
    background-position:
        calc(100% - 20px) calc(50% - 4px),
        calc(100% - 14px) calc(50% - 4px);
    background-size: 6px 6px;
    background-repeat: no-repeat;
}

/* Buttons */
button {
    background: white;
    color: #2a5298;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s ease;
}

button:hover {
    background: #2a5298;
    color: white;
    transform: scale(1.03);
}

/* File input wrapper fix */
input[type="file"] {
    padding: 10px;
    height: 50px;
}


.success {
    background: rgba(0,255,0,0.25);
    padding: 10px;
    border-radius: 8px;
    text-align: center;
    margin-bottom: 15px;
}

.back {
    display: block;
    text-align: center;
    margin-top: 12px;
    color: white;
    text-decoration: underline;
}
</style>
</head>

<body>

<div class="background"></div>
<div class="overlay"></div>

<div class="glass-box">
<h2>Manage Departments</h2>

<?php if ($message != "") echo "<div class='success'>$message</div>"; ?>

<?php
if (!empty($errors)) {
    echo "<div class='success' style='background:rgba(255,0,0,0.3)'>";
    foreach ($errors as $e) echo $e."<br>";
    echo "</div>";
}
?>

<form method="POST">

<select name="degree" required>
    <option value="">-- Select Degree --</option>
    <option value="UG">UG</option>
    <option value="PG">PG</option>
</select>

<input type="text" name="name" placeholder="Department Name" required>

<input type="text"
       name="deptcode"
       placeholder="Department Code (e.g. CS, CT)"
       maxlength="5"
       required>

<select name="type" required>
    <option value="">-- Select Department Type --</option>
    <option value="Aided">Aided</option>
    <option value="Unaided">Unaided</option>
</select>

<button name="add">Add Department</button>
</form>

<br><hr><br>

<a href="download_department_template.php"
style="display:block;text-align:center;background:white;
padding:12px;border-radius:8px;color:#2a5298;
font-weight:bold;margin-bottom:15px;text-decoration:none;">
⬇ Download Excel Template
</a>

<form method="POST" enctype="multipart/form-data">
<input type="file" name="excel" required>
<button name="upload">Upload Excel</button>
</form>

<a href="../../admin_dashboard.php" class="back">Back to Dashboard</a>
</div>

<!-- ✅ AUTO-UPPERCASE SCRIPT -->
<script>
document.querySelector('input[name="deptcode"]').addEventListener('input', function () {
    this.value = this.value.toUpperCase().replace(/[^A-Z]/g, '');
});
</script>

</body>
</html>
