<?php
session_start();
require_once __DIR__ . "/../config.php";

header("Content-Type: application/json");
date_default_timezone_set("Asia/Kolkata");

/* 🔒 Hide HTML errors (avoid JSON crash) */
ini_set('display_errors', 0);
error_reporting(E_ALL);

/* =============================
   SESSION CHECK
============================= */
if (!isset($_SESSION['student_id'], $_SESSION['qr_token'], $_SESSION['location_ok'])) {
    echo json_encode(["status" => "INVALID_SESSION"]);
    exit;
}

$student_id = $_SESSION['student_id'];
$regno      = $_SESSION['regno'] ?? '';

/* 🔐 Safe location session values */
$lat       = $_SESSION['location_lat'] ?? 0;
$lng       = $_SESSION['location_lng'] ?? 0;
$distance  = $_SESSION['distance_m'] ?? 0;

try {

    /* =============================
       SAVE SELFIE
    ============================= */
    if (empty($_FILES['selfie']['tmp_name'])) {
        echo json_encode(["status" => "NO_FILE"]);
        exit;
    }

    $dir = __DIR__ . "/../uploads/selfies/";
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $file = "selfie_" . $student_id . "_" . time() . ".jpg";
    $path = $dir . $file;

    if (!move_uploaded_file($_FILES['selfie']['tmp_name'], $path)) {
        echo json_encode(["status" => "UPLOAD_FAILED"]);
        exit;
    }

    $absolutePath = realpath($path);

    /* =============================
       PYTHON FACE VERIFY
    ============================= */
    /* =============================
    PYTHON FACE VERIFY
============================= */
$python = "C:\\Users\\231ct\\AppData\\Local\\Programs\\Python\\Python311\\python.exe";
$script = "C:\\wamp64\\www\\smart_attendance\\python\\verify_face.py";

$cmd = "\"$python\" \"$script\" \"$regno\" \"$absolutePath\" 2>&1";
$result = trim(shell_exec($cmd));

if ($result === "" || $result === null) {
    if(file_exists($path)) unlink($path); // Delete if python fails
    echo json_encode(["status" => "PYTHON_NOT_RETURNING"]);
    exit;
}

if ($result !== "MATCH") {
    if(file_exists($path)) unlink($path); // 🚩 DELETE FILE IF NOT A MATCH
    echo json_encode([
        "status" => "FACE_FAILED",
        "python_output" => $result,
        "regno_sent" => $regno
    ]);
    exit;
}

// If it reaches here, it is a MATCH. The file stays in the folder.


    /* =============================
       GET QR SESSION
    ============================= */
    $q = $conn->prepare("SELECT id, teacher_id FROM qr_sessions WHERE qr_token=?");
    $q->bind_param("s", $_SESSION['qr_token']);
    $q->execute();
    $qr = $q->get_result()->fetch_assoc();
    $q->close();

    if (!$qr) {
        unlink($path);
        echo json_encode(["status" => "QR_NOT_FOUND"]);
        exit;
    }

    $relPath = "uploads/selfies/$file";

    /* =============================
       INSERT ATTENDANCE
    ============================= */
    $insert = $conn->prepare("
        INSERT INTO attendance
        (StudentID, QRSessionID, Date, Time, Status, VerifiedBy,
         FaceVerified, SelfiePath, LocationLat, LocationLong,
         LocationVerified, DistanceMeters)
        VALUES (?, ?, CURDATE(), CURTIME(), 'Present', ?,
                1, ?, ?, ?, 1, ?)
    ");

    $distanceRounded = round($distance);

    $insert->bind_param(
        "iissddi",
        $student_id,
        $qr['id'],
        $qr['teacher_id'],
        $relPath,
        $lat,
        $lng,
        $distanceRounded
    );

    if (!$insert->execute()) {
        unlink($path);
        echo json_encode([
            "status" => "DB_ERROR",
            "error"  => $insert->error
        ]);
        exit;
    }

    $insert->close();

    echo json_encode([
        "status" => "SUCCESS",
        "message" => "Attendance Marked Present"
    ]);

} catch (Throwable $e) {

    echo json_encode([
        "status" => "PHP_ERROR",
        "error"  => $e->getMessage()
    ]);
}
?>
