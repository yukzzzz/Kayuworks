<?php
session_start();
require 'db_connect.php';
require_once '_helpers.php';

$user_id = require_login($conn);

$orders = [
    'To Ship'    => [],
    'To Receive' => [],
    'Completed'  => [],
    'Cancelled'  => [],
];

$all_orders = [];
$message    = null;

// --- HANDLE CANCELLATION REQUEST ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_order') {
    $cancel_order_id   = intval($_POST['order_id'] ?? 0);
    $cancel_order_type = ($_POST['order_type'] ?? '') === 'Custom' ? 'Custom' : 'Standard';

    if ($cancel_order_type === 'Custom') {
        $stmt = $conn->prepare("SELECT status FROM tbl_custom_order WHERE custom_order_id = ? AND user_id = ? LIMIT 1");
    } else {
        $stmt = $conn->prepare("SELECT status FROM tbl_order WHERE order_id = ? AND user_id = ? LIMIT 1");
    }

    if ($stmt) {
        $stmt->bind_param("ii", $cancel_order_id, $user_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if ($row) {
            if (in_array($row['status'], ['Processing', 'Paid'], true)) {
                if ($cancel_order_type === 'Custom') {
                    $u_stmt = $conn->prepare("UPDATE tbl_custom_order SET status = 'Cancelled' WHERE custom_order_id = ? AND user_id = ?");
                } else {
                    $u_stmt = $conn->prepare("UPDATE tbl_order SET status = 'Cancelled' WHERE order_id = ? AND user_id = ?");
                }
                if ($u_stmt) {
                    $u_stmt->bind_param("ii", $cancel_order_id, $user_id);
                    if ($u_stmt->execute()) {
                        $message = ['type' => 'success', 'text' => 'Your order has been cancelled.'];
                    } else {
                        $message = ['type' => 'error', 'text' => 'Unable to cancel this order. Please try again.'];
                    }
                    $u_stmt->close();
                }
            } else {
                $message = ['type' => 'error', 'text' => 'Only orders in Processing or Paid status can be cancelled.'];
            }
        } else {
            $message = ['type' => 'error', 'text' => 'Order not found or not eligible for cancellation.'];
        }
    }
}

function parseQty($notes): int {
    if (empty($notes)) return 1;
    if (preg_match('/Qty:\s*(\d+)/i', $notes, $m)) return max(1, intval($m[1]));
    return 1;
}

function extractProductName($notes): string {
    if (empty($notes)) return 'Handcrafted Item';
    $parts = explode(' x ', $notes, 2);
    return count($parts) > 1 ? trim($parts[1]) : trim($notes);
}

