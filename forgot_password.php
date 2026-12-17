<?php 
session_start();
require 'db_connect.php';

$message = "";
$step = 1; // 1: Enter Email, 2: Reset Password, 3: Success
$email = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Step 1: Verify Email
    if (isset($_POST['verify_email'])) {
        $email = $_POST['email'];
        $check = "SELECT * FROM tbl_user WHERE email = '$email'";
        $result = $conn->query($check);
        
        if ($result->num_rows > 0) {
            $step = 2; // Move to enter new password
        } else {
            $message = ['type' => 'error', 'text' => 'We could not find an account with that email.'];
        }
    } 
    // Step 2: Update Password
    elseif (isset($_POST['reset_password'])) {
        $email = $_POST['email'];
        $new_password = $_POST['new_password'];
        
        // Update the password in the database
        $sql = "UPDATE tbl_user SET password = '$new_password' WHERE email = '$email'";
        
        if ($conn->query($sql) === TRUE) {
            $message = ['type' => 'success', 'text' => 'Your password has been successfully reset!'];
            $step = 3; // Move to success state
        } else {
            $message = ['type' => 'error', 'text' => 'Error updating password. Please try again.'];
            $step = 2; // Stay on reset page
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
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* --- FOOLPROOF BACKGROUND OVERRIDE --- */
        .auth-page {
            background: url('background.png') center center no-repeat fixed !important;
            background-size: cover !important;
        }
        /* ------------------------------------- */
    </style>
</head>
<body>
    <div class="auth-page">
        <div class="auth-card">
            <div class="auth-brand">KAYUWORKS</div>
            <p class="auth-subtitle">Password Recovery</p>
            <h2 style="margin-bottom: 20px;">Reset Password</h2>

            <?php if (!empty($message)): ?>
                <div class="msg-<?= $message['type']; ?>" style="margin-bottom: 20px;">
                    <?= $message['type'] === 'error' ? '⚠ ' : '✓ '; ?><?= htmlspecialchars($message['text']); ?>
                </div>
            <?php endif; ?>

            <?php if ($step === 1): ?>
                <p style="font-size: 0.9rem; color: var(--text-light); margin-bottom: 20px; line-height: 1.5;">
                    Enter the email address associated with your account, and we will let you choose a new password.
                </p>
                <form action="forgot_password.php" method="POST">
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" placeholder="your@email.com" value="<?= htmlspecialchars($email); ?>" required autofocus>
                    </div>
                    <button type="submit" name="verify_email" class="btn-primary" style="width:100%; justify-content:center;">Find Account</button>
                </form>

            <?php elseif ($step === 2): ?>
                <form action="forgot_password.php" method="POST">
                    <input type="hidden" name="email" value="<?= htmlspecialchars($email); ?>">
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" placeholder="Enter new password" required autofocus>
                    </div>
                    <button type="submit" name="reset_password" class="btn-primary" style="width:100%; justify-content:center;">Update Password</button>
                </form>

            <?php elseif ($step === 3): ?>
                <a href="index.php" class="btn-primary" style="width:100%; justify-content:center; text-align:center;">Return to Login</a>
            <?php endif; ?>

            <?php if ($step !== 3): ?>
                <div class="auth-links" style="margin-top: 20px;">
                    Remembered it? <a href="index.php">Back to Login</a>
                </div>
            <?php endif; ?>

        </div>
    </div>
</body>
</html>