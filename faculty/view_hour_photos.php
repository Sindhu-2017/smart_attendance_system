<?php
session_start();
require_once __DIR__ . '/../config.php';

if (!isset($_SESSION['faculty_id'])) {
    header("Location: ../faculty_login.php");
    exit;
}

$session_id = $_GET['session_id'] ?? null;
if (!$session_id) {
    die("Invalid session");
}

/* -------- Session info -------- */
$sq = $conn->prepare("
    SELECT department, year, subject_name, hour, DATE(created_at) as sdate
    FROM qr_sessions
    WHERE id=?
");
$sq->bind_param("i", $session_id);
$sq->execute();
$session = $sq->get_result()->fetch_assoc();
$sq->close();

if (!$session) {
    die("Session not found");
}

/* -------- Attendance with selfies -------- */
$q = $conn->prepare("
    SELECT 
        S.RegNo,
        S.Name,
        A.SelfiePath
    FROM attendance A
    JOIN students S ON S.StudentID = A.StudentID
    WHERE A.QRSessionID = ?
    ORDER BY S.RegNo
");
$q->bind_param("i", $session_id);
$q->execute();
$list = $q->get_result();
$q->close();
?>
<!DOCTYPE html>
<html>
<head>
<title>Hour-wise Photo View</title>
<style>
body{
    background:#0d1117;
    color:#e6edf3;
    font-family:Poppins;
    margin:0;
    padding:25px;
}
.header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:20px;
}
.btn{
    background:#30363d;
    color:white;
    padding:10px 18px;
    border-radius:8px;
    text-decoration:none;
    font-weight:600;
}
.card{
    background:#161b22;
    border:1px solid #30363d;
    padding:20px;
    border-radius:14px;
    margin-bottom:20px;
}
.grid{
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(160px,1fr));
    gap:20px;
}
.student{
    background:#0d1117;
    border:1px solid #30363d;
    border-radius:12px;
    padding:10px;
    text-align:center;
}
.student img{
    width:100%;
    height:180px;
    object-fit:cover;
    border-radius:10px;
    border:1px solid #444;
}
.reg{
    margin-top:8px;
    font-weight:600;
    color:#58a6ff;
}
.name{
    font-size:13px;
    opacity:.8;
}
.missing{
    height:180px;
    display:flex;
    align-items:center;
    justify-content:center;
    background:#21262d;
    border-radius:10px;
    color:#da3633;
    font-weight:600;
}
</style>
</head>

<body>

<div class="header">
    <h2>Hour <?= $session['hour'] ?> – Photo Proof</h2>
    <a href="view_attendance.php?date=<?= $session['sdate'] ?>" class="btn">⬅ Back</a>
</div>

<div class="card">
    <b>Class:</b> <?= $session['department'] ?> Yr <?= $session['year'] ?><br>
    <b>Subject:</b> <?= htmlspecialchars($session['subject_name']) ?><br>
    <b>Date:</b> <?= $session['sdate'] ?>
</div>

<div class="card">
<div class="grid">

<?php if ($list->num_rows === 0): ?>
    <p>No students scanned QR.</p>
<?php endif; ?>

<?php while($s = $list->fetch_assoc()): ?>
<div class="student">

<?php if (!empty($s['SelfiePath']) && file_exists(__DIR__ . '/../' . $s['SelfiePath'])): ?>
    <img src="../<?= htmlspecialchars($s['SelfiePath']) ?>">
<?php else: ?>
    <div class="missing">No Photo</div>
<?php endif; ?>

<div class="reg"><?= htmlspecialchars($s['RegNo']) ?></div>
<div class="name"><?= htmlspecialchars($s['Name']) ?></div>

</div>
<?php endwhile; ?>

</div>
</div>

</body>
</html>
