<?php
session_start();
require_once "../config.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin_login.php");
    exit();
}
$adminName = $_SESSION['admin_name'] ?? "Admin";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Students - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { height: 100vh; overflow-x: hidden; background: #000; color: white; }

        .background { position: fixed; inset: 0; background: url("../images/clg.jpg") center/cover no-repeat; filter: brightness(70%); z-index: -2; }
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

        .content { margin-left: 280px; padding: 40px; }
        h1 { font-size: 32px; margin-bottom: 25px; text-shadow: 2px 2px 10px rgba(0,0,0,0.5); font-weight: 700; }

        .filter-box { 
            background: rgba(255, 255, 255, 0.1); padding: 20px; 
            border-radius: 15px; backdrop-filter: blur(10px); 
            display: flex; flex-wrap: wrap; gap: 15px; align-items: center;
            border: 1px solid rgba(255,255,255,0.1); margin-bottom: 25px;
        }
        select {
            height: 45px; padding: 0 15px; border-radius: 10px; border: none;
            background: #fff; color: #333; font-size: 15px; font-weight: 500; min-width: 140px;
        }

        .table-container { background: rgba(0, 0, 0, 0.4); border-radius: 20px; overflow: hidden; border: 1px solid rgba(255,255,255,0.1); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); font-size: 15px; }
        th { background: rgba(0,0,0,0.6); color: #00d2ff; text-transform: uppercase; letter-spacing: 1px; }
        tr:hover { background: rgba(255,255,255,0.05); }

        .btn { padding: 8px 18px; border: none; border-radius: 25px; font-size: 13px; font-weight: 600; cursor: pointer; transition: 0.3s; }
        .btn-view { background: #00d2ff; color: #000; }
        .btn-edit { background: #fff; color: #000; margin-right: 5px; }
        .btn-remove { background: #ff4757; color: #fff; }
        .btn:hover { transform: translateY(-2px); filter: brightness(1.2); }

        .modal-bg { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.8); z-index:9999; backdrop-filter: blur(5px); }
        .modal { width:400px; background:#1e293b; color:#fff; padding:30px; border-radius:20px; margin:100px auto; border: 1px solid rgba(255,255,255,0.2); }
        .modal h3 { margin-bottom: 20px; text-align: center; color: #ff4757; }
        .modal select { width: 100%; margin: 15px 0; height: 45px; border-radius: 10px; background: #334155; color: #fff; border: 1px solid #475569; padding: 0 10px; }
        .modal-footer { display: flex; justify-content: flex-end; gap: 10px; }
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
                <a href="departments/add_department.php">Add Department</a>
                <a href="departments/view_departments.php">View Departments</a>
            </div>
        </div>

        <div class="nav-item">
            <button class="dropdown-btn">
                <i class="fas fa-chalkboard-teacher"></i> Faculty <i class="fas fa-chevron-down chevron"></i>
            </button>
            <div class="dropdown-container">
                <a href="faculty/faculty_excel.php">Add Faculty</a>
                <a href="view_faculty_department.php">View Faculty</a>
                <a href="assign_hod.php">Assign HoD</a>
                <a href="view_hods.php">View HoDs</a>
            </div>
        </div>

        <div class="nav-item">
            <button class="dropdown-btn active-btn">
                <i class="fas fa-user-graduate"></i> Students <i class="fas fa-chevron-down chevron"></i>
            </button>
            <div class="dropdown-container" style="max-height: 200px;">
                <a href="students/add_student.php">Add Student</a>
                <a href="view_students_department.php" style="color: #00d2ff;">View Students</a>
            </div>
        </div>

        <div class="nav-item">
            <button class="dropdown-btn">
                <i class="fas fa-door-open"></i> Classrooms <i class="fas fa-chevron-down chevron"></i>
            </button>
            <div class="dropdown-container">
                <a href="classrooms/classroom_excel.php">Add Classroom</a>
            </div>
        </div>

        <a href="attendance_reports.php" class="nav-link"><i class="fas fa-file-invoice"></i> Reports</a>
        <a href="academic_management.php" class="nav-link"><i class="fas fa-calendar-alt"></i> Calendar</a>
    </div>

    <div class="sidebar-footer">
        <a href="../index.html" class="logout-btn"><i class="fas fa-sign-out-alt"></i> &nbsp; Logout</a>
    </div>
</nav>

<div class="content">
    <h1>View Students List</h1>

    <div class="filter-box">
        <select id="degree">
            <option value="">Select Degree</option>
            <option value="UG">UG</option>
            <option value="PG">PG</option>
        </select>
        <select id="type">
            <option value="">Select Dept Type</option>
            <option value="Aided">Aided</option>
            <option value="Unaided">Unaided</option>
        </select>
        <select id="department">
            <option value="">Select Department</option>
        </select>
        <select id="year">
            <option value="">Select Year</option>
            <option value="1">1st Year</option>
            <option value="2">2nd Year</option>
            <option value="3">3rd Year</option>
        </select>
        <select id="status">
            <option value="">Active (Default)</option>
            <option value="Inactive">Inactive</option>
            <option value="Waiting">Waiting</option>
        </select>
        <button class="btn btn-view" onclick="downloadExcel()"><i class="fas fa-file-excel"></i> Excel</button>
        <button class="btn btn-remove" onclick="downloadPDF()"><i class="fas fa-file-pdf"></i> PDF</button>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Register No</th>
                    <th>Name</th>
                    <th>Degree</th>
                    <th>Year</th>
                    <th>Attendance</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="studentTable">
                <tr><td colspan="6">Please select filters to load students.</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-bg" id="reasonModal">
    <div class="modal">
        <h3>Inactivate Student</h3>
        <label>Reason:</label>
        <select id="inactiveReason">
            <option value="">-- Select Reason --</option>
            <option value="Lack of Attendance">Lack of Attendance</option>
            <option value="Discontinued">Discontinued</option>
        </select>
        <div class="modal-footer">
            <button class="btn" style="background: #64748b; color: white;" onclick="closeReason()">Cancel</button>
            <button class="btn btn-remove" onclick="confirmInactivate()">Confirm</button>
        </div>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
const degree = document.getElementById("degree");
const type = document.getElementById("type");
const department = document.getElementById("department");
const year = document.getElementById("year");
const statusFilter = document.getElementById("status");
const studentTable = document.getElementById("studentTable");

/* Sidebar Toggle */
document.querySelectorAll('.dropdown-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        this.classList.toggle('active-btn');
        const container = this.nextElementSibling;
        container.style.maxHeight = container.style.maxHeight ? null : container.scrollHeight + "px";
    });
});

function loadDepartments(){
    department.innerHTML = '<option value="">Select Department</option>';
    if(!degree.value || !type.value) return;
    fetch(`ajax_fetch_departments.php?degree=${degree.value}&type=${type.value}`)
        .then(r => r.json())
        .then(j => j.forEach(d => { department.innerHTML += `<option value="${d}">${d}</option>`; }));
}

degree.onchange = type.onchange = loadDepartments;
department.onchange = year.onchange = statusFilter.onchange = fetchStudents;

function fetchStudents(){
    if(!degree.value || !type.value || !department.value || !year.value) return;
    const fd = new FormData();
    fd.append("degree", degree.value);
    fd.append("type", type.value);
    fd.append("department", department.value);
    fd.append("year", year.value);
    fd.append("status", statusFilter.value);

    fetch("ajax_fetch_students.php", { method: "POST", body: fd })
    .then(r => r.text())
    .then(html => studentTable.innerHTML = html);
}

function viewAttendance(regno) { window.location.href = `student_attendance_view.php?regno=${regno}`; }
function editStudent(regno) { window.location.href = `students/edit_student.php?regno=${regno}`; }

let selectedRegNo = null;
function removeStudent(regno){ selectedRegNo = regno; document.getElementById("reasonModal").style.display = "block"; }
function closeReason(){ document.getElementById("reasonModal").style.display = "none"; }
function confirmInactivate(){
    const reason = document.getElementById("inactiveReason").value;
    if(!reason) return alert("Select a reason");
    fetch("remove_student.php", {
        method: "POST",
        body: new URLSearchParams({ regno: selectedRegNo, reason: reason })
    }).then(r => r.text()).then(msg => { alert(msg); closeReason(); fetchStudents(); });
}

function activateStudent(regno) {
    if (!confirm("Reactivate this student?")) return;
    fetch("remove_student.php", {
        method: "POST",
        body: new URLSearchParams({ regno: regno, action: 'activate' })
    }).then(r => r.text()).then(msg => { alert(msg); fetchStudents(); });
}
// EXCEL DOWNLOAD FUNCTION
function downloadExcel() {
    const table = document.querySelector("table");
    if (!table || table.rows.length <= 1) {
        alert("No data available to download");
        return;
    }
    const wb = XLSX.utils.table_to_book(table, { sheet: "Students_List" });
    XLSX.writeFile(wb, `Students_Report_${department.value}_Year${year.value}.xlsx`);
}

// PDF DOWNLOAD FUNCTION
function downloadPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    
    // Title add seiya
    doc.setFontSize(16);
    doc.text("Student List Report", 14, 15);
    doc.setFontSize(10);
    doc.text(`Dept: ${department.value} | Year: ${year.value}`, 14, 22);

    // Table data-vai PDF-aga maatra
    doc.autoTable({
        html: 'table',
        startY: 30,
        theme: 'grid',
        headStyles: { fillColor: [0, 210, 255] }, // Blue color header
        // Action column-ai (buttons) PDF-il thavirka:
        columnStyles: { 5: { display: 'none' } } 
    });

    doc.save(`Students_Report_${department.value}.pdf`);
}
</script>
</body>
</html>