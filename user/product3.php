<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Database Connection
if (file_exists('../db_connect.php')) {
    include '../db_connect.php';
} elseif (file_exists('../config.php')) {
    include '../config.php';
}

$user_id = $_SESSION['user_id'] ?? null;

// Handle Add to Cart Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (isset($conn) && $conn) {
        $p_name  = mysqli_real_escape_string($conn, $_POST['product_name']);
        $p_price = floatval($_POST['product_price']);
        $p_img   = mysqli_real_escape_string($conn, $_POST['product_image']);
        $p_cat   = mysqli_real_escape_string($conn, $_POST['product_category'] ?? 'Electronics');
        $uid_sql = $user_id ? "'$user_id'" : "NULL";

        // 1. Check if product exists in `products` table
        $check_prod = mysqli_query($conn, "SELECT id FROM products WHERE name = '$p_name' LIMIT 1");
        if ($check_prod && mysqli_num_rows($check_prod) > 0) {
            $row = mysqli_fetch_assoc($check_prod);
            $pid = $row['id'];
        } else {
            mysqli_query($conn, "INSERT INTO products (name, price, category, image) VALUES ('$p_name', '$p_price', '$p_cat', '$p_img')");
            $pid = mysqli_insert_id($conn);
        }

        // 2. Add or Update in `cart` table
        $check_cart = mysqli_query($conn, "SELECT id, quantity FROM cart WHERE product_id = '$pid' AND (user_id = $uid_sql OR (user_id IS NULL AND $uid_sql IS NULL))");
        if ($check_cart && mysqli_num_rows($check_cart) > 0) {
            mysqli_query($conn, "UPDATE cart SET quantity = quantity + 1 WHERE product_id = '$pid' AND (user_id = $uid_sql OR (user_id IS NULL AND $uid_sql IS NULL))");
        } else {
            mysqli_query($conn, "INSERT INTO cart (user_id, product_id, quantity) VALUES ($uid_sql, '$pid', 1)");
        }

        // 3. Redirect to Cart Page
        header("Location: cart.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tech & Audio Gear - E-PRO Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(epro_asset_url('assets/css/glass.css')); ?>">
    <style>
        .product-box h2 { font-size: 20px; color: #f8fafc; margin-bottom: 4px; }
        .stock-note { font-size: 12px; color: #f472b6; font-weight: 600; margin-bottom: 12px; }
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
            <a href="products.php">All Products</a>
            <a href="product1.php">Collection 1</a>
            <a href="product2.php">Collection 2</a>
            <a href="product3.php" class="active">Collection 3</a>
            <a href="product4.php">Collection 4</a>
            <a href="wishlist.php">Wishlist</a>
            <a href="cart.php">Cart</a>
        </div>
    </nav>

    <div class="glass-shell">
        <h1 class="glass-title">Exclusive Tech & Audio</h1>
        <p class="glass-subtitle">Studio headphones, smartphones, earbuds & smartwatches</p>

        <div class="glass-grid">

        <!-- Product 1: Headphone -->
        <div class="glass-product-card product-box">
            <div>
                <span class="glass-badge">Audio</span>
                <h2>Headphone</h2>
                <p class="stock-note">Limited Stock Available</p>
                <div class="glass-img-stage">
                    <img src="../assets/images/product3/product3.png" alt="Headphone" onerror="this.src='https://placehold.co/200x200/1e293b/38bdf8?text=Headphone';">
                </div>
            </div>
            <div>
                <div class="glass-price">₹1299</div>
                <form method="POST" action="">
                    <input type="hidden" name="product_name" value="Headphone">
                    <input type="hidden" name="product_price" value="1299">
                    <input type="hidden" name="product_category" value="Audio">
                    <input type="hidden" name="product_image" value="product3/product3.png">
                    <button type="submit" name="add_to_cart" class="glass-btn"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button>
                </form>
            </div>
        </div>

        <!-- Product 2: iPhone -->
        <div class="glass-product-card product-box">
            <div>
                <span class="glass-badge">Mobiles</span>
                <h2>iPhone</h2>
                <p class="stock-note">Limited Stock Available</p>
                <div class="glass-img-stage">
                    <img src="../assets/images/product3/phone.png" alt="iPhone" onerror="this.src='https://placehold.co/200x200/1e293b/38bdf8?text=iPhone';">
                </div>
            </div>
            <div>
                <div class="glass-price">₹22500</div>
                <form method="POST" action="">
                    <input type="hidden" name="product_name" value="iPhone">
                    <input type="hidden" name="product_price" value="22500">
                    <input type="hidden" name="product_category" value="Mobiles">
                    <input type="hidden" name="product_image" value="product3/phone.png">
                    <button type="submit" name="add_to_cart" class="glass-btn"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button>
                </form>
            </div>
        </div>

        <!-- Product 3: Airpods -->
        <div class="glass-product-card product-box">
            <div>
                <span class="glass-badge">Audio</span>
                <h2>Airpods</h2>
                <p class="stock-note">Limited Stock Available</p>
                <div class="glass-img-stage">
                    <img src="../assets/images/product3/pods.png" alt="Airpods" onerror="this.src='https://placehold.co/200x200/1e293b/38bdf8?text=Airpods';">
                </div>
            </div>
            <div>
                <div class="glass-price">₹22500</div>
                <form method="POST" action="">
                    <input type="hidden" name="product_name" value="Airpods">
                    <input type="hidden" name="product_price" value="22500">
                    <input type="hidden" name="product_category" value="Audio">
                    <input type="hidden" name="product_image" value="product3/pods.png">
                    <button type="submit" name="add_to_cart" class="glass-btn"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button>
                </form>
            </div>
        </div>

        <!-- Product 4: Smart Watch -->
        <div class="glass-product-card product-box">
            <div>
                <span class="glass-badge">Wearables</span>
                <h2>Smart Watch</h2>
                <p class="stock-note">Limited Stock Available</p>
                <div class="glass-img-stage">
                    <img src="../assets/images/product3/watch.png" alt="Smart Watch" onerror="this.src='https://placehold.co/200x200/1e293b/38bdf8?text=Smart+Watch';">
                </div>
            </div>
            <div>
                <div class="glass-price">₹22500</div>
                <form method="POST" action="">
                    <input type="hidden" name="product_name" value="Smart Watch">
                    <input type="hidden" name="product_price" value="22500">
                    <input type="hidden" name="product_category" value="Wearables">
                    <input type="hidden" name="product_image" value="product3/watch.png">
                    <button type="submit" name="add_to_cart" class="glass-btn"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button>
                </form>
            </div>
        </div>

        </div>
    </div>

    <?php include __DIR__ . '/../includes/left_sidebar.php'; ?>
</body>
</html>