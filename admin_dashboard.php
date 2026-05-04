<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}
$adminName = $_SESSION['admin_name'] ?? "Admin";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }

        body { height: 100vh; overflow: hidden; background: #000; }

        /* Background - CLEAR & VIBRANT */
        .bg-image {
            position: fixed; width: 100%; height: 100%;
            background: url("images/clg.jpg") center/cover no-repeat;
            filter: brightness(70%); /* Brightness increase panniyaachu */
            z-index: -2;
        }
        .bg-overlay {
            position: fixed; width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.3); /* Dark overlay-ah kammi pannirukken */
            z-index: -1;
        }

        /* Sidebar Design - Width slightly increased */
        .sidebar {
            position: fixed; width: 280px; height: 100%;
            background: rgba(255, 255, 255, 0.1); /* Glass effect */
            backdrop-filter: blur(15px);
            border-right: 1px solid rgba(255, 255, 255, 0.2);
            display: flex; flex-direction: column;
            transition: all 0.3s ease;
        }

        .sidebar-header {
            padding: 40px 20px; text-align: center;
        }

        .sidebar-header h2 {
            color: #fff; font-size: 26px; /* Font size increased */
            font-weight: 700; text-transform: uppercase; letter-spacing: 2px;
            text-shadow: 2px 2px 10px rgba(0,0,0,0.5);
        }

        .menu-scroll {
            flex-grow: 1; overflow-y: auto; padding: 10px 15px;
        }

        /* Dropdown & Links - FONT SIZES INCREASED */
        .nav-item { margin-bottom: 12px; }

        .nav-link, .dropdown-btn {
            display: flex; align-items: center; width: 100%;
            padding: 14px 18px; border: none; border-radius: 12px;
            background: rgba(255, 255, 255, 0.1); color: #fff;
            font-size: 17px; /* Perusu panniyaachu */
            font-weight: 500; cursor: pointer;
            transition: all 0.3s; text-decoration: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .nav-link i, .dropdown-btn i:first-child {
            width: 30px; font-size: 20px; margin-right: 12px; color: #00d2ff;
        }

        .chevron { margin-left: auto; font-size: 14px; transition: transform 0.3s; }

        .nav-link:hover, .dropdown-btn:hover {
            background: #00d2ff; color: #000; font-weight: 600;
        }

        /* Dropdown Content */
        .dropdown-container {
            max-height: 0; overflow: hidden;
            transition: max-height 0.4s ease-out;
            background: rgba(255, 255, 255, 0.05); border-radius: 10px; margin-top: 5px;
        }

        .dropdown-container a {
            display: block; padding: 12px 15px 12px 55px;
            color: #eee; font-size: 15px; /* Sub-menu font size increased */
            text-decoration: none; transition: 0.2s; border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .dropdown-container a:last-child { border: none; }

        .dropdown-container a:hover { color: #00d2ff; padding-left: 65px; }

        .active-btn { background: #00d2ff !important; color: #000 !important; }
        .active-btn .chevron { transform: rotate(180deg); }

        /* Logout Section */
        .sidebar-footer { padding: 25px 20px; }
        .logout-btn {
            display: flex; align-items: center; justify-content: center;
            width: 100%; padding: 15px; border-radius: 12px;
            background: #ff4757; color: white; text-decoration: none;
            font-weight: 700; font-size: 18px; transition: 0.3s;
            box-shadow: 0 6px 20px rgba(255, 71, 87, 0.4);
        }
        .logout-btn:hover { background: #ff6b81; transform: scale(1.02); }

        /* Welcome Card - Clean & Bold */
        .main-content {
            margin-left: 280px; padding: 40px; height: 100vh;
            display: flex; flex-direction: column; justify-content: center; align-items: center;
        }

        .welcome-card {
            background: rgba(0, 0, 0, 0.5); padding: 60px;
            border-radius: 30px; border: 1px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px); text-align: center;
            max-width: 900px; box-shadow: 0 20px 50px rgba(0,0,0,0.5);
        }

        .welcome-card h1 { color: #fff; font-size: 55px; margin-bottom: 15px; font-weight: 700; }
        .welcome-card p { color: #00d2ff; font-size: 22px; font-weight: 400; }
    </style>
</head>
<body>

<div class="bg-image"></div>
<div class="bg-overlay"></div>

<nav class="sidebar">
    <div class="sidebar-header">
        <h2>Admin Panel</h2>
    </div>

    <div class="menu-scroll">
        <div class="nav-item">
            <button class="dropdown-btn">
                <i class="fas fa-building"></i> Departments
                <i class="fas fa-chevron-down chevron"></i>
            </button>
            <div class="dropdown-container">
                <a href="admin/departments/add_department.php">Add Department</a>
                <a href="admin/departments/view_departments.php">View Departments</a>
            </div>
        </div>

        <div class="nav-item">
            <button class="dropdown-btn">
                <i class="fas fa-chalkboard-teacher"></i> Faculty
                <i class="fas fa-chevron-down chevron"></i>
            </button>
            <div class="dropdown-container">
                <a href="admin/faculty/faculty_excel.php">Add Faculty</a>
                <a href="admin/view_faculty_department.php">View Faculty</a>
                <a href="admin/assign_hod.php">Assign HoD</a>
                <a href="admin/view_hods.php">View HoDs</a>
            </div>
        </div>

        <div class="nav-item">
            <button class="dropdown-btn">
                <i class="fas fa-user-graduate"></i> Students
                <i class="fas fa-chevron-down chevron"></i>
            </button>
            <div class="dropdown-container">
                <a href="admin/students/add_student.php">Add Student</a>
                <a href="admin/view_students_department.php">View Students</a>
            </div>
        </div>

        <div class="nav-item">
            <button class="dropdown-btn">
                <i class="fas fa-door-open"></i> Classrooms
                <i class="fas fa-chevron-down chevron"></i>
            </button>
            <div class="dropdown-container">
                <a href="admin/classrooms/classroom_excel.php">Add Classroom</a>
            </div>
        </div>

        <a href="admin/attendance_reports.php" class="nav-link"><i class="fas fa-file-invoice"></i> Reports</a>
        <a href="admin/academic_management.php" class="nav-link"><i class="fas fa-calendar-alt"></i> Calendar</a>
    </div>

    <div class="sidebar-footer">
        <a href="index.html" class="logout-btn"><i class="fas fa-sign-out-alt"></i> &nbsp; Logout</a>
    </div>
</nav>

<main class="main-content">
    <div class="welcome-card">
        <h1>Welcome, <?php echo $adminName; ?></h1>
        <p>System Control Center</p>
    </div>
</main>

<script>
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
</script>

</body>
</html>