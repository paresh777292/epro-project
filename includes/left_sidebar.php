<?php
/**
 * Amazon-Style Glassy Left Side Panel
 * Provides account greeting, profile settings, order management, wishlist,
 * recommended picks, dynamic categories, and quick navigation.
 */

require_once __DIR__ . '/helpers.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$sb_base = epro_base_url();
$sb_user_id = $_SESSION['user_id'] ?? null;
$sb_user_name = trim((string)($_SESSION['user_name'] ?? ''));
$sb_initial = $sb_user_name !== '' ? strtoupper(substr($sb_user_name, 0, 1)) : '';
$sb_ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

$sb_categories = [];
$sb_recommended = [];
$sb_orders_count = 0;
$sb_wishlist_count = 0;

if (isset($conn) && $conn) {
    $cat_q = @mysqli_query($conn, "SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category ASC");
    if ($cat_q) {
        while ($crow = mysqli_fetch_assoc($cat_q)) {
            $sb_categories[] = $crow['category'];
        }
    }

    $rec_q = @mysqli_query($conn, "SELECT id, name, price, image FROM products ORDER BY is_special DESC, id DESC LIMIT 3");
    if ($rec_q) {
        while ($rrow = mysqli_fetch_assoc($rec_q)) {
            $sb_recommended[] = $rrow;
        }
    }

    if ($sb_user_id) {
        $ord_stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM orders WHERE user_id = ?");
        if ($ord_stmt) {
            $uid_int = intval($sb_user_id);
            $ord_stmt->bind_param("i", $uid_int);
            $ord_stmt->execute();
            $ord_res = $ord_stmt->get_result()->fetch_assoc();
            $sb_orders_count = intval($ord_res['cnt'] ?? 0);
            $ord_stmt->close();
        }
    }

    $wl_stmt = $conn->prepare(
        "SELECT COUNT(*) AS cnt FROM product_reactions
         WHERE reaction_type = 'wishlist' AND (user_id = ? OR (user_id IS NULL AND user_ip = ?))"
    );
    if ($wl_stmt) {
        $wl_stmt->bind_param("is", $sb_user_id, $sb_ip);
        $wl_stmt->execute();
        $wl_res = $wl_stmt->get_result()->fetch_assoc();
        $sb_wishlist_count = intval($wl_res['cnt'] ?? 0);
        $wl_stmt->close();
    }
}
?>

