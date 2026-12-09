<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db_connect.php';

// Check if user is actually logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=profile");
    exit();
}

$user_id = intval($_SESSION['user_id']);
$has_phone_col = false;
$col_res = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'phone'");
if ($col_res && mysqli_num_rows($col_res) > 0) {
    $has_phone_col = true;
}

$success_msg = "";
$error_msg = "";

// Handle Profile & Password Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $new_name = trim($_POST['name'] ?? '');
        $new_phone = trim($_POST['phone'] ?? '');

        if (strlen($new_name) < 2) {
            $error_msg = "Full name must be at least 2 characters.";
        } elseif ($has_phone_col && $new_phone !== '' && !preg_match('/^\d{10}$/', $new_phone)) {
            $error_msg = "Please enter a valid 10-digit mobile number.";
        } else {
            if ($has_phone_col) {
                $phone_val = ($new_phone !== '') ? $new_phone : null;
                $upd = $conn->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
                $upd->bind_param("ssi", $new_name, $phone_val, $user_id);
            } else {
                $upd = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
                $upd->bind_param("si", $new_name, $user_id);
            }
            if ($upd && $upd->execute()) {
                $_SESSION['user_name'] = $new_name;
                $success_msg = "Profile settings updated successfully.";
            } else {
                $error_msg = "Could not update profile settings.";
            }
            if ($upd) $upd->close();
        }
    } elseif ($action === 'change_password') {
        $current_pw = $_POST['current_password'] ?? '';
        $new_pw = $_POST['new_password'] ?? '';
        $confirm_pw = $_POST['confirm_password'] ?? '';

        if ($current_pw === '' || $new_pw === '' || $confirm_pw === '') {
            $error_msg = "Please fill in all password fields.";
        } elseif (strlen($new_pw) < 4) {
            $error_msg = "New password must be at least 4 characters.";
        } elseif ($new_pw !== $confirm_pw) {
            $error_msg = "New password and confirmation do not match.";
        } else {
            $pw_stmt = $conn->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
            $pw_stmt->bind_param("i", $user_id);
            $pw_stmt->execute();
            $pw_row = $pw_stmt->get_result()->fetch_assoc();
            $pw_stmt->close();

            if ($pw_row && epro_verify_and_upgrade_password($conn, 'users', $user_id, $current_pw, $pw_row['password'])) {
                $new_hash = password_hash($new_pw, PASSWORD_DEFAULT);
                $upd_pw = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $upd_pw->bind_param("si", $new_hash, $user_id);
                if ($upd_pw->execute()) {
                    $success_msg = "Password changed successfully.";
                } else {
                    $error_msg = "Failed to update password.";
                }
                $upd_pw->close();
            } else {
                $error_msg = "Current password is incorrect.";
            }
        }
    }
}

$phone_select = $has_phone_col ? "phone" : "'' AS phone";
$query_stmt = $conn->prepare("SELECT id, name, email, {$phone_select}, created_at FROM users WHERE id = ?");
$query_stmt->bind_param("i", $user_id);
$query_stmt->execute();
$query_result = $query_stmt->get_result();

if ($query_result->num_rows === 0) {
    $_SESSION = [];
    session_destroy();
    header("Location: login.php?redirect=profile");
    exit();
}

