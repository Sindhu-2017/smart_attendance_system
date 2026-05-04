<?php
require_once __DIR__ . '/../config.php';


/**
 * Check whether a faculty is the ACTIVE HOD of a department
 * SOURCE OF TRUTH: department_heads table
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

    $result = ($stmt->num_rows === 1);
    $stmt->close();

    return $result;
}
