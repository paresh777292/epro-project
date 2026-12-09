<?php
/**
 * Zero-dependency SMTP STARTTLS / SSL Mailer & Email OTP Manager for E-PRO.
 */

require_once __DIR__ . '/mail_config.php';

if (!function_exists('epro_smtp_read_response')) {
    function epro_smtp_read_response($socket) {
        $data = '';
        while (($line = fgets($socket, 515)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return $data;
    }
}

if (!function_exists('epro_smtp_expect')) {
    function epro_smtp_expect($socket, $expected_codes) {
        $resp = epro_smtp_read_response($socket);
        $code = intval(substr(trim($resp), 0, 3));
        if (!in_array($code, (array)$expected_codes, true)) {
            throw new Exception("SMTP unexpected response ($code): " . trim($resp));
        }
        return $resp;
    }
}

if (!function_exists('epro_smtp_send')) {
    /**
     * Send an email via SMTP (STARTTLS on 587 or SSL on 465).
     */
    function epro_smtp_send($to_email, $to_name, $subject, $html_body, $text_body) {
        $host = EPRO_SMTP_HOST;
        $port = intval(EPRO_SMTP_PORT);
        $user = trim((string)EPRO_SMTP_USER);
        $pass = (string)EPRO_SMTP_PASS;
        if (stripos($host, 'gmail.com') !== false) {
            $pass = preg_replace('/\s+/', '', trim($pass));
        }
        $from_email = trim((string)(EPRO_SMTP_FROM_EMAIL ?: $user));
        $from_name = (string)EPRO_SMTP_FROM_NAME;

        $placeholders = ['', 'your_email@gmail.com', 'your_16_char_app_password'];
        if (in_array(strtolower($user), $placeholders, true) || in_array($pass, $placeholders, true) || $from_email === '') {
            return ['sent' => false, 'mode' => 'unconfigured', 'error' => 'SMTP credentials not configured'];
        }

        $scheme = ($port === 465) ? 'ssl://' : 'tcp://';
        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client("{$scheme}{$host}:{$port}", $errno, $errstr, 12);
        if (!$socket) {
            return ['sent' => false, 'mode' => 'smtp_error', 'error' => "Connection failed: $errstr ($errno)"];
        }

        stream_set_timeout($socket, 12);

        try {
            epro_smtp_expect($socket, [220]);

            $ehlo_host = $_SERVER['SERVER_NAME'] ?? 'localhost';
            fwrite($socket, "EHLO {$ehlo_host}\r\n");
            epro_smtp_expect($socket, [250]);

            if ($port !== 465) {
                fwrite($socket, "STARTTLS\r\n");
                epro_smtp_expect($socket, [220]);
                if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new Exception('TLS encryption handshake failed');
                }
                fwrite($socket, "EHLO {$ehlo_host}\r\n");
                epro_smtp_expect($socket, [250]);
            }

            fwrite($socket, "AUTH LOGIN\r\n");
            epro_smtp_expect($socket, [334]);
            fwrite($socket, base64_encode($user) . "\r\n");
            epro_smtp_expect($socket, [334]);
            fwrite($socket, base64_encode($pass) . "\r\n");
            epro_smtp_expect($socket, [235]);

            fwrite($socket, "MAIL FROM:<{$from_email}>\r\n");
            epro_smtp_expect($socket, [250]);
            fwrite($socket, "RCPT TO:<{$to_email}>\r\n");
            epro_smtp_expect($socket, [250, 251]);
            fwrite($socket, "DATA\r\n");
            epro_smtp_expect($socket, [354]);

            $boundary = 'epro_' . bin2hex(random_bytes(8));
            $safe_from_name = str_replace(["\r", "\n"], '', $from_name);
            $safe_to_name = str_replace(["\r", "\n"], '', $to_name ?: $to_email);
            $safe_subject = str_replace(["\r", "\n"], '', $subject);

            $headers = [
                "Date: " . date('r'),
                "From: {$safe_from_name} <{$from_email}>",
                "To: {$safe_to_name} <{$to_email}>",
                "Subject: {$safe_subject}",
                "MIME-Version: 1.0",
                "Content-Type: multipart/alternative; boundary=\"{$boundary}\""
            ];

            $payload = implode("\r\n", $headers) . "\r\n\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n\r\n"
                . $text_body . "\r\n\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n\r\n"
                . $html_body . "\r\n\r\n"
                . "--{$boundary}--";

            // Dot-stuff lines beginning with a period before appending the SMTP terminator
            $payload = preg_replace('/^\./m', '..', $payload);
            fwrite($socket, $payload . "\r\n.\r\n");
            epro_smtp_expect($socket, [250]);

            fwrite($socket, "QUIT\r\n");
            fclose($socket);

            return ['sent' => true, 'mode' => 'smtp', 'error' => null];
        } catch (Exception $e) {
            if (is_resource($socket)) {
                fclose($socket);
            }
            error_log('E-PRO SMTP Error: ' . $e->getMessage());
            return ['sent' => false, 'mode' => 'smtp_error', 'error' => $e->getMessage()];
        }
    }
}

if (!function_exists('epro_http_post_json')) {
    /**
     * Send an HTTPS POST JSON payload over port 443 (works on Render Free tier where SMTP ports are blocked).
     */
    function epro_http_post_json($url, $payload, $extra_headers = []) {
        $body = json_encode($payload);
        if ($body === false) {
            return ['ok' => false, 'status' => 0, 'body' => '', 'error' => 'Failed to encode JSON payload'];
        }

        $headers = array_merge([
            'Content-Type: application/json',
            'Accept: application/json',
            'Content-Length: ' . strlen($body)
        ], $extra_headers);

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            $resp = curl_exec($ch);
            $err = curl_error($ch);
            $status = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
            curl_close($ch);

            if ($resp === false) {
                return ['ok' => false, 'status' => $status, 'body' => '', 'error' => $err ?: 'HTTP request failed'];
            }
            return ['ok' => ($status >= 200 && $status < 300), 'status' => $status, 'body' => (string)$resp, 'error' => null];
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers) . "\r\n",
                'content' => $body,
                'timeout' => 15,
                'ignore_errors' => true,
                'follow_location' => 1
            ]
        ]);
        $resp = @file_get_contents($url, false, $ctx);
        $status = 0;
        if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $status = intval($m[1]);
        }
        if ($resp === false) {
            return ['ok' => false, 'status' => $status, 'body' => '', 'error' => 'HTTPS request failed'];
        }
        return ['ok' => ($status >= 200 && $status < 300), 'status' => $status, 'body' => (string)$resp, 'error' => null];
    }
}

