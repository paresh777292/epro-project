<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db_connect.php';

$user_id = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;

// 1. PRODUCT ADD LOGIC (SECURE - prepared statement)
if (isset($_GET['add']) && isset($conn)) {
    $p_id = intval($_GET['add']);
    
    if ($p_id > 0) {
        // Check if product already in cart
        if ($user_id) {
            $check_stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
            $check_stmt->bind_param("ii", $user_id, $p_id);
        } else {
            $check_stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id IS NULL AND product_id = ?");
            $check_stmt->bind_param("i", $p_id);
        }
        
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result && $check_result->num_rows > 0) {
            $row = $check_result->fetch_assoc();
            $cart_id = $row['id'];
            
            $update_stmt = $conn->prepare("UPDATE cart SET quantity = quantity + 1 WHERE id = ?");
            $update_stmt->bind_param("i", $cart_id);
            $update_stmt->execute();
            $update_stmt->close();
        } else {
            $insert_stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)");
            $insert_stmt->bind_param("ii", $user_id, $p_id);
            $insert_stmt->execute();
            $insert_stmt->close();
        }
        $check_stmt->close();
    }
    header("Location: cart.php");
    exit();
}

// 2. FETCH ALL CART ITEMS (SECURE - prepared statement)
$total_bill = 0;
$cart_items = [];

if (isset($conn)) {
    if ($user_id) {
        $query_stmt = $conn->prepare(
            "SELECT c.id AS cart_id, c.quantity, p.id AS product_id, p.name, p.price, p.image 
             FROM cart c 
             JOIN products p ON c.product_id = p.id 
             WHERE c.user_id = ?"
        );
        $query_stmt->bind_param("i", $user_id);
    } else {
        $query_stmt = $conn->prepare(
            "SELECT c.id AS cart_id, c.quantity, p.id AS product_id, p.name, p.price, p.image 
             FROM cart c 
             JOIN products p ON c.product_id = p.id 
             WHERE c.user_id IS NULL"
        );
    }
    
    $query_stmt->execute();
    $res = $query_stmt->get_result();
    
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $cart_items[] = $row;
        }
    }
    $query_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Shopping Cart | E-PRO</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(epro_asset_url('assets/css/glass.css')); ?>">
    <style>
        .cart-container { max-width: 960px; margin: 0 auto; overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        thead { background: rgba(129, 140, 248, 0.14); color: #818cf8; }
        th, td { padding: 14px 16px; border-bottom: 1px solid rgba(255, 255, 255, 0.08); text-align: center; font-size: 14px; }
        img.cart-thumb { border-radius: 10px; object-fit: cover; background: rgba(12, 12, 16, 0.8); }
        .empty-msg { padding: 45px 20px; font-size: 16px; color: #94a3b8; }
        .btn-group { margin-top: 24px; display: flex; justify-content: center; gap: 14px; flex-wrap: wrap; }
        .btn-group .glass-btn { width: auto; min-width: 190px; }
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
            <a href="cart.php" class="active">Cart</a>
            <?php if ($user_id): ?>
                <a href="my_orders.php">My Orders</a>
                <a href="profile.php">Profile</a>
            <?php endif; ?>
        </div>
    </nav>

    <div class="glass-shell">
        <h2 class="glass-title">Your Shopping Cart</h2>
        <p class="glass-subtitle">Review your items before proceeding to secure UPI checkout</p>

        <div class="glass-card cart-container">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Image</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($cart_items)): ?>
                        <?php foreach ($cart_items as $row): 
                            $subtotal = $row['price'] * $row['quantity'];
                            $total_bill += $subtotal;
                            $final_img = epro_resolve_image($row['image'] ?? '', 'relative');
                        ?>
                        <tr>
                            <td style="font-weight:600; color:#f1f5f9;"><?php echo htmlspecialchars($row['name']); ?></td>
                            <td>
                                <img class="cart-thumb" src="<?php echo htmlspecialchars($final_img); ?>" width="60" height="60" alt="<?php echo htmlspecialchars($row['name']); ?>" onerror="this.onerror=null; this.src='https://placehold.co/60x60/1e293b/38bdf8?text=Product';">
                            </td>
                            <td>₹<?php echo number_format($row['price'], 2); ?></td>
                            <td><?php echo intval($row['quantity']); ?></td>
                            <td style="color:#34d399; font-weight:600;">₹<?php echo number_format($subtotal, 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr>
                            <td colspan="4" style="text-align:right; font-weight:bold; color:#cbd5e1;">Grand Total:</td>
                            <td style="font-weight:bold; font-size:17px; color:#818cf8;">₹<?php echo number_format($total_bill, 2); ?></td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty-msg">Your Cart is Empty!</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="btn-group">
            <a href="payment.php" class="glass-btn glass-btn-success"><i class="fa-solid fa-credit-card"></i> Proceed to Payment</a>
            <a href="clear_cart.php" class="glass-btn glass-btn-danger" onclick="return confirm('Clear entire cart?');"><i class="fa-solid fa-trash"></i> Clear Cart</a>
            <a href="products.php" class="glass-btn"><i class="fa-solid fa-arrow-left"></i> Continue Shopping</a>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/left_sidebar.php'; ?>
</body>
</html>