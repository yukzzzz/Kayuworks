<?php 
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

require 'db_connect.php';

$user_id = intval($_SESSION['user_id']);

// Validate session user
$user_check = $conn->query("SELECT user_id FROM tbl_user WHERE user_id = $user_id");
if (!$user_check || $user_check->num_rows === 0) {
    session_destroy();
    header("Location: index.php?error=session_expired");
    exit();
}

// Define our tab categories based on UI mapping
$orders = [
    'To Ship' => [], 
    'To Receive' => [], 
    'Completed' => [],
    'Cancelled' => []
];

$all_orders = [];
$message = [];

// HANDLE CANCELLATION REQUEST FROM USER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel_order') {
    $cancel_order_id = intval($_POST['order_id']);
    $cancel_order_type = $_POST['order_type'] === 'Custom' ? 'Custom' : 'Standard';

    if ($cancel_order_type === 'Custom') {
        $check = $conn->query("SELECT status FROM tbl_custom_order WHERE custom_order_id = $cancel_order_id AND user_id = $user_id");
    } else {
        $check = $conn->query("SELECT status FROM tbl_order WHERE order_id = $cancel_order_id AND user_id = $user_id");
    }

    if ($check && $check->num_rows > 0) {
        $current = $check->fetch_assoc()['status'];
        if (in_array($current, ['Processing', 'Paid'])) {
            if ($cancel_order_type === 'Custom') {
                $update_sql = "UPDATE tbl_custom_order SET status = 'Cancelled' WHERE custom_order_id = $cancel_order_id";
            } else {
                $update_sql = "UPDATE tbl_order SET status = 'Cancelled' WHERE order_id = $cancel_order_id";
            }

            if ($conn->query($update_sql) === TRUE) {
                $message = ['type' => 'success', 'text' => 'Your order has been cancelled successfully.'];
            } else {
                $message = ['type' => 'error', 'text' => 'Unable to cancel the order. Please try again.'];
            }
        } else {
            $message = ['type' => 'error', 'text' => 'Only orders that are still processing or paid can be cancelled.'];
        }
    } else {
        $message = ['type' => 'error', 'text' => 'Order not found or is not eligible to be cancelled.'];
    }
}

// 1. FETCH STANDARD ORDERS
$sql_standard = "
    SELECT o.order_id, o.order_date, o.order_type, o.total_amount, o.status, o.custom_notes,
           p.product_name, p.product_id, p.image_path
    FROM tbl_order o
    LEFT JOIN tbl_product p ON o.product_id = p.product_id
    WHERE o.user_id = $user_id
";
$res_standard = $conn->query($sql_standard);
if ($res_standard) {
    while ($row = $res_standard->fetch_assoc()) {
        $row['is_custom'] = false;
        $row['display_qty'] = parseQty($row['custom_notes']);
        $row['display_name'] = !empty($row['product_name']) ? $row['product_name'] : extractProductName($row['custom_notes']);
        $all_orders[] = $row;
    }
}

// 2. FETCH CUSTOM ORDERS
$sql_custom = "SELECT * FROM tbl_custom_order WHERE user_id = $user_id";
$res_custom = $conn->query($sql_custom);
if ($res_custom) {
    while ($row = $res_custom->fetch_assoc()) {
        // Map the custom table columns to match our standard array structure
        $mapped_row = [];
        $mapped_row['is_custom'] = true;
        
        // Handle ID and Date safely (depending on what you named them in your database)
        $mapped_row['order_id'] = $row['custom_order_id'] ?? $row['id'] ?? $row['order_id'] ?? 'N/A';
        $mapped_row['order_date'] = $row['order_date'] ?? $row['created_at'] ?? date('Y-m-d H:i:s');
        
        $mapped_row['order_type'] = 'Custom';
        $mapped_row['total_amount'] = $row['total_amount'];
        $mapped_row['status'] = $row['status'];
        
        $mapped_row['display_name'] = 'Custom Rehal (' . $row['size_label'] . ')';
        $mapped_row['display_qty'] = 1; // Custom orders are 1 per checkout
        $mapped_row['image_path'] = ''; // Empty so it uses the 🪵 emoji
        
        // Format the customization choices into the notes
        $engraving = !empty($row['engraving_text']) ? " | Engraved: '" . $row['engraving_text'] . "'" : "";
        $mapped_row['custom_notes'] = "Color: " . $row['color_label'] . " | Wood: " . $row['wood_label'] . $engraving;
        
        $all_orders[] = $mapped_row;
    }
}

