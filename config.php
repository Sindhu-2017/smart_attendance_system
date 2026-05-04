<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "smart_attendance";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
/**
 * Check whether faculty is ACTIVE HOD of a department
 */
function isHOD(mysqli $conn, string $facultyID, string $department): bool
{
    $sql = "
        SELECT id
        FROM department_heads
        WHERE faculty_id = ?
          AND department = ?
          AND is_active = 1
          AND (to_date IS NULL OR to_date >= CURDATE())
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $facultyID, $department);
    $stmt->execute();
    $stmt->store_result();

    $isHOD = ($stmt->num_rows === 1);
    $stmt->close();

    return $isHOD;
}

?>
