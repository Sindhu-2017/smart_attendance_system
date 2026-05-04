<?php
session_start();
require_once "../config.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin_login.php");
    exit();
}

$adminName = $_SESSION['admin_name'] ?? "Admin";

/* ================= FILTER VALUES ================= */
$deptType   = $_GET['dept_type']   ?? '';
$degree     = $_GET['degree']      ?? '';
$department = $_GET['department'] ?? '';

/* ================= FETCH DEPARTMENTS ================= */
$departments = [];
$res = $conn->query("
    SELECT DeptName, DeptType, Degree
    FROM departments
    ORDER BY DeptName
");
while ($r = $res->fetch_assoc()) {
    $departments[$r['DeptType']][$r['Degree']][] = $r['DeptName'];
}

/* ================= BUILD WHERE ================= */
$where  = "WHERE dh.is_active = 1";
$params = [];

if ($deptType) {
    $where .= " AND f.DeptType = ?";
    $params[] = $deptType;
}
if ($degree) {
    $where .= " AND f.Degree = ?";
    $params[] = $degree;
}
if ($department) {
    $where .= " AND dh.department = ?";
    $params[] = $department;
}

/* ================= FETCH HODS ================= */
$sql = "
    SELECT 
        dh.department,
        dh.faculty_id,
        f.Name AS faculty_name,
        f.Email,
        dh.from_date
    FROM department_heads dh
    JOIN faculty f ON f.FacultyID = dh.faculty_id
    $where
    ORDER BY dh.department
";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param(str_repeat("s", count($params)), ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View HoDs - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { height: 100vh; overflow-x: hidden; background: #000; color: white; }

        /* Background - CLEAR & VIBRANT */
        .background { position: fixed; inset: 0; background: url("../images/clg.jpg") center/cover no-repeat; filter: brightness(70%); z-index: -2; }
        .overlay { position: fixed; inset: 0; background: rgba(0, 0, 0, 0.3); z-index: -1; }

        /* SIDEBAR - MODERN DESIGN */
        .sidebar {
            position: fixed; width: 280px; height: 100%;
            background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(15px);
            border-right: 1px solid rgba(255, 255, 255, 0.2);
            display: flex; flex-direction: column; z-index: 1000;
        }

        .sidebar-header { padding: 40px 20px; text-align: center; }
        .sidebar-header h2 { color: #fff; font-size: 26px; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; }

        .menu-scroll { flex-grow: 1; overflow-y: auto; padding: 10px 15px; }
        .menu-scroll::-webkit-scrollbar { width: 5px; }
        .menu-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 10px; }

        .nav-item { margin-bottom: 12px; }
        .nav-link, .dropdown-btn {
            display: flex; align-items: center; width: 100%; padding: 14px 18px;
            border: none; border-radius: 12px; background: rgba(255, 255, 255, 0.1);
            color: #fff; font-size: 17px; font-weight: 500; cursor: pointer;
            transition: 0.3s; text-decoration: none;
        }

        .nav-link i, .dropdown-btn i:first-child { width: 30px; font-size: 20px; margin-right: 12px; color: #00d2ff; }
        .chevron { margin-left: auto; font-size: 14px; transition: transform 0.3s; }
        .nav-link:hover, .dropdown-btn:hover { background: #00d2ff; color: #000; font-weight: 600; }
        
        .dropdown-container { max-height: 0; overflow: hidden; transition: max-height 0.4s ease-out; background: rgba(255, 255, 255, 0.05); border-radius: 10px; margin-top: 5px; }
        .dropdown-container a { display: block; padding: 12px 15px 12px 55px; color: #eee; font-size: 15px; text-decoration: none; transition: 0.2s; }
        .dropdown-container a:hover { color: #00d2ff; padding-left: 65px; }
        .active-btn { background: #00d2ff !important; color: #000 !important; }
        .active-btn .chevron { transform: rotate(180deg); }

        .sidebar-footer { padding: 25px 20px; }
        .logout-btn {
            display: flex; align-items: center; justify-content: center; width: 100%;
            padding: 15px; border-radius: 12px; background: #ff4757; color: white;
            text-decoration: none; font-weight: 700; font-size: 18px; box-shadow: 0 6px 20px rgba(255, 71, 87, 0.4);
        }

        /* CONTENT AREA */
        .content { margin-left: 280px; padding: 40px; }
        h1 { font-size: 32px; margin-bottom: 25px; text-shadow: 2px 2px 10px rgba(0,0,0,0.5); font-weight: 700; }

        /* FILTERS */
        .filters {
            background: rgba(255, 255, 255, 0.1); padding: 25px; 
            border-radius: 15px; backdrop-filter: blur(10px); 
            display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;
            border: 1px solid rgba(255,255,255,0.1); margin-bottom: 30px;
        }
        select {
            height: 50px; padding: 0 15px; border-radius: 10px; border: none;
            background: #fff; color: #333; font-size: 16px; font-weight: 500;
        }

        /* TABLE */
        .table-container { background: rgba(0, 0, 0, 0.4); border-radius: 20px; overflow: hidden; border: 1px solid rgba(255,255,255,0.1); box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 18px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); font-size: 16px; }
        th { background: rgba(0,0,0,0.6); color: #00d2ff; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; }
        tr:hover { background: rgba(255,255,255,0.05); }

        .btn-change {
            background: #fff; color: #2a5298; padding: 10px 20px;
            border-radius: 25px; text-decoration: none; font-weight: 700;
            font-size: 14px; transition: 0.3s; display: inline-block;
        }
        .btn-change:hover { background: #00d2ff; color: #000; transform: translateY(-2px); }
    </style>
    
</head>
<body>

<div class="background"></div>
<div class="overlay"></div>

<nav class="sidebar">
    <div class="sidebar-header">
        <h2>Admin Panel</h2>
    </div>

    <div class="menu-scroll">
        <div class="nav-item">
            <button class="dropdown-btn">
                <i class="fas fa-building"></i> Departments <i class="fas fa-chevron-down chevron"></i>
            </button>
            <div class="dropdown-container">
                <a href="../admin/departments/add_department.php">Add Department</a>
                <a href="../admin/departments/view_departments.php">View Departments</a>
            </div>
        </div>

        <div class="nav-item">
            <button class="dropdown-btn active-btn">
                <i class="fas fa-chalkboard-teacher"></i> Faculty <i class="fas fa-chevron-down chevron"></i>
            </button>
            <div class="dropdown-container" style="max-height: 300px;">
                <a href="../admin/faculty/faculty_excel.php">Add Faculty</a>
                <a href="../admin/view_faculty_department.php">View Faculty</a>
                <a href="../admin/assign_hod.php">Assign HoD</a>
                <a href="view_hods.php" style="color: #00d2ff;">View HoDs</a>
            </div>
        </div>

        <div class="nav-item">
            <button class="dropdown-btn">
                <i class="fas fa-user-graduate"></i> Students <i class="fas fa-chevron-down chevron"></i>
            </button>
            <div class="dropdown-container">
                <a href="../admin/students/add_student.php">Add Student</a>
                <a href="../admin/view_students_department.php">View Students</a>
            </div>
        </div>

        <div class="nav-item">
            <button class="dropdown-btn">
                <i class="fas fa-door-open"></i> Classrooms <i class="fas fa-chevron-down chevron"></i>
            </button>
            <div class="dropdown-container">
                <a href="../admin/classrooms/classroom_excel.php">Add Classroom</a>
            </div>
        </div>

        <a href="../admin/attendance_reports.php" class="nav-link"><i class="fas fa-file-invoice"></i> Reports</a>
        <a href="../admin/academic_management.php" class="nav-link"><i class="fas fa-calendar-alt"></i> Calendar</a>
    </div>

    <div class="sidebar-footer">
        <a href="../index.html" class="logout-btn"><i class="fas fa-sign-out-alt"></i> &nbsp; Logout</a>
    </div>
</nav>

<div class="content">
    <h1>Heads of the Department</h1>

    <form method="GET" class="filters">
        <select name="dept_type" onchange="this.form.submit()">
            <option value="">Dept Type</option>
            <option value="Aided"   <?= $deptType=='Aided'?'selected':'' ?>>Aided</option>
            <option value="Unaided" <?= $deptType=='Unaided'?'selected':'' ?>>Unaided</option>
        </select>

        <select name="degree" onchange="this.form.submit()">
            <option value="">Degree</option>
            <option value="UG" <?= $degree=='UG'?'selected':'' ?>>UG</option>
            <option value="PG" <?= $degree=='PG'?'selected':'' ?>>PG</option>
        </select>

        <select name="department" onchange="this.form.submit()">
            <option value="">Department</option>
        </select>
    </form>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Department</th>
                    <th>Faculty ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>From Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if($result->num_rows): while($r=$result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($r['department']) ?></td>
                    <td><?= $r['faculty_id'] ?></td>
                    <td><?= htmlspecialchars($r['faculty_name']) ?></td>
                    <td><?= htmlspecialchars($r['Email']) ?></td>
                    <td><?= $r['from_date'] ?></td>
                    <td><a href="../admin/assign_hod.php" class="btn-change">Change HoD</a></td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="6">No HoDs Found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
/* DROPDOWN LOGIC */
const dropdowns = document.querySelectorAll('.dropdown-btn');
dropdowns.forEach(btn => {
    btn.addEventListener('click', function() {
        this.classList.toggle('active-btn');
        const container = this.nextElementSibling;
        if (container.style.maxHeight) {
            container.style.maxHeight = null;
        } else {
            container.style.maxHeight = container.scrollHeight + "px";
        }
    });
});

/* DYNAMIC DEPARTMENTS */
const departments = <?= json_encode($departments) ?>;
const deptTypeSel = document.querySelector('[name="dept_type"]');
const degreeSel   = document.querySelector('[name="degree"]');
const deptSel     = document.querySelector('[name="department"]');

function loadDepartments(){
    deptSel.innerHTML = '<option value="">Department</option>';
    if(departments[deptTypeSel.value] && departments[deptTypeSel.value][degreeSel.value]){
        departments[deptTypeSel.value][degreeSel.value].forEach(d=>{
            const opt = document.createElement("option");
            opt.value = d;
            opt.textContent = d;
            if(d === "<?= $department ?>") opt.selected = true;
            deptSel.appendChild(opt);
        });
    }
}
loadDepartments();
</script>

</body>
</html>