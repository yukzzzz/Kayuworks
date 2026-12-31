<?php
session_start();
require 'db_connect.php';
require_once '_helpers.php';

require_admin($conn);

$message = null;

// --- APPROVE & QUOTE ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'approve') {
    $order_id  = intval($_POST['order_id'] ?? 0);
    $set_price = max(0, floatval($_POST['set_price'] ?? 0));

    $stmt = $conn->prepare("UPDATE tbl_order SET status = 'Approved', total_amount = ? WHERE order_id = ? AND order_type = 'Custom'");
    if ($stmt) {
        $stmt->bind_param("di", $set_price, $order_id);
        if ($stmt->execute()) {
            $message = ['type' => 'success', 'text' => "Order #{$order_id} approved and quoted at RM " . number_format($set_price, 2) . "."];
        } else {
            $message = ['type' => 'error', 'text' => 'Approval failed.'];
        }
        $stmt->close();
    }
}

// --- REJECT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reject') {
    $order_id = intval($_POST['order_id'] ?? 0);

    $stmt = $conn->prepare("UPDATE tbl_order SET status = 'Rejected' WHERE order_id = ? AND order_type = 'Custom'");
    if ($stmt) {
        $stmt->bind_param("i", $order_id);
        if ($stmt->execute()) {
            $message = ['type' => 'error', 'text' => "Order #{$order_id} has been rejected."];
        } else {
            $message = ['type' => 'error', 'text' => 'Rejection failed.'];
        }
        $stmt->close();
    }
}

