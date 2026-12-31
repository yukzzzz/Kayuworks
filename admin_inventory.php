<?php
session_start();
require 'db_connect.php';
require_once '_helpers.php';

require_admin($conn);

$message = null;

// ==========================================
// 1. STANDARD PRODUCT ACTIONS
// ==========================================

// --- DELETE product ---
if (isset($_GET['delete'])) {
    $pid  = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM tbl_product WHERE product_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $pid);
        if ($stmt->execute()) {
            $message = ['type' => 'success', 'text' => 'Product deleted successfully.'];
        } else {
            $message = ['type' => 'error', 'text' => 'Delete failed: this product may be referenced by existing orders.'];
        }
        $stmt->close();
    }
}

// --- ADD new product ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $name     = trim($_POST['product_name'] ?? '');
    $stock    = max(0, intval($_POST['stock'] ?? 0));
    $price    = max(0, floatval($_POST['price'] ?? 0));
    $category = in_array($_POST['category'] ?? '', ['rehal', 'furniture', 'others'], true) ? $_POST['category'] : 'others';

    $img_binary = null;
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        if (in_array($_FILES['product_image']['type'], $allowed_types, true)) {
            $img_binary = file_get_contents($_FILES['product_image']['tmp_name']);
        }
    }

    $stmt = $conn->prepare("INSERT INTO tbl_product (product_name, stock_quantity, price, category, image_path) VALUES (?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("sidss", $name, $stock, $price, $category, $img_binary);
        if ($stmt->execute()) {
            $message = ['type' => 'success', 'text' => "Product \"{$name}\" added successfully."];
        } else {
            $message = ['type' => 'error', 'text' => 'Failed to add product.'];
        }
        $stmt->close();
    }
}

// --- EDIT / UPDATE product (supports optional image replacement) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    $pid      = intval($_POST['product_id'] ?? 0);
    $name     = trim($_POST['product_name'] ?? '');
    $stock    = max(0, intval($_POST['stock'] ?? 0));
    $price    = max(0, floatval($_POST['price'] ?? 0));
    $category = in_array($_POST['category'] ?? '', ['rehal', 'furniture', 'others'], true) ? $_POST['category'] : 'others';

    $new_img_binary = null;
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        if (in_array($_FILES['product_image']['type'], $allowed_types, true)) {
            $new_img_binary = file_get_contents($_FILES['product_image']['tmp_name']);
        }
    }

    if ($new_img_binary !== null) {
        $stmt = $conn->prepare("UPDATE tbl_product SET product_name = ?, stock_quantity = ?, price = ?, category = ?, image_path = ? WHERE product_id = ?");
        $stmt->bind_param("sidssi", $name, $stock, $price, $category, $new_img_binary, $pid);
    } else {
        $stmt = $conn->prepare("UPDATE tbl_product SET product_name = ?, stock_quantity = ?, price = ?, category = ? WHERE product_id = ?");
        $stmt->bind_param("sidsi", $name, $stock, $price, $category, $pid);
    }

    if ($stmt) {
        if ($stmt->execute()) {
            $message = ['type' => 'success', 'text' => 'Product updated successfully.'];
        } else {
            $message = ['type' => 'error', 'text' => 'Failed to update product.'];
        }
        $stmt->close();
    }
}

// ==========================================
// 2. COMBINATION PREVIEW IMAGE ACTIONS
// ==========================================

// --- DELETE preview image ---
if (isset($_GET['delete_preview'])) {
    $p_name = trim((string)$_GET['delete_preview']);
    $stmt = $conn->prepare("DELETE FROM tbl_wood_images WHERE preview_name = ?");
    if ($stmt) {
        $stmt->bind_param("s", $p_name);
        if ($stmt->execute()) {
            $message = ['type' => 'success', 'text' => "Preview image for \"{$p_name}\" deleted."];
        } else {
            $message = ['type' => 'error', 'text' => 'Delete failed.'];
        }
        $stmt->close();
    }
}

