<?php
session_start();
require_once "../config.php";
if (!isset($_SESSION['admin_id'])) exit;

$regno = $_GET['regno'] ?? '';

$stmt = $conn->prepare("
SELECT 
    s.RegNo, s.Name,
    a.Date, a.Time, a.Status,
    a.FaceVerified, a.LocationVerified,
    q.subject_name, q.hour
FROM attendance a
JOIN students s ON s.StudentID = a.StudentID
JOIN qr_sessions q ON q.id = a.QRSessionID
WHERE s.RegNo = ?
ORDER BY a.Date DESC
");
$stmt->bind_param("s",$regno);
$stmt->execute();
$res = $stmt->get_result();
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Attendance Report</title>

<style>
body{
    margin:0;
    font-family:Poppins, sans-serif;
    background:linear-gradient(135deg,#1e3c72,#2a5298);
    color:#fff;
}

/* CARD */
.card{
    max-width:1100px;
    margin:40px auto;
    background:rgba(255,255,255,.15);
    backdrop-filter:blur(12px);
    border-radius:16px;
    padding:25px;
    box-shadow:0 20px 40px rgba(0,0,0,.4);
}

.card h2{
    text-align:center;
    margin-bottom:5px;
}
.card p{
    text-align:center;
    opacity:.85;
    margin-bottom:20px;
}

/* TABLE */
table{
    width:100%;
    border-collapse:collapse;
    overflow:hidden;
    border-radius:12px;
}

th{
    background:rgba(0,0,0,.45);
    padding:12px;
    text-transform:uppercase;
    font-size:13px;
}

td{
    padding:12px;
    background:rgba(255,255,255,.08);
}

tr:nth-child(even) td{
    background:rgba(255,255,255,.12);
}

tr:hover td{
    background:rgba(255,255,255,.18);
}

.status-present{color:#00ff99;font-weight:600}
.status-absent{color:#ff6b6b;font-weight:600}
.check{color:#00ff99;font-size:18px}
.cross{color:#ff6b6b;font-size:18px}

/* BACK */
.back{
    display:inline-block;
    margin-top:20px;
    padding:10px 20px;
    border-radius:8px;
    background:#2a5298;
    color:#fff;
    text-decoration:none;
}
.back:hover{opacity:.85}
</style>
</head>

<body>

<div class="card">
    <h2>Student Attendance Report</h2>
    <p>Register No: <b><?= htmlspecialchars($regno) ?></b></p>

    <table>
        <tr>
            <th>Date</th>
            <th>Time</th>
            <th>Subject</th>
            <th>Hour</th>
            <th>Status</th>
            <th>Face</th>
            <th>Location</th>
        </tr>

        <?php while($r=$res->fetch_assoc()): ?>
        <tr>
            <td><?= $r['Date'] ?></td>
            <td><?= $r['Time'] ?></td>
            <td><?= htmlspecialchars($r['subject_name']) ?></td>
            <td><?= $r['hour'] ?></td>
            <td class="<?= $r['Status']=='Present'?'status-present':'status-absent' ?>">
                <?= $r['Status'] ?>
            </td>
            <td><?= $r['FaceVerified'] ? '<span class="check">✔</span>' : '<span class="cross">✖</span>' ?></td>
            <td><?= $r['LocationVerified'] ? '<span class="check">✔</span>' : '<span class="cross">✖</span>' ?></td>
        </tr>
        <?php endwhile; ?>
    </table>

    <center>
        <a href="javascript:window.close()" class="back">Close</a>
    </center>
</div>

</body>
</html>
