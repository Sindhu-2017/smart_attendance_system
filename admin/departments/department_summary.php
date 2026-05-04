<?php
include '../../config.php';

$summary = $conn->query("
    SELECT DeptType, COUNT(*) total
    FROM departments
    GROUP BY DeptType
");

$depts = $conn->query("
    SELECT DeptName, DeptType
    FROM departments
    ORDER BY DeptType, DeptName
");
?>
<!DOCTYPE html>
<html>
<head>
<title>Department Summary</title>
<style>
body{font-family:Poppins;background:#111;color:#fff}
.box{width:700px;margin:40px auto}
table{width:100%;border-collapse:collapse}
td,th{border:1px solid #555;padding:8px;text-align:center}
</style>
</head>
<body>

<div class="box">
<h2>Department Summary</h2>

<table>
<tr><th>Type</th><th>Total</th></tr>
<?php while($s=$summary->fetch_assoc()): ?>
<tr>
<td><?= $s['DeptType'] ?></td>
<td><?= $s['total'] ?></td>
</tr>
<?php endwhile; ?>
</table>

<br>

<table>
<tr><th>Department</th><th>Type</th></tr>
<?php while($d=$depts->fetch_assoc()): ?>
<tr>
<td><?= $d['DeptName'] ?></td>
<td><?= $d['DeptType'] ?></td>
</tr>
<?php endwhile; ?>
</table>

</div>
</body>
</html>
