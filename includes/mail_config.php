<?php
/**
 * Mail / SMTP Configuration for E-PRO Email Verification.
 *
 * For local testing with real Gmail delivery, create `includes/mail_secrets.php`
 * (gitignored) defining SMTP_USER and a 16-character Google App Password as SMTP_PASS,
 * or set SMTP_* environment variables in production.
 */

if (file_exists(__DIR__ . '/mail_secrets.php')) {
    require_once __DIR__ . '/mail_secrets.php';
}

if (!function_exists('epro_smtp_env')) {
    function epro_smtp_env($key, $default = '') {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return $val;
        }
        return $_ENV[$key] ?? ($_SERVER[$key] ?? $default);
    }
}

if (!defined('EPRO_SMTP_HOST')) {
    define('EPRO_SMTP_HOST', epro_smtp_env('SMTP_HOST', 'smtp.gmail.com'));
}
if (!defined('EPRO_SMTP_PORT')) {
    define('EPRO_SMTP_PORT', intval(epro_smtp_env('SMTP_PORT', 587)));
}
if (!defined('EPRO_SMTP_USER')) {
    define('EPRO_SMTP_USER', epro_smtp_env('SMTP_USER', ''));
}
if (!defined('EPRO_SMTP_PASS')) {
    define('EPRO_SMTP_PASS', epro_smtp_env('SMTP_PASS', ''));
}
if (!defined('EPRO_SMTP_FROM_EMAIL')) {
    define('EPRO_SMTP_FROM_EMAIL', epro_smtp_env('SMTP_FROM_EMAIL', EPRO_SMTP_USER));
}
if (!defined('EPRO_SMTP_FROM_NAME')) {
    define('EPRO_SMTP_FROM_NAME', epro_smtp_env('SMTP_FROM_NAME', 'E-PRO Store'));
}
if (!defined('EPRO_MAIL_WEBHOOK_URL')) {
    define('EPRO_MAIL_WEBHOOK_URL', epro_smtp_env('MAIL_WEBHOOK_URL', ''));
}
if (!defined('EPRO_MAIL_WEBHOOK_SECRET')) {
    define('EPRO_MAIL_WEBHOOK_SECRET', epro_smtp_env('MAIL_WEBHOOK_SECRET', ''));
}
if (!defined('EPRO_BREVO_API_KEY')) {
    define('EPRO_BREVO_API_KEY', epro_smtp_env('BREVO_API_KEY', ''));
}