// 3. SORT ALL ORDERS BY DATE (Newest first)
usort($all_orders, function($a, $b) {
    return strtotime($b['order_date']) - strtotime($a['order_date']);
});

// 4. MAP TO TABS
foreach ($all_orders as $row) {
    $db_status = $row['status'];
    
    // Map the Admin status to the User Tabs
    if ($db_status === 'Processing' || $db_status === 'Paid') {
        $orders['To Ship'][] = $row;
    } elseif ($db_status === 'Shipped') {
        $orders['To Receive'][] = $row;
    } elseif ($db_status === 'Delivered') {
        $orders['Completed'][] = $row;
    } elseif ($db_status === 'Cancelled') {
        $orders['Cancelled'][] = $row;
    } else {
        // Fallback for any unknown status
        $orders['To Ship'][] = $row; 
    }
}

// Map status categories to tab labels and icons
$tabs = [
    'To Ship'    => ['label' => 'To Ship',    'icon' => '📦', 'badge' => '📦 To Ship'],
    'To Receive' => ['label' => 'To Receive',  'icon' => '📬', 'badge' => '📬 To Receive'],
    'Completed'  => ['label' => 'Completed',   'icon' => '⭐', 'badge' => '⭐ Completed'],
    'Cancelled'  => ['label' => 'Cancelled',   'icon' => '❌', 'badge' => '❌ Cancelled'],
];

// Parse qty from custom_notes (e.g. "Qty: 2 x Classic Wardrobe")
function parseQty($notes) {
    if (empty($notes)) return 1;
    if (preg_match('/Qty:\s*(\d+)/i', $notes, $m)) return $m[1];
    return 1;
}

