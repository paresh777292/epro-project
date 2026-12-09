<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Database Connection
if (file_exists('db_connect.php')) {
    include 'db_connect.php';
} elseif (file_exists('config.php')) {
    include 'config.php';
}

// Gmail-Style Avatar Initial
$user_initial = "";
if (!empty($_SESSION['user_name'])) {
    $user_initial = strtoupper(substr(trim($_SESSION['user_name']), 0, 1));
} elseif (!empty($_SESSION['user_email'])) {
    $user_initial = strtoupper(substr(trim($_SESSION['user_email']), 0, 1));
}

$user_id = $_SESSION['user_id'] ?? null;

// Cart Count Fetch
$cart_count = 0;
if (isset($conn) && $conn) {
    $c_res = mysqli_query($conn, "SELECT SUM(quantity) as total FROM cart WHERE user_id " . ($user_id ? "= '$user_id'" : "IS NULL"));
    if ($c_res && $crow = mysqli_fetch_assoc($c_res)) {
        $cart_count = (int)($crow['total'] ?? 0);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-PRO | Home Showcase</title>
    <!-- Google Fonts & Font Awesome Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(epro_asset_url('assets/css/glass.css')); ?>">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins', sans-serif; scroll-behavior: smooth; }

        /* Frosted Navbar */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 40px;
            background: rgba(24, 24, 27, 0.65);
            backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .logo { font-size: 22px; font-weight: 700; color: #818cf8; text-decoration: none; display: flex; align-items: center; gap: 8px; }
        .nav-links { display: flex; align-items: center; gap: 22px; }
        .nav-links a { color: #cbd5e1; text-decoration: none; font-size: 14px; font-weight: 500; transition: 0.2s; }
        .nav-links a:hover { color: #818cf8; }

        .cart-badge {
            position: relative;
            font-size: 16px;
            color: #cbd5e1;
            text-decoration: none;
        }
        .badge-count {
            position: absolute;
            top: -8px;
            right: -10px;
            background: linear-gradient(135deg, #d97706, #fbbf24);
            color: #09090b;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 10px;
            font-weight: 700;
        }

        .user-avatar-badge {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6366f1, #3b82f6);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 15px;
            text-transform: uppercase;
            border: 2px solid rgba(255, 255, 255, 0.3);
            text-decoration: none !important;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.4);
            transition: transform 0.2s;
        }
        .user-avatar-badge:hover { transform: scale(1.08); }

        /* Hero Banner */
        .hero {
            text-align: center;
            padding: 46px 28px;
            max-width: 960px;
            margin: 34px auto 10px auto;
        }
        .hero-kicker {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            background: rgba(129, 140, 248, 0.14);
            border: 1px solid rgba(129, 140, 248, 0.3);
            color: #818cf8;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 16px;
        }
        .hero h1 {
            font-size: 42px;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 14px;
            background: linear-gradient(90deg, #a5b4fc, #818cf8, #6366f1, #a5b4fc);
            background-size: 200% auto;
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: eproShine 6s linear infinite;
        }
        .hero p { color: #cbd5e1; font-size: 16px; margin-bottom: 26px; max-width: 660px; margin-left: auto; margin-right: auto; }
        .hero-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            flex-wrap: wrap;
        }
        .hero-actions a.btn-primary,
        a.btn-primary {
            padding: 12px 24px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #4f46e5, #818cf8);
            color: #ffffff;
            font-weight: 600;
            font-size: 14px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 6px 18px rgba(129, 140, 248, 0.28);
        }
        .hero-actions a.btn-ghost,
        a.btn-ghost {
            padding: 11px 22px;
            border: 1px solid rgba(255, 255, 255, 0.22);
            border-radius: 12px;
            background: rgba(24, 24, 27, 0.55);
            color: #e2e8f0;
            font-weight: 600;
            font-size: 14px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .container { max-width: 1200px; margin: auto; padding: 0 20px; }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 30px 0 25px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 12px;
        }
        .section-header h2 {
            font-size: 22px;
            font-weight: 700;
            background: linear-gradient(90deg, #a5b4fc, #818cf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* 4 Dedicated Category Boxes Grid */
        .folder-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 25px;
            margin-bottom: 60px;
        }

        .folder-card {
            background: rgba(24, 24, 27, 0.55);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            padding: 24px;
            text-decoration: none;
            color: #f8fafc;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            transition: transform 0.35s ease, box-shadow 0.35s ease, border-color 0.35s ease, background 0.35s ease;
            position: relative;
            overflow: hidden;
        }

        .folder-card::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            pointer-events: none;
            background: radial-gradient(300px circle at var(--x, 50%) var(--y, 50%), rgba(129, 140, 248, 0.14), transparent 60%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .folder-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #a5b4fc, #818cf8);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .folder-card:hover {
            transform: translateY(-8px);
            border-color: rgba(129, 140, 248, 0.45);
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.45), 0 0 28px rgba(129, 140, 248, 0.18);
            background: rgba(24, 24, 27, 0.72);
        }

        .folder-card:hover::before,
        .folder-card:hover::after {
            opacity: 1;
        }

        /* ---------------- MOVING AVATARS STAGE ---------------- */
        .avatar-stage {
            width: 100%;
            height: 180px;
            background: radial-gradient(circle at center, rgba(12, 12, 16, 0.8) 0%, rgba(11, 15, 25, 0.95) 100%);
            border-radius: 14px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(255, 255, 255, 0.08);
            position: relative;
            overflow: hidden;
        }

        /* Continuous Animations */
        @keyframes avatarFloat {
            0% { transform: translateY(0px) scale(1); }
            50% { transform: translateY(-10px) scale(1.05); }
            100% { transform: translateY(0px) scale(1); }
        }

        @keyframes auraPulse {
            0% { transform: scale(0.9); opacity: 0.4; }
            50% { transform: scale(1.15); opacity: 0.8; }
            100% { transform: scale(0.9); opacity: 0.4; }
        }

        @keyframes ringSpin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        /* Background Glowing Aura Ring */
        .aura-glow {
            position: absolute;
            width: 95px;
            height: 95px;
            border-radius: 50%;
            filter: blur(14px);
            animation: auraPulse 3.5s ease-in-out infinite;
            z-index: 1;
        }

        /* Orbit Dashed Ring */
        .orbit-ring {
            position: absolute;
            width: 115px;
            height: 115px;
            border-radius: 50%;
            border: 1.5px dashed rgba(255, 255, 255, 0.15);
            animation: ringSpin 12s linear infinite;
            z-index: 1;
        }

        /* Moving Main Icon Avatar */
        .animated-avatar {
            position: relative;
            z-index: 2;
            font-size: 50px;
            animation: avatarFloat 3.2s ease-in-out infinite;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.3s ease;
        }

        .folder-card:hover .animated-avatar {
            animation-duration: 1.6s;
        }

        /* Custom Colors per Category */
        .theme-1 .aura-glow { background: rgba(129, 140, 248, 0.45); }
        .theme-1 .animated-avatar { color: #818cf8; text-shadow: 0 0 25px rgba(129, 140, 248, 0.6); }

        .theme-2 .aura-glow { background: rgba(168, 85, 247, 0.45); }
        .theme-2 .animated-avatar { color: #c084fc; text-shadow: 0 0 25px rgba(168, 85, 247, 0.6); }

        .theme-3 .aura-glow { background: rgba(52, 211, 153, 0.45); }
        .theme-3 .animated-avatar { color: #34d399; text-shadow: 0 0 25px rgba(52, 211, 153, 0.6); }

        .theme-4 .aura-glow { background: rgba(251, 191, 36, 0.4); }
        .theme-4 .animated-avatar { color: #fbbf24; text-shadow: 0 0 25px rgba(251, 191, 36, 0.55); }

        /* Card Text & Action Button */
        .folder-tag {
            font-size: 11px;
            color: #818cf8;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }

        .folder-title {
            font-size: 20px;
            font-weight: 700;
            color: #f1f5f9;
            margin-bottom: 6px;
        }

        .folder-subtitle {
            font-size: 13px;
            color: #cbd5e1;
            margin-bottom: 18px;
        }

        .folder-btn {
            width: 100%;
            padding: 11px;
            background: linear-gradient(135deg, #4f46e5, #818cf8);
            color: white;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(129, 140, 248, 0.25);
            transition: all 0.2s ease;
        }

        .folder-card:hover .folder-btn {
            box-shadow: 0 6px 20px rgba(129, 140, 248, 0.45);
        }

        /* About Section */
        .section-card {
            background: rgba(24, 24, 27, 0.55);
            backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            padding: 35px 30px;
            margin-bottom: 60px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.35);
        }
        .section-card h2 {
            font-size: 24px;
            margin-bottom: 12px;
            background: linear-gradient(90deg, #a5b4fc, #818cf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .section-card p {
            color: #cbd5e1;
            line-height: 1.7;
            font-size: 15px;
        }
    </style>
</head>
<body class="glass-page">

<!-- Navigation Bar -->
<nav class="navbar">
    <div class="epro-nav-brand-group">
        <button type="button" class="epro-menu-trigger" onclick="LeftSidebarManager.open()" aria-label="Open menu">
            <i class="fa-solid fa-bars"></i> All
        </button>
        <a href="index.php" class="logo"><i class="fa-solid fa-bolt"></i> E-PRO</a>
    </div>
    <div class="nav-links">
        <a href="index.php" class="active" style="color:#818cf8;">Home</a>
        <a href="#about">About</a>
        <a href="user/products.php">Products</a>
        <a href="user/wishlist.php">Wishlist</a>
        <?php if (!empty($user_id)): ?>
            <a href="user/my_orders.php">My Orders</a>
        <?php endif; ?>
        <a href="user/feedback.php">Feedback</a>
        <a href="user/cart.php" class="cart-badge">
            <i class="fa-solid fa-cart-shopping"></i>
            <span class="badge-count"><?php echo $cart_count; ?></span>
        </a>

        <?php if (isset($_SESSION['admin'])): ?>
            <a href="admin/dashboard.php" style="color: #a78bfa;"><i class="fa-solid fa-lock"></i> Admin Dashboard</a>
        <?php else: ?>
            <a href="admin/admin_login.php" style="color: #a78bfa;"><i class="fa-solid fa-lock"></i> Admin</a>
        <?php endif; ?>

        <?php if (!empty($user_initial)): ?>
            <div style="display:flex; align-items:center; gap:12px;">
                <a href="user/profile.php" class="user-avatar-badge" title="Profile">
                    <?php echo $user_initial; ?>
                </a>
                <a href="logout.php" style="color:#f43f5e; font-size:13px;" title="Logout"><i class="fa-solid fa-power-off"></i></a>
            </div>
        <?php else: ?>
            <a href="user/login.php" class="btn-ghost" style="padding:8px 16px; border-radius:10px;">Login</a>
            <a href="user/signup.php" class="btn-primary" style="padding:8px 18px; border-radius:10px;">Sign Up</a>
        <?php endif; ?>
    </div>
</nav>

<!-- Hero Banner -->
<div class="container">
    <div class="glass-card hero reveal">
        <div class="hero-kicker"><i class="fa-solid fa-sparkles"></i> Next-Gen Tech &amp; Lifestyle Store</div>
        <h1>Explore Our Curated Collections</h1>
        <p>Discover smart wearables, premium audio, urban apparel, footwear, and everyday gear in one frosted-glass experience.</p>
        <div class="hero-actions">
            <a href="user/products.php?category=all" class="btn-primary"><i class="fa-solid fa-bag-shopping"></i> Shop Now</a>
            <a href="#collections" class="btn-ghost"><i class="fa-solid fa-layer-group"></i> Browse Collections</a>
        </div>
    </div>
</div>

<div class="container" id="collections">
    <!-- 4 Clickable Product Boxes with Live Moving Avatars -->
    <div class="section-header">
        <h2><i class="fa-solid fa-layer-group" style="color:#818cf8;"></i> Featured Product Categories</h2>
    </div>

    <div class="folder-grid">
        <!-- Box 1 -> Product 1 (Audio / Earbuds Moving Avatar) -->
        <a href="user/product1.php" class="folder-card theme-1 reveal">
            <div class="avatar-stage">
                <div class="aura-glow"></div>
                <div class="orbit-ring"></div>
                <div class="animated-avatar">
                    <i class="fa-solid fa-headphones-simple"></i>
                </div>
            </div>
            <span class="folder-tag">Category 01</span>
            <div class="folder-title">Product 1</div>
            <div class="folder-subtitle">View all items inside Product 1</div>
            <div class="folder-btn">
                <span>Open Product 1</span>
                <i class="fa-solid fa-arrow-right"></i>
            </div>
        </a>

        <!-- Box 2 -> Product 2 (Streetwear / Hoodie Moving Avatar) -->
        <a href="user/product2.php" class="folder-card theme-2 reveal">
            <div class="avatar-stage">
                <div class="aura-glow"></div>
                <div class="orbit-ring" style="animation-duration: 9s;"></div>
                <div class="animated-avatar" style="animation-delay: -0.8s;">
                    <i class="fa-solid fa-vest-patches"></i>
                </div>
            </div>
            <span class="folder-tag">Category 02</span>
            <div class="folder-title">Product 2</div>
            <div class="folder-subtitle">View all items inside Product 2</div>
            <div class="folder-btn">
                <span>Open Product 2</span>
                <i class="fa-solid fa-arrow-right"></i>
            </div>
        </a>

        <!-- Box 3 -> Product 3 (Pro Gear / Studio Moving Avatar) -->
        <a href="user/product3.php" class="folder-card theme-3 reveal">
            <div class="avatar-stage">
                <div class="aura-glow"></div>
                <div class="orbit-ring" style="animation-duration: 15s;"></div>
                <div class="animated-avatar" style="animation-delay: -1.6s;">
                    <i class="fa-solid fa-headset"></i>
                </div>
            </div>
            <span class="folder-tag">Category 03</span>
            <div class="folder-title">Product 3</div>
            <div class="folder-subtitle">View all items inside Product 3</div>
            <div class="folder-btn">
                <span>Open Product 3</span>
                <i class="fa-solid fa-arrow-right"></i>
            </div>
        </a>

        <!-- Box 4 -> Product 4 (Apparel / Basics Moving Avatar) -->
        <a href="user/product4.php" class="folder-card theme-4 reveal">
            <div class="avatar-stage">
                <div class="aura-glow"></div>
                <div class="orbit-ring" style="animation-duration: 10s;"></div>
                <div class="animated-avatar" style="animation-delay: -2.4s;">
                    <i class="fa-solid fa-shirt"></i>
                </div>
            </div>
            <span class="folder-tag">Category 04</span>
            <div class="folder-title">Product 4</div>
            <div class="folder-subtitle">View all items inside Product 4</div>
            <div class="folder-btn">
                <span>Open Product 4</span>
                <i class="fa-solid fa-arrow-right"></i>
            </div>
        </a>
    </div>

    <!-- About Section -->
    <div id="about" class="section-card">
        <h2><i class="fa-solid fa-circle-info"></i> About E-PRO</h2>
        <p>
            <b>E-PRO</b> is an intuitive e-commerce showcase engineered for speed, clean aesthetics, and seamless user experience. Explore our specialized categories and enjoy interactive variant galleries with direct-to-cart purchasing.
        </p>
    </div>
</div>
<script src="<?php echo htmlspecialchars(epro_asset_url('assets/js/script.js')); ?>"></script>
<?php include __DIR__ . '/includes/left_sidebar.php'; ?>
</body>

</html>