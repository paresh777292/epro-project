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

if (!defined('EPRO_SMTP_HOST')) {
    define('EPRO_SMTP_HOST', getenv('SMTP_HOST') ?: ($_ENV['SMTP_HOST'] ?? 'smtp.gmail.com'));
}
if (!defined('EPRO_SMTP_PORT')) {
    define('EPRO_SMTP_PORT', intval(getenv('SMTP_PORT') ?: ($_ENV['SMTP_PORT'] ?? 587)));
}
if (!defined('EPRO_SMTP_USER')) {
    define('EPRO_SMTP_USER', getenv('SMTP_USER') ?: ($_ENV['SMTP_USER'] ?? ''));
}
if (!defined('EPRO_SMTP_PASS')) {
    define('EPRO_SMTP_PASS', getenv('SMTP_PASS') ?: ($_ENV['SMTP_PASS'] ?? ''));
}
if (!defined('EPRO_SMTP_FROM_EMAIL')) {
    define('EPRO_SMTP_FROM_EMAIL', getenv('SMTP_FROM_EMAIL') ?: ($_ENV['SMTP_FROM_EMAIL'] ?? EPRO_SMTP_USER));
}
if (!defined('EPRO_SMTP_FROM_NAME')) {
    define('EPRO_SMTP_FROM_NAME', getenv('SMTP_FROM_NAME') ?: ($_ENV['SMTP_FROM_NAME'] ?? 'E-PRO Store'));
}
