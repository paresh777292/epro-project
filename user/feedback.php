<?php
include("../config.php");

$feedback_sent = false;
if (isset($_POST['submit'])) {
    $name = trim($_POST['name'] ?? '');
    $msg = trim($_POST['msg'] ?? '');

    if ($name != "" && $msg != "") {
        $fb_stmt = $conn->prepare("INSERT INTO feedback (user_name, message) VALUES (?, ?)");
        if ($fb_stmt) {
            $fb_stmt->bind_param("ss", $name, $msg);
            $fb_stmt->execute();
            $fb_stmt->close();
            $feedback_sent = true;
        }
    }
}

$result = mysqli_query($conn, "SELECT * FROM feedback ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback - E-PRO</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(epro_asset_url('assets/css/glass.css')); ?>">
    <style>
        .feedback-form {
            max-width: 560px;
            margin: 0 auto 36px auto;
            padding: 28px;
        }
        .feedback-form .form-row { margin-bottom: 14px; }
        .reviews {
            max-width: 820px;
            margin: 0 auto;
        }
        .reviews-heading {
            text-align: center;
            color: #818cf8;
            font-size: 20px;
            margin-bottom: 18px;
        }
        .review-card {
            padding: 18px 20px;
            margin-bottom: 14px;
            transition: transform 0.2s ease, border-color 0.2s ease;
        }
        .review-card:hover {
            transform: translateY(-4px);
            border-color: rgba(129, 140, 248, 0.4);
        }
        .review-card b { color: #818cf8; font-size: 15px; }
        .review-card p { margin-top: 6px; color: #cbd5e1; line-height: 1.6; font-size: 14px; }
    </style>
</head>
<body class="glass-page">

<nav class="glass-navbar">
    <div class="epro-nav-brand-group">
        <button type="button" class="epro-menu-trigger" onclick="LeftSidebarManager.open()" aria-label="Open menu">
            <i class="fa-solid fa-bars"></i> All
        </button>
        <a href="../index.php" class="logo"><i class="fa-solid fa-bolt"></i> E-PRO</a>
    </div>
    <div class="glass-nav-links">
        <a href="../index.php">Home</a>
        <a href="products.php">Products</a>
        <a href="wishlist.php">Wishlist</a>
        <a href="feedback.php" class="active">Feedback</a>
        <a href="cart.php">Cart</a>
    </div>
</nav>

<div class="glass-shell">
    <h1 class="glass-title">Share Your Feedback</h1>
    <p class="glass-subtitle">Tell us about your shopping experience on E-PRO Store</p>

    <div class="glass-card feedback-form">
        <?php if ($feedback_sent): ?>
            <div class="glass-alert-success">Thank you for your feedback!</div>
        <?php endif; ?>
        <form method="post">
            <div class="form-row">
                <input type="text" class="glass-input" name="name" placeholder="Your Name" required>
            </div>
            <div class="form-row">
                <textarea class="glass-textarea" name="msg" placeholder="Write your feedback..." rows="4" required></textarea>
            </div>
            <button name="submit" class="glass-btn glass-btn-success">
                <i class="fa-solid fa-paper-plane"></i> Submit Feedback
            </button>
        </form>
    </div>

    <div class="reviews">
        <h3 class="reviews-heading"><i class="fa-solid fa-comments"></i> User Reviews</h3>
        <?php while ($result && $row = mysqli_fetch_assoc($result)): ?>
            <div class="glass-card review-card">
                <b><?php echo htmlspecialchars($row['user_name']); ?>:</b>
                <p><?php echo htmlspecialchars($row['message']); ?></p>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/left_sidebar.php'; ?>
</body>
</html>
