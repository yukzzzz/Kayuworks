<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: index.php"); exit();
}

// ==========================================
// 1. AJAX HANDLER: Fetch Order Details
// ==========================================
if (isset($_GET['action']) && $_GET['action'] == 'get_details') {
    $order_id = intval($_GET['order_id']);
    $order_type = $_GET['order_type'];
    $html = "";

    if ($order_type !== 'Custom') {
        // --- NORMAL ORDER DETAILS ---
        // Your DB stores cart items text in the 'custom_notes' column
        $sql = "SELECT custom_notes FROM tbl_order WHERE order_id = $order_id";
        $res = $conn->query($sql);
        
        if ($res && $res->num_rows > 0) {
            $row = $res->fetch_assoc();
            $notes = nl2br(htmlspecialchars($row['custom_notes']));
            $html = "<div style='padding:15px; background:#f9f9f9; border-radius:8px; line-height:1.6;'>$notes</div>";
        } else {
            $html = "<p>No items found for this order.</p>";
        }
    } else {
        // --- CUSTOM REHAL DETAILS ---
        // Fetch specific labels from tbl_custom_order
        $sql = "SELECT size_label, wood_label, variation_label, color_label, engraving_text 
                FROM tbl_custom_order WHERE custom_order_id = $order_id";
        $res = $conn->query($sql);
        
        if ($res && $res->num_rows > 0) {
            $custom = $res->fetch_assoc();
            $html .= "<table style='width:100%; text-align:left; border-collapse: collapse;'>";
            foreach ($custom as $key => $value) {
                if(empty($value)) continue; // Skip empty options
                $label = ucwords(str_replace('_', ' ', $key)); 
                $html .= "<tr style='border-bottom:1px solid #eee;'>";
                $html .= "<th style='padding:10px 0; color:var(--text-light); width:40%;'>$label</th>";
                $html .= "<td style='padding:10px 0; font-weight:600;'>" . htmlspecialchars($value) . "</td>";
                $html .= "</tr>";
            }
            $html .= "</table>";
        } else {
            $html = "<p>Custom details not found.</p>";
        }
    }
    
    echo $html;
    exit(); 
}

$message = "";

// ==========================================
// 2. UPDATE ORDER STATUS
// ==========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_status') {
    $order_id   = intval($_POST['order_id']);
    $order_type = $_POST['order_type']; 
    $new_status = $_POST['new_status'];
    $allowed    = ['Processing', 'Paid', 'Shipped', 'Delivered', 'Cancelled'];
    
    if (in_array($new_status, $allowed)) {
        // Update the correct table based on the order type
        if ($order_type === 'Custom') {
            $sql = "UPDATE tbl_custom_order SET status = '$new_status' WHERE custom_order_id = $order_id";
        } else {
            $sql = "UPDATE tbl_order SET status = '$new_status' WHERE order_id = $order_id";
        }
        
        if ($conn->query($sql) === TRUE) {
            $message = ['type' => 'success', 'text' => "Order #$order_id status updated to '$new_status'."];
        } else {
            $message = ['type' => 'error', 'text' => 'Update failed: ' . $conn->error];
        }
    }
}

// ==========================================
// 3. FETCH ORDERS (Normal vs Custom)
// ==========================================
$normal_orders = [];
$custom_orders = [];