// 1. FETCH STANDARD ORDERS
$stmt_std = $conn->prepare("
    SELECT o.order_id, o.order_date, o.order_type, o.total_amount, o.status, o.custom_notes,
           p.product_name, p.product_id, p.image_path
    FROM tbl_order o
    LEFT JOIN tbl_product p ON o.product_id = p.product_id
    WHERE o.user_id = ?
");
if ($stmt_std) {
    $stmt_std->bind_param("i", $user_id);
    $stmt_std->execute();
    $res_std = $stmt_std->get_result();
    while ($row = $res_std->fetch_assoc()) {
        $row['is_custom']    = false;
        $row['display_qty']  = parseQty($row['custom_notes']);
        $row['display_name'] = !empty($row['product_name']) ? $row['product_name'] : extractProductName($row['custom_notes']);
        $row['thumb_src']    = render_product_image_src($row['image_path']);
        $all_orders[] = $row;
    }
    $stmt_std->close();
}

// 2. FETCH CUSTOM ORDERS
$stmt_cust = $conn->prepare("SELECT * FROM tbl_custom_order WHERE user_id = ?");
if ($stmt_cust) {
    $stmt_cust->bind_param("i", $user_id);
    $stmt_cust->execute();
    $res_cust = $stmt_cust->get_result();
    while ($row = $res_cust->fetch_assoc()) {
        $color = $row['color_label'] ?? 'White';
        $wood  = $row['wood_label'] ?? 'Rubber Wood';
        $size  = $row['size_label'] ?? 'Standard';
        $engr  = !empty($row['engraving_text']) ? " · Engraved: '{$row['engraving_text']}'" : "";

        $all_orders[] = [
            'is_custom'    => true,
            'order_id'     => $row['custom_order_id'] ?? $row['id'] ?? $row['order_id'] ?? 0,
            'order_date'   => $row['order_date'] ?? $row['created_at'] ?? date('Y-m-d H:i:s'),
            'order_type'   => 'Custom',
            'total_amount' => floatval($row['total_amount'] ?? 0),
            'status'       => $row['status'] ?? 'Processing',
            'display_name' => "Custom Rehal ({$size})",
            'display_qty'  => 1,
            'thumb_src'    => 'get_image.php?preview=' . urlencode($color . ' ' . $wood),
            'custom_notes' => "Color: {$color} · Wood: {$wood}{$engr}",
        ];
    }
    $stmt_cust->close();
}

// 3. Sort newest first
usort($all_orders, function ($a, $b) {
    return strtotime($b['order_date']) - strtotime($a['order_date']);
});

// 4. Bucket into tabs
foreach ($all_orders as $row) {
    $s = $row['status'];
    if ($s === 'Shipped') {
        $orders['To Receive'][] = $row;
    } elseif ($s === 'Delivered' || $s === 'Completed') {
        $orders['Completed'][] = $row;
    } elseif ($s === 'Cancelled' || $s === 'Rejected') {
        $orders['Cancelled'][] = $row;
    } else {
        $orders['To Ship'][] = $row;
    }
}

$tabs = [
    'To Ship'    => ['label' => 'To Ship',    'badge' => 'To Ship'],
    'To Receive' => ['label' => 'To Receive', 'badge' => 'In Transit'],
    'Completed'  => ['label' => 'Completed',  'badge' => 'Completed'],
    'Cancelled'  => ['label' => 'Cancelled',  'badge' => 'Cancelled'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks — My Orders</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="app-container">
        <main class="main-content">
            <div class="content-inner">

                <div class="page-header page-header-row">
                    <div>
                        <div class="wood-ornament"></div>
                        <h2>My Orders</h2>
                        <p>Track preparation, delivery status, and order details.</p>
                    </div>
                    <a href="product_detail.php" class="btn-outline btn-sm">Shop More Pieces</a>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="msg-<?= e($message['type']); ?>">
                        <?= e($message['text']); ?>
                    </div>
                <?php endif; ?>

                <div class="pill-tabs" style="margin-bottom: 24px;" role="tablist">
                    <?php foreach ($tabs as $tabKey => $info):
                        $tabId = str_replace(' ', '-', strtolower($tabKey));
                        $count = count($orders[$tabKey]);
                    ?>
                        <button type="button"
                                class="pill-tab <?= $tabKey === 'To Ship' ? 'active' : ''; ?>"
                                onclick="switchOrderTab(this, 'tab-<?= $tabId; ?>')">
                            <?= e($info['label']); ?>
                            <?php if ($count > 0): ?>
                                <span class="tab-count"><?= $count; ?></span>
                            <?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <?php foreach ($tabs as $tabKey => $info):
                    $tabId = str_replace(' ', '-', strtolower($tabKey));
                ?>
                <div id="tab-<?= $tabId; ?>" class="order-tab-pane" <?= $tabKey !== 'To Ship' ? 'style="display:none;"' : ''; ?>>
                    <?php if (empty($orders[$tabKey])): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                            </div>
                            <h3>No orders in <?= e($info['label']); ?></h3>
                            <p>Orders with this status will appear here automatically.</p>
                            <a href="product_detail.php" class="btn-primary btn-sm">Browse Catalog</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($orders[$tabKey] as $order):
                            $badge_cls = status_badge_class($order['status']);
                            $prefix    = $order['is_custom'] ? 'C-' : '#';
                        ?>
                        <div class="order-card">
                            <div class="order-details">
                                <div class="order-thumb">
                                    <?php if (!empty($order['thumb_src'])): ?>
                                        <img src="<?= e($order['thumb_src']); ?>" alt="<?= e($order['display_name']); ?>" loading="lazy">
                                    <?php else: ?>
                                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" opacity="0.55"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/></svg>
                                    <?php endif; ?>
                                </div>
                                <div style="min-width: 0;">
                                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                        <strong style="font-size:1rem; color:var(--text-primary);"><?= e($order['display_name']); ?></strong>
                                        <span class="badge <?= $order['is_custom'] ? 'badge-gold' : 'badge-neutral'; ?> badge-no-dot"><?= e($order['order_type']); ?></span>
                                    </div>
                                    <div class="order-meta">
                                        <span>Order <?= $prefix . str_pad($order['order_id'], 2, '0', STR_PAD_LEFT); ?></span>
                                        <span>•</span>
                                        <span>Qty: <?= intval($order['display_qty']); ?></span>
                                        <span>•</span>
                                        <span><?= date('d M Y, h:i A', strtotime($order['order_date'])); ?></span>
                                    </div>
                                    <div class="order-price">RM <?= number_format($order['total_amount'], 2); ?></div>
                                    <?php if (!empty($order['custom_notes'])): ?>
                                        <div class="text-muted" style="font-size:0.8rem; margin-top:4px;"><?= e($order['custom_notes']); ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="order-actions">
                                <span class="badge <?= $badge_cls; ?>"><?= e($order['status']); ?></span>
                                <div class="order-btn-row">
                                    <?php if (in_array($order['status'], ['Processing', 'Paid'], true)): ?>
                                        <form method="POST" action="order.php" onsubmit="return confirm('Are you sure you want to cancel this order?');">
                                            <input type="hidden" name="action" value="cancel_order">
                                            <input type="hidden" name="order_id" value="<?= e($order['order_id']); ?>">
                                            <input type="hidden" name="order_type" value="<?= $order['is_custom'] ? 'Custom' : 'Standard'; ?>">
                                            <button type="submit" class="btn-danger-outline btn-sm">Cancel Order</button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="support.php" class="btn-outline btn-sm">Contact Seller</a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>

            </div>
        </main>
    </div>

    <script>
    function switchOrderTab(btn, tabId) {
        document.querySelectorAll('.pill-tab').forEach(t => t.classList.remove('active'));
        btn.classList.add('active');
        document.querySelectorAll('.order-tab-pane').forEach(p => p.style.display = 'none');
        document.getElementById(tabId).style.display = 'block';
    }
    </script>
</body>
</html>
