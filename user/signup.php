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
$name_val = "";
$email_val = "";
$redirect_key = trim($_GET['redirect'] ?? $_POST['redirect'] ?? '');
$is_ajax = epro_aurora_is_ajax();
$form_action = 'signup.php' . ($redirect_key !== '' ? '?redirect=' . urlencode($redirect_key) : '');
$login_href = 'login.php' . ($redirect_key !== '' ? '?redirect=' . urlencode($redirect_key) : '');
$auth_timeout_seconds = 30;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $name_val = $name;
    $email_val = $email;

    if ($password === '' && epro_aurora_session_is_expired('signup', $auth_timeout_seconds)) {
        epro_aurora_init_session('signup', $auth_timeout_seconds);
        if ($is_ajax) {
            epro_aurora_send_json(false, [
                'refresh' => true,
                'error' => 'Session expired after 30s without password. Refreshing...'
            ]);
        }
        header("Location: " . $form_action);
        exit();
    }

    if (!empty($name) && !empty($email) && !empty($password)) {
        if (strlen($password) < 4) {
            $error = "Password must be at least 4 characters!";
        } elseif (isset($conn) && $conn) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Please enter a valid email address.";
            } else {
                $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                $check_stmt->bind_param("s", $email);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();

                if ($check_result && $check_result->num_rows > 0) {
                    $error = "This email is already registered!";
                } else {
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

                            if ($is_ajax) {
                                epro_aurora_send_json(true, ['redirect' => 'verify_otp.php?purpose=signup']);
                            }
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
        $error = "Please fill in all fields.";
    }

    if ($is_ajax && $error !== "") {
        epro_aurora_send_json(false, ['error' => $error]);
    }
}

epro_aurora_init_session('signup', $auth_timeout_seconds);
?>
<!DOCTYPE html>
<html lang="en">
<?php epro_render_aurora_auth_head('Create Account | E-PRO'); ?>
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

        <h1 id="auroraTitle" class="aurora-title">Create account</h1>
        <p class="aurora-subtitle">Join E-PRO and watch the sky answer.</p>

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
            data-mode="signup"
            data-session-timeout="<?php echo intval($auth_timeout_seconds); ?>"
            novalidate
        >
            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect_key, ENT_QUOTES, 'UTF-8'); ?>">

            <div class="aurora-field">
                <label class="aurora-label" for="signupName">Full Name</label>
                <div class="aurora-input-wrap">
                    <input
                        id="signupName"
                        class="aurora-input"
                        type="text"
                        name="name"
                        value="<?php echo htmlspecialchars($name_val, ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="Aria Vance"
                        autocomplete="name"
                        required
                    >
                </div>
            </div>

            <div class="aurora-field">
                <label class="aurora-label" for="signupEmail">Email</label>
                <div class="aurora-input-wrap">
                    <input
                        id="signupEmail"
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
                <label class="aurora-label" for="signupPassword">Password</label>
                <div class="aurora-input-wrap">
                    <input
                        id="signupPassword"
                        class="aurora-input has-toggle"
                        type="password"
                        name="password"
                        placeholder="Create password (min 4 chars)"
                        minlength="4"
                        autocomplete="new-password"
                        required
                    >
                    <?php epro_render_aurora_password_toggle('signupPassword'); ?>
                </div>
            </div>

            <button type="submit" name="signup" value="1" class="aurora-submit-btn" style="margin-top:6px;">
                <span class="btn-label">Create account</span>
            </button>
        </form>

        <div class="aurora-footer">
            Already have an account?
            <a href="<?php echo htmlspecialchars($login_href, ENT_QUOTES, 'UTF-8'); ?>">Sign in</a>
        </div>
        <div class="aurora-meta-note">We'll send a 6-digit verification code to your email</div>
        <?php epro_render_aurora_session_note($auth_timeout_seconds); ?>
    </section>
</main>

<?php epro_render_aurora_auth_scripts(); ?>
</body>
</html>
