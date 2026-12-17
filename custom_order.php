<?php
// custom_order.php
session_start();
require 'db_connect.php'; 

// Clear any pending custom orders if the user just loaded this page normally
if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_SESSION['custom_order_data'])) {
    unset($_SESSION['custom_order_data']);
}

// Simulating a logged-in customer for testing
$_SESSION['user_id'] = 1; 
$message = "";

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks — Custom Rehal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* ... (Your existing CSS layout, form-column, and hover tooltip code) ... */
        .custom-layout { display: flex; gap: 40px; flex-wrap: wrap; align-items: flex-start; }
        .form-column { flex: 1; min-width: 300px; max-width: 550px; }
        .example-column { flex: 1; min-width: 300px; max-width: 450px; position: sticky; top: 30px; }
        .example-box { background: white; border: 1px solid var(--wood-light, #e4dcd0); border-radius: 12px; padding: 20px; box-shadow: var(--shadow-sm, 0 4px 15px rgba(0,0,0,0.05)); text-align: center; }
        .example-box img { width: 100%; height: auto; border-radius: 8px; object-fit: cover; background: var(--wood-pale, #fdfbf7); min-height: 250px; }
        .example-title { font-family: 'Playfair Display', serif; font-size: 1.2rem; color: var(--wood-deep, #4a3319); margin-bottom: 10px; }
        .example-caption { font-size: 0.9rem; color: var(--text-mid, #666); margin-top: 15px; line-height: 1.5; }
        .engraving-wrapper { position: relative; display: inline-block; margin-left: 8px; }
        .hover-indicator { font-size: 0.85rem; color: #8b5a2b; cursor: help; border-bottom: 1px dotted #8b5a2b; font-weight: 500; }
        .engraving-preview { visibility: hidden; opacity: 0; position: absolute; bottom: 130%; left: -50px; width: 220px; background: #fff; border: 1px solid #e4dcd0; padding: 8px; border-radius: 8px; box-shadow: 0 8px 20px rgba(0,0,0,0.15); transition: opacity 0.3s ease, visibility 0.3s ease; z-index: 100; text-align: center; pointer-events: none; }
        .engraving-preview img { width: 100%; height: auto; border-radius: 4px; display: block; margin-bottom: 5px; }
        .engraving-preview span { font-size: 0.75rem; color: #666; font-family: 'DM Sans', sans-serif; }
        .engraving-preview::after { content: ""; position: absolute; top: 100%; left: 60px; border-width: 8px; border-style: solid; border-color: #fff transparent transparent transparent; }
        .engraving-wrapper:hover .engraving-preview { visibility: visible; opacity: 1; }
    </style>
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="app-container">
        <div class="main-content">

            <div class="page-header">
                <div class="wood-ornament"></div>
                <h2>Custom Rehal</h2>
                <p>Design your own rehal. Price is calculated automatically as you choose.</p>
            </div>

            <div class="custom-layout">
                
                <div class="form-column">
                    <div class="card">
                        <form method="POST" action="payment.php">
                            <input type="hidden" name="is_custom_order" value="1">

                            <div class="form-group">
                                <label>Base Size</label>
                                <select id="custom_size" onchange="calculateCustomPrice(); updateLabels();">
                                    <option value="40" data-label="A4 Size Standard">A4 Size Standard (RM 40)</option>
                                    <option value="50" data-label="A3 Size Large">A3 Size Large (RM 50)</option>
                                </select>
                                <input type="hidden" name="size_label" id="size_label" value="A4 Size Standard">
                            </div>

                            <div class="form-group">
                                <label>Color Finishing</label>
                                <select id="custom_color" onchange="calculateCustomPrice(); updateLabels(); updatePreviewImage();">
                                    <option value="0" data-label="White">White</option>
                                    <option value="0" data-label="Brown">Brown</option>
                                    <option value="0" data-label="Maroon">Maroon</option>
                                </select>
                                <input type="hidden" name="color_label" id="color_label" value="White"> 
                            </div>

                            <div class="form-group">
                                <label>Wood Type</label>
                                <select id="custom_wood" onchange="calculateCustomPrice(); updateLabels(); updatePreviewImage();">
                                    <option value="0" data-label="Rubber Wood">Rubber Wood (Standard) +RM 0</option>
                                    <option value="10" data-label="PVC Wood">PVC Wood +RM 10</option>
                                    <option value="15" data-label="Premium Teak (Jati)">Premium Teak (Jati) +RM 15</option>
                                </select>
                                <input type="hidden" name="wood_label" id="wood_label" value="Rubber Wood">
                            </div>

                            <div class="form-group">
                                <label style="display: flex; align-items: center;">
                                    Name Engraving <span style="color:var(--text-light); font-weight:400; margin-left: 5px;">(RM 1 per letter)</span>
                                    
                                    <span class="engraving-wrapper">
                                        <span class="hover-indicator">Hover for example 👀</span>
                                        <div class="engraving-preview">
                                            <img src="engraving-example.png" alt="Example Engraving">
                                            <span>Sample of carved text</span>
                                        </div>
                                    </span>
                                </label>
                                <input type="text" id="engraving_text" name="engraving_text" placeholder="Enter name to carve (e.g. Ahmad)" oninput="calculateCustomPrice()">
                            </div>

                            <div class="price-box">
                                Total Price: RM <span id="display_price">40.00</span>
                            </div>

                            <input type="hidden" name="total_amount" id="total_amount" value="40.00">
                            
                            <button type="submit" class="btn-submit">Proceed to Payment →</button>
                        </form>
                    </div>
                </div>

                <div class="example-column">
                    <div class="example-box">
                        <h3 class="example-title" id="preview_title">White Rubber Wood</h3>
                        <img id="preview_image" src="get_image.php?preview=White%20Rubber%20Wood" alt="Example Custom Rehal">
                        <p class="example-caption">
                            A beautifully crafted custom rehal showcasing our premium wood finishing and personalized engraving details.
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
    function updateLabels() {
        var sizeSelect = document.getElementById("custom_size");
        document.getElementById("size_label").value = sizeSelect.options[sizeSelect.selectedIndex].getAttribute("data-label");
        var colorSelect = document.getElementById("custom_color");
        document.getElementById("color_label").value = colorSelect.options[colorSelect.selectedIndex].getAttribute("data-label");
        var woodSelect = document.getElementById("custom_wood");
        document.getElementById("wood_label").value = woodSelect.options[woodSelect.selectedIndex].getAttribute("data-label");
    }
    
    function calculateCustomPrice() {
        var sizePrice = parseFloat(document.getElementById("custom_size").value) || 0;
        var colorPrice = parseFloat(document.getElementById("custom_color").value) || 0;
        var woodPrice = parseFloat(document.getElementById("custom_wood").value) || 0;
        var engravingText = document.getElementById("engraving_text").value.trim();
        var engravingPrice = engravingText.length * 1; 
        var total = sizePrice + colorPrice + woodPrice + engravingPrice;

        document.getElementById("display_price").innerText = total.toFixed(2);
        document.getElementById("total_amount").value = total.toFixed(2);
    }

    function updatePreviewImage() {
        var colorSelect = document.getElementById("custom_color");
        var colorName = colorSelect.options[colorSelect.selectedIndex].getAttribute("data-label");
        var woodSelect = document.getElementById("custom_wood");
        var woodName = woodSelect.options[woodSelect.selectedIndex].getAttribute("data-label");
        var combinedName = colorName + " " + woodName;
        var img = document.getElementById("preview_image");
        var title = document.getElementById("preview_title");
        img.src = 'get_image.php?preview=' + encodeURIComponent(combinedName) + '&t=' + new Date().getTime();
        title.innerText = combinedName;
    }

    window.onload = function() {
        updateLabels();
        calculateCustomPrice();
        updatePreviewImage();
    };
    </script>
</body>
</html>