<?php
session_start();
include '../../config.php';
include '../../excel_import.php';

/* ================= PHPMailer ================= */
require_once __DIR__ . '/../../vendor/phpmailer/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../../vendor/phpmailer/phpmailer/src/SMTP.php';
require_once __DIR__ . '/../../vendor/phpmailer/phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message = "";

/* ================= FACULTY ID GENERATOR =================
   FORMAT:
   A/TS/001  (Aided)
   UA/TS/001 (Unaided)
--------------------------------------------------------- */
function generateFacultyID($conn, $deptType)
{
    $prefix = ($deptType === 'Aided') ? 'A/TS/' : 'UA/TS/';

    $q = $conn->query("
        SELECT FacultyID
        FROM faculty
        WHERE FacultyID LIKE '{$prefix}%'
        ORDER BY FacultyID DESC
        LIMIT 1
    ");

    $num = ($q && $q->num_rows > 0)
        ? intval(substr($q->fetch_assoc()['FacultyID'], -3)) + 1
        : 1;

    return $prefix . str_pad($num, 3, '0', STR_PAD_LEFT);
}

/* ================= SEND MAIL ================= */
function sendFacultyMail($email, $fid)
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'sindhujas388@gmail.com';
        $mail->Password   = 'fwfmajsugypxomoa';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('sindhujas388@gmail.com', 'KASC');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'Faculty Login Credentials';
        $mail->Body = "
            <h3>Faculty Login</h3>
            <p><b>Faculty ID:</b> {$fid}</p>
            <p><b>Password:</b> kasc123</p>
        ";
        $mail->send();
    } catch (Exception $e) {
        // intentionally silent
    }
}

