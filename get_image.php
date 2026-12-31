<?php
// get_image.php — Serves custom wood/color preview images from tbl_wood_images.
require 'db_connect.php';

if (isset($_GET['preview'])) {
    $preview_name = trim((string)$_GET['preview']);

    if ($preview_name !== '') {
        $stmt = $conn->prepare("SELECT image_type, image_data FROM tbl_wood_images WHERE preview_name = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $preview_name);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $stmt->bind_result($type, $data);
                $stmt->fetch();
                $stmt->close();

                if (!empty($data)) {
                    $safe_type = in_array($type, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)
                        ? $type
                        : 'image/jpeg';
                    header("Content-Type: " . $safe_type);
                    header("Cache-Control: public, max-age=3600");
                    echo $data;
                    exit();
                }
            } else {
                $stmt->close();
            }
        }
    }
}

// Clean inline SVG placeholder in KayuWorks warm wood tones
$label = isset($_GET['preview']) ? htmlspecialchars(trim((string)$_GET['preview']), ENT_QUOTES, 'UTF-8') : 'Custom Rehal';
header("Content-Type: image/svg+xml; charset=utf-8");
header("Cache-Control: no-cache");
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<svg xmlns="http://www.w3.org/2000/svg" width="600" height="450" viewBox="0 0 600 450">
  <defs>
    <linearGradient id="bg" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#F6F0E8"/>
      <stop offset="100%" stop-color="#E7DDD0"/>
    </linearGradient>
  </defs>
  <rect width="600" height="450" fill="url(#bg)"/>
  <rect x="24" y="24" width="552" height="402" rx="16" fill="none" stroke="#C59B5F" stroke-opacity="0.35" stroke-width="2" stroke-dasharray="8 8"/>
  <g transform="translate(300, 185)" fill="none" stroke="#7A4E2F" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" opacity="0.75">
    <path d="M-40 20 L0 -25 L40 20"/>
    <path d="M-48 12 L0 42 L48 12"/>
    <line x1="0" y1="-25" x2="0" y2="42" stroke-opacity="0.4"/>
  </g>
  <text x="300" y="268" text-anchor="middle" font-family="Georgia, serif" font-size="22" font-weight="bold" fill="#2A1A13">Preview Image</text>
  <text x="300" y="298" text-anchor="middle" font-family="system-ui, sans-serif" font-size="14" fill="#7A6558"><?= $label; ?> — Coming Soon</text>
</svg>
