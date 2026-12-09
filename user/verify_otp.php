<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (file_exists('../db_connect.php')) {
    include '../db_connect.php';
} elseif (file_exists('../config.php')) {
    include '../config.php';
}

require_once '../includes/mailer.php';

function epro_mask_email($email) {
    $parts = explode('@', (string)$email, 2);
    if (count($parts) !== 2) {
        return htmlspecialchars((string)$email);
    }
    $local = $parts[0];
    $domain = $parts[1];
    $prefix = substr($local, 0, min(2, strlen($local)));
    return htmlspecialchars($prefix . str_repeat('*', max(3, strlen($local) - 2)) . '@' . $domain);
}

$allowed_redirects = [
    'products.php',
    'my_orders.php',
    'payment.php',
    'wishlist.php',
    'cart.php',
    'profile.php'
];

$purpose = trim($_POST['purpose'] ?? $_GET['purpose'] ?? '');
if (!in_array($purpose, ['signup', 'login'], true)) {
    if (!empty($_SESSION['pending_signup'])) {
        $purpose = 'signup';
    } elseif (!empty($_SESSION['pending_login'])) {
        $purpose = 'login';
    } else {
        header('Location: login.php');
        exit();
    }
}

$session_key = ($purpose === 'signup') ? 'pending_signup' : 'pending_login';
$pending = $_SESSION[$session_key] ?? null;

if (!$pending || empty($pending['email'])) {
    header('Location: ' . ($purpose === 'signup' ? 'signup.php' : 'login.php'));
    exit();
}

$email = $pending['email'];
$name = $pending['name'] ?? 'Customer';
$is_local_dev = epro_is_local_request();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($conn) || !$conn) {
        $error = 'Database connection is unavailable.';
    } elseif (isset($_POST['resend'])) {
        $elapsed = time() - intval($pending['last_sent'] ?? 0);
        $cooldown = 30;
        if ($elapsed < $cooldown) {
            $wait = $cooldown - $elapsed;
            $error = "Please wait {$wait} second(s) before requesting another verification code.";
        } else {
            $otp_res = epro_issue_email_otp($conn, $email, $name, $purpose);
            if (!($otp_res['ok'] ?? false)) {
                $error = $otp_res['error'] ?? 'Could not generate a new verification code.';
            } else {
                $_SESSION[$session_key]['last_sent'] = time();
                $fb = epro_store_otp_feedback($otp_res);
                $mode = $fb['mail_mode'];
                if (in_array($mode, ['smtp', 'https'], true)) {
                    $success = 'A fresh 6-digit verification code has been sent to your email.';
                } elseif ($mode === 'unconfigured' && $is_local_dev) {
                    $success = 'A fresh 6-digit verification code has been generated below for local testing.';
                } else {
                    $error = 'Could not email the verification code. Please check your mail settings.';
                }
            }
        }
    } elseif (isset($_POST['verify_otp']) || isset($_POST['otp_code'])) {
        $entered_code = preg_replace('/\s+/', '', $_POST['otp_code'] ?? '');
        $ver = epro_verify_email_otp($conn, $email, $purpose, $entered_code);

        if (!($ver['ok'] ?? false)) {
            $error = $ver['message'] ?? 'Verification failed.';
        } else {
            epro_ensure_otp_schema($conn);

            if ($purpose === 'signup') {
                $chk = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                if (!$chk) {
                    $error = 'Database error. Please try again.';
                } else {
                    $chk->bind_param("s", $email);
                    $chk->execute();
                    $existing = $chk->get_result();
                    if ($existing && $existing->num_rows > 0) {
                        $chk->close();
                        unset($_SESSION['pending_signup'], $_SESSION['otp_feedback']);
                        $error = 'This email is already registered! Please log in instead.';
                    } else {
                        $chk->close();
                        $ins = $conn->prepare("INSERT INTO users (name, email, password, is_verified) VALUES (?, ?, ?, 1)");
                        if (!$ins) {
                            $error = 'Database error while creating your account.';
                        } else {
                            $pwd_hash = $pending['password_hash'] ?? '';
                            $ins->bind_param("sss", $name, $email, $pwd_hash);
                            if ($ins->execute()) {
                                $new_user_id = $ins->insert_id;
                                $ins->close();
                                session_regenerate_id(true);
                                $_SESSION['user_id'] = $new_user_id;
                                $_SESSION['user_name'] = $name;
                                $_SESSION['user_email'] = $email;
                                unset($_SESSION['pending_signup'], $_SESSION['otp_feedback']);
                                header('Location: products.php');
                                exit();
                            } else {
                                $error = 'Could not complete registration. Please try again.';
                                error_log('Verified signup SQL error: ' . $ins->error);
                                $ins->close();
                            }
                        }
                    }
                }
            } else {
                $uid = intval($pending['user_id'] ?? 0);
                if ($uid <= 0) {
                    $error = 'Login session expired. Please log in again.';
                } else {
                    $upd = $conn->prepare("UPDATE users SET is_verified = 1 WHERE id = ?");
                    if ($upd) {
                        $upd->bind_param("i", $uid);
                        $upd->execute();
                        $upd->close();
                    }
                    $target = $pending['redirect'] ?? 'products.php';
                    if (!in_array($target, $allowed_redirects, true)) {
                        $target = 'products.php';
                    }
                    session_regenerate_id(true);
                    if (!empty($pending['remember'])) {
                        $cookie_params = session_get_cookie_params();
                        setcookie(session_name(), session_id(), [
                            'expires' => time() + (60 * 60 * 24 * 30),
                            'path' => $cookie_params['path'] ?: '/',
                            'domain' => $cookie_params['domain'] ?: '',
                            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                            'httponly' => true,
                            'samesite' => 'Lax'
                        ]);
                    }
                    $_SESSION['user_id'] = $uid;
                    $_SESSION['user_name'] = $name;
                    $_SESSION['user_email'] = $email;
                    unset($_SESSION['pending_login'], $_SESSION['otp_feedback']);
                    header('Location: ' . $target);
                    exit();
                }
            }
        }
    }
}

