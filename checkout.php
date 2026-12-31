<?php
session_start();
require 'db_connect.php';
require_once '_helpers.php';

$user_id = require_login($conn);

// --- Fetch cart items ---
$cart_items = [];
$subtotal = 0.00;
$stmt = $conn->prepare("SELECT c.cart_id, c.quantity, p.product_id, p.product_name, p.price, p.image_path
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
        $subtotal += $row['line_total'];
        $cart_items[] = $row;
    }
    $stmt->close();
}

$shipping    = count($cart_items) > 0 ? 5.00 : 0.00;
$grand_total = $subtotal + $shipping;

// --- Fetch user details for delivery prefill ---
$user = [];
$u_stmt = $conn->prepare("SELECT full_name, email, phone_num, address FROM tbl_user WHERE user_id = ? LIMIT 1");
if ($u_stmt) {
    $u_stmt->bind_param("i", $user_id);
    $u_stmt->execute();
    $u_res = $u_stmt->get_result();
    $user = $u_res ? ($u_res->fetch_assoc() ?: []) : [];
    $u_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks — Checkout</title>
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
                    <h2>Checkout</h2>
                    <p>Confirm your delivery address and review your items before payment.</p>
                </div>

                <?php if (empty($cart_items)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                        </div>
                        <h3>Your cart is empty</h3>
                        <p>Add handcrafted items to your cart before checking out.</p>
                        <a href="product_detail.php" class="btn-primary">Browse Catalog</a>
                    </div>
                <?php else: ?>

                    <div class="checkout-steps">
                        <a href="cart.php" class="step-item done" style="text-decoration:none;"><span class="step-circle">✓</span> Cart</a>
                        <span class="step-line done"></span>
                        <div class="step-item active"><span class="step-circle">2</span> Checkout</div>
                        <span class="step-line"></span>
                        <div class="step-item"><span class="step-circle">3</span> Payment</div>
                    </div>

                    <form method="POST" action="payment.php" class="split-layout">
                        <input type="hidden" name="is_standard_checkout" value="1">

                        <div style="display:flex; flex-direction:column; gap:20px;">
                            <!-- Delivery Details -->
                            <div class="card">
                                <h3 class="card-title" style="margin-bottom:16px; padding-bottom:12px; border-bottom:1px solid var(--wood-border);">Delivery Details</h3>

                                <div class="form-group">
                                    <label for="co-name">Full Name</label>
                                    <input id="co-name" type="text" name="full_name" value="<?= e($user['full_name'] ?? ''); ?>" placeholder="Your full name" required>
                                </div>

                                <div class="form-group">
                                    <label for="co-phone">Phone Number</label>
                                    <input id="co-phone" type="text" name="phone_num" value="<?= e($user['phone_num'] ?? ''); ?>" placeholder="+60 12-345 6789" required>
                                </div>

                                <div class="form-group" style="margin-bottom:0;">
                                    <label for="co-address">Delivery Address</label>
                                    <textarea id="co-address" name="address" rows="3" placeholder="No. XX, Jalan XX, Taman XX, Poskod City, State" required><?= e($user['address'] ?? ''); ?></textarea>
                                    <span class="helper-text">We will save this delivery address to your profile for future orders.</span>
                                </div>
                            </div>

                            <!-- Items Review -->
                            <div class="card">
                                <h3 class="card-title" style="margin-bottom:12px; padding-bottom:12px; border-bottom:1px solid var(--wood-border);">Items in Order</h3>
                                <?php foreach ($cart_items as $item):
                                    $img_src = render_product_image_src($item['image_path']);
                                ?>
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:14px; padding:12px 0; border-bottom:1px solid var(--wood-border);">
                                    <div style="display:flex; align-items:center; gap:12px; min-width:0;">
                                        <div class="order-thumb" style="width:54px; height:54px; border-radius:8px;">
                                            <?php if ($img_src): ?>
                                                <img src="<?= e($img_src); ?>" alt="<?= e($item['product_name']); ?>">
                                            <?php else: ?>
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" opacity="0.55"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/></svg>
                                            <?php endif; ?>
                                        </div>
                                        <div style="min-width:0;">
                                            <div style="font-weight:600; color:var(--text-primary);"><?= e($item['product_name']); ?></div>
                                            <div class="text-muted" style="font-size:0.82rem;">Qty: <?= intval($item['quantity']); ?> × RM <?= number_format($item['price'], 2); ?></div>
                                        </div>
                                    </div>
                                    <div class="font-display tabular-nums" style="font-weight:700; color:var(--accent-text); white-space:nowrap;">RM <?= number_format($item['line_total'], 2); ?></div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Order Summary -->
                        <aside class="side-summary">
                            <h3>Order Summary</h3>
                            <div class="summary-row">
                                <span>Subtotal</span>
                                <span class="tabular-nums">RM <?= number_format($subtotal, 2); ?></span>
                            </div>
                            <div class="summary-row">
                                <span>Shipping Fee</span>
                                <span class="tabular-nums">RM <?= number_format($shipping, 2); ?></span>
                            </div>
                            <div class="summary-row total">
                                <span>Total</span>
                                <span class="tabular-nums">RM <?= number_format($grand_total, 2); ?></span>
                            </div>

                            <div style="margin:18px 0; padding:12px 14px; background:var(--bg-subtle); border:1px solid var(--wood-border); border-radius:var(--radius-sm); display:flex; align-items:center; gap:10px;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--accent-text)" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                                <div>
                                    <div style="font-size:0.74rem; color:var(--text-muted); font-weight:600; text-transform:uppercase; letter-spacing:0.04em;">Payment Method</div>
                                    <div style="font-size:0.88rem; font-weight:600; color:var(--text-primary);">Credit / Debit Card</div>
                                </div>
                            </div>

                            <button type="submit" class="btn-gold btn-block" style="padding:12px;">
                                Proceed to Payment
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                            </button>

                            <a href="cart.php" class="btn-outline btn-block btn-sm" style="margin-top:10px;">← Back to Cart</a>
                        </aside>
                    </form>

                <?php endif; ?>

            </div>
        </main>
    </div>
</body>
</html>
