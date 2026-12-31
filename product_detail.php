<?php
session_start();
require 'db_connect.php';
require_once '_helpers.php';

$user_id = require_login($conn);
$message = null;

// --- ADD TO CART / BUY NOW PROCESSING ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $product_id = intval($_POST['product_id'] ?? 0);
    $qty        = max(1, intval($_POST['qty'] ?? 1));
    $action     = $_POST['action'] === 'buy_now' ? 'buy_now' : 'add_to_cart';

    // Check product stock first
    $p_stmt = $conn->prepare("SELECT product_name, stock_quantity FROM tbl_product WHERE product_id = ? LIMIT 1");
    $p_stmt->bind_param("i", $product_id);
    $p_stmt->execute();
    $p_res = $p_stmt->get_result();
    $product = $p_res ? $p_res->fetch_assoc() : null;
    $p_stmt->close();

    if (!$product) {
        $message = ['type' => 'error', 'text' => 'Product not found.'];
    } elseif (intval($product['stock_quantity']) <= 0) {
        $message = ['type' => 'error', 'text' => 'Sorry, this product is currently out of stock.'];
    } else {
        $stock = intval($product['stock_quantity']);
        $c_stmt = $conn->prepare("SELECT cart_id, quantity FROM tbl_cart WHERE user_id = ? AND product_id = ? LIMIT 1");
        $c_stmt->bind_param("ii", $user_id, $product_id);
        $c_stmt->execute();
        $c_res = $c_stmt->get_result();
        $existing = $c_res ? $c_res->fetch_assoc() : null;
        $c_stmt->close();

        $capped = false;
        if ($existing) {
            $new_qty = intval($existing['quantity']) + $qty;
            if ($new_qty > $stock) {
                $new_qty = $stock;
                $capped = true;
            }
            $u_stmt = $conn->prepare("UPDATE tbl_cart SET quantity = ? WHERE cart_id = ? AND user_id = ?");
            $cart_id = intval($existing['cart_id']);
            $u_stmt->bind_param("iii", $new_qty, $cart_id, $user_id);
            $u_stmt->execute();
            $u_stmt->close();
        } else {
            if ($qty > $stock) {
                $qty = $stock;
                $capped = true;
            }
            $i_stmt = $conn->prepare("INSERT INTO tbl_cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
            $i_stmt->bind_param("iii", $user_id, $product_id, $qty);
            $i_stmt->execute();
            $i_stmt->close();
        }

        if ($action === 'buy_now') {
            header("Location: checkout.php");
            exit();
        }

        if ($capped) {
            $message = [
                'type' => 'info',
                'text' => "Cart quantity for \"{$product['product_name']}\" adjusted to the maximum available stock ({$stock} units)."
            ];
        } else {
            $message = [
                'type' => 'success',
                'text' => "Added \"{$product['product_name']}\" to your cart."
            ];
        }
    }
}

