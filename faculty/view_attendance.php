<?php
session_start();
require_once __DIR__ . '/../config.php';
date_default_timezone_set('Asia/Kolkata');

/* ---------------- AUTH ---------------- */
if (!isset($_SESSION['faculty_id'])) {
    header("Location: ../faculty_login.php");
    exit();
}

$facultyID   = $_SESSION['faculty_id'];
$facultyRole = $_SESSION['faculty_role'] ?? '';
$filter_date = $_GET['date'] ?? date('Y-m-d');

// ✅ Tutor detection must come from class_tutors, NOT faculty.role
$isTutor = false;

$chkTutor = $conn->prepare("
    SELECT 1
    FROM class_tutors
    WHERE faculty_id = ?
    LIMIT 1
");
$chkTutor->bind_param("s", $facultyID);
$chkTutor->execute();
if ($chkTutor->get_result()->fetch_assoc()) {
    $isTutor = true;
}
$chkTutor->close();

$tutorDept = null;
$tutorYear = null;

/* ---------------- TUTOR CLASS INFO ---------------- */
if ($isTutor) {

    // ✅ Tutor → ALL subjects of their class for the selected date
    $q = $conn->prepare("
        SELECT DISTINCT qs.*
        FROM qr_sessions qs
        JOIN timetable t ON t.id = qs.timetable_id
        JOIN class_tutors ct
            ON ct.department = t.department
           AND ct.year = t.year
           AND ct.faculty_id = ?
        JOIN day_order d
            ON d.day_order = t.day_order
        WHERE d.date = ?
        ORDER BY qs.hour
    ");
    $q->bind_param("ss", $facultyID, $filter_date);
}


/* ---------------- LOAD QR SESSIONS ---------------- */
if ($isTutor) {

    // ✅ Tutor → ALL subjects of their class (primary + secondary)
    $q = $conn->prepare("
        SELECT DISTINCT qs.*
        FROM qr_sessions qs
        JOIN timetable t ON t.id = qs.timetable_id
        JOIN class_tutors ct
            ON ct.department = t.department
           AND ct.year = t.year
           AND ct.faculty_id = ?
        WHERE DATE(qs.created_at) = ?
        ORDER BY qs.hour
    ");
    $q->bind_param("ss", $facultyID, $filter_date);
}

else {

    // Subject Teacher / Department Staff (own + substitute + swap)
    $q = $conn->prepare("
        SELECT DISTINCT qs.*
        FROM qr_sessions qs
        LEFT JOIN substitute_assignments sa
            ON sa.timetable_id = qs.timetable_id
           AND sa.date = DATE(qs.created_at)
           AND sa.hour = qs.hour
        LEFT JOIN faculty_hour_swaps hs
            ON (
                (hs.timetable_id_1 = qs.timetable_id AND hs.faculty_id_2 = ?)
             OR (hs.timetable_id_2 = qs.timetable_id AND hs.faculty_id_1 = ?)
            )
           AND hs.date = DATE(qs.created_at)
        WHERE DATE(qs.created_at)=?
          AND (
                qs.teacher_id = ?
             OR sa.substitute_faculty_id = ?
             OR hs.faculty_id_1 = ?
             OR hs.faculty_id_2 = ?
          )
        ORDER BY qs.hour
    ");

    $q->bind_param(
        "sssssss",
        $facultyID,
        $facultyID,
        $filter_date,
        $facultyID,
        $facultyID,
        $facultyID,
        $facultyID
    );
}

$q->execute();
$qrSessions = $q->get_result();

/* ---------------- SESSION DETAILS ---------------- */
$session_id   = $_GET['session_id'] ?? null;
$presentCount = 0;
$absentCount  = 0;
$qrExpired    = false;
$handledBy    = "";

if ($session_id) {

    /* SESSION INFO */
    $e = $conn->prepare("SELECT * FROM qr_sessions WHERE id=?");
    $e->bind_param("i", $session_id);
    $e->execute();
    $sess = $e->get_result()->fetch_assoc();
    $e->close();

    if (!$sess) {
        die("Invalid session");
    }

    /* ---------------- HANDLED BY ---------------- */
    $handledByParts = [];

    // Original faculty
    $origQ = $conn->prepare("
        SELECT f.Name, f.FacultyID
        FROM timetable t
        JOIN faculty f ON f.FacultyID = t.teacher_id
        WHERE t.id = ?
        LIMIT 1
    ");
    $origQ->bind_param("i", $sess['timetable_id']);
    $origQ->execute();
    $orig = $origQ->get_result()->fetch_assoc();
    $origQ->close();

    if ($orig) {
        $handledByParts[] =
            "Original: {$orig['Name']} ({$orig['FacultyID']})";
    }

    // Substitute faculty
    $subQ = $conn->prepare("
        SELECT f.Name, f.FacultyID
        FROM substitute_assignments sa
        JOIN faculty f ON f.FacultyID = sa.substitute_faculty_id
        WHERE sa.timetable_id = ?
          AND sa.date = ?
          AND sa.hour = ?
        LIMIT 1
    ");
    $subQ->bind_param(
        "isi",
        $sess['timetable_id'],
        $filter_date,
        $sess['hour']
    );
    $subQ->execute();
    $sub = $subQ->get_result()->fetch_assoc();
    $subQ->close();

    if ($sub) {
        $handledByParts[] =
            "Substitute: {$sub['Name']} ({$sub['FacultyID']})";
    }

    // Hour swap
    $swapQ = $conn->prepare("
        SELECT
            f1.Name AS N1, f1.FacultyID AS F1,
            f2.Name AS N2, f2.FacultyID AS F2
        FROM faculty_hour_swaps hs
        JOIN faculty f1 ON f1.FacultyID = hs.faculty_id_1
        JOIN faculty f2 ON f2.FacultyID = hs.faculty_id_2
        WHERE hs.date = ?
          AND (hs.timetable_id_1 = ? OR hs.timetable_id_2 = ?)
        LIMIT 1
    ");
    $swapQ->bind_param(
        "sii",
        $filter_date,
        $sess['timetable_id'],
        $sess['timetable_id']
    );
    $swapQ->execute();
    $swap = $swapQ->get_result()->fetch_assoc();
    $swapQ->close();

    if ($swap) {
        $handledByParts[] =
            "Hour Swap: {$swap['N1']} ({$swap['F1']}) ↔ {$swap['N2']} ({$swap['F2']})";
    }

    $handledBy = implode("<br>", $handledByParts);

    /* ---------------- QR EXPIRY ---------------- */
    $now    = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
    $expiry = new DateTime($sess['expires_at'], new DateTimeZone('Asia/Kolkata'));
    $qrExpired = ($now > $expiry) || ($filter_date < date('Y-m-d'));

    /* ---------------- PRESENT ---------------- */
    $att = $conn->prepare("
        SELECT 
            S.RegNo,
            S.Name,
            A.SelfiePath,
            A.LocationVerified
        FROM attendance A
        JOIN students S ON S.StudentID = A.StudentID
        WHERE A.QRSessionID = ?
        ORDER BY S.Name
    ");
    $att->bind_param("i", $session_id);
    $att->execute();
    $attendanceList = $att->get_result();
    $presentCount   = $attendanceList->num_rows;
    $att->close();

    /* ---------------- ABSENT ---------------- */
    if ($qrExpired) {
        $abs = $conn->prepare("
            SELECT RegNo, Name
            FROM students
            WHERE Department=?
              AND Year=?
              AND StudentID NOT IN (
                    SELECT StudentID
                    FROM attendance
                    WHERE QRSessionID=?
              )
            ORDER BY Name
        ");
        $abs->bind_param(
            "sii",
            $sess['department'],
            $sess['year'],
            $session_id
        );
        $abs->execute();
        $absentList  = $abs->get_result();
        $absentCount = $absentList->num_rows;
        $abs->close();
    }
}
?>


<!DOCTYPE html>
<html>
<head>
<title>Attendance Viewer</title>
<style>
body{background:#0d1117;color:#e6edf3;font-family:Poppins;margin:0;padding:30px}
.card{background:#161b22;border:1px solid #30363d;padding:20px;border-radius:14px;margin-bottom:25px}
table{width:100%;border-collapse:collapse}
th,td{padding:12px;border-bottom:1px solid #30363d}
th{background:#21262d}
a{color:#58a6ff;text-decoration:none}
.btn{padding:10px 18px;border:none;border-radius:8px;font-weight:600;cursor:pointer}
.green{background:#2ea043;color:white}
.blue{background:#238636;color:white}
.gray{background:#444;color:white}
.hidden{display:none}
.badge{padding:6px 16px;border-radius:20px;font-weight:600}
.center{text-align:center}
.note{margin-top:10px;opacity:.7;font-size:14px}
.btn-group{display:flex;flex-wrap:wrap;gap:12px;justify-content:center}
.header-bar{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px}
.highlight{border:2px solid #2ea043}
</style>

<script>
function showBox(id){
    document.getElementById('presentBox').classList.add('hidden');
    if(document.getElementById('absentBox')){
        document.getElementById('absentBox').classList.add('hidden');
    }
    document.getElementById(id).classList.remove('hidden');
}
</script>
</head>

<body>

<div class="header-bar">
    <h2>Attendance Viewer</h2>
    <a href="faculty_dashboard.php" class="btn gray">⬅ Back</a>
</div>

<div class="card">
<form>
    <input type="date" name="date" value="<?= $filter_date ?>">
    <button class="btn green">Load</button>
</form>
</div>

<div class="card">
<h3>QR Sessions</h3>
<table>
<tr><th>Hour</th><th>Class</th><th>Subject</th><th>Action</th></tr>
<?php while($s=$qrSessions->fetch_assoc()): ?>
<tr>
<td><?= $s['hour'] ?></td>
<td><?= $s['department'] ?> Yr <?= $s['year'] ?></td>
<td><?= htmlspecialchars($s['subject_name']) ?></td>
<td>
  <a href="?session_id=<?= $s['id'] ?>&date=<?= $filter_date ?>">Details</a>
  &nbsp;|&nbsp;
  <a href="view_hour_photos.php?session_id=<?= $s['id'] ?>" style="color:#2ea043;font-weight:600">
    View Photos
  </a>
</td>

</tr>
<?php endwhile; ?>
</table>
</div>

<?php if($session_id): ?>

<div class="card highlight">
<h3>Selected Session</h3>
<table>
<tr><th>Date</th><td><?= $filter_date ?></td></tr>
<tr><th>Hour</th><td><?= $sess['hour'] ?></td></tr>
<tr><th>Subject</th><td><?= $sess['subject_name'] ?> (<?= $sess['subject_code'] ?>)</td></tr>
<tr><th>Class</th><td><?= $sess['department'] ?> Yr <?= $sess['year'] ?></td></tr>
<tr><th>Handled By</th><td><?= $handledBy ?></td></tr>
</table>
</div>

<div class="card center">
    <span class="badge green">Present: <?= $presentCount ?></span>
    <?php if($qrExpired): ?>
        <span class="badge" style="background:#da3633">Absent: <?= $absentCount ?></span>
    <?php endif; ?>
</div>

<div class="card">
<div class="btn-group">
<button class="btn green" onclick="showBox('presentBox')">View Present</button>
<a class="btn green" href="export_attendance_excel.php?type=present&session_id=<?= $session_id ?>">Present Excel</a>
<a class="btn green" href="export_attendance_pdf.php?type=present&session_id=<?= $session_id ?>" target="_blank">Present PDF</a>

<?php if($qrExpired): ?>
<button class="btn blue" onclick="showBox('absentBox')">View Absent</button>
<a class="btn blue" href="export_attendance_excel.php?type=absent&session_id=<?= $session_id ?>">Absent Excel</a>
<a class="btn blue" href="export_attendance_pdf.php?type=absent&session_id=<?= $session_id ?>" target="_blank">Absent PDF</a>
<?php endif; ?>
</div>

<?php if(!$qrExpired): ?>
<div class="note center">Attendance still open. Absentees after QR expiry.</div>
<?php endif; ?>
</div>

<div class="card" id="presentBox">
<h3>Present Students</h3>
<table>
<tr>
    <th>Reg No</th>
    <th>Name</th>
    <th>Selfie Proof</th>
    <th>Location</th>
</tr>

<?php while($a = $attendanceList->fetch_assoc()): ?>
<tr>
    <td><?= htmlspecialchars($a['RegNo']) ?></td>
    <td><?= htmlspecialchars($a['Name']) ?></td>

    <!-- Selfie link only -->
    <td style="text-align:center">
        <?php if (!empty($a['SelfiePath']) && file_exists(__DIR__ . '/../' . $a['SelfiePath'])): ?>
            <a href="../<?= htmlspecialchars($a['SelfiePath']) ?>" target="_blank"
               style="color:#58a6ff;font-weight:600">View</a>
        <?php else: ?>
            <span style="color:#da3633">Not Uploaded</span>
        <?php endif; ?>
    </td>

    <!-- Location verification -->
    <td style="text-align:center;font-size:18px">
        <?= ((int)$a['LocationVerified'] === 1)
            ? '<span style="color:#2ea043">✔</span>'
            : '<span style="color:#da3633">✖</span>' ?>
    </td>
</tr>
<?php endwhile; ?>
</table>
</div>




<?php if($qrExpired): ?>
<div class="card hidden" id="absentBox">
<h3>Absent Students</h3>
<table>
<tr><th>Reg No</th><th>Name</th></tr>
<?php while($a=$absentList->fetch_assoc()): ?>
<tr><td><?= $a['RegNo'] ?></td><td><?= $a['Name'] ?></td></tr>
<?php endwhile; ?>
</table>
</div>
<?php endif; ?>

<?php endif; ?>

</body>
</html>
