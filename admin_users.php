<?php
session_start();
require 'db_connect.php';

// Security: Admin only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: index.php");
    exit();
}

$message = "";

// --- HANDLE FORM SUBMISSIONS (CRUD OPERATIONS) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    
    // 1. ADD NEW ADMIN
    if ($_POST['action'] == 'add_admin') {
        $name = $conn->real_escape_string($_POST['full_name']);
        $email = $conn->real_escape_string($_POST['email']);
        $phone = $conn->real_escape_string($_POST['phone_num']);
        // Hash the password for security
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT); 
        
        // Check if email already exists
        $check = $conn->query("SELECT email FROM tbl_user WHERE email = '$email'");
        if ($check->num_rows > 0) {
            $message = ['type' => 'error', 'text' => 'Email is already registered.'];
        } else {
            $sql = "INSERT INTO tbl_user (full_name, email, password, phone_num, role) 
                    VALUES ('$name', '$email', '$password', '$phone', 'Admin')";
            if ($conn->query($sql)) {
                $message = ['type' => 'success', 'text' => 'New Admin account created successfully!'];
            } else {
                $message = ['type' => 'error', 'text' => 'Error creating admin: ' . $conn->error];
            }
        }
    }

    // 2. UPDATE EXISTING USER
    elseif ($_POST['action'] == 'edit_user') {
        $edit_id = intval($_POST['user_id']);
        $name = $conn->real_escape_string($_POST['full_name']);
        $email = $conn->real_escape_string($_POST['email']);
        $phone = $conn->real_escape_string($_POST['phone_num']);
        $address = $conn->real_escape_string($_POST['address']);
        $role = $conn->real_escape_string($_POST['role']);

        $sql = "UPDATE tbl_user SET 
                full_name = '$name', email = '$email', phone_num = '$phone', 
                address = '$address', role = '$role' 
                WHERE user_id = $edit_id";

        if ($conn->query($sql)) {
            $message = ['type' => 'success', 'text' => 'User details updated successfully!'];
        } else {
            $message = ['type' => 'error', 'text' => 'Error updating user: ' . $conn->error];
        }
    }

    // 3. DELETE USER
    elseif ($_POST['action'] == 'delete_user') {
        $delete_id = intval($_POST['user_id']);
        
        // Prevent admin from deleting themselves
        if ($delete_id == $_SESSION['user_id']) {
            $message = ['type' => 'error', 'text' => 'You cannot delete your own active session account.'];
        } else {
            // Attempt delete. (Note: May fail if user has foreign key constraints like existing orders)
            if ($conn->query("DELETE FROM tbl_user WHERE user_id = $delete_id")) {
                $message = ['type' => 'success', 'text' => 'User deleted successfully.'];
            } else {
                $message = ['type' => 'error', 'text' => 'Cannot delete user. They may have existing orders tied to their account.'];
            }
        }
    }
}

