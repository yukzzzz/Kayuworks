<?php
session_start();
require 'db_connect.php';
require_once '_helpers.php';

$user_id = require_login($conn);

// --- Orders In Progress (Standard + Custom) ---
$in_progress = 0;
$stmt = $conn->prepare("SELECT
    (SELECT COUNT(*) FROM tbl_order WHERE user_id = ? AND status IN ('Processing', 'Paid', 'Shipped')) +
    (SELECT COUNT(*) FROM tbl_custom_order WHERE user_id = ? AND status IN ('Processing', 'Paid', 'Shipped'))
    AS cnt");
if ($stmt) {
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $row = $res->fetch_assoc()) {
        $in_progress = intval($row['cnt']);
    }
    $stmt->close();
}

// --- Completed Orders (Standard + Custom) ---
$completed = 0;
$stmt = $conn->prepare("SELECT
    (SELECT COUNT(*) FROM tbl_order WHERE user_id = ? AND status = 'Delivered') +
    (SELECT COUNT(*) FROM tbl_custom_order WHERE user_id = ? AND status = 'Delivered')
    AS cnt");
if ($stmt) {
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $row = $res->fetch_assoc()) {
        $completed = intval($row['cnt']);
    }
    $stmt->close();
}

// --- Total Spent (Standard + Custom, excluding Cancelled / Rejected) ---
$total_spent = 0.00;
$stmt = $conn->prepare("SELECT
    COALESCE((SELECT SUM(total_amount) FROM tbl_order WHERE user_id = ? AND status NOT IN ('Cancelled', 'Rejected')), 0) +
    COALESCE((SELECT SUM(total_amount) FROM tbl_custom_order WHERE user_id = ? AND status NOT IN ('Cancelled', 'Rejected')), 0)
    AS total");
if ($stmt) {
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $row = $res->fetch_assoc()) {
        $total_spent = floatval($row['total']);
    }
    $stmt->close();
}

