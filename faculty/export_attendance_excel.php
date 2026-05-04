<?php
session_start();
require_once __DIR__ . '/../config.php';

$type = $_GET['type'];
$id   = (int)$_GET['session_id'];

$q = $conn->prepare("
SELECT qs.*,tt.teacher_name,f.Name sub_name
FROM qr_sessions qs
JOIN timetable tt ON tt.id=qs.timetable_id
LEFT JOIN substitute_assignments sa
 ON sa.timetable_id=qs.timetable_id
 AND sa.date=DATE(qs.created_at)
 AND sa.hour=qs.hour
LEFT JOIN faculty f ON f.FacultyID=sa.substitute_faculty_id
WHERE qs.id=?
");
$q->bind_param("i",$id);
$q->execute();
$s=$q->get_result()->fetch_assoc();

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=attendance.xls");

echo "Date\t{$s['created_at']}\n";
echo "Hour\t{$s['hour']}\n";
echo "Subject\t{$s['subject_name']} ({$s['subject_code']})\n";
echo "Handled By\t".($s['sub_name']?'Substitute '.$s['sub_name']:$s['teacher_name'])."\n\n";
echo "RegNo\tName\n";

if($type==='present'){
 $sql="SELECT S.RegNo,S.Name FROM attendance A JOIN students S ON S.StudentID=A.StudentID WHERE A.QRSessionID=?";
 $st=$conn->prepare($sql); $st->bind_param("i",$id);
}else{
 $sql="SELECT RegNo,Name FROM students WHERE Department=? AND Year=? AND StudentID NOT IN (SELECT StudentID FROM attendance WHERE QRSessionID=?)";
 $st=$conn->prepare($sql); $st->bind_param("sii",$s['department'],$s['year'],$id);
}
$st->execute(); $r=$st->get_result();
while($x=$r->fetch_assoc()) echo "{$x['RegNo']}\t{$x['Name']}\n";
