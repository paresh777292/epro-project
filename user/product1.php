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

$prod_id_map = [];
if (isset($conn) && $conn) {
    $id_res = mysqli_query($conn, "SELECT id, name FROM products WHERE name IN ('Perfume', 'Trimmer', 'Hair Dryer', 'Smart ring')");
    if ($id_res) {
        while ($r = mysqli_fetch_assoc($id_res)) {
            $prod_id_map[$r['name']] = intval($r['id']);
        }
    }
}

// Handle Add to Cart Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (isset($conn) && $conn) {
        $p_name  = mysqli_real_escape_string($conn, $_POST['product_name']);
        $p_price = floatval($_POST['product_price']);
        $p_img   = mysqli_real_escape_string($conn, $_POST['product_image']);
        $p_cat   = mysqli_real_escape_string($conn, $_POST['product_category'] ?? 'General');
        $uid_sql = $user_id ? "'$user_id'" : "NULL";

        // 1. Check if product already exists in `products` table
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
    <title>Exclusive Collection - E-PRO Store</title>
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
            <a href="product1.php" class="active">Collection 1</a>
            <a href="product2.php">Collection 2</a>
            <a href="product3.php">Collection 3</a>
            <a href="product4.php">Collection 4</a>
            <a href="wishlist.php">Wishlist</a>
            <a href="cart.php">Cart</a>
        </div>
    </nav>

    <div class="glass-shell">
        <h1 class="glass-title">Exclusive Collection</h1>
        <p class="glass-subtitle">Curated lifestyle essentials & smart accessories</p>

        <div class="glass-grid">

        <!-- Product 1: Perfume -->
        <div class="glass-product-card product-box">
            <div>
                <span class="glass-badge">Fragrance</span>
                <h2>Perfume</h2>
                <p class="stock-note">Limited Stock Available</p>
                <div class="glass-img-stage">
                    <button type="button" class="glass-wishlist-btn" onclick="toggleHeart(this, <?php echo $prod_id_map['Perfume'] ?? 0; ?>)" aria-label="Like Perfume">
                        <i class="fa-regular fa-heart"></i>
                    </button>
                    <img src="../assets/images/product1/product1d.png" alt="Perfume" onerror="this.src='https://placehold.co/200x200/1e293b/38bdf8?text=Perfume';">
                </div>
            </div>
            <div>
                <div class="glass-price">₹1299</div>
                <form method="POST" action="">
                    <input type="hidden" name="product_name" value="Perfume">
                    <input type="hidden" name="product_price" value="1299">
                    <input type="hidden" name="product_category" value="Fragrance">
                    <input type="hidden" name="product_image" value="product1/product1d.png">
                    <button type="submit" name="add_to_cart" class="glass-btn"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button>
                </form>
            </div>
        </div>

        <!-- Product 2: Trimmer -->
        <div class="glass-product-card product-box">
            <div>
                <span class="glass-badge">Grooming</span>
                <h2>Trimmer</h2>
                <p class="stock-note">Limited Stock Available</p>
                <div class="glass-img-stage">
                    <button type="button" class="glass-wishlist-btn" onclick="toggleHeart(this, <?php echo $prod_id_map['Trimmer'] ?? 0; ?>)" aria-label="Like Trimmer">
                        <i class="fa-regular fa-heart"></i>
                    </button>
                    <img src="../assets/images/product1/trim.png" alt="Trimmer" onerror="this.src='https://placehold.co/200x200/1e293b/38bdf8?text=Trimmer';">
                </div>
            </div>
            <div>
                <div class="glass-price">₹1450</div>
                <form method="POST" action="">
                    <input type="hidden" name="product_name" value="Trimmer">
                    <input type="hidden" name="product_price" value="1450">
                    <input type="hidden" name="product_category" value="Grooming">
                    <input type="hidden" name="product_image" value="product1/trim.png">
                    <button type="submit" name="add_to_cart" class="glass-btn"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button>
                </form>
            </div>
        </div>

        <!-- Product 3: Hair Dryer -->
        <div class="glass-product-card product-box">
            <div>
                <span class="glass-badge">Appliances</span>
                <h2>Hair Dryer</h2>
                <p class="stock-note">Limited Stock Available</p>
                <div class="glass-img-stage">
                    <button type="button" class="glass-wishlist-btn" onclick="toggleHeart(this, <?php echo $prod_id_map['Hair Dryer'] ?? 0; ?>)" aria-label="Like Hair Dryer">
                        <i class="fa-regular fa-heart"></i>
                    </button>
                    <img src="../assets/images/product1/hair.png" alt="Hair Dryer" onerror="this.src='https://placehold.co/200x200/1e293b/38bdf8?text=Hair+Dryer';">
                </div>
            </div>
            <div>
                <div class="glass-price">₹2200</div>
                <form method="POST" action="">
                    <input type="hidden" name="product_name" value="Hair Dryer">
                    <input type="hidden" name="product_price" value="2200">
                    <input type="hidden" name="product_category" value="Appliances">
                    <input type="hidden" name="product_image" value="product1/hair.png">
                    <button type="submit" name="add_to_cart" class="glass-btn"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button>
                </form>
            </div>
        </div>

        <!-- Product 4: Smart Ring -->
        <div class="glass-product-card product-box">
            <div>
                <span class="glass-badge">Wearables</span>
                <h2>Smart ring</h2>
                <p class="stock-note">Limited Stock Available</p>
                <div class="glass-img-stage">
                    <button type="button" class="glass-wishlist-btn" onclick="toggleHeart(this, <?php echo $prod_id_map['Smart ring'] ?? 0; ?>)" aria-label="Like Smart ring">
                        <i class="fa-regular fa-heart"></i>
                    </button>
                    <img src="../assets/images/product1/ring.png" alt="Smart ring" onerror="this.src='https://placehold.co/200x200/1e293b/38bdf8?text=Smart+Ring';">
                </div>
            </div>
            <div>
                <div class="glass-price">₹12500</div>
                <form method="POST" action="">
                    <input type="hidden" name="product_name" value="Smart ring">
                    <input type="hidden" name="product_price" value="12500">
                    <input type="hidden" name="product_category" value="Wearables">
                    <input type="hidden" name="product_image" value="product1/ring.png">
                    <button type="submit" name="add_to_cart" class="glass-btn"><i class="fa-solid fa-cart-plus"></i> Add to Cart</button>
                </form>
            </div>
        </div>

        </div>
    </div>

    <script src="../assets/js/script.js"></script>
    <script>
    function toggleHeart(btn, productId) {
        if (!productId || productId <= 0) {
            alert('Please add this item to cart once to initialize it in the store catalog before wishlisting.');
            return;
        }
        const icon = btn.querySelector('i');
        btn.classList.toggle('active');

        // Toggle Regular (Outline) vs Solid (Filled Red)
        if (btn.classList.contains('active')) {
            icon.classList.remove('fa-regular');
            icon.classList.add('fa-solid');
        } else {
            icon.classList.remove('fa-solid');
            icon.classList.add('fa-regular');
        }

        // AJAX Request to Backend
        const targetUrl = '../api/wishlist_handler.php';
        const formData = new FormData();
        formData.append('product_id', productId);
        formData.append('action', 'toggle_wishlist');

        fetch(targetUrl, {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                btn.classList.toggle('active');
                icon.classList.toggle('fa-solid');
                icon.classList.toggle('fa-regular');
            }
        })
        .catch(err => {
            console.error('Wishlist error:', err);
            btn.classList.toggle('active');
            icon.classList.toggle('fa-solid');
            icon.classList.toggle('fa-regular');
        });
    }
    </script>
    <?php include __DIR__ . '/../includes/left_sidebar.php'; ?>
</body>
</html>