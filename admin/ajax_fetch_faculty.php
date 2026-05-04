<?php
require_once "../config.php";

$degree = $_POST['degree'];
$type   = $_POST['type'];
$dept   = $_POST['department'];

$stmt = $conn->prepare("
    SELECT 
        f.FacultyID,
        f.Name,
        f.Email,
        f.Phone,
        f.Role,
        f.Degree,
        f.DeptType,
        f.Department,
        ct.tutor_priority
    FROM faculty f
    LEFT JOIN class_tutors ct
        ON f.FacultyID = ct.faculty_id
        AND ct.degree = ?
        AND ct.department = ?
    WHERE 
        f.Degree = ?
        AND f.DeptType = ?
        AND f.Department = ?
    ORDER BY f.FacultyID
");

$stmt->bind_param("sssss", $degree, $dept, $degree, $type, $dept);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows == 0) {
    echo "<tr><td colspan='6'>No faculty found</td></tr>";
    exit;
}

while ($r = $res->fetch_assoc()) {

    $fid = htmlspecialchars($r['FacultyID'], ENT_QUOTES);

    // ROLE DISPLAY LOGIC
    if ($r['Role'] === 'Tutor') {
        if ($r['tutor_priority'] == 1) {
            $roleText = "Tutor (Primary)";
        } elseif ($r['tutor_priority'] == 2) {
            $roleText = "Tutor (Secondary)";
        } else {
            $roleText = "Tutor";
        }
    } else {
        $roleText = "Department Staff";
    }

    echo "
    <tr>
        <td>{$fid}</td>
        <td>{$r['Name']}</td>
        <td>{$r['Email']}</td>
        <td>{$r['Phone']}</td>
        <td>{$roleText}</td>
        <td>
            <button class='btn btn-edit'
            onclick=\"editFaculty(
                '{$fid}',
                '{$r['Degree']}',
                '{$r['DeptType']}',
                '{$r['Department']}',
                '{$r['Role']}'
            )\">Edit</button>

            <button class='btn btn-remove'
            onclick=\"removeFaculty('{$fid}')\">Remove</button>
        </td>
    </tr>";
}
