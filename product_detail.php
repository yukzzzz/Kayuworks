<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

require 'db_connect.php';

// Ensure the ID is treated strictly as an integer
$user_id = intval($_SESSION['user_id']);

// Validate that this user actually still exists in the database
$user_check = $conn->query("SELECT user_id FROM tbl_user WHERE user_id = $user_id");
if (!$user_check || $user_check->num_rows === 0) {
    session_destroy();
    header("Location: index.php?error=session_expired");
    exit();
}

$message = "";

// --- ADD TO CART / BUY NOW PROCESSING ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $product_id = intval($_POST['product_id']);
    $qty        = max(1, intval($_POST['qty']));

    // Check if item already in cart — if yes, increase quantity
    $check = $conn->query("SELECT cart_id, quantity FROM tbl_cart WHERE user_id = $user_id AND product_id = $product_id");
    if ($check && $check->num_rows > 0) {
        $existing = $check->fetch_assoc();
        $new_qty  = $existing['quantity'] + $qty;
        $conn->query("UPDATE tbl_cart SET quantity = $new_qty WHERE cart_id = {$existing['cart_id']}");
    } else {
        $conn->query("INSERT INTO tbl_cart (user_id, product_id, quantity) VALUES ($user_id, $product_id, $qty)");
    }

    if ($_POST['action'] == 'buy_now') {
        header("Location: checkout.php");
        exit();
    }

    $message = ['type' => 'success', 'text' => 'Item added to your cart!'];
}

