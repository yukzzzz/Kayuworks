<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

require 'db_connect.php';

$user_id = $_SESSION['user_id'];
$message = "";

// --- REMOVE item from cart ---
if (isset($_GET['remove'])) {
    $cart_id = intval($_GET['remove']);
    $conn->query("DELETE FROM tbl_cart WHERE cart_id = $cart_id AND user_id = $user_id");
    header("Location: cart.php");
    exit();
}

// --- UPDATE quantity ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_qty') {
    $cart_id = intval($_POST['cart_id']);
    $qty     = intval($_POST['qty']);
    if ($qty < 1) $qty = 1;
    $conn->query("UPDATE tbl_cart SET quantity = $qty WHERE cart_id = $cart_id AND user_id = $user_id");
    header("Location: cart.php");
    exit();
}

// --- Fetch cart items ---
$cart_items = [];
$subtotal = 0;

$res = $conn->query("SELECT c.cart_id, c.quantity, p.product_id, p.product_name, p.price FROM tbl_cart c JOIN tbl_product p ON c.product_id = p.product_id WHERE c.user_id = $user_id");

if ($res) {
    while ($row = $res->fetch_assoc()) {
        $row['line_total'] = $row['price'] * $row['quantity'];
        $subtotal += $row['line_total'];
        $cart_items[] = $row;
    }
}

$shipping = count($cart_items) > 0 ? 5.00 : 0.00;
$grand_total = $subtotal + $shipping;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks — Shopping Cart</title>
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
                <h2>Shopping Cart</h2>
                <p>Review your items before checkout.</p>
            </div>

            <?php if (empty($cart_items)): ?>
                <div class="card" style="max-width:500px; text-align:center; padding:48px;">
                    <div style="font-size:3rem; margin-bottom:12px;">🛒</div>
                    <p style="color:var(--text-light); margin-bottom:20px;">Your cart is empty.</p>
                    <a href="product_detail.php" class="btn-primary">Browse Products</a>
                </div>

            <?php else: ?>
            <div class="split-layout">
                <!-- Cart Items -->
                <div class="main-column">
                    <?php foreach ($cart_items as $item): ?>
                    <div class="order-card">
                        <div class="order-details">
                            <div style="width:80px;height:80px;background:linear-gradient(135deg,var(--wood-pale),var(--wood-light));border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:2rem;flex-shrink:0;">🪵</div>
                            <div>
                                <strong style="font-size:1rem;color:var(--wood-deep);"><?= htmlspecialchars($item['product_name']); ?></strong>
                                <div style="color:var(--text-light);font-size:0.85rem;margin:4px 0;">Unit Price: RM <?= number_format($item['price'], 2); ?></div>
                                <!-- Qty update form -->
                                <form method="POST" action="cart.php" style="display:inline;">
                                    <input type="hidden" name="action" value="update_qty">
                                    <input type="hidden" name="cart_id" value="<?= $item['cart_id']; ?>">
                                    <div class="qty-selector" style="margin:8px 0 0;">
                                        <button type="submit" name="qty" value="<?= $item['quantity'] - 1; ?>" class="qty-btn">−</button>
                                        <input type="number" class="qty-input" value="<?= $item['quantity']; ?>" readonly>
                                        <button type="submit" name="qty" value="<?= $item['quantity'] + 1; ?>" class="qty-btn">+</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <div style="text-align:right;">
                            <div style="font-family:'Playfair Display',serif;font-size:1.1rem;font-weight:700;color:var(--wood-deep);">RM <?= number_format($item['line_total'], 2); ?></div>
                            <a href="cart.php?remove=<?= $item['cart_id']; ?>"
                               onclick="return confirm('Remove this item?')"
                               style="display:inline-flex;align-items:center;gap:4px;background:none;border:none;color:var(--danger);cursor:pointer;font-size:0.85rem;margin-top:12px;text-decoration:none;">
                                🗑 Remove
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Order Summary -->
                <div class="side-summary">
                    <h3>Order Summary</h3>
                    <div class="summary-row">
                        <span>Subtotal (<?= count($cart_items); ?> item<?= count($cart_items) > 1 ? 's' : ''; ?>)</span>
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
                    <br>
                    <a href="checkout.php" class="btn-gold">Proceed to Checkout →</a>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</body>
</html>