<?php
// _nav.php — Shared frosted topbar + dark espresso sidebar for customer pages.
require_once '_helpers.php';

$current_page  = basename($_SERVER['PHP_SELF']);
$nav_user_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'Customer';
$nav_initials  = get_user_initials($nav_user_name);
$nav_cart_qty  = 0;

if (isset($conn) && $conn instanceof mysqli && isset($_SESSION['user_id'])) {
    $nav_cart_qty = get_cart_count($conn, intval($_SESSION['user_id']));
}
?>
<!-- ===== TOPBAR ===== -->
<header class="topbar">
    <div class="topbar-left">
        <button type="button" class="mobile-menu-btn" onclick="toggleSidebar()" aria-label="Toggle menu">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <a href="dashboard.php" class="brand">
            <span class="brand-mark">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
            </span>
            KAYUWORKS
        </a>
    </div>

    <div class="header-right">
        <a href="cart.php" class="topbar-icon-btn" title="Shopping Cart" aria-label="Shopping Cart">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
            <?php if ($nav_cart_qty > 0): ?>
                <span class="topbar-cart-badge"><?= $nav_cart_qty > 99 ? '99+' : $nav_cart_qty; ?></span>
            <?php endif; ?>
        </a>

        <a href="profile.php" class="header-user" title="My Profile">
            <div class="user-avatar"><?= e($nav_initials); ?></div>
            <span class="user-name"><?= e($nav_user_name); ?></span>
        </a>

        <a href="index.php?logout=1" class="btn-logout" title="Logout">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            <span>Logout</span>
        </a>
    </div>
</header>

<div class="sidebar-overlay" onclick="closeSidebar()"></div>

<!-- ===== SIDEBAR ===== -->
<aside class="sidebar">
    <div class="sidebar-section-title">Main Menu</div>

    <a href="dashboard.php" class="nav-item <?= $current_page === 'dashboard.php' ? 'active' : ''; ?>">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
        </span>
        Dashboard
    </a>

    <hr class="sidebar-divider">
    <div class="sidebar-section-title">Shop &amp; Craft</div>

    <a href="product_detail.php" class="nav-item <?= $current_page === 'product_detail.php' ? 'active' : ''; ?>">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
        </span>
        Product Catalog
    </a>

    <a href="custom_order.php" class="nav-item <?= $current_page === 'custom_order.php' ? 'active' : ''; ?>">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19l7-7 3 3-7 7-3-3z"/><path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"/><path d="M2 2l7.586 7.586"/><circle cx="11" cy="11" r="2"/></svg>
        </span>
        Custom Rehal
    </a>

    <a href="cart.php" class="nav-item <?= in_array($current_page, ['cart.php', 'checkout.php', 'payment.php'], true) ? 'active' : ''; ?>">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
        </span>
        Shopping Cart
        <?php if ($nav_cart_qty > 0): ?>
            <span class="nav-badge"><?= $nav_cart_qty > 99 ? '99+' : $nav_cart_qty; ?></span>
        <?php endif; ?>
    </a>

    <a href="support.php" class="nav-item <?= $current_page === 'support.php' ? 'active' : ''; ?>">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        </span>
        Messages
    </a>

    <hr class="sidebar-divider">
    <div class="sidebar-section-title">Account</div>

    <a href="order.php" class="nav-item <?= $current_page === 'order.php' ? 'active' : ''; ?>">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
        </span>
        My Orders
    </a>

    <a href="profile.php" class="nav-item <?= $current_page === 'profile.php' ? 'active' : ''; ?>">
        <span class="nav-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        </span>
        My Profile
    </a>

    <div class="sidebar-footer">
        <strong>KayuWorks Atelier</strong>
        Handcrafted in Kuala Lumpur
    </div>
</aside>
<script src="script.js" defer></script>