// --- FETCH ALL USERS ---
$users = [];
$res = $conn->query("SELECT * FROM tbl_user ORDER BY role ASC, full_name ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $users[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks Admin — Manage Users</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 30px; border-radius: 12px; width: 100%; max-width: 500px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--wood-pale); padding-bottom: 10px; }
        .modal-header h3 { font-family: 'Playfair Display', serif; color: var(--wood-deep); }
        .close-btn { cursor: pointer; font-size: 1.5rem; color: var(--text-light); border: none; background: none; }
        .action-btns { display: flex; gap: 8px; }
        .btn-small { padding: 4px 10px; font-size: 0.8rem; border-radius: 4px; cursor: pointer; border: none; }
        .btn-edit { background: #e2e8f0; color: #1e293b; }
        .btn-delete { background: #fee2e2; color: #b91c1c; }
    </style>
</head>
<body>
    <?php include '_nav_admin.php'; ?>

    <div class="app-container">
        <div class="main-content">

        <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; gap: 20px;">
            <div>
                <div class="wood-ornament"></div>
                <h2>Manage Users</h2>
                 <p style="margin-bottom: 0;">View customers, update details, or create new Admin accounts.</p>
            </div>
            <button onclick="openModal('addAdminModal')" class="btn-gold" style="padding: 8px 16px; font-size: 0.9rem; width: max-content; white-space: nowrap; flex-shrink: 0;">+ Admin</button>
        </div>

            <?php if (!empty($message)): ?>
                <div class="msg-<?= $message['type']; ?>" style="margin-bottom:20px;">
                    <?= $message['type'] === 'success' ? '✓ ' : '⚠ '; ?><?= htmlspecialchars($message['text']); ?>
                </div>
            <?php endif; ?>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Phone</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td><strong>#<?= $u['user_id']; ?></strong></td>
                            <td><?= htmlspecialchars($u['full_name']); ?></td>
                            <td><?= htmlspecialchars($u['email']); ?></td>
                            <td>
                                <?php if ($u['role'] === 'Admin'): ?>
                                    <span style="background:#FFF3CD;color:#856404;padding:4px 10px;border-radius:20px;font-size:0.75rem;font-weight:600;">Admin</span>
                                <?php else: ?>
                                    <span style="background:#E2E8F0;color:#475569;padding:4px 10px;border-radius:20px;font-size:0.75rem;font-weight:600;">Customer</span>
                                <?php endif; ?>
                            </td>
                            <td style="color:var(--text-light);"><?= htmlspecialchars($u['phone_num'] ?? '-'); ?></td>
                            <td class="action-btns">
                                <button class="btn-small btn-edit" onclick="openEditModal(
                                    <?= $u['user_id']; ?>, 
                                    '<?= htmlspecialchars(addslashes($u['full_name'])); ?>', 
                                    '<?= htmlspecialchars(addslashes($u['email'])); ?>', 
                                    '<?= htmlspecialchars(addslashes($u['phone_num'])); ?>', 
                                    '<?= htmlspecialchars(addslashes($u['address'])); ?>', 
                                    '<?= htmlspecialchars($u['role']); ?>'
                                )">Edit</button>

                                <form method="POST" action="admin_users.php" onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.');" style="display:inline;">
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="user_id" value="<?= $u['user_id']; ?>">
                                    <button type="submit" class="btn-small btn-delete">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>

    <div id="addAdminModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Create Admin Account</h3>
                <button class="close-btn" onclick="closeModal('addAdminModal')">×</button>
            </div>
            <form method="POST" action="admin_users.php">
                <input type="hidden" name="action" value="add_admin">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" required>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone_num">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" class="btn-gold" style="width: 100%; margin-top: 10px;">Create Admin</button>
            </form>
        </div>
    </div>

    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit User Details</h3>
                <button class="close-btn" onclick="closeModal('editUserModal')">×</button>
            </div>
            <form method="POST" action="admin_users.php">
                <input type="hidden" name="action" value="edit_user">
                <input type="hidden" name="user_id" id="edit_user_id">
                
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" id="edit_full_name" required>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" id="edit_email" required>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone_num" id="edit_phone_num">
                </div>
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" id="edit_address" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label>Account Role</label>
                    <select name="role" id="edit_role">
                        <option value="Customer">Customer</option>
                        <option value="Admin">Admin</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary" style="width: 100%; margin-top: 10px;">Save Changes</button>
            </form>
        </div>
    </div>

    <script>
        function openModal(id) {
            document.getElementById(id).style.display = 'flex';
        }

        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        // Fills the edit form with the selected user's data before showing the modal
        function openEditModal(id, name, email, phone, address, role) {
            document.getElementById('edit_user_id').value = id;
            document.getElementById('edit_full_name').value = name;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_phone_num').value = phone;
            document.getElementById('edit_address').value = address;
            document.getElementById('edit_role').value = role;
            
            openModal('editUserModal');
        }
    </script>
</body>
</html> 