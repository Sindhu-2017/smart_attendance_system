<?php
session_start();
require_once "../config.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin_login.php");
    exit();
}

/* ================= WORKING DAY CALCULATION ================= */
function calculateWorkingDays($conn, $calendar_id, $start, $end)
{
    $begin = new DateTime($start);
    $endDate = (new DateTime($end))->modify('+1 day');
    $daterange = new DatePeriod($begin, new DateInterval('P1D'), $endDate);

    $stmt = $conn->prepare("SELECT holiday_date FROM academic_holidays WHERE academic_calendar_id = ?");
    $stmt->bind_param("i", $calendar_id);
    $stmt->execute();
    $res = $stmt->get_result();

    $holidays = [];
    while ($row = $res->fetch_assoc()) { $holidays[] = $row['holiday_date']; }

    $workingDays = 0;
    foreach ($daterange as $date) {
        $formatted = $date->format("Y-m-d");
        if ($date->format("N") == 7) continue; 
        if (in_array($formatted, $holidays)) continue; 
        $workingDays++;
    }
    return $workingDays;
}

/* ================= AJAX HANDLING ================= */
if (isset($_GET['action'])) {
    $cal_id = (int)$_GET['cal_id'];
    if ($_GET['action'] == 'toggle') {
        $date = $_GET['date'];
        $check = $conn->query("SELECT id FROM academic_holidays WHERE academic_calendar_id=$cal_id AND holiday_date='$date'");
        
        if ($check->num_rows > 0) {
            $conn->query("DELETE FROM academic_holidays WHERE academic_calendar_id=$cal_id AND holiday_date='$date'");
            $status = 'working';
        } else {
            $conn->query("INSERT INTO academic_holidays (academic_calendar_id, holiday_date, reason) VALUES ($cal_id, '$date', 'Holiday')");
            $status = 'holiday';
        }
        
        $row = $conn->query("SELECT semester_start, semester_end FROM academic_calendar WHERE id=$cal_id")->fetch_assoc();
        $wd = calculateWorkingDays($conn, $cal_id, $row['semester_start'], $row['semester_end']);
        $conn->query("UPDATE academic_calendar SET working_days=$wd WHERE id=$cal_id");
        echo json_encode(['status' => $status, 'wd' => $wd]);
    }
    if ($_GET['action'] == 'get_events') {
        $res = $conn->query("SELECT holiday_date FROM academic_holidays WHERE academic_calendar_id=$cal_id");
        $events = [];
        while($r = $res->fetch_assoc()) {
            $events[] = ['start' => $r['holiday_date'], 'display' => 'background', 'backgroundColor' => '#ff4757'];
        }
        echo json_encode($events);
    }
    exit;
}

/* ================= POST ACTIONS ================= */
if (isset($_POST['save'])) {
    $stmt = $conn->prepare("INSERT INTO academic_calendar (academic_year, semester, semester_start, semester_end, working_days) VALUES (?, ?, ?, ?, 0)");
    $stmt->bind_param("ssss", $_POST['academic_year'], $_POST['semester'], $_POST['start_date'], $_POST['end_date']);
    $stmt->execute();
    $newId = $stmt->insert_id;
    $wd = calculateWorkingDays($conn, $newId, $_POST['start_date'], $_POST['end_date']);
    $conn->query("UPDATE academic_calendar SET working_days=$wd WHERE id=$newId");
}

if (isset($_POST['update'])) {
    $id = $_POST['id']; $start = $_POST['start_date']; $end = $_POST['end_date'];
    $conn->query("UPDATE academic_calendar SET semester_start='$start', semester_end='$end' WHERE id=$id");
    $wd = calculateWorkingDays($conn, $id, $start, $end);
    $conn->query("UPDATE academic_calendar SET working_days=$wd WHERE id=$id");
}

