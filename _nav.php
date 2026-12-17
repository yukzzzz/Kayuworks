<?php
// _nav.php — Shared header + sidebar. Include at top of each authenticated page.
// Requires session_start() to already be called.
$current_page = basename($_SERVER['PHP_SELF']);
$user_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'Customer';
$user_initials = '';
foreach (explode(' ', $user_name) as $word) {
    $user_initials .= strtoupper(substr($word, 0, 1));
}
$user_initials = substr($user_initials, 0, 2);
?>
<!-- ===== HEADER ===== -->
<header>
    <a href="dashboard.php" class="brand">KAYUWORKS</a>
    <div class="header-right">
        <a href="profile.php" class="header-user" title="Edit Profile">
            <div class="user-avatar"><?= $user_initials; ?></div>
            <span class="user-name"><?= htmlspecialchars($user_name); ?></span>
        </a>
        <a href="index.php?logout=1" class="btn-logout">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16,17 21,12 16,7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            Logout
        </a>
    </div>
</header>

<!-- ===== SIDEBAR ===== -->
<div class="sidebar">
    <div class="sidebar-section-title">Main Menu</div>

    <a href="dashboard.php" class="nav-item <?= $current_page == 'dashboard.php' ? 'active' : ''; ?>">
        <span class="nav-icon">⊞</span> Dashboard
    </a>

    <hr class="sidebar-divider">
    <div class="sidebar-section-title">Shop</div>

    <a href="product_detail.php" class="nav-item <?= $current_page == 'product_detail.php' ? 'active' : ''; ?>">
        <span class="nav-icon">🪵</span> Product Catalog
    </a>

    <a href="custom_order.php" class="nav-item <?= $current_page == 'custom_order.php' ? 'active' : ''; ?>">
        <span class="nav-icon">✏</span> Custom Rehal
    </a>

    <a href="cart.php" class="nav-item <?= $current_page == 'cart.php' ? 'active' : ''; ?>">
        <span class="nav-icon">🛒</span> Shopping Cart
    </a>

    <a href="support.php" class="nav-item <?= $current_page == 'support.php' ? 'active' : ''; ?>">
        <span class="nav-icon">💬</span> Messages
    </a>

    <hr class="sidebar-divider">
    <div class="sidebar-section-title">Account</div>

    <a href="order.php" class="nav-item <?= $current_page == 'order.php' ? 'active' : ''; ?>">
        <span class="nav-icon">📦</span> My Orders
    </a>

    <a href="profile.php" class="nav-item <?= $current_page == 'profile.php' ? 'active' : ''; ?>">
        <span class="nav-icon">👤</span> My Profile
    </a>
</div>
