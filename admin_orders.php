<?php
session_start();
require 'db_connect.php';
require_once '_helpers.php';

require_admin($conn);

// ==========================================
// 1. AJAX HANDLER: Fetch Order & Customer Details
// ==========================================
if (isset($_GET['action']) && $_GET['action'] === 'get_details') {
    $order_id   = intval($_GET['order_id'] ?? 0);
    $order_type = ($_GET['order_type'] ?? '') === 'Custom' ? 'Custom' : 'Standard';

    if ($order_type !== 'Custom') {
        $stmt = $conn->prepare("SELECT o.*, u.full_name, u.email, u.phone_num, u.address
                                FROM tbl_order o
                                JOIN tbl_user u ON o.user_id = u.user_id
                                WHERE o.order_id = ? LIMIT 1");
    } else {
        $stmt = $conn->prepare("SELECT c.*, u.full_name, u.email, u.phone_num, u.address
                                FROM tbl_custom_order c
                                JOIN tbl_user u ON c.user_id = u.user_id
                                WHERE c.custom_order_id = ? LIMIT 1");
    }

    if (!$stmt) {
        echo "<p class='text-danger'>Could not prepare order details query.</p>";
        exit();
    }

    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$row) {
        echo "<p class='text-muted'>Order details not found.</p>";
        exit();
    }

    $html  = "<div style='background:var(--bg-subtle); border:1px solid var(--wood-border); border-radius:10px; padding:14px 16px; margin-bottom:16px;'>";
    $html .= "<div style='font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:var(--text-muted); margin-bottom:8px;'>Customer &amp; Delivery</div>";
    $html .= "<div style='font-weight:700; color:var(--text-primary); margin-bottom:4px;'>" . e($row['full_name']) . "</div>";
    $html .= "<div style='font-size:0.84rem; color:var(--text-secondary);'>Email: " . e($row['email'] ?? '-') . "</div>";
    $html .= "<div style='font-size:0.84rem; color:var(--text-secondary);'>Phone: " . e($row['phone_num'] ?? '-') . "</div>";
    $html .= "<div style='font-size:0.84rem; color:var(--text-secondary); margin-top:4px;'>Address: " . e($row['address'] ?? 'Not provided') . "</div>";
    $html .= "</div>";

    if ($order_type !== 'Custom') {
        $notes = !empty($row['custom_notes']) ? nl2br(e($row['custom_notes'])) : 'No item notes recorded.';
        $html .= "<div style='font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:var(--text-muted); margin-bottom:8px;'>Order Items</div>";
        $html .= "<div style='padding:14px 16px; border:1px solid var(--wood-border); border-radius:10px; background:var(--surface); line-height:1.6;'>{$notes}</div>";
    } else {
        $spec_keys = ['size_label', 'color_label', 'wood_label', 'variation_label', 'engraving_text'];
        $html .= "<div style='font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:var(--text-muted); margin-bottom:8px;'>Custom Rehal Specifications</div>";
        $html .= "<div style='border:1px solid var(--wood-border); border-radius:10px; overflow:hidden;'>";
        $html .= "<table style='min-width:0; width:100%;'>";
        $has_specs = false;
        foreach ($spec_keys as $key) {
            if (!isset($row[$key]) || trim((string)$row[$key]) === '') continue;
            $has_specs = true;
            $label = ucwords(str_replace(['_label', '_text', '_'], ['', '', ' '], $key));
            $html .= "<tr><th style='width:42%; padding:10px 14px;'>" . e($label) . "</th><td style='padding:10px 14px; font-weight:600;'>" . e($row[$key]) . "</td></tr>";
        }
        if (!$has_specs) {
            $html .= "<tr><td class='text-muted' style='padding:12px;'>No specifications saved.</td></tr>";
        }
        $html .= "</table></div>";
    }

    echo $html;
    exit();
}

$message = null;

// ==========================================
// 2. UPDATE ORDER STATUS
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    $order_id   = intval($_POST['order_id'] ?? 0);
    $order_type = ($_POST['order_type'] ?? '') === 'Custom' ? 'Custom' : 'Standard';
    $new_status = $_POST['new_status'] ?? '';
    $allowed    = ['Processing', 'Paid', 'Shipped', 'Delivered', 'Cancelled'];

    if (in_array($new_status, $allowed, true)) {
        if ($order_type === 'Custom') {
            $stmt = $conn->prepare("UPDATE tbl_custom_order SET status = ? WHERE custom_order_id = ?");
        } else {
            $stmt = $conn->prepare("UPDATE tbl_order SET status = ? WHERE order_id = ?");
        }
        if ($stmt) {
            $stmt->bind_param("si", $new_status, $order_id);
            if ($stmt->execute()) {
                $prefix = $order_type === 'Custom' ? 'C-' : '#';
                $message = ['type' => 'success', 'text' => "Order {$prefix}{$order_id} status updated to \"{$new_status}\"."];
            } else {
                $message = ['type' => 'error', 'text' => 'Failed to update order status.'];
            }
            $stmt->close();
        }
    }
}

