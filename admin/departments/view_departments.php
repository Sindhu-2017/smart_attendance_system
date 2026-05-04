<?php
session_start();
require_once "../../config.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin_login.php");
    exit();
}

$degree = $_GET['degree'] ?? '';
$type   = $_GET['type'] ?? '';

$sql = "SELECT DeptID, Degree, DeptName, DeptType FROM departments WHERE 1=1";

if ($degree) $sql .= " AND Degree='".$conn->real_escape_string($degree)."'";
if ($type)   $sql .= " AND DeptType='".$conn->real_escape_string($type)."'";

$sql .= " ORDER BY Degree, DeptName";

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Departments - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { height: 100vh; overflow-x: hidden; background: #000; color: white; }

        /* Background - Matching 70% Brightness */
        .background { position: fixed; inset: 0; background: url("../../images/clg.jpg") center/cover no-repeat; filter: brightness(70%); z-index: -2; }
        .overlay { position: fixed; inset: 0; background: rgba(0, 0, 0, 0.3); z-index: -1; }

        /* SIDEBAR - MODERN GLASSMORPHISM */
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
        .filter-box { 
            background: rgba(255, 255, 255, 0.1); padding: 20px; 
            border-radius: 15px; backdrop-filter: blur(10px); 
            display: flex; flex-wrap: wrap; gap: 15px; align-items: center;
            border: 1px solid rgba(255,255,255,0.1); margin-bottom: 25px;
        }
        select {
            height: 45px; padding: 0 15px; border-radius: 10px; border: none;
            background: #fff; color: #333; font-size: 15px; font-weight: 500; min-width: 160px;
        }

        /* EXPORT LINKS */
        .export-actions { margin-bottom: 20px; display: flex; gap: 20px; }
        .export-btn { 
            color: #00d2ff; text-decoration: none; font-weight: 600; font-size: 15px; 
            display: flex; align-items: center; gap: 8px; transition: 0.3s;
        }
        .export-btn:hover { color: #fff; transform: translateX(5px); }

        /* TABLE */
        .table-container { background: rgba(0, 0, 0, 0.4); border-radius: 20px; overflow: hidden; border: 1px solid rgba(255,255,255,0.1); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); font-size: 15px; }
        th { background: rgba(0,0,0,0.6); color: #00d2ff; text-transform: uppercase; letter-spacing: 1px; }
        tr:hover { background: rgba(255,255,255,0.05); }

        .action-link { color: #00d2ff; text-decoration: none; font-weight: 600; margin: 0 5px; }
        .action-link:hover { text-decoration: underline; color: #fff; }
        .delete-link { color: #ff4757; }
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
            <button class="dropdown-btn active-btn">
                <i class="fas fa-building"></i> Departments <i class="fas fa-chevron-down chevron"></i>
            </button>
            <div class="dropdown-container" style="max-height: 200px;">
                <a href="../departments/add_department.php">Add Department</a>
                <a href="../departments/view_departments.php" style="color: #00d2ff;">View Departments</a>
            </div>
        </div>

        <div class="nav-item">
            <button class="dropdown-btn">
                <i class="fas fa-chalkboard-teacher"></i> Faculty <i class="fas fa-chevron-down chevron"></i>
            </button>
            <div class="dropdown-container">
                <a href="../faculty/faculty_excel.php">Add Faculty</a>
                <a href="../view_faculty_department.php">View Faculty</a>
                <a href="../admin/assign_hod.php">Assign HoD</a>
                <a href="../admin/view_hods.php">View HoDs</a>
            </div>
        </div>

        <div class="nav-item">
            <button class="dropdown-btn">
                <i class="fas fa-user-graduate"></i> Students <i class="fas fa-chevron-down chevron"></i>
            </button>
            <div class="dropdown-container">
                <a href="../students/add_student.php">Add Student</a>
                <a href="../view_students_department.php">View Students</a>
            </div>
        </div>

        <div class="nav-item">
            <button class="dropdown-btn">
                <i class="fas fa-door-open"></i> Classrooms <i class="fas fa-chevron-down chevron"></i>
            </button>
            <div class="dropdown-container">
                <a href="../classrooms/classroom_excel.php">Add Classroom</a>
            </div>
        </div>

        <a href="../attendance_reports.php" class="nav-link"><i class="fas fa-file-invoice"></i> Reports</a>
        <a href="../academic_management.php" class="nav-link"><i class="fas fa-calendar-alt"></i> Calendar</a>
    </div>

    <div class="sidebar-footer">
        <a href="../../index.html" class="logout-btn"><i class="fas fa-sign-out-alt"></i> &nbsp; Logout</a>
    </div>
</nav>

<div class="content">
    <h1>View Departments</h1>

    <form method="GET" class="filter-box">
        <select name="degree" onchange="this.form.submit()">
            <option value="">Select Degree</option>
            <option value="UG" <?= $degree=='UG'?'selected':'' ?>>UG</option>
            <option value="PG" <?= $degree=='PG'?'selected':'' ?>>PG</option>
        </select>

        <select name="type" onchange="this.form.submit()">
            <option value="">Select Type</option>
            <option value="Aided" <?= $type=='Aided'?'selected':'' ?>>Aided</option>
            <option value="Unaided" <?= $type=='Unaided'?'selected':'' ?>>Unaided</option>
        </select>
    </form>

    <div class="export-actions">
        <a class="export-btn" href="export_departments_excel.php?degree=<?= $degree ?>&type=<?= $type ?>">
            <i class="fas fa-file-excel"></i> Download Excel
        </a>
        <a class="export-btn" href="export_departments_pdf.php?degree=<?= $degree ?>&type=<?= $type ?>">
            <i class="fas fa-file-pdf"></i> Download PDF
        </a>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Degree</th>
                    <th>Department</th>
                    <th>Type</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['Degree'] ?></td>
                    <td><?= $row['DeptName'] ?></td>
                    <td><?= $row['DeptType'] ?></td>
                    <td>
                        <a class="action-link" href="edit_department.php?id=<?= $row['DeptID'] ?>">Edit</a>
                        <span style="opacity:0.3">|</span>
                        <a class="action-link delete-link" href="delete_department.php?id=<?= $row['DeptID'] ?>"
                           onclick="return confirm('Delete this department?')">Delete</a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr><td colspan="4">No departments found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
/* DROPDOWN LOGIC */
document.querySelectorAll('.dropdown-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        this.classList.toggle('active-btn');
        const container = this.nextElementSibling;
        container.style.maxHeight = container.style.maxHeight ? null : container.scrollHeight + "px";
    });
});
</script>

</body>
</html>