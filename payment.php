<?php
session_start();
require 'db_connect.php';
require_once '_helpers.php';

$user_id = require_login($conn);

$payment_successful = false;
$is_custom_order    = false;
$error_message      = "";
$grand_total        = 0.00;
$cart_items         = [];
$subtotal           = 0.00;
$shipping           = 0.00;

// 1. Coming from Checkout (standard cart order): clear stale custom order session & save delivery details
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['is_standard_checkout'])) {
    unset($_SESSION['custom_order_data']);

    $full_name = trim($_POST['full_name'] ?? '');
    $phone_num = trim($_POST['phone_num'] ?? '');
    $address   = trim($_POST['address'] ?? '');

    if ($full_name !== '' || $phone_num !== '' || $address !== '') {
        $u_stmt = $conn->prepare("UPDATE tbl_user SET full_name = COALESCE(NULLIF(?, ''), full_name), phone_num = ?, address = ? WHERE user_id = ?");
        if ($u_stmt) {
            $u_stmt->bind_param("sssi", $full_name, $phone_num, $address, $user_id);
            $u_stmt->execute();
            $u_stmt->close();
            if ($full_name !== '') {
                $_SESSION['full_name'] = $full_name;
            }
        }
    }
}

// 2. Coming from Custom Rehal Studio: recalculate price server-side
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['is_custom_order'])) {
    $allowed_sizes  = ['A4 Size Standard', 'A3 Size Large'];
    $allowed_colors = ['White', 'Brown', 'Maroon'];
    $allowed_woods  = ['Rubber Wood', 'PVC Wood', 'Premium Teak (Jati)'];

    $size_label     = in_array($_POST['size_label'] ?? '', $allowed_sizes, true) ? $_POST['size_label'] : 'A4 Size Standard';
    $color_label    = in_array($_POST['color_label'] ?? '', $allowed_colors, true) ? $_POST['color_label'] : 'White';
    $wood_label     = in_array($_POST['wood_label'] ?? '', $allowed_woods, true) ? $_POST['wood_label'] : 'Rubber Wood';
    $engraving_text = substr(trim((string)($_POST['engraving_text'] ?? '')), 0, 40);

    $pricing = calculate_custom_rehal_price($size_label, $wood_label, $engraving_text);

    $_SESSION['custom_order_data'] = [
        'size_label'     => $size_label,
        'color_label'    => $color_label,
        'wood_label'     => $wood_label,
        'engraving_text' => $engraving_text,
        'total_amount'   => $pricing['total'],
    ];
}

