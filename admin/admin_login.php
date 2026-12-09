<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Handle admin logout before redirecting logged-in admin back to dashboard
if (isset($_GET['logout'])) {
    unset($_SESSION['admin']);
    header("Location: admin_login.php");
    exit();
}

// 1. Agar Admin pehle se login hai toh Dashboard bhejo
if (isset($_SESSION['admin'])) {
    header("Location: dashboard.php");
    exit();
}

// 2. Database Connection Include
if (file_exists(__DIR__ . '/../db_connect.php')) {
    include __DIR__ . '/../db_connect.php';
} elseif (file_exists(__DIR__ . '/../config.php')) {
    include __DIR__ . '/../config.php';
}

$error = "";

// 3. Login Check Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {
        if (isset($conn) && $conn) {
            $stmt = $conn->prepare("SELECT id, username, password FROM admin WHERE username = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("s", $username);
                $stmt->execute();
                $res = $stmt->get_result();

                if ($res && $res->num_rows > 0) {
                    $row = $res->fetch_assoc();
                    if (epro_verify_and_upgrade_password($conn, 'admin', $row['id'], $password, $row['password'])) {
                        $_SESSION['admin'] = $row['username'];
                        $stmt->close();
                        header("Location: dashboard.php");
                        exit();
                    } else {
                        $error = "Galat Password!";
                    }
                } else {
                    $error = "Admin Username nahi mila!";
                }
                $stmt->close();
            } else {
                $error = "Database error!";
            }
        } else {
            $error = "Database connect nahi hai!";
        }
    } else {
        $error = "Kripya Username aur Password dono bharein!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - E-PRO</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(epro_asset_url('assets/css/glass.css')); ?>">
    <style>
        body.glass-page {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .login-card {
            width: 100%;
            max-width: 390px;
            padding: 36px 30px;
            text-align: center;
        }
        .admin-icon {
            width: 64px;
            height: 64px;
            margin: 0 auto 16px auto;
            border-radius: 16px;
            background: linear-gradient(135deg, rgba(129, 140, 248, 0.2), rgba(129, 140, 248, 0.2));
            border: 1px solid rgba(129, 140, 248, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            color: #818cf8;
        }
        .login-card h2 {
            margin-bottom: 6px;
            font-size: 24px;
            background: linear-gradient(90deg, #a5b4fc, #818cf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .login-sub {
            color: #94a3b8;
            font-size: 13px;
            margin-bottom: 22px;
        }
        .input-group { margin-bottom: 16px; text-align: left; }
        .input-group label { display: block; font-size: 13px; margin-bottom: 6px; color: #cbd5e1; }
        .back-link { display: inline-block; margin-top: 18px; text-decoration: none; color: #94a3b8; font-size: 13px; }
        .back-link:hover { color: #818cf8; }
    </style>
</head>
<body class="glass-page">

<div class="glass-card login-card">
    <div class="admin-icon"><i class="fa-solid fa-shield-halved"></i></div>
    <h2>Admin Login</h2>
    <p class="login-sub">Sign in to manage E-PRO Glassy Dashboard</p>

    <?php if (!empty($error)): ?>
        <div class="glass-alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- Action hamesha current file par rahega -->
    <form method="POST" action="admin_login.php">
        <div class="input-group">
            <label>Username</label>
            <input type="text" class="glass-input" name="username" placeholder="Enter username" required>
        </div>

        <div class="input-group">
            <label>Password</label>
            <input type="password" class="glass-input" name="password" placeholder="Enter password" required>
        </div>

        <button type="submit" name="login" class="glass-btn" style="margin-top:8px;">
            <i class="fa-solid fa-right-to-bracket"></i> Login to Panel
        </button>
    </form>

    <a href="../index.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to Store</a>
</div>

</body>
</html>