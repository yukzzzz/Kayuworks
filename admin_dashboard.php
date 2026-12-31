<?php
session_start();
require 'db_connect.php';
require_once '_helpers.php';

$admin_id = require_admin($conn);

// --- 1. Total Sales (Standard + Custom, excluding Cancelled / Rejected) ---
$total_sales = 0.00;
$res = $conn->query("SELECT
    COALESCE((SELECT SUM(total_amount) FROM tbl_order WHERE status NOT IN ('Cancelled', 'Rejected')), 0) +
    COALESCE((SELECT SUM(total_amount) FROM tbl_custom_order WHERE status NOT IN ('Cancelled', 'Rejected')), 0)
    AS total");
if ($res && $row = $res->fetch_assoc()) {
    $total_sales = floatval($row['total']);
}

// --- 2. Pending Orders (Standard + Custom in Processing / Paid) ---
$pending_orders = 0;
$res = $conn->query("SELECT
    (SELECT COUNT(*) FROM tbl_order WHERE status IN ('Processing', 'Paid')) +
    (SELECT COUNT(*) FROM tbl_custom_order WHERE status IN ('Processing', 'Paid'))
    AS cnt");
if ($res && $row = $res->fetch_assoc()) {
    $pending_orders = intval($row['cnt']);
}

// --- 3. Total Messages Received by Admin ---
$new_messages = 0;
$stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM tbl_chat WHERE receiver_id = ?");
if ($stmt) {
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $row = $res->fetch_assoc()) {
        $new_messages = intval($row['cnt']);
    }
    $stmt->close();
}

// --- 4. Total Customers & Low Stock Count ---
$total_customers = 0;
$res = $conn->query("SELECT COUNT(*) AS cnt FROM tbl_user WHERE role = 'Customer'");
if ($res && $row = $res->fetch_assoc()) {
    $total_customers = intval($row['cnt']);
}

$low_stock_count = 0;
$res = $conn->query("SELECT COUNT(*) AS cnt FROM tbl_product WHERE stock_quantity < 5");
if ($res && $row = $res->fetch_assoc()) {
    $low_stock_count = intval($row['cnt']);
}

// --- 5. Recent Orders (Standard + Custom merged & sorted newest first) ---
$recent_orders = [];

$res_std = $conn->query("SELECT o.order_id, u.full_name, o.order_type, o.total_amount, o.status, o.order_date
                         FROM tbl_order o
                         JOIN tbl_user u ON o.user_id = u.user_id
                         ORDER BY o.order_date DESC
                         LIMIT 12");
if ($res_std) {
    while ($row = $res_std->fetch_assoc()) {
        $row['is_custom'] = ($row['order_type'] === 'Custom');
        $recent_orders[] = $row;
    }
}

$res_cust = $conn->query("SELECT c.*, u.full_name
                          FROM tbl_custom_order c
                          JOIN tbl_user u ON c.user_id = u.user_id
                          LIMIT 12");
if ($res_cust) {
    while ($row = $res_cust->fetch_assoc()) {
        $recent_orders[] = [
            'order_id'     => $row['custom_order_id'] ?? $row['id'] ?? 0,
            'full_name'    => $row['full_name'] ?? 'Customer',
            'order_type'   => 'Custom',
            'total_amount' => floatval($row['total_amount'] ?? 0),
            'status'       => $row['status'] ?? 'Processing',
            'order_date'   => $row['order_date'] ?? $row['created_at'] ?? date('Y-m-d H:i:s'),
            'is_custom'    => true,
        ];
    }
}

usort($recent_orders, function ($a, $b) {
    return strtotime($b['order_date']) - strtotime($a['order_date']);
});
$recent_orders = array_slice($recent_orders, 0, 12);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks Admin — Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include '_nav_admin.php'; ?>

    <div class="app-container">
        <main class="main-content">
            <div class="content-inner">

                <div class="page-header page-header-row">
                    <div>
                        <div class="wood-ornament"></div>
                        <h2>Shop Overview</h2>
                        <p>Welcome back, <?= e($_SESSION['full_name']); ?>. Combined performance across standard and custom orders.</p>
                    </div>
                    <div style="display:flex; gap:10px; flex-wrap:wrap;">
                        <a href="admin_orders.php" class="btn-outline btn-sm">Manage Orders</a>
                        <a href="admin_inventory.php" class="btn-primary btn-sm">Manage Inventory</a>
                    </div>
                </div>

                <!-- KPI Row -->
                <section class="card-grid" style="margin-bottom: 28px;">
                    <div class="stat-card">
                        <div class="stat-card-top">
                            <span class="stat-label">Total Sales</span>
                            <div class="stat-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                            </div>
                        </div>
                        <div class="stat-value">RM <?= number_format($total_sales, 2); ?></div>
                        <span class="text-muted" style="font-size:0.78rem;">Standard &amp; custom revenue</span>
                    </div>

                    <div class="stat-card">
                        <div class="stat-card-top">
                            <span class="stat-label">Pending Orders</span>
                            <div class="stat-icon espresso">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            </div>
                        </div>
                        <div class="stat-value"><?= $pending_orders; ?></div>
                        <a href="admin_orders.php" class="stat-link">Process orders →</a>
                    </div>

                    <div class="stat-card">
                        <div class="stat-card-top">
                            <span class="stat-label">Messages</span>
                            <div class="stat-icon info">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            </div>
                        </div>
                        <div class="stat-value"><?= $new_messages; ?></div>
                        <a href="admin_support.php" class="stat-link">Open support chat →</a>
                    </div>

                    <div class="stat-card">
                        <div class="stat-card-top">
                            <span class="stat-label">Customers / Low Stock</span>
                            <div class="stat-icon <?= $low_stock_count > 0 ? 'danger' : 'success'; ?>">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/></svg>
                            </div>
                        </div>
                        <div class="stat-value"><?= $total_customers; ?></div>
                        <a href="admin_inventory.php" class="stat-link">
                            <?= $low_stock_count > 0 ? "{$low_stock_count} item(s) low stock →" : "All stock healthy →"; ?>
                        </a>
                    </div>
                </section>

                <!-- Recent Orders Report -->
                <div class="table-toolbar">
                    <div>
                        <h3 class="card-title" style="font-size:1.3rem;">Recent Orders Report</h3>
                        <p class="text-muted" style="font-size:0.84rem;">Latest 12 orders across both standard catalog and custom rehal.</p>
                    </div>
                    <a href="admin_orders.php" class="btn-outline btn-sm">View All Orders</a>
                </div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_orders)): ?>
                                <tr><td colspan="6" class="table-empty">No orders have been placed yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($recent_orders as $o):
                                    $prefix = $o['is_custom'] ? 'C-' : '#';
                                    $badge  = status_badge_class($o['status']);
                                ?>
                                <tr>
                                    <td><strong style="color:var(--accent-text);"><?= $prefix . str_pad($o['order_id'], 2, '0', STR_PAD_LEFT); ?></strong></td>
                                    <td style="font-weight:500;"><?= e($o['full_name']); ?></td>
                                    <td>
                                        <span class="badge <?= $o['is_custom'] ? 'badge-gold' : 'badge-neutral'; ?> badge-no-dot">
                                            <?= e($o['order_type']); ?>
                                        </span>
                                    </td>
                                    <td class="font-display tabular-nums" style="font-weight:700; color:var(--text-primary);">RM <?= number_format($o['total_amount'], 2); ?></td>
                                    <td><span class="badge <?= $badge; ?>"><?= e($o['status']); ?></span></td>
                                    <td class="text-muted" style="font-size:0.83rem;"><?= date('d M Y', strtotime($o['order_date'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </main>
    </div>
</body>
</html>
