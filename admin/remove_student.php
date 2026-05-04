<?php
session_start();
require_once "../config.php"; 

// Check if $conn is defined in config.php
if (!isset($conn)) {
    die("Error: Database connection variable not found. Check config.php");
}
// ... rest of your code

// 1. Security Check: Only logged-in admins can perform this action
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    exit("Unauthorized Access");
}

// 2. Request Method Check
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 3. Validation: Ensure Register Number is provided
    if (!isset($_POST['regno']) || empty($_POST['regno'])) {
        exit("Error: Register Number is required.");
    }

    $regno  = $_POST['regno'];
    $action = $_POST['action'] ?? 'inactivate'; // Default action is inactivate
    $reason = $_POST['reason'] ?? NULL;

    // --- CASE 1: REACTIVATION (Moving to Waiting Stage) ---
    if ($action === 'activate') {
        /**
         * We set the status to 'Waiting'. 
         * The student stays in their current Year (e.g., Year 3) 
         * but won't appear in Active Attendance lists until the next academic year begins.
         */
        $stmt = $conn->prepare("UPDATE students SET Status='Waiting', InactiveReason=NULL WHERE RegNo=?");
        $stmt->bind_param("s", $regno);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo "Success: Student is now in Waiting list for the next academic year.";
            } else {
                echo "No changes made. Student might already be in Waiting or Active status.";
            }
        } else {
            echo "Database Error: " . $conn->error;
        }
        $stmt->close();
    } 
    
    // --- CASE 2: INACTIVATION (Lack of Attendance / Discontinued) ---
    else {
        if (empty($reason)) {
            exit("Error: Please provide a reason for inactivation.");
        }

        $stmt = $conn->prepare("UPDATE students SET Status='Inactive', InactiveReason=? WHERE RegNo=?");
        $stmt->bind_param("ss", $reason, $regno);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo "Success: Student has been marked as Inactive (" . $reason . ").";
            } else {
                echo "No changes made. Student might already be Inactive.";
            }
        } else {
            echo "Database Error: " . $conn->error;
        }
        $stmt->close();
    }

} else {
    // 4. Handle Invalid Request Methods
    http_response_code(405);
    echo "Invalid Request Method. Use POST.";
}
if ($action === 'activate') {
    // Status-ai 'Waiting' endru maatruvathal student 'Inactive' list-il irunthu neenguvary
    $stmt = $conn->prepare("UPDATE students SET Status='Waiting', InactiveReason=NULL WHERE RegNo=?");
    $stmt->bind_param("s", $regno);
    
    if ($stmt->execute()) {
        echo "Success: Student is now in Waiting list for the next academic year.";
    } else {
        echo "Database Error: " . $conn->error;
    }
    $stmt->close();
}
$conn->close();
?>