<?php
session_start();
require_once "../../config.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../../admin_login.php");
    exit();
}

$id = (int)($_GET['id'] ?? 0);

$res = $conn->query("SELECT * FROM departments WHERE DeptID=$id");
if ($res->num_rows == 0) {
    exit("Department not found");
}

$dept = $res->fetch_assoc();
$message = "";

if (isset($_POST['update'])) {

    $degree = $_POST['degree'];
    $name   = trim($_POST['name']);
    $type   = $_POST['type'];

    if (
        !in_array($degree, ['UG','PG']) ||
        !in_array($type, ['Aided','Unaided']) ||
        $name == ""
    ) {
        $message = "❌ Invalid input";
    } else {

        $degree = $conn->real_escape_string($degree);
        $name   = $conn->real_escape_string($name);
        $type   = $conn->real_escape_string($type);

        $check = $conn->query("
            SELECT 1 FROM departments
            WHERE Degree='$degree'
              AND DeptName='$name'
              AND DeptType='$type'
              AND DeptID != $id
        ");

        if ($check->num_rows > 0) {
            $message = "❌ Department already exists!";
        } else {
            $conn->query("
                UPDATE departments
                SET Degree='$degree', DeptName='$name', DeptType='$type'
                WHERE DeptID=$id
            ");
            header("Location: view_departments.php");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Department</title>

<style>
/* ===== SAME UI AS VIEW FACULTY ===== */
body,html{margin:0;height:100%;font-family:"Poppins",sans-serif}

.background{position:fixed;inset:0;background:url("../../images/clg.jpg") center/cover no-repeat;filter:brightness(55%);z-index:-2}
.overlay{position:fixed;inset:0;background:linear-gradient(-45deg,rgba(30,60,114,.4),rgba(42,82,152,.4),rgba(106,17,203,.4),rgba(37,117,252,.4));background-size:400% 400%;animation:gradient 14s ease infinite;z-index:-1}
@keyframes gradient{0%{background-position:0% 50%}50%{background-position:100% 50%}100%{background-position:0% 50%}}

/* SIDEBAR */
.sidebar{position:fixed;width:270px;height:100%;background:rgba(255,255,255,.14);backdrop-filter:blur(12px);box-shadow:2px 0 20px rgba(0,0,0,.4);padding-top:30px}
.sidebar h2{text-align:center;color:white}
.sidebar a{display:block;padding:12px 20px;margin:12px 20px;background:rgba(255,255,255,.25);border-radius:10px;color:white;text-decoration:none}
.sidebar a:hover{background:#2a5298}

/* CONTENT */
.content{margin-left:300px;padding:40px;color:white}

.form-box{
    max-width:420px;
    background:rgba(255,255,255,.15);
    backdrop-filter:blur(10px);
    padding:25px;
    border-radius:12px;
}

/* ===== UNIFORM FORM CONTROLS ===== */
input,
select,
button {
    width: 100%;
    height: 48px;                 /* SAME HEIGHT FOR ALL */
    padding: 0 16px;
    margin: 12px 0;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 500;
    border: none;
    outline: none;
    box-sizing: border-box;
    display: block;
}

/* Input & Select background */
input,
select {
    background: rgba(255,255,255,0.9);
    color: #333;
}

/* Fix select arrow + height issue */
select {
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    background-image:
        linear-gradient(45deg, transparent 50%, #555 50%),
        linear-gradient(135deg, #555 50%, transparent 50%);
    background-position:
        calc(100% - 20px) 50%,
        calc(100% - 14px) 50%;
    background-size: 6px 6px;
    background-repeat: no-repeat;
}

/* Button styling */
button {
    background: #ffffff;
    color: #000;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s ease;
}

button:hover {
    background: #2a5298;
    color: #fff;
    transform: scale(1.03);
}




.msg{
    background:rgba(255,0,0,.25);
    padding:10px;
    border-radius:8px;
    margin-bottom:10px;
}
</style>
</head>

<body>

<div class="background"></div>
<div class="overlay"></div>

<!-- SIDEBAR -->
<div class="sidebar">
    <h2>Admin Panel</h2>
    <a href="../students/add_student.php">Add Student</a>
    <a href="../faculty/faculty_excel.php">Add Faculty</a>
    <a href="../classrooms/classroom_excel.php">Add Classroom</a>
    <a href="../attendance_reports.php">Attendance Reports</a>
    <a href="../view_students_department.php">View Students</a>
    <a href="../view_faculty_department.php">View Faculty</a>
    <a href="view_departments.php">View Departments</a>
    <a href="../admin/academic_management.php">Manage Academic Calendar</a>
    <br><br>
    <a href="../../index.html">Logout</a>
</div>

<!-- CONTENT -->
<div class="content">

<h1>Edit Department</h1>

<div class="form-box">

<?php if ($message) echo "<div class='msg'>$message</div>"; ?>

<form method="POST">

<select name="degree" required>
    <option value="UG" <?= $dept['Degree']=='UG'?'selected':'' ?>>UG</option>
    <option value="PG" <?= $dept['Degree']=='PG'?'selected':'' ?>>PG</option>
</select>

<input type="text" name="name" value="<?= htmlspecialchars($dept['DeptName']) ?>" required>

<select name="type" required>
    <option value="Aided" <?= $dept['DeptType']=='Aided'?'selected':'' ?>>Aided</option>
    <option value="Unaided" <?= $dept['DeptType']=='Unaided'?'selected':'' ?>>Unaided</option>
</select>

<button name="update">Update</button>

</form>

</div>

<br>
<a href="view_departments.php" style="color:#9cf;">← Back</a>

</div>

</body>
</html>
