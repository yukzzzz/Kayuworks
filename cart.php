<?php
session_start();
require 'db_connect.php';
require_once '_helpers.php';

$user_id = require_login($conn);
$message = null;

// --- REMOVE item from cart ---
if (isset($_GET['remove'])) {
    $cart_id = intval($_GET['remove']);
    $stmt = $conn->prepare("DELETE FROM tbl_cart WHERE cart_id = ? AND user_id = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $cart_id, $user_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: cart.php");
    exit();
}

// --- UPDATE quantity (capped at stock_quantity) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_qty') {
    $cart_id = intval($_POST['cart_id'] ?? 0);
    $qty     = max(1, intval($_POST['qty'] ?? 1));

    $check = $conn->prepare("SELECT p.stock_quantity FROM tbl_cart c JOIN tbl_product p ON c.product_id = p.product_id WHERE c.cart_id = ? AND c.user_id = ? LIMIT 1");
    if ($check) {
        $check->bind_param("ii", $cart_id, $user_id);
        $check->execute();
        $res = $check->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $check->close();

        if ($row) {
            $max_stock = max(1, intval($row['stock_quantity']));
            if ($qty > $max_stock) {
                $qty = $max_stock;
            }
            $u_stmt = $conn->prepare("UPDATE tbl_cart SET quantity = ? WHERE cart_id = ? AND user_id = ?");
            $u_stmt->bind_param("iii", $qty, $cart_id, $user_id);
            $u_stmt->execute();
            $u_stmt->close();
        }
    }
    header("Location: cart.php");
    exit();
}

// --- Fetch cart items ---
$cart_items = [];
$subtotal = 0.00;
$total_qty = 0;

$stmt = $conn->prepare("SELECT c.cart_id, c.quantity, p.product_id, p.product_name, p.price, p.stock_quantity, p.image_path
                        FROM tbl_cart c
                        JOIN tbl_product p ON c.product_id = p.product_id
                        WHERE c.user_id = ?
                        ORDER BY c.cart_id DESC");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $row['line_total'] = floatval($row['price']) * intval($row['quantity']);
        $subtotal  += $row['line_total'];
        $total_qty += intval($row['quantity']);
        $cart_items[] = $row;
    }
    $stmt->close();
}

$shipping    = count($cart_items) > 0 ? 5.00 : 0.00;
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
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="app-container">
        <main class="main-content">
            <div class="content-inner">

                <div class="page-header">
                    <div class="wood-ornament"></div>
                    <h2>Shopping Cart</h2>
                    <p>Review your handcrafted selections before proceeding to checkout.</p>
                </div>

                <?php if (!empty($cart_items)): ?>
                    <div class="checkout-steps">
                        <div class="step-item active"><span class="step-circle">1</span> Cart</div>
                        <span class="step-line"></span>
                        <div class="step-item"><span class="step-circle">2</span> Checkout</div>
                        <span class="step-line"></span>
                        <div class="step-item"><span class="step-circle">3</span> Payment</div>
                    </div>
                <?php endif; ?>

                <?php if (empty($cart_items)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                        </div>
                        <h3>Your cart is empty</h3>
                        <p>Browse our handcrafted catalog or personalize a bespoke rehal.</p>
                        <div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap;">
                            <a href="product_detail.php" class="btn-primary">Browse Catalog</a>
                            <a href="custom_order.php" class="btn-outline">Custom Rehal</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="split-layout">
                        <div>
                            <?php foreach ($cart_items as $item):
                                $img_src = render_product_image_src($item['image_path']);
                                $qty     = intval($item['quantity']);
                                $stock   = intval($item['stock_quantity']);
                            ?>
                            <div class="order-card">
                                <div class="order-details">
                                    <div class="order-thumb">
                                        <?php if ($img_src): ?>
                                            <img src="<?= e($img_src); ?>" alt="<?= e($item['product_name']); ?>">
                                        <?php else: ?>
                                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" opacity="0.55"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
                                        <?php endif; ?>
                                    </div>
                                    <div style="min-width: 0;">
                                        <strong style="font-size: 1rem; color: var(--text-primary); display:block;"><?= e($item['product_name']); ?></strong>
                                        <div class="order-meta">
                                            <span>RM <?= number_format($item['price'], 2); ?> each</span>
                                            <span>•</span>
                                            <span><?= $stock; ?> in stock</span>
                                        </div>

                                        <form method="POST" action="cart.php" style="display:inline-flex; align-items:center; gap:10px; margin-top:4px;">
                                            <input type="hidden" name="action" value="update_qty">
                                            <input type="hidden" name="cart_id" value="<?= intval($item['cart_id']); ?>">
                                            <div class="qty-selector">
                                                <button type="submit" name="qty" value="<?= max(1, $qty - 1); ?>" class="qty-btn" <?= $qty <= 1 ? 'disabled style="opacity:0.4; cursor:not-allowed;"' : ''; ?>>−</button>
                                                <input type="number" class="qty-input" value="<?= $qty; ?>" readonly>
                                                <button type="submit" name="qty" value="<?= min($stock, $qty + 1); ?>" class="qty-btn" <?= $qty >= $stock ? 'disabled style="opacity:0.4; cursor:not-allowed;"' : ''; ?>>+</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <div class="order-actions">
                                    <div class="order-price">RM <?= number_format($item['line_total'], 2); ?></div>
                                    <a href="cart.php?remove=<?= intval($item['cart_id']); ?>"
                                       class="btn-danger-outline btn-sm"
                                       onclick="return confirm('Remove this item from your cart?');">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                                        Remove
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <aside class="side-summary">
                            <h3>Order Summary</h3>
                            <div class="summary-row">
                                <span>Subtotal (<?= $total_qty; ?> item<?= $total_qty > 1 ? 's' : ''; ?>)</span>
                                <span class="tabular-nums">RM <?= number_format($subtotal, 2); ?></span>
                            </div>
                            <div class="summary-row">
                                <span>Flat-Rate Shipping</span>
                                <span class="tabular-nums">RM <?= number_format($shipping, 2); ?></span>
                            </div>
                            <div class="summary-row total">
                                <span>Total</span>
                                <span class="tabular-nums">RM <?= number_format($grand_total, 2); ?></span>
                            </div>

                            <div style="margin-top: 20px; display:flex; flex-direction:column; gap:10px;">
                                <a href="checkout.php" class="btn-gold btn-block" style="padding:12px;">
                                    Proceed to Checkout
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                                </a>
                                <a href="product_detail.php" class="btn-outline btn-block btn-sm">Continue Shopping</a>
                            </div>
                        </aside>
                    </div>
                <?php endif; ?>

            </div>
        </main>
    </div>
</body>
</html>