$first_name = explode(' ', trim($_SESSION['full_name'] ?? 'Customer'))[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks — Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .dash-two-col {
            display: grid;
            grid-template-columns: 1.15fr 1fr;
            gap: 20px;
            margin-bottom: 24px;
        }
        .quick-action-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        .quick-action-tile {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px 16px;
            border-radius: var(--radius);
            border: 1px solid var(--wood-border);
            background: var(--bg-subtle);
            text-decoration: none;
            color: var(--text-primary);
            transition: var(--transition);
        }
        .quick-action-tile:hover {
            background: var(--surface-hover);
            border-color: var(--gold);
            transform: translateY(-2px);
            box-shadow: var(--shadow-sm);
        }
        .quick-action-tile.featured {
            grid-column: 1 / -1;
            background: linear-gradient(135deg, #5A3B27, #3E271A);
            color: #FAF3E8;
            border-color: rgba(194, 149, 82, 0.35);
        }
        .quick-action-tile.featured:hover {
            border-color: var(--gold);
            box-shadow: var(--shadow-md);
        }
        .tile-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: rgba(105, 69, 46, 0.12);
            border: 1px solid rgba(105, 69, 46, 0.2);
            color: var(--walnut-600);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .quick-action-tile.featured .tile-icon {
            background: rgba(197, 155, 95, 0.2);
            border-color: rgba(230, 210, 176, 0.28);
            color: var(--gold-light);
        }
        .tile-title {
            font-weight: 700;
            font-size: 0.9rem;
            display: block;
        }
        .tile-sub {
            font-size: 0.78rem;
            color: var(--text-muted);
            display: block;
        }
        .quick-action-tile.featured .tile-sub {
            color: rgba(246, 243, 238, 0.75);
        }

        .location-img {
            width: 100%;
            height: 155px;
            border-radius: var(--radius);
            overflow: hidden;
            margin-bottom: 14px;
            border: 1px solid var(--wood-border);
        }
        .location-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Editorial Story Section */
        .story-section {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
            align-items: stretch;
        }
        .story-card {
            display: flex;
            flex-direction: column;
            border-left: 4px solid var(--gold);
        }
        .story-tabs {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            border-bottom: 1px solid var(--wood-border);
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .story-tab-btn {
            background: var(--bg-subtle);
            border: 1px solid transparent;
            border-radius: var(--radius-pill);
            padding: 6px 14px;
            font-family: var(--font-sans);
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-secondary);
            cursor: pointer;
            transition: var(--transition);
        }
        .story-tab-btn:hover {
            color: var(--text-primary);
            border-color: var(--wood-border-md);
        }
        .story-tab-btn.active {
            background: var(--walnut-600);
            color: #FAF3E8;
        }
        .story-tab-pane {
            display: none;
            animation: fadeIn 0.3s ease;
        }
        .story-tab-pane.active {
            display: block;
        }
        .story-tab-pane p {
            color: var(--text-secondary);
            line-height: 1.75;
            font-size: 0.92rem;
            margin-bottom: 12px;
        }
        .story-tab-pane p:last-child {
            margin-bottom: 0;
        }
        .story-hero-photo {
            border-radius: var(--radius-lg);
            overflow: hidden;
            border: 1px solid var(--wood-border);
            box-shadow: var(--shadow-sm);
            min-height: 280px;
        }
        .story-hero-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
        }
        .gallery-card {
            border-radius: var(--radius-lg);
            overflow: hidden;
            border: 1px solid var(--wood-border);
            box-shadow: var(--shadow-sm);
            aspect-ratio: 4 / 3;
            background: var(--wood-pale);
        }
        .gallery-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        .gallery-card:hover img {
            transform: scale(1.04);
        }

        @media (max-width: 960px) {
            .dash-two-col,
            .story-section {
                grid-template-columns: 1fr;
            }
            .gallery-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 600px) {
            .quick-action-grid,
            .gallery-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="app-container">
        <main class="main-content">
            <div class="content-inner">

                <!-- Welcome Hero -->
                <section class="hero-banner">
                    <div>
                        <div class="hero-eyebrow">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                            KayuWorks Atelier
                        </div>
                        <h2>Welcome back, <?= e($first_name); ?></h2>
                        <p>Explore heirloom-quality handcrafted rehal and solid wooden pieces, or design a bespoke engraving tailored to your home.</p>
                    </div>
                    <div class="hero-actions">
                        <a href="product_detail.php" class="btn-gold">Browse Catalog</a>
                        <a href="custom_order.php" class="btn-ghost-light">Design Custom Rehal</a>
                    </div>
                </section>

                <!-- KPI Stats -->
                <section class="card-grid" style="margin-bottom: 24px;">
                    <div class="stat-card">
                        <div class="stat-card-top">
                            <span class="stat-label">In Progress</span>
                            <div class="stat-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            </div>
                        </div>
                        <div class="stat-value"><?= $in_progress; ?></div>
                        <a href="order.php" class="stat-link">
                            Track active orders
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        </a>
                    </div>

                    <div class="stat-card">
                        <div class="stat-card-top">
                            <span class="stat-label">Completed Orders</span>
                            <div class="stat-icon success">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                            </div>
                        </div>
                        <div class="stat-value"><?= $completed; ?></div>
                        <a href="order.php" class="stat-link">
                            View order history
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        </a>
                    </div>

                    <div class="stat-card">
                        <div class="stat-card-top">
                            <span class="stat-label">Total Spent</span>
                            <div class="stat-icon espresso">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                            </div>
                        </div>
                        <div class="stat-value">RM <?= number_format($total_spent, 2); ?></div>
                        <span class="text-muted" style="font-size:0.78rem;">Across standard &amp; custom orders</span>
                    </div>
                </section>

                <!-- Quick Actions & Workshop Location -->
                <section class="dash-two-col">
                    <div class="card">
                        <h3 class="card-title">Quick Actions</h3>
                        <p class="card-subtitle">Jump straight into crafting or managing your orders.</p>

                        <div class="quick-action-grid">
                            <a href="product_detail.php" class="quick-action-tile featured">
                                <div class="tile-icon">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                                </div>
                                <div>
                                    <span class="tile-title">Browse Full Catalog</span>
                                    <span class="tile-sub">Ready-made rehal, furniture &amp; gift pieces</span>
                                </div>
                            </a>

                            <a href="custom_order.php" class="quick-action-tile">
                                <div class="tile-icon">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 19l7-7 3 3-7 7-3-3z"/><path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"/></svg>
                                </div>
                                <div>
                                    <span class="tile-title">Custom Rehal</span>
                                    <span class="tile-sub">Live configurator</span>
                                </div>
                            </a>

                            <a href="order.php" class="quick-action-tile">
                                <div class="tile-icon">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                                </div>
                                <div>
                                    <span class="tile-title">My Orders</span>
                                    <span class="tile-sub">Track shipments</span>
                                </div>
                            </a>

                            <a href="cart.php" class="quick-action-tile">
                                <div class="tile-icon">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                                </div>
                                <div>
                                    <span class="tile-title">Shopping Cart</span>
                                    <span class="tile-sub">Checkout items</span>
                                </div>
                            </a>

                            <a href="support.php" class="quick-action-tile">
                                <div class="tile-icon">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                </div>
                                <div>
                                    <span class="tile-title">Message Us</span>
                                    <span class="tile-sub">Ask our craftsmen</span>
                                </div>
                            </a>
                        </div>
                    </div>

                    <div class="card">
                        <h3 class="card-title">Visit Our Workshop</h3>
                        <p class="card-subtitle">Flat Taman Desa Tasek, Block 22, Kuala Lumpur</p>

                        <div class="location-img">
                            <img src="locate.jpg" alt="KayuWorks Workshop Location">
                        </div>

                        <a href="https://www.google.com/maps/place/Flat+Taman+Desa+Tasek+Block+22,+Taman+Desa+Tasek,+57000+Kuala+Lumpur,+Wilayah+Persekutuan+Kuala+Lumpur/@3.0686471,101.7139131,19z/data=!4m15!1m8!3m7!1s0x31cc362abd08e7d3:0x232e1ff540d86c99!2sKuala+Lumpur,+Federal+Territory+of+Kuala+Lumpur!3b1!8m2!3d3.1319197!4d101.6840589!16zL20vMDQ5ZDE!3m5!1s0x31cc357915aaa309:0x22fd53bb4ef419e5!8m2!3d3.0689464!4d101.7140797!16s%2Fg%2F12hpb8vl7?entry=ttu&g_ep=EgoyMDI2MDYxNi4wIKXMDSoASAFQAw%3D%3D" target="_blank" rel="noopener noreferrer" class="btn-outline btn-block">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            Open in Google Maps
                        </a>
                    </div>
                </section>

                <!-- Story Section -->
                <section class="story-section">
                    <div class="card story-card">
                        <div class="wood-ornament"></div>
                        <h3 class="card-title" style="font-size: 1.5rem; margin-bottom: 14px;">The KayuWorks Story</h3>

                        <div class="story-tabs" role="tablist">
                            <button type="button" class="story-tab-btn active" onclick="openStoryTab(this, 'chap1')">1. The Beginning</button>
                            <button type="button" class="story-tab-btn" onclick="openStoryTab(this, 'chap2')">2. Growing</button>
                            <button type="button" class="story-tab-btn" onclick="openStoryTab(this, 'chap3')">3. The Shift</button>
                            <button type="button" class="story-tab-btn" onclick="openStoryTab(this, 'chap4')">4. Today</button>
                        </div>

                        <div id="chap1" class="story-tab-pane active">
                            <p>With more than 10 years of woodworking experience, Mr. Zahari began his journey as a passionate local craftsman creating small wooden products such as pencil holders, desktop cabinets, and other handcrafted items.</p>
                            <p>What started as a personal hobby soon attracted the attention of relatives and close friends, who recognized his talent and craftsmanship.</p>
                        </div>

                        <div id="chap2" class="story-tab-pane">
                            <p>As word of his skills spread, family members and acquaintances began approaching him for help repairing broken wardrobes, cabinets, chairs, and other household furniture. Through dedication, attention to detail, and quality workmanship, Mr. Zahari earned a strong reputation within his community.</p>
                            <p>Before long, customers were not only requesting repairs but also commissioning custom-made furniture tailored to their specific needs, inspiring him to establish his own woodworking business.</p>
                        </div>

                        <div id="chap3" class="story-tab-pane">
                            <p>The turning point came during the COVID-19 pandemic. As consumer preferences shifted and demand for meaningful handcrafted products increased, Mr. Zahari expanded his focus towards Islamic woodcraft products, particularly handmade rehal.</p>
                            <p>Combining traditional woodworking techniques with artistic craftsmanship, he began producing personalized and custom-designed rehal that quickly gained popularity across the country.</p>
                        </div>

                        <div id="chap4" class="story-tab-pane">
                            <p>Today, handmade rehal has become the heart of the business. What began as a small workshop serving relatives and friends has grown into a trusted brand known for quality craftsmanship, personalized designs, and preserving traditional woodworking heritage.</p>
                            <p><strong style="color: var(--walnut-700);">At KayuWorks, every handcrafted piece tells a story—and we are proud to share that story with customers who value authenticity and tradition.</strong></p>
                        </div>
                    </div>

                    <div class="story-hero-photo">
                        <img src="abah 5.png" alt="KayuWorks Craftsman Portrait">
                    </div>
                </section>

                <!-- Editorial Gallery -->
                <section class="gallery-grid">
                    <div class="gallery-card">
                        <img src="abah 4.jpeg" alt="KayuWorks Workshop Craftsmanship">
                    </div>
                    <div class="gallery-card">
                        <img src="abah 1.jpg" alt="Handcrafted Wooden Pieces">
                    </div>
                    <div class="gallery-card">
                        <img src="abah 3.jpeg" alt="Woodworking Detail">
                    </div>
                </section>

            </div>
        </main>
    </div>

    <script>
    function openStoryTab(btn, tabId) {
        document.querySelectorAll('.story-tab-pane').forEach(pane => pane.classList.remove('active'));
        document.querySelectorAll('.story-tab-btn').forEach(b => b.classList.remove('active'));
        document.getElementById(tabId).classList.add('active');
        btn.classList.add('active');
    }
    </script>
</body>
</html>
