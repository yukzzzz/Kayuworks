<?php
session_start();
require 'db_connect.php';
require_once '_helpers.php';

$error = "";
$info  = "";

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}

if (isset($_GET['error']) && $_GET['error'] === 'session_expired') {
    $info = "Your session has expired. Please sign in again.";
}

$mode = (isset($_GET['mode']) && $_GET['mode'] === 'admin') ? 'admin' : 'customer';
$email_value = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email       = trim($_POST['email'] ?? '');
    $password    = (string)($_POST['password'] ?? '');
    $mode        = (($_POST['mode'] ?? 'customer') === 'admin') ? 'admin' : 'customer';
    $email_value = $email;

    if ($email === '' || $password === '') {
        $error = "Please enter both your email address and password.";
    } else {
        $stmt = $conn->prepare("SELECT user_id, full_name, email, password, role FROM tbl_user WHERE email = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res ? $res->fetch_assoc() : null;
            $stmt->close();

            if ($row && verify_user_password($conn, $row, $password)) {
                if ($mode === 'admin' && $row['role'] !== 'Admin') {
                    $error = "This account does not have administrator access.";
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id']   = intval($row['user_id']);
                    $_SESSION['full_name'] = $row['full_name'];
                    $_SESSION['role']      = $row['role'];

                    if ($row['role'] === 'Admin') {
                        header("Location: admin_dashboard.php");
                    } else {
                        header("Location: dashboard.php");
                    }
                    exit();
                }
            } else {
                $error = "Invalid email or password. Please try again.";
            }
        } else {
            $error = "Unable to process login right now. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks — <?= $mode === 'admin' ? 'Admin Login' : 'Sign In'; ?></title>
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

            <div class="mode-tabs" role="tablist">
                <a href="index.php" class="mode-tab <?= $mode === 'customer' ? 'active' : ''; ?>" role="tab" aria-selected="<?= $mode === 'customer' ? 'true' : 'false'; ?>">
                    Customer
                </a>
                <a href="index.php?mode=admin" class="mode-tab <?= $mode === 'admin' ? 'active' : ''; ?>" role="tab" aria-selected="<?= $mode === 'admin' ? 'true' : 'false'; ?>">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    Admin Portal
                </a>
            </div>

            <h2><?= $mode === 'admin' ? 'Administrator Sign In' : 'Welcome Back'; ?></h2>
            <p class="auth-desc">
                <?= $mode === 'admin' ? 'Sign in with an administrator account to manage KayuWorks.' : 'Sign in to browse handcrafted pieces and track your orders.'; ?>
            </p>

            <?php if ($info): ?>
                <div class="msg-info">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    <?= e($info); ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="msg-error">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <?= e($error); ?>
                </div>
            <?php endif; ?>

            <form action="index.php?mode=<?= $mode; ?>" method="POST">
                <input type="hidden" name="mode" value="<?= $mode; ?>">

                <div class="form-group">
                    <label for="login-email"><?= $mode === 'admin' ? 'Admin Email' : 'Email Address'; ?></label>
                    <div class="input-wrap">
                        <span class="input-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                        </span>
                        <input id="login-email" type="email" name="email" value="<?= e($email_value); ?>" placeholder="you@example.com" required autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label for="login-password">Password</label>
                    <div class="input-wrap has-toggle">
                        <span class="input-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </span>
                        <input id="login-password" type="password" name="password" placeholder="Enter your password" required>
                        <button type="button" class="password-toggle" onclick="togglePassword(this)" aria-label="Show password">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <div style="text-align: right; margin: -6px 0 20px;">
                    <a href="forgot_password.php" style="font-size: 0.82rem; color: var(--walnut-600); text-decoration: none; font-weight: 600;">Forgot password?</a>
                </div>

                <button type="submit" class="btn-primary btn-block" style="padding: 13px;">
                    <?= $mode === 'admin' ? 'Sign In to Admin Portal' : 'Sign In'; ?>
                </button>
            </form>

            <div class="auth-links">
                <?php if ($mode === 'customer'): ?>
                    New to KayuWorks? <a href="register.php">Create an account</a>
                <?php else: ?>
                    Looking for the store? <a href="index.php">Customer sign in</a>
                <?php endif; ?>
            </div>
        </section>
    </main>
    <script src="script.js"></script>
</body>
</html>
