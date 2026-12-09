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
        $p_cat   = mysqli_real_escape_string($conn, $_POST['product_category'] ?? 'Clothing');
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
    <title>Top Rated Apparel - E-PRO Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(epro_asset_url('assets/css/glass.css')); ?>">
    <style>
        .product-box h2 { font-size: 20px; color: #f8fafc; margin-bottom: 4px; }
        .rating-label { font-size: 13px; color: #fbbf24; margin-bottom: 12px; font-weight: 600; }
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
        <a href="product3.php">Collection 3</a>
        <a href="product4.php" class="active">Collection 4</a>
        <a href="wishlist.php">Wishlist</a>
        <a href="cart.php">Cart</a>
    </div>
</nav>

<div class="glass-shell">
    <h1 class="glass-title">Our Top Rated Apparel</h1>
    <p class="glass-subtitle">Customer-favorite hoodies, tees & everyday essentials</p>

    <div class="glass-grid">

    <!-- Product 1: Blue Hoodie -->
    <div class="glass-product-card product-box">
        <div>
            <span class="glass-badge">Clothing</span>
            <h2>Blue Hoodie</h2>
            <div class="rating-label"><i class="fa-solid fa-star"></i> 4.9 / 5 Top Rated</div>
            <div class="glass-img-stage">
                <img src="../assets/images/product4/product4.png" alt="Blue Hoodie" onerror="this.src='https://placehold.co/200x200/1e293b/38bdf8?text=Blue+Hoodie';">
            </div>
        </div>
        <div>
            <div class="glass-price">₹1499</div>
            <form method="POST" action="">
                <input type="hidden" name="product_name" value="Blue Hoodie">
                <input type="hidden" name="product_price" value="1499">
                <input type="hidden" name="product_category" value="Clothing">
                <input type="hidden" name="product_image" value="product4/product4.png">
                <button type="submit" name="add_to_cart" class="glass-btn"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button>
            </form>
        </div>
    </div>

    <!-- Product 2: Red Hoodie -->
    <div class="glass-product-card product-box">
        <div>
            <span class="glass-badge">Clothing</span>
            <h2>Red Hoodie</h2>
            <div class="rating-label"><i class="fa-solid fa-star"></i> 4.9 / 5 Top Rated</div>
            <div class="glass-img-stage">
                <img src="../assets/images/product4/red.png" alt="Red Hoodie" onerror="this.src='https://placehold.co/200x200/1e293b/38bdf8?text=Red+Hoodie';">
            </div>
        </div>
        <div>
            <div class="glass-price">₹599</div>
            <form method="POST" action="">
                <input type="hidden" name="product_name" value="Red Hoodie">
                <input type="hidden" name="product_price" value="599">
                <input type="hidden" name="product_category" value="Clothing">
                <input type="hidden" name="product_image" value="product4/red.png">
                <button type="submit" name="add_to_cart" class="glass-btn"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button>
            </form>
        </div>
    </div>

    <!-- Product 3: Grey T-Shirt -->
    <div class="glass-product-card product-box">
        <div>
            <span class="glass-badge">Clothing</span>
            <h2>Grey T-Shirt</h2>
            <div class="rating-label"><i class="fa-solid fa-star"></i> 4.9 / 5 Top Rated</div>
            <div class="glass-img-stage">
                <img src="../assets/images/product4/grey.png" alt="Grey T-Shirt" onerror="this.src='https://placehold.co/200x200/1e293b/38bdf8?text=Grey+T-Shirt';">
            </div>
        </div>
        <div>
            <div class="glass-price">₹899</div>
            <form method="POST" action="">
                <input type="hidden" name="product_name" value="Grey T-Shirt">
                <input type="hidden" name="product_price" value="899">
                <input type="hidden" name="product_category" value="Clothing">
                <input type="hidden" name="product_image" value="product4/grey.png">
                <button type="submit" name="add_to_cart" class="glass-btn"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button>
            </form>
        </div>
    </div>

    <!-- Product 4: White Shirt -->
    <div class="glass-product-card product-box">
        <div>
            <span class="glass-badge">Clothing</span>
            <h2>White Shirt</h2>
            <div class="rating-label"><i class="fa-solid fa-star"></i> 4.9 / 5 Top Rated</div>
            <div class="glass-img-stage">
                <img src="../assets/images/product4/shirt.png" alt="White Shirt" onerror="this.src='https://placehold.co/200x200/1e293b/38bdf8?text=White+Shirt';">
            </div>
        </div>
        <div>
            <div class="glass-price">₹1099</div>
            <form method="POST" action="">
                <input type="hidden" name="product_name" value="White Shirt">
                <input type="hidden" name="product_price" value="1099">
                <input type="hidden" name="product_category" value="Clothing">
                <input type="hidden" name="product_image" value="product4/shirt.png">
                <button type="submit" name="add_to_cart" class="glass-btn"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button>
            </form>
        </div>
    </div>

    </div>
</div>
<?php include __DIR__ . '/../includes/left_sidebar.php'; ?>
</body>
</html>