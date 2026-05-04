<?php
session_start();
require_once __DIR__ . '/../../config.php';

/* ---------------------------
   Access control (Tutor only)
----------------------------*/
if (!isset($_SESSION['faculty_id']) || ($_SESSION['faculty_role'] ?? '') !== 'Tutor') {
    header('Location: ../../faculty_login.php');
    exit();
}

$facultyID   = $_SESSION['faculty_id'];
$facultyName = $_SESSION['faculty_name'] ?? '';
$facultyRole = $_SESSION['faculty_role'] ?? '';
$tutorPriority = null;

$tp = $conn->prepare("SELECT tutor_priority FROM class_tutors WHERE faculty_id = ? LIMIT 1");
$tp->bind_param("s", $facultyID);
$tp->execute();
$r = $tp->get_result()->fetch_assoc();
$tp->close();

if ($r) {
    $tutorPriority = (int)$r['tutor_priority'];
}

/* ---------------------------
   Flash helpers
----------------------------*/
function flash($msg, $type = 'success') {
    $_SESSION['setdo_flash'] = $msg;
    $_SESSION['setdo_flash_type'] = $type;
}
function get_flash() {
    if (!empty($_SESSION['setdo_flash'])) {
        $m = $_SESSION['setdo_flash'];
        $t = $_SESSION['setdo_flash_type'] ?? 'success';
        unset($_SESSION['setdo_flash'], $_SESSION['setdo_flash_type']);
        return ['msg' => $m, 'type' => $t];
    }
    return null;
}

$orders = ['I','II','III','IV','V','VI'];

/* ---------------------------
   EDIT MODE
----------------------------*/
$edit_date = $_GET['edit_date'] ?? ($_POST['edit_date'] ?? '');
$edit_day_order = '';

if ($edit_date !== '') {
    $stmt = $conn->prepare("SELECT day_order FROM day_order WHERE date = ? LIMIT 1");
    $stmt->bind_param("s", $edit_date);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($row) { $edit_day_order = $row['day_order']; }
}

