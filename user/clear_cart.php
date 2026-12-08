<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../db_connect.php';

$user_id = $_SESSION['user_id'] ?? null;

if ($user_id) {
    $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
} else {
    $stmt = $conn->prepare("DELETE FROM cart WHERE user_id IS NULL");
}

if ($stmt && $stmt->execute()) {
    $stmt->close();
    header("Location: cart.php?message=success");
    exit();
} else {
    echo "Error clearing cart: " . mysqli_error($conn);
}
?>
