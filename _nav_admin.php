<?php
// _nav_admin.php — Shared header + sidebar for all admin pages.
// Requires session_start() to already be called, and admin role check done.
$current_page = basename($_SERVER['PHP_SELF']);
$user_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'Admin';
$user_initials = '';
foreach (explode(' ', $user_name) as $word) {
    $user_initials .= strtoupper(substr($word, 0, 1));
}
$user_initials = substr($user_initials, 0, 2);
?>
<!-- ===== HEADER ===== -->
<header>
    <link rel="stylesheet" href="style.css">
    <a href="admin_dashboard.php" class="brand">KAYUWORKS</a>
    <div class="header-right">
        <div class="header-user" style="cursor:default;">
            <div class="user-avatar" style="background: linear-gradient(135deg, #5D4037, #3E2723);">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="white"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
            </div>
            <span class="user-name"><?= htmlspecialchars($user_name); ?></span>
            <span style="font-size:0.75rem; color:var(--gold); background:rgba(201,169,110,0.15); padding:2px 8px; border-radius:10px; font-weight:600;">ADMIN</span>
        </div>
        <a href="index.php?logout=1" class="btn-logout">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16,17 21,12 16,7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            Logout
        </a>
    </div>
</header>

<!-- ===== SIDEBAR ===== -->
<div class="sidebar">
    <div class="sidebar-section-title">Admin Panel</div>

    <a href="admin_dashboard.php" class="nav-item <?= $current_page == 'admin_dashboard.php' ? 'active' : ''; ?>">
        <span class="nav-icon">⊞</span> Dashboard
    </a>

    <hr class="sidebar-divider">
    <div class="sidebar-section-title">Management</div>

    <a href="admin_inventory.php" class="nav-item <?= $current_page == 'admin_inventory.php' ? 'active' : ''; ?>">
        <span class="nav-icon">📦</span> Inventory
    </a>

    <a href="admin_orders.php" class="nav-item <?= $current_page == 'admin_orders.php' ? 'active' : ''; ?>">
        <span class="nav-icon">🛒</span> Orders
    </a>

    <a href="admin_support.php" class="nav-item <?= $current_page == 'admin_support.php' ? 'active' : ''; ?>">
        <span class="nav-icon">💬</span> Support
    </a>

    <a href="admin_users.php" class="nav-item <?= $current_page == 'admin_users.php' ? 'active' : ''; ?>">
        <span class="nav-icon">👥</span> Users
    </a>
</div>