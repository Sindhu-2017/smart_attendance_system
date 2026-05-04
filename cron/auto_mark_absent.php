<?php
// cron/auto_mark_absent.php
require_once "../config.php";

/*
AUTO ABSENT MARKING LOGIC:

Runs every 10 minutes using CRON.
Detects the last class hour that ended.
Reads QR sessions for that hour.
Marks all non-present students as ABSENT.
*/

date_default_timezone_set('Asia/Kolkata');
$now = date("H:i");

/* HOUR END TIME SLOTS */
$slots = [
    "8to1" => [
        1 => "09:00",
        2 => "09:50",
        3 => "10:55",
        4 => "12:10",
        5 => "13:00",
    ],
    "10to4" => [
        1 => "10:55",
        2 => "12:10",
        3 => "13:00",
        4 => "15:00",
        5 => "16:00",
    ]
];

/* Detect which hour just ended */
$hourEnded = null;
$batchFound = null;

foreach ($slots as $batch => $hrs) {
    foreach ($hrs as $h => $endTime) {
        // Allow a 10 minute window for marking absent
        $endWindowStart = date("H:i", strtotime($endTime . " +0 minutes"));
        $endWindowEnd   = date("H:i", strtotime($endTime . " +10 minutes"));

        if ($now >= $endWindowStart && $now <= $endWindowEnd) {
            $hourEnded = $h;
            $batchFound = $batch;
            break 2;
        }
    }
}

if (!$hourEnded) {
    die("No class hour ended in this time window.");
}

/* Find today's day order */
$today = date("Y-m-d");
$do = $conn->query("SELECT day_order FROM day_order WHERE date='$today' LIMIT 1")->fetch_assoc();
if (!$do) die("Day order not set.");

$dayOrder = $do['day_order'];

/* Fetch QR session for this hour */
$q = $conn->query("
    SELECT * FROM qr_sessions 
    WHERE DATE(created_at)=CURDATE()
      AND hour=$hourEnded
      AND batch='$batchFound'
      AND day_order='$dayOrder'
");

if (!$q || $q->num_rows == 0) {
    die("No QR session for this hour.");
}

while ($qr = $q->fetch_assoc()) {

    $department = $qr['department'];
    $year = $qr['year'];
    $session_id = $qr['id'];

    // Get all present students
    $present = [];
    $p = $conn->query("SELECT StudentID FROM attendance WHERE QRSessionID=$session_id AND Status='Present'");
    while ($pr = $p->fetch_assoc()) {
        $present[] = $pr['StudentID'];
    }

    // Get all students in this class
    $allStudents = [];
    $s = $conn->query("SELECT StudentID FROM students WHERE Department='$department' AND Year='$year'");
    while ($st = $s->fetch_assoc()) {
        $allStudents[] = $st['StudentID'];
    }

    // Determine absentees
    foreach ($allStudents as $sid) {
        if (!in_array($sid, $present)) {
            // Insert absent only if not already marked
            $check = $conn->query("
                SELECT AttendanceID 
                FROM attendance 
                WHERE StudentID=$sid AND QRSessionID=$session_id 
                LIMIT 1
            ");

            if ($check->num_rows == 0) {
                $conn->query("
                    INSERT INTO attendance (StudentID, QRSessionID, Date, Time, Status, VerifiedBy)
                    VALUES ($sid, $session_id, CURDATE(), CURTIME(), 'Absent', 'Auto System')
                ");
            }
        }
    }
}

echo "Absent marked successfully for hour $hourEnded batch $batchFound.";
?>