// --- UPLOAD / REPLACE preview image ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_preview_image') {
    $preview_name = trim($_POST['preview_name'] ?? '');
    if ($preview_name !== '' && isset($_FILES['preview_image']) && $_FILES['preview_image']['error'] === UPLOAD_ERR_OK) {
        $img_type = $_FILES['preview_image']['type'];
        $allowed  = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        if (in_array($img_type, $allowed, true)) {
            $img_data = file_get_contents($_FILES['preview_image']['tmp_name']);
            $stmt = $conn->prepare("REPLACE INTO tbl_wood_images (preview_name, image_type, image_data) VALUES (?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("sss", $preview_name, $img_type, $img_data);
                if ($stmt->execute()) {
                    $message = ['type' => 'success', 'text' => "Preview image for \"{$preview_name}\" saved."];
                } else {
                    $message = ['type' => 'error', 'text' => 'Upload failed.'];
                }
                $stmt->close();
            }
        } else {
            $message = ['type' => 'error', 'text' => 'Please upload a valid PNG, JPG, or WEBP image.'];
        }
    } else {
        $message = ['type' => 'error', 'text' => 'Please select a valid image file and combination name.'];
    }
}

// ==========================================
// 3. FETCH DATA
// ==========================================
$edit_product = null;
if (isset($_GET['edit'])) {
    $pid  = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT product_id, product_name, stock_quantity, price, category FROM tbl_product WHERE product_id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("i", $pid);
        $stmt->execute();
        $res = $stmt->get_result();
        $edit_product = $res ? $res->fetch_assoc() : null;
        $stmt->close();
    }
}

$products = [];
$res = $conn->query("SELECT product_id, product_name, stock_quantity, price, category, image_path FROM tbl_product ORDER BY product_id ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) $products[] = $row;
}

