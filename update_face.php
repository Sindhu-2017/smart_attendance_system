<?php
session_start();
require_once __DIR__ . "/config.php";

if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit;
}

$student_id = (int)$_SESSION['student_id'];
$regno = $_SESSION['regno'];

$message = "";
$status = "";

/* ============================
   CHECK LAST FACE UPDATE
============================ */
$face_check = $conn->prepare("
    SELECT last_updated 
    FROM face_datasets 
    WHERE student_id=? 
    LIMIT 1
");
$face_check->bind_param("i", $student_id);
$face_check->execute();
$face_data = $face_check->get_result()->fetch_assoc();
$face_check->close();

$last_updated = $face_data['last_updated'] ?? null;

$can_update = true;

if ($last_updated) {
    $last_date = new DateTime($last_updated);
    $next_allowed = (clone $last_date)->modify('+1 month');
    $now = new DateTime();

    if ($now < $next_allowed) {
        $can_update = false;
    }
}


if (isset($_POST['update_face']) && $can_update) {

    $student_id_esc = escapeshellarg($student_id);
    $regno_esc = escapeshellarg($regno);

    $python = '"C:\\Users\\231ct\\AppData\\Local\\Programs\\Python\\Python311\\python.exe"';

    $capture_command = $python . " python/capture_faces.py $student_id_esc $regno_esc 2>&1";
    $train_command = $python . " python/train_model.py 2>&1";

    $capture_output = shell_exec($capture_command);

    if (strpos($capture_output, "Face capture completed") !== false) {

        shell_exec($train_command);

        $status = "success";
        $message = "Face dataset captured and trained successfully.";

        $update = $conn->prepare("
            INSERT INTO face_datasets (student_id, regno, trained, last_updated)
            VALUES (?, ?, 1, NOW())
            ON DUPLICATE KEY UPDATE 
                trained = 1,
                last_updated = NOW()
        ");
        $update->bind_param("is", $student_id, $regno);
        $update->execute();
        $update->close();

    } else {
        $status = "error";
        $message = "Face capture failed. Please try again.";
    }
}

?>
<!DOCTYPE html>
<html>
<head>
<title>Update Face Dataset</title>
<style>
body{
    font-family:Arial;
    background:#0f2027;
    color:white;
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
}
.card{
    background:#1c2b36;
    padding:40px;
    border-radius:15px;
    text-align:center;
    width:400px;
}
button{
    padding:12px 20px;
    border:none;
    border-radius:8px;
    background:#00e676;
    font-weight:bold;
    cursor:pointer;
}
.success{color:#00e676;margin-top:15px;}
.error{color:#ff5252;margin-top:15px;}
</style>
</head>
<body>

<div class="card">
    <h2>Update Face Dataset</h2>
    <?php if($last_updated): ?>
    <p style="font-size:13px;opacity:.8;">
        Last updated on: 
        <b><?= date("d M Y", strtotime($last_updated)) ?></b>
    </p>
<?php endif; ?>


    <p>This will capture 120 face images and retrain your model.</p>

    <form method="post">
       <?php if($can_update): ?>
    <button name="update_face">Start Face Capture</button>
<?php else: ?>
    <button disabled style="background:#888;cursor:not-allowed;">
        Face update allowed once per month
    </button>

    <p style="margin-top:10px;font-size:13px;color:#ffcc00;">
        Next update available after 
        <b>
        <?= (new DateTime($last_updated))->modify('+1 month')->format("d M Y") ?>
        </b>
    </p>
<?php endif; ?>

    </form>

    <?php if($message): ?>
        <div class="<?= $status ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

</div>

</body>
</html>
