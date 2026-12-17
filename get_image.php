<?php
// get_image.php
require 'db_connect.php';

if (isset($_GET['preview'])) {
    $preview_name = $_GET['preview'];
    
    // Updated to search for preview_name instead of wood_name
    $stmt = $conn->prepare("SELECT image_type, image_data FROM tbl_wood_images WHERE preview_name = ?");
    $stmt->bind_param("s", $preview_name);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($type, $data);
        $stmt->fetch();
        
        header("Content-Type: " . $type);
        echo $data;
        exit;
    }
    $stmt->close();
}

// Fallback placeholder
header("Content-Type: image/jpeg");
readfile("default-placeholder.jpg");
?>