// 3. Determine active order context
if (isset($_SESSION['custom_order_data'])) {
    $is_custom_order = true;
    $custom_data     = $_SESSION['custom_order_data'];
    $grand_total     = floatval($custom_data['total_amount']);
} else {
    $stmt = $conn->prepare("SELECT c.cart_id, c.quantity, p.product_id, p.product_name, p.price, p.stock_quantity
                            FROM tbl_cart c
                            JOIN tbl_product p ON c.product_id = p.product_id
                            WHERE c.user_id = ?");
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

    if (empty($cart_items) && !($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'process_payment')) {
        header("Location: cart.php");
        exit();
    }
}

// 4. Process payment & save orders into database
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'process_payment') {
    if ($is_custom_order && isset($_SESSION['custom_order_data'])) {
        $custom = $_SESSION['custom_order_data'];
        $pricing = calculate_custom_rehal_price($custom['size_label'], $custom['wood_label'], $custom['engraving_text']);
        $grand_total = $pricing['total'];
        $status = 'Processing';

        $ins = $conn->prepare("INSERT INTO tbl_custom_order (user_id, total_amount, status, size_label, color_label, wood_label, engraving_text) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($ins) {
            $ins->bind_param(
                "idsssss",
                $user_id,
                $grand_total,
                $status,
                $custom['size_label'],
                $custom['color_label'],
                $custom['wood_label'],
                $custom['engraving_text']
            );
            if ($ins->execute()) {
                unset($_SESSION['custom_order_data']);
                $payment_successful = true;
            } else {
                $error_message = "Failed to record custom order. Please try again.";
            }
            $ins->close();
        } else {
            $error_message = "Database error while saving custom order.";
        }
    } elseif (!empty($cart_items)) {
        // Validate stock for every item before committing
        $out_of_stock = [];
        foreach ($cart_items as $item) {
            if (intval($item['quantity']) > intval($item['stock_quantity'])) {
                $out_of_stock[] = $item['product_name'] . " (only " . intval($item['stock_quantity']) . " left)";
            }
        }

        if (!empty($out_of_stock)) {
            $error_message = "Insufficient stock for: " . implode(', ', $out_of_stock) . ". Please update your cart.";
        } else {
            $conn->begin_transaction();
            try {
                $ins_order = $conn->prepare("INSERT INTO tbl_order (user_id, product_id, order_type, total_amount, status, custom_notes) VALUES (?, ?, 'Standard', ?, 'Processing', ?)");
                $upd_stock = $conn->prepare("UPDATE tbl_product SET stock_quantity = stock_quantity - ? WHERE product_id = ? AND stock_quantity >= ?");

                foreach ($cart_items as $item) {
                    $pid        = intval($item['product_id']);
                    $qty        = intval($item['quantity']);
                    $line_total = floatval($item['price']) * $qty;
                    $notes      = "Qty: {$qty} x {$item['product_name']}";

                    $ins_order->bind_param("iids", $user_id, $pid, $line_total, $notes);
                    $ins_order->execute();

                    $upd_stock->bind_param("iii", $qty, $pid, $qty);
                    $upd_stock->execute();
                }

                $ins_order->close();
                $upd_stock->close();

                $del_cart = $conn->prepare("DELETE FROM tbl_cart WHERE user_id = ?");
                $del_cart->bind_param("i", $user_id);
                $del_cart->execute();
                $del_cart->close();

                $conn->commit();
                $payment_successful = true;
            } catch (Exception $ex) {
                $conn->rollback();
                $error_message = "Could not complete your order. Please try again.";
            }
        }
    } else {
        $error_message = "Your cart is empty.";
    }
}