if (!function_exists('epro_send_via_webhook')) {
    function epro_send_via_webhook($to_email, $to_name, $subject, $html_body, $text_body) {
        $url = trim((string)EPRO_MAIL_WEBHOOK_URL);
        if ($url === '') {
            return ['sent' => false, 'mode' => 'unconfigured', 'error' => 'Webhook URL empty'];
        }

        $res = epro_http_post_json($url, [
            'secret' => (string)EPRO_MAIL_WEBHOOK_SECRET,
            'to_email' => $to_email,
            'to_name' => $to_name ?: 'Customer',
            'from_name' => (string)EPRO_SMTP_FROM_NAME,
            'subject' => $subject,
            'html' => $html_body,
            'text' => $text_body
        ]);

        if (!$res['ok']) {
            $msg = $res['error'] ?: ('Webhook HTTP ' . $res['status']);
            error_log('E-PRO Mail Webhook Error: ' . $msg . ' | ' . $res['body']);
            return ['sent' => false, 'mode' => 'smtp_error', 'error' => $msg];
        }

        $json = json_decode($res['body'], true);
        if (is_array($json) && (isset($json['ok']) && $json['ok'] === false)) {
            $err = $json['error'] ?? 'Webhook rejected email request';
            error_log('E-PRO Mail Webhook Rejected: ' . $err);
            return ['sent' => false, 'mode' => 'smtp_error', 'error' => $err];
        }

        return ['sent' => true, 'mode' => 'https', 'error' => null];
    }
}