// --- Fetch all products ---
$products = [];
$cat_counts = ['all' => 0, 'rehal' => 0, 'furniture' => 0, 'others' => 0];
$res = $conn->query("SELECT product_id, product_name, price, stock_quantity, category, image_path FROM tbl_product ORDER BY product_id ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $cat = !empty($row['category']) ? strtolower(trim($row['category'])) : 'others';
        if (!in_array($cat, ['rehal', 'furniture', 'others'], true)) {
            $cat = 'others';
        }
        $row['category'] = $cat;
        $cat_counts['all']++;
        $cat_counts[$cat]++;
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
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="app-container">
        <main class="main-content">
            <div class="content-inner">

                <div class="page-header page-header-row">
                    <div>
                        <div class="wood-ornament"></div>
                        <h2>Product Catalog</h2>
                        <p>Handcrafted wooden pieces shaped with patience and tradition.</p>
                    </div>
                    <a href="custom_order.php" class="btn-outline">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 19l7-7 3 3-7 7-3-3z"/><path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"/></svg>
                        Customize a Rehal
                    </a>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="msg-<?= e($message['type']); ?>">
                        <span><?= e($message['text']); ?></span>
                        <?php if ($message['type'] !== 'error'): ?>
                            <a href="cart.php">View Cart →</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($products)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/></svg>
                        </div>
                        <h3>No Products Yet</h3>
                        <p>Our craftsmen are preparing new pieces. Please check back soon or create a custom order.</p>
                        <a href="custom_order.php" class="btn-primary">Design Custom Rehal</a>
                    </div>
                <?php else: ?>

                    <div class="table-toolbar" style="margin-bottom: 22px;">
                        <div class="pill-tabs" role="tablist">
                            <button type="button" class="pill-tab active" onclick="filterCategory(this, 'all')">
                                All <span class="tab-count"><?= $cat_counts['all']; ?></span>
                            </button>
                            <button type="button" class="pill-tab" onclick="filterCategory(this, 'rehal')">
                                Rehal <span class="tab-count"><?= $cat_counts['rehal']; ?></span>
                            </button>
                            <button type="button" class="pill-tab" onclick="filterCategory(this, 'furniture')">
                                Furniture <span class="tab-count"><?= $cat_counts['furniture']; ?></span>
                            </button>
                            <button type="button" class="pill-tab" onclick="filterCategory(this, 'others')">
                                Others <span class="tab-count"><?= $cat_counts['others']; ?></span>
                            </button>
                        </div>

                        <div class="search-box">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            <input type="search" id="catalog-search" placeholder="Search products..." oninput="applyCatalogFilters()">
                        </div>
                    </div>

                    <div class="product-grid" id="catalog-grid">
                        <?php foreach ($products as $p):
                            $img_src = render_product_image_src($p['image_path']);
                            $stock = intval($p['stock_quantity']);
                        ?>
                        <article class="product-card"
                                 data-category="<?= e($p['category']); ?>"
                                 data-name="<?= e(strtolower($p['product_name'])); ?>">
                            <div class="product-img-box">
                                <span class="product-cat-tag"><?= e($p['category']); ?></span>
                                <?php if ($img_src): ?>
                                    <img src="<?= e($img_src); ?>" alt="<?= e($p['product_name']); ?>" loading="lazy">
                                <?php else: ?>
                                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" opacity="0.45"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
                                <?php endif; ?>
                            </div>

                            <div class="product-info">
                                <h3 class="product-title" title="<?= e($p['product_name']); ?>"><?= e($p['product_name']); ?></h3>

                                <div class="product-price-row">
                                    <span class="product-price">RM <?= number_format($p['price'], 2); ?></span>
                                    <?php if ($stock > 5): ?>
                                        <span class="badge badge-success badge-no-dot"><?= $stock; ?> in stock</span>
                                    <?php elseif ($stock > 0): ?>
                                        <span class="badge badge-warning badge-no-dot">Only <?= $stock; ?> left</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger badge-no-dot">Sold out</span>
                                    <?php endif; ?>
                                </div>

                                <div class="card-actions">
                                    <?php if ($stock > 0): ?>
                                        <form method="POST" action="product_detail.php">
                                            <input type="hidden" name="product_id" value="<?= intval($p['product_id']); ?>">
                                            <input type="hidden" name="action" class="form-action-field" value="add_to_cart">

                                            <div class="qty-row">
                                                <span>Quantity</span>
                                                <div class="qty-selector">
                                                    <button type="button" class="qty-btn" onclick="adjustQty(this, -1)" aria-label="Decrease quantity">−</button>
                                                    <input type="number" name="qty" class="qty-input" value="1" min="1" max="<?= $stock; ?>" readonly>
                                                    <button type="button" class="qty-btn" onclick="adjustQty(this, 1)" aria-label="Increase quantity">+</button>
                                                </div>
                                            </div>

                                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 10px;">
                                                <button type="submit" class="btn-outline btn-sm" onclick="setAction(this, 'add_to_cart')">Add to Cart</button>
                                                <button type="submit" class="btn-primary btn-sm" onclick="setAction(this, 'buy_now')">Buy Now</button>
                                            </div>
                                        </form>
                                    <?php else: ?>
                                        <button type="button" class="btn-outline btn-sm btn-block" disabled style="opacity:0.55; cursor:not-allowed;">Out of Stock</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                        <?php endforeach; ?>
                    </div>

                    <div id="catalog-no-match" class="empty-state" style="display:none; margin-top:20px;">
                        <h3>No matching products</h3>
                        <p>Try a different search keyword or category filter.</p>
                    </div>

                <?php endif; ?>

            </div>
        </main>
    </div>

    <script>
    let activeCategory = 'all';

    function filterCategory(btn, category) {
        activeCategory = category;
        document.querySelectorAll('.pill-tab').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        applyCatalogFilters();
    }

    function applyCatalogFilters() {
        const searchInput = document.getElementById('catalog-search');
        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const cards = document.querySelectorAll('#catalog-grid .product-card');
        let visibleCount = 0;

        cards.forEach(card => {
            const cat = card.getAttribute('data-category');
            const name = card.getAttribute('data-name') || '';
            const matchesCat = (activeCategory === 'all' || cat === activeCategory);
            const matchesSearch = (query === '' || name.includes(query));

            if (matchesCat && matchesSearch) {
                card.style.display = 'flex';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        const noMatch = document.getElementById('catalog-no-match');
        if (noMatch) {
            noMatch.style.display = visibleCount === 0 ? 'block' : 'none';
        }
    }

    function adjustQty(button, delta) {
        const input = button.parentNode.querySelector('.qty-input');
        const max = parseInt(input.max, 10) || 99;
        const currentVal = parseInt(input.value, 10) || 1;
        input.value = Math.min(max, Math.max(1, currentVal + delta));
    }

    function setAction(button, actionValue) {
        const form = button.closest('form');
        form.querySelector('.form-action-field').value = actionValue;
    }
    </script>
</body>
</html>
