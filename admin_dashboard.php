<?php
session_start();
require 'db_connect.php';

// Security: Admin only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: index.php");
    exit();
}

// --- Fetch stats from database ---
// Total Sales
$total_sales = 0;
$res = $conn->query("SELECT SUM(total_amount) as total FROM tbl_order WHERE status != 'Cancelled'");
if ($res && $row = $res->fetch_assoc()) {
    $total_sales = $row['total'] ?? 0;
}

// Pending Orders
$pending_orders = 0;
$res = $conn->query("SELECT COUNT(*) as cnt FROM tbl_order WHERE status = 'Processing'");
if ($res && $row = $res->fetch_assoc()) {
    $pending_orders = $row['cnt'];
}

// New Messages (unread)
$new_messages = 0;
$res = $conn->query("SELECT COUNT(*) as cnt FROM tbl_chat WHERE receiver_id = {$_SESSION['user_id']}");
if ($res && $row = $res->fetch_assoc()) {
    $new_messages = $row['cnt'];
}

// Recent orders for report table
$recent_orders = [];
$res = $conn->query("SELECT o.order_id, u.full_name, o.order_type, o.total_amount, o.status, o.order_date 
                     FROM tbl_order o 
                     JOIN tbl_user u ON o.user_id = u.user_id 
                     ORDER BY o.order_date  DESC LIMIT 10");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $recent_orders[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks Admin — Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include '_nav_admin.php'; ?>

    <div class="app-container">
        <div class="main-content">

            <div class="page-header">
                <div class="wood-ornament"></div>
                <h2>Shop Overview</h2>
                <p>Welcome back, <?= htmlspecialchars($_SESSION['full_name']); ?>. Here's your business at a glance.</p>
            </div>

            <!-- Stats Row -->
            <div class="card-grid" style="margin-bottom: 30px;">
                <div class="stat-card">
                    <div style="font-size:1.8rem; margin-bottom:6px;">💰</div>
                    <h3>RM <?= number_format($total_sales, 2); ?></h3>
                    <p>Total Sales</p>
                </div>
                <div class="stat-card">
                    <div style="font-size:1.8rem; margin-bottom:6px;">⏳</div>
                    <h3><?= $pending_orders; ?></h3>
                    <p>Pending Orders</p>
                </div>
                <div class="stat-card">
                    <div style="font-size:1.8rem; margin-bottom:6px;">💬</div>
                    <h3><?= $new_messages; ?></h3>
                    <p>New Messages</p>
                </div>
            </div>

            <!-- Report Table -->
            <div class="page-header" style="margin-bottom:16px;">
                <h2 style="font-size:1.3rem;">Recent Orders Report</h2>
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
                            <tr><td colspan="6" style="text-align:center; color:var(--text-light); padding:30px;">No orders yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recent_orders as $o): ?>
                            <tr>
                                <td><strong>#<?= $o['order_id']; ?></strong></td>
                                <td><?= htmlspecialchars($o['full_name']); ?></td>
                                <td><?= htmlspecialchars($o['order_type']); ?></td>
                                <td style="font-family:'Playfair Display',serif; font-weight:700; color:var(--wood-med);">RM <?= number_format($o['total_amount'], 2); ?></td>
                                <td>
                                    <?php
                                        $s = $o['status'];
                                        $color = $s=='Delivered'||$s=='Completed' ? '#155724' : ($s=='Processing'||$s=='Paid' ? '#856404' : '#0C5460');
                                        $bg    = $s=='Delivered'||$s=='Completed' ? '#D4EDDA' : ($s=='Processing'||$s=='Paid' ? '#FFF3CD' : '#D1ECF1');
                                    ?>
                                    <span style="background:<?=$bg?>;color:<?=$color?>;padding:4px 10px;border-radius:20px;font-size:0.75rem;font-weight:600;"><?= htmlspecialchars($s); ?></span>
                                </td>
                                <td style="color:var(--text-light); font-size:0.85rem;"><?= date('d M Y', strtotime($o['order_date'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</body>
</html>