// ==========================================
// 3. FETCH ORDERS
// ==========================================
$normal_orders = [];
$custom_orders = [];

$res_normal = $conn->query("SELECT o.order_id, u.full_name, 'Standard' AS order_type, o.total_amount, o.status, o.order_date
                            FROM tbl_order o
                            JOIN tbl_user u ON o.user_id = u.user_id
                            ORDER BY o.order_date DESC");
if ($res_normal) {
    while ($row = $res_normal->fetch_assoc()) $normal_orders[] = $row;
}

$res_custom = $conn->query("SELECT c.*, u.full_name
                            FROM tbl_custom_order c
                            JOIN tbl_user u ON c.user_id = u.user_id");
if ($res_custom) {
    while ($row = $res_custom->fetch_assoc()) {
        $custom_orders[] = [
            'order_id'     => $row['custom_order_id'] ?? $row['id'] ?? 0,
            'full_name'    => $row['full_name'] ?? 'Customer',
            'order_type'   => 'Custom',
            'total_amount' => floatval($row['total_amount'] ?? 0),
            'status'       => $row['status'] ?? 'Processing',
            'order_date'   => $row['order_date'] ?? $row['created_at'] ?? date('Y-m-d H:i:s'),
        ];
    }
    usort($custom_orders, function ($a, $b) {
        return strtotime($b['order_date']) - strtotime($a['order_date']);
    });
}

function renderOrderRow(array $o): void {
    $badge    = status_badge_class($o['status']);
    $prefix   = $o['order_type'] === 'Custom' ? 'C-' : '#';
    $id       = intval($o['order_id']);
    $name     = e($o['full_name']);
    $type     = e($o['order_type']);
    $status   = e($o['status']);
    $amount   = number_format(floatval($o['total_amount']), 2);
    $date_str = date('d M Y', strtotime($o['order_date']));
    ?>
    <tr>
        <td><strong style="color:var(--accent-text);"><?= $prefix . str_pad($id, 2, '0', STR_PAD_LEFT); ?></strong></td>
        <td style="font-weight:500;"><?= $name; ?></td>
        <td class="font-display tabular-nums" style="font-weight:700; color:var(--text-primary);">RM <?= $amount; ?></td>
        <td><span class="badge <?= $badge; ?>"><?= $status; ?></span></td>
        <td class="text-muted" style="font-size:0.83rem;"><?= $date_str; ?></td>
        <td style="text-align:right; white-space:nowrap;">
            <button type="button"
                    class="btn-primary btn-sm"
                    style="margin-right:6px;"
                    data-id="<?= $id; ?>"
                    data-type="<?= $type; ?>"
                    data-name="<?= $name; ?>"
                    onclick="openDetailsModal(this)">Details</button>
            <button type="button"
                    class="btn-outline btn-sm"
                    data-id="<?= $id; ?>"
                    data-type="<?= $type; ?>"
                    data-name="<?= $name; ?>"
                    data-status="<?= $status; ?>"
                    onclick="openUpdateModal(this)">Status</button>
        </td>
    </tr>
    <?php
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks Admin — Orders</title>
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

                <div class="page-header">
                    <div class="wood-ornament"></div>
                    <h2>Manage Orders</h2>
                    <p>Inspect customer shipping details, custom engraving specs, and update fulfillment status.</p>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="msg-<?= e($message['type']); ?>">
                        <?= e($message['text']); ?>
                    </div>
                <?php endif; ?>

                <div class="pill-tabs" style="margin-bottom: 20px;" role="tablist">
                    <button type="button" class="pill-tab active" onclick="switchOrderAdminTab(this, 'normal')">
                        Standard Orders <span class="tab-count"><?= count($normal_orders); ?></span>
                    </button>
                    <button type="button" class="pill-tab" onclick="switchOrderAdminTab(this, 'custom')">
                        Custom Rehal Orders <span class="tab-count"><?= count($custom_orders); ?></span>
                    </button>
                </div>

                <div id="tab-normal" class="table-wrapper admin-order-tab">
                    <table>
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($normal_orders)): ?>
                                <tr><td colspan="6" class="table-empty">No standard orders found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($normal_orders as $o) renderOrderRow($o); ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div id="tab-custom" class="table-wrapper admin-order-tab" style="display:none;">
                    <table>
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($custom_orders)): ?>
                                <tr><td colspan="6" class="table-empty">No custom rehal orders found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($custom_orders as $o) renderOrderRow($o); ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </main>
    </div>

    <!-- Update Status Modal -->
    <div class="modal-overlay" id="update-modal" onclick="if(event.target===this)closeModal('update-modal')">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Update Order Status</h3>
                <button type="button" class="modal-close" onclick="closeModal('update-modal')" aria-label="Close">×</button>
            </div>
            <p id="modal-order-info" class="text-muted" style="font-size:0.88rem; margin-bottom:18px;"></p>
            <form method="POST" action="admin_orders.php">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="order_id" id="modal-order-id">
                <input type="hidden" name="order_type" id="modal-order-type">
                <div class="form-group">
                    <label>New Status</label>
                    <select name="new_status" id="modal-status-select">
                        <option value="Processing">Processing</option>
                        <option value="Paid">Paid</option>
                        <option value="Shipped">Shipped</option>
                        <option value="Delivered">Delivered</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>
                <div style="display:flex; gap:10px; margin-top:20px;">
                    <button type="submit" class="btn-primary" style="flex:1;">Save Status</button>
                    <button type="button" class="btn-outline" style="flex:1;" onclick="closeModal('update-modal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Order Details Modal -->
    <div class="modal-overlay" id="details-modal" onclick="if(event.target===this)closeModal('details-modal')">
        <div class="modal-box" style="max-width:540px;">
            <div class="modal-header">
                <h3 id="details-modal-title">Order Details</h3>
                <button type="button" class="modal-close" onclick="closeModal('details-modal')" aria-label="Close">×</button>
            </div>
            <div id="details-content">
                <p class="text-muted" style="text-align:center; padding:20px;">Loading details...</p>
            </div>
            <div style="margin-top:22px; text-align:right;">
                <button type="button" class="btn-outline" onclick="closeModal('details-modal')">Close</button>
            </div>
        </div>
    </div>

    <script>
    function switchOrderAdminTab(btn, tabKey) {
        document.querySelectorAll('.pill-tab').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        document.querySelectorAll('.admin-order-tab').forEach(t => t.style.display = 'none');
        document.getElementById('tab-' + tabKey).style.display = 'block';
    }

    function openUpdateModal(btn) {
        const id     = btn.getAttribute('data-id');
        const type   = btn.getAttribute('data-type');
        const name   = btn.getAttribute('data-name');
        const status = btn.getAttribute('data-status');
        const prefix = type === 'Custom' ? 'C-' : '#';

        document.getElementById('modal-order-id').value = id;
        document.getElementById('modal-order-type').value = type;
        document.getElementById('modal-order-info').innerText = 'Order ' + prefix + String(id).padStart(2, '0') + ' (' + type + ') — ' + name;
        document.getElementById('modal-status-select').value = status;
        openModal('update-modal');
    }

    function openDetailsModal(btn) {
        const id     = btn.getAttribute('data-id');
        const type   = btn.getAttribute('data-type');
        const prefix = type === 'Custom' ? 'C-' : '#';

        document.getElementById('details-modal-title').innerText = 'Order ' + prefix + String(id).padStart(2, '0') + ' (' + type + ')';
        const content = document.getElementById('details-content');
        content.innerHTML = '<p class="text-muted" style="text-align:center; padding:20px;">Loading details...</p>';
        openModal('details-modal');

        fetch('admin_orders.php?action=get_details&order_id=' + encodeURIComponent(id) + '&order_type=' + encodeURIComponent(type))
            .then(response => response.text())
            .then(html => { content.innerHTML = html; })
            .catch(() => { content.innerHTML = '<div class="msg-error">Failed to load order details.</div>'; });
    }
    </script>
</body>
</html>
