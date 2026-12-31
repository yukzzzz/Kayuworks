<?php
session_start();
require 'db_connect.php';
require_once '_helpers.php';

$admin_id = require_admin($conn);

$message = null;

// --- HANDLE CRUD OPERATIONS (all prepared statements) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // 1. ADD NEW ADMIN
    if ($action === 'add_admin') {
        $name     = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone_num'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        if ($name === '' || $email === '' || strlen($password) < 6) {
            $message = ['type' => 'error', 'text' => 'Name, email, and a password of at least 6 characters are required.'];
        } else {
            $check = $conn->prepare("SELECT user_id FROM tbl_user WHERE email = ? LIMIT 1");
            $check->bind_param("s", $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $message = ['type' => 'error', 'text' => 'That email address is already registered.'];
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $role   = 'Admin';
                $ins = $conn->prepare("INSERT INTO tbl_user (full_name, email, password, phone_num, role) VALUES (?, ?, ?, ?, ?)");
                $ins->bind_param("sssss", $name, $email, $hashed, $phone, $role);
                if ($ins->execute()) {
                    $message = ['type' => 'success', 'text' => "New admin account created for {$name}."];
                } else {
                    $message = ['type' => 'error', 'text' => 'Error creating admin account.'];
                }
                $ins->close();
            }
            $check->close();
        }
    }

    // 2. EDIT EXISTING USER
    elseif ($action === 'edit_user') {
        $edit_id = intval($_POST['user_id'] ?? 0);
        $name    = trim($_POST['full_name'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $phone   = trim($_POST['phone_num'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $role    = (($_POST['role'] ?? 'Customer') === 'Admin') ? 'Admin' : 'Customer';

        if ($name === '' || $email === '') {
            $message = ['type' => 'error', 'text' => 'Full name and email address are required.'];
        } else {
            $dup = $conn->prepare("SELECT user_id FROM tbl_user WHERE email = ? AND user_id != ? LIMIT 1");
            $dup->bind_param("si", $email, $edit_id);
            $dup->execute();
            $dup->store_result();

            if ($dup->num_rows > 0) {
                $message = ['type' => 'error', 'text' => 'Another user already uses that email address.'];
            } else {
                $upd = $conn->prepare("UPDATE tbl_user SET full_name = ?, email = ?, phone_num = ?, address = ?, role = ? WHERE user_id = ?");
                $upd->bind_param("sssssi", $name, $email, $phone, $address, $role, $edit_id);
                if ($upd->execute()) {
                    $message = ['type' => 'success', 'text' => 'User details updated successfully.'];
                } else {
                    $message = ['type' => 'error', 'text' => 'Error updating user details.'];
                }
                $upd->close();
            }
            $dup->close();
        }
    }

    // 3. DELETE USER
    elseif ($action === 'delete_user') {
        $delete_id = intval($_POST['user_id'] ?? 0);

        if ($delete_id === $admin_id) {
            $message = ['type' => 'error', 'text' => 'You cannot delete your own active session account.'];
        } else {
            $del = $conn->prepare("DELETE FROM tbl_user WHERE user_id = ?");
            if ($del) {
                $del->bind_param("i", $delete_id);
                if ($del->execute()) {
                    $message = ['type' => 'success', 'text' => 'User deleted successfully.'];
                } else {
                    $message = ['type' => 'error', 'text' => 'Cannot delete user because they have existing orders or messages linked to their account.'];
                }
                $del->close();
            }
        }
    }
}

// --- FETCH ALL USERS ---
$users = [];
$res = $conn->query("SELECT user_id, full_name, email, phone_num, address, role FROM tbl_user ORDER BY role ASC, full_name ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) $users[] = $row;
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
                        <h2>Manage Users</h2>
                        <p>View customers, edit details, or provision new administrator accounts.</p>
                    </div>
                    <button type="button" onclick="openModal('addAdminModal')" class="btn-gold">+ Add Admin</button>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="msg-<?= e($message['type']); ?>">
                        <?= e($message['text']); ?>
                    </div>
                <?php endif; ?>

                <div class="table-toolbar">
                    <div class="text-muted" style="font-size:0.86rem; font-weight:600;"><?= count($users); ?> registered account(s)</div>
                    <div class="search-box">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="search" id="user-search" placeholder="Search name or email..." oninput="filterUsers()">
                    </div>
                </div>

                <div class="table-wrapper">
                    <table id="users-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Phone</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u):
                                $uid = intval($u['user_id']);
                            ?>
                            <tr data-search="<?= e(strtolower($u['full_name'] . ' ' . $u['email'] . ' ' . $u['role'])); ?>">
                                <td><strong style="color:var(--accent-text);">#<?= $uid; ?></strong></td>
                                <td style="font-weight:600; color:var(--text-primary);"><?= e($u['full_name']); ?></td>
                                <td class="text-secondary"><?= e($u['email']); ?></td>
                                <td>
                                    <span class="badge <?= $u['role'] === 'Admin' ? 'badge-gold' : 'badge-neutral'; ?> badge-no-dot">
                                        <?= e($u['role']); ?>
                                    </span>
                                </td>
                                <td class="text-muted"><?= e($u['phone_num'] ?: '—'); ?></td>
                                <td style="text-align:right; white-space:nowrap;">
                                    <button type="button"
                                            class="btn-outline btn-sm"
                                            style="margin-right:6px;"
                                            data-id="<?= $uid; ?>"
                                            data-name="<?= e($u['full_name']); ?>"
                                            data-email="<?= e($u['email']); ?>"
                                            data-phone="<?= e($u['phone_num'] ?? ''); ?>"
                                            data-address="<?= e($u['address'] ?? ''); ?>"
                                            data-role="<?= e($u['role']); ?>"
                                            onclick="openEditUserModal(this)">Edit</button>

                                    <?php if ($uid !== $admin_id): ?>
                                        <form method="POST" action="admin_users.php" onsubmit="return confirm('Delete this user account? This action cannot be undone.');" style="display:inline;">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?= $uid; ?>">
                                            <button type="submit" class="btn-danger-outline btn-sm">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </main>
    </div>

    <!-- Add Admin Modal -->
    <div id="addAdminModal" class="modal-overlay" onclick="if(event.target===this)closeModal('addAdminModal')">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Create Admin Account</h3>
                <button type="button" class="modal-close" onclick="closeModal('addAdminModal')" aria-label="Close">×</button>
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
                    <input type="text" name="phone_num" placeholder="+60 12-345 6789">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="At least 6 characters" minlength="6" required>
                </div>
                <div style="display:flex; gap:10px; margin-top:20px;">
                    <button type="submit" class="btn-gold" style="flex:1;">Create Admin</button>
                    <button type="button" class="btn-outline" style="flex:1;" onclick="closeModal('addAdminModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div id="editUserModal" class="modal-overlay" onclick="if(event.target===this)closeModal('editUserModal')">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Edit User Details</h3>
                <button type="button" class="modal-close" onclick="closeModal('editUserModal')" aria-label="Close">×</button>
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
                <div style="display:flex; gap:10px; margin-top:20px;">
                    <button type="submit" class="btn-primary" style="flex:1;">Save Changes</button>
                    <button type="button" class="btn-outline" style="flex:1;" onclick="closeModal('editUserModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function openEditUserModal(btn) {
        document.getElementById('edit_user_id').value   = btn.getAttribute('data-id');
        document.getElementById('edit_full_name').value = btn.getAttribute('data-name');
        document.getElementById('edit_email').value     = btn.getAttribute('data-email');
        document.getElementById('edit_phone_num').value = btn.getAttribute('data-phone');
        document.getElementById('edit_address').value   = btn.getAttribute('data-address');
        document.getElementById('edit_role').value      = btn.getAttribute('data-role');
        openModal('editUserModal');
    }

    function filterUsers() {
        const query = (document.getElementById('user-search').value || '').trim().toLowerCase();
        document.querySelectorAll('#users-table tbody tr[data-search]').forEach(row => {
            row.style.display = row.getAttribute('data-search').includes(query) ? '' : 'none';
        });
    }
    </script>
</body>
</html>
