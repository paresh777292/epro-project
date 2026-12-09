<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
    || stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
) {
    ob_start();
}

if (file_exists('../db_connect.php')) {
    include '../db_connect.php';
} elseif (file_exists('../config.php')) {
    include '../config.php';
}
require_once '../includes/mailer.php';
require_once '../includes/aurora_auth_shell.php';

$error = "";
$email_val = "";
$remember_checked = true;

$redirect_map = [
    'products'  => 'products.php',
    'my_orders' => 'my_orders.php',
    'invoice'   => 'my_orders.php',
    'payment'   => 'payment.php',
    'wishlist'  => 'wishlist.php',
    'cart'      => 'cart.php',
    'profile'   => 'profile.php'
];
$redirect_key = trim($_GET['redirect'] ?? $_POST['redirect'] ?? '');
$redirect_target = $redirect_map[$redirect_key] ?? 'products.php';
$is_ajax = epro_aurora_is_ajax();
$form_action = 'login.php' . ($redirect_key !== '' ? '?redirect=' . urlencode($redirect_key) : '');
$signup_href = 'signup.php' . ($redirect_key !== '' ? '?redirect=' . urlencode($redirect_key) : '');
$auth_timeout_seconds = 30;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $email_val = $email;
    $remember_checked = !empty($_POST['remember']);

    if ($password === '' && epro_aurora_session_is_expired('login', $auth_timeout_seconds)) {
        epro_aurora_init_session('login', $auth_timeout_seconds);
        if ($is_ajax) {
            epro_aurora_send_json(false, [
                'refresh' => true,
                'error' => 'Session expired after 30s without password. Refreshing...'
            ]);
        }
        header("Location: " . $form_action);
        exit();
    }

    if (!empty($email) && !empty($password)) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } elseif (!isset($conn) || !$conn) {
            $error = "Database connection is unavailable. Please try again.";
        } else {
            $stmt = $conn->prepare("SELECT id, name, email, password FROM users WHERE email = ? LIMIT 1");

            if (!$stmt) {
                $error = "Database error. Please try again.";
            } else {
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $res = $stmt->get_result();

                if ($res && $res->num_rows > 0) {
                    $user = $res->fetch_assoc();
                    if (epro_verify_and_upgrade_password($conn, 'users', $user['id'], $password, $user['password'])) {
                        $otp_res = epro_issue_email_otp($conn, $user['email'], $user['name'], 'login');
                        if (!($otp_res['ok'] ?? false)) {
                            $error = $otp_res['error'] ?? "Could not send login verification code. Please try again.";
                        } else {
                            unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email'], $_SESSION['pending_signup']);
                            $_SESSION['pending_login'] = [
                                'user_id' => intval($user['id']),
                                'name' => $user['name'],
                                'email' => $user['email'],
                                'redirect' => $redirect_target,
                                'remember' => $remember_checked,
                                'last_sent' => time()
                            ];
                            epro_store_otp_feedback($otp_res);
                            $stmt->close();

                            if ($is_ajax) {
                                epro_aurora_send_json(true, ['redirect' => 'verify_otp.php?purpose=login']);
                            }
                            header("Location: verify_otp.php?purpose=login");
                            exit();
                        }
                    } else {
                        $error = "Incorrect password. Please try again.";
                    }
                } else {
                    $error = "This email is not registered yet.";
                }
                $stmt->close();
            }
        }
    } else {
        $error = "Please fill in all fields.";
    }

    if ($is_ajax && $error !== "") {
        epro_aurora_send_json(false, ['error' => $error]);
    }
}

epro_aurora_init_session('login', $auth_timeout_seconds);
?>
<!DOCTYPE html>
<html lang="en">
<?php epro_render_aurora_auth_head('Sign in | E-PRO'); ?>
<body class="aurora-page">

<?php epro_render_aurora_scene_chrome('../index.php'); ?>

<main class="aurora-stage">
    <section
        id="auroraCard"
        class="aurora-card<?php echo $error === '' ? ' is-forming' : ' is-storm'; ?>"
        data-has-error="<?php echo $error !== '' ? '1' : '0'; ?>"
        aria-labelledby="auroraTitle"
    >
        <?php epro_render_aurora_brand_badge(); ?>

        <h1 id="auroraTitle" class="aurora-title">Welcome back</h1>
        <p class="aurora-subtitle">Sign in to E-PRO and watch the sky answer.</p>

        <div id="auroraAlert" class="aurora-alert" role="alert" <?php echo $error === '' ? 'hidden' : ''; ?>>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <span id="auroraAlertText"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>

        <form
            id="auroraAuthForm"
            class="aurora-form"
            method="POST"
            action="<?php echo htmlspecialchars($form_action, ENT_QUOTES, 'UTF-8'); ?>"
            data-mode="login"
            data-session-timeout="<?php echo intval($auth_timeout_seconds); ?>"
            novalidate
        >
            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect_key, ENT_QUOTES, 'UTF-8'); ?>">

            <div class="aurora-field">
                <label class="aurora-label" for="loginEmail">Email</label>
                <div class="aurora-input-wrap">
                    <input
                        id="loginEmail"
                        class="aurora-input"
                        type="email"
                        name="email"
                        value="<?php echo htmlspecialchars($email_val, ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="you@example.com"
                        autocomplete="email"
                        required
                    >
                </div>
            </div>

            <div class="aurora-field">
                <label class="aurora-label" for="loginPassword">Password</label>
                <div class="aurora-input-wrap">
                    <input
                        id="loginPassword"
                        class="aurora-input has-toggle"
                        type="password"
                        name="password"
                        placeholder="Your password"
                        autocomplete="current-password"
                        required
                    >
                    <?php epro_render_aurora_password_toggle('loginPassword'); ?>
                </div>
            </div>

            <div class="aurora-row">
                <label class="aurora-checkbox">
                    <input type="checkbox" name="remember" value="1" <?php echo $remember_checked ? 'checked' : ''; ?>>
                    <span class="aurora-checkbox-box" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                    </span>
                    <span>Keep me signed in</span>
                </label>

                <button type="button" id="auroraForgotBtn" class="aurora-link-btn">Forgot password?</button>
            </div>

            <div id="auroraHelpNote" class="aurora-help-note" hidden>
                Need to reset your password? Contact E-PRO store support or update your password anytime from <strong>Profile Settings</strong> once signed in.
            </div>

            <button type="submit" name="login" value="1" class="aurora-submit-btn">
                <span class="btn-label">Sign in</span>
            </button>
        </form>

        <div class="aurora-footer">
            Don't have an account?
            <a href="<?php echo htmlspecialchars($signup_href, ENT_QUOTES, 'UTF-8'); ?>">Sign up</a>
        </div>
        <div class="aurora-meta-note">Protected by 6-digit email verification</div>
        <?php epro_render_aurora_session_note($auth_timeout_seconds); ?>
    </section>
</main>

<?php epro_render_aurora_auth_scripts(); ?>
</body>
</html>