$user = $query_result->fetch_assoc();
$query_stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile & Settings - E-PRO Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(epro_asset_url('assets/css/glass.css')); ?>">
    <style>
        .settings-grid {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 24px;
            align-items: start;
        }
        .profile-card { padding: 32px 28px; text-align: center; }
        .settings-card { padding: 28px; margin-bottom: 22px; }
        .settings-card h3 {
            font-size: 18px;
            color: #818cf8;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .big-avatar {
            width: 92px;
            height: 92px;
            background: linear-gradient(135deg, #4f46e5, #818cf8);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            font-weight: 700;
            margin: 0 auto 16px;
            text-transform: uppercase;
            box-shadow: 0 8px 24px rgba(129, 140, 248, 0.35);
            border: 2px solid rgba(255, 255, 255, 0.25);
        }
        .profile-card h2 { margin: 6px 0 4px; font-size: 22px; color: #f8fafc; }
        .profile-sub { color: #94a3b8; font-size: 13px; margin-bottom: 20px; }
        .info-box {
            text-align: left;
            background: rgba(12, 12, 16, 0.72);
            border: 1px solid rgba(255, 255, 255, 0.08);
            padding: 16px;
            border-radius: 14px;
            margin-bottom: 20px;
        }
        .info-item {
            margin-bottom: 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 8px;
        }
        .info-item:last-child { margin-bottom: 0; border-bottom: none; padding-bottom: 0; }
        .label { font-size: 11px; color: #818cf8; letter-spacing: 0.8px; display: block; margin-bottom: 2px; }
        .value { font-size: 15px; color: #f1f5f9; font-weight: 500; }
        .btn-group { display: flex; flex-wrap: wrap; gap: 10px; }
        .btn-group .glass-btn { flex: 1 1 45%; }
        .form-field { margin-bottom: 14px; text-align: left; }
        .form-field label { display: block; font-size: 13px; color: #cbd5e1; margin-bottom: 6px; }
        @media (max-width: 820px) {
            .settings-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body class="glass-page">

<nav class="glass-navbar">
    <div class="epro-nav-brand-group">
        <button type="button" class="epro-menu-trigger" onclick="LeftSidebarManager.open()" aria-label="Open menu">
            <i class="fa-solid fa-bars"></i> All
        </button>
        <a href="../index.php" class="logo"><i class="fa-solid fa-bolt"></i> E-PRO</a>
    </div>
    <div class="glass-nav-links">
        <a href="../index.php">Home</a>
        <a href="products.php">Products</a>
        <a href="wishlist.php">Wishlist</a>
        <a href="my_orders.php">My Orders</a>
        <a href="profile.php" class="active">Profile Settings</a>
        <a href="cart.php">Cart</a>
    </div>
</nav>

<div class="glass-shell">
    <h1 class="glass-title">Account & Profile Settings</h1>
    <p class="glass-subtitle">Manage your personal details, security, and store shortcuts</p>

    <?php if ($success_msg !== ''): ?>
        <div class="glass-alert-success"><?php echo htmlspecialchars($success_msg); ?></div>
    <?php endif; ?>
    <?php if ($error_msg !== ''): ?>
        <div class="glass-alert-error"><?php echo htmlspecialchars($error_msg); ?></div>
    <?php endif; ?>

    <div class="settings-grid">
        <div class="glass-card profile-card">
            <div class="big-avatar">
                <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
            </div>
            <h2><?php echo htmlspecialchars($user['name']); ?></h2>
            <p class="profile-sub">Member since <?php echo date('M Y', strtotime($user['created_at'])); ?></p>

            <div class="info-box">
                <div class="info-item">
                    <span class="label">EMAIL ADDRESS</span>
                    <span class="value"><?php echo htmlspecialchars($user['email']); ?></span>
                </div>
                <?php if ($has_phone_col): ?>
                    <div class="info-item">
                        <span class="label">MOBILE NUMBER</span>
                        <span class="value"><?php echo !empty($user['phone']) ? htmlspecialchars($user['phone']) : 'Not set'; ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="btn-group">
                <a href="my_orders.php" class="glass-btn"><i class="fa-solid fa-box-open"></i> Manage Orders</a>
                <a href="wishlist.php" class="glass-btn"><i class="fa-solid fa-heart"></i> Wishlist</a>
                <a href="products.php" class="glass-btn"><i class="fa-solid fa-store"></i> Shop</a>
                <a href="../logout.php" class="glass-btn glass-btn-danger"><i class="fa-solid fa-power-off"></i> Sign Out</a>
            </div>
        </div>

        <div>
            <form method="POST" action="profile.php" class="glass-card settings-card">
                <input type="hidden" name="action" value="update_profile">
                <h3><i class="fa-solid fa-user-pen"></i> Personal Information</h3>
                <div class="form-field">
                    <label for="profileName">Full Name</label>
                    <input id="profileName" type="text" name="name" class="glass-input" value="<?php echo htmlspecialchars($user['name']); ?>" required minlength="2">
                </div>
                <div class="form-field">
                    <label>Email Address (Read-only)</label>
                    <input type="email" class="glass-input" value="<?php echo htmlspecialchars($user['email']); ?>" disabled style="opacity:0.7;">
                </div>
                <?php if ($has_phone_col): ?>
                    <div class="form-field">
                        <label for="profilePhone">Mobile Number (10 digits)</label>
                        <input id="profilePhone" type="tel" name="phone" class="glass-input" pattern="\d{10}" maxlength="10"
                               value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="e.g. 9876543210">
                    </div>
                <?php endif; ?>
                <button type="submit" class="glass-btn glass-btn-success">
                    <i class="fa-solid fa-floppy-disk"></i> Save Profile Settings
                </button>
            </form>

            <form method="POST" action="profile.php" class="glass-card settings-card">
                <input type="hidden" name="action" value="change_password">
                <h3><i class="fa-solid fa-key"></i> Security & Password</h3>
                <div class="form-field">
                    <label for="currentPassword">Current Password</label>
                    <input id="currentPassword" type="password" name="current_password" class="glass-input" placeholder="Enter current password" required>
                </div>
                <div class="form-field">
                    <label for="newPassword">New Password</label>
                    <input id="newPassword" type="password" name="new_password" class="glass-input" placeholder="Minimum 4 characters" minlength="4" required>
                </div>
                <div class="form-field">
                    <label for="confirmPassword">Confirm New Password</label>
                    <input id="confirmPassword" type="password" name="confirm_password" class="glass-input" placeholder="Re-enter new password" minlength="4" required>
                </div>
                <button type="submit" class="glass-btn">
                    <i class="fa-solid fa-shield-halved"></i> Update Password
                </button>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/left_sidebar.php'; ?>
</body>
</html>
