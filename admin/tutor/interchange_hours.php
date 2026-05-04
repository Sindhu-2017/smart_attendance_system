<?php
session_start();
require_once __DIR__ . '/../../config.php';
date_default_timezone_set('Asia/Kolkata');

/* -----------------------------------------
   ACCESS CONTROL – TUTOR ONLY
----------------------------------------- */
if (!isset($_SESSION['faculty_id']) || ($_SESSION['faculty_role'] ?? '') !== 'Tutor') {
    header("Location: ../../faculty_login.php");
    exit();
}

/* -----------------------------------------
   SESSION VALUES
----------------------------------------- */
$facultyID   = $_SESSION['faculty_id'];
$facultyName = $_SESSION['faculty_name'] ?? '';
$facultyRole = $_SESSION['faculty_role'] ?? '';
$facultyDept = $_SESSION['faculty_department'] ?? '';

/* -----------------------------------------
   CHECK HOD STATUS
----------------------------------------- */
$isHOD = false;

$hodQ = $conn->prepare("
    SELECT 1 FROM department_heads
    WHERE faculty_id=? AND department=? AND is_active=1
    LIMIT 1
");
$hodQ->bind_param("ss", $facultyID, $facultyDept);
$hodQ->execute();
$isHOD = $hodQ->get_result()->num_rows > 0;
$hodQ->close();

/* -----------------------------------------
   TUTOR PRIORITY
----------------------------------------- */
$tutorPriority = null;
$tutorLabel = '';

$tp = $conn->prepare("
    SELECT tutor_priority
    FROM class_tutors
    WHERE faculty_id=?
    LIMIT 1
");
$tp->bind_param("s", $facultyID);
$tp->execute();
$tr = $tp->get_result()->fetch_assoc();
$tp->close();

if ($tr) {
    $tutorPriority = (int)$tr['tutor_priority'];
    $tutorLabel = ($tutorPriority === 1)
        ? 'Primary Tutor'
        : 'Secondary Tutor';
}

/* -----------------------------------------
   FLASH
----------------------------------------- */
function setFlash($type, $msg){
    $_SESSION['flash'] = ['type'=>$type, 'msg'=>$msg];
}
function getFlash(){
    if (!isset($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

/* -----------------------------------------
   CLASS DETAILS
----------------------------------------- */
$ct = $conn->prepare("SELECT department, year FROM class_tutors WHERE faculty_id=? LIMIT 1");
$ct->bind_param("s", $facultyID);
$ct->execute();
$class = $ct->get_result()->fetch_assoc();
$ct->close();

$dept = $class['department'] ?? '';
$year = $class['year'] ?? '';

/* -----------------------------------------
   HANDLE SWAP
----------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $date1 = $_POST['date1'];
    $date2 = $_POST['date2'];
    $day1  = $_POST['day_order1'];
    $day2  = $_POST['day_order2'];
    $slot1 = (int)$_POST['slot1'];
    $slot2 = (int)$_POST['slot2'];
    $reason = $_POST['reason'] ?? '';

    $today = date('Y-m-d');

    /* 1. Prevent past swap */
    if ($date1 < $today || $date2 < $today) {
        setFlash("error", "Cannot swap past hours.");
        header("Location: interchange_hours.php");
        exit;
    }

    /* 2. Fetch faculty IDs */
    $q1 = $conn->prepare("SELECT teacher_id FROM timetable WHERE id=?");
    $q1->bind_param("i", $slot1);
    $q1->execute();
    $f1 = $q1->get_result()->fetch_assoc();
    $q1->close();

    $q2 = $conn->prepare("SELECT teacher_id FROM timetable WHERE id=?");
    $q2->bind_param("i", $slot2);
    $q2->execute();
    $f2 = $q2->get_result()->fetch_assoc();
    $q2->close();

    if (!$f1 || !$f2) {
        setFlash("error", "Invalid timetable selection.");
        header("Location: interchange_hours.php");
        exit;
    }

    $faculty1 = $f1['teacher_id'];
    $faculty2 = $f2['teacher_id'];

    if ($faculty1 === $faculty2) {
        setFlash("error", "Both hours belong to same faculty.");
        header("Location: interchange_hours.php");
        exit;
    }

    /* 3. Prevent already swapped */
    $check = $conn->prepare("
        SELECT id FROM faculty_hour_swaps
        WHERE (timetable_id_1=? AND date=?)
           OR (timetable_id_2=? AND date=?)
    ");
    $check->bind_param("isis", $slot1, $date1, $slot2, $date2);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
        setFlash("error", "One of the selected hours is already swapped.");
        header("Location: interchange_hours.php");
        exit;
    }
    $check->close();

    /* ---- TRANSACTION START ---- */
    $conn->begin_transaction();

    try {

        /* Insert swap */
        $ins = $conn->prepare("
            INSERT INTO faculty_hour_swaps
            (date, day_order,
             timetable_id_1, faculty_id_1,
             timetable_id_2, faculty_id_2,
             reason, created_by)
            VALUES (?,?,?,?,?,?,?,?)
        ");

        $ins->bind_param(
            "ssisssss",
            $date1, $day1,
            $slot1, $faculty1,
            $slot2, $faculty2,
            $reason, $facultyID
        );
        $ins->execute();
        $ins->close();

        /* Cross-date compensation */
        if ($date1 !== $date2) {

            $comp1 = $conn->prepare("
                INSERT INTO faculty_compensation
                (from_date, to_date, timetable_id,
                 from_faculty_id, to_faculty_id, status)
                VALUES (?,?,?,?,?, 'PENDING')
            ");
            $comp1->bind_param(
                "ssiss",
                $date1, $date2,
                $slot1,
                $faculty1,
                $faculty2
            );
            $comp1->execute();
            $comp1->close();

            $comp2 = $conn->prepare("
                INSERT INTO faculty_compensation
                (from_date, to_date, timetable_id,
                 from_faculty_id, to_faculty_id, status)
                VALUES (?,?,?,?,?, 'PENDING')
            ");
            $comp2->bind_param(
                "ssiss",
                $date2, $date1,
                $slot2,
                $faculty2,
                $faculty1
            );
            $comp2->execute();
            $comp2->close();
        }

        $conn->commit();

        setFlash("success", "Interchange applied successfully.");
        header("Location: interchange_hours.php");
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        setFlash("error", "Swap failed. Try again.");
        header("Location: interchange_hours.php");
        exit;
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html>
<head>
<title>Interchange Hours</title>
<style>
body{margin:0;font-family:Poppins;background:#0d1117;color:#e6edf3}
.sidebar{position:fixed;width:260px;height:100%;background:#161b22;padding-top:25px}
.sidebar a{display:block;margin:12px 18px;padding:14px;font-size:17px;
background:#21262d;border-radius:10px;color:#fff;text-decoration:none}
.sidebar a:hover,.sidebar a.active{background:#238636}
.user{text-align:center;font-size:16px;margin-bottom:15px}
.content{margin-left:300px;padding:35px}
.card{background:#21262d;border-radius:14px;padding:30px;max-width:650px}
label{margin-top:14px;display:block}
select,input,textarea,button{
    width:100%;
    height:48px;
    padding:10px 14px;
    font-size:16px;
    border-radius:8px;
    background:#0d1117;
    color:#fff;
    box-sizing:border-box;
}
textarea{height:90px;resize:none}
button{
    background:#238636;
    border:none;
    font-weight:600;
    cursor:pointer;
}
input[type="date"]{cursor:pointer;color-scheme:dark}
.flash.success{background:#238636;padding:14px;border-radius:10px;margin-bottom:15px}
.flash.error{background:#da3633;padding:14px;border-radius:10px;margin-bottom:15px}
</style>
</head>

<body>

<div class="sidebar">
    <h2 style="text-align:center">Faculty Panel</h2>

    <div class="user">
        <strong><?= htmlspecialchars($facultyName) ?></strong><br>
        <small><?= htmlspecialchars($tutorLabel ?: $facultyRole) ?></small><br>
        <small><?= htmlspecialchars($facultyDept) ?></small>
    </div>

<?php if ($isHOD): ?>
    <a href="hod_assign_substitute.php">HOD – Assign Substitute</a>
<?php endif; ?>

    <a href="../../faculty/generate_qr.php">Generate QR Code</a>
    <a href="../../faculty/view_attendance.php">View Attendance</a>
    <a href="../tutor/view_timetable.php">View Timetable</a>
    <a href="../tutor/interchange_hours.php" class="active">Interchange Hours</a>
 <a href="../../faculty/today_incharge_timetable.php">
    Today’s Timetable
</a>

<?php if ($tutorPriority === 1): ?>
    <a href="../tutor/set_subject_teacher.php">Assign Subject Faculty</a>
    <a href="../tutor/insert_timetable.php">Insert Timetable</a>
    <a href="../tutor/set_day_order.php">Set Day Order</a>
<?php endif; ?>

    <a href="../../login.html">Logout</a>
</div>

<div class="content">
<h2>🔁 Interchange Hours</h2>

<?php if ($flash): ?>
<div class="flash <?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
<?php endif; ?>

<div class="card">
<form method="post">

<h3>Actual Hour – 1</h3>
<label>Date</label>
<input type="date" id="date1" name="date1" value="<?= date('Y-m-d') ?>" required>

<label>Day Order</label>
<select id="day_order1" name="day_order1" required></select>

<label>Hour</label>
<select id="slot1" name="slot1" required></select>

<h3 style="margin-top:25px">Actual Hour – 2</h3>
<label>Date</label>
<input type="date" id="date2" name="date2" value="<?= date('Y-m-d') ?>" required>

<label>Day Order</label>
<select id="day_order2" name="day_order2" required></select>

<label>Hour</label>
<select id="slot2" name="slot2" required></select>

<label>Reason</label>
<textarea name="reason"></textarea>

<button type="submit">Swap Hours</button>
</form>
</div>
</div>

<script>
const dept = "<?= $dept ?>";
const year = "<?= $year ?>";


/* ✅ FIXED TIME MAP – DESIGN & LOGIC UNCHANGED */
function getHourTime(h){

    // 🔹 10–4 batch time map
    const timeMap_10to4 = {
        1: "10:00–10:50",
        2: "11:00–12:05",
        3: "12:05–13:00",
        4: "14:00–15:00",
        5: "15:00-16:00"
    };

    // 🔹 8–1 batch time map (kept for safety)
    const timeMap_8to1 = {
        1: "08:00–09:00",
        2: "09:00–09:50",
        3: "10:00–10:50",
        4: "11:10–12:05",
        5: "12:05–13:00"
    };

    // 🔐 CHANGE THIS IF NEEDED
    const batch = "10to4";   // ← YOUR CLASS IS 10–4

    if (batch === "10to4") {
        return timeMap_10to4[h] || "";
    } else {
        return timeMap_8to1[h] || "";
    }
}



function fetchDayOrder(dateInput, daySelect, hourSelect){
    fetch("fetch_day_order.php?date="+dateInput.value)
    .then(r=>r.json())
    .then(d=>{
        daySelect.innerHTML='<option value="">Select</option>';
        if(d.status==="success"){
            daySelect.innerHTML+=`<option selected>${d.day_order}</option>`;
            fetchHours(d.day_order,hourSelect);
        }else alert("Day order not set");
    });
}

function fetchHours(dayOrder, hourSelect) {
    fetch(`fetch_hours.php?day_order=${dayOrder}&dept=${dept}&year=${year}`)
    .then(r => r.json())
    .then(rows => {
        hourSelect.innerHTML = '<option value="">Select</option>';
        rows.forEach(r => {
            // Displaying Batch instead of hardcoded Time
            hourSelect.innerHTML += `
            <option value="${r.id}">
                Hour ${r.hour} (${r.batch}) – ${r.subject_name} – ${r.teacher_name}
            </option>`;
        });
        disableSameHour();
    });
}

function disableSameHour(){
    if(date1.value===date2.value){
        const sel=slot1.value;
        [...slot2.options].forEach(o=>{
            o.disabled=(o.value===sel && sel!=="");
        });
    }
}

date1.onchange=()=>fetchDayOrder(date1,day_order1,slot1);
day_order1.onchange=()=>fetchHours(day_order1.value,slot1);
date2.onchange=()=>fetchDayOrder(date2,day_order2,slot2);
day_order2.onchange=()=>fetchHours(day_order2.value,slot2);
slot1.onchange=disableSameHour;
</script>

</body>
</html>