$result = $conn->query("SELECT * FROM academic_calendar ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Academic Management - Admin</title>
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js'></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap');
        
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: "Poppins", sans-serif; }
        body { height: 100vh; background: #000; color: white; overflow-x: hidden; }

        /* Background & Overlay */
        .background { position: fixed; inset: 0; background: url("../images/clg.jpg") center/cover no-repeat; filter: brightness(70%); z-index: -2; }
        .overlay { 
            position: fixed; inset: 0; 
            background: linear-gradient(-45deg, rgba(30,60,114,0.4), rgba(106,17,203,0.4), rgba(37,117,252,0.4));
            background-size: 400% 400%; animation: grad 12s ease infinite; z-index: -1; 
        }
        @keyframes grad { 0%{background-position:0% 50%} 50%{background-position:100% 50%} 100%{background-position:0% 50%} }

        /* Container */
        .container { width: 90%; max-width: 1200px; margin: 40px auto; position: relative; }

        /* Glass Box UI */
        .glass-card {
            background: rgba(255, 255, 255, 0.12); backdrop-filter: blur(15px);
            border-radius: 20px; padding: 30px; border: 1px solid rgba(255,255,255,0.2);
            box-shadow: 0 15px 35px rgba(0,0,0,0.4);
        }

        h2 { text-align: center; margin-bottom: 25px; font-weight: 600; letter-spacing: 1px; }

        /* Forms */
        .form-row { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin-bottom: 30px; }
        input, select { 
            height: 48px; padding: 0 15px; border-radius: 12px; border: none; 
            background: white; color: #333; font-weight: 500; outline: none;
        }
        
        /* Buttons */
        button, .btn-back { 
            padding: 0 20px; height: 48px; border-radius: 12px; border: none; 
            cursor: pointer; font-weight: 600; transition: 0.3s; 
        }
        .btn-add { background: #00d2ff; color: #000; }
        .btn-hols { background: rgba(255,255,255,0.2); color: white; border: 1px solid white; }
        .btn-update { background: #ffa502; color: white; }
        .btn-activate { background: #2ed573; color: white; }
        .btn-back { 
            background: rgba(0,0,0,0.3); color: white; text-decoration: none; 
            display: inline-flex; align-items: center; margin-bottom: 20px;
        }
        .btn-back:hover { background: #fff; color: #000; }

        /* Table */
        .table-container { margin-top: 20px; border-radius: 15px; overflow: hidden; background: rgba(0,0,0,0.3); }
        table { width: 100%; border-collapse: collapse; }
        th { background: rgba(0,0,0,0.5); padding: 15px; color: #00d2ff; font-size: 13px; text-transform: uppercase; }
        td { padding: 15px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .active-row { background: rgba(46, 213, 115, 0.1); }

        /* Modal */
        #calendarModal { display: none; position: fixed; inset: 0; z-index: 1000; background: rgba(0,0,0,0.9); backdrop-filter: blur(10px); padding: 20px; }
        .modal-content { background: #1e212d; margin: auto; padding: 25px; border-radius: 20px; width: 95%; max-width: 900px; position: relative; }
        .fc { color: #fff !important; }
        .fc-daygrid-day-number { color: #fff !important; text-decoration: none; padding: 5px !important; }
        .fc-col-header-cell-cushion { color: #aaa !important; text-decoration: none; }
    </style>
</head>
<body>

<div class="background"></div>
<div class="overlay"></div>

<div class="container">
    <a href="../admin_dashboard.php" class="btn-back"><i class="fas fa-arrow-left"></i> &nbsp; Back to Dashboard</a>

    <div class="glass-card">
        <h2>Academic Calendar Management</h2>

        <form method="POST" class="form-row">
            <input type="text" name="academic_year" placeholder="Year (e.g. 2025-26)" required>
            <select name="semester">
                <option value="Odd">Odd Semester</option>
                <option value="Even">Even Semester</option>
            </select>
            <input type="date" name="start_date" required title="Start Date">
            <input type="date" name="end_date" required title="End Date">
            <button name="save" class="btn-add"><i class="fas fa-plus"></i> Add Semester</button>
        </form>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Academic Year</th>
                        <th>Semester</th>
                        <th>Dates</th>
                        <th>Working Days</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <tr class="<?= $row['is_active'] ? 'active-row' : '' ?>">
                        <form method="POST">
                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                            <td><?= $row['academic_year'] ?></td>
                            <td><?= $row['semester'] ?></td>
                            <td>
                                <input type="date" name="start_date" value="<?= $row['semester_start'] ?>" style="height:35px; width:130px; font-size:12px;">
                                <input type="date" name="end_date" value="<?= $row['semester_end'] ?>" style="height:35px; width:130px; font-size:12px;">
                            </td>
                            <td><b id="wd-count-<?= $row['id'] ?>" style="color:#00d2ff; font-size:18px;"><?= $row['working_days'] ?></b></td>
                            <td>
                                <button type="button" class="btn-hols" onclick="openCalendar(<?= $row['id'] ?>, '<?= $row['semester_start'] ?>')">📅 Holidays</button>
                                <button name="update" class="btn-update">Update</button>
                                <?php if(!$row['is_active']): ?>
                                    <a href="?activate=<?= $row['id'] ?>"><button type="button" class="btn-activate">Activate</button></a>
                                <?php else: ?>
                                    <span style="color:#2ed573; font-weight:bold; font-size:12px;">[ ACTIVE ]</span>
                                <?php endif; ?>
                            </td>
                        </form>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="calendarModal">
    <div class="modal-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h3 style="color: #00d2ff;">Mark Academic Holidays</h3>
            <button onclick="closeCalendar()" style="background: #ff4757; color: white; height:35px;">Close ✖</button>
        </div>
        <div id='calendar'></div>
        <p style="margin-top:15px; font-size:12px; color:#aaa;"><i>* Click any date to toggle Holiday status. Sundays are fixed holidays.</i></p>
    </div>
</div>

<script>
let calendar;
function openCalendar(id, startDate) {
    document.getElementById('calendarModal').style.display = 'flex';
    const calendarEl = document.getElementById('calendar');
    if(calendar) calendar.destroy();
    calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        initialDate: startDate,
        height: '500px',
        events: `?action=get_events&cal_id=${id}`,
        dateClick: function(info) {
            if(new Date(info.dateStr).getUTCDay() === 0) return;
            fetch(`?action=toggle&cal_id=${id}&date=${info.dateStr}`)
                .then(res => res.json())
                .then(data => {
                    calendar.refetchEvents();
                    document.getElementById('wd-count-' + id).innerText = data.wd;
                });
        }
    });
    calendar.render();
}
function closeCalendar() { document.getElementById('calendarModal').style.display = 'none'; }
</script>
</body>
</html>