<!-- Left Panel Overlay & Drawer -->
<div id="eproLeftSidebarOverlay" class="epro-left-overlay"></div>
<aside id="eproLeftSidebar" class="epro-left-sidebar" aria-label="Store Menu">
    <div class="epro-left-header">
        <a href="<?php echo htmlspecialchars($sb_user_id ? $sb_base . '/user/profile.php' : $sb_base . '/user/login.php'); ?>" class="epro-left-user">
            <span class="epro-left-avatar">
                <?php if ($sb_initial !== ''): ?>
                    <?php echo htmlspecialchars($sb_initial); ?>
                <?php else: ?>
                    <i class="fa-solid fa-user"></i>
                <?php endif; ?>
            </span>
            <span class="epro-left-greeting">
                <small><?php echo $sb_user_id ? 'Welcome back' : 'Guest Account'; ?></small>
                <strong>Hello, <?php echo $sb_user_name !== '' ? htmlspecialchars($sb_user_name) : 'Sign in'; ?></strong>
            </span>
        </a>
        <button type="button" id="eproLeftSidebarClose" class="epro-left-close" aria-label="Close menu">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <div class="epro-left-body">
        <!-- Section 1: Account, Profile Settings & Order Management -->
        <div class="epro-left-section">
            <div class="epro-left-section-title">Your Account & Orders</div>
            <a href="<?php echo htmlspecialchars($sb_base); ?>/user/profile.php" class="epro-left-link">
                <span class="epro-left-link-inner"><i class="fa-solid fa-user-gear"></i> Profile Settings</span>
                <i class="fa-solid fa-chevron-right epro-left-arrow"></i>
            </a>
            <a href="<?php echo htmlspecialchars($sb_base); ?>/user/my_orders.php" class="epro-left-link">
                <span class="epro-left-link-inner"><i class="fa-solid fa-boxes-packing"></i> Manage Orders</span>
                <?php if ($sb_orders_count > 0): ?>
                    <span class="epro-left-pill"><?php echo $sb_orders_count; ?></span>
                <?php else: ?>
                    <i class="fa-solid fa-chevron-right epro-left-arrow"></i>
                <?php endif; ?>
            </a>
            <a href="<?php echo htmlspecialchars($sb_base); ?>/user/wishlist.php" class="epro-left-link">
                <span class="epro-left-link-inner"><i class="fa-solid fa-heart"></i> Your Wishlist</span>
                <?php if ($sb_wishlist_count > 0): ?>
                    <span class="epro-left-pill"><?php echo $sb_wishlist_count; ?></span>
                <?php else: ?>
                    <i class="fa-solid fa-chevron-right epro-left-arrow"></i>
                <?php endif; ?>
            </a>
            <a href="<?php echo htmlspecialchars($sb_base); ?>/user/cart.php" class="epro-left-link" onclick="return LeftSidebarManager.openCart(event);">
                <span class="epro-left-link-inner"><i class="fa-solid fa-cart-shopping"></i> Shopping Cart</span>
                <i class="fa-solid fa-chevron-right epro-left-arrow"></i>
            </a>
        </div>

        <!-- Section 2: Likely Picks / Recommended For You -->
        <?php if (!empty($sb_recommended)): ?>
        <div class="epro-left-section">
            <div class="epro-left-section-title">Recommended For You</div>
            <div class="epro-left-recs">
                <?php foreach ($sb_recommended as $rec): ?>
                    <a href="<?php echo htmlspecialchars($sb_base); ?>/user/product_detail.php?id=<?php echo intval($rec['id']); ?>" class="epro-left-rec-item">
                        <img src="<?php echo htmlspecialchars(epro_resolve_image($rec['image'] ?? '', 'url')); ?>"
                             alt="<?php echo htmlspecialchars($rec['name']); ?>"
                             onerror="this.onerror=null; this.src='https://placehold.co/60x60/1e293b/38bdf8?text=Item';">
                        <div class="epro-left-rec-meta">
                            <span class="epro-left-rec-name"><?php echo htmlspecialchars($rec['name']); ?></span>
                            <span class="epro-left-rec-price">₹<?php echo number_format((float)$rec['price'], 2); ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Section 3: Shop By Category (Amazon-style) -->
        <div class="epro-left-section">
            <div class="epro-left-section-title">Shop By Category</div>
            <a href="<?php echo htmlspecialchars($sb_base); ?>/user/products.php?category=all" class="epro-left-link">
                <span class="epro-left-link-inner"><i class="fa-solid fa-border-all"></i> All Products</span>
                <i class="fa-solid fa-chevron-right epro-left-arrow"></i>
            </a>
            <?php foreach ($sb_categories as $cat): ?>
                <a href="<?php echo htmlspecialchars($sb_base); ?>/user/products.php?category=<?php echo urlencode($cat); ?>" class="epro-left-link">
                    <span class="epro-left-link-inner"><i class="fa-solid fa-tag"></i> <?php echo htmlspecialchars($cat); ?></span>
                    <i class="fa-solid fa-chevron-right epro-left-arrow"></i>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Section 4: Curated Collections -->
        <div class="epro-left-section">
            <div class="epro-left-section-title">Curated Collections</div>
            <a href="<?php echo htmlspecialchars($sb_base); ?>/user/product1.php" class="epro-left-link">
                <span class="epro-left-link-inner"><i class="fa-solid fa-sparkles"></i> Exclusive Lifestyle</span>
                <i class="fa-solid fa-chevron-right epro-left-arrow"></i>
            </a>
            <a href="<?php echo htmlspecialchars($sb_base); ?>/user/product2.php" class="epro-left-link">
                <span class="epro-left-link-inner"><i class="fa-solid fa-fire"></i> Best Sellers Footwear</span>
                <i class="fa-solid fa-chevron-right epro-left-arrow"></i>
            </a>
            <a href="<?php echo htmlspecialchars($sb_base); ?>/user/product3.php" class="epro-left-link">
                <span class="epro-left-link-inner"><i class="fa-solid fa-headphones"></i> Tech & Audio Gear</span>
                <i class="fa-solid fa-chevron-right epro-left-arrow"></i>
            </a>
            <a href="<?php echo htmlspecialchars($sb_base); ?>/user/product4.php" class="epro-left-link">
                <span class="epro-left-link-inner"><i class="fa-solid fa-shirt"></i> Top Rated Apparel</span>
                <i class="fa-solid fa-chevron-right epro-left-arrow"></i>
            </a>
        </div>

        <!-- Section 5: Help, Admin & Auth -->
        <div class="epro-left-section">
            <div class="epro-left-section-title">Help & Settings</div>
            <a href="<?php echo htmlspecialchars($sb_base); ?>/user/feedback.php" class="epro-left-link">
                <span class="epro-left-link-inner"><i class="fa-solid fa-comment-dots"></i> Customer Feedback</span>
                <i class="fa-solid fa-chevron-right epro-left-arrow"></i>
            </a>
            <a href="<?php echo htmlspecialchars($sb_base); ?>/admin/<?php echo isset($_SESSION['admin']) ? 'dashboard.php' : 'admin_login.php'; ?>" class="epro-left-link">
                <span class="epro-left-link-inner"><i class="fa-solid fa-shield-halved"></i> Admin Dashboard</span>
                <i class="fa-solid fa-chevron-right epro-left-arrow"></i>
            </a>
            <?php if ($sb_user_id): ?>
                <a href="<?php echo htmlspecialchars($sb_base); ?>/logout.php" class="epro-left-link epro-left-danger">
                    <span class="epro-left-link-inner"><i class="fa-solid fa-power-off"></i> Sign Out</span>
                    <i class="fa-solid fa-chevron-right epro-left-arrow"></i>
                </a>
            <?php else: ?>
                <a href="<?php echo htmlspecialchars($sb_base); ?>/user/login.php" class="epro-left-link">
                    <span class="epro-left-link-inner"><i class="fa-solid fa-right-to-bracket"></i> Sign In</span>
                    <i class="fa-solid fa-chevron-right epro-left-arrow"></i>
                </a>
                <a href="<?php echo htmlspecialchars($sb_base); ?>/user/signup.php" class="epro-left-link">
                    <span class="epro-left-link-inner"><i class="fa-solid fa-user-plus"></i> Create Account</span>
                    <i class="fa-solid fa-chevron-right epro-left-arrow"></i>
                </a>
            <?php endif; ?>
        </div>
    </div>
