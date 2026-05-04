<?php
session_start();
require_once "../config.php";

if (!isset($_SESSION['admin_id'])) {
    exit("Unauthorized");
}

// Check if POST data exists to prevent errors
if (!isset($_POST['degree'], $_POST['type'], $_POST['department'], $_POST['year'])) {
    exit("<tr><td colspan='6'>Invalid Request</td></tr>");
}

$degree     = $_POST['degree'];
$type       = $_POST['type'];
$department = $_POST['department'];
$year       = $_POST['year'];

/* OPTIONAL STATUS FILTER */
// If status is empty string from frontend, default to 'Active'
$status = (isset($_POST['status']) && $_POST['status'] !== '') ? $_POST['status'] : 'Active';

$stmt = $conn->prepare("
    SELECT * FROM students 
    WHERE Degree=? 
      AND DeptType=? 
      AND Department=? 
      AND Year=? 
      AND Status=?
    ORDER BY RegNo ASC
");

$stmt->bind_param(
    "sssis", 
    $degree, 
    $type, 
    $department, 
    $year, 
    $status
);

$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "<tr><td colspan='6'>No students found for the selected criteria.</td></tr>";
    exit;
}

while ($row = $result->fetch_assoc()) {
    $actionBtn = "";
    $regNo = $row['RegNo']; // Ensure this matches your DB column exactly

    if ($row['Status'] === 'Active') {
        $actionBtn = "
            <button class='btn btn-edit' style='background: #fff; color: #000; margin-right: 5px;' onclick=\"editStudent('$regNo')\">Edit</button>
            <button class='btn btn-remove' onclick=\"removeStudent('$regNo')\">Set Inactive</button>
        ";
    } 
    else if ($row['Status'] === 'Waiting') {
        $actionBtn = "
            <button class='btn' style='background:#f39c12; color:#fff; cursor:not-allowed;' disabled>
                Waiting for Next Year
            </button>
        ";
    }
    else {
        // Inactive students
        if (isset($row['InactiveReason']) && $row['InactiveReason'] === 'Lack of Attendance') {
            $actionBtn = "
                <button class='btn btn-view' style='background:#2ecc71; color:#fff;' 
                    onclick=\"activateStudent('$regNo')\">
                    Set to Waiting
                </button>
            ";
        } else {
            $reason = $row['InactiveReason'] ?? 'N/A';
            $actionBtn = "
                <button class='btn btn-remove' style='opacity: 0.7;' disabled title='Reason: $reason'>
                    Discontinued
                </button>
            ";
        }
    }

    echo "
    <tr>
        <td>{$row['RegNo']}</td>
        <td>{$row['Name']}</td>
        <td>{$row['Degree']}</td>
        <td>{$row['Year']}</td>
        <td>
            <button class='btn btn-view' onclick=\"viewAttendance('$regNo')\">View</button>
        </td>
        <td>$actionBtn</td>
    </tr>";
}
?>