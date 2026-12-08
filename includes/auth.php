<?php
require_once __DIR__ . '/helpers.php';

// Start session only if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id']) && !isset($_SESSION['user'])) {
    header("Location: " . epro_base_url() . "/user/login.php");
    exit(); // Always exit after redirect
}
?>
