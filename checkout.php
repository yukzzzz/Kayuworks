<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

require 'db_connect.php';

$user_id = $_SESSION['user_id'];
$message = "";

// --- PLACE ORDER ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'place_order') {
    // Fetch cart items
    $res = $conn->query("SELECT c.quantity, p.product_id, p.product_name, p.price FROM tbl_cart c JOIN tbl_product p ON c.product_id = p.product_id WHERE c.user_id = $user_id");
    $cart_items = [];
    $total = 0;
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $cart_items[] = $row;
            $total += $row['price'] * $row['quantity'];
        }
    }
    $total += 5.00; // shipping

    if (!empty($cart_items)) {
        // Insert one order per cart item (or combine — keeping simple)
        foreach ($cart_items as $item) {
            $notes = "Qty: {$item['quantity']} x {$item['product_name']}";
            $conn->query("INSERT INTO tbl_order (user_id, order_type, total_amount, status, custom_notes) VALUES ($user_id, 'Standard', {$item['price']}, 'Processing', '$notes')");
            // Reduce stock
            $conn->query("UPDATE tbl_product SET stock_quantity = stock_quantity - {$item['quantity']} WHERE product_id = {$item['product_id']} AND stock_quantity >= {$item['quantity']}");
        }
        // Clear cart
        $conn->query("DELETE FROM tbl_cart WHERE user_id = $user_id");
        $message = ['type' => 'success', 'text' => 'Order placed successfully! Total paid: RM ' . number_format($total, 2)];
    } else {
        $message = ['type' => 'error', 'text' => 'Your cart is empty.'];
    }
}

// --- Fetch cart for display ---
$cart_items = [];
$subtotal = 0;
$res = $conn->query("SELECT c.cart_id, c.quantity, p.product_name, p.price FROM tbl_cart c JOIN tbl_product p ON c.product_id = p.product_id WHERE c.user_id = $user_id");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $row['line_total'] = $row['price'] * $row['quantity'];
        $subtotal += $row['line_total'];
        $cart_items[] = $row;
    }
}
$shipping    = count($cart_items) > 0 ? 5.00 : 0.00;
$grand_total = $subtotal + $shipping;

// Fetch user info for form prefill
$user = [];
$res2 = $conn->query("SELECT * FROM tbl_user WHERE user_id = $user_id LIMIT 1");
if ($res2) $user = $res2->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks — Checkout</title>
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
                <h2>Checkout</h2>
                <p>Review your order and confirm your details.</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="msg-<?= $message['type']; ?>" style="max-width:900px; margin-bottom:20px;">
                    <?= $message['type']=='success' ? '✓ ' : '⚠ '; ?><?= htmlspecialchars($message['text']); ?>
                    <?php if ($message['type']=='success'): ?>
                        <a href="order.php" style="margin-left:10px;color:var(--wood-med);font-weight:600;">View My Orders →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (empty($cart_items) && empty($message)): ?>
                <div class="card" style="max-width:500px;text-align:center;padding:48px;">
                    <div style="font-size:3rem;margin-bottom:12px;">🛒</div>
                    <p style="color:var(--text-light);margin-bottom:20px;">Your cart is empty.</p>
                    <a href="product_detail.php" class="btn-primary">Browse Products</a>
                </div>

            <?php elseif (!empty($cart_items)): ?>
            <div class="split-layout">

                <!-- Delivery Details -->
                <div class="main-column">
                    <div class="card" style="margin-bottom:20px;">
                        <h3 style="font-family:'Playfair Display',serif;color:var(--wood-deep);margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--wood-pale);">Delivery Details</h3>
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" value="<?= htmlspecialchars($user['full_name'] ?? ''); ?>" placeholder="Your full name">
                        </div>
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="text" value="<?= htmlspecialchars($user['phone_num'] ?? ''); ?>" placeholder="+60 12-345 6789">
                        </div>
                        <div class="form-group">
                            <label>Delivery Address</label>
                            <textarea placeholder="No. XX, Jalan XX, Taman XX, XXXXX City, State" rows="3"><?= htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <!-- Items -->
                    <div class="card">
                        <h3 style="font-family:'Playfair Display',serif;color:var(--wood-deep);margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--wood-pale);">Items in Order</h3>
                        <?php foreach ($cart_items as $item): ?>
                        <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid var(--wood-pale);">
                            <div>
                                <div style="font-weight:600;color:var(--wood-deep);"><?= htmlspecialchars($item['product_name']); ?></div>
                                <div style="color:var(--text-light);font-size:0.85rem;">Qty: <?= $item['quantity']; ?> × RM <?= number_format($item['price'],2); ?></div>
                            </div>
                            <div style="font-family:'Playfair Display',serif;font-weight:700;color:var(--wood-med);">RM <?= number_format($item['line_total'],2); ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Order Summary + Place Order -->
                <div class="side-summary">
                    <h3>Order Summary</h3>
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span>RM <?= number_format($subtotal, 2); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Shipping Fee</span>
                        <span>RM <?= number_format($shipping, 2); ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span>RM <?= number_format($grand_total, 2); ?></span>
                    </div>

                    <div style="margin:20px 0 14px; padding:14px; background:var(--wood-pale); border-radius:8px;">
                        <p style="font-size:0.82rem;font-weight:600;color:var(--text-mid);margin-bottom:4px;">Payment Method</p>
                        <p style="font-size:0.9rem;color:var(--wood-deep);">💳 Credit / Debit Card</p>
                    </div>

                    <form method="POST" action="payment.php">
                        <button type="submit" class="btn-gold">Proceed to Payment →</button>
                    </form>

                    <a href="cart.php" style="display:block;text-align:center;margin-top:12px;font-size:0.85rem;color:var(--text-light);text-decoration:none;">← Back to Cart</a>
                </div>

            </div>
            <?php endif; ?>

        </div>
    </div>
</body>
</html>