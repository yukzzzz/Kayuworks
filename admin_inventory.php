<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: index.php"); exit();
}

$message = "";

// ==========================================
// 1. NORMAL PRODUCT ACTIONS
// ==========================================

// --- DELETE product ---
if (isset($_GET['delete'])) {
    $pid = intval($_GET['delete']);
    $sql = "DELETE FROM tbl_product WHERE product_id = $pid";
    if ($conn->query($sql) === TRUE) {
        $message = ['type' => 'success', 'text' => 'Product deleted successfully.'];
    } else {
        $message = ['type' => 'error', 'text' => 'Delete failed: ' . $conn->error];
    }
}

// --- ADD new product ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $name     = $_POST['product_name'];
    $stock    = intval($_POST['stock']);
    $price    = floatval($_POST['price']);
    $category = $_POST['category'];
    
    $img_binary = null; 
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] == UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        if (in_array($_FILES['product_image']['type'], $allowed_types)) {
            $img_binary = file_get_contents($_FILES["product_image"]["tmp_name"]);
        }
    }

    $stmt = $conn->prepare("INSERT INTO tbl_product (product_name, stock_quantity, price, category, image_path) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sidss", $name, $stock, $price, $category, $img_binary);
    if ($stmt->execute()) {
        $message = ['type' => 'success', 'text' => 'Product added successfully.'];
    } else {
        $message = ['type' => 'error', 'text' => 'Add failed: ' . $stmt->error];
    }
    $stmt->close();
}

// --- EDIT/UPDATE product ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'edit') {
    $pid      = intval($_POST['product_id']);
    $name     = $conn->real_escape_string($_POST['product_name']);
    $stock    = intval($_POST['stock']);
    $price    = floatval($_POST['price']);
    $category = $conn->real_escape_string($_POST['category']);
    
    $sql = "UPDATE tbl_product SET product_name='$name', stock_quantity=$stock, price=$price, category='$category' WHERE product_id=$pid";
    if ($conn->query($sql) === TRUE) {
        $message = ['type' => 'success', 'text' => 'Product updated successfully.'];
    } else {
        $message = ['type' => 'error', 'text' => 'Update failed: ' . $conn->error];
    }
}

// ==========================================
// 2. COMBINATION PREVIEW IMAGE ACTIONS
// ==========================================

// --- DELETE preview image ---
if (isset($_GET['delete_preview'])) {
    $p_name = $conn->real_escape_string($_GET['delete_preview']);
    $sql = "DELETE FROM tbl_wood_images WHERE preview_name = '$p_name'";
    if ($conn->query($sql) === TRUE) {
        $message = ['type' => 'success', 'text' => "Image for '$p_name' deleted successfully."];
    } else {
        $message = ['type' => 'error', 'text' => 'Delete failed: ' . $conn->error];
    }
}

// --- UPLOAD/REPLACE preview image ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'upload_preview_image') {
    $preview_name = trim($_POST['preview_name']);
    
    if (isset($_FILES['preview_image']) && $_FILES['preview_image']['error'] === UPLOAD_ERR_OK) {
        $img_type = $_FILES['preview_image']['type'];
        $img_data = file_get_contents($_FILES['preview_image']['tmp_name']);
        
        // REPLACE INTO will update the image if the preview_name already exists, or insert a new one if it doesn't
        $stmt = $conn->prepare("REPLACE INTO tbl_wood_images (preview_name, image_type, image_data) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $preview_name, $img_type, $img_data);
        
        if ($stmt->execute()) {
            $message = ['type' => 'success', 'text' => "Image for '$preview_name' updated successfully."];
        } else {
            $message = ['type' => 'error', 'text' => 'Upload failed: ' . $stmt->error];
        }
        $stmt->close();
    } else {
        $message = ['type' => 'error', 'text' => 'Please select a valid image file.'];
    }
}

// ==========================================
// 3. FETCH DATA FOR UI
// ==========================================

// Fetch edit target (Normal Product)
$edit_product = null;
if (isset($_GET['edit'])) {
    $pid = intval($_GET['edit']);
    $res = $conn->query("SELECT * FROM tbl_product WHERE product_id = $pid");
    if ($res && $res->num_rows > 0) {
        $edit_product = $res->fetch_assoc();
    }
}

// Fetch all normal products
$products = [];
$res = $conn->query("SELECT * FROM tbl_product ORDER BY product_id ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) $products[] = $row;
}

