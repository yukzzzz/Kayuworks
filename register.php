<?php
session_start();
require 'db_connect.php';
require_once '_helpers.php';

$message = null;
$fullname_val = "";
$email_val    = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullname = trim($_POST['fullname'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');

    $fullname_val = $fullname;
    $email_val    = $email;

    if ($fullname === '' || $email === '' || $password === '') {
        $message = ['type' => 'error', 'text' => 'All fields are required.'];
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = ['type' => 'error', 'text' => 'Please enter a valid email address.'];
    } elseif (strlen($password) < 6) {
        $message = ['type' => 'error', 'text' => 'Password must be at least 6 characters long.'];
    } elseif ($password !== $confirm) {
        $message = ['type' => 'error', 'text' => 'Passwords do not match.'];
    } else {
        $check = $conn->prepare("SELECT user_id FROM tbl_user WHERE email = ? LIMIT 1");
        if ($check) {
            $check->bind_param("s", $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $message = ['type' => 'error', 'text' => 'This email address is already registered.'];
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $role   = 'Customer';
                $insert = $conn->prepare("INSERT INTO tbl_user (full_name, email, password, role) VALUES (?, ?, ?, ?)");
                if ($insert) {
                    $insert->bind_param("ssss", $fullname, $email, $hashed, $role);
                    if ($insert->execute()) {
                        $message = ['type' => 'success', 'text' => 'Account created successfully! You can now sign in.'];
                        $fullname_val = "";
                        $email_val    = "";
                    } else {
                        $message = ['type' => 'error', 'text' => 'Could not create account. Please try again.'];
                    }
                    $insert->close();
                } else {
                    $message = ['type' => 'error', 'text' => 'Database error. Please try again.'];
                }
            }
            $check->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks — Create Account</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="auth-page">
        <section class="auth-card">
            <div class="auth-brand-wrap">
                <div class="auth-logo-mark">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
                </div>
                <div class="auth-brand">KAYUWORKS</div>
                <p class="auth-subtitle">Handcrafted Rehal &amp; Woodcraft</p>
            </div>

            <h2>Create Your Account</h2>
            <p class="auth-desc">Join KayuWorks to order bespoke rehal and handcrafted furniture.</p>

            <?php if (!empty($message)): ?>
                <div class="msg-<?= e($message['type']); ?>">
                    <?php if ($message['type'] === 'success'): ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
                    <?php else: ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <?php endif; ?>
                    <span><?= e($message['text']); ?></span>
                    <?php if ($message['type'] === 'success'): ?>
                        <a href="index.php">Sign in now</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form action="register.php" method="POST">
                <div class="form-group">
                    <label for="reg-name">Full Name</label>
                    <div class="input-wrap">
                        <span class="input-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </span>
                        <input id="reg-name" type="text" name="fullname" value="<?= e($fullname_val); ?>" placeholder="Ahmad Bin Ali" required autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label for="reg-email">Email Address</label>
                    <div class="input-wrap">
                        <span class="input-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                        </span>
                        <input id="reg-email" type="email" name="email" value="<?= e($email_val); ?>" placeholder="you@example.com" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="reg-password">Password</label>
                    <div class="input-wrap has-toggle">
                        <span class="input-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </span>
                        <input id="reg-password" type="password" name="password" placeholder="At least 6 characters" minlength="6" required>
                        <button type="button" class="password-toggle" onclick="togglePassword(this)" aria-label="Show password">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="reg-confirm">Confirm Password</label>
                    <div class="input-wrap has-toggle">
                        <span class="input-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        </span>
                        <input id="reg-confirm" type="password" name="confirm_password" placeholder="Re-enter your password" minlength="6" required>
                        <button type="button" class="password-toggle" onclick="togglePassword(this)" aria-label="Show password">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-primary btn-block" style="padding: 13px; margin-top: 6px;">
                    Create Account
                </button>
            </form>

            <div class="auth-links">
                Already have an account? <a href="index.php">Sign in here</a>
            </div>
        </section>
    </main>
    <script src="script.js"></script>
</body>
</html>