/* ================= MANUAL ADD ================= */
if (isset($_POST['add'])) {

    $name   = trim($_POST['name']);
    $email  = trim($_POST['email']);
    $degree = trim($_POST['degree']);
    $type   = trim($_POST['type']);
    $deptID = (int)$_POST['department'];
    $phone  = trim($_POST['phone']);
    $role   = trim($_POST['role']);

    $role = preg_replace('/\s+/', ' ', $role);

    if (!in_array($role, ['Tutor', 'Department Staff'])) {
        $message = "Invalid role selected";
        goto END;
    }

    $deptQ = $conn->prepare("SELECT DeptName FROM departments WHERE DeptID=?");
    $deptQ->bind_param("i", $deptID);
    $deptQ->execute();
    $dept = $deptQ->get_result()->fetch_assoc();
    $deptQ->close();

    if (!$dept) {
        $message = "Department not found";
        goto END;
    }

    $facultyID = generateFacultyID($conn, $type);

    $conn->begin_transaction();

    try {

        /* INSERT FACULTY */
        $stmt = $conn->prepare("
            INSERT INTO faculty
            (FacultyID, Name, Email, Degree, DeptType, Department, Phone, Role)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "ssssssss",
            $facultyID,
            $name,
            $email,
            $degree,
            $type,
            $dept['DeptName'],
            $phone,
            $role
        );
        $stmt->execute();
        $stmt->close();

        /* TUTOR ASSIGNMENT */
        if ($role === 'Tutor') {

            $year     = (int)$_POST['t_year'];
            $priority = (int)$_POST['t_priority'];

            if (!in_array($priority, [1, 2])) {
                throw new Exception("Invalid tutor priority");
            }

            $chk = $conn->prepare("
                SELECT COUNT(*) cnt
                FROM class_tutors
                WHERE degree=? AND department=? AND year=? AND tutor_priority=?
            ");
            $chk->bind_param("ssii", $degree, $dept['DeptName'], $year, $priority);
            $chk->execute();
            $exists = $chk->get_result()->fetch_assoc()['cnt'];
            $chk->close();

            if ($exists > 0) {
                throw new Exception("Tutor priority already assigned");
            }

            $ins = $conn->prepare("
                INSERT INTO class_tutors
                (degree, department, year, faculty_id, tutor_priority)
                VALUES (?, ?, ?, ?, ?)
            ");
            $ins->bind_param(
                "ssisi",
                $degree,
                $dept['DeptName'],
                $year,
                $facultyID,
                $priority
            );
            $ins->execute();
            $ins->close();
        }

        $conn->commit();
        sendFacultyMail($email, $facultyID);
        $message = "Faculty Added Successfully ({$facultyID})";

    } catch (Exception $e) {
        $conn->rollback();
        $message = "Failed: " . $e->getMessage();
    }
}

/* ================= EXCEL UPLOAD ================= */
if (isset($_POST['upload'])) {

    $rows = importExcel($_FILES['excel']['tmp_name']);
    $first = true;

    foreach ($rows as $r) {
        if ($first) { $first = false; continue; }

        $fid = generateFacultyID($conn, trim($r[3]));

        $stmt = $conn->prepare("
            INSERT INTO faculty
            (FacultyID, Name, Email, Degree, DeptType, Department, Phone, Role)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "ssssssss",
            $fid,
            trim($r[0]),
            trim($r[1]),
            trim($r[2]),
            trim($r[3]),
            trim($r[4]),
            trim($r[5]),
            trim($r[6])
        );
        $stmt->execute();
        $stmt->close();

        if (trim($r[6]) === 'Tutor') {
            $year = (int)$r[7];
            $priority = (int)$r[8];

            if (in_array($priority, [1, 2])) {
                $ins = $conn->prepare("
                    INSERT IGNORE INTO class_tutors
                    (degree, department, year, faculty_id, tutor_priority)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $ins->bind_param(
                    "ssisi",
                    trim($r[2]),
                    trim($r[4]),
                    $year,
                    $fid,
                    $priority
                );
                $ins->execute();
                $ins->close();
            }
        }

        sendFacultyMail($r[1], $fid);
    }

    $message = "Excel Uploaded Successfully!";
}

/* ================= AJAX DEPT FETCH ================= */
if (isset($_GET['fetch'])) {
    $degree = $_GET['degree'];
    $type   = $_GET['type'];

    $out = [];
    $q = $conn->prepare("
        SELECT DeptID, DeptName
        FROM departments
        WHERE Degree=? AND DeptType=?
        ORDER BY DeptName
    ");
    $q->bind_param("ss", $degree, $type);
    $q->execute();
    $res = $q->get_result();

    while ($r = $res->fetch_assoc()) {
        $out[] = $r;
    }

    echo json_encode($out);
    exit;
}

END:
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Manage Faculty</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<style>
body,html{margin:0;height:100%;font-family:Inter,sans-serif;}
.background{position:fixed;inset:0;background:url("../../images/clg.jpg") center/cover no-repeat;filter:brightness(60%);z-index:-2}
.overlay{position:fixed;inset:0;background:linear-gradient(-45deg,rgba(30,60,114,.4),rgba(42,82,152,.4),rgba(106,17,203,.4),rgba(37,117,252,.4));z-index:-1}
.glass-box{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:600px;padding:35px;background:rgba(255,255,255,.15);border-radius:18px;backdrop-filter:blur(12px);color:white;max-height:calc(100vh - 80px);overflow-y:auto}
/* ===== Unified Form Controls ===== */
input,
select,
button {
    width: 100%;
    height: 48px;
    padding: 0 16px;
    border-radius: 12px;
    border: none;
    font-size: 15px;
    margin: 10px 0;
    box-sizing: border-box;
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
}

/* Input & Select */
input,
select {
    background: rgba(255, 255, 255, 0.95);
    color: #000;
}

/* File Input */
input[type="file"] {
    padding: 10px 16px;
    height: 48px;
    line-height: 26px;
    cursor: pointer;
}

/* Button */
button {
    background: #ffffff;
    color: #2a5298;
    font-weight: 600;
    cursor: pointer;
    transition: 0.25s ease;
}

button:hover {
    background: #2a5298;
    color: #ffffff;
}

/* Tutor Fields spacing */
#tutorFields select {
    margin-top: 10px;
}

.success{background:rgba(0,255,0,.25);padding:10px;border-radius:8px;text-align:center;margin-bottom:12px}
.back{text-align:center;margin-top:12px;display:block;color:white;text-decoration:underline}
</style>
</head>
<body>

<div class="background"></div>
<div class="overlay"></div>

<div class="glass-box">
<h2>Manage Faculty</h2>

<?php if ($message): ?>
<div class="success"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<form method="POST">
<input name="name" placeholder="Faculty Name" required>
<input type="email" name="email" placeholder="Email ID" required>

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

<input name="phone" placeholder="Phone Number" required>

<select name="role" id="roleSelector" required>
<option value="">Select Role</option>
<option>Tutor</option>
<option>Department Staff</option>
</select>

<div id="tutorFields" style="display:none">
<select name="t_year">
<option value="">Select Year</option>
<option>1</option><option>2</option><option>3</option>
</select>

<select name="t_priority">
<option value="">Tutor Priority</option>
<option value="1">Primary Tutor</option>
<option value="2">Secondary Tutor</option>
</select>
</div>

<button name="add">Add Faculty</button>
</form>

<hr>

<a href="download_faculty_template.php"
style="display:block;text-align:center;background:white;padding:12px;border-radius:12px;color:#2a5298;font-weight:600;text-decoration:none">
⬇ Download Faculty Excel Template
</a>

<form method="POST" enctype="multipart/form-data">
<input type="file" name="excel" required>
<button name="upload">Upload Excel</button>
</form>

<a href="../../admin_dashboard.php" class="back">Back to Dashboard</a>
</div>

<script>
const degree=document.getElementById("degree"),
      type=document.getElementById("type"),
      dept=document.getElementById("department"),
      role=document.getElementById("roleSelector"),
      tutorFields=document.getElementById("tutorFields");

function loadDept(){
 if(!degree.value||!type.value)return;
 fetch(`faculty_excel.php?fetch=1&degree=${degree.value}&type=${type.value}`)
 .then(r=>r.json())
 .then(j=>{
   dept.innerHTML='<option value="">Select Department</option>';
   j.forEach(x=>dept.innerHTML+=`<option value="${x.DeptID}">${x.DeptName}</option>`);
 });
}
degree.onchange=type.onchange=loadDept;

role.onchange=()=>tutorFields.style.display=
 role.value==="Tutor"?"block":"none";
</script>

</body>
</html>