$preview_images = [];
$res = $conn->query("SELECT preview_name, image_type, image_data FROM tbl_wood_images ORDER BY preview_name ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) $preview_images[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks Admin — Inventory</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include '_nav_admin.php'; ?>

    <div class="app-container">
        <main class="main-content">
            <div class="content-inner">

                <div class="page-header page-header-row">
                    <div>
                        <div class="wood-ornament"></div>
                        <h2>Manage Inventory</h2>
                        <p>Control standard catalog items and custom rehal wood/color previews.</p>
                    </div>
                    <button type="button" class="btn-primary" onclick="openModal('add-modal')">+ Add Product</button>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="msg-<?= e($message['type']); ?>">
                        <?= e($message['text']); ?>
                    </div>
                <?php endif; ?>

                <!-- Standard Products Toolbar -->
                <div class="table-toolbar">
                    <h3 class="card-title">Standard Products (<?= count($products); ?>)</h3>
                    <div class="search-box">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="search" id="inv-search" placeholder="Search products..." oninput="filterInventory()">
                    </div>
                </div>

                <div class="table-wrapper" style="margin-bottom: 40px;">
                    <table id="inv-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Image</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Stock</th>
                                <th>Price</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($products)): ?>
                                <tr><td colspan="7" class="table-empty">No standard products found. Click "+ Add Product" to create one.</td></tr>
                            <?php else: ?>
                                <?php foreach ($products as $p):
                                    $img_src = render_product_image_src($p['image_path']);
                                    $stock   = intval($p['stock_quantity']);
                                    $stock_cls = $stock === 0 ? 'badge-danger' : ($stock < 5 ? 'badge-warning' : 'badge-success');
                                ?>
                                <tr data-search="<?= e(strtolower($p['product_name'] . ' ' . ($p['category'] ?? 'others'))); ?>">
                                    <td><strong style="color:var(--accent-text);">#<?= str_pad($p['product_id'], 2, '0', STR_PAD_LEFT); ?></strong></td>
                                    <td>
                                        <div style="width:46px; height:46px; border-radius:8px; overflow:hidden; background:var(--wood-pale); border:1px solid var(--wood-border); display:flex; align-items:center; justify-content:center;">
                                            <?php if ($img_src): ?>
                                                <img src="<?= e($img_src); ?>" alt="<?= e($p['product_name']); ?>" style="width:100%; height:100%; object-fit:cover;">
                                            <?php else: ?>
                                                <span class="text-muted" style="font-size:0.65rem;">None</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td style="font-weight:600; color:var(--text-primary);"><?= e($p['product_name']); ?></td>
                                    <td><span class="badge badge-neutral badge-no-dot" style="text-transform:capitalize;"><?= e($p['category'] ?? 'others'); ?></span></td>
                                    <td><span class="badge <?= $stock_cls; ?>"><?= $stock; ?> units</span></td>
                                    <td class="font-display tabular-nums" style="font-weight:700; color:var(--accent-text);">RM <?= number_format($p['price'], 2); ?></td>
                                    <td style="text-align:right; white-space:nowrap;">
                                        <a href="admin_inventory.php?edit=<?= intval($p['product_id']); ?>" class="btn-outline btn-sm" style="margin-right:6px;">Edit</a>
                                        <a href="admin_inventory.php?delete=<?= intval($p['product_id']); ?>" class="btn-danger-outline btn-sm" onclick="return confirm('Delete this product?');">Delete</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Color & Wood Combination Previews -->
                <div class="table-toolbar">
                    <div>
                        <h3 class="card-title">Color &amp; Wood Preview Images</h3>
                        <p class="text-muted" style="font-size:0.84rem;">Link uploaded photos to custom rehal combinations shown in the configurator.</p>
                    </div>
                    <button type="button" class="btn-gold btn-sm" onclick="openModal('upload-preview-modal')">+ Upload Preview Image</button>
                </div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Combination Name (Identifier)</th>
                                <th>Preview Image</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($preview_images)): ?>
                                <tr><td colspan="3" class="table-empty">No combination preview images uploaded yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($preview_images as $w): ?>
                                <tr>
                                    <td style="font-weight:600; color:var(--text-primary);"><?= e($w['preview_name']); ?></td>
                                    <td>
                                        <?php if (!empty($w['image_data'])): ?>
                                            <img src="data:<?= e($w['image_type']); ?>;base64,<?= base64_encode($w['image_data']); ?>" alt="<?= e($w['preview_name']); ?>" style="width:92px; height:64px; object-fit:cover; border-radius:8px; border:1px solid var(--wood-border);">
                                        <?php else: ?>
                                            <span class="text-muted" style="font-size:0.8rem;">Missing</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align:right;">
                                        <a href="admin_inventory.php?delete_preview=<?= urlencode($w['preview_name']); ?>" class="btn-danger-outline btn-sm" onclick="return confirm('Delete this combination preview image?');">Delete</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </main>
    </div>

    <!-- Add Product Modal -->
    <div class="modal-overlay" id="add-modal" onclick="if(event.target===this)closeModal('add-modal')">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Add New Product</h3>
                <button type="button" class="modal-close" onclick="closeModal('add-modal')" aria-label="Close">×</button>
            </div>
            <form method="POST" action="admin_inventory.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="product_name" placeholder="e.g. Classic Wooden Rehal" required>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category" required>
                        <option value="rehal">Rehal</option>
                        <option value="furniture">Furniture</option>
                        <option value="others" selected>Others</option>
                    </select>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group">
                        <label>Stock Quantity</label>
                        <input type="number" name="stock" placeholder="20" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Price (RM)</label>
                        <input type="number" name="price" placeholder="55.00" step="0.01" min="0" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Product Image</label>
                    <input type="file" name="product_image" accept="image/png, image/jpeg, image/jpg, image/webp">
                </div>
                <div style="display:flex; gap:10px; margin-top:20px;">
                    <button type="submit" class="btn-primary" style="flex:1;">Add Product</button>
                    <button type="button" class="btn-outline" style="flex:1;" onclick="closeModal('add-modal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div class="modal-overlay <?= $edit_product ? 'open' : ''; ?>" id="edit-modal" onclick="if(event.target===this)window.location='admin_inventory.php'">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Edit Product</h3>
                <a href="admin_inventory.php" class="modal-close" style="text-decoration:none;" aria-label="Close">×</a>
            </div>
            <form method="POST" action="admin_inventory.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="product_id" value="<?= intval($edit_product['product_id'] ?? 0); ?>">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="product_name" value="<?= e($edit_product['product_name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <?php $current_cat = $edit_product['category'] ?? 'others'; ?>
                    <select name="category" required>
                        <option value="rehal" <?= $current_cat === 'rehal' ? 'selected' : ''; ?>>Rehal</option>
                        <option value="furniture" <?= $current_cat === 'furniture' ? 'selected' : ''; ?>>Furniture</option>
                        <option value="others" <?= $current_cat === 'others' ? 'selected' : ''; ?>>Others</option>
                    </select>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group">
                        <label>Stock Quantity</label>
                        <input type="number" name="stock" value="<?= e($edit_product['stock_quantity'] ?? 0); ?>" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Price (RM)</label>
                        <input type="number" name="price" value="<?= e($edit_product['price'] ?? 0); ?>" step="0.01" min="0" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Replace Image <span class="text-muted" style="font-weight:400;">(optional)</span></label>
                    <input type="file" name="product_image" accept="image/png, image/jpeg, image/jpg, image/webp">
                    <span class="helper-text">Leave empty to keep the current product photo.</span>
                </div>
                <div style="display:flex; gap:10px; margin-top:20px;">
                    <button type="submit" class="btn-primary" style="flex:1;">Save Changes</button>
                    <a href="admin_inventory.php" class="btn-outline" style="flex:1;">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Upload Preview Modal -->
    <div class="modal-overlay" id="upload-preview-modal" onclick="if(event.target===this)closeModal('upload-preview-modal')">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Upload Combination Preview</h3>
                <button type="button" class="modal-close" onclick="closeModal('upload-preview-modal')" aria-label="Close">×</button>
            </div>
            <form method="POST" action="admin_inventory.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload_preview_image">
                <div class="form-group">
                    <label>Exact Combination Name</label>
                    <input type="text" name="preview_name" list="combo_presets" placeholder="e.g. White Rubber Wood" required>
                    <datalist id="combo_presets">
                        <option value="Maroon Rubber Wood">
                        <option value="White Rubber Wood">
                        <option value="Brown Rubber Wood">
                        <option value="Maroon PVC Wood">
                        <option value="White PVC Wood">
                        <option value="Brown PVC Wood">
                        <option value="Maroon Premium Teak (Jati)">
                        <option value="White Premium Teak (Jati)">
                        <option value="Brown Premium Teak (Jati)">
                    </datalist>
                    <span class="helper-text">Format: <strong>[Color] [Wood Type]</strong> to link automatically with the custom studio.</span>
                </div>
                <div class="form-group">
                    <label>Select Image File</label>
                    <input type="file" name="preview_image" accept="image/png, image/jpeg, image/jpg, image/webp" required>
                </div>
                <div style="display:flex; gap:10px; margin-top:20px;">
                    <button type="submit" class="btn-gold" style="flex:1;">Upload Image</button>
                    <button type="button" class="btn-outline" style="flex:1;" onclick="closeModal('upload-preview-modal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function filterInventory() {
        const query = (document.getElementById('inv-search').value || '').trim().toLowerCase();
        document.querySelectorAll('#inv-table tbody tr[data-search]').forEach(row => {
            row.style.display = row.getAttribute('data-search').includes(query) ? '' : 'none';
        });
    }
    </script>
</body>
</html>
