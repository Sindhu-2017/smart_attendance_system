<?php
session_start();
require_once "../config.php";

/* ===== LOAD PHPMailer ===== */
require_once __DIR__ . '/../vendor/phpmailer/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/phpmailer/src/SMTP.php';
require_once __DIR__ . '/../vendor/phpmailer/phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_SESSION['admin_id'])) {
    exit("Unauthorized");
}

/* ---------- SEND MAIL FUNCTION ---------- */
function sendFacultyUpdateMail($email, $name, $facultyID, $degree, $dept, $deptType, $role){
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'YOUR_GMAIL@gmail.com';
        $mail->Password   = 'YOUR_APP_PASSWORD';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('YOUR_GMAIL@gmail.com', 'Kongunadu Arts & Science College');
        $mail->addAddress($email, $name);

        $mail->isHTML(true);
        $mail->Subject = 'Faculty Department Updated - KASC';

        $mail->Body = "
            <p>Dear <b>$name</b>,</p>

            <p>Your faculty profile has been <b>updated</b> by the administration.</p>

            <p>
                <b>Faculty ID:</b> $facultyID <br>
                <b>Degree:</b> $degree <br>
                <b>Department:</b> $dept <br>
                <b>Department Type:</b> $deptType <br>
                <b>Role:</b> $role
            </p>

            <p>
                Your login credentials remain unchanged.
            </p>

            <p>Regards,<br>
            <b>Kongunadu Arts & Science College</b></p>
        ";

        $mail->send();
        return true;

    } catch (Exception $e) {
        return $mail->ErrorInfo;
    }
}

/* ---------- INPUT ---------- */
$facultyID = $_POST['old_faculty_id'];   // SAME ID
$degree    = $_POST['degree'];
$deptType  = $_POST['dept_type'] ?? '';  // if you send it
$dept      = $_POST['department'];
$role      = $_POST['role'];

/* ---------- VALIDATION ---------- */
if (!$facultyID || !$degree || !$dept || !$role) {
    exit("Invalid input");
}

/* ---------- FETCH FACULTY DETAILS ---------- */
$stmt = $conn->prepare("SELECT Name, Email FROM faculty WHERE FacultyID=?");
$stmt->bind_param("s", $facultyID);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    exit("Faculty not found");
}

$f = $res->fetch_assoc();
$name  = $f['Name'];
$email = $f['Email'];

$conn->begin_transaction();

try {

    /* ---------- UPDATE FACULTY (ID UNCHANGED) ---------- */
    $stmt = $conn->prepare("
        UPDATE faculty
        SET Degree=?, DeptType=?, Department=?, Role=?
        WHERE FacultyID=?
    ");
    $stmt->bind_param("sssss", $degree, $deptType, $dept, $role, $facultyID);
    $stmt->execute();

    /* ---------- UPDATE RELATED TABLES ---------- */

    // Tutor assignment
    $stmt = $conn->prepare("
        UPDATE tutor_assignment
        SET Degree=?, Department=?
        WHERE FacultyID=?
    ");
    $stmt->bind_param("sss", $degree, $dept, $facultyID);
    $stmt->execute();

    // Subject teachers
    $stmt = $conn->prepare("
        UPDATE subject_teachers
        SET teacher_department=?
        WHERE teacher_id=?
    ");
    $stmt->bind_param("ss", $dept, $facultyID);
    $stmt->execute();

    // Timetable
    $stmt = $conn->prepare("
        UPDATE timetable
        SET department=?
        WHERE teacher_id=?
    ");
    $stmt->bind_param("ss", $dept, $facultyID);
    $stmt->execute();

    // QR sessions
    $stmt = $conn->prepare("
        UPDATE qr_sessions
        SET department=?
        WHERE teacher_id=?
    ");
    $stmt->bind_param("ss", $dept, $facultyID);
    $stmt->execute();
    /* ---------- CLASS TUTOR HANDLING ---------- */
if ($role === 'Tutor') {

    if (!isset($_POST['t_year'], $_POST['t_priority'])) {
        throw new Exception("Tutor year or priority missing");
    }

    $year     = (int)$_POST['t_year'];
    $priority = (int)$_POST['t_priority'];

    // Check if tutor already exists
    $chk = $conn->prepare("
        SELECT id FROM class_tutors WHERE faculty_id=?
    ");
    $chk->bind_param("s", $facultyID);
    $chk->execute();
    $res = $chk->get_result();
    $chk->close();

    if ($res->num_rows > 0) {

        // UPDATE existing tutor
        $upd = $conn->prepare("
            UPDATE class_tutors
            SET degree=?, department=?, year=?, tutor_priority=?
            WHERE faculty_id=?
        ");
        $upd->bind_param(
            "ssiss",
            $degree,
            $dept,
            $year,
            $priority,
            $facultyID
        );
        $upd->execute();
        $upd->close();

    } else {

        // CHECK priority conflict
        $chk2 = $conn->prepare("
            SELECT COUNT(*) cnt FROM class_tutors
            WHERE degree=? AND department=? AND year=? AND tutor_priority=?
        ");
        $chk2->bind_param("ssii", $degree, $dept, $year, $priority);
        $chk2->execute();
        $exists = $chk2->get_result()->fetch_assoc()['cnt'];
        $chk2->close();

        if ($exists > 0) {
            throw new Exception("Tutor priority already exists for this class");
        }

        // INSERT new tutor
        $ins = $conn->prepare("
            INSERT INTO class_tutors
            (degree, department, year, faculty_id, tutor_priority)
            VALUES (?, ?, ?, ?, ?)
        ");
        $ins->bind_param(
            "ssisi",
            $degree,
            $dept,
            $year,
            $facultyID,
            $priority
        );
        $ins->execute();
        $ins->close();
    }

} else {

    // If role changed to Department Staff → remove tutor record
    $del = $conn->prepare("
        DELETE FROM class_tutors WHERE faculty_id=?
    ");
    $del->bind_param("s", $facultyID);
    $del->execute();
    $del->close();
}


    $conn->commit();

} catch (Exception $e) {
    $conn->rollback();
    exit("Update failed: " . $e->getMessage());
}
echo "Faculty updated successfully.";


/* ---------- SEND MAIL ---------- */
/*$mailResult = sendFacultyUpdateMail(
    $email,
    $name,
    $facultyID,
    $degree,
    $dept,
    $deptType,
    $role
);

if ($mailResult === true) {
    echo "Faculty updated successfully. Faculty ID unchanged. Mail sent.";
} else {
    echo "Faculty updated successfully. Mail failed: $mailResult";
}*/