// Fetch all uploaded combination images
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
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:2000; align-items:center; justify-content:center; }
        .modal-overlay.open { display:flex; }
        .modal-box { background:white; border-radius:12px; padding:36px; width:100%; max-width:460px; box-shadow:0 20px 60px rgba(0,0,0,0.3); max-height: 90vh; overflow-y: auto;}
        .modal-box h3 { font-family:'Playfair Display',serif; color:var(--wood-deep); margin-bottom:20px; font-size:1.3rem; }
        .form-select { padding: 10px; border: 1px solid var(--wood-light, #ccd); border-radius: 4px; width: 100%; font-family: 'DM Sans', sans-serif; background: #fff; outline: none; }
        .section-divider { margin: 50px 0 20px 0; border-bottom: 2px solid var(--wood-pale); padding-bottom: 10px; font-family: 'Playfair Display', serif; color: var(--wood-deep); font-size: 1.5rem; }
        .helper-text { font-size: 0.85rem; color: #666; margin-top: 4px; display: block; line-height: 1.4; }
    </style>
</head>
<body>
    <?php include '_nav_admin.php'; ?>

    <div class="app-container">
        <div class="main-content">

            <div class="page-header">
                <div class="wood-ornament"></div>
                <h2>Manage Inventory</h2>
                <p>Manage standard products and upload custom combination preview images.</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="msg-<?= $message['type']; ?>" style="max-width:1000px; margin-bottom:20px;">
                    <?= $message['type']=='success' ? '✓ ' : '⚠ '; ?><?= htmlspecialchars($message['text']); ?>
                </div>
            <?php endif; ?>

            <div style="margin-bottom:20px; display: flex; justify-content: space-between; align-items: center; max-width: 1000px;">
                <h3 style="font-family: 'Playfair Display', serif; color: var(--wood-deep);">Standard Products</h3>
                <button class="btn-primary" onclick="document.getElementById('add-modal').classList.add('open')">+ Add Standard Product</button>
            </div>

            <div class="table-wrapper" style="max-width:1000px;">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Stock</th>
                            <th>Price</th>
                            <th style="text-align:center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)): ?>
                            <tr><td colspan="7" style="text-align:center; color:var(--text-light); padding:30px;">No standard products found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($products as $p): ?>
                            <tr>
                                <td><strong style="color:var(--wood-med);"><?= str_pad($p['product_id'], 2, '0', STR_PAD_LEFT); ?></strong></td>
                                
                                <td>
                                    <?php if (!empty($p['image_path'])): ?>
                                        <img src="data:image/jpeg;base64,<?= base64_encode($p['image_path']); ?>" alt="Product" style="width:40px; height:40px; object-fit:cover; border-radius:6px; border:1px solid #eee;">
                                    <?php else: ?>
                                        <span style="color:#aaa; font-size:0.8rem;">No Image</span>
                                    <?php endif; ?>
                                </td>

                                <td><?= htmlspecialchars($p['product_name']); ?></td>
                                <td><span style="background: var(--wood-pale); padding: 4px 10px; border-radius: 12px; font-size: 0.82rem; font-weight: 500; text-transform: capitalize; color: var(--wood-deep); border: 1px solid var(--wood-light);"><?= htmlspecialchars($p['category'] ?? 'others'); ?></span></td>
                                <td>
                                    <?php $low = $p['stock_quantity'] < 5; ?>
                                    <span style="<?= $low ? 'color:var(--danger);font-weight:600;' : ''; ?>"><?= $p['stock_quantity']; ?> units<?= $low ? ' ⚠' : ''; ?></span>
                                </td>
                                <td style="font-family:'Playfair Display',serif; font-weight:700; color:var(--wood-med);">RM <?= number_format($p['price'], 2); ?></td>
                                <td style="text-align:center;">
                                    <a href="admin_inventory.php?edit=<?= $p['product_id']; ?>" class="btn-outline" style="padding:6px 14px; font-size:0.83rem; margin-right:6px;">✏ Edit</a>
                                    <a href="admin_inventory.php?delete=<?= $p['product_id']; ?>" class="btn-outline" style="padding:6px 14px; font-size:0.83rem; color:var(--danger); border-color:var(--danger);" onclick="return confirm('Delete this product?')">🗑 Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="section-divider" style="max-width: 1000px;">Color & Wood Previews</div>
            
            <div style="margin-bottom:20px; display: flex; justify-content: space-between; align-items: center; max-width: 1000px;">
                <p style="color: var(--text-mid); font-size: 0.95rem; margin: 0; max-width: 70%;">
                    Upload images to show exactly what a specific color and wood type combination looks like.
                </p>
                <button class="btn-primary" onclick="document.getElementById('upload-preview-modal').classList.add('open')" style="background: var(--wood-med);">+ Upload Preview Image</button>
            </div>

            <div class="table-wrapper" style="max-width:1000px;">
                <table>
                    <thead>
                        <tr>
                            <th>Combination Name (Identifier)</th>
                            <th>Preview Image</th>
                            <th style="text-align:center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($preview_images)): ?>
                            <tr><td colspan="3" style="text-align:center; color:var(--text-light); padding:30px;">No combination preview images uploaded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($preview_images as $w): ?>
                            <tr>
                                <td style="font-weight: 600; color: var(--wood-deep);"><?= htmlspecialchars($w['preview_name']); ?></td>
                                
                                <td>
                                    <?php if (!empty($w['image_data'])): ?>
                                        <img src="data:<?= $w['image_type'] ?>;base64,<?= base64_encode($w['image_data']); ?>" alt="<?= htmlspecialchars($w['preview_name']); ?>" style="width:80px; height:60px; object-fit:cover; border-radius:6px; border:1px solid #ddd; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
                                    <?php else: ?>
                                        <span style="color:#aaa; font-size:0.8rem;">Broken Image</span>
                                    <?php endif; ?>
                                </td>

                                <td style="text-align:center;">
                                    <a href="admin_inventory.php?delete_preview=<?= urlencode($w['preview_name']); ?>" class="btn-outline" style="padding:6px 14px; font-size:0.83rem; color:var(--danger); border-color:var(--danger);" onclick="return confirm('Delete this combination preview image?')">🗑 Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>

    <div class="modal-overlay" id="add-modal" onclick="if(event.target===this)this.classList.remove('open')">
        <div class="modal-box">
            <h3>Add New Product</h3>
            <form method="POST" action="admin_inventory.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="product_name" placeholder="e.g. Classic Wooden Rehal" required>
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label>Product Category</label>
                    <select name="category" class="form-select" required>
                        <option value="rehal">Rehal</option>
                        <option value="furniture">Furniture</option>
                        <option value="others" selected>Others</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Stock Quantity</label>
                    <input type="number" name="stock" placeholder="e.g. 20" min="0" required>
                </div>
                <div class="form-group">
                    <label>Price (RM)</label>
                    <input type="number" name="price" placeholder="e.g. 55.00" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label>Product Image</label>
                    <input type="file" name="product_image" accept="image/png, image/jpeg, image/jpg" style="padding: 10px; border: 1px solid var(--wood-pale); border-radius: 4px; width: 100%;">
                </div>
                <div style="display:flex; gap:10px; margin-top:20px;">
                    <button type="submit" class="btn-primary" style="flex:1; justify-content:center;">Add Product</button>
                    <button type="button" class="btn-outline" style="flex:1; justify-content:center;" onclick="document.getElementById('add-modal').classList.remove('open')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay <?= $edit_product ? 'open' : ''; ?>" id="edit-modal" onclick="if(event.target===this)this.classList.remove('open')">
        <div class="modal-box">
            <h3>Edit Product</h3>
            <form method="POST" action="admin_inventory.php">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="product_id" value="<?= $edit_product['product_id'] ?? ''; ?>">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="product_name" value="<?= htmlspecialchars($edit_product['product_name'] ?? ''); ?>" required>
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label>Product Category</label>
                    <?php $current_cat = $edit_product['category'] ?? 'others'; ?>
                    <select name="category" class="form-select" required>
                        <option value="rehal" <?= $current_cat == 'rehal' ? 'selected' : ''; ?>>Rehal</option>
                        <option value="furniture" <?= $current_cat == 'furniture' ? 'selected' : ''; ?>>Furniture</option>
                        <option value="others" <?= $current_cat == 'others' ? 'selected' : ''; ?>>Others</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Stock Quantity</label>
                    <input type="number" name="stock" value="<?= $edit_product['stock_quantity'] ?? ''; ?>" min="0" required>
                </div>
                <div class="form-group">
                    <label>Price (RM)</label>
                    <input type="number" name="price" value="<?= $edit_product['price'] ?? ''; ?>" step="0.01" min="0" required>
                </div>
                <div style="display:flex; gap:10px; margin-top:20px;">
                    <button type="submit" class="btn-primary" style="flex:1; justify-content:center;">Save Changes</button>
                    <a href="admin_inventory.php" class="btn-outline" style="flex:1; text-align:center; padding:11px;">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="upload-preview-modal" onclick="if(event.target===this)this.classList.remove('open')">
        <div class="modal-box">
            <h3>Upload Combination Preview</h3>
            <form method="POST" action="admin_inventory.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload_preview_image">
                
                <div class="form-group">
                    <label>Exact Combination Name</label>
                    <input type="text" name="preview_name" list="combo_presets" placeholder="e.g. White Rubber Wood" required style="padding: 10px; width: 100%; box-sizing: border-box; border: 1px solid var(--wood-light); border-radius: 4px;">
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
                    <span class="helper-text">Type exactly: <b>[Color] [Wood Type]</b> to link automatically with the customer layout.</span>
                </div>
                
                <div class="form-group" style="margin-top: 15px;">
                    <label>Select Image File</label>
                    <input type="file" name="preview_image" accept="image/png, image/jpeg, image/jpg" required style="padding: 10px; border: 1px solid var(--wood-pale); border-radius: 4px; width: 100%; box-sizing: border-box;">
                </div>
                
                <div style="display:flex; gap:10px; margin-top:25px;">
                    <button type="submit" class="btn-primary" style="flex:1; justify-content:center; background: var(--wood-med);">Upload Image</button>
                    <button type="button" class="btn-outline" style="flex:1; justify-content:center;" onclick="document.getElementById('upload-preview-modal').classList.remove('open')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>