$feedback = $_SESSION['otp_feedback'] ?? ['mail_mode' => 'unconfigured', 'mail_error' => '', 'dev_otp' => null];
$mail_mode = $feedback['mail_mode'] ?? 'unconfigured';
$mail_error = $feedback['mail_error'] ?? '';
$dev_otp = ($is_local_dev && $mail_mode === 'unconfigured') ? ($feedback['dev_otp'] ?? null) : null;
$masked_email = epro_mask_email($email);
$heading = ($purpose === 'signup') ? 'Verify Your Email' : 'Login Verification';
$subtitle = ($purpose === 'signup')
    ? "Enter the 6-digit verification code sent to <strong>{$masked_email}</strong> to activate your new E-PRO account."
    : "Enter the 6-digit verification code sent to <strong>{$masked_email}</strong> to complete your login.";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($heading); ?> | E-PRO</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(epro_asset_url('assets/css/glass.css')); ?>">
    <style>
        .otp-wrap {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }
        .otp-card {
            width: 100%;
            max-width: 440px;
            padding: 34px 28px;
        }
        .otp-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(129, 140, 248, 0.14);
            border: 1px solid rgba(129, 140, 248, 0.35);
            color: #818cf8;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 14px;
        }
        .otp-input {
            text-align: center;
            font-size: 26px;
            font-weight: 700;
            letter-spacing: 10px;
            padding: 14px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        }
        .dev-preview {
            margin-bottom: 16px;
            padding: 12px 14px;
            border-radius: 12px;
            background: rgba(245, 158, 11, 0.12);
            border: 1px dashed rgba(245, 158, 11, 0.45);
            color: #fde68a;
            font-size: 12.5px;
            line-height: 1.5;
        }
        .dev-otp-code {
            display: inline-block;
            margin-top: 6px;
            padding: 4px 10px;
            border-radius: 8px;
            background: rgba(12, 12, 16, 0.85);
            border: 1px solid rgba(129, 140, 248, 0.4);
            color: #34d399;
            font-size: 18px;
            letter-spacing: 5px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        }
        .info-box {
            margin-bottom: 16px;
            padding: 11px 14px;
            border-radius: 12px;
            background: rgba(129, 140, 248, 0.12);
            border: 1px solid rgba(129, 140, 248, 0.3);
            color: #e0e7ff;
            font-size: 12.5px;
        }
        .resend-row {
            margin-top: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .resend-btn {
            background: transparent;
            border: 1px solid rgba(129, 140, 248, 0.4);
            color: #818cf8;
            padding: 8px 14px;
            border-radius: 10px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        .resend-btn:hover {
            background: rgba(129, 140, 248, 0.14);
        }
        .back-link {
            color: #94a3b8;
            font-size: 12.5px;
            text-decoration: none;
        }
        .back-link:hover { color: #f8fafc; }
    </style>
</head>
<body class="glass-page">
<div class="otp-wrap">
    <div class="glass-card otp-card">
        <div class="otp-badge">
            <i class="fa-solid fa-envelope-circle-check"></i>
            <span><?php echo ($purpose === 'signup') ? 'Account Verification' : 'Two-Step Login'; ?></span>
        </div>

        <h2 class="glass-title" style="font-size:24px;margin-bottom:8px;"><?php echo htmlspecialchars($heading); ?></h2>
        <p class="glass-subtitle" style="margin-bottom:18px;"><?php echo $subtitle; ?></p>

        <?php if (!empty($error)): ?>
            <div class="glass-alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="glass-alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php if (in_array($mail_mode, ['smtp', 'https'], true)): ?>
            <div class="info-box">
                <i class="fa-solid fa-paper-plane"></i>
                Verification email sent to <strong><?php echo $masked_email; ?></strong>. Check your Inbox or Spam folder.
            </div>
        <?php elseif ($mail_mode === 'smtp_error'): ?>
            <div class="glass-alert-error">
                Email delivery failed<?php echo $mail_error ? ': ' . htmlspecialchars($mail_error) : ''; ?>.
                <?php if (!$is_local_dev): ?>
                    On Render Free tier, outbound SMTP ports (25/465/587) are blocked — set <code>MAIL_WEBHOOK_URL</code> or <code>BREVO_API_KEY</code> in Environment Variables.
                <?php else: ?>
                    Check <code>includes/mail_secrets.php</code>.
                <?php endif; ?>
            </div>
        <?php elseif ($mail_mode === 'unconfigured' && $dev_otp): ?>
            <div class="dev-preview">
                <div><strong><i class="fa-solid fa-flask"></i> Local Dev Preview (SMTP not configured yet)</strong></div>
                <div>Your verification code for testing on localhost:</div>
                <div class="dev-otp-code"><?php echo htmlspecialchars($dev_otp); ?></div>
                <div style="margin-top:6px;color:#cbd5e1;">To send real emails to Gmail/Inbox, add your Gmail App Password in <code>includes/mail_secrets.php</code>.</div>
            </div>
        <?php elseif ($mail_mode === 'unconfigured'): ?>
            <div class="glass-alert-error">
                Email delivery is not configured on this server yet. Please ask the store owner to configure SMTP credentials.
            </div>
        <?php endif; ?>

        <form method="POST" action="verify_otp.php?purpose=<?php echo urlencode($purpose); ?>">
            <input type="hidden" name="purpose" value="<?php echo htmlspecialchars($purpose); ?>">
            <div style="margin-bottom:16px;">
                <label style="display:block;font-size:13px;color:#94a3b8;margin-bottom:8px;">6-Digit Verification Code</label>
                <input
                    type="text"
                    name="otp_code"
                    class="glass-input otp-input"
                    maxlength="6"
                    inputmode="numeric"
                    pattern="[0-9]{6}"
                    autocomplete="one-time-code"
                    placeholder="000000"
                    required
                    autofocus
                >
            </div>
            <button type="submit" name="verify_otp" value="1" class="glass-btn" style="width:100%;">
                <i class="fa-solid fa-shield-check"></i>
                <?php echo ($purpose === 'signup') ? 'Verify & Activate Account' : 'Verify Code & Log In'; ?>
            </button>
        </form>

        <div class="resend-row">
            <form method="POST" action="verify_otp.php?purpose=<?php echo urlencode($purpose); ?>" style="margin:0;">
                <input type="hidden" name="purpose" value="<?php echo htmlspecialchars($purpose); ?>">
                <button type="submit" name="resend" value="1" class="resend-btn">
                    <i class="fa-solid fa-rotate-right"></i> Resend Code
                </button>
            </form>
            <a class="back-link" href="<?php echo ($purpose === 'signup') ? 'signup.php' : 'login.php'; ?>">
                <i class="fa-solid fa-arrow-left"></i> Back to <?php echo ($purpose === 'signup') ? 'Sign Up' : 'Login'; ?>
            </a>
        </div>
    </div>
</div>
</body>
</html>
