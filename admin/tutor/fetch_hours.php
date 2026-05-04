<?php
require_once __DIR__ . '/../../config.php';

$day  = $_GET['day_order'];
$dept = $_GET['dept'];
$year = $_GET['year'];

$q = $conn->prepare("
    SELECT id, hour, subject_name, teacher_name, batch 
    FROM timetable 
    WHERE department=? AND year=? AND day_order=? 
    ORDER BY hour
");
$q->bind_param("sss", $dept, $year, $day);
$q->execute();

echo json_encode($q->get_result()->fetch_all(MYSQLI_ASSOC));