// --- Fetch custom quote requests from tbl_order ---
$custom_orders = [];
$res = $conn->query("SELECT o.order_id, u.full_name, o.total_amount, o.status, o.custom_notes, o.order_date
                     FROM tbl_order o
                     JOIN tbl_user u ON o.user_id = u.user_id
                     WHERE o.order_type = 'Custom'
                     ORDER BY o.order_date DESC");
if ($res) {
    while ($row = $res->fetch_assoc()) $custom_orders[] = $row;
}

$selected = null;
if (isset($_GET['view'])) {
    $vid = intval($_GET['view']);
    foreach ($custom_orders as $co) {
        if (intval($co['order_id']) === $vid) {
            $selected = $co;
            break;
        }
    }
}
if (!$selected && !empty($custom_orders)) {
    $selected = $custom_orders[0];
}

function parseCustomRequestNotes($notes): array {
    $parts = ['size' => '—', 'wood' => '—', 'engraving' => 'None'];
    if (empty($notes)) return $parts;
    if (preg_match('/Size:\s*([^|]+)/', $notes, $m)) $parts['size'] = trim($m[1]);
    if (preg_match('/Wood:\s*([^|]+)/', $notes, $m)) $parts['wood'] = trim($m[1]);
    if (preg_match("/Engraving:\s*'([^']*)'/", $notes, $m)) $parts['engraving'] = trim($m[1]) ?: 'None';
    return $parts;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks Admin — Custom Requests</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .req-layout {
            display: grid;
            grid-template-columns: 310px minmax(0, 1fr);
            gap: 22px;
            align-items: start;
        }
        .req-item {
            display: block;
            text-decoration: none;
            background: var(--surface);
            border: 1px solid var(--wood-border);
            border-left: 3px solid transparent;
            border-radius: var(--radius);
            padding: 14px 16px;
            margin-bottom: 10px;
            transition: var(--transition);
        }
        .req-item:hover {
            border-left-color: var(--walnut-500);
            box-shadow: var(--shadow-xs);
        }
        .req-item.selected {
            border-left-color: var(--gold);
            background: var(--surface-hover);
            border-color: rgba(197, 155, 95, 0.35);
        }
        @media (max-width: 900px) {
            .req-layout {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include '_nav_admin.php'; ?>

    <div class="app-container">
        <main class="main-content">
            <div class="content-inner">

                <div class="page-header page-header-row">
                    <div>
                        <div class="wood-ornament"></div>
                        <h2>Custom Quote Requests</h2>
                        <p>Review legacy custom order requests, set pricing, and approve or decline.</p>
                    </div>
                    <a href="admin_orders.php" class="btn-outline btn-sm">View Paid Custom Orders</a>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="msg-<?= e($message['type']); ?>">
                        <?= e($message['text']); ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($custom_orders)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        </div>
                        <h3>No custom quote requests</h3>
                        <p>Direct custom rehal purchases appear under Orders → Custom Rehal Orders.</p>
                        <a href="admin_orders.php" class="btn-primary btn-sm">Open Orders</a>
                    </div>
                <?php else: ?>
                    <div class="req-layout">
                        <div>
                            <div class="text-muted" style="font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; margin-bottom:10px;">
                                All Requests (<?= count($custom_orders); ?>)
                            </div>
                            <?php foreach ($custom_orders as $co):
                                $isSelected = $selected && intval($selected['order_id']) === intval($co['order_id']);
                                $badge = status_badge_class($co['status']);
                            ?>
                                <a href="admin_custom_requests.php?view=<?= intval($co['order_id']); ?>" class="req-item <?= $isSelected ? 'selected' : ''; ?>">
                                    <div style="font-weight:700; color:var(--text-primary); margin-bottom:4px;"><?= e($co['full_name']); ?></div>
                                    <div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
                                        <span class="text-muted" style="font-size:0.78rem;">#<?= str_pad($co['order_id'], 2, '0', STR_PAD_LEFT); ?></span>
                                        <span class="badge <?= $badge; ?>"><?= e($co['status']); ?></span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($selected):
                            $parts     = parseCustomRequestNotes($selected['custom_notes']);
                            $isPending = !in_array($selected['status'], ['Approved', 'Rejected'], true);
                        ?>
                        <div class="card">
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; padding-bottom:16px; margin-bottom:18px; border-bottom:1px solid var(--wood-border);">
                                <div>
                                    <h3 class="card-title">Request by <?= e($selected['full_name']); ?></h3>
                                    <p class="text-muted" style="font-size:0.84rem;">
                                        Order #<?= str_pad($selected['order_id'], 2, '0', STR_PAD_LEFT); ?> · <?= date('d M Y', strtotime($selected['order_date'])); ?>
                                    </p>
                                </div>
                                <span class="badge <?= status_badge_class($selected['status']); ?>"><?= e($selected['status']); ?></span>
                            </div>

                            <div class="table-wrapper" style="box-shadow:none; margin-bottom:20px;">
                                <table style="min-width:0;">
                                    <thead>
                                        <tr>
                                            <th>Size</th>
                                            <th>Material</th>
                                            <th>Engraving</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td style="font-weight:600;"><?= e($parts['size']); ?></td>
                                            <td style="font-weight:600;"><?= e($parts['wood']); ?></td>
                                            <td style="font-weight:600;"><?= e($parts['engraving']); ?></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <?php if ($isPending): ?>
                                <div style="padding-top:16px; border-top:1px solid var(--wood-border);">
                                    <label style="display:block; font-size:0.82rem; font-weight:700; color:var(--text-secondary); margin-bottom:10px;">Set Final Quote Price (RM)</label>
                                    <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                                        <form method="POST" action="admin_custom_requests.php?view=<?= intval($selected['order_id']); ?>" style="display:flex; gap:10px; flex:1; min-width:240px;">
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="order_id" value="<?= intval($selected['order_id']); ?>">
                                            <input type="number" name="set_price" placeholder="0.00" step="0.01" min="0" required style="flex:1;">
                                            <button type="submit" class="btn-primary">Approve &amp; Quote</button>
                                        </form>

                                        <form method="POST" action="admin_custom_requests.php?view=<?= intval($selected['order_id']); ?>" onsubmit="return confirm('Reject this custom request?');">
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="order_id" value="<?= intval($selected['order_id']); ?>">
                                            <button type="submit" class="btn-danger-outline">Reject</button>
                                        </form>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="msg-<?= $selected['status'] === 'Approved' ? 'success' : 'error'; ?>" style="margin-bottom:0;">
                                    <?php if ($selected['status'] === 'Approved'): ?>
                                        Approved and quoted at <strong>RM <?= number_format($selected['total_amount'], 2); ?></strong>.
                                    <?php else: ?>
                                        This custom request has been rejected.
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            </div>
        </main>
    </div>
</body>
</html>
