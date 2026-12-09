<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (file_exists('../db_connect.php')) {
    include '../db_connect.php';
} elseif (file_exists('../config.php')) {
    include '../config.php';
}
require_once '../includes/mailer.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($name) && !empty($email) && !empty($password)) {
        if (strlen($password) < 4) {
            $error = "Password must be at least 4 characters!";
        } elseif (isset($conn) && $conn) {
            // Validate email format
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Invalid email format!";
            } else {
                // 1. Check if email already exists (SECURE - prepared statement)
                $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                $check_stmt->bind_param("s", $email);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();

                if ($check_result && $check_result->num_rows > 0) {
                    $error = "This email is already registered!" ;
                } else {
                    // 2. Issue 6-digit email verification code before creating the account
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    if (!$password_hash) {
                        $error = "Security error. Please try again.";
                    } else {
                        $otp_res = epro_issue_email_otp($conn, $email, $name, 'signup');
                        if (!($otp_res['ok'] ?? false)) {
                            $error = $otp_res['error'] ?? "Could not send verification code. Please try again.";
                        } else {
                            unset($_SESSION['pending_login'], $_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email']);
                            $_SESSION['pending_signup'] = [
                                'name' => $name,
                                'email' => $email,
                                'password_hash' => $password_hash,
                                'last_sent' => time()
                            ];
                            epro_store_otp_feedback($otp_res);

                            $check_stmt->close();
                            header("Location: verify_otp.php?purpose=signup");
                            exit();
                        }
                    }
                }
                $check_stmt->close();
            }
        } else {
            $error = "Database cannot be connected!";
        }
    } else {
        $error = "Please fill in all fields!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sign Up | E-PRO</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins', sans-serif; }
        body {
            background-color: #09090b;
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(129, 140, 248, 0.18) 0%, transparent 40%),
                radial-gradient(circle at 90% 80%, rgba(129, 140, 248, 0.18) 0%, transparent 40%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #f8fafc;
        }
        .card {
            background: rgba(24, 24, 27, 0.65);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 18px;
            padding: 35px 30px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.4);
        }
        h2 { text-align: center; margin-bottom: 20px; background: linear-gradient(90deg, #a5b4fc, #818cf8); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }
        .input-group { margin-bottom: 15px; }
        label { display: block; font-size: 13px; margin-bottom: 6px; color: #94a3b8; }
        input {
            width: 100%;
            padding: 12px 14px;
            background: rgba(12, 12, 16, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 10px;
            color: white;
            font-size: 14px;
            outline: none;
        }
        input:focus { border-color: #818cf8; }
        .btn {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, #4f46e5, #818cf8);
            border: none;
            border-radius: 10px;
            color: white;
            font-weight: 600;
            font-size: 15px;
            cursor: pointer;
            margin-top: 10px;
        }
        .btn:hover { opacity: 0.9; }
        .error { background: rgba(244, 63, 94, 0.2); color: #f43f5e; padding: 10px; border-radius: 8px; font-size: 13px; margin-bottom: 15px; text-align: center; }
        .link { text-align: center; margin-top: 15px; font-size: 13px; color: #94a3b8; }
        .link a { color: #818cf8; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>

<div class="card">
    <h2>Create Account</h2>
    <?php if (!empty($error)): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" action="signup.php">
        <div class="input-group">
            <label>Full Name</label>
            <input type="text" name="name" placeholder="Enter full name" required>
        </div>
        <div class="input-group">
            <label>Email Address</label>
            <input type="email" name="email" placeholder="example@gmail.com" required>
        </div>
        <div class="input-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="Create password" required>
        </div>
        <button type="submit" name="signup" class="btn">Send Verification Code &amp; Sign Up</button>
    </form>
    <div class="link">
        Already have an account? <a href="login.php">Login</a>
    </div>
</div>

</body>
</html>