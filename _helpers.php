<?php
// _helpers.php — Shared security, pricing, and rendering utilities for KayuWorks.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Ensures the current visitor is authenticated and exists in tbl_user.
 */
function require_login(mysqli $conn): int {
    if (!isset($_SESSION['user_id'])) {
        header("Location: index.php");
        exit();
    }

    $user_id = intval($_SESSION['user_id']);
    $stmt = $conn->prepare("SELECT user_id, full_name, role FROM tbl_user WHERE user_id = ? LIMIT 1");
    if (!$stmt) {
        header("Location: index.php?error=session_expired");
        exit();
    }

    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $user = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$user) {
        session_unset();
        session_destroy();
        header("Location: index.php?error=session_expired");
        exit();
    }

    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];

    return intval($user['user_id']);
}

/**
 * Ensures the current visitor is an authenticated Admin.
 */
function require_admin(mysqli $conn): int {
    $user_id = require_login($conn);
    if (($_SESSION['role'] ?? '') !== 'Admin') {
        header("Location: index.php");
        exit();
    }
    return $user_id;
}

/**
 * Verifies a password against a bcrypt/argon hash or legacy plaintext password.
 * Upgrades legacy plaintext passwords to password_hash() transparently.
 */
function verify_user_password(mysqli $conn, array $user_row, string $plain): bool {
    $stored = (string)($user_row['password'] ?? '');
    if ($stored === '') {
        return false;
    }

    if (password_verify($plain, $stored)) {
        return true;
    }

    // Legacy plaintext fallback — automatically upgrade to secure hash on match
    if (hash_equals($stored, $plain)) {
        $new_hash = password_hash($plain, PASSWORD_DEFAULT);
        $uid = intval($user_row['user_id'] ?? 0);
        if ($uid > 0 && $new_hash) {
            $stmt = $conn->prepare("UPDATE tbl_user SET password = ? WHERE user_id = ?");
            if ($stmt) {
                $stmt->bind_param("si", $new_hash, $uid);
                $stmt->execute();
                $stmt->close();
            }
        }
        return true;
    }

    return false;
}

/**
 * Single source of truth for custom rehal pricing (RM 1 per non-space character).
 */
function calculate_custom_rehal_price(string $size_label, string $wood_label, string $engraving_text): array {
    $size_prices = [
        'A4 Size Standard' => 40.00,
        'A3 Size Large'    => 50.00,
    ];
    $wood_prices = [
        'Rubber Wood'         => 0.00,
        'PVC Wood'            => 10.00,
        'Premium Teak (Jati)' => 15.00,
    ];

    $size_price = $size_prices[$size_label] ?? 40.00;
    $wood_price = $wood_prices[$wood_label] ?? 0.00;

    $compact_text = preg_replace('/\s+/u', '', trim($engraving_text));
    if ($compact_text === null) {
        $compact_text = '';
    }
    $letter_count = function_exists('mb_strlen')
        ? mb_strlen($compact_text, 'UTF-8')
        : strlen($compact_text);
    $engraving_price = $letter_count * 1.00;

    $total = $size_price + $wood_price + $engraving_price;

    return [
        'size_price'      => $size_price,
        'wood_price'      => $wood_price,
        'letter_count'    => $letter_count,
        'engraving_price' => $engraving_price,
        'total'           => $total,
    ];
}

/**
 * Returns total quantity of items in a user's shopping cart.
 */
function get_cart_count(mysqli $conn, int $user_id): int {
    $stmt = $conn->prepare("SELECT COALESCE(SUM(quantity), 0) AS total_qty FROM tbl_cart WHERE user_id = ?");
    if (!$stmt) {
        return 0;
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    return intval($row['total_qty'] ?? 0);
}

/**
 * Builds up to 2 uppercase initials from a full name.
 */
function get_user_initials(string $name): string {
    $name = trim($name);
    if ($name === '') {
        return 'KW';
    }
    $parts = preg_split('/\s+/', $name);
    $initials = '';
    foreach ($parts as $word) {
        if ($word !== '') {
            $initials .= strtoupper(substr($word, 0, 1));
        }
        if (strlen($initials) >= 2) {
            break;
        }
    }
    return $initials !== '' ? $initials : 'KW';
}

/**
 * Handles both filename paths and binary BLOB image data from tbl_product.image_path.
 */
function render_product_image_src($image_path): ?string {
    if (empty($image_path)) {
        return null;
    }
    if (is_string($image_path) && strlen($image_path) < 255 && !preg_match('/[\x00-\x1F\x7F]/', $image_path)) {
        if (preg_match('/^[\w\-\.\/\s]+\.(jpg|jpeg|png|webp|gif)$/i', trim($image_path))) {
            return trim($image_path);
        }
    }
    return 'data:image/jpeg;base64,' . base64_encode($image_path);
}

/**
 * Maps an order status to a semantic badge CSS class.
 */
function status_badge_class(string $status): string {
    switch ($status) {
        case 'Delivered':
        case 'Completed':
        case 'Approved':
            return 'badge-success';
        case 'Shipped':
            return 'badge-info';
        case 'Cancelled':
        case 'Rejected':
            return 'badge-danger';
        case 'Processing':
        case 'Paid':
        default:
            return 'badge-warning';
    }
}

/**
 * Safe HTML escaping shorthand.
 */
function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
