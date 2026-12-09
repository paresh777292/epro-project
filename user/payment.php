<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=payment");
    exit();
}

require_once __DIR__ . '/../db_connect.php';

$user_id = intval($_SESSION['user_id']);
$epro_base = epro_base_url();

// Fetch user info (handle optional phone column cleanly)
$has_phone_col = false;
$col_res = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'phone'");
if ($col_res && mysqli_num_rows($col_res) > 0) {
    $has_phone_col = true;
}
$phone_select = $has_phone_col ? "phone" : "'' AS phone";
$user_stmt = $conn->prepare("SELECT name, email, {$phone_select} FROM users WHERE id = ? LIMIT 1");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_info = $user_stmt->get_result()->fetch_assoc() ?: ['name' => '', 'email' => '', 'phone' => ''];
$user_stmt->close();

// Fetch cart items for checkout
$cart_items = [];
$subtotal = 0.0;
$cart_stmt = $conn->prepare(
    "SELECT c.id AS cart_id, c.quantity, p.id AS product_id, p.name, p.price, p.image
     FROM cart c
     JOIN products p ON c.product_id = p.id
     WHERE c.user_id = ?
     ORDER BY c.added_at DESC"
);
$cart_stmt->bind_param("i", $user_id);
$cart_stmt->execute();
$cart_res = $cart_stmt->get_result();
while ($row = $cart_res->fetch_assoc()) {
    $row['line_total'] = floatval($row['price']) * intval($row['quantity']);
    $subtotal += $row['line_total'];
    $cart_items[] = $row;
}
$cart_stmt->close();