// --- Fetch all products (Including category column for tabs) ---
$products = [];
// NOTE: Make sure your `tbl_product` table has a 'category' column (e.g., 'rehal', 'furniture', 'others')
$res = $conn->query("SELECT * FROM tbl_product ORDER BY product_id ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        // Fallback to lowercased category or 'others' if empty
        $row['category'] = !empty($row['category']) ? strtolower(trim($row['category'])) : 'others';
        $products[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks — Product Catalog</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    
<style>
    /* Scope the layout wrapper to prevent sidebar squeezing */
    .catalog-grid-wrapper {
        width: 100%;
        max-width: 1000px; /* Reduced max-width to keep the grid compact */
        margin: 0 auto;
        padding: 0 10px;
        box-sizing: border-box;
    }
    
    /* Category Tabs Styling */
    .tabs-container {
        display: flex;
        gap: 12px;
        margin-bottom: 25px;
        border-bottom: 1px solid var(--wood-light, #e0d5c1);
        padding-bottom: 10px;
    }
    .tab-btn {
        background: none;
        border: none;
        padding: 8px 20px;
        font-family: 'DM Sans', sans-serif;
        font-weight: 600;
        font-size: 0.9rem;
        color: var(--text-mid, #666);
        cursor: pointer;
        border-radius: 20px;
        transition: all 0.3s ease;
    }
    .tab-btn:hover {
        color: var(--wood-deep, #4a3319);
        background: var(--wood-pale, #fdfbf7);
    }
    .tab-btn.active {
        background: var(--wood-deep, #4a3319);
        color: white;
    }

    /* Fixed 3x3 Product Grid with Smaller Column Sizes */
    .product-grid {
        display: grid;
        /* Automatically sizes columns between 220px and 1fr to fit perfectly next to sidebars */
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 20px; /* Symmetrical gaps */
        margin-bottom: 50px;
        width: 100%;
    }

    /* Individual Product Card Styling (Sized Down) */
    .product-card {
        background: white;
        border: 1px solid var(--wood-light, #e4dcd0);
        border-radius: 10px;
        overflow: hidden;
        box-shadow: var(--shadow-sm, 0 2px 8px rgba(0,0,0,0.04));
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        display: flex;
        flex-direction: column;
        position: relative;
    }
    .product-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 16px rgba(74, 51, 25, 0.1);
    }

    /* Fixed Sized Image Display Box */
    .product-img-box {
        width: 100%;
        aspect-ratio: 1 / 1;
        background: linear-gradient(135deg, var(--wood-pale, #fdfbf7), var(--wood-light, #f5efe6));
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }
    .product-img-box img {
        width: 100%;
        height: 100%;
        object-fit: cover; /* Keeps image beautifully contained inside the box bounds */
        display: block;
    }

    /* Content Area inside the card */
    .product-info {
        padding: 15px; /* Slightly tighter padding for smaller look */
        display: flex;
        flex-direction: column;
        flex-grow: 1;
    }
    .product-title {
        font-family: 'Playfair Display', serif;
        font-size: 1.1rem; /* Scaled down header */
        color: var(--wood-deep, #4a3319);
        margin: 0 0 4px 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis; /* Prevents long names from stretching cards */
    }
    .product-price {
        font-family: 'Playfair Display', serif;
        font-size: 1.15rem;
        font-weight: 700;
        color: var(--gold, #b8860b);
        margin-bottom: 8px;
    }
    .stock-status {
        font-size: 0.78rem;
        color: var(--text-light, #888);
        margin-bottom: 12px;
    }

    /* Actions Setup */
    .card-actions {
        margin-top: auto;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .qty-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 8px;
    }
    .qty-row label {
        font-size: 0.8rem;
        color: var(--text-mid, #555);
    }
    .mini-qty-selector {
        display: flex;
        align-items: center;
        border: 1px solid var(--wood-light, #ccd);
        border-radius: 4px;
        overflow: hidden;
    }
    .mini-qty-btn {
        background: #fdfbf7;
        border: none;
        width: 24px;
        height: 24px;
        cursor: pointer;
        font-weight: bold;
    }
    .mini-qty-input {
        width: 30px;
        height: 24px;
        text-align: center;
        border: none;
        border-left: 1px solid var(--wood-light, #ccd);
        border-right: 1px solid var(--wood-light, #ccd);
        font-size: 0.8rem;
    }
</style>
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="app-container">
        <div class="main-content">

            <div class="page-header">
                <div class="wood-ornament"></div>
                <h2>Product Catalog</h2>
                <p>Handcrafted wooden products made with care and tradition.</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="msg-<?= $message['type']; ?>" style="margin-bottom:24px;">
                    ✓ <?= htmlspecialchars($message['text']); ?>
                    <a href="cart.php" style="margin-left:10px; color:var(--wood-med, #8b5a2b); font-weight:600;">View Cart →</a>
                </div>
            <?php endif; ?>

            <?php if (empty($products)): ?>
                <div class="card" style="max-width:500px; text-align:center; padding:48px; margin: 0 auto;">
                    <p style="color:var(--text-light, #888);">No products available yet.</p>
                </div>
            <?php else: ?>

                <div class="catalog-grid-wrapper">

                    <div class="tabs-container">
                        <button class="tab-btn active" onclick="filterCategory('all')">All Products</button>
                        <button class="tab-btn" onclick="filterCategory('rehal')">Rehal</button>
                        <button class="tab-btn" onclick="filterCategory('furniture')">Furniture</button>
                        <button class="tab-btn" onclick="filterCategory('others')">Others</button>
                    </div>

                    <div class="product-grid" id="catalog-grid">
                        <?php foreach ($products as $p): ?>
                        <div class="product-card" data-category="<?= htmlspecialchars($p['category']); ?>">
                            
                    <div class="product-img-box">
                        <?php if (!empty($p['image_path'])): ?>
                            <img src="data:image/jpeg;base64,<?= base64_encode($p['image_path']); ?>" alt="<?= htmlspecialchars($p['product_name']); ?>">
                        <?php else: ?>
                        <div style="font-size: 3.5rem; opacity: 0.8;">🪵</div>
                        <?php endif; ?>
                    </div>
                            <div class="product-info">
                                <h3 class="product-title" title="<?= htmlspecialchars($p['product_name']); ?>"><?= htmlspecialchars($p['product_name']); ?></h3>
                                <div class="product-price">RM <?= number_format($p['price'], 2); ?></div>
                                
                                <div class="stock-status">
                                    <?= $p['stock_quantity'] > 0 ? '✓ ' . $p['stock_quantity'] . ' units left' : '<span style="color:var(--danger, #dc3545);">Out of stock</span>'; ?>
                                </div>

                                <div class="card-actions">
                                    <?php if ($p['stock_quantity'] > 0): ?>
                                    <form method="POST" action="">
                                        <input type="hidden" name="product_id" value="<?= $p['product_id']; ?>">
                                        <input type="hidden" name="action" class="form-action-field" value="add_to_cart">
                                        
                                        <div class="qty-row">
                                            <label>Qty:</label>
                                            <div class="mini-qty-selector">
                                                <button type="button" class="mini-qty-btn" onclick="adjustQty(this, -1)">−</button>
                                                <input type="number" name="qty" class="mini-qty-input" value="1" min="1" max="<?= $p['stock_quantity']; ?>" readonly>
                                                <button type="button" class="mini-qty-btn" onclick="adjustQty(this, 1)">+</button>
                                            </div>
                                        </div>

                                        <div style="display:flex; flex-direction:column; gap:6px;">
                                            <button type="submit" class="btn-primary" style="justify-content:center; padding: 8px; font-size:0.85rem;" onclick="setAction(this, 'buy_now')">Buy Now</button>
                                            <button type="submit" class="btn-outline" style="justify-content:center; padding: 8px; font-size:0.85rem;" onclick="setAction(this, 'add_to_cart')">🛒 Add to Cart</button>
                                        </div>
                                    </form>
                                    <?php else: ?>
                                        <div style="background:#F8D7DA; color:#721C24; padding:6px 12px; border-radius:6px; font-weight:500; font-size:0.8rem; text-align:center;">Out of Stock</div>
                                    <?php endif; ?>
                                </div>

                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                </div> <?php endif; ?>

        </div>
    </div>

    <script>
    function filterCategory(category) {
        const buttons = document.querySelectorAll('.tab-btn');
        buttons.forEach(btn => btn.classList.remove('active'));
        event.currentTarget.classList.add('active');

        const cards = document.querySelectorAll('.product-card');
        cards.forEach(card => {
            const cardCat = card.getAttribute('data-category');
            if (category === 'all' || cardCat === category) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });
    }

    function adjustQty(button, delta) {
        const input = button.parentNode.querySelector('.mini-qty-input');
        const max = parseInt(input.max) || 99;
        const currentVal = parseInt(input.value) || 1;
        input.value = Math.min(max, Math.max(1, currentVal + delta));
    }

    function setAction(button, actionValue) {
        const form = button.closest('form');
        form.querySelector('.form-action-field').value = actionValue;
    }
    </script>
</body>
</html>