/* ---------------------------
   HANDLE DELETE
----------------------------*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_day_order'])) {
    $date = trim($_POST['delete_date'] ?? '');
    $stmt = $conn->prepare("DELETE FROM day_order WHERE date = ?");
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $stmt->close();
    flash("Day order deleted for $date.");
    header('Location: set_day_order.php');
    exit();
}

/* ---------------------------
   HANDLE SAVE / UPDATE
----------------------------*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_day_order'])) {
    $date      = trim($_POST['date'] ?? '');
    $day_order = trim($_POST['day_order'] ?? '');
    $edit_date_val = trim($_POST['edit_date'] ?? '');

    if ($date === '') {
        flash('Please select a date.', 'error');
        header('Location: set_day_order.php');
        exit();
    }

    // 1. Sunday Check
    if (date('N', strtotime($date)) == 7) {
        flash("⚠ Cannot set Day Order for Sundays.", "error");
        header('Location: set_day_order.php');
        exit();
    }

    // 2. Holiday Table Check
    $h_stmt = $conn->prepare("SELECT reason FROM academic_holidays WHERE holiday_date = ? LIMIT 1");
    $h_stmt->bind_param("s", $date);
    $h_stmt->execute();
    $h_res = $h_stmt->get_result();
    if ($h_row = $h_res->fetch_assoc()) {
        flash("⚠ Cannot set Day Order. $date is a holiday: " . $h_row['reason'], "error");
        $h_stmt->close();
        header('Location: set_day_order.php');
        exit();
    }
    $h_stmt->close();

    $chk = $conn->prepare("SELECT 1 FROM day_order WHERE date=?");
    $chk->bind_param("s", $date);
    $chk->execute();
    $exists = $chk->get_result()->num_rows > 0;
    $chk->close();

    if ($exists && $edit_date_val === '') {
        flash("⚠ Day order already set for $date. Use EDIT or DELETE.", "error");
    } elseif ($exists && $edit_date_val !== '') {
        $stmt = $conn->prepare("UPDATE day_order SET day_order = ?, created_at = NOW() WHERE date = ?");
        $stmt->bind_param("ss", $day_order, $date);
        $stmt->execute();
        $stmt->close();
        flash("Day order updated for $date.");
    } else {
        $stmt = $conn->prepare("INSERT INTO day_order (`date`, `day_order`, created_at) VALUES (?, ?, NOW())");
        $stmt->bind_param("ss", $date, $day_order);
        $stmt->execute();
        $stmt->close();
        flash("Day order saved for $date.");
    }
    header('Location: set_day_order.php');
    exit();
}

$recent = [];
$q = $conn->query("SELECT `date`, `day_order`, `created_at` FROM day_order ORDER BY `date` DESC LIMIT 30");
while ($r = $q->fetch_assoc()) { $recent[] = $r; }
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Set Day Order - Tutor</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
    body, html { margin: 0; padding: 0; height: 100%; width: 100%; font-family: "Poppins", sans-serif; background: #0d1117; color: #e6edf3; }
    .sidebar { position: fixed; left: 0; top: 0; width: 260px; height: 100%; background: #161b22; border-right: 1px solid #30363d; padding-top: 26px; }
    .sidebar h2 { text-align: center; color: #e6edf3; font-size: 20px; margin-bottom: 10px; }
    .sidebar .user { text-align: center; color: #e6edf3; opacity: .85; margin-bottom: 16px; font-size: 14px; }
    .sidebar a { display: block; margin: 8px 14px; padding: 10px 12px; color: #e6edf3; text-decoration: none; background: #21262d; border: 1px solid #30363d; border-radius: 8px; font-size: 14px; }
    .sidebar a:hover, .sidebar a.active { background: #238636; border-color: #3fb950; }
    .content { margin-left: 300px; padding: 32px; min-height: 100vh; }
    .flash { padding: 12px; border-radius: 6px; margin-bottom: 14px; border-left: 4px solid; }
    .flash.success { background: #238636; border-color: #3fb950; }
    .flash.error { background: #8e1f1f; border-color: #f85149; }
    .card { background: #161b22; padding: 18px; border-radius: 10px; border: 1px solid #30363d; margin-bottom: 22px; }
    label { display:block; margin-top:12px; font-weight:600; font-size: 14px; }
    input[type=date], select { width:100%; padding:10px; margin-top:6px; border-radius:6px; background:#0d1117; border:1px solid #30363d; color:#e6edf3; box-sizing: border-box; }
    button { margin-top:16px; padding:10px 18px; background:#238636; border:1px solid #3fb950; color:#fff; border-radius:6px; cursor: pointer; }
    table { width:100%; border-collapse:collapse; margin-top:14px; font-size: 14px; }
    th, td { padding:12px; border-bottom:1px solid #30363d; text-align:center; }
    th { color: #8b949e; }
</style>
</head>
<body>

<div class="sidebar">
    <h2>Faculty Panel</h2>
    <div class="user">
        <?= htmlspecialchars($facultyName) ?><br>
        <small><?= htmlspecialchars($facultyRole) ?></small>
    </div>
    <a href="../../faculty/faculty_dashboard.php">Dashboard</a>
    <a href="../../faculty/generate_qr.php">Generate QR</a>
    <a href="../../faculty/view_attendance.php">View Attendance</a>
    <a href="view_timetable.php">View Timetable</a>
    <a href="../tutor/interchange_hours.php">Interchange Hours</a>
    <a href="../../faculty/today_incharge_timetable.php">Today's Timetable</a>
    <?php if ($tutorPriority === 1): ?>
        <hr style="border:none; height:1px; background:#30363d; margin:12px 14px;">
        <a href="set_subject_teacher.php">Assign Subject Faculty</a>
        <a href="insert_timetable.php">Insert Timetable</a>
        <a href="set_day_order.php" class="active">Set Day Order</a>
    <?php endif; ?>
    <a href="../../login.html">Logout</a>
</div>

<div class="content">
    <h1>Set Day Order (Tutor)</h1>

    <?php if ($flash = get_flash()): ?>
        <div class="flash <?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="card">
        <form method="post" action="set_day_order.php">
            <input type="hidden" name="edit_date" value="<?= htmlspecialchars($edit_date) ?>">
            <label>Select date</label>
            <input type="date" name="date" value="<?= htmlspecialchars($edit_date) ?>" <?= $edit_date ? 'readonly' : '' ?> required>
            <label>Select Day Order</label>
            <select name="day_order" required>
                <option value="">-- Select Day Order --</option>
                <?php foreach ($orders as $o): ?>
                    <option value="<?= $o ?>" <?= ($edit_day_order === $o) ? 'selected' : '' ?>><?= $o ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" name="save_day_order">Save Day Order</button>
        </form>
    </div>

    <div class="card">
        <h2>Recently saved day orders</h2>
        <table>
            <thead>
                <tr><th>Date</th><th>Day Order</th><th>Saved At</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php foreach ($recent as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['date']) ?></td>
                    <td><?= htmlspecialchars($r['day_order']) ?></td>
                    <td><?= htmlspecialchars($r['created_at']) ?></td>
                    <td>
                        <a href="set_day_order.php?edit_date=<?= urlencode($r['date']) ?>" style="color:#58a6ff;">Edit</a>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Delete this day order?');">
                            <input type="hidden" name="delete_date" value="<?= $r['date'] ?>">
                            <button type="submit" name="delete_day_order" style="background:none;border:none;color:#f85149;cursor:pointer;">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>