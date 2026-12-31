<?php
session_start();
require 'db_connect.php';
require_once '_helpers.php';

$user_id = require_login($conn);

$profile_msg  = null;
$password_msg = null;

// --- HANDLE FORM SUBMIT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'update_profile';

    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $phone_num = trim($_POST['phone_num'] ?? '');
        $address   = trim($_POST['address'] ?? '');

        if ($full_name === '' || $email === '') {
            $profile_msg = ['type' => 'error', 'text' => 'Full name and email address are required.'];
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $profile_msg = ['type' => 'error', 'text' => 'Please enter a valid email address.'];
        } else {
            $email_check = $conn->prepare("SELECT user_id FROM tbl_user WHERE email = ? AND user_id != ? LIMIT 1");
            $email_check->bind_param("si", $email, $user_id);
            $email_check->execute();
            $email_check->store_result();

            if ($email_check->num_rows > 0) {
                $profile_msg = ['type' => 'error', 'text' => 'That email address is already in use by another account.'];
            } else {
                $stmt = $conn->prepare("UPDATE tbl_user SET full_name = ?, email = ?, phone_num = ?, address = ? WHERE user_id = ?");
                $stmt->bind_param("ssssi", $full_name, $email, $phone_num, $address, $user_id);
                if ($stmt->execute()) {
                    $_SESSION['full_name'] = $full_name;
                    $profile_msg = ['type' => 'success', 'text' => 'Profile details saved successfully.'];
                } else {
                    $profile_msg = ['type' => 'error', 'text' => 'Something went wrong. Please try again.'];
                }
                $stmt->close();
            }
            $email_check->close();
        }
    } elseif ($action === 'change_password') {
        $current_pw = (string)($_POST['current_password'] ?? '');
        $new_pw     = (string)($_POST['new_password'] ?? '');
        $confirm_pw = (string)($_POST['confirm_password'] ?? '');

        $pw_stmt = $conn->prepare("SELECT user_id, password FROM tbl_user WHERE user_id = ? LIMIT 1");
        $pw_stmt->bind_param("i", $user_id);
        $pw_stmt->execute();
        $pw_row = $pw_stmt->get_result()->fetch_assoc();
        $pw_stmt->close();

        if (!$pw_row || !verify_user_password($conn, $pw_row, $current_pw)) {
            $password_msg = ['type' => 'error', 'text' => 'Your current password is incorrect.'];
        } elseif (strlen($new_pw) < 6) {
            $password_msg = ['type' => 'error', 'text' => 'New password must be at least 6 characters long.'];
        } elseif ($new_pw !== $confirm_pw) {
            $password_msg = ['type' => 'error', 'text' => 'New passwords do not match.'];
        } else {
            $hashed = password_hash($new_pw, PASSWORD_DEFAULT);
            $u_stmt = $conn->prepare("UPDATE tbl_user SET password = ? WHERE user_id = ?");
            $u_stmt->bind_param("si", $hashed, $user_id);
            if ($u_stmt->execute()) {
                $password_msg = ['type' => 'success', 'text' => 'Your password has been updated securely.'];
            } else {
                $password_msg = ['type' => 'error', 'text' => 'Unable to update password right now.'];
            }
            $u_stmt->close();
        }
    }
}

