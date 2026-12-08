<?php
/**
 * My Orders Page - Order History & Status Tracking
 * Displays user's past orders with visual timeline and detailed information
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=my_orders");
    exit;
}

require_once __DIR__ . '/../db_connect.php';
$epro_base = epro_base_url();

$user_id = intval($_SESSION['user_id']);
$user_name = $_SESSION['user_name'] ?? '';
$order_msg = '';
$order_err = '';

// Handle order cancellation for pending/confirmed orders
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_order') {
    $cancel_id = intval($_POST['order_id'] ?? 0);
    if ($cancel_id > 0) {
        $chk = $conn->prepare("SELECT order_status FROM orders WHERE id = ? AND user_id = ? LIMIT 1");
        $chk->bind_param("ii", $cancel_id, $user_id);
        $chk->execute();
        $found = $chk->get_result()->fetch_assoc();
        $chk->close();

        if ($found && in_array(strtolower((string)$found['order_status']), ['pending', 'confirmed'], true)) {
            $upd = $conn->prepare("UPDATE orders SET order_status = 'cancelled' WHERE id = ? AND user_id = ?");
            $upd->bind_param("ii", $cancel_id, $user_id);
            if ($upd->execute()) {
                $order_msg = "Order #" . str_pad((string)$cancel_id, 6, '0', STR_PAD_LEFT) . " cancelled.";
            } else {
                $order_err = "Could not cancel order.";
            }
            $upd->close();
        } else {
            $order_err = "Only pending or confirmed orders can be cancelled.";
        }
    }
}

$allowed_statuses = ['all', 'pending', 'confirmed', 'shipped', 'delivered', 'cancelled'];
$filter_status = strtolower(trim($_GET['status'] ?? 'all'));
if (!in_array($filter_status, $allowed_statuses, true)) {
    $filter_status = 'all';
}

// Fetch user's orders with prepared statement (SECURE)
if ($filter_status !== 'all') {
    $orders_stmt = $conn->prepare(
        "SELECT id, order_date, total_amount, subtotal, discount_amount, tax_amount, 
                coupon_code, payment_status, order_status, delivery_address, utr_number
         FROM orders 
         WHERE user_id = ? AND LOWER(order_status) = ?
         ORDER BY order_date DESC"
    );
    $orders_stmt->bind_param("is", $user_id, $filter_status);
} else {
    $orders_stmt = $conn->prepare(
        "SELECT id, order_date, total_amount, subtotal, discount_amount, tax_amount, 
                coupon_code, payment_status, order_status, delivery_address, utr_number
         FROM orders 
         WHERE user_id = ? 
         ORDER BY order_date DESC"
    );
    $orders_stmt->bind_param("i", $user_id);
}
$orders_stmt->execute();
$orders_result = $orders_stmt->get_result();

$orders = [];
while ($order = $orders_result->fetch_assoc()) {
    $orders[] = $order;
}
$orders_stmt->close();

// Define order status colors
$status_colors = [
    'pending' => '#f59e0b',
    'confirmed' => '#3b82f6',
    'shipped' => '#8b5cf6',
    'delivered' => '#10b981',
    'cancelled' => '#ef4444'
];

$status_icons = [
    'pending' => 'clock',
    'confirmed' => 'check-circle',
    'shipped' => 'truck',
    'delivered' => 'box',
    'cancelled' => 'x-circle'
];

// Timeline stages
$timeline_stages = ['pending', 'confirmed', 'shipped', 'delivered'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders & Management - EPRO</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/glass.css">
    <style>
        .order-filter-bar { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 24px; }
        .order-filter-pill {
            padding: 8px 16px;
            border-radius: 999px;
            background: rgba(30, 41, 59, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #cbd5e1;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .order-filter-pill:hover, .order-filter-pill.active {
            background: rgba(56, 189, 248, 0.2);
            border-color: #38bdf8;
            color: #38bdf8;
        }
        .btn-cancel {
            background: rgba(244, 63, 94, 0.16);
            color: #fda4af;
            border: 1px solid rgba(244, 63, 94, 0.35);
        }
        .btn-cancel:hover {
            background: rgba(244, 63, 94, 0.28);
            color: #fff;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #0f172a 0%, #1a1f36 100%);
            color: #e2e8f0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            padding: 0;
        }

        .container {
            max-width: 1200px;
            margin: 28px auto;
            padding: 0 20px 40px 20px;
        }

        .header {
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 32px;
            color: #38bdf8;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header p {
            color: #94a3b8;
            font-size: 14px;
        }

        .orders-list {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        .order-card {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            border: 1px solid #38bdf825;
            border-radius: 16px;
            padding: 24px;
            backdrop-filter: blur(10px);
            transition: all 0.3s;
        }

        .order-card:hover {
            border-color: #38bdf8;
            box-shadow: 0 8px 32px rgba(56, 189, 248, 0.1);
        }

        .order-header {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #38bdf825;
            margin-bottom: 20px;
        }

        .order-info {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .order-label {
            font-size: 12px;
            color: #94a3b8;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .order-value {
            font-size: 16px;
            color: #e2e8f0;
            font-weight: 600;
        }

        .order-value.amount {
            font-size: 20px;
            color: #38bdf8;
        }

        .order-value.status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(56, 189, 248, 0.15);
            color: #38bdf8;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            width: fit-content;
        }

        /* Timeline Section */
        .timeline-section {
            margin-bottom: 20px;
        }

        .timeline {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
            position: relative;
        }

        .timeline::before {
            content: '';
            position: absolute;
            top: 24px;
            left: 0;
            right: 0;
            height: 2px;
            background: #38bdf825;
            z-index: 0;
        }

        .timeline-stage {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            flex: 1;
            position: relative;
            z-index: 1;
        }

        .timeline-dot {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: #1e293b;
            border: 2px solid #38bdf825;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #94a3b8;
            font-size: 18px;
            transition: all 0.3s;
        }

        .timeline-stage.active .timeline-dot {
            background: #38bdf8;
            border-color: #38bdf8;
            color: #0f172a;
            box-shadow: 0 0 20px rgba(56, 189, 248, 0.5);
        }

        .timeline-stage.completed .timeline-dot {
            background: #34d399;
            border-color: #34d399;
            color: #0f172a;
        }

        .timeline-label {
            font-size: 12px;
            color: #94a3b8;
            font-weight: 600;
            text-align: center;
            min-width: 80px;
            transition: all 0.3s;
        }

        .timeline-stage.active .timeline-label,
        .timeline-stage.completed .timeline-label {
            color: #e2e8f0;
            font-weight: 700;
        }

        .timeline-date {
            font-size: 11px;
            color: #475569;
            text-align: center;
            min-width: 80px;
        }

        /* Items Section */
        .items-section {
            margin-bottom: 20px;
        }

        .items-section-title {
            font-size: 13px;
            color: #94a3b8;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 12px;
            letter-spacing: 0.5px;
        }

        .items-list {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid #38bdf825;
            border-radius: 8px;
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .item-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(56, 189, 248, 0.1);
            border: 1px solid #38bdf840;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 12px;
            color: #cbd5e1;
            width: fit-content;
        }

        .item-badge .qty {
            background: #38bdf8;
            color: #0f172a;
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 11px;
        }

        /* Price Section */
        .price-section {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid #38bdf825;
            border-radius: 8px;
            padding: 12px;
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 16px;
        }

        .price-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
        }

        .price-label {
            color: #94a3b8;
        }

        .price-value {
            color: #e2e8f0;
            font-weight: 600;
            text-align: right;
        }

        .price-row.total {
            border-top: 1px solid #38bdf825;
            padding-top: 8px;
            margin-top: 8px;
            font-size: 15px;
            font-weight: 700;
            color: #38bdf8;
        }

        .price-row.discount {
            color: #34d399;
        }

        /* Actions Section */
        .actions-section {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            white-space: nowrap;
        }

        .btn-primary {
            background: linear-gradient(135deg, #38bdf8 0%, #0284c7 100%);
            color: #0f172a;
            flex: 1;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(56, 189, 248, 0.3);
        }

        .btn-secondary {
            background: transparent;
            border: 1px solid #38bdf8;
            color: #38bdf8;
            flex: 1;
        }

        .btn-secondary:hover {
            background: #38bdf815;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            border: 1px dashed #38bdf825;
            border-radius: 16px;
        }

        .empty-state i {
            font-size: 64px;
            color: #38bdf840;
            margin-bottom: 16px;
        }

        .empty-state h2 {
            font-size: 20px;
            color: #e2e8f0;
            margin-bottom: 8px;
        }

        .empty-state p {
            color: #94a3b8;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .empty-state a {
            display: inline-block;
            padding: 10px 24px;
            background: #38bdf8;
            color: #0f172a;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
        }

        .empty-state a:hover {
            background: #0284c7;
            transform: translateY(-2px);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .order-header {
                grid-template-columns: 1fr;
            }

            .timeline {
                flex-direction: column;
                gap: 16px;
            }

            .timeline::before {
                content: '';
                position: absolute;
                left: 24px;
                top: 0;
                bottom: 0;
                width: 2px;
                height: auto;
                background: #38bdf825;
            }

            .timeline-stage {
                align-items: flex-start;
                margin-left: 60px;
            }

            .actions-section {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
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
            <a href="my_orders.php" class="active">Manage Orders</a>
            <a href="profile.php">Profile Settings</a>
        </div>
    </nav>

    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-box-open"></i> My Orders & Management</h1>
            <p>Track, filter, download invoices, or cancel eligible orders</p>
        </div>

        <?php if ($order_msg !== ''): ?>
            <div class="glass-alert-success"><?php echo htmlspecialchars($order_msg); ?></div>
        <?php endif; ?>
        <?php if ($order_err !== ''): ?>
            <div class="glass-alert-error"><?php echo htmlspecialchars($order_err); ?></div>
        <?php endif; ?>

        <div class="order-filter-bar">
            <?php foreach ($allowed_statuses as $st_opt): ?>
                <a href="my_orders.php?status=<?php echo urlencode($st_opt); ?>"
                   class="order-filter-pill <?php echo $filter_status === $st_opt ? 'active' : ''; ?>">
                    <?php echo ucfirst($st_opt); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Orders List -->
        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h2>No Orders Yet</h2>
                <p>You haven't placed any orders yet. Start shopping to see your orders here!</p>
                <a href="products.php">
                    <i class="fas fa-shopping-bag"></i> Continue Shopping
                </a>
            </div>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <!-- Order Header Info -->
                        <div class="order-header">
                            <div class="order-info">
                                <span class="order-label">Order ID</span>
                                <span class="order-value">#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></span>
                            </div>
                            <div class="order-info">
                                <span class="order-label">Order Date</span>
                                <span class="order-value"><?php echo date('d M Y, H:i', strtotime($order['order_date'])); ?></span>
                            </div>
                            <div class="order-info">
                                <span class="order-label">Total Amount</span>
                                <span class="order-value amount">₹<?php echo number_format($order['total_amount'], 2); ?></span>
                            </div>
                        </div>

                        <!-- Timeline -->
                        <div class="timeline-section">
                            <div class="timeline">
                                <?php
                                $current_status_index = array_search(strtolower($order['order_status']), $timeline_stages);
                                foreach ($timeline_stages as $index => $stage):
                                    $is_completed = $index < $current_status_index;
                                    $is_active = $index == $current_status_index;
                                    $stage_class = $is_completed ? 'completed' : ($is_active ? 'active' : '');
                                ?>
                                    <div class="timeline-stage <?php echo $stage_class; ?>">
                                        <div class="timeline-dot">
                                            <i class="fas fa-<?php echo $status_icons[$stage]; ?>"></i>
                                        </div>
                                        <div class="timeline-label"><?php echo ucfirst($stage); ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Items -->
                        <div class="items-section">
                            <div class="items-section-title">Items in this order</div>
                            <div class="items-list">
                                <?php
                                // Fetch order items with prepared statement (SECURE)
                                $items_stmt = $conn->prepare(
                                    "SELECT product_name, quantity, product_price 
                                     FROM order_items 
                                     WHERE order_id = ?"
                                );
                                $order_id = $order['id'];
                                $items_stmt->bind_param("i", $order_id);
                                $items_stmt->execute();
                                $items_result = $items_stmt->get_result();

                                if ($items_result->num_rows > 0):
                                    while ($item = $items_result->fetch_assoc()):
                                ?>
                                    <div class="item-badge">
                                        <i class="fas fa-cube" style="color: #38bdf8;"></i>
                                        <span><?php echo htmlspecialchars($item['product_name']); ?></span>
                                        <span class="qty">x<?php echo intval($item['quantity']); ?></span>
                                    </div>
                                <?php
                                    endwhile;
                                else:
                                ?>
                                    <div style="color: #94a3b8; font-size: 12px;">No items in this order</div>
                                <?php endif;
                                $items_stmt->close();
                                ?>
                            </div>
                        </div>

                        <!-- Price Breakdown -->
                        <div class="price-section">
                            <div style="flex: 1;">
                                <div class="price-row">
                                    <span class="price-label">Subtotal</span>
                                    <span class="price-value">₹<?php echo number_format($order['subtotal'] ?? $order['total_amount'] + $order['discount_amount'], 2); ?></span>
                                </div>
                                <?php if (!empty($order['tax_amount']) && $order['tax_amount'] > 0): ?>
                                    <div class="price-row">
                                        <span class="price-label">Tax</span>
                                        <span class="price-value">₹<?php echo number_format($order['tax_amount'], 2); ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($order['discount_amount']) && $order['discount_amount'] > 0): ?>
                                    <div class="price-row discount">
                                        <span class="price-label">
                                            Discount <?php if (!empty($order['coupon_code'])): ?>(<?php echo htmlspecialchars($order['coupon_code']); ?>)<?php endif; ?>
                                        </span>
                                        <span class="price-value">-₹<?php echo number_format($order['discount_amount'], 2); ?></span>
                                    </div>
                                <?php endif; ?>
                                <div class="price-row total">
                                    <span>Total</span>
                                    <span>₹<?php echo number_format($order['total_amount'], 2); ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="actions-section">
                            <a href="invoice.php?order_id=<?php echo intval($order['id']); ?>" class="btn btn-primary">
                                <i class="fas fa-file-pdf"></i> View Invoice
                            </a>
                            <?php if (strtolower($order['order_status']) !== 'delivered' && strtolower($order['order_status']) !== 'cancelled'): ?>
                                <button type="button" class="btn btn-secondary"
                                        onclick="trackOrder(<?php echo intval($order['id']); ?>, <?php echo htmlspecialchars(json_encode($order['order_status']), ENT_QUOTES); ?>, <?php echo htmlspecialchars(json_encode($order['payment_status']), ENT_QUOTES); ?>)">
                                    <i class="fas fa-map-marker-alt"></i> Track Order
                                </button>
                            <?php endif; ?>
                            <?php if (in_array(strtolower((string)$order['order_status']), ['pending', 'confirmed'], true)): ?>
                                <form method="POST" action="my_orders.php?status=<?php echo urlencode($filter_status); ?>" style="display:inline;" onsubmit="return confirm('Cancel this order?');">
                                    <input type="hidden" name="action" value="cancel_order">
                                    <input type="hidden" name="order_id" value="<?php echo intval($order['id']); ?>">
                                    <button type="submit" class="btn btn-cancel">
                                        <i class="fas fa-times-circle"></i> Cancel Order
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="<?php echo htmlspecialchars($epro_base); ?>/assets/js/toast.js"></script>
    <script>
        function trackOrder(orderId, status, paymentStatus) {
            const label = String(orderId).padStart(6, '0');
            showToast(`Order #${label}: Status is "${status}" (Payment: ${paymentStatus})`, 'info');
        }
    </script>
    <?php include __DIR__ . '/../includes/left_sidebar.php'; ?>
</body>
</html>
