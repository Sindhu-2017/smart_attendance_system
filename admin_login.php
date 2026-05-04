<?php
session_start();
$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $username = $_POST['username'];
    $password = $_POST['password'];

    // FIXED ADMIN LOGIN
    if ($username === "admin" && $password === "kasc123") {

        // Correct session variable
        $_SESSION['admin_id'] = 1;
        $_SESSION['admin_name'] = "Administrator";

        // Redirect to admin folder
        header("Location: admin_dashboard.php");
        exit();
    } else {
        $error = "Invalid admin username or password";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Smart Attendance System</title>

    <style>
        body, html{
            margin: 0; padding: 0; height: 100%; width: 100%;
            font-family: 'Poppins', sans-serif;
        }
        .background{
            position: fixed;
            height: 100%; width: 100%;
            background: url("images/clg.jpg") no-repeat center center/cover;
            filter: brightness(60%);
            z-index: -2;
        }
        .overlay{
            position: fixed;
            height: 100%; width: 100%;
            background: linear-gradient(-45deg,
                rgba(30,60,114,0.45),
                rgba(42,82,152,0.45),
                rgba(106,17,203,0.45),
                rgba(37,117,252,0.45)
            );
            animation: animate 12s infinite;
            z-index: -1;
        }
        @keyframes animate{
            0%{background-position: 0% 50%;}
            50%{background-position: 100% 50%;}
            100%{background-position: 0% 50%;}
        }

        .login-box{
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            width: 350px;
            padding: 40px 50px;
            text-align: center;
            background: rgba(255,255,255,0.15);
            border-radius: 18px;
            backdrop-filter: blur(12px);
            color: white;
            box-shadow: 0 0 18px rgba(0,0,0,0.4);
        }

        h2{ margin-bottom: 20px; font-size: 28px; }

        input{
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            border: none;
            font-size: 16px;
            margin-bottom: 10px;
        }

        .btn{
            width: 100%;
            padding: 12px;
            margin-top: 15px;
            border-radius: 8px;
            background: white;
            color: #2a5298;
            font-size: 18px; font-weight: bold;
            border: none; cursor: pointer;
            transition: .3s;
        }

        .btn:hover{
            background: #2a5298;
            color: white;
        }

        .error{
            color: #ffeb3b;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .back{
            margin-top: 20px;
            color: white;
            text-decoration: underline;
        }
    </style>
</head>

<body>

<div class="background"></div>
<div class="overlay"></div>

<form method="POST" class="login-box">
    <h2>Admin Login</h2>

    <?php if($error != ""){ ?>
        <div class="error"><?php echo $error; ?></div>
    <?php } ?>

    <input type="text" name="username" placeholder="Admin Username" required>
    <input type="password" name="password" placeholder="Password" required>

    <button type="submit" class="btn">Login</button>

    <a href="login.html" class="back">Back</a>
</form>

</body>
</html>
