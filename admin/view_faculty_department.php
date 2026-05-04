<?php
session_start();
require_once "../config.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin_login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Faculty - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { height: 100vh; overflow-x: hidden; background: #000; color: white; }

        /* Background - Higher Brightness (70%) */
        .background { position: fixed; inset: 0; background: url("../images/clg.jpg") center/cover no-repeat; filter: brightness(70%); z-index: -2; }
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

        /* TABLE */
        .table-container { background: rgba(0, 0, 0, 0.4); border-radius: 20px; overflow: hidden; border: 1px solid rgba(255,255,255,0.1); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); font-size: 15px; }
        th { background: rgba(0,0,0,0.6); color: #00d2ff; text-transform: uppercase; letter-spacing: 1px; }
        tr:hover { background: rgba(255,255,255,0.05); }

        .btn { padding: 8px 16px; border: none; border-radius: 20px; font-size: 13px; font-weight: 600; cursor: pointer; transition: 0.3s; margin: 2px; }
        .btn-edit { background: #00d2ff; color: #000; }
        .btn-remove { background: #ff4757; color: #fff; }
        .btn:hover { transform: translateY(-2px); filter: brightness(1.1); }

        /* MODAL */
        .modal-bg { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.8); z-index:9999; backdrop-filter: blur(5px); }
        .modal { width:450px; background:#1e293b; color:#fff; padding:30px; border-radius:20px; margin:60px auto; max-height:85vh; overflow-y:auto; }
        .modal h3 { margin-bottom: 20px; text-align: center; color: #00d2ff; }
        .modal input, .modal select { width: 100%; margin: 10px 0 20px; height: 45px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.2); background: #334155; color: #fff; padding: 0 12px; }
        .modal-footer { display: flex; justify-content: flex-end; gap: 10px; padding-top: 10px; }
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
            <button class="dropdown-btn active-btn">
                <i class="fas fa-chalkboard-teacher"></i> Faculty <i class="fas fa-chevron-down chevron"></i>
            </button>
            <div class="dropdown-container" style="max-height: 300px;">
                <a href="faculty/faculty_excel.php">Add Faculty</a>
                <a href="view_faculty_department.php" style="color: #00d2ff;">View Faculty</a>
                <a href="admin/assign_hod.php">Assign HoD</a>
                <a href="view_hods.php">View HoDs</a>
            </div>
        </div>

        <div class="nav-item">
            <button class="dropdown-btn">
                <i class="fas fa-user-graduate"></i> Students <i class="fas fa-chevron-down chevron"></i>
            </button>
            <div class="dropdown-container">
                <a href="students/add_student.php">Add Student</a>
                <a href="view_students_department.php">View Students</a>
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
    <h1>View Faculty</h1>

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

        <button class="btn btn-edit" onclick="downloadFacultyExcel()"><i class="fas fa-file-excel"></i> Excel</button>
        <button class="btn btn-remove" onclick="downloadFacultyPDF()"><i class="fas fa-file-pdf"></i> PDF</button>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Faculty ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="facultyTable">
                <tr><td colspan="6">Select filters to load faculty data.</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-bg" id="editModal">
    <div class="modal">
        <h3>Edit Faculty</h3>
        <label>Faculty ID</label>
        <input type="text" id="editFacultyId" readonly>

        <label>Degree</label>
        <select id="editDegree">
            <option value="">Select Degree</option>
            <option value="UG">UG</option>
            <option value="PG">PG</option>
        </select>

        <label>Dept Type</label>
        <select id="editDeptType">
            <option value="Aided">Aided</option>
            <option value="Unaided">Unaided</option>
        </select>

        <label>Department</label>
        <select id="editDepartment"></select>

        <label>Role</label>
        <select id="editRole">
            <option value="Tutor">Tutor</option>
            <option value="Department Staff">Department Staff</option>
        </select>

        <div id="editTutorFields" style="display:none">
            <label>Year</label>
            <select id="editTutorYear">
                <option value="1">1st Year</option>
                <option value="2">2nd Year</option>
                <option value="3">3rd Year</option>
            </select>
            <label>Tutor Priority</label>
            <select id="editTutorPriority">
                <option value="1">Primary Tutor</option>
                <option value="2">Secondary Tutor</option>
            </select>
        </div>

        <div class="modal-footer">
            <button class="btn" style="background:#64748b; color:white;" onclick="closeEdit()">Cancel</button>
            <button class="btn btn-edit" onclick="saveEdit()">Update</button>
        </div>
    </div>
</div>

<script>
/* SIDEBAR DROPDOWN */
document.querySelectorAll('.dropdown-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        this.classList.toggle('active-btn');
        let container = this.nextElementSibling;
        container.style.maxHeight = container.style.maxHeight ? null : container.scrollHeight + "px";
    });
});

/* FILTER LOGIC */
const degree=document.getElementById("degree"),
type=document.getElementById("type"),
department=document.getElementById("department"),
facultyTable=document.getElementById("facultyTable");

function loadDepartments(){
    department.innerHTML='<option value="">Select Department</option>';
    if(!degree.value||!type.value) return;
    fetch(`ajax_fetch_departments.php?degree=${degree.value}&type=${type.value}`)
    .then(r=>r.json())
    .then(j=>{
        j.forEach(d=>department.innerHTML+=`<option value="${d}">${d}</option>`);
    });
}
degree.onchange=type.onchange=loadDepartments;
department.onchange=fetchFaculty;

function fetchFaculty(){
    if(!degree.value||!type.value||!department.value) return;
    const fd=new FormData();
    fd.append("degree",degree.value);
    fd.append("type",type.value);
    fd.append("department",department.value);

    fetch("ajax_fetch_faculty.php",{method:"POST",body:fd})
    .then(r=>r.text())
    .then(html=>facultyTable.innerHTML=html);
}

/* EDIT LOGIC */
const editModal=document.getElementById("editModal"),
editRole=document.getElementById("editRole"),
editTutorFields=document.getElementById("editTutorFields");

function editFaculty(fid, deg, dt, dept, role, year = "", priority = "") {
    document.getElementById("editFacultyId").value = fid;
    document.getElementById("editDegree").value = deg;
    document.getElementById("editDeptType").value = dt;
    editRole.value = role;
    
    // Trigger tutor fields
    editTutorFields.style.display = (role === "Tutor") ? "block" : "none";
    if(role === "Tutor"){
        document.getElementById("editTutorYear").value = year;
        document.getElementById("editTutorPriority").value = priority;
    }

    loadEditDepartments(() => document.getElementById("editDepartment").value = dept);
    editModal.style.display = "block";
}

function loadEditDepartments(cb){
    const ed=document.getElementById("editDepartment"), edg=document.getElementById("editDegree"), et=document.getElementById("editDeptType");
    ed.innerHTML="";
    fetch(`ajax_fetch_departments.php?degree=${edg.value}&type=${et.value}`)
    .then(r=>r.json())
    .then(j=>{
        j.forEach(d=>ed.innerHTML+=`<option value="${d}">${d}</option>`);
        if(cb) cb();
    });
}

function saveEdit() {
    const data = {
        old_faculty_id: document.getElementById("editFacultyId").value,
        degree: document.getElementById("editDegree").value,
        dept_type: document.getElementById("editDeptType").value,
        department: document.getElementById("editDepartment").value,
        role: editRole.value
    };
    if (editRole.value === "Tutor") {
        data.t_year = document.getElementById("editTutorYear").value;
        data.t_priority = document.getElementById("editTutorPriority").value;
    }

    fetch("update_faculty_full.php", { method: "POST", body: new URLSearchParams(data) })
    .then(r => r.text())
    .then(msg => { alert(msg); editModal.style.display = "none"; fetchFaculty(); });
}

function closeEdit(){ editModal.style.display="none"; }

function removeFaculty(fid){
    if(!confirm("Remove faculty permanently?")) return;
    fetch("remove_faculty.php",{method:"POST",body:new URLSearchParams({faculty_id:fid})})
    .then(r=>r.text())
    .then(msg=>{alert(msg);fetchFaculty();});
}

function downloadFacultyExcel(){
    if(!degree.value || !type.value || !department.value) return alert("Select filters");
    window.location = `export_faculty_excel.php?degree=${degree.value}&type=${type.value}&department=${department.value}`;
}

function downloadFacultyPDF(){
    if(!degree.value || !type.value || !department.value) return alert("Select filters");
    window.location = `export_faculty_pdf.php?degree=${degree.value}&type=${type.value}&department=${department.value}`;
}
</script>
</body>
</html>