$upi_id = "eprostore@okhdfcbank";
$total_amount = $subtotal;
$upi_string = "upi://pay?pa=" . urlencode($upi_id) . "&pn=" . urlencode("E-PRO Store") . "&am=" . number_format($total_amount, 2, '.', '') . "&cu=INR&tn=" . urlencode("Order Payment");
$qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=" . urlencode($upi_string);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout & Payment | E-PRO</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="<?php echo htmlspecialchars($epro_base); ?>/assets/js/toast.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body {
            background: linear-gradient(135deg, #09090b 0%, #18181b 100%);
            color: #f8fafc;
            min-height: 100vh;
            padding: 30px 20px;
        }
        .checkout-container { max-width: 1050px; margin: 0 auto; }
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 12px;
        }
        .top-bar h1 { font-size: 24px; color: #818cf8; display: flex; align-items: center; gap: 10px; }
        .back-links { display: flex; gap: 14px; }
        .back-links a { color: #94a3b8; text-decoration: none; font-size: 14px; font-weight: 500; }
        .back-links a:hover { color: #818cf8; }

        .checkout-grid {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 24px;
            align-items: start;
        }
        .card-box {
            background: rgba(12, 12, 16, 0.72);
            border: 1px solid rgba(129, 140, 248, 0.22);
            border-radius: 18px;
            padding: 24px;
            backdrop-filter: blur(16px);
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.35);
            margin-bottom: 20px;
        }
        .section-heading {
            font-size: 18px;
            font-weight: 700;
            color: #818cf8;
            margin-bottom: 16px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .summary-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }
        .summary-item-left { display: flex; align-items: center; gap: 12px; }
        .summary-item-left img { width: 48px; height: 48px; border-radius: 8px; object-fit: cover; background: #18181b; }
        .summary-item-name { font-size: 14px; font-weight: 600; color: #f1f5f9; }
        .summary-item-qty { font-size: 12px; color: #94a3b8; }
        .summary-item-price { font-weight: 600; color: #34d399; font-size: 14px; }

        .coupon-row { display: flex; gap: 8px; margin: 16px 0 8px 0; }
        .coupon-row input { flex: 1; }
        .btn-apply-coupon {
            padding: 10px 18px;
            border: none;
            border-radius: 10px;
            background: #4f46e5;
            color: #fff;
            font-weight: 600;
            cursor: pointer;
        }
        .applied-pill {
            display: none;
            align-items: center;
            justify-content: space-between;
            background: rgba(16, 185, 129, 0.14);
            border: 1px solid rgba(16, 185, 129, 0.4);
            border-radius: 10px;
            padding: 8px 12px;
            margin: 10px 0;
            font-size: 13px;
            color: #34d399;
        }
        .applied-pill button { background: none; border: none; color: #f87171; cursor: pointer; font-weight: 600; }

        .totals-box { margin-top: 14px; padding-top: 12px; border-top: 1px solid rgba(255, 255, 255, 0.08); }
        .total-line { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 14px; color: #cbd5e1; }
        .total-line.discount { color: #34d399; }
        .total-line.grand { font-size: 18px; font-weight: 700; color: #818cf8; margin-top: 10px; }

        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; font-size: 13px; color: #94a3b8; margin-bottom: 6px; }
        input[type="text"], input[type="tel"], textarea {
            width: 100%;
            padding: 11px 14px;
            background: rgba(12, 12, 16, 0.85);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 10px;
            color: #f8fafc;
            font-size: 14px;
            outline: none;
        }
        input:focus, textarea:focus { border-color: #818cf8; }

        .btn-confirm-order {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #10b981, #059669);
            border: none;
            border-radius: 12px;
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 8px;
            transition: transform 0.2s ease;
        }
        .btn-confirm-order:hover:not(:disabled) { transform: translateY(-2px); }
        .btn-confirm-order:disabled { opacity: 0.6; cursor: not-allowed; }

        .empty-cart-box {
            text-align: center;
            padding: 50px 20px;
            background: rgba(12, 12, 16, 0.72);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
        }
        .empty-cart-box a {
            display: inline-block;
            margin-top: 18px;
            padding: 12px 24px;
            background: linear-gradient(135deg, #4f46e5, #818cf8);
            color: #fff;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
        }

        /* Payment Box Glassmorphism Styling */
        .payment-card-box {
            background: rgba(12, 12, 16, 0.65);
            border: 1px solid rgba(129, 140, 248, 0.25);
            border-radius: 18px;
            padding: 24px;
            backdrop-filter: blur(16px);
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.35);
            color: #f8fafc;
        }
        .payment-header {
            font-size: 20px;
            font-weight: 700;
            color: #818cf8;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 12px;
        }
        .upi-container { display: flex; flex-direction: column; align-items: center; text-align: center; }
        .scan-text { font-size: 13px; color: #94a3b8; margin-bottom: 16px; }
        .qr-wrapper {
            background: #ffffff;
            padding: 12px;
            border-radius: 16px;
            box-shadow: 0 0 25px rgba(129, 140, 248, 0.25);
            display: inline-block;
            margin-bottom: 16px;
            transition: all 0.3s ease;
        }
        .qr-code-img { width: 180px; height: 180px; display: block; border-radius: 8px; }
        .amount-display { font-size: 15px; color: #cbd5e1; margin-bottom: 12px; }
        .amount-val { font-size: 20px; font-weight: 800; color: #34d399; }
        .upi-id-pill {
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(24, 24, 27, 0.8);
            border: 1px solid rgba(129, 140, 248, 0.3);
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            color: #818cf8;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-bottom: 20px;
        }
        .upi-id-pill:hover { background: rgba(129, 140, 248, 0.15); transform: scale(1.03); }
        .upi-apps-title {
            font-size: 12px;
            font-weight: 600;
            color: #94a3b8;
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .upi-apps-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; width: 100%; }
        .app-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            text-decoration: none;
            color: white;
            border: none;
            cursor: pointer;
            outline: none;
            transition: transform 0.2s ease, filter 0.2s ease, box-shadow 0.2s ease;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            width: 100%;
        }
        .gpay-btn { background: linear-gradient(135deg, #1a73e8, #4285f4); font-size: 14px; }
        .phonepe-btn { background: linear-gradient(135deg, #5f259f, #7c3aed); }
        .paytm-btn { background: linear-gradient(135deg, #00b9f1, #4f46e5); }
        .any-upi-btn { background: linear-gradient(135deg, #10b981, #059669); }
        .app-btn:hover { transform: translateY(-2px); filter: brightness(1.1); box-shadow: 0 6px 18px rgba(0, 0, 0, 0.35); }
        .app-btn:active { transform: translateY(0); }

        @media (max-width: 820px) {
            .checkout-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="checkout-container">
    <div class="top-bar">
        <div class="epro-nav-brand-group">
            <button type="button" class="epro-menu-trigger" onclick="LeftSidebarManager.open()" aria-label="Open menu">
                <i class="fa-solid fa-bars"></i> All
            </button>
            <h1><i class="fa-solid fa-shield-halved"></i> Checkout & Payment</h1>
        </div>
        <div class="back-links">
            <a href="cart.php"><i class="fa-solid fa-arrow-left"></i> Back to Cart</a>
            <a href="products.php">Continue Shopping</a>
            <a href="my_orders.php">My Orders</a>
        </div>
    </div>

    <?php if (empty($cart_items)): ?>
        <div class="empty-cart-box">
            <h2>Your Cart is Empty</h2>
            <p style="color:#94a3b8; margin-top:8px;">Add products to your cart before proceeding to payment.</p>
            <a href="products.php">Browse Products</a>
        </div>
    <?php else: ?>
        <div class="checkout-grid">
            <!-- Left Column: Order Summary + Delivery & UTR Form -->
            <div>
                <div class="card-box">
                    <div class="section-heading"><i class="fa-solid fa-bag-shopping"></i> Order Summary</div>
                    <?php foreach ($cart_items as $item): ?>
                        <div class="summary-item">
                            <div class="summary-item-left">
                                <img src="<?php echo htmlspecialchars(epro_resolve_image($item['image'] ?? '', 'relative')); ?>"
                                     alt="<?php echo htmlspecialchars($item['name']); ?>"
                                     onerror="this.onerror=null; this.src='https://placehold.co/60x60/1e293b/38bdf8?text=Item';">
                                <div>
                                    <div class="summary-item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                    <div class="summary-item-qty">Qty: <?php echo intval($item['quantity']); ?> × ₹<?php echo number_format($item['price'], 2); ?></div>
                                </div>
                            </div>
                            <div class="summary-item-price">₹<?php echo number_format($item['line_total'], 2); ?></div>
                        </div>
                    <?php endforeach; ?>

                    <div class="coupon-row" id="couponInputRow">
                        <input type="text" id="checkoutCouponInput" placeholder="Promo / Coupon code">
                        <button type="button" class="btn-apply-coupon" onclick="applyCheckoutCoupon()">Apply</button>
                    </div>
                    <div class="applied-pill" id="appliedCouponBanner">
                        <span>Applied Coupon: <strong id="appliedCouponLabel"></strong></span>
                        <button type="button" onclick="removeCheckoutCoupon()">Remove</button>
                    </div>

                    <div class="totals-box">
                        <div class="total-line">
                            <span>Subtotal</span>
                            <span id="summarySubtotal">₹<?php echo number_format($subtotal, 2); ?></span>
                        </div>
                        <div class="total-line discount" id="summaryDiscountRow" style="display:none;">
                            <span>Discount</span>
                            <span id="summaryDiscount">-₹0.00</span>
                        </div>
                        <div class="total-line grand">
                            <span>Payable Total</span>
                            <span id="summaryTotal">₹<?php echo number_format($total_amount, 2); ?></span>
                        </div>
                    </div>
                </div>

                <form id="checkoutForm" class="card-box" onsubmit="submitCheckout(event)">
                    <div class="section-heading"><i class="fa-solid fa-truck"></i> Delivery & Payment Verification</div>
                    <div class="form-group">
                        <label for="phoneInput">10-Digit Mobile Number</label>
                        <input type="tel" id="phoneInput" name="phone" pattern="\d{10}" maxlength="10"
                               value="<?php echo htmlspecialchars($user_info['phone'] ?? ''); ?>"
                               placeholder="e.g. 9876543210" required>
                    </div>
                    <div class="form-group">
                        <label for="addressInput">Delivery Address</label>
                        <textarea id="addressInput" name="delivery_address" rows="3" placeholder="House/Flat No, Street, City, State, PIN Code" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="utrInput">UPI Transaction / UTR Reference Number (12+ digits)</label>
                        <input type="text" id="utrInput" name="utr_number" pattern="\d{12,}" placeholder="Enter 12-digit UTR after paying via QR / UPI app" required>
                    </div>
                    <button type="submit" id="confirmOrderBtn" class="btn-confirm-order">
                        <i class="fa-solid fa-circle-check"></i> Verify UTR & Place Order
                    </button>
                </form>
            </div>

            <!-- Right Column: Payment Method Container -->
            <div class="payment-card-box">
                <div class="payment-header">
                    <i class="fa-solid fa-credit-card"></i> Payment Method
                </div>

                <!-- Dynamic Amount & UPI Info -->
                <div class="upi-container">
                    <p class="scan-text">Scan QR code with any UPI App or choose direct payment</p>

                    <!-- Dynamic QR Code (Auto-generates from amount) -->
                    <div class="qr-wrapper" id="qrWrapperBox">
                        <img
                            id="upiQrImage"
                            src="<?php echo htmlspecialchars($qr_url); ?>"
                            alt="UPI QR Code"
                            class="qr-code-img"
                            onerror="this.onerror=null; this.src='https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=upi://pay?pa=<?php echo urlencode($upi_id); ?>';"
                        >
                    </div>

                    <div class="amount-display">
                        Amount: <span class="amount-val" id="qrAmountDisplay">₹<?php echo number_format($total_amount, 2); ?></span>
                    </div>

                    <!-- Copy UPI ID Pill -->
                    <div class="upi-id-pill" onclick="copyUpiId('<?php echo $upi_id; ?>')">
                        <span>UPI ID: <strong><?php echo $upi_id; ?></strong></span>
                        <i class="fa-regular fa-copy" title="Copy UPI ID"></i>
                    </div>

                    <!-- Direct UPI Apps Section -->
                    <div class="upi-apps-title">Pay Directly via App (Mobile Only):</div>
                    <div class="upi-apps-grid">
                        <button type="button" class="app-btn gpay-btn" onclick="openUpiApp('gpay')">
                            <i class="fa-brands fa-google-pay"></i> GPay
                        </button>
                        <button type="button" class="app-btn phonepe-btn" onclick="openUpiApp('phonepe')">
                            <i class="fa-solid fa-mobile-screen-button"></i> PhonePe
                        </button>
                        <button type="button" class="app-btn paytm-btn" onclick="openUpiApp('paytm')">
                            <i class="fa-solid fa-wallet"></i> Paytm
                        </button>
                        <button type="button" class="app-btn any-upi-btn" onclick="openUpiApp('upi')">
                            <i class="fa-solid fa-bolt"></i> Any UPI
                        </button>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
const EPRO_BASE = <?php echo json_encode($epro_base); ?>;
const CHECKOUT_SUBTOTAL = <?php echo json_encode(round($subtotal, 2)); ?>;
const UPI_ID = <?php echo json_encode($upi_id); ?>;
let activeDiscount = 0;
let activeCouponCode = '';
let pendingOrderId = null;

function buildUpiUri(amount) {
    return `upi://pay?pa=${encodeURIComponent(UPI_ID)}&pn=${encodeURIComponent('E-PRO Store')}&am=${amount.toFixed(2)}&cu=INR&tn=${encodeURIComponent('Order Payment')}`;
}

function refreshTotalsUI() {
    const finalTotal = Math.max(0.01, CHECKOUT_SUBTOTAL - activeDiscount);
    const discountRow = document.getElementById('summaryDiscountRow');
    const discountEl = document.getElementById('summaryDiscount');
    const totalEl = document.getElementById('summaryTotal');
    const qrAmountEl = document.getElementById('qrAmountDisplay');
    const qrImg = document.getElementById('upiQrImage');

    if (activeDiscount > 0 && discountRow && discountEl) {
        discountRow.style.display = 'flex';
        discountEl.textContent = `-₹${activeDiscount.toFixed(2)}`;
    } else if (discountRow) {
        discountRow.style.display = 'none';
    }

    if (totalEl) totalEl.textContent = `₹${finalTotal.toFixed(2)}`;
    if (qrAmountEl) qrAmountEl.textContent = `₹${finalTotal.toFixed(2)}`;
    if (qrImg) {
        qrImg.src = `https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=${encodeURIComponent(buildUpiUri(finalTotal))}`;
    }
}

function setAppliedCouponState(code, discount) {
    activeCouponCode = code || '';
    activeDiscount = Math.min(CHECKOUT_SUBTOTAL, Math.max(0, parseFloat(discount) || 0));

    const inputRow = document.getElementById('couponInputRow');
    const banner = document.getElementById('appliedCouponBanner');
    const label = document.getElementById('appliedCouponLabel');

    if (activeCouponCode && activeDiscount > 0) {
        if (inputRow) inputRow.style.display = 'none';
        if (banner) banner.style.display = 'flex';
        if (label) label.textContent = activeCouponCode;
    } else {
        if (inputRow) inputRow.style.display = 'flex';
        if (banner) banner.style.display = 'none';
    }
    refreshTotalsUI();
}

function applyCheckoutCoupon() {
    const input = document.getElementById('checkoutCouponInput');
    const code = input ? input.value.trim() : '';
    if (!code) {
        if (typeof showToast === 'function') showToast('Please enter a coupon code', 'warning');
        return;
    }

    const fd = new FormData();
    fd.append('action', 'apply_coupon');
    fd.append('code', code);
    fd.append('subtotal', CHECKOUT_SUBTOTAL);

    fetch(`${EPRO_BASE}/api/apply_coupon.php`, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                setAppliedCouponState(data.coupon.code, data.discount);
                sessionStorage.setItem('cart_discount', data.discount);
                sessionStorage.setItem('applied_coupon', JSON.stringify(data.coupon));
                if (typeof showToast === 'function') showToast(data.message, 'success');
            } else {
                if (typeof showToast === 'function') showToast(data.message || 'Invalid coupon', 'error');
            }
        })
        .catch(() => {
            if (typeof showToast === 'function') showToast('Failed to validate coupon', 'error');
        });
}

function removeCheckoutCoupon() {
    sessionStorage.removeItem('cart_discount');
    sessionStorage.removeItem('applied_coupon');
    setAppliedCouponState('', 0);
    if (typeof showToast === 'function') showToast('Coupon removed', 'info');
}

async function submitCheckout(e) {
    e.preventDefault();
    const btn = document.getElementById('confirmOrderBtn');
    const phone = document.getElementById('phoneInput').value.trim();
    const address = document.getElementById('addressInput').value.trim();
    const utr = document.getElementById('utrInput').value.trim();

    if (!/^\d{10}$/.test(phone)) {
        if (typeof showToast === 'function') showToast('Enter a valid 10-digit mobile number', 'warning');
        return;
    }
    if (!address) {
        if (typeof showToast === 'function') showToast('Delivery address is required', 'warning');
        return;
    }
    if (!/^\d{12,}$/.test(utr)) {
        if (typeof showToast === 'function') showToast('UTR number must be at least 12 digits', 'warning');
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

    try {
        if (!pendingOrderId) {
            const createFd = new FormData();
            createFd.append('action', 'create_order');
            createFd.append('subtotal', CHECKOUT_SUBTOTAL);
            createFd.append('discount', activeDiscount);
            if (activeCouponCode) createFd.append('coupon_code', activeCouponCode);
            createFd.append('delivery_address', address);
            createFd.append('phone', phone);

            const createRes = await fetch(`${EPRO_BASE}/api/order_handler.php`, { method: 'POST', body: createFd });
            const createData = await createRes.json();
            if (!createData.success) {
                throw new Error(createData.message || 'Failed to create order');
            }
            pendingOrderId = createData.data.order_id;
        }

        const verifyFd = new FormData();
        verifyFd.append('action', 'verify_utr');
        verifyFd.append('order_id', pendingOrderId);
        verifyFd.append('utr_number', utr);

        const verifyRes = await fetch(`${EPRO_BASE}/api/order_handler.php`, { method: 'POST', body: verifyFd });
        const verifyData = await verifyRes.json();
        if (!verifyData.success) {
            throw new Error(verifyData.message || 'Failed to verify UTR');
        }

        sessionStorage.removeItem('cart_discount');
        sessionStorage.removeItem('applied_coupon');
        if (typeof showToast === 'function') showToast('Order placed! Opening invoice...', 'success');
        setTimeout(() => {
            window.location.href = `invoice.php?order_id=${pendingOrderId}`;
        }, 700);
    } catch (err) {
        if (typeof showToast === 'function') showToast(err.message || 'Checkout failed', 'error');
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-circle-check"></i> Verify UTR & Place Order';
    }
}

function openUpiApp(app) {
    const finalTotal = Math.max(0.01, CHECKOUT_SUBTOTAL - activeDiscount);
    const upiString = buildUpiUri(finalTotal);
    const isMobile = /Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);

    if (isMobile) {
        window.location.href = upiString;
    } else {
        if (typeof showToast === 'function') {
            showToast('UPI Apps are available on mobile phones. Please scan the QR code above to pay!', 'info');
        } else {
            alert('UPI Apps (GPay, PhonePe, Paytm) open only on mobile devices.\n\nPlease scan the QR code above to pay.');
        }

        const qrBox = document.getElementById('qrWrapperBox');
        if (qrBox) {
            qrBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
            qrBox.style.boxShadow = '0 0 35px #818cf8';
            setTimeout(() => {
                qrBox.style.boxShadow = '0 0 25px rgba(129, 140, 248, 0.25)';
            }, 2000);
        }
    }
}

function copyUpiId(upiId) {
    navigator.clipboard.writeText(upiId).then(() => {
        if (typeof showToast === 'function') {
            showToast('UPI ID copied: ' + upiId, 'success');
        } else {
            alert('UPI ID copied to clipboard: ' + upiId);
        }
    }).catch(err => {
        console.error('Copy failed: ', err);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    try {
        const storedDiscount = parseFloat(sessionStorage.getItem('cart_discount') || '0');
        const storedCouponRaw = sessionStorage.getItem('applied_coupon');
        if (storedDiscount > 0 && storedCouponRaw) {
            const storedCoupon = JSON.parse(storedCouponRaw);
            if (storedCoupon && storedCoupon.code) {
                setAppliedCouponState(storedCoupon.code, storedDiscount);
                return;
            }
        }
    } catch (e) {}
    refreshTotalsUI();
});
</script>
<?php include __DIR__ . '/../includes/left_sidebar.php'; ?>
</body>
</html>
