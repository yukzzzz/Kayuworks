<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

require 'db_connect.php';

$user_id = $_SESSION['user_id'];
$message = "";
$payment_successful = false;
$is_custom_order = false;
$grand_total = 0;

// 1. Detect if the user just submitted the Custom Order form
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['is_custom_order'])) {
    $_SESSION['custom_order_data'] = $_POST;
}

// 2. Determine Order Type and Total Amount
if (isset($_SESSION['custom_order_data'])) {
    // It's a Custom Order
    $is_custom_order = true;
    $grand_total = $_SESSION['custom_order_data']['total_amount'];
} else {
    // It's a Standard Cart Order
    $cart_items = [];
    $subtotal = 0;
    $res = $conn->query("SELECT c.quantity, p.product_id, p.product_name, p.price FROM tbl_cart c JOIN tbl_product p ON c.product_id = p.product_id WHERE c.user_id = $user_id");

    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $cart_items[] = $row;
            $subtotal += $row['price'] * $row['quantity'];
        }
    }
    $shipping = count($cart_items) > 0 ? 5.00 : 0.00;
    $grand_total = $subtotal + $shipping;

    if (empty($cart_items)) {
        header("Location: cart.php");
        exit();
    }
}

// --- PROCESS PAYMENT & PLACE ORDER INTO DATABASE ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'process_payment') {
    
    // Simulate a brief payment processing delay
    sleep(1); 

    if (isset($_SESSION['custom_order_data'])) {
        // --- SAVE CUSTOM ORDER ---
        $custom = $_SESSION['custom_order_data'];
        
        $total_amount = $conn->real_escape_string($custom['total_amount']);
        $size_label = $conn->real_escape_string($custom['size_label']);
        $color_label = $conn->real_escape_string($custom['color_label']); 
        $wood_label = $conn->real_escape_string($custom['wood_label']);
        $engraving = $conn->real_escape_string($custom['engraving_text']);

        $sql = "INSERT INTO tbl_custom_order (user_id, total_amount, status, size_label, color_label, wood_label, engraving_text) 
                VALUES ('$user_id', '$total_amount', 'Processing', '$size_label', '$color_label', '$wood_label', '$engraving')";
        
        $conn->query($sql);
        unset($_SESSION['custom_order_data']);

    } else {
        // --- SAVE STANDARD CART ORDER ---
        foreach ($cart_items as $item) {
            $notes = "Qty: {$item['quantity']} x {$item['product_name']}";
            $conn->query("INSERT INTO tbl_order (user_id, order_type, total_amount, status, custom_notes) VALUES ($user_id, 'Standard', {$item['price']}, 'Processing', '$notes')");
            $conn->query("UPDATE tbl_product SET stock_quantity = stock_quantity - {$item['quantity']} WHERE product_id = {$item['product_id']} AND stock_quantity >= {$item['quantity']}");
        }
        $conn->query("DELETE FROM tbl_cart WHERE user_id = $user_id");
    }
    
    $payment_successful = true;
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
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .payment-card { max-width: 450px; margin: 40px auto; padding: 30px; background: #fff; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .payment-card h3 { font-family: 'Playfair Display', serif; color: var(--wood-deep); text-align: center; margin-bottom: 20px; }
        .cc-row { display: flex; gap: 15px; }
        .cc-row .form-group { flex: 1; }
        .secure-badge { text-align: center; font-size: 0.85rem; color: var(--text-mid); margin-top: 15px; display: flex; align-items: center; justify-content: center; gap: 6px; }
    </style>
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="app-container">
        <div class="main-content">

            <?php if ($payment_successful): ?>
                <div class="card" style="max-width:500px; margin: 40px auto; text-align:center; padding:48px;">
                    <div style="font-size:3rem; color: #4CAF50; margin-bottom:12px;">✓</div>
                    <h2 style="font-family:'Playfair Display',serif; color:var(--wood-deep); margin-bottom:10px;">Payment Successful!</h2>
                    <p style="color:var(--text-light); margin-bottom:20px;">Thank you for your purchase. RM <?= number_format($grand_total, 2); ?> has been deducted from your dummy card.</p>
                    <a href="order.php" class="btn-primary">View My Orders</a>
                </div>
            <?php else: ?>
                <div class="payment-card">
                    <h3>Secure Checkout</h3>
                    
                    <?php if ($is_custom_order): ?>
                        <div style="text-align: center; background: #fdfbf7; border: 1px solid #e4dcd0; padding: 8px; border-radius: 6px; margin-bottom: 15px; font-size: 0.9rem; color: #8b5a2b;">
                            ✨ Paying for Custom Rehal Order
                        </div>
                    <?php endif; ?>

                    <p style="text-align:center; margin-bottom:24px; color:var(--text-mid);">Amount to Pay: <strong style="color:var(--wood-deep); font-size:1.2rem;">RM <?= number_format($grand_total, 2); ?></strong></p>
                    
                    <form method="POST" action="payment.php" id="payment-form">
                        <input type="hidden" name="action" value="process_payment">
                        
                        <div class="form-group">
                            <label>Name on Card</label>
                            <input type="text" placeholder="John Doe" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Card Number</label>
                            <input type="text" id="cc-num" placeholder="0000 0000 0000 0000" pattern="[\d\s]{16,19}" maxlength="19" required>
                        </div>
                        
                        <div class="cc-row">
                            <div class="form-group">
                                <label>Expiry Date</label>
                                <input type="text" id="cc-exp" placeholder="MM/YY" pattern="\d{2}/\d{2}" maxlength="5" required>
                            </div>
                            <div class="form-group">
                                <label>CVC</label>
                                <input type="password" id="cc-cvc" placeholder="123" pattern="\d{3,4}" maxlength="4" required>
                            </div>
                        </div>

                        <button type="submit" class="btn-gold" id="btn-submit" style="width: 100%; margin-top: 10px;">Pay RM <?= number_format($grand_total, 2); ?></button>
                        
                        <div class="secure-badge">
                            🔒 Dummy Secure Payment Gateway
                        </div>
                    </form>
                    
                    <a href="<?= $cancel_url; ?>" style="display:block; text-align:center; margin-top:20px; font-size:0.85rem; color:var(--text-light); text-decoration:none;">← Cancel and return</a>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ccNum = document.getElementById('cc-num');
            const ccExp = document.getElementById('cc-exp');
            const ccCvc = document.getElementById('cc-cvc');
            const paymentForm = document.getElementById('payment-form');
            const btnSubmit = document.getElementById('btn-submit');

            // Format Credit Card Number (Adds space every 4 digits)
            if (ccNum) {
                ccNum.addEventListener('input', function (e) {
                    // Remove all non-digits
                    let value = e.target.value.replace(/\D/g, '');
                    // Add a space after every 4 digits
                    let formattedValue = value.replace(/(\d{4})(?=\d)/g, '$1 ');
                    e.target.value = formattedValue;
                });
            }

            // Format Expiry Date (Adds the slash MM/YY)
            if (ccExp) {
                ccExp.addEventListener('input', function (e) {
                    // Remove all non-digits
                    let value = e.target.value.replace(/\D/g, '');
                    
                    // Add slash if there are more than 2 digits
                    if (value.length > 2) {
                        e.target.value = value.substring(0, 2) + '/' + value.substring(2, 4);
                    } else {
                        e.target.value = value;
                    }
                });
            }

            // Format CVC (Forces only numbers, max 4 digits)
            if (ccCvc) {
                ccCvc.addEventListener('input', function (e) {
                    e.target.value = e.target.value.replace(/\D/g, '').substring(0, 4);
                });
            }

            // Show loading state when form is submitted
            if (paymentForm) {
                paymentForm.addEventListener('submit', function() {
                    btnSubmit.innerHTML = 'Processing...';
                    btnSubmit.style.opacity = '0.7';
                    btnSubmit.style.pointerEvents = 'none';
                });
            }
        });
    </script>
</body>
</html>