<?php session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

require 'db_connect.php';

$user_id = intval($_SESSION['user_id']);

// Validate session user
$check = $conn->prepare("SELECT user_id FROM tbl_user WHERE user_id = ?");
$check->bind_param("i", $user_id);
$check->execute();
$check->store_result();
if ($check->num_rows === 0) {
    $check->close();
    session_destroy();
    header("Location: index.php?error=session_expired");
    exit();
}
$check->close();

$message = "";

// --- HANDLE FORM SUBMIT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone_num = trim($_POST['phone_num'] ?? '');
    $address   = trim($_POST['address'] ?? '');

    if (empty($full_name) || empty($email)) {
        $message = ['type' => 'error', 'text' => 'Full name and email are required.'];
    } else {
        // Check if email is taken by another user
        $email_check = $conn->prepare("SELECT user_id FROM tbl_user WHERE email = ? AND user_id != ?");
        $email_check->bind_param("si", $email, $user_id);
        $email_check->execute();
        $email_check->store_result();

        if ($email_check->num_rows > 0) {
            $message = ['type' => 'error', 'text' => 'That email address is already in use by another account.'];
        } else {
            $stmt = $conn->prepare("UPDATE tbl_user SET full_name = ?, email = ?, phone_num = ?, address = ? WHERE user_id = ?");
            $stmt->bind_param("ssssi", $full_name, $email, $phone_num, $address, $user_id);

            if ($stmt->execute()) {
                $_SESSION['full_name'] = $full_name;
                $message = ['type' => 'success', 'text' => 'Profile updated successfully!'];
            } else {
                $message = ['type' => 'error', 'text' => 'Something went wrong. Please try again.'];
            }
            $stmt->close();
        }
        $email_check->close();
    }
}

// --- FETCH LATEST USER DATA (after possible update) ---
$stmt = $conn->prepare("SELECT full_name, email, phone_num, address FROM tbl_user WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Build initials
$initials = '';
foreach (explode(' ', $user['full_name']) as $w) $initials .= strtoupper(substr($w, 0, 1));
$initials = substr($initials, 0, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks — My Profile</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="app-container">
        <div class="main-content">

            <div class="page-header">
                <div class="wood-ornament"></div>
                <h2>My Profile</h2>
                <p>Update your account information below.</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="msg-<?= $message['type']; ?>" style="max-width:580px; margin-bottom:20px;">
                    <?= $message['type'] === 'success' ? '✓' : '✕'; ?> <?= htmlspecialchars($message['text']); ?>
                </div>
            <?php endif; ?>

            <div style="max-width: 580px;">
                <div class="card">
                    <!-- Avatar -->
                    <div style="display:flex; align-items:center; gap:20px; margin-bottom:28px; padding-bottom:24px; border-bottom:1px solid var(--wood-pale);">
                        <div style="width:72px; height:72px; background:linear-gradient(135deg, var(--gold), var(--wood-warm)); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.6rem; font-weight:700; color:white; flex-shrink:0;">
                            <?= htmlspecialchars($initials); ?>
                        </div>
                        <div>
                            <div style="font-family:'Playfair Display',serif; font-size:1.2rem; font-weight:700; color:var(--wood-deep);"><?= htmlspecialchars($user['full_name']); ?></div>
                            <div style="color:var(--text-light); font-size:0.85rem; margin-top:2px;">Customer Account</div>
                        </div>
                    </div>

                    <form action="profile.php" method="POST">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="full_name"
                                   value="<?= htmlspecialchars($user['full_name']); ?>"
                                   placeholder="Enter your full name" required>
                        </div>

                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email"
                                   value="<?= htmlspecialchars($user['email']); ?>"
                                   placeholder="Enter your email" required>
                        </div>

                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="text" name="phone_num"
                                   value="<?= htmlspecialchars($user['phone_num'] ?? ''); ?>"
                                   placeholder="+60 12-345 6789">
                        </div>

                        <div class="form-group">
                            <label>Address</label>
                            <input type="text" name="address"
                                   value="<?= htmlspecialchars($user['address'] ?? ''); ?>"
                                   placeholder="Enter your address">
                        </div>

                        <div style="margin-top:24px;">
                            <button type="submit" class="btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</body>
</html>