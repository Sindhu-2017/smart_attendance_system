<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';

/* ===============================
   INPUT
================================ */
$type      = $_GET['type'] ?? 'present'; // present | absent
$sessionID = (int)($_GET['session_id'] ?? 0);

if (!$sessionID) {
    die("Invalid session ID");
}

/* ===============================
   FETCH SESSION + FACULTY DETAILS
================================ */
$q = $conn->prepare("
    SELECT 
        qs.id,
        qs.hour,
        qs.created_at,
        tt.subject_name,
        tt.subject_code,
        tt.department,
        tt.year,
        tt.teacher_name,
        f.Name AS substitute_name
    FROM qr_sessions qs
    JOIN timetable tt ON tt.id = qs.timetable_id
    LEFT JOIN substitute_assignments sa
        ON sa.timetable_id = qs.timetable_id
       AND sa.date = DATE(qs.created_at)
       AND sa.hour = qs.hour
    LEFT JOIN faculty f ON f.FacultyID = sa.substitute_faculty_id
    WHERE qs.id = ?
");
$q->bind_param("i", $sessionID);
$q->execute();
$s = $q->get_result()->fetch_assoc();
$q->close();

if (!$s) {
    die("Session not found");
}

/* ===============================
   CUSTOM TCPDF CLASS
================================ */
class PDF extends TCPDF {
    public function Header() {

        if (file_exists(__DIR__ . '/../assets/logo.png')) {
            $this->Image(__DIR__ . '/../assets/logo.png', 15, 10, 22);
        }

        $this->SetFont('helvetica', 'B', 14);
        $this->Cell(0, 8, 'SMART ATTENDANCE SYSTEM', 0, 1, 'C');

        $this->SetFont('helvetica', '', 12);
        $this->Cell(0, 7, 'Attendance Report', 0, 1, 'C');

        $this->Ln(8);
    }
}

/* ===============================
   PDF INITIALIZATION
================================ */
$pdf = new PDF();
$pdf->SetMargins(15, 32, 15);
$pdf->AddPage();
$pdf->SetFont('helvetica', '', 11);

/* ===============================
   SESSION INFORMATION
================================ */
$handledBy = $s['substitute_name']
    ? "Substitute Faculty : " . $s['substitute_name']
    : "Original Faculty   : " . $s['teacher_name'];

$pdf->MultiCell(0, 7, "Subject : {$s['subject_name']} ({$s['subject_code']})", 0, 'L');
$pdf->MultiCell(0, 7, "Hour    : {$s['hour']}", 0, 'L');
$pdf->MultiCell(0, 7, $handledBy, 0, 'L');
$pdf->MultiCell(0, 7, "Date    : " . date('d-m-Y', strtotime($s['created_at'])), 0, 'L');

$pdf->Ln(6);

/* ===============================
   TABLE HEADER
================================ */
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(40, 8, 'Register No', 1, 0, 'C');
$pdf->Cell(120, 8, 'Student Name', 1, 1, 'C');

$pdf->SetFont('helvetica', '', 11);

/* ===============================
   FETCH STUDENTS
================================ */
if ($type === 'present') {

    $st = $conn->prepare("
        SELECT s.RegNo, s.Name
        FROM attendance a
        JOIN students s ON s.StudentID = a.StudentID
        WHERE a.QRSessionID = ?
        ORDER BY s.RegNo
    ");
    $st->bind_param("i", $sessionID);

} else {

    $st = $conn->prepare("
        SELECT RegNo, Name
        FROM students
        WHERE Department = ?
          AND Year = ?
          AND StudentID NOT IN (
              SELECT StudentID
              FROM attendance
              WHERE QRSessionID = ?
          )
        ORDER BY RegNo
    ");
    $st->bind_param("sii", $s['department'], $s['year'], $sessionID);
}

$st->execute();
$r = $st->get_result();

while ($row = $r->fetch_assoc()) {
    $pdf->Cell(40, 8, $row['RegNo'], 1, 0, 'C');
    $pdf->Cell(120, 8, $row['Name'], 1, 1, 'L');
}

$st->close();

/* ===============================
   SIGNATURE SECTION
================================ */
$pdf->Ln(15);
$pdf->Cell(0, 8, "CLASS TUTOR / FACULTY SIGNATURE", 0, 1, 'R');

/* ===============================
   OUTPUT
================================ */
$filename = strtoupper($type) . "_Attendance_" . date('Ymd') . ".pdf";
$pdf->Output($filename, 'D');
exit;