// Parse product name from custom_notes if product_id is missing
function extractProductName($notes) {
    if (empty($notes)) return 'Unknown Product';
    $parts = explode(' x ', $notes);
    if (count($parts) > 1) {
        return trim($parts[1]);
    }
    return 'Unknown Product';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks — My Orders</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="app-container">
        <div class="main-content">

            <div class="page-header">
                <div class="wood-ornament"></div>
                <h2>My Orders</h2>
                <p>Track and manage all your orders here.</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="msg-<?= $message['type']; ?>" style="max-width:860px; margin-bottom:20px;">
                    <?= $message['type'] === 'success' ? '✓ ' : '⚠ '; ?><?= htmlspecialchars($message['text']); ?>
                </div>
            <?php endif; ?>

            <div class="order-tabs">
                <?php foreach ($tabs as $tabKey => $info): 
                    $tabId = str_replace(' ', '-', strtolower($tabKey));
                ?>
                    <div class="tab <?= $tabKey === 'To Ship' ? 'active' : ''; ?>"
                         onclick="switchTab(this, 'tab-<?= $tabId; ?>')">
                        <?= $info['label']; ?>
                        <?php $count = count($orders[$tabKey]); ?>
                        <?php if ($count > 0): ?>
                            <span style="background:var(--gold);color:white;border-radius:10px;font-size:0.7rem;padding:1px 7px;margin-left:6px;font-weight:600;"><?= $count; ?></span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php foreach ($tabs as $tabKey => $info): 
                $tabId = str_replace(' ', '-', strtolower($tabKey));
            ?>
            <div id="tab-<?= $tabId; ?>" <?= $tabKey !== 'To Ship' ? 'style="display:none;"' : ''; ?>>
                <?php if (empty($orders[$tabKey])): ?>
                    <div style="padding:40px; text-align:center; color:var(--text-light);">
                        <div style="font-size:3rem; margin-bottom:12px;"><?= $info['icon']; ?></div>
                        <p>No orders in "<?= $info['label']; ?>" yet.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($orders[$tabKey] as $order): ?>
                    <div class="order-card">
                        <div class="order-details">
                            <div style="width:80px;height:80px;background:linear-gradient(135deg,var(--wood-pale),var(--wood-light));border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:2rem;flex-shrink:0;overflow:hidden;">
                                <?php if (!empty($order['image_path'])): ?>
                                    <img src="<?= htmlspecialchars($order['image_path']); ?>" alt="product" style="width:100%;height:100%;object-fit:cover;">
                                <?php else: ?>
                                    ✨
                                <?php endif; ?>
                            </div>
                            <div>
                                <strong style="font-size:0.98rem;color:var(--wood-deep);">
                                    <?= htmlspecialchars($order['display_name']); ?>
                                </strong>
                                <div style="color:var(--text-light);font-size:0.85rem;margin:4px 0;">
                                    Qty: <?= $order['display_qty']; ?>
                                    &nbsp;·&nbsp;
                                    <span style="<?= $order['is_custom'] ? 'color:#8b5a2b; font-weight:600;' : ''; ?>">
                                        <?= htmlspecialchars($order['order_type']); ?>
                                    </span>
                                    &nbsp;·&nbsp;
                                    <?= date('d M Y, h:i A', strtotime($order['order_date'])); ?>
                                </div>
                                <div style="font-family:'Playfair Display',serif;font-weight:700;color:var(--wood-med);">
                                    Order Total: RM <?= number_format($order['total_amount'], 2); ?>
                                </div>
                                <?php if (!empty($order['custom_notes'])): ?>
                                <div style="font-size:0.8rem;color:var(--text-light);margin-top:4px;">
                                    <?= htmlspecialchars($order['custom_notes']); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="order-actions">
                            <span class="status-badge"><?= $info['badge']; ?></span>
                            <br><br>
                            <div style="font-size:0.78rem;color:var(--text-light);margin-bottom:8px;">
                                <?php 
                                    // Give custom orders a "C-" prefix so users know which is which
                                    $prefix = $order['is_custom'] ? 'C-' : '#';
                                    echo 'Order ' . $prefix . str_pad($order['order_id'], 2, '0', STR_PAD_LEFT); 
                                ?>
                            </div>

                            <?php if (in_array($order['status'], ['Processing', 'Paid'])): ?>
                                <form method="POST" action="order.php" style="display:inline-block; margin-bottom:8px;">
                                    <input type="hidden" name="action" value="cancel_order">
                                    <input type="hidden" name="order_id" value="<?= htmlspecialchars($order['order_id']); ?>">
                                    <input type="hidden" name="order_type" value="<?= $order['is_custom'] ? 'Custom' : 'Standard'; ?>">
                                    <button type="submit" class="btn-outline" style="font-size:0.85rem;padding:7px 14px; color:var(--danger); border-color:var(--danger);" onclick="return confirm('Cancel this order?');">
                                        Cancel Order
                                    </button>
                                </form>
                            <?php endif; ?>

                            <a href="support.php" class="btn-outline" style="font-size:0.85rem;padding:7px 14px; text-decoration:none; display:inline-block; text-align:center; margin-left:8px;">Contact Seller</a>
                            
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>

        </div>
    </div>

    <script>
    function switchTab(el, tabId) {
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
        el.classList.add('active');
        document.querySelectorAll('[id^="tab-"]').forEach(t => t.style.display = 'none');
        document.getElementById(tabId).style.display = 'block';
    }
    </script>
</body>
</html>