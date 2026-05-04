<?php
// faculty/generate_qr.php
session_start();
require_once __DIR__ . '/../config.php'; // <-- adjust if your config path differs
require_once __DIR__ . '/../includes/resolve_actual_faculty.php';

date_default_timezone_set('Asia/Kolkata');

// ---------------------------
// Access control
// ---------------------------
if (!isset($_SESSION['faculty_id'])) {
    header("Location: ../faculty_login.php");
    exit();
}

$teacher_id   = $_SESSION['faculty_id'];
$facultyName  = $_SESSION['faculty_name'] ?? '';
$facultyRole  = $_SESSION['faculty_role'] ?? '';
$facultyDept  = $_SESSION['faculty_department'] ?? '';
$tutorPriority = null;

$tp = $conn->prepare("
    SELECT tutor_priority
    FROM class_tutors
    WHERE faculty_id = ?
    LIMIT 1
");
$tp->bind_param("s", $teacher_id);
$tp->execute();
$tr = $tp->get_result()->fetch_assoc();
$tp->close();

if ($tr) {
    $tutorPriority = (int)$tr['tutor_priority']; // 1 = Primary, 2 = Secondary
}

// 🔑 Tutor flag (used for QR permissions)
$isTutor = ($tutorPriority !== null);
// ---------------------------
// HOD check
// ---------------------------
$isHOD = false;

$hod = $conn->prepare("
    SELECT id
    FROM department_heads
    WHERE faculty_id = ?
      AND is_active = 1
      AND (to_date IS NULL OR to_date >= CURDATE())
    LIMIT 1
");
$hod->bind_param("s", $teacher_id);
$hod->execute();
$hodRes = $hod->get_result();
if ($hodRes->fetch_assoc()) {
    $isHOD = true;
}
$hod->close();

// Secret key for encryption — define in config.php for production
if (!defined('QR_SECRET_KEY') || empty(QR_SECRET_KEY)) {
    // fallback (please set in config.php)
    define('QR_SECRET_KEY', 'fallback_change_this_to_real_secret_please_32chars');
}

// simple flash helpers
function flash_set($m){ $_SESSION['genqr_flash'] = $m; }
function flash_get(){ if(isset($_SESSION['genqr_flash'])){ $m=$_SESSION['genqr_flash']; unset($_SESSION['genqr_flash']); return $m; } return ''; }

// ---------------------------
// Upload directory (use existing folder uploads/qr_sessions)
// ---------------------------
$uploads_relative = 'uploads/qr_sessions'; // stored path in DB
$upload_dir = realpath(__DIR__ . '/../' . $uploads_relative);
if ($upload_dir === false) {
    die("Upload folder missing. Create: smart_attendance/{$uploads_relative} and make it writable.");
}
$upload_dir = rtrim($upload_dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

// ---------------------------
// Date & day order
// ---------------------------
$date = $_GET['date'] ?? date('Y-m-d');

$day_order = null;
$stmt = $conn->prepare("SELECT day_order FROM day_order WHERE date = ? LIMIT 1");
$stmt->bind_param("s", $date);
$stmt->execute();
$res = $stmt->get_result();
if ($r = $res->fetch_assoc()) $day_order = $r['day_order'];
$stmt->close();

// Fetch batches (VIEW PURPOSE - department based)
// ---------------------------
$batches = [];

if ($day_order) {
    $qb = $conn->prepare("
        SELECT DISTINCT t.batch
        FROM timetable t
        LEFT JOIN substitute_assignments s
          ON s.timetable_id = t.id
         AND s.date = ?
         AND s.hour = t.hour
        WHERE t.day_order = ?
          AND (
                t.teacher_id = ?
             OR s.substitute_faculty_id = ?
          )
        ORDER BY t.batch
    ");
    $qb->bind_param(
        "ssss",
        $date,
        $day_order,
        $teacher_id,
        $teacher_id
    );
    $qb->execute();

    $rb = $qb->get_result();
    while ($x = $rb->fetch_assoc()) {
        $batches[] = $x['batch'];
    }
    $qb->close();
}

// ---------------------------
// Selected batch (SAFE DEFAULT – ALWAYS DEFINE)
// ---------------------------
$selected_batch = $_GET['batch'] ?? null;

if ($selected_batch === null && !empty($batches)) {
    $selected_batch = $batches[0]; // fallback
}





// ---------------------------
// Time map (fixed)
// ---------------------------
$time_map = [
    '8to1' => [
        1 => ['08:00','09:00'],
        2 => ['09:00','09:50'],
        3 => ['10:00','10:55'],
        4 => ['11:05','12:05'],
        5 => ['12:05','13:00'],
    ],
    '10to4' => [
        1 => ['10:00','10:55'],
        2 => ['11:05','12:05'],
        3 => ['12:05','13:00'],
        4 => ['14:00','15:00'],
        5 => ['15:00','16:00'],
    ],
];
// ---------------------------
// Auto-pick batch ONLY if user did NOT select batch
// ---------------------------
if (
    (!isset($_GET['batch']) || $_GET['batch'] === '') &&
    !empty($batches) &&
    count($batches) > 1
) {
    $now = new DateTime('now', new DateTimeZone('Asia/Kolkata'));

    foreach ($batches as $b) {
        if (!isset($time_map[$b])) continue;

        foreach ($time_map[$b] as $h => [$st, $en]) {
            $start = new DateTime($date.' '.$st, new DateTimeZone('Asia/Kolkata'));
            $end   = new DateTime($date.' '.$en, new DateTimeZone('Asia/Kolkata'));

            if ($now >= $start && $now <= $end) {
                $selected_batch = $b;
                break 2;
            }
        }
    }
}


// ---------------------------
// Compute expiry: start + 30 minutes (cap at end)
// ---------------------------
function compute_expiry_fixed30($date_str, $batch, $hour, $time_map) {
    if (empty($batch) || !isset($time_map[$batch][$hour])) return null;
    [$start_hm, $end_hm] = $time_map[$batch][$hour];
    $start_dt = DateTime::createFromFormat('Y-m-d H:i', $date_str . ' ' . $start_hm);
    $end_dt   = DateTime::createFromFormat('Y-m-d H:i', $date_str . ' ' . $end_hm);
    if (!$start_dt || !$end_dt) return null;
    $expiry = (clone $start_dt)->modify('+30 minutes');
    if ($expiry > $end_dt) $expiry = $end_dt;
    return ['start' => $start_dt, 'end' => $end_dt, 'expiry' => $expiry];
}

// ---------------------------
// Encryption helpers (AES-256-CBC)
// ---------------------------
function encrypt_payload(string $plaintext): string {
    $key = hash('sha256', QR_SECRET_KEY, true);
    $iv = openssl_random_pseudo_bytes(16);
    $cipher = openssl_encrypt($plaintext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return base64_encode($iv) . ':' . base64_encode($cipher);
}
function decrypt_payload(string $token): ?string {
    $parts = explode(':', $token, 2);
    if (count($parts) !== 2) return null;
    $iv = base64_decode($parts[0]);
    $cipher = base64_decode($parts[1]);
    if ($iv === false || $cipher === false) return null;
    $key = hash('sha256', QR_SECRET_KEY, true);
    $plain = openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return $plain === false ? null : $plain;
}
// ---------------------------
// Resolve DISPLAY hour for swapped faculty
// ---------------------------
function resolveDisplayHour($conn, $timetable_id, $date, $faculty_id, $original_hour) {

    $q = $conn->prepare("
        SELECT *
        FROM faculty_hour_swaps
        WHERE date = ?
          AND (
                (timetable_id_1 = ? AND faculty_id_1 = ?)
             OR (timetable_id_2 = ? AND faculty_id_2 = ?)
          )
        LIMIT 1
    ");
   $q->bind_param(
    "sisis",
    $date,
    $timetable_id,
    $faculty_id,
    $timetable_id,
    $faculty_id
);

    $q->execute();
    $swap = $q->get_result()->fetch_assoc();
    $q->close();

    if (!$swap) {
        return $original_hour; // no swap
    }

    $other_tt_id = ($swap['timetable_id_1'] == $timetable_id)
        ? $swap['timetable_id_2']
        : $swap['timetable_id_1'];

    $h = $conn->prepare("SELECT hour FROM timetable WHERE id = ? LIMIT 1");
    $h->bind_param("i", $other_tt_id);
    $h->execute();
    $row = $h->get_result()->fetch_assoc();
    $h->close();

    return $row ? (int)$row['hour'] : $original_hour;
}
function resolveDisplaySubject($conn, $timetable_id, $date) {

    // Check if this timetable hour is swapped
    $q = $conn->prepare("
        SELECT timetable_id_1, timetable_id_2
        FROM faculty_hour_swaps
        WHERE date = ?
          AND (timetable_id_1 = ? OR timetable_id_2 = ?)
        LIMIT 1
    ");
    $q->bind_param("sii", $date, $timetable_id, $timetable_id);
    $q->execute();
    $swap = $q->get_result()->fetch_assoc();
    $q->close();

    // ✅ NO SWAP → original subject
    if (!$swap) {
        $s = $conn->prepare("
            SELECT subject_name, subject_code
            FROM timetable
            WHERE id = ?
        ");
        $s->bind_param("i", $timetable_id);
        $s->execute();
        return $s->get_result()->fetch_assoc();
    }

    // ✅ SWAPPED → get OTHER timetable subject
    $other_tt_id = ($swap['timetable_id_1'] == $timetable_id)
        ? $swap['timetable_id_2']
        : $swap['timetable_id_1'];

    $s = $conn->prepare("
        SELECT subject_name, subject_code
        FROM timetable
        WHERE id = ?
    ");
    $s->bind_param("i", $other_tt_id);
    $s->execute();
    return $s->get_result()->fetch_assoc();
}

    

// ---------------------------
// generate QR image — phpqrcode if present, otherwise simple PNG fallback
// ---------------------------
function generate_qr_image(string $data, string $outfile) {
    $lib = __DIR__ . '/../phpqrcode/qrlib.php';
    if (file_exists($lib)) {
        require_once $lib;
        QRcode::png($data, $outfile, QR_ECLEVEL_M, 6, 2);
        return file_exists($outfile);
    }
    // fallback: output token as text PNG (not a scannable QR)
    $img = imagecreatetruecolor(600, 600);
    $bg = imagecolorallocate($img, 255, 255, 255);
    $fg = imagecolorallocate($img, 0, 0, 0);
    imagefilledrectangle($img, 0, 0, 599, 599, $bg);
    imagestring($img, 3, 10, 10, $data, $fg);
    $ok = imagepng($img, $outfile);
    imagedestroy($img);
    return $ok;
}

// ---------------------------
// create single QR record
// ---------------------------
function create_single_qr($conn, $slot, $date, $time_map, $upload_dir, $uploads_relative, $teacher_for_insert) {
    $batch = $slot['batch'];
    $hour = resolveDisplayHour(
    $conn,
    $slot['id'],
    $date,
    $teacher_for_insert,
    (int)$slot['hour']
);

// 1️⃣ Check substitution
$sub = $conn->prepare("
    SELECT substitute_faculty_id
    FROM substitute_assignments
    WHERE timetable_id = ?
      AND date = ?
      AND hour = ?
    LIMIT 1
");
$sub->bind_param("isi", $slot['id'], $date, $hour);
$sub->execute();
$subRow = $sub->get_result()->fetch_assoc();
$sub->close();

if ($subRow) {
    // Substitution happened → ONLY substitute faculty allowed
    if ($subRow['substitute_faculty_id'] !== $teacher_for_insert) {
        return "QR blocked: Substitute faculty assigned for this hour.";
    }
} else {
    // 2️⃣ No substitution → check hour swap / normal timetable
    $actualFaculty = resolveActualFaculty(
        $conn,
        $slot['id'],
        $date,
        $hour
    );

    $actualFaculty = resolveActualFaculty(
    $conn,
    $slot['id'],
    $date,
    $hour
);

// ✅ FINAL AUTHORITY CHECK
if ($actualFaculty !== $teacher_for_insert) {
    return "QR blocked: You are not the handling faculty for this hour.";
}


    // Safety: if swap changed handling faculty
    if ($actualFaculty !== $teacher_for_insert) {
        return "QR blocked: Hour swap detected.";
    }
}



    $comp = compute_expiry_fixed30($date, $batch, $hour, $time_map);
    if (!$comp) return "Failed to compute times for hour {$hour} (batch {$batch}).";

    // prevent duplicate for same timetable_id + date
    $chk = $conn->prepare("SELECT id FROM qr_sessions WHERE timetable_id = ? AND DATE(created_at) = ? LIMIT 1");
    $ttid = (int)$slot['id'];
    $chk->bind_param("is", $ttid, $date);
    $chk->execute();
    $chkRes = $chk->get_result();
    if ($chkRes->fetch_assoc()) {
        $chk->close();
        return "QR already exists for hour {$hour} on {$date}.";
    }
    $chk->close();

    // ensure expiry not in past
    $now = new DateTime('now');
    if ($comp['expiry'] <= $now) {
        return "Cannot create QR for hour {$hour}: expiry already passed.";
    }

/* ---------------------------------
   FETCH CLASSROOM GPS (SAFE FIX)
----------------------------------*/
$class_lat = null;
$class_long = null;
$class_radius = null;

if (!empty($slot['classroom_ref'])) {

    $classroom_id = (int)$slot['classroom_ref'];

    $cc = $conn->prepare("
        SELECT Latitude, Longitude
        FROM classrooms
        WHERE ID = ?
        LIMIT 1
    ");
    $cc->bind_param("i", $classroom_id);
    $cc->execute();
    $cinfo = $cc->get_result()->fetch_assoc();
    $cc->close();

    if ($cinfo) {
        $class_lat  = (float)$cinfo['Latitude'];
        $class_long = (float)$cinfo['Longitude'];
        $class_radius = 400; // meters
    }
}



    // prepare encrypted payload (include timetable_id, hour, batch, subject, expires, classroom coords)
    $dispSub = resolveDisplaySubject(
    $conn,
    $slot['id'],
    $date,
    $teacher_for_insert
);

$payload = json_encode([
    'timetable_id' => (int)$slot['id'],
    'teacher_id'   => $teacher_for_insert,
    'subject_code' => $dispSub['subject_code'] ?? '',
    'subject_name' => $dispSub['subject_name'] ?? '',
    'hour'         => $hour,
    'batch'        => $batch,
    'expires_at'   => $comp['expiry']->format('Y-m-d H:i:s'),
    'issued_at'    => (new DateTime())->format('Y-m-d H:i:s'),
    'class_roomno' => $slot['classroom_id'] ?? '',
    'class_lat'    => $class_lat,
    'class_long'   => $class_long,
    'class_radius' => $class_radius
]);


    $encrypted = encrypt_payload($payload);

    $filename = "qr_" . preg_replace('/[^A-Za-z0-9_-]/','_', (string)$slot['id']) . "_" . time() . "_" . substr(md5($encrypted), 0, 8) . ".png";
    $fullpath = $upload_dir . $filename;
    $webpath = $uploads_relative . '/' . $filename; // store relative web path in DB

    if (!generate_qr_image($encrypted, $fullpath)) {
        return "Failed to generate QR image for hour {$hour}. Ensure phpqrcode library is installed in phpqrcode/qrlib.php for scannable QR images.";
    }

    $expires_at = $comp['expiry']->format('Y-m-d H:i:s');

    // Build INSERT dynamically and bind correctly
    $cols = [
        "teacher_id", "timetable_id", "department", "year", "batch", "day_order", "hour",
        "subject_name", "subject_code", "qr_token", "qr_path", "expires_at"
    ];
    $params = [
        (string)$teacher_for_insert,
        (string)$slot['id'],
        (string)($slot['department'] ?? ''),
        (string)($slot['year'] ?? ''),
        (string)($slot['batch'] ?? ''),
        (string)($slot['day_order'] ?? ''),
        (string)$hour,   // ← display hour

        (string)($dispSub['subject_name'] ?? ''),
(string)($dispSub['subject_code'] ?? ''),

        (string)$encrypted,
        (string)$webpath,
        (string)$expires_at
    ];
    $types = "ssssssssssss"; // 12 strings

    // if classroom coords exist, append extra columns & params
    if ($class_lat !== null && $class_long !== null && $class_radius !== null) {
        $cols[] = "classroom_lat";
        $cols[] = "classroom_long";
        $cols[] = "classroom_radius";
        $params[] = (float)$class_lat;
        $params[] = (float)$class_long;
        $params[] = (int)$class_radius;
        $types .= "ddi"; // double, double, integer
    }

    // build SQL — note we append created_at via NOW()
    $placeholders = array_fill(0, count($cols), "?");
    $sql = "INSERT INTO qr_sessions (" . implode(", ", $cols) . ", created_at) VALUES (" . implode(", ", $placeholders) . ", NOW())";

    $ins = $conn->prepare($sql);
    if (!$ins) {
        if (file_exists($fullpath)) @unlink($fullpath);
        return "Database prepare error: " . $conn->error;
    }

    // bind dynamically (mysqli requires references)
    $bind_params = [];
    $bind_params[] = $types;
    $refs = [];
    foreach ($params as $k => $v) {
        // ensure correct type casting; store into refs so we can pass by reference
        if (is_int($v)) $refs[$k] = $v;
        elseif (is_float($v) || is_double($v)) $refs[$k] = $v;
        else $refs[$k] = $v;
        $bind_params[] = & $refs[$k];
    }

    call_user_func_array([$ins, 'bind_param'], $bind_params);

    if ($ins->execute()) {
        $ins->close();
        return "QR created for hour {$hour} (expires {$expires_at}).";
    } else {
        if (file_exists($fullpath)) @unlink($fullpath);
        $err = $conn->error;
        $ins->close();
        return "Database error creating QR for hour {$hour}: $err";
    }
}

// ---------------------------
// POST handling: create single / all
// ---------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // create single

    if (isset($_POST['create_qr'])) {
        $timetable_id = (int) ($_POST['timetable_id'] ?? 0);
        $s = $conn->prepare("SELECT * FROM timetable WHERE id = ? LIMIT 1");
        $s->bind_param("i", $timetable_id);
        $s->execute();
        $res = $s->get_result();
        $slot = $res->fetch_assoc();
        $s->close();

        if (!$slot) {
            flash_set("Selected slot not found.");
            header("Location: generate_qr.php?date=" . urlencode($date) . "&batch=" . urlencode($selected_batch));
            exit();
        }
// 🔐 SUBSTITUTE RULE (CORRECT PLACE)
$subCheck = $conn->prepare("
    SELECT substitute_faculty_id
    FROM substitute_assignments
    WHERE timetable_id = ?
      AND date = ?
      AND hour = ?
    LIMIT 1
");
$displayHour = resolveDisplayHour(
    $conn,
    $slot['id'],
    $date,
    $teacher_id,
    (int)$slot['hour']
);

$subCheck->bind_param("isi", $slot['id'], $date, $displayHour);

$subCheck->execute();
$subRow = $subCheck->get_result()->fetch_assoc();
$subCheck->close();

if ($subRow && $subRow['substitute_faculty_id'] !== $teacher_id) {
    flash_set("QR blocked. Substitute faculty assigned for this hour.");
    header("Location: generate_qr.php?date=" . urlencode($date) . "&batch=" . urlencode($selected_batch));
    exit();
}

        $msg = create_single_qr($conn, $slot, $date, $time_map, $upload_dir, $uploads_relative, $teacher_id);
        flash_set($msg);
        header("Location: generate_qr.php?date=" . urlencode($date) . "&batch=" . urlencode($selected_batch));
        exit();
    }

    // create all
    if (isset($_POST['create_all'])) {
        if (!$assigned_department || !$assigned_year || !$selected_batch || !$day_order) {
            flash_set("Missing data to generate all QR sessions.");
            header("Location: generate_qr.php?date=" . urlencode($date) . "&batch=" . urlencode($selected_batch));
            exit();
        }

        if ($isTutor) {
    // 🧑‍🏫 Tutor → full class view
    $q = $conn->prepare("
        SELECT * FROM timetable
        WHERE department = ?
          AND year = ?
          AND batch = ?
          AND day_order = ?
        ORDER BY hour ASC
    ");
    $q->bind_param("ssss", $assigned_department, $assigned_year, $selected_batch, $day_order);

} else {
    // 👩‍🏫 Subject / Substitute faculty → own hours only
    $q = $conn->prepare("
        SELECT t.*
        FROM timetable t
        LEFT JOIN substitute_assignments s
          ON s.timetable_id = t.id
         AND s.date = ?
         AND s.hour = t.hour
        WHERE t.day_order = ?
          AND t.batch = ?
          AND (
                t.teacher_id = ?
             OR s.substitute_faculty_id = ?
          )
        ORDER BY t.hour ASC
    ");
    $q->bind_param(
        "sssss",
        $date,
        $day_order,
        $selected_batch,
        $teacher_id,
        $teacher_id
    );
}

        $q->execute();
        $r = $q->get_result();
        $slots_for_all = [];
        while ($rw = $r->fetch_assoc()) $slots_for_all[] = $rw;
        $q->close();

        if (empty($slots_for_all)) {
            flash_set("No slots found for generating QR.");
            header("Location: generate_qr.php?date=" . urlencode($date) . "&batch=" . urlencode($selected_batch));
            exit();
        }

        $messages = [];
        foreach ($slots_for_all as $slot) {
            $messages[] = create_single_qr($conn, $slot, $date, $time_map, $upload_dir, $uploads_relative, $teacher_id);
        }
        flash_set(implode(" | ", $messages));
        header("Location: generate_qr.php?date=" . urlencode($date) . "&batch=" . urlencode($selected_batch));
        exit();
    }
}

// Load slots for display (ONLY ACTUAL FACULTY HOURS)
// ---------------------------
$slots = [];

if ($selected_batch && $day_order) {

    // Load all slots for the class (do NOT filter here)
    $q = $conn->prepare("
        SELECT 
            t.*,
            s.substitute_faculty_id
        FROM timetable t
        LEFT JOIN substitute_assignments s
          ON s.timetable_id = t.id
         AND s.date = ?
         AND s.hour = t.hour
        WHERE t.day_order = ?
          AND t.batch = ?
        ORDER BY t.hour ASC
    ");
    $q->bind_param("sss", $date, $day_order, $selected_batch);
    $q->execute();
    $r = $q->get_result();

    while ($rw = $r->fetch_assoc()) {

        // 🔑 CORE FILTER: who actually handles this hour?
        $actualFaculty = resolveActualFaculty(
            $conn,
            $rw['id'],
            $date,
            (int)$rw['hour']
        );

        // ✅ Show ONLY if this faculty handles the hour
       // ✅ Allow subject faculty across departments
$displayHour = resolveDisplayHour(
    $conn,
    $rw['id'],
    $date,
    $teacher_id,
    (int)$rw['hour']
);

$actualFaculty = resolveActualFaculty(
    $conn,
    $rw['id'],
    $date,
    $displayHour
);

if ($actualFaculty === $teacher_id) {

    // calculate swapped / normal display hour
    $rw['display_hour'] = resolveDisplayHour(
        $conn,
        $rw['id'],
        $date,
        $teacher_id,
        (int)$rw['hour']
    );

    $slots[] = $rw;
}


    }
    $q->close();
}


// ---------------------------
// Recent QR sessions for this teacher
// ---------------------------
$recent_qrs = [];
$q = $conn->prepare("SELECT * FROM qr_sessions WHERE teacher_id = ? ORDER BY created_at DESC LIMIT 30");
$q->bind_param("s", $teacher_id);
$q->execute();
$res = $q->get_result();
while ($rw = $res->fetch_assoc()) $recent_qrs[] = $rw;
$q->close();

?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Generate QR – Tutor</title>
<style>
    body, html {
        margin: 0;
        padding: 0;
        height: 100%;
        width: 100%;
        font-family: "Poppins", sans-serif;
        background: #0d1117; /* FULL DARK */
        color: #e6edf3;
    }

    /* REMOVE OLD BACKGROUND */
    .background, .overlay {
        display: none !important;
    }

    /* SIDEBAR */
    .sidebar {
        position: fixed;
        left: 0;
        top: 0;
        width: 260px;
        height: 100%;
        background: #161b22;
        border-right: 1px solid #30363d;
        padding-top: 30px;
    }

    .sidebar h2 {
        color: #e6edf3;
        text-align: center;
        margin-bottom: 12px;
        font-weight: 600;
        font-size: 20px;
    }

    .sidebar .user {
        text-align: center;
        color: #e6edf3;
        opacity: .95;
        margin-bottom: 16px;
    }

    .sidebar a {
        display: block;
        margin: 12px 20px;
        padding: 12px 18px;
        border-radius: 8px;
        background: #21262d;
        color: #e6edf3;
        text-decoration: none;
        border: 1px solid #30363d;
        transition: .25s ease;
    }

    .sidebar a:hover,
    .sidebar a.active {
        background: #2ea043; /* green hover */
        border-color: #3fb950;
        color: white;
        transform: scale(1.02);
    }

    /* CONTENT */
    .content {
        margin-left: 280px;
        padding: 30px;
        color: #e6edf3;
    }

    h2, h3 {
        font-weight: 600;
        margin-bottom: 10px;
    }

    .card {
        background: #21262d;
        border: 1px solid #30363d;
        padding: 16px;
        border-radius: 10px;
        margin-bottom: 18px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        color: #e6edf3;
    }

    th {
        background: #161b22;
        border-bottom: 1px solid #30363d;
        padding: 10px;
    }

    td {
        border-bottom: 1px solid #30363d;
        padding: 10px;
    }

    tr:hover {
        background: #1c2128;
    }

    .qr {
        width: 120px;
        height: 120px;
        background: #fff;
        border-radius: 6px;
        object-fit: contain;
    }

    input[type=date], select {
        padding: 8px;
        border-radius: 6px;
        border: 1px solid #30363d;
        background: #161b22;
        color: #e6edf3;
    }

    .btn {
        padding: 8px 14px;
        background: #238636; /* Github green */
        border: 1px solid #2ea043;
        border-radius: 6px;
        color: white;
        cursor: pointer;
        transition: .25s ease;
    }

    .btn:hover {
        background: #2ea043;
    }

    .btn.danger {
        background: #da3633;
        border-color: #f85149;
    }

    .btn.danger:hover {
        background: #f85149;
    }

    .small {
        color: #8b949e;
        font-size: 0.9rem;
    }
</style>

</head>
<body>
<div class="background"></div>
<div class="overlay"></div>

<div class="sidebar">
    <h2>Faculty Panel</h2>

    <div class="user">
        <?= htmlspecialchars($facultyName) ?><br>
        <small><?= htmlspecialchars($facultyRole) ?></small>
    </div>

    <a href="faculty_dashboard.php">Dashboard</a>
    <?php if ($isHOD): ?>
    <a href="hod_assign_substitute.php">HOD – Assign Substitute</a>
<?php endif; ?>
<a href="generate_qr.php" class="active">Generate QR</a>



<a href="view_attendance.php">
    <?= $isHOD ? 'View Attendance (Department)' : 'View Attendance' ?>
</a>

<?php if ($tutorPriority === 1 || $tutorPriority === 2): ?>
    <a href="../admin/tutor/view_timetable.php">View Timetable</a>
     <a href="../admin/tutor/interchange_hours.php">Interchange Hours</a>
     <a href="today_incharge_timetable.php">
    Today’s Timetable
</a>
<?php endif; ?>

<?php if ($tutorPriority === 1): ?>
    <hr>
    <a href="../admin/tutor/set_subject_teacher.php">Assign Subject Teacher</a>
    <a href="../admin/tutor/insert_timetable.php">Insert Timetable</a>
    <a href="../admin/tutor/set_day_order.php">Set Day Order</a>
<?php endif; ?>


    <br>
    <a href="../login.html">Logout</a>
</div>


<div class="content">
    <h2>Generate QR for Class Period</h2>

    <?php if ($m = flash_get()): ?>
        <div class="card"><?= htmlspecialchars($m) ?></div>
    <?php endif; ?>

    <div class="card">
        <form method="get" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
            <label for="date">Select date:</label>
            <input type="date" id="date" name="date" value="<?= htmlspecialchars($date) ?>">
            <label for="batch">Batch:</label>
            <select id="batch" name="batch">
                <?php if (!empty($batches)): ?>
                    <?php foreach ($batches as $b): ?>
                        <option value="<?= htmlspecialchars($b) ?>" <?= ($selected_batch === $b) ? 'selected':'' ?>><?= htmlspecialchars($b) ?></option>
                    <?php endforeach; ?>
                <?php else: ?>
                    <option value="">No batches</option>
                <?php endif; ?>
            </select>
            <button class="btn" type="submit">Load Slots</button>
        </form>

        <hr>

        <div class="small">
            <strong>Date:</strong> <?= htmlspecialchars($date) ?> |
            <strong>Day Order:</strong> <?= $day_order ? htmlspecialchars($day_order) : "<span style='color:#ff8a8a'>Not Set</span>" ?>
        </div>
    </div>

    <?php if ($day_order && empty($slots)): ?>
        <div class="card">No timetable slots found for your assigned class on this date/batch.</div>
    <?php endif; ?>

    <?php if (!empty($slots)): ?>
    <div class="card">
        <form method="post" action="generate_qr.php?date=<?= urlencode($date) ?>&batch=<?= urlencode($selected_batch) ?>" onsubmit="return confirm('Generate QR for all slots for this date? This will skip slots that already have QR for the same date.');">
            <button class="btn" name="create_all" type="submit">Generate QR For All Slots (Fixed 30-min expiry from scheduled start)</button>
        </form>

        <hr>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Dept</th>
                    <th>Year</th>
                    <th>Batch</th>
                    <th>Hour</th>
                    <th>Subject</th>
                    <th>Scheduled Start</th>
                    <th>Scheduled End</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php $i = 1; foreach ($slots as $s):
                $times = compute_expiry_fixed30(
    $date,
    $s['batch'],
    (int)$s['display_hour'],
    $time_map
);

                $start_label = $times ? $times['start']->format('H:i') : '-';
                $end_label   = $times ? $times['end']->format('H:i') : '-';
            ?>
            <?php

$canGenerate = false;
$displayHour = (int)$s['display_hour'];

if (isset($time_map[$s['batch']][$displayHour])) {

    [$st, $en] = $time_map[$s['batch']][$displayHour];
    $now = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
    $end = new DateTime($date . ' ' . $en, new DateTimeZone('Asia/Kolkata'));

    if ($now <= $end) {

        /* 🥇 1. SUBSTITUTE CHECK */
        $sub = $conn->prepare("
            SELECT substitute_faculty_id
            FROM substitute_assignments
            WHERE timetable_id = ?
              AND date = ?
              AND hour = ?
            LIMIT 1
        ");
        $sub->bind_param("isi", $s['id'], $date, $displayHour);
        $sub->execute();
        $subRow = $sub->get_result()->fetch_assoc();
        $sub->close();

        if ($subRow) {
            // ✅ ONLY substitute can generate
            if ($subRow['substitute_faculty_id'] === $teacher_id) {
                $canGenerate = true;
            }

        } else {

            /* 🥈 2. SWAP / NORMAL HANDLING */
            $actualFaculty = resolveActualFaculty(
                $conn,
                $s['id'],
                $date,
                $displayHour
            );

            if ($actualFaculty === $teacher_id) {
                $canGenerate = true;
            }
        }
    }
}


?>

                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= htmlspecialchars($s['department']) ?></td>
                    <td><?= htmlspecialchars($s['year']) ?></td>
                    <td><?= htmlspecialchars($s['batch']) ?></td>
                    <td><?= htmlspecialchars($s['display_hour']) ?></td>

                    <td style="text-align:left; padding-left:12px;"><?php
$dispSub = resolveDisplaySubject(
    $conn,
    $s['id'],
    $date,
    $teacher_id
);
?>
<?= htmlspecialchars($dispSub['subject_name'] . " (" . $dispSub['subject_code'] . ")") ?>
</td>
                    <td><?= $start_label ?></td>
                    <td><?= $end_label ?></td>
                    <td>
                        <form method="post" action="generate_qr.php?date=<?= urlencode($date) ?>&batch=<?= urlencode($selected_batch) ?>">
                            <input type="hidden" name="timetable_id" value="<?= htmlspecialchars($s['id']) ?>">
                        

                            <?php if ($canGenerate): ?>
    <button class="btn" name="create_qr" type="submit">Generate</button>
<?php else: ?>
    <span class="small" style="color:#ff8a8a">
        QR window closed
    </span>
<?php endif; ?>


                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- Recent QR sessions -->
    <div class="card">
        <h3>Your Recent QR Sessions</h3>

        <?php if (empty($recent_qrs)): ?>
            <p>No QR sessions created yet.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Class</th>
                        <th>Hour</th>
                        <th>Subject</th>
                        <th>Token</th>
                        <th>Expires</th>
                        <th>QR</th>
                        <!--<th>Revoke</th>-->
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($recent_qrs as $rq):
                    $expired = (new DateTime($rq['expires_at'])) < new DateTime();
                    $img_rel = $rq['qr_path'] ?? '';
                    $full = realpath(__DIR__ . '/../' . $img_rel);
                    $web = '../' . $img_rel;
                ?>
                    <tr>
                        <td><?= (int)$rq['id'] ?></td>
                        <td><?= htmlspecialchars($rq['department'] . " Yr " . $rq['year'] . " (" . $rq['batch'] . ")") ?></td>
                        <td><?= htmlspecialchars($rq['hour']) ?></td>
                        <td><?= htmlspecialchars($rq['subject_name'] . " (" . $rq['subject_code'] . ")") ?></td>
                        <td><?= htmlspecialchars(substr($rq['qr_token'], 0, 14)) ?>…</td>
                        <td><?= htmlspecialchars($rq['expires_at']) ?> <?= $expired ? "<span style='color:#ff8a8a'>(expired)</span>" : "" ?></td>
                        <td>
                            <?php if ($full && file_exists($full)): ?>
                                <img src="<?= htmlspecialchars($web) ?>" alt="QR" class="qr">
                            <?php else: ?>
                                <em>Missing</em>
                            <?php endif; ?>
                        </td>
                       <!-- <td>
                            <form method="post" style="display:inline" action="revoke_qr.php">
                                <input type="hidden" name="qr_id" value="<?= (int)$rq['id'] ?>">
                                <button class="btn danger" name="revoke_qr" type="submit">Revoke</button>
                            </form>
                        </td>-->
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

</div>
</body>
</html>