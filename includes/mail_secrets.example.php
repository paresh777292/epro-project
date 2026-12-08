<?php
/**
 * Copy this file to `includes/mail_secrets.php` (which is gitignored)
 * and fill in your Gmail address + 16-character Google App Password
 * so E-PRO sends real 6-digit verification emails on Sign Up & Login.
 *
 * How to create a Gmail App Password:
 * 1. Open Google Account -> Security -> Turn on 2-Step Verification.
 * 2. Search "App passwords" in Google Account settings.
 * 3. Create an App password named "E-PRO Store" and paste it below.
 */

define('EPRO_SMTP_HOST', 'smtp.gmail.com');
define('EPRO_SMTP_PORT', 587);
define('EPRO_SMTP_USER', 'your_email@gmail.com');
define('EPRO_SMTP_PASS', 'your_16_char_app_password');
define('EPRO_SMTP_FROM_EMAIL', 'your_email@gmail.com');
define('EPRO_SMTP_FROM_NAME', 'E-PRO Store');
