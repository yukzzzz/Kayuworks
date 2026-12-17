<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: index.php"); exit();
}

$message = "";

// --- APPROVE & QUOTE: set price and update status ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'approve') {
    $order_id   = intval($_POST['order_id']);
    $set_price  = floatval($_POST['set_price']);
    $sql = "UPDATE tbl_order SET status = 'Approved', total_amount = $set_price WHERE order_id = $order_id AND order_type = 'Custom'";
    if ($conn->query($sql) === TRUE) {
        $message = ['type' => 'success', 'text' => "Order #$order_id approved and quoted at RM " . number_format($set_price,2) . "."];
    } else {
        $message = ['type' => 'error', 'text' => 'Approval failed: ' . $conn->error];
    }
}

// --- REJECT: update status to Rejected ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'reject') {
    $order_id = intval($_POST['order_id']);
    $sql = "UPDATE tbl_order SET status = 'Rejected' WHERE order_id = $order_id AND order_type = 'Custom'";
    if ($conn->query($sql) === TRUE) {
        $message = ['type' => 'error', 'text' => "Order #$order_id has been rejected."];
    } else {
        $message = ['type' => 'error', 'text' => 'Rejection failed: ' . $conn->error];
    }
}

// --- Fetch custom orders ---
$custom_orders = [];
$res = $conn->query("SELECT o.order_id, u.full_name, o.total_amount, o.status, o.custom_notes, o.order_date
                     FROM tbl_order o
                     JOIN tbl_user u ON o.user_id = u.user_id
                     WHERE o.order_type = 'Custom'
                     ORDER BY o.order_date DESC");
if ($res) {
    while ($row = $res->fetch_assoc()) $custom_orders[] = $row;
}

// --- Selected order for detail view ---
$selected = null;
if (isset($_GET['view'])) {
    $vid = intval($_GET['view']);
    foreach ($custom_orders as $co) {
        if ($co['order_id'] == $vid) { $selected = $co; break; }
    }
}
if (!$selected && !empty($custom_orders)) {
    $selected = $custom_orders[0]; // Default to first
}

// --- Parse custom_notes into parts ---
function parseNotes($notes) {
    $parts = ['size' => '—', 'wood' => '—', 'engraving' => '—'];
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
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .req-layout { display: flex; gap: 24px; align-items: flex-start; }
        .req-list { width: 300px; flex-shrink: 0; }
        .req-detail { flex: 1; }
        .req-item {
            background: white; border: 1px solid var(--wood-light); border-radius: 8px;
            padding: 14px 16px; margin-bottom: 10px; cursor: pointer; transition: var(--transition);
            border-left: 3px solid transparent;
        }
        .req-item:hover { border-left-color: var(--wood-accent); background: var(--wood-pale); }
        .req-item.selected { border-left-color: var(--gold); background: var(--wood-pale); }
        .req-item .req-name { font-weight: 600; color: var(--wood-deep); margin-bottom: 3px; }
        .req-item .req-sub { font-size: 0.8rem; color: var(--text-light); }
        .detail-table { width: 100%; border-collapse: collapse; margin: 14px 0; }
        .detail-table th { background: var(--wood-pale); padding: 10px 14px; text-align: left; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; color: var(--text-mid); border-bottom: 2px solid var(--wood-light); }
        .detail-table td { padding: 12px 14px; border-bottom: 1px solid var(--wood-pale); font-size: 0.92rem; }
    </style>
</head>
<body>
    <?php include '_nav_admin.php'; ?>

    <div class="app-container">
        <div class="main-content">

            <div class="page-header">
                <div class="wood-ornament"></div>
                <h2>Custom Requests</h2>
                <p>Review, price, and approve or reject customer custom orders.</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="msg-<?= $message['type']; ?>" style="max-width:900px; margin-bottom:20px;">
                    <?= $message['type']=='success' ? '✓ ' : '⚠ '; ?><?= htmlspecialchars($message['text']); ?>
                </div>
            <?php endif; ?>

            <?php if (empty($custom_orders)): ?>
                <div class="card" style="max-width:500px; text-align:center; padding:48px;">
                    <div style="font-size:3rem; margin-bottom:12px;">📋</div>
                    <p style="color:var(--text-light);">No custom requests yet.</p>
                </div>
            <?php else: ?>

            <div class="req-layout">

                <!-- Left: Request List -->
                <div class="req-list">
                    <p style="font-size:0.78rem; font-weight:600; text-transform:uppercase; letter-spacing:1px; color:var(--text-light); margin-bottom:12px;">All Requests</p>
                    <?php foreach ($custom_orders as $co):
                        $s = $co['status'];
                        $color = ($s=='Approved') ? '#155724' : ($s=='Rejected' ? '#721C24' : '#856404');
                        $bg    = ($s=='Approved') ? '#D4EDDA' : ($s=='Rejected' ? '#F8D7DA' : '#FFF3CD');
                        $isSelected = $selected && $selected['order_id'] == $co['order_id'];
                    ?>
                    <a href="admin_custom_requests.php?view=<?= $co['order_id']; ?>" style="text-decoration:none;">
                        <div class="req-item <?= $isSelected ? 'selected' : ''; ?>">
                            <div class="req-name">Request by <?= htmlspecialchars($co['full_name']); ?></div>
                            <div class="req-sub">
                                #<?= str_pad($co['order_id'],2,'0',STR_PAD_LEFT); ?> &nbsp;·&nbsp;
                                <span style="background:<?=$bg?>;color:<?=$color?>;padding:2px 8px;border-radius:10px;font-size:0.72rem;font-weight:600;"><?= $s; ?></span>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>

                <!-- Right: Detail Panel -->
                <?php if ($selected):
                    $parts = parseNotes($selected['custom_notes']);
                    $isPending = !in_array($selected['status'], ['Approved', 'Rejected']);
                ?>
                <div class="req-detail">
                    <div class="card">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:16px; padding-bottom:14px; border-bottom:1px solid var(--wood-pale);">
                            <div>
                                <h3 style="font-family:'Playfair Display',serif; color:var(--wood-deep); font-size:1.2rem; margin-bottom:4px;">
                                    Request by <?= htmlspecialchars($selected['full_name']); ?>
                                </h3>
                                <span style="font-size:0.82rem; color:var(--text-light);">Order #<?= str_pad($selected['order_id'],2,'0',STR_PAD_LEFT); ?> &nbsp;·&nbsp; <?= date('d M Y', strtotime($selected['created_at'])); ?></span>
                            </div>
                        </div>

                        <!-- Specs table -->
                        <table class="detail-table">
                            <thead>
                                <tr>
                                    <th>Detail</th>
                                    <th>Size</th>
                                    <th>Material</th>
                                    <th>Engraving</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>#<?= str_pad($selected['order_id'],2,'0',STR_PAD_LEFT); ?></strong></td>
                                    <td><?= htmlspecialchars($parts['size']); ?></td>
                                    <td><?= htmlspecialchars($parts['wood']); ?></td>
                                    <td><?= htmlspecialchars($parts['engraving']); ?></td>
                                </tr>
                            </tbody>
                        </table>

                        <?php if ($isPending): ?>
                        <!-- Set Price + Action Buttons -->
                        <div style="margin-top:20px; padding-top:20px; border-top:1px solid var(--wood-pale);">
                            <p style="font-weight:600; color:var(--text-mid); margin-bottom:12px;">Set Final Quote Price:</p>
                            <div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
                                <form method="POST" action="admin_custom_requests.php?view=<?= $selected['order_id']; ?>" style="display:flex; gap:10px; align-items:center; flex:1; min-width:250px;">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="order_id" value="<?= $selected['order_id']; ?>">
                                    <div style="position:relative; flex:1;">
                                        <span style="position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--wood-med); font-weight:600;">RM</span>
                                        <input type="number" name="set_price" placeholder="0.00" step="0.01" min="0" required
                                               style="padding-left:40px; margin:0; width:100%;">
                                    </div>
                                    <button type="submit" class="btn-primary" style="white-space:nowrap;">✓ Approve & Quote</button>
                                </form>

                                <form method="POST" action="admin_custom_requests.php?view=<?= $selected['order_id']; ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="order_id" value="<?= $selected['order_id']; ?>">
                                    <button type="submit" class="btn-outline" style="color:var(--danger); border-color:var(--danger); white-space:nowrap;" onclick="return confirm('Reject this custom request?')">✕ Reject</button>
                                </form>
                            </div>
                        </div>

                        <?php else: ?>
                        <!-- Already processed -->
                        <div style="margin-top:20px; padding:16px; background:var(--wood-pale); border-radius:8px; text-align:center;">
                            <?php if ($selected['status'] == 'Approved'): ?>
                                <div style="color:#155724; font-weight:600; margin-bottom:4px;">✓ Approved — Quoted at RM <?= number_format($selected['total_amount'],2); ?></div>
                                <div style="font-size:0.85rem; color:var(--text-light);">This request has been approved and the customer has been quoted.</div>
                            <?php else: ?>
                                <div style="color:#721C24; font-weight:600; margin-bottom:4px;">✕ Request Rejected</div>
                                <div style="font-size:0.85rem; color:var(--text-light);">This custom request has been declined.</div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

            </div>
            <?php endif; ?>

        </div>
    </div>
</body>
</html>