// Fetch Normal Orders
$res_normal = $conn->query("SELECT o.order_id, u.full_name, 'Standard' as order_type, o.total_amount, o.status, o.order_date
                            FROM tbl_order o
                            JOIN tbl_user u ON o.user_id = u.user_id
                            ORDER BY o.order_date DESC");
if ($res_normal) {
    while ($row = $res_normal->fetch_assoc()) $normal_orders[] = $row;
}

// Fetch Custom Orders
$res_custom = $conn->query("SELECT c.custom_order_id as order_id, u.full_name, 'Custom' as order_type, c.total_amount, c.status, c.created_at as order_date
                            FROM tbl_custom_order c
                            JOIN tbl_user u ON c.user_id = u.user_id
                            ORDER BY c.created_at DESC");
if ($res_custom) {
    while ($row = $res_custom->fetch_assoc()) $custom_orders[] = $row;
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
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:2000; align-items:center; justify-content:center; }
        .modal-overlay.open { display:flex; }
        .modal-box { background:white; border-radius:12px; padding:36px; width:100%; max-width:480px; box-shadow:0 20px 60px rgba(0,0,0,0.3); max-height: 80vh; overflow-y: auto; }
        .modal-box h3 { font-family:'Playfair Display',serif; color:var(--wood-deep); margin-bottom:20px; font-size:1.3rem; }
        
        .tab-container { margin-bottom: 20px; display: flex; gap: 10px; border-bottom: 2px solid #eee; padding-bottom: 10px; }
        .tab-btn { background: transparent; border: none; font-family: 'DM Sans', sans-serif; font-size: 1rem; font-weight: 600; color: var(--text-light); padding: 10px 20px; cursor: pointer; transition: 0.3s; border-radius: 6px; }
        .tab-btn.active { background: var(--wood-deep, #5c4033); color: white; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        
        .action-btns { display: flex; gap: 8px; justify-content: center; }
    </style>
</head>
<body>
    <?php include '_nav_admin.php'; ?>

    <div class="app-container">
        <div class="main-content">

            <div class="page-header">
                <div class="wood-ornament"></div>
                <h2>Manage Customer Orders</h2>
                <p>View details and update the status of all customer orders.</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="msg-<?= $message['type']; ?>" style="max-width:800px; margin-bottom:20px;">
                    <?= $message['type']=='success' ? '✓ ' : '⚠ '; ?><?= htmlspecialchars($message['text']); ?>
                </div>
            <?php endif; ?>

            <div class="tab-container">
                <button class="tab-btn active" onclick="switchTab('normal')">Normal Orders (<?= count($normal_orders) ?>)</button>
                <button class="tab-btn" onclick="switchTab('custom')">Custom Rehal Orders (<?= count($custom_orders) ?>)</button>
            </div>

            <div id="tab-normal" class="tab-content active table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th style="text-align:center;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($normal_orders)): ?>
                            <tr><td colspan="6" style="text-align:center; color:var(--text-light); padding:30px;">No normal orders found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($normal_orders as $o): renderTableRow($o); endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div id="tab-custom" class="tab-content table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th style="text-align:center;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($custom_orders)): ?>
                            <tr><td colspan="6" style="text-align:center; color:var(--text-light); padding:30px;">No custom orders found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($custom_orders as $o): renderTableRow($o); endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>

    <div class="modal-overlay" id="update-modal" onclick="if(event.target===this)this.classList.remove('open')">
        <div class="modal-box">
            <h3>Update Order Status</h3>
            <p id="modal-order-info" style="color:var(--text-light); margin-bottom:20px; font-size:0.9rem;"></p>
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
                    <button type="submit" class="btn-primary" style="flex:1; justify-content:center;">Save Update</button>
                    <button type="button" class="btn-outline" style="flex:1; justify-content:center;" onclick="document.getElementById('update-modal').classList.remove('open')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="details-modal" onclick="if(event.target===this)this.classList.remove('open')">
        <div class="modal-box">
            <h3>Order Details</h3>
            <p id="details-modal-info" style="color:var(--text-light); margin-bottom:20px; font-size:0.9rem; padding-bottom: 10px; border-bottom: 1px solid #ccc;"></p>
            
            <div id="details-content">
                <p style="text-align:center; color:#888;">Loading details...</p>
            </div>

            <div style="margin-top:30px; text-align:right;">
                <button type="button" class="btn-outline" onclick="document.getElementById('details-modal').classList.remove('open')">Close</button>
            </div>
        </div>
    </div>

    <script>
    function switchTab(tabId) {
        document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
        document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
        document.getElementById('tab-' + tabId).classList.add('active');
        event.currentTarget.classList.add('active');
    }

    function openUpdateModal(orderId, orderType, customerName, currentStatus) {
        document.getElementById('modal-order-id').value = orderId;
        document.getElementById('modal-order-type').value = orderType;
        document.getElementById('modal-order-info').innerText = 'Order #' + String(orderId).padStart(2,'0') + ' (' + orderType + ') — Customer: ' + customerName;
        document.getElementById('modal-status-select').value = currentStatus;
        document.getElementById('update-modal').classList.add('open');
    }

    function openDetailsModal(orderId, orderType, customerName) {
        const modal = document.getElementById('details-modal');
        const info = document.getElementById('details-modal-info');
        const content = document.getElementById('details-content');
        
        info.innerHTML = '<b>Order #' + String(orderId).padStart(2,'0') + '</b><br>Customer: ' + customerName + '<br>Type: ' + orderType;
        content.innerHTML = '<p style="text-align:center; color:#888;">Loading details...</p>';
        modal.classList.add('open');

        fetch(`admin_orders.php?action=get_details&order_id=${orderId}&order_type=${orderType}`)
            .then(response => response.text())
            .then(html => {
                content.innerHTML = html;
            })
            .catch(error => {
                content.innerHTML = '<p style="color:red;">Failed to load order details.</p>';
            });
    }
    </script>
</body>
</html>

<?php
function renderTableRow($o) {
    $s = $o['status'];
    $color = ($s=='Delivered'||$s=='Completed') ? '#155724' : (($s=='Shipped') ? '#0C5460' : (($s=='Cancelled') ? '#721C24' : '#856404'));
    $bg    = ($s=='Delivered'||$s=='Completed') ? '#D4EDDA' : (($s=='Shipped') ? '#D1ECF1' : (($s=='Cancelled') ? '#F8D7DA' : '#FFF3CD'));
    
    $order_id = $o['order_id'];
    $name = htmlspecialchars($o['full_name'], ENT_QUOTES);
    $type = htmlspecialchars($o['order_type'], ENT_QUOTES);
    
    echo "<tr>
            <td><strong style='color:var(--wood-med);'>#" . str_pad($order_id, 2, '0', STR_PAD_LEFT) . "</strong></td>
            <td>{$name}</td>
            <td style=\"font-family:'Playfair Display',serif; font-weight:700; color:var(--wood-med);\">RM " . number_format($o['total_amount'],2) . "</td>
            <td><span style='background:{$bg};color:{$color};padding:4px 10px;border-radius:20px;font-size:0.75rem;font-weight:600;'>{$s}</span></td>
            <td style='color:var(--text-light); font-size:0.85rem;'>" . date('d M Y', strtotime($o['order_date'])) . "</td>
            <td class='action-btns'>
                <button class='btn-primary' style='padding:6px 12px; font-size:0.8rem; background:#333; color:white; border:none; border-radius:4px; cursor:pointer;' 
                    onclick='openDetailsModal({$order_id}, \"{$type}\", \"{$name}\")'>
                    View Details
                </button>
                <button class='btn-outline' style='padding:6px 12px; font-size:0.8rem; border:1px solid #ccc; background:transparent; border-radius:4px; cursor:pointer;' 
                    onclick='openUpdateModal({$order_id}, \"{$type}\", \"{$name}\", \"{$s}\")'>
                    Status
                </button>
            </td>
          </tr>";
}
?>