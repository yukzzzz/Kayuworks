<?php 
session_start();
require 'db_connect.php'; // Connect to the database

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullname = $_POST['fullname'];
    $email = $_POST['email'];
    $password = $_POST['password']; // In a real system you would use password_hash(), keeping simple for FYP
    
    // Check if email already exists
    $check = "SELECT * FROM tbl_user WHERE email = '$email'";
    $result = $conn->query($check);
    
    if ($result->num_rows > 0) {
        $message = ['type' => 'error', 'text' => 'This email is already registered.'];
    } else {
        // Insert new user
        $sql = "INSERT INTO tbl_user (full_name, email, password, role) VALUES ('$fullname', '$email', '$password', 'Customer')";
        if ($conn->query($sql) === TRUE) {
            $message = ['type' => 'success', 'text' => 'Registration successful! You can now login.'];
        } else {
            $message = ['type' => 'error', 'text' => 'Error: ' . $conn->error];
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
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* --- FOOLPROOF BACKGROUND OVERRIDE --- */
        .auth-page {
            background: url('background.png') center center no-repeat fixed !important;
            background-size: cover !important;
        }
    </style>
</head>
<body>
    <div class="auth-page">
        <div class="auth-card">
            <div class="auth-brand">KAYUWORKS</div>
            <p class="auth-subtitle">Handcrafted Wood &amp; Rehal</p>
            <h2>Create Account</h2>

            <?php if (!empty($message)): ?>
                <div class="msg-<?= $message['type']; ?>">
                    <?= $message['type'] === 'error' ? '⚠ ' : '✓ '; ?><?= htmlspecialchars($message['text']); ?>
                    <?php if ($message['type'] === 'success'): ?>
                        <a href="index.php" style="color:var(--wood-med); font-weight:600; margin-left:6px;">Login here →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form action="register.php" method="POST">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="fullname" placeholder="Your Name" required>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="your@email.com" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Create a password" required>
                </div>
                <br>
                <button type="submit" class="btn-primary" style="width: 100%; justify-content: center;">Create Account</button>
            </form>

            <div class="auth-links">
                Already have an account? <a href="index.php">Sign in here</a>
            </div>
        </div>
    </div>
</body>
</html>