if (!function_exists('epro_send_via_brevo')) {
    function epro_send_via_brevo($to_email, $to_name, $subject, $html_body, $text_body) {
        $api_key = trim((string)EPRO_BREVO_API_KEY);
        if ($api_key === '') {
            return ['sent' => false, 'mode' => 'unconfigured', 'error' => 'Brevo API key empty'];
        }

        $sender_email = trim((string)(EPRO_SMTP_FROM_EMAIL ?: EPRO_SMTP_USER));
        if ($sender_email === '' || strtolower($sender_email) === 'your_email@gmail.com') {
            return ['sent' => false, 'mode' => 'smtp_error', 'error' => 'SMTP_FROM_EMAIL or SMTP_USER must be set for Brevo sender'];
        }

        $res = epro_http_post_json('https://api.brevo.com/v3/smtp/email', [
            'sender' => ['name' => (string)EPRO_SMTP_FROM_NAME, 'email' => $sender_email],
            'to' => [['email' => $to_email, 'name' => $to_name ?: $to_email]],
            'subject' => $subject,
            'htmlContent' => $html_body,
            'textContent' => $text_body
        ], ['api-key: ' . $api_key]);

        if (!$res['ok']) {
            $json = json_decode($res['body'], true);
            $err = $json['message'] ?? ($res['error'] ?: ('Brevo HTTP ' . $res['status']));
            error_log('E-PRO Brevo Error: ' . $err);
            return ['sent' => false, 'mode' => 'smtp_error', 'error' => $err];
        }

        return ['sent' => true, 'mode' => 'https', 'error' => null];
    }
}

if (!function_exists('epro_send_verification_email')) {
    function epro_send_verification_email($to_email, $to_name, $otp_code, $purpose) {
        $action_label = ($purpose === 'signup') ? 'Sign Up' : 'Login';
        $subject = "E-PRO Store - Your {$action_label} Verification Code: {$otp_code}";

        $safe_name = htmlspecialchars($to_name ?: 'Customer');
        $safe_code = htmlspecialchars($otp_code);

        $html = "
        <div style='font-family:Arial,sans-serif;max-width:520px;margin:0 auto;padding:24px;background:#09090b;color:#f8fafc;border-radius:14px;border:1px solid #818cf8;'>
            <h2 style='color:#818cf8;margin-top:0;'>E-PRO Store Verification</h2>
            <p>Hi {$safe_name},</p>
            <p>Use the verification code below to complete your <strong>{$action_label}</strong>:</p>
            <div style='font-size:32px;font-weight:bold;letter-spacing:8px;text-align:center;padding:16px;margin:20px 0;background:#18181b;color:#34d399;border-radius:10px;border:1px dashed #818cf8;'>
                {$safe_code}
            </div>
            <p style='color:#94a3b8;font-size:13px;'>This code expires in 10 minutes. If you did not request this, you can safely ignore this email.</p>
        </div>";

        $text = "Hi " . ($to_name ?: 'Customer') . ",\n\n"
            . "Your E-PRO Store {$action_label} verification code is: {$otp_code}\n"
            . "This code expires in 10 minutes.\n";

        if (trim((string)EPRO_MAIL_WEBHOOK_URL) !== '') {
            return epro_send_via_webhook($to_email, $to_name, $subject, $html, $text);
        }
        if (trim((string)EPRO_BREVO_API_KEY) !== '') {
            return epro_send_via_brevo($to_email, $to_name, $subject, $html, $text);
        }

        return epro_smtp_send($to_email, $to_name, $subject, $html, $text);
    }
}

if (!function_exists('epro_ensure_otp_schema')) {
    function epro_ensure_otp_schema($conn) {
        try {
            mysqli_query($conn, "CREATE TABLE IF NOT EXISTS email_otps (
                id INT(11) NOT NULL AUTO_INCREMENT,
                email VARCHAR(100) NOT NULL,
                otp_hash VARCHAR(255) NOT NULL,
                purpose ENUM('signup', 'login') NOT NULL,
                attempts INT(11) DEFAULT 0,
                is_used TINYINT(1) DEFAULT 0,
                expires_at DATETIME NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_email_purpose (email, purpose)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $col = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'is_verified'");
            if ($col && mysqli_num_rows($col) === 0) {
                mysqli_query($conn, "ALTER TABLE users ADD COLUMN is_verified TINYINT(1) NOT NULL DEFAULT 0");
            }
        } catch (\Throwable $e) {
            error_log('E-PRO OTP schema warning: ' . $e->getMessage());
        }
    }
}

if (!function_exists('epro_issue_email_otp')) {
    function epro_issue_email_otp($conn, $email, $name, $purpose) {
        if (!in_array($purpose, ['signup', 'login'], true)) {
            return ['ok' => false, 'error' => 'Invalid OTP purpose'];
        }
        epro_ensure_otp_schema($conn);

        // Invalidate previous active OTPs for same email & purpose
        $inv = $conn->prepare("UPDATE email_otps SET is_used = 1 WHERE email = ? AND purpose = ? AND is_used = 0");
        if ($inv) {
            $inv->bind_param("ss", $email, $purpose);
            $inv->execute();
            $inv->close();
        }

        $otp_code = strval(random_int(100000, 999999));
        $otp_hash = password_hash($otp_code, PASSWORD_DEFAULT);

        $ins = $conn->prepare(
            "INSERT INTO email_otps (email, otp_hash, purpose, expires_at)
             VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))"
        );
        if (!$ins) {
            return ['ok' => false, 'error' => 'Database error while generating OTP'];
        }
        $ins->bind_param("sss", $email, $otp_hash, $purpose);
        $ins->execute();
        $ins->close();

        $mail_res = epro_send_verification_email($email, $name, $otp_code, $purpose);

        return [
            'ok' => true,
            'otp' => $otp_code,
            'mail_result' => $mail_res
        ];
    }
}