// --- FETCH LATEST USER DATA ---
$stmt = $conn->prepare("SELECT full_name, email, phone_num, address, role FROM tbl_user WHERE user_id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$initials = get_user_initials($user['full_name'] ?? 'Customer');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks — My Profile</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .profile-grid {
            display: grid;
            grid-template-columns: 1.2fr 0.9fr;
            gap: 24px;
            align-items: start;
        }
        @media (max-width: 960px) {
            .profile-grid {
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

                <div class="page-header">
                    <div class="wood-ornament"></div>
                    <h2>My Profile</h2>
                    <p>Manage your personal details, shipping address, and account password.</p>
                </div>

                <div class="profile-grid">
                    <!-- Profile Information Card -->
                    <div class="card">
                        <div style="display:flex; align-items:center; gap:18px; margin-bottom:24px; padding-bottom:20px; border-bottom:1px solid var(--wood-border);">
                            <div style="width:66px; height:66px; border-radius:50%; background:linear-gradient(135deg, var(--gold), var(--walnut-600)); display:flex; align-items:center; justify-content:center; font-size:1.45rem; font-weight:700; color:#fff; flex-shrink:0;">
                                <?= e($initials); ?>
                            </div>
                            <div>
                                <div class="font-display" style="font-size:1.25rem; font-weight:700; color:var(--text-primary);"><?= e($user['full_name']); ?></div>
                                <div style="display:flex; align-items:center; gap:8px; margin-top:4px;">
                                    <span class="badge badge-gold badge-no-dot"><?= e($user['role'] ?? 'Customer'); ?> Account</span>
                                    <span class="text-muted" style="font-size:0.82rem;"><?= e($user['email']); ?></span>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($profile_msg)): ?>
                            <div class="msg-<?= e($profile_msg['type']); ?>">
                                <?= e($profile_msg['text']); ?>
                            </div>
                        <?php endif; ?>

                        <form action="profile.php" method="POST">
                            <input type="hidden" name="action" value="update_profile">

                            <div class="form-group">
                                <label for="prof-name">Full Name</label>
                                <input id="prof-name" type="text" name="full_name" value="<?= e($user['full_name']); ?>" placeholder="Enter your full name" required>
                            </div>

                            <div class="form-group">
                                <label for="prof-email">Email Address</label>
                                <input id="prof-email" type="email" name="email" value="<?= e($user['email']); ?>" placeholder="Enter your email" required>
                            </div>

                            <div class="form-group">
                                <label for="prof-phone">Phone Number</label>
                                <input id="prof-phone" type="text" name="phone_num" value="<?= e($user['phone_num'] ?? ''); ?>" placeholder="+60 12-345 6789">
                            </div>

                            <div class="form-group">
                                <label for="prof-address">Default Delivery Address</label>
                                <textarea id="prof-address" name="address" rows="3" placeholder="No. XX, Jalan XX, Taman XX, Poskod City, State"><?= e($user['address'] ?? ''); ?></textarea>
                            </div>

                            <button type="submit" class="btn-primary">Save Changes</button>
                        </form>
                    </div>

                    <!-- Security / Password Card -->
                    <div class="card">
                        <h3 class="card-title">Change Password</h3>
                        <p class="card-subtitle">Keep your account secure with a strong password.</p>

                        <?php if (!empty($password_msg)): ?>
                            <div class="msg-<?= e($password_msg['type']); ?>">
                                <?= e($password_msg['text']); ?>
                            </div>
                        <?php endif; ?>

                        <form action="profile.php" method="POST">
                            <input type="hidden" name="action" value="change_password">

                            <div class="form-group">
                                <label for="pw-current">Current Password</label>
                                <div class="input-wrap has-toggle">
                                    <span class="input-icon">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                    </span>
                                    <input id="pw-current" type="password" name="current_password" placeholder="Enter current password" required>
                                    <button type="button" class="password-toggle" onclick="togglePassword(this)" aria-label="Show password">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="pw-new">New Password</label>
                                <div class="input-wrap has-toggle">
                                    <span class="input-icon">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                                    </span>
                                    <input id="pw-new" type="password" name="new_password" placeholder="At least 6 characters" minlength="6" required>
                                    <button type="button" class="password-toggle" onclick="togglePassword(this)" aria-label="Show password">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="pw-confirm">Confirm New Password</label>
                                <div class="input-wrap has-toggle">
                                    <span class="input-icon">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><polyline points="20 6 9 17 4 12"/></svg>
                                    </span>
                                    <input id="pw-confirm" type="password" name="confirm_password" placeholder="Re-enter new password" minlength="6" required>
                                    <button type="button" class="password-toggle" onclick="togglePassword(this)" aria-label="Show password">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="btn-outline btn-block">Update Password</button>
                        </form>
                    </div>
                </div>

            </div>
        </main>
    </div>
</body>
</html>
