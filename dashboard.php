<?php 
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require 'db_connect.php';

$user_id = $_SESSION['user_id'];

// --- Orders In Progress (Processing or Shipped) ---
$in_progress = 0;
$res = $conn->query("SELECT COUNT(*) as cnt FROM tbl_order 
                     WHERE user_id = $user_id 
                     AND status IN ('Processing', 'Paid', 'Shipped')");
if ($res && $row = $res->fetch_assoc()) {
    $in_progress = $row['cnt'];
}

// --- Completed Orders (Delivered) ---
$completed = 0;
$res = $conn->query("SELECT COUNT(*) as cnt FROM tbl_order 
                     WHERE user_id = $user_id 
                     AND status = 'Delivered'");
if ($res && $row = $res->fetch_assoc()) {
    $completed = $row['cnt'];
}

// --- Total Spent ---
$total_spent = 0;
$res = $conn->query("SELECT SUM(total_amount) as total FROM tbl_order 
                     WHERE user_id = $user_id 
                     AND status != 'Cancelled'");
if ($res && $row = $res->fetch_assoc()) {
    $total_spent = $row['total'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks — Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .flex-row {
            display: flex;
            gap: 20px;
            max-width: 950px;
            flex-wrap: wrap;
            align-items: stretch; /* Makes side-by-side cards equal height */
        }
        .flex-row > .card {
            flex: 1;
            min-width: 300px;
        }

        /* --- Story & Image Box Styling --- */
        .story-box {
            flex: 1.5; /* Gives the text a bit more width than the image */
            background: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
            border: 1px solid #eee;
            border-left: 4px solid var(--wood-deep, #5c4033);
            display: flex;
            flex-direction: column;
            min-width: 300px;
        }

        .image-box {
            flex: 1;
            background: #e9e4df;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
            border: 1px solid #eee;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            min-width: 250px;
        }
        
        .image-box img {
            width: 100%;
            height: 100%;
            object-fit: cover; /* Ensures the image beautifully fills the box without stretching */
        }
        
        /* Story Tabs */
        .story-tabs {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            border-bottom: 2px solid #eaeaea;
            padding-bottom: 10px;
            overflow-x: auto;
        }
        .story-tab-btn {
            background: none;
            border: none;
            font-family: 'DM Sans', sans-serif;
            font-weight: 600;
            color: #aaa;
            cursor: pointer;
            padding: 5px 5px;
            transition: 0.3s;
            white-space: nowrap;
            font-size: 0.9rem;
        }
        .story-tab-btn:hover {
            color: var(--wood-med, #8b5e3c);
        }
        .story-tab-btn.active {
            color: var(--wood-deep, #5c4033);
            border-bottom: 2px solid var(--wood-deep, #5c4033);
            margin-bottom: -12px;
        }
        .story-tab-pane {
            display: none;
            flex: 1; 
            animation: fadeIn 0.4s ease;
        }
        .story-tab-pane.active {
            display: block;
        }
        .story-tab-pane p {
            line-height: 1.8;
            color: var(--text-light, #555);
            margin-bottom: 15px;
            font-size: 0.95rem;
            text-align: justify;
        }
        .story-tab-pane p:last-child {
            margin-bottom: 0;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(5px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="app-container">
        <div class="main-content">

            <div class="page-header">
                <div class="wood-ornament"></div>
                <h2>Welcome back, <?= htmlspecialchars($_SESSION['full_name']); ?></h2>
                <p>Here's an overview of your KayuWorks account.</p>
            </div>

            <div class="card-grid" style="margin-bottom: 32px; max-width: 950px;">
                <div class="stat-card">
                    <h3><?= $in_progress; ?></h3>
                    <p>Orders In Progress</p>
                    <?php if ($in_progress > 0): ?>
                        <a href="order.php" style="font-size:0.78rem; color:var(--gold); font-weight:600; text-decoration:none; margin-top:8px; display:inline-block;">View →</a>
                    <?php endif; ?>
                </div>

                <div class="stat-card">
                    <h3><?= $completed; ?></h3>
                    <p>Completed Orders</p>
                    <?php if ($completed > 0): ?>
                        <a href="order.php" style="font-size:0.78rem; color:var(--gold); font-weight:600; text-decoration:none; margin-top:8px; display:inline-block;">View →</a>
                    <?php endif; ?>
                </div>

                <div class="stat-card">
                    <h3>RM <?= number_format($total_spent, 2); ?></h3>
                    <p>Total Spent</p>
                </div>
            </div>

            <div class="flex-row" style="margin-bottom: 40px;">
                <div class="card">
                    <h3 style="font-family: 'Playfair Display', serif; color: var(--wood-deep); margin-bottom: 6px;">Quick Actions</h3>
                    <p style="color: var(--text-light); font-size: 0.9rem; margin-bottom: 20px;">Jump straight into what you need.</p>
                    <div class="quick-actions" style="display: flex; flex-direction: column; gap: 20px;">
                        <a href="product_detail.php" class="btn-primary" style="text-align: center; height: 80px;">🪵 Browse Catalog</a>
                        <div style="display: flex; gap: 10px;">
                            <a href="custom_order.php" class="btn-outline" style="flex: 1; text-align: center;">✏ Custom Rehal</a>
                            <a href="order.php" class="btn-outline" style="flex: 1; text-align: center;">📦 My Orders</a>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <h3 style="font-family: 'Playfair Display', serif; color: var(--wood-deep); margin-bottom: 6px;">📍 Locate Us</h3>
                    <p style="color: var(--text-light); font-size: 0.9rem; margin-bottom: 20px;">Want to see our craftsmanship in person or discuss a custom piece? Drop by our workshop!</p>
                    
                    <div style="border-radius: 8px; margin-bottom: 15px; overflow: hidden; height: 150px; background: #f4f4f4;">
                        <img src="locate.jpg" alt="KayuWorks Studio Location" style="width: 100%; height: 100%; object-fit: cover;">
                    </div>

                    <a href="https://www.google.com/maps/place/Flat+Taman+Desa+Tasek+Block+22,+Taman+Desa+Tasek,+57000+Kuala+Lumpur,+Wilayah+Persekutuan+Kuala+Lumpur/@3.0686471,101.7139131,19z/data=!4m15!1m8!3m7!1s0x31cc362abd08e7d3:0x232e1ff540d86c99!2sKuala+Lumpur,+Federal+Territory+of+Kuala+Lumpur!3b1!8m2!3d3.1319197!4d101.6840589!16zL20vMDQ5ZDE!3m5!1s0x31cc357915aaa309:0x22fd53bb4ef419e5!8m2!3d3.0689464!4d101.7140797!16s%2Fg%2F12hpb8vl7?entry=ttu&g_ep=EgoyMDI2MDYxNi4wIKXMDSoASAFQAw%3D%3D" target="_blank" class="btn-primary" style="display: block; text-align: center; background: #4285F4; border-color: #4285F4;">
                        Open in Google Maps ↗
                    </a>
                </div>
            </div>

            <div class="flex-row" style="margin-bottom: 20px;">
                
                <div class="story-box">
                    <h3 style="font-family: 'Playfair Display', serif; color: var(--wood-deep); margin-bottom: 15px; font-size: 1.6rem;">The Kayuworks Story</h3>
                    
                    <div class="story-tabs">
                        <button class="story-tab-btn active" onclick="openStoryTab(event, 'chap1')">1. The Beginning</button>
                        <button class="story-tab-btn" onclick="openStoryTab(event, 'chap2')">2. Growing</button>
                        <button class="story-tab-btn" onclick="openStoryTab(event, 'chap3')">3. The Shift</button>
                        <button class="story-tab-btn" onclick="openStoryTab(event, 'chap4')">4. Today</button>
                    </div>

                    <div id="chap1" class="story-tab-pane active">
                        <p>With more than 10 years of woodworking experience, Mr. Zahari began his journey as a passionate local craftsman creating small wooden products such as pencil holders, desktop cabinets, and other handcrafted items.</p>
                        <p>What started as a personal hobby soon attracted the attention of relatives and close friends, who recognized his talent and craftsmanship.</p>
                    </div>

                    <div id="chap2" class="story-tab-pane">
                        <p>As word of his skills spread, family members and acquaintances began approaching him for help repairing broken wardrobes, cabinets, chairs, and other household furniture. Through dedication, attention to detail, and quality workmanship, Mr. Zahari earned a strong reputation within his community.</p>
                        <p>Before long, customers were not only requesting repairs but also commissioning custom-made furniture tailored to their specific needs. This growing demand inspired him to establish his own small woodworking business.</p>
                    </div>

                    <div id="chap3" class="story-tab-pane">
                        <p>The turning point came during the COVID-19 pandemic. As consumer preferences shifted and demand for meaningful handcrafted products increased, Mr. Zahari expanded his focus towards Islamic woodcraft products, particularly handmade rehal.</p>
                        <p>Combining traditional woodworking techniques with artistic craftsmanship, he began producing personalized and custom-designed rehal that quickly gained popularity among customers across the country.</p>
                    </div>

                    <div id="chap4" class="story-tab-pane">
                        <p>Today, handmade rehal has become the heart of the business. What began as a small workshop serving relatives and friends has grown into a trusted brand known for quality craftsmanship, personalized designs, and a commitment to preserving traditional woodworking heritage.</p>
                        <p><strong style="color: var(--wood-deep);">At KayuWorks, we believe that every handcrafted piece tells a story—and we are proud to continue sharing that story with customers who value quality, tradition, and authentic craftsmanship.</strong></p>
                    </div>
                </div>

                <div class="image-box">
                    <div style="text-align:center; color: #888; padding: 30px;">
                        <img src="abah 5.png" alt="abah 5">
                    </div>
                </div>

            </div>

            <div class="flex-row" style="margin-bottom: 40px;">
                
                <div class="image-box" style="min-height: 250px;">
                    <div style="text-align:center; color: #888; padding: 30px;">
                        <img src="abah 4.jpeg" alt="abah 4">
                    </div>
                    
                    </div>

                <div class="image-box" style="min-height: 250px;">
                    <div style="text-align:center; color: #888; padding: 30px;">
                        <img src="abah 1.jpg" alt="abah 1">
                    </div>
                    
                    </div>

            </div>

        </div>
    </div>

    <script>
    function openStoryTab(evt, tabName) {
        let tabContents = document.getElementsByClassName("story-tab-pane");
        for (let i = 0; i < tabContents.length; i++) {
            tabContents[i].classList.remove("active");
        }

        let tabButtons = document.getElementsByClassName("story-tab-btn");
        for (let i = 0; i < tabButtons.length; i++) {
            tabButtons[i].classList.remove("active");
        }

        document.getElementById(tabName).classList.add("active");
        evt.currentTarget.classList.add("active");
    }
    </script>
</body>
</html>