if (!function_exists('epro_verify_email_otp')) {
    function epro_verify_email_otp($conn, $email, $purpose, $entered_code) {
        epro_ensure_otp_schema($conn);
        $code = trim((string)$entered_code);
        if (!preg_match('/^\d{6}$/', $code)) {
            return ['ok' => false, 'message' => 'Please enter a valid 6-digit verification code.'];
        }

        $stmt = $conn->prepare(
            "SELECT id, otp_hash, attempts, (expires_at < NOW()) AS is_expired
             FROM email_otps
             WHERE email = ? AND purpose = ? AND is_used = 0
             ORDER BY id DESC LIMIT 1"
        );
        if (!$stmt) {
            return ['ok' => false, 'message' => 'Verification lookup failed.'];
        }
        $stmt->bind_param("ss", $email, $purpose);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            return ['ok' => false, 'message' => 'No active verification code found. Please request a new code.'];
        }

        if (intval($row['is_expired']) === 1) {
            $exp_upd = $conn->prepare("UPDATE email_otps SET is_used = 1 WHERE id = ?");
            $exp_upd->bind_param("i", $row['id']);
            $exp_upd->execute();
            $exp_upd->close();
            return ['ok' => false, 'message' => 'Verification code has expired. Please resend a new code.'];
        }

        if (intval($row['attempts']) >= 5) {
            $lock_upd = $conn->prepare("UPDATE email_otps SET is_used = 1 WHERE id = ?");
            $lock_upd->bind_param("i", $row['id']);
            $lock_upd->execute();
            $lock_upd->close();
            return ['ok' => false, 'message' => 'Too many incorrect attempts. Please request a new code.'];
        }

        if (!password_verify($code, $row['otp_hash'])) {
            $att_upd = $conn->prepare("UPDATE email_otps SET attempts = attempts + 1 WHERE id = ?");
            $att_upd->bind_param("i", $row['id']);
            $att_upd->execute();
            $att_upd->close();
            $left = max(0, 4 - intval($row['attempts']));
            return ['ok' => false, 'message' => "Incorrect verification code ({$left} attempt(s) left)."];
        }

        $ok_upd = $conn->prepare("UPDATE email_otps SET is_used = 1 WHERE id = ?");
        $ok_upd->bind_param("i", $row['id']);
        $ok_upd->execute();
        $ok_upd->close();

        return ['ok' => true, 'message' => 'Email verified successfully!'];
    }
}

if (!function_exists('epro_is_local_request')) {
    function epro_is_local_request() {
        if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
            return false;
        }
        return empty($_SERVER['HTTP_X_FORWARDED_FOR'])
            && empty($_SERVER['HTTP_CF_CONNECTING_IP'])
            && empty($_SERVER['HTTP_X_REAL_IP']);
    }
}

if (!function_exists('epro_store_otp_feedback')) {
    function epro_store_otp_feedback($otp_res) {
        $mail_res = $otp_res['mail_result'] ?? ['sent' => false, 'mode' => 'unconfigured', 'error' => null];
        $mode = $mail_res['mode'] ?? 'unconfigured';
        $feedback = [
            'mail_mode' => $mode,
            'mail_error' => $mail_res['error'] ?? '',
            'dev_otp' => (epro_is_local_request() && $mode === 'unconfigured') ? ($otp_res['otp'] ?? null) : null
        ];
        $_SESSION['otp_feedback'] = $feedback;
        return $feedback;
    }
}
