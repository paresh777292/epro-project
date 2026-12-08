<?php
require_once __DIR__ . '/helpers.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$epro_base = epro_base_url();
$is_logged_in = isset($_SESSION['user_id']) || isset($_SESSION['user']);
?>
<!DOCTYPE html>
<html>
<head>
    <title>E-PRO</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($epro_base); ?>/assets/css/style.css">
</head>
<body>

<header>
    <h1>E-PRO Ecommerce</h1>
    <nav>
        <a href="<?php echo htmlspecialchars($epro_base); ?>/index.php">Home</a>
        <a href="<?php echo htmlspecialchars($epro_base); ?>/user/products.php">Products</a>
        <a href="<?php echo htmlspecialchars($epro_base); ?>/user/wishlist.php">Wishlist</a>

        <?php if ($is_logged_in) { ?>
            <a href="<?php echo htmlspecialchars($epro_base); ?>/user/my_orders.php">My Orders</a>
            <a href="<?php echo htmlspecialchars($epro_base); ?>/logout.php">Logout</a>
        <?php } else { ?>
            <a href="<?php echo htmlspecialchars($epro_base); ?>/user/login.php">Login</a>
            <a href="<?php echo htmlspecialchars($epro_base); ?>/user/signup.php">Signup</a>
        <?php } ?>
    </nav>
</header>
<hr>
