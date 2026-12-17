<?php 
session_start();
require 'db_connect.php';

$error = "";

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email    = $_POST['email'];
    $password = $_POST['password'];
    $mode     = $_POST['mode'] ?? 'customer'; // 'customer' or 'admin'

    $sql    = "SELECT * FROM tbl_user WHERE email = '$email' AND password = '$password'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $_SESSION['user_id']   = $row['user_id'];
        $_SESSION['full_name'] = $row['full_name'];
        $_SESSION['role']      = $row['role'];

        if ($mode === 'admin') {
            // Only allow Admin role through admin login
            if ($row['role'] === 'Admin') {
                header("Location: admin_dashboard.php");
            } else {
                $error = "This account does not have admin access.";
                session_destroy();
            }
        } else {
            // Customer login
            if ($row['role'] === 'Customer') {
                header("Location: dashboard.php");
            } else {
                header("Location: _nav_admin.php");
            }
        }
        exit();
    } else {
        $error = "Invalid email or password. Please try again.";
    }
}

// Determine which form to show based on ?mode=admin
$mode = isset($_GET['mode']) && $_GET['mode'] === 'admin' ? 'admin' : 'customer';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks — <?= $mode === 'admin' ? 'Admin Login' : 'Login'; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* --- FOOLPROOF BACKGROUND OVERRIDE --- */
        .auth-page {
            /* This forces the image over whatever is in style.css */
            background: url('background.png') center center no-repeat fixed !important;
            background-size: cover !important;
        }
        /* ------------------------------------- */

        .mode-tabs {
            display: flex;
            background: var(--wood-pale);
            border-radius: 8px;
            padding: 4px;
            margin-bottom: 28px;
        }
        .mode-tab {
            flex: 1;
            text-align: center;
            padding: 9px;
            border-radius: 6px;
            font-weight: 500;
            font-size: 0.9rem;
            cursor: pointer;
            text-decoration: none;
            color: var(--text-light);
            transition: var(--transition);
        }
        .mode-tab.active {
            background: white;
            color: var(--wood-deep);
            font-weight: 600;
            box-shadow: 0 1px 4px rgba(0,0,0,0.1);
        }
        .admin-notice {
            background: rgba(201,169,110,0.12);
            border: 1px solid rgba(201,169,110,0.4);
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 0.83rem;
            color: var(--wood-med);
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
    </style>
</head>
<body>
    <div class="auth-page">
        <div class="auth-card">
            <div class="auth-brand">KAYUWORKS</div>
            <p class="auth-subtitle">Handcrafted Wood &amp; Rehal</p>

            <div class="mode-tabs">
                <a href="index.php" class="mode-tab <?= $mode === 'customer' ? 'active' : ''; ?>">Customer Login</a>
                <a href="index.php?mode=admin" class="mode-tab <?= $mode === 'admin' ? 'active' : ''; ?>">🔒 Admin Login</a>
            </div>

            <?php if ($mode === 'admin'): ?>
                <div class="admin-notice">🔐 Admin access only. Your account must have administrator privileges.</div>
            <?php else: ?>
                <h2 style="text-align:center; margin-bottom:20px;">Welcome Back</h2>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="msg-error">⚠ <?= htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form action="index.php?mode=<?= $mode; ?>" method="POST">
                <input type="hidden" name="mode" value="<?= $mode; ?>">

                <div class="form-group">
                    <label><?= $mode === 'admin' ? 'Admin Email' : 'Email Address'; ?></label>
                    <input type="email" name="email" placeholder="your@email.com" required autofocus>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>

                <div style="text-align: right; margin-top: -10px; margin-bottom: 20px;">
                    <a href="forgot_password.php" style="font-size: 0.85rem; color: var(--wood-med); text-decoration: none; font-weight: 500;">Forgot Password?</a>
                </div>

                <button type="submit" class="btn-primary" style="width:100%;justify-content:center;">
                    <?= $mode === 'admin' ? '🔒 Sign In as Admin' : 'Sign In'; ?>
                </button>
            </form>

            <?php if ($mode === 'customer'): ?>
            <div class="auth-links">
                Don't have an account? <a href="register.php">Create one here</a>
            </div>
            <?php else: ?>
            <div class="auth-links">
                Not an admin? <a href="index.php">Customer login here</a>
            </div>
            <?php endif; ?>

        </div>
    </div>
</body>
</html>