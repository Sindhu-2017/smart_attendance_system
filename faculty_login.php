<?php
// faculty_login.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Login - Smart Attendance System</title>

    <style>
        body, html { margin: 0; padding: 0; width: 100%; height: 100%; font-family: "Poppins", sans-serif; }
        .background { position: fixed; width: 100%; height: 100%; background: url("images/clg.jpg") no-repeat center center/cover; filter: brightness(60%); z-index: -2; }
        .overlay { position: fixed; width: 100%; height: 100%; background: linear-gradient(-45deg, rgba(30,60,114,0.4), rgba(42,82,152,0.4), rgba(106,17,203,0.4), rgba(37,117,252,0.4)); background-size: 400% 400%; animation: gradientBG 12s ease infinite; z-index: -1; }

        @keyframes gradientBG { 0% {background-position:0% 50%;} 50% {background-position:100% 50%;} 100% {background-position:0% 50%;} }

        .login-box { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: rgba(255,255,255,0.14); padding: 40px 50px; width: 350px; border-radius: 18px; color: white; text-align: center; backdrop-filter: blur(10px); box-shadow: 0px 0px 20px rgba(0,0,0,0.4); }

        h2 { margin-bottom: 25px; font-size: 28px; font-weight: 600; }
        input { width: 100%; padding: 12px; margin: 10px 0; border-radius: 8px; border: none; font-size: 16px; }

        .btn { width: 100%; padding: 12px; margin-top: 15px; background: white; color: #2a5298; font-size: 18px; font-weight: bold; border-radius: 8px; cursor: pointer; transition: .3s; }
        .btn:hover { background: #2a5298; color: white; }

        .error { color: yellow; margin-top: 10px; font-size: 15px; }

        .back { margin-top: 20px; display: block; color: white; text-decoration: underline; }
    </style>
</head>

<body>

    <div class="background"></div>
    <div class="overlay"></div>

    <form action="faculty_login_check.php" method="POST" class="login-box">
        <h2>Faculty Login</h2>

        <input type="text" name="faculty_id" placeholder="Faculty ID" required>
        <input type="password" name="password" placeholder="Password" required>

        <?php if(isset($_GET['error'])): ?>
            <div class="error"><?= htmlspecialchars($_GET['error']) ?></div>
        <?php endif; ?>

        <button class="btn" type="submit">Login</button>

        <a href="login.html" class="back">Back</a>
    </form>

</body>
</html>