</aside>

<style>
.epro-nav-brand-group {
    display: flex;
    align-items: center;
    gap: 12px;
}

.epro-menu-trigger {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 13px;
    border-radius: 10px;
    background: rgba(129, 140, 248, 0.12);
    border: 1px solid rgba(129, 140, 248, 0.32);
    color: #e0f2fe;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    backdrop-filter: blur(8px);
}

.epro-menu-trigger:hover {
    background: rgba(129, 140, 248, 0.25);
    border-color: #818cf8;
    color: #ffffff;
    transform: translateY(-1px);
}

.epro-left-overlay {
    position: fixed;
    inset: 0;
    background: rgba(2, 6, 23, 0.65);
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
    z-index: 9997;
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.28s ease, visibility 0.28s ease;
}

.epro-left-overlay.active {
    opacity: 1;
    visibility: visible;
}

.epro-left-sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 340px;
    max-width: 88vw;
    height: 100vh;
    background: linear-gradient(160deg, rgba(12, 12, 16, 0.96) 0%, rgba(24, 24, 27, 0.94) 100%);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-right: 1px solid rgba(129, 140, 248, 0.25);
    box-shadow: 12px 0 40px rgba(0, 0, 0, 0.55);
    z-index: 9999;
    transform: translateX(-100%);
    transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
    display: flex;
    flex-direction: column;
    color: #f8fafc;
}

.epro-left-sidebar.active {
    transform: translateX(0);
}