$cancel_url = $is_custom_order ? 'custom_order.php' : 'checkout.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks — Secure Payment</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .payment-shell {
            max-width: 820px;
            margin: 0 auto;
        }
        .payment-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            align-items: start;
        }
        .virtual-card {
            background: linear-gradient(135deg, #2A1A13 0%, #4E2F1E 55%, #1E130E 100%);
            color: #FAF7F2;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 18px 36px rgba(28, 18, 12, 0.25);
            position: relative;
            overflow: hidden;
            margin-bottom: 18px;
            aspect-ratio: 1.62 / 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .virtual-card::after {
            content: '';
            position: absolute;
            right: -50px;
            top: -50px;
            width: 190px;
            height: 190px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(197, 155, 95, 0.35), transparent 70%);
        }
        .vc-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            z-index: 1;
        }
        .vc-chip {
            width: 38px;
            height: 28px;
            border-radius: 6px;
            background: linear-gradient(135deg, #E8D4AE, #B88F4D);
            opacity: 0.92;
        }
        .vc-brand {
            font-family: var(--font-display);
            font-size: 0.9rem;
            letter-spacing: 0.14em;
            color: var(--gold-light);
        }
        .vc-number {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 1.18rem;
            letter-spacing: 0.12em;
            position: relative;
            z-index: 1;
        }
        .vc-bottom {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 12px;
            position: relative;
            z-index: 1;
        }
        .vc-label {
            font-size: 0.62rem;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: rgba(230, 210, 176, 0.65);
            display: block;
            margin-bottom: 2px;
        }
        .vc-value {
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .cc-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        .secure-note {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 0.78rem;
            color: var(--text-muted);
            margin-top: 12px;
        }
        .receipt-card {
            max-width: 500px;
            margin: 24px auto;
            text-align: center;
            padding: 44px 36px;
        }
        .receipt-check {
            width: 68px;
            height: 68px;
            border-radius: 50%;
            background: var(--success-bg);
            color: var(--success);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 18px;
        }
        @media (max-width: 820px) {
            .payment-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="app-container">
        <main class="main-content">
            <div class="content-inner">

                <?php if ($payment_successful): ?>
                    <div class="card receipt-card">
                        <div class="receipt-check">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <h2 class="font-display" style="color:var(--espresso-900); font-size:1.7rem; margin-bottom:8px;">Payment Successful!</h2>
                        <p class="text-muted" style="margin-bottom:22px;">
                            Thank you for your order with KayuWorks. Your <?= $is_custom_order ? 'bespoke rehal' : 'handcrafted'; ?> order is now being processed.
                        </p>

                        <div class="price-box" style="text-align:left; margin-bottom:24px;">
                            <div style="display:flex; justify-content:space-between; font-size:0.86rem; color:var(--text-secondary); margin-bottom:6px;">
                                <span>Order Type</span>
                                <strong><?= $is_custom_order ? 'Custom Rehal' : 'Standard Order'; ?></strong>
                            </div>
                            <div style="display:flex; justify-content:space-between; font-size:1.05rem; color:var(--espresso-900);">
                                <span>Total Paid</span>
                                <strong class="font-display tabular-nums">RM <?= number_format($grand_total, 2); ?></strong>
                            </div>
                        </div>

                        <div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap;">
                            <a href="order.php" class="btn-primary">View My Orders</a>
                            <a href="dashboard.php" class="btn-outline">Back to Dashboard</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="payment-shell">
                        <div class="page-header">
                            <div class="wood-ornament"></div>
                            <h2>Secure Payment</h2>
                            <p><?= $is_custom_order ? 'Complete payment for your custom rehal order.' : 'Complete payment to confirm your order.'; ?></p>
                        </div>

                        <?php if (!$is_custom_order): ?>
                            <div class="checkout-steps">
                                <a href="cart.php" class="step-item done" style="text-decoration:none;"><span class="step-circle">✓</span> Cart</a>
                                <span class="step-line done"></span>
                                <a href="checkout.php" class="step-item done" style="text-decoration:none;"><span class="step-circle">✓</span> Checkout</a>
                                <span class="step-line done"></span>
                                <div class="step-item active"><span class="step-circle">3</span> Payment</div>
                            </div>
                        <?php endif; ?>

                        <?php if ($error_message): ?>
                            <div class="msg-error">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                <span><?= e($error_message); ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="payment-grid">
                            <!-- Left: Live Card Preview & Order Summary -->
                            <div>
                                <div class="virtual-card">
                                    <div class="vc-top">
                                        <div class="vc-chip"></div>
                                        <div class="vc-brand">KAYUWORKS</div>
                                    </div>
                                    <div class="vc-number" id="vc-num-display">•••• •••• •••• ••••</div>
                                    <div class="vc-bottom">
                                        <div>
                                            <span class="vc-label">Cardholder</span>
                                            <span class="vc-value" id="vc-name-display">YOUR NAME</span>
                                        </div>
                                        <div style="text-align:right;">
                                            <span class="vc-label">Expires</span>
                                            <span class="vc-value" id="vc-exp-display">MM/YY</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="card">
                                    <h3 class="card-title" style="margin-bottom:12px;">Payment Summary</h3>
                                    <?php if ($is_custom_order && isset($_SESSION['custom_order_data'])): ?>
                                        <div class="summary-row"><span>Size</span><strong><?= e($_SESSION['custom_order_data']['size_label']); ?></strong></div>
                                        <div class="summary-row"><span>Color Finish</span><strong><?= e($_SESSION['custom_order_data']['color_label']); ?></strong></div>
                                        <div class="summary-row"><span>Wood Type</span><strong><?= e($_SESSION['custom_order_data']['wood_label']); ?></strong></div>
                                        <?php if (!empty($_SESSION['custom_order_data']['engraving_text'])): ?>
                                            <div class="summary-row"><span>Engraving</span><strong><?= e($_SESSION['custom_order_data']['engraving_text']); ?></strong></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div class="summary-row"><span>Subtotal</span><span class="tabular-nums">RM <?= number_format($subtotal, 2); ?></span></div>
                                        <div class="summary-row"><span>Shipping Fee</span><span class="tabular-nums">RM <?= number_format($shipping, 2); ?></span></div>
                                    <?php endif; ?>
                                    <div class="summary-row total">
                                        <span>Amount Due</span>
                                        <span class="tabular-nums">RM <?= number_format($grand_total, 2); ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Right: Payment Form -->
                            <div class="card">
                                <h3 class="card-title" style="margin-bottom:16px; padding-bottom:12px; border-bottom:1px solid var(--wood-border);">Card Details</h3>

                                <form method="POST" action="payment.php" id="payment-form">
                                    <input type="hidden" name="action" value="process_payment">

                                    <div class="form-group">
                                        <label for="cc-name">Name on Card</label>
                                        <input type="text" id="cc-name" placeholder="e.g. Ahmad Bin Ali" autocomplete="cc-name" required>
                                    </div>

                                    <div class="form-group">
                                        <label for="cc-num">Card Number</label>
                                        <input type="text" id="cc-num" placeholder="0000 0000 0000 0000" pattern="[\d\s]{16,19}" maxlength="19" autocomplete="cc-number" required>
                                    </div>

                                    <div class="cc-row">
                                        <div class="form-group">
                                            <label for="cc-exp">Expiry Date</label>
                                            <input type="text" id="cc-exp" placeholder="MM/YY" pattern="(0[1-9]|1[0-2])\/\d{2}" maxlength="5" autocomplete="cc-exp" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="cc-cvc">CVC</label>
                                            <input type="password" id="cc-cvc" placeholder="123" pattern="\d{3,4}" maxlength="4" autocomplete="cc-csc" required>
                                        </div>
                                    </div>

                                    <button type="submit" class="btn-gold btn-block" id="btn-submit" style="padding:13px; margin-top:6px;">
                                        Pay RM <?= number_format($grand_total, 2); ?>
                                    </button>

                                    <div class="secure-note">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                        Simulated Payment Gateway (no real card is charged)
                                    </div>
                                </form>

                                <a href="<?= e($cancel_url); ?>" class="btn-outline btn-block btn-sm" style="margin-top:14px;">← Cancel &amp; Return</a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const ccName = document.getElementById('cc-name');
        const ccNum  = document.getElementById('cc-num');
        const ccExp  = document.getElementById('cc-exp');
        const ccCvc  = document.getElementById('cc-cvc');
        const form   = document.getElementById('payment-form');
        const btn    = document.getElementById('btn-submit');

        const nameDisp = document.getElementById('vc-name-display');
        const numDisp  = document.getElementById('vc-num-display');
        const expDisp  = document.getElementById('vc-exp-display');

        if (ccName && nameDisp) {
            ccName.addEventListener('input', function (e) {
                nameDisp.innerText = e.target.value.trim().toUpperCase() || 'YOUR NAME';
            });
        }

        if (ccNum && numDisp) {
            ccNum.addEventListener('input', function (e) {
                const digits = e.target.value.replace(/\D/g, '').substring(0, 16);
                const formatted = digits.replace(/(\d{4})(?=\d)/g, '$1 ');
                e.target.value = formatted;
                numDisp.innerText = formatted || '•••• •••• •••• ••••';
            });
        }

        if (ccExp && expDisp) {
            ccExp.addEventListener('input', function (e) {
                const digits = e.target.value.replace(/\D/g, '').substring(0, 4);
                const formatted = digits.length > 2 ? digits.substring(0, 2) + '/' + digits.substring(2) : digits;
                e.target.value = formatted;
                expDisp.innerText = formatted || 'MM/YY';
            });
        }

        if (ccCvc) {
            ccCvc.addEventListener('input', function (e) {
                e.target.value = e.target.value.replace(/\D/g, '').substring(0, 4);
            });
        }

        if (form && btn) {
            form.addEventListener('submit', function () {
                btn.innerText = 'Processing Payment...';
                btn.style.opacity = '0.7';
                btn.style.pointerEvents = 'none';
            });
        }
    });
    </script>
</body>
</html>
