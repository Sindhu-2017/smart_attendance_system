<?php
session_start();
require_once __DIR__ . '/../config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Fetch Degrees for the filter
$degrees = [];
$dq = $conn->query("SELECT DISTINCT Degree FROM departments ORDER BY Degree");
while ($r = $dq->fetch_assoc()) $degrees[] = $r['Degree'];

$tab = $_GET['tab'] ?? 'daily';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Reports — Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { height: 100vh; overflow-x: hidden; background: #000; color: white; }
        
        .background { position: fixed; inset: 0; background: url("../images/clg.jpg") center/cover no-repeat; filter: brightness(40%); z-index: -2; }
        .overlay { position: fixed; inset: 0; background: rgba(0, 0, 0, 0.3); z-index: -1; }

        .sidebar {
            position: fixed; width: 280px; height: 100%;
            background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(15px);
            border-right: 1px solid rgba(255, 255, 255, 0.2);
            display: flex; flex-direction: column; z-index: 1000;
        }
        .sidebar-header { padding: 40px 20px; text-align: center; }
        .sidebar-header h2 { color: #fff; font-size: 26px; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; }

        .menu-scroll { flex-grow: 1; overflow-y: auto; padding: 10px 15px; }
        .nav-item { margin-bottom: 12px; }
        .nav-link, .dropdown-btn {
            display: flex; align-items: center; width: 100%; padding: 14px 18px;
            border: none; border-radius: 12px; background: rgba(255, 255, 255, 0.1);
            color: #fff; font-size: 16px; font-weight: 500; cursor: pointer;
            transition: 0.3s; text-decoration: none;
        }
        .nav-link i, .dropdown-btn i:first-child { width: 30px; font-size: 20px; margin-right: 12px; color: #00d2ff; }
        .chevron { margin-left: auto; font-size: 14px; transition: transform 0.3s; }
        .nav-link:hover, .dropdown-btn:hover { background: #00d2ff; color: #000; font-weight: 600; }
        
        .dropdown-container { max-height: 0; overflow: hidden; transition: max-height 0.4s ease-out; background: rgba(255, 255, 255, 0.05); border-radius: 10px; margin-top: 5px; }
        .dropdown-container a { display: block; padding: 12px 15px 12px 55px; color: #eee; font-size: 15px; text-decoration: none; transition: 0.2s; }
        .dropdown-container a:hover { color: #00d2ff; padding-left: 65px; }
        
        .active-btn { background: #00d2ff !important; color: #000 !important; }
        .sidebar-footer { padding: 25px 20px; }
        .logout-btn {
            display: flex; align-items: center; justify-content: center; width: 100%;
            padding: 15px; border-radius: 12px; background: #ff4757; color: white;
            text-decoration: none; font-weight: 700; font-size: 18px;
        }

        .content { margin-left: 280px; padding: 40px; }
        h1 { font-size: 32px; margin-bottom: 25px; }
        .tabs { display: flex; gap: 10px; margin-bottom: 25px; }
        .tabs a { padding: 12px 24px; background: rgba(255,255,255,0.1); text-decoration: none; color: white; border-radius: 10px; transition: 0.3s; }
        .tabs a.active { background: #00d2ff; color: #000; font-weight: 700; }
        
        .box { background: rgba(255, 255, 255, 0.1); padding: 25px; border-radius: 15px; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1); }
        form { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; align-items: end; }
        .form-group { display: flex; flex-direction: column; gap: 5px; }
        label { font-size: 11px; color: #00d2ff; text-transform: uppercase; font-weight: 600; }
        input, select { height: 40px; padding: 0 10px; border-radius: 8px; border: none; background: white; color: #333; }
        
        .btn { height: 40px; padding: 0 15px; background: #00d2ff; border: none; border-radius: 8px; color: #000; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 5px; }
        
        .table-container { background: rgba(0, 0, 0, 0.4); border-radius: 15px; overflow: hidden; margin-top: 20px; border: 1px solid rgba(255,255,255,0.1); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.05); }
        th { background: rgba(0,0,0,0.6); color: #00d2ff; font-size: 13px; text-transform: uppercase; }
        .present { color: #2ecc71; font-weight: 700; }
        .absent { color: #e74c3c; font-weight: 700; }
    </style>
</head>
<body>

<div class="background"></div>
<div class="overlay"></div>

<nav class="sidebar">
    <div class="sidebar-header"><h2>Admin Panel</h2></div>
    <div class="menu-scroll">
        <div class="nav-item">
            <button class="dropdown-btn"><i class="fas fa-building"></i> Departments <i class="fas fa-chevron-down chevron"></i></button>
            <div class="dropdown-container">
                <a href="departments/add_department.php">Add Department</a>
                <a href="departments/view_departments.php">View Departments</a>
            </div>
        </div>
        <div class="nav-item">
            <button class="dropdown-btn"><i class="fas fa-chalkboard-teacher"></i> Faculty <i class="fas fa-chevron-down chevron"></i></button>
            <div class="dropdown-container">
                <a href="faculty/faculty_excel.php">Add Faculty</a>
                <a href="view_faculty_department.php">View Faculty</a>
                <a href="assign_hod.php">Assign HoD</a>
                <a href="view_hods.php">View HoDs</a>
            </div>
        </div>
        <div class="nav-item">
            <button class="dropdown-btn"><i class="fas fa-user-graduate"></i> Students <i class="fas fa-chevron-down chevron"></i></button>
            <div class="dropdown-container">
                <a href="students/add_student.php">Add Student</a>
                <a href="view_students_department.php">View Students</a>
            </div>
        </div>
        <a href="attendance_reports.php" class="nav-link active-btn"><i class="fas fa-file-invoice"></i> Reports</a>
        <a href="academic_management.php" class="nav-link"><i class="fas fa-calendar-alt"></i> Calendar</a>
    </div>
    <div class="sidebar-footer">
        <a href="../index.html" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</nav>

<div class="content">
    <h1>Attendance Reports</h1>

    <div class="tabs">
        <a href="?tab=daily" class="<?= $tab=='daily'?'active':'' ?>">Daily Report</a>
        <a href="?tab=monthly" class="<?= $tab=='monthly'?'active':'' ?>">Monthly Analysis</a>
    </div>

    <div class="box">
        <div class="box-header" style="display: flex; justify-content: flex-end; margin-bottom: 15px;">
            <?php if(isset($_GET['generate'])): ?>
                <div style="display: flex; gap: 10px;">
                    <button onclick="downloadPDF()" class="btn" style="background:#e74c3c; color:white;"><i class="fas fa-file-pdf"></i> PDF</button>
                    <button onclick="downloadExcel()" class="btn" style="background:#27ae60; color:white;"><i class="fas fa-file-excel"></i> Excel</button>
                </div>
            <?php endif; ?>
        </div>

        <form method="get">
            <input type="hidden" name="tab" value="<?= $tab ?>">
            
            <?php if($tab == 'daily'): ?>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="date" value="<?= $_GET['date'] ?? date('Y-m-d') ?>" required>
                </div>
            <?php elseif($tab == 'monthly'): ?>
                <div class="form-group">
                    <label>Month</label>
                    <input type="month" name="month" value="<?= $_GET['month'] ?? date('Y-m') ?>" required>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label>Degree</label>
                <select name="degree" id="degree" onchange="fetchDeptTypes()" required>
                    <option value="">Select</option>
                    <?php foreach($degrees as $d): ?>
                        <option value="<?= $d ?>" <?= ($_GET['degree']??'')==$d?'selected':'' ?>><?= $d ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Type</label>
                <select name="dept_type" id="dept_type" onchange="fetchDepartments()" required>
                    <option value="">Select</option>
                    <?php if(!empty($_GET['dept_type'])): ?>
                        <option value="Aided" <?= $_GET['dept_type']=='Aided'?'selected':'' ?>>Aided</option>
                        <option value="Unaided" <?= $_GET['dept_type']=='Unaided'?'selected':'' ?>>Unaided</option>
                    <?php endif; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Department</label>
                <select name="department" id="department" required>
                    <option value="">Select</option>
                    <?php if(!empty($_GET['department'])): ?>
                        <option value="<?= $_GET['department'] ?>" selected><?= $_GET['department'] ?></option>
                    <?php endif; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Year</label>
                <select name="year" required>
                    <option value="1" <?= ($_GET['year']??'')=='1'?'selected':'' ?>>I Year</option>
                    <option value="2" <?= ($_GET['year']??'')=='2'?'selected':'' ?>>II Year</option>
                    <option value="3" <?= ($_GET['year']??'')=='3'?'selected':'' ?>>III Year</option>
                </select>
            </div>

            <button type="submit" name="generate" class="btn">Generate</button>
        </form>

        <?php if(isset($_GET['generate'])): ?>
        <div class="table-container">
            <table id="reportTable">
                <?php
if($tab == 'daily'): 
    $date = $_GET['date']; 
    $dep = $_GET['department']; 
    $yr = $_GET['year'];

    // 1. Added "hour <= 5" to limit entries
    // 2. Added "GROUP BY hour" to avoid duplicates if 2 QR codes exist for same hour
    $q = $conn->prepare("SELECT MIN(id) as id, hour, subject_name FROM qr_sessions 
                         WHERE department=? AND year=? AND DATE(created_at)=? AND hour <= 5 
                         GROUP BY hour 
                         ORDER BY hour ASC");
    $q->bind_param("sis", $dep, $yr, $date); 
    $q->execute(); 
    $res = $q->get_result();
?>
    <thead>
        <tr>
            <th>Hour</th>
            <th>Subject</th>
            <th>Present</th>
            <th>Absent</th>
            <th>Total Students</th>
        </tr>
    </thead>
    <tbody>
        <?php while($row = $res->fetch_assoc()): 
            $sid = $row['id'];
            
            // Present Count
            $p_stmt = $conn->prepare("SELECT COUNT(*) as c FROM attendance WHERE QRSessionID=?");
            $p_stmt->bind_param("i", $sid); 
            $p_stmt->execute();
            $present = $p_stmt->get_result()->fetch_assoc()['c'];
            
            // Total Active Students
            $t_stmt = $conn->prepare("SELECT COUNT(*) as c FROM students WHERE Department=? AND Year=? AND Status='Active'");
            $t_stmt->bind_param("si", $dep, $yr); 
            $t_stmt->execute();
            $total = $t_stmt->get_result()->fetch_assoc()['c'];
            
            $absent = max(0, $total - $present);
        ?>
        <tr>
            <td><?= $row['hour'] ?></td>
            <td><?= htmlspecialchars($row['subject_name']) ?></td>
            <td class="present"><?= $present ?></td>
            <td class="absent"><?= $absent ?></td>
            <td><?= $total ?></td>
        </tr>
        <?php endwhile; 
        if($res->num_rows == 0) echo "<tr><td colspan='5' style='padding:20px;'>No sessions recorded for this date (Max 5 Hours).</td></tr>"; 
        ?>
    </tbody>



                <?php elseif($tab == 'monthly'): 
                    $month = $_GET['month']; $dep = $_GET['department']; $yr = $_GET['year']; $like = $month.'%';
                    
                    // Total Working Days calculation
                    $work_q = $conn->prepare("SELECT COUNT(DISTINCT DATE(created_at)) as c FROM qr_sessions WHERE department=? AND year=? AND created_at LIKE ?");
                    $work_q->bind_param("sis", $dep, $yr, $like); $work_q->execute();
                    $total_working_days = $work_q->get_result()->fetch_assoc()['c'] ?? 0;
                    $total_target_hours = $total_working_days * 5; 
                    
                    $stu_q = $conn->prepare("SELECT StudentID, RegNo, Name FROM students WHERE Department=? AND Year=? AND Status='Active' ORDER BY RegNo");
                    $stu_q->bind_param("si", $dep, $yr); $stu_q->execute(); $students = $stu_q->get_result();
                ?>
                    <thead>
                        <tr>
                            <th>RegNo</th>
                            <th>Name</th>
                            <th>Working Days</th>
                            <th>Target Hours</th>
                            <th>Hours Attended</th>
                            <th>Percentage (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($s = $students->fetch_assoc()): 
                            $sid = $s['StudentID'];
                            // Count total present hours for the student in this month
                            $att_q = $conn->prepare("SELECT COUNT(*) as hrs FROM attendance WHERE StudentID=? AND Date LIKE ?");
                            $att_q->bind_param("is", $sid, $like); $att_q->execute();
                            $present_hours = $att_q->get_result()->fetch_assoc()['hrs'] ?? 0;
                            
                            $per = $total_target_hours > 0 ? round(($present_hours / $total_target_hours) * 100, 2) : 0;
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($s['RegNo']) ?></td>
                            <td><?= htmlspecialchars($s['Name']) ?></td>
                            <td><?= $total_working_days ?></td>
                            <td><?= $total_target_hours ?></td>
                            <td class="present"><?= $present_hours ?></td>
                            <td style="font-weight:700; color: <?= ($per < 75) ? '#e74c3c' : '#2ecc71'; ?>;"><?= $per ?>%</td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                <?php endif; ?>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
    // SIDEBAR DROPDOWN LOGIC
    var dropdown = document.getElementsByClassName("dropdown-btn");
    for (var i = 0; i < dropdown.length; i++) {
        dropdown[i].addEventListener("click", function() {
            this.classList.toggle("active-btn");
            var dropdownContent = this.nextElementSibling;
            if (dropdownContent.style.maxHeight) {
                dropdownContent.style.maxHeight = null;
            } else {
                dropdownContent.style.maxHeight = dropdownContent.scrollHeight + "px";
            }
        });
    }

    // DYNAMIC FILTER LOGIC
    function fetchDeptTypes() {
        const typeSelect = document.getElementById('dept_type');
        typeSelect.innerHTML = '<option value="">Select</option><option value="Aided">Aided</option><option value="Unaided">Unaided</option>';
        document.getElementById('department').innerHTML = '<option value="">Select</option>';
    }

    function fetchDepartments() {
        const degree = document.getElementById('degree').value;
        const type = document.getElementById('dept_type').value;
        const deptSelect = document.getElementById('department');

        fetch(`get_departments_ajax.php?degree=${degree}&type=${type}`)
            .then(res => res.json())
            .then(data => {
                deptSelect.innerHTML = '<option value="">Select</option>';
                data.forEach(d => {
                    deptSelect.innerHTML += `<option value="${d.DeptName}">${d.DeptName}</option>`;
                });
            })
            .catch(err => console.error("Error fetching departments"));
    }

    function downloadExcel() {
        const table = document.getElementById("reportTable");
        const wb = XLSX.utils.table_to_book(table, {sheet: "Attendance"});
        XLSX.writeFile(wb, "Attendance_Report.xlsx");
    }

    function downloadPDF() {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();
        doc.text("Attendance Report", 14, 20);
        doc.autoTable({ 
            html: '#reportTable', 
            startY: 30, 
            theme: 'grid',
            headStyles: { fillColor: [0, 210, 255] }
        });
        doc.save("Attendance_Report.pdf");
    }
</script>
</body>
</html>