.epro-left-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 18px;
    background: linear-gradient(135deg, rgba(129, 140, 248, 0.18), rgba(99, 102, 241, 0.16));
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.epro-left-user {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: #f8fafc;
    min-width: 0;
}

.epro-left-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, #818cf8, #6366f1);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 16px;
    flex-shrink: 0;
    border: 1.5px solid rgba(255, 255, 255, 0.3);
}

.epro-left-greeting {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.epro-left-greeting small {
    font-size: 11px;
    color: #94a3b8;
}

.epro-left-greeting strong {
    font-size: 15px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.epro-left-close {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    border: 1px solid rgba(255, 255, 255, 0.12);
    background: rgba(12, 12, 16, 0.5);
    color: #cbd5e1;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}

.epro-left-close:hover {
    color: #ffffff;
    border-color: #818cf8;
    background: rgba(129, 140, 248, 0.2);
}

.epro-left-body {
    flex: 1;
    overflow-y: auto;
    padding: 12px 0 24px 0;
}

.epro-left-section {
    padding: 10px 14px 14px 14px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.epro-left-section:last-child {
    border-bottom: none;
}

.epro-left-section-title {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.9px;
    color: #818cf8;
    padding: 4px 10px 8px 10px;
}

.epro-left-link {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 10px;
    border-radius: 10px;
    color: #e2e8f0;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: background 0.18s ease, color 0.18s ease;
}

.epro-left-link:hover {
    background: rgba(129, 140, 248, 0.14);
    color: #ffffff;
}

.epro-left-link-inner {
    display: flex;
    align-items: center;
    gap: 11px;
}

.epro-left-link-inner i {
    width: 18px;
    text-align: center;
    color: #818cf8;
}

.epro-left-arrow {
    font-size: 11px;
    color: #64748b;
}

.epro-left-pill {
    background: rgba(129, 140, 248, 0.2);
    border: 1px solid rgba(129, 140, 248, 0.35);
    color: #818cf8;
    font-size: 11px;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 999px;
}

.epro-left-danger,
.epro-left-danger .epro-left-link-inner i {
    color: #fb7185;
}

.epro-left-recs {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 2px 6px;
}

.epro-left-rec-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px;
    border-radius: 10px;
    background: rgba(12, 12, 16, 0.65);
    border: 1px solid rgba(255, 255, 255, 0.07);
    text-decoration: none;
    color: #f8fafc;
    transition: border-color 0.2s ease, transform 0.2s ease;
}

.epro-left-rec-item:hover {
    border-color: rgba(129, 140, 248, 0.45);
    transform: translateX(3px);
}

.epro-left-rec-item img {
    width: 42px;
    height: 42px;
    border-radius: 8px;
    object-fit: cover;
    background: #09090b;
    flex-shrink: 0;
}

.epro-left-rec-meta {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.epro-left-rec-name {
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.epro-left-rec-price {
    font-size: 12px;
    font-weight: 700;
    color: #34d399;
}
</style>

<script>
const LeftSidebarManager = {
    sidebar: null,
    overlay: null,
    isOpen: false,

    init() {
        this.sidebar = document.getElementById('eproLeftSidebar');
        this.overlay = document.getElementById('eproLeftSidebarOverlay');
        const closeBtn = document.getElementById('eproLeftSidebarClose');

        if (closeBtn) closeBtn.addEventListener('click', () => this.close());
        if (this.overlay) this.overlay.addEventListener('click', () => this.close());

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isOpen) {
                this.close();
            }
        });
    },

    open() {
        if (!this.sidebar) this.init();
        this.isOpen = true;
        if (this.sidebar) this.sidebar.classList.add('active');
        if (this.overlay) this.overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    },

    close() {
        this.isOpen = false;
        if (this.sidebar) this.sidebar.classList.remove('active');
        if (this.overlay) this.overlay.classList.remove('active');
        document.body.style.overflow = '';
    },

    openCart(e) {
        if (typeof CartDrawerManager !== 'undefined' && CartDrawerManager.open) {
            if (e) e.preventDefault();
            this.close();
            CartDrawerManager.open();
            return false;
        }
        return true;
    }
};

document.addEventListener('DOMContentLoaded', () => LeftSidebarManager.init());
</script>
