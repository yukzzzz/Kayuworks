<?php
session_start();
require 'db_connect.php';
require_once '_helpers.php';

$message   = null;
$step      = 1;
$email_val = "";
$name_val  = "";

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    unset($_SESSION['reset_email']);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Step 1: Verify both Email AND Full Name
    if (isset($_POST['verify_account'])) {
        $email     = trim($_POST['email'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $email_val = $email;
        $name_val  = $full_name;

        if ($email === '' || $full_name === '') {
            $message = ['type' => 'error', 'text' => 'Please enter both your email address and full name.'];
        } else {
            $stmt = $conn->prepare("SELECT user_id, email FROM tbl_user WHERE email = ? AND LOWER(TRIM(full_name)) = LOWER(TRIM(?)) LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("ss", $email, $full_name);
                $stmt->execute();
                $res = $stmt->get_result();
                $row = $res ? $res->fetch_assoc() : null;
                $stmt->close();

                if ($row) {
                    $_SESSION['reset_email'] = $row['email'];
                    $step = 2;
                } else {
                    $message = ['type' => 'error', 'text' => 'We could not find an account matching that email and full name.'];
                }
            } else {
                $message = ['type' => 'error', 'text' => 'Unable to verify account right now.'];
            }
        }
    }
    // Step 2: Update Password using session-stored reset_email
    elseif (isset($_POST['reset_password'])) {
        $reset_email = $_SESSION['reset_email'] ?? '';
        $new_pass    = (string)($_POST['new_password'] ?? '');
        $confirm     = (string)($_POST['confirm_password'] ?? '');

        if ($reset_email === '') {
            $step = 1;
            $message = ['type' => 'error', 'text' => 'Your reset session expired. Please verify your account again.'];
        } elseif (strlen($new_pass) < 6) {
            $step = 2;
            $message = ['type' => 'error', 'text' => 'Password must be at least 6 characters long.'];
        } elseif ($new_pass !== $confirm) {
            $step = 2;
            $message = ['type' => 'error', 'text' => 'Passwords do not match.'];
        } else {
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE tbl_user SET password = ? WHERE email = ?");
            if ($stmt) {
                $stmt->bind_param("ss", $hashed, $reset_email);
                if ($stmt->execute()) {
                    unset($_SESSION['reset_email']);
                    $message = ['type' => 'success', 'text' => 'Your password has been updated securely.'];
                    $step = 3;
                } else {
                    $message = ['type' => 'error', 'text' => 'Error updating password. Please try again.'];
                    $step = 2;
                }
                $stmt->close();
            } else {
                $message = ['type' => 'error', 'text' => 'Database error. Please try again.'];
                $step = 2;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks — Reset Password</title>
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
                <p class="auth-subtitle">Account Recovery</p>
            </div>

            <h2><?= $step === 3 ? 'Password Updated' : 'Reset Password'; ?></h2>
            <p class="auth-desc">
                <?php if ($step === 1): ?>
                    Verify your email and full name to set a new password.
                <?php elseif ($step === 2): ?>
                    Choose a strong new password for <?= e($_SESSION['reset_email'] ?? ''); ?>.
                <?php else: ?>
                    You can now sign in with your new password.
                <?php endif; ?>
            </p>

            <?php if (!empty($message)): ?>
                <div class="msg-<?= e($message['type']); ?>">
                    <?php if ($message['type'] === 'success'): ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
                    <?php else: ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <?php endif; ?>
                    <span><?= e($message['text']); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($step === 1): ?>
                <form action="forgot_password.php" method="POST">
                    <div class="form-group">
                        <label for="fp-email">Email Address</label>
                        <div class="input-wrap">
                            <span class="input-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                            </span>
                            <input id="fp-email" type="email" name="email" value="<?= e($email_val); ?>" placeholder="you@example.com" required autofocus>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="fp-name">Registered Full Name</label>
                        <div class="input-wrap">
                            <span class="input-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            </span>
                            <input id="fp-name" type="text" name="full_name" value="<?= e($name_val); ?>" placeholder="Full name on your account" required>
                        </div>
                    </div>

                    <button type="submit" name="verify_account" class="btn-primary btn-block" style="padding: 13px;">
                        Verify Account
                    </button>
                </form>

            <?php elseif ($step === 2): ?>
                <form action="forgot_password.php" method="POST">
                    <div class="form-group">
                        <label for="fp-new">New Password</label>
                        <div class="input-wrap has-toggle">
                            <span class="input-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </span>
                            <input id="fp-new" type="password" name="new_password" placeholder="At least 6 characters" minlength="6" required autofocus>
                            <button type="button" class="password-toggle" onclick="togglePassword(this)" aria-label="Show password">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="fp-confirm">Confirm New Password</label>
                        <div class="input-wrap has-toggle">
                            <span class="input-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            </span>
                            <input id="fp-confirm" type="password" name="confirm_password" placeholder="Re-enter new password" minlength="6" required>
                            <button type="button" class="password-toggle" onclick="togglePassword(this)" aria-label="Show password">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" name="reset_password" class="btn-primary btn-block" style="padding: 13px;">
                        Update Password
                    </button>
                </form>

            <?php elseif ($step === 3): ?>
                <a href="index.php" class="btn-primary btn-block" style="padding: 13px;">
                    Return to Sign In
                </a>
            <?php endif; ?>

            <?php if ($step !== 3): ?>
                <div class="auth-links">
                    Remembered your password? <a href="index.php">Back to sign in</a>
                </div>
            <?php endif; ?>
        </section>
    </main>
    <script src="script.js"></script>
</body>
</html>
