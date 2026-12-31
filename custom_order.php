<?php
// custom_order.php — Bespoke Custom Rehal Studio Configurator
session_start();
require 'db_connect.php';
require_once '_helpers.php';

$user_id = require_login($conn);

// Clear any pending custom order data when loading the studio fresh
if ($_SERVER["REQUEST_METHOD"] === "GET" && isset($_SESSION['custom_order_data'])) {
    unset($_SESSION['custom_order_data']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KayuWorks — Custom Rehal Studio</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script type="importmap">
    {
        "imports": {
            "three": "https://cdn.jsdelivr.net/npm/three@0.164.1/build/three.module.js",
            "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.164.1/examples/jsm/"
        }
    }
    </script>
    <style>
        .studio-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.25fr) minmax(300px, 0.95fr);
            gap: 28px;
            align-items: start;
        }
        .option-section {
            margin-bottom: 22px;
        }
        .option-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--text-secondary);
            margin-bottom: 10px;
        }
        .option-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        .option-grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
        }
        .choice-card {
            position: relative;
            cursor: pointer;
            display: block;
        }
        .choice-card input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }
        .choice-body {
            padding: 14px 15px;
            border-radius: var(--radius);
            border: 1.5px solid var(--wood-light);
            background: var(--bg-subtle);
            transition: var(--transition);
            height: 100%;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .choice-card:hover .choice-body {
            border-color: rgba(197, 155, 95, 0.45);
            background: var(--surface-hover);
        }
        .choice-card input:checked + .choice-body {
            border-color: var(--walnut-600);
            background: #F5EEE3;
            box-shadow: 0 0 0 3px rgba(105, 69, 46, 0.14);
        }
        .choice-title {
            font-weight: 700;
            font-size: 0.9rem;
            color: var(--text-primary);
        }
        .choice-meta {
            font-size: 0.78rem;
            color: var(--text-muted);
        }
        .choice-price {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--accent-text);
            margin-top: auto;
            padding-top: 4px;
        }
        .swatch-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .color-swatch {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            border: 2px solid rgba(28, 18, 12, 0.15);
            flex-shrink: 0;
        }

        /* Engraving popover */
        .engraving-tip-wrap {
            position: relative;
            display: inline-flex;
        }
        .engraving-tip-btn {
            background: none;
            border: none;
            font-family: var(--font-sans);
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--accent-text);
            cursor: pointer;
            text-decoration: underline;
            text-underline-offset: 3px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .engraving-popover {
            visibility: hidden;
            opacity: 0;
            position: absolute;
            right: 0;
            bottom: 135%;
            width: 240px;
            background: var(--surface);
            border: 1px solid var(--wood-border-md);
            border-radius: var(--radius);
            padding: 10px;
            box-shadow: var(--shadow-lg);
            z-index: 30;
            transition: opacity 0.2s ease, visibility 0.2s ease;
            text-align: center;
        }
        .engraving-tip-wrap:hover .engraving-popover,
        .engraving-tip-wrap.open .engraving-popover {
            visibility: visible;
            opacity: 1;
        }
        .engraving-popover img {
            width: 100%;
            border-radius: 8px;
            margin-bottom: 6px;
        }
        .engraving-popover span {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        /* Sticky Preview Card */
        .preview-card {
            position: sticky;
            top: calc(var(--header-h) + 24px);
        }
        .preview-mode-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 12px;
        }
        .preview-toggle {
            display: inline-flex;
            padding: 3px;
            border-radius: var(--radius-pill);
            background: var(--bg-subtle);
            border: 1px solid var(--wood-border);
            gap: 2px;
        }
        .preview-toggle-btn {
            border: none;
            background: transparent;
            color: var(--text-muted);
            font-family: var(--font-sans);
            font-size: 0.76rem;
            font-weight: 700;
            padding: 6px 12px;
            border-radius: var(--radius-pill);
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .preview-toggle-btn:hover {
            color: var(--text-primary);
        }
        .preview-toggle-btn.active {
            background: var(--walnut-600);
            color: #FAF3E8;
            box-shadow: var(--shadow-xs);
        }
        .preview-3d-wrap {
            position: relative;
            width: 100%;
            height: 320px;
            border-radius: var(--radius);
            overflow: hidden;
            background: radial-gradient(circle at 50% 35%, #F6EFE3 0%, #E1D3BE 68%, #CEBD9F 100%);
            border: 1px solid var(--wood-border-md);
            margin-bottom: 16px;
        }
        #rehal-3d-canvas {
            width: 100%;
            height: 100%;
            display: block;
            cursor: grab;
        }
        #rehal-3d-canvas:active {
            cursor: grabbing;
        }
        .rehal-3d-loading {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: rgba(239, 230, 216, 0.85);
            color: var(--text-secondary);
            font-size: 0.82rem;
            font-weight: 600;
            z-index: 5;
            transition: opacity 0.25s ease;
        }
        .rehal-3d-loading.hidden {
            opacity: 0;
            pointer-events: none;
        }
        .rehal-3d-spinner {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            border: 2.5px solid rgba(105, 69, 46, 0.2);
            border-top-color: var(--walnut-600);
            animation: kwSpin 0.8s linear infinite;
        }
        @keyframes kwSpin {
            to { transform: rotate(360deg); }
        }
        .rehal-3d-toolbar {
            position: absolute;
            left: 10px;
            right: 10px;
            bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            pointer-events: none;
            z-index: 4;
        }
        .rehal-3d-hint {
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--text-secondary);
            background: rgba(246, 239, 227, 0.82);
            backdrop-filter: blur(6px);
            padding: 4px 9px;
            border-radius: var(--radius-pill);
            border: 1px solid rgba(74, 48, 30, 0.14);
        }
        .rehal-3d-actions {
            display: inline-flex;
            gap: 6px;
            pointer-events: auto;
        }
        .rehal-3d-ctrl {
            border: 1px solid rgba(74, 48, 30, 0.2);
            background: rgba(246, 239, 227, 0.9);
            backdrop-filter: blur(6px);
            color: var(--walnut-700);
            font-family: var(--font-sans);
            font-size: 0.72rem;
            font-weight: 700;
            padding: 5px 10px;
            border-radius: var(--radius-pill);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: var(--transition);
        }
        .rehal-3d-ctrl:hover {
            background: #FFF9EF;
            border-color: var(--walnut-600);
        }
        .rehal-3d-ctrl.active {
            background: var(--walnut-600);
            color: #FAF3E8;
            border-color: var(--walnut-600);
        }
        .preview-frame {
            position: relative;
            width: 100%;
            aspect-ratio: 4 / 3;
            border-radius: var(--radius);
            overflow: hidden;
            background: var(--wood-pale);
            border: 1px solid var(--wood-border);
            margin-bottom: 16px;
        }
        .preview-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: opacity 0.25s ease;
        }
        .preview-frame.loading img {
            opacity: 0.45;
        }
        .chip-row {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin: 12px 0 16px;
        }
        .spec-chip {
            padding: 5px 11px;
            border-radius: var(--radius-pill);
            background: var(--bg-subtle);
            border: 1px solid var(--wood-border);
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--text-secondary);
        }
        .engraving-banner {
            padding: 12px 14px;
            border-radius: var(--radius-sm);
            background: rgba(197, 155, 95, 0.12);
            border: 1px dashed rgba(197, 155, 95, 0.45);
            text-align: center;
            margin-top: 8px;
            display: none;
        }
        .engraving-banner small {
            display: block;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--gold);
            margin-bottom: 2px;
        }
        .engraving-banner strong {
            font-family: var(--font-display);
            font-size: 1.15rem;
            color: var(--text-primary);
            letter-spacing: 0.04em;
        }

        .breakdown-row {
            display: flex;
            justify-content: space-between;
            font-size: 0.86rem;
            color: var(--text-secondary);
            padding: 5px 0;
        }
        .breakdown-total {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid rgba(197, 155, 95, 0.32);
            font-family: var(--font-display);
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        @media (max-width: 960px) {
            .studio-layout {
                grid-template-columns: 1fr;
            }
            .preview-card {
                position: static;
            }
        }
        @media (max-width: 600px) {
            .option-grid-2,
            .option-grid-3 {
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

                <div class="page-header">
                    <div class="wood-ornament"></div>
                    <h2>Custom Rehal Studio</h2>
                    <p>Tailor size, finish, timber, and personalized carving. Pricing updates live as you design.</p>
                </div>

                <div class="studio-layout">
                    <!-- LEFT: Configurator Form -->
                    <div class="card">
                        <form method="POST" action="payment.php" id="custom-order-form">
                            <input type="hidden" name="is_custom_order" value="1">
                            <input type="hidden" name="size_label" id="size_label" value="A4 Size Standard">
                            <input type="hidden" name="color_label" id="color_label" value="White">
                            <input type="hidden" name="wood_label" id="wood_label" value="Rubber Wood">
                            <input type="hidden" name="total_amount" id="total_amount" value="40.00">

                            <!-- 1. Base Size -->
                            <div class="option-section">
                                <div class="option-heading">
                                    <span>1. Base Size</span>
                                </div>
                                <div class="option-grid-2">
                                    <label class="choice-card">
                                        <input type="radio" name="size_choice" value="40" data-label="A4 Size Standard" checked onchange="syncStudio()">
                                        <div class="choice-body">
                                            <span class="choice-title">A4 Standard</span>
                                            <span class="choice-meta">Compact everyday reading</span>
                                            <span class="choice-price">RM 40.00</span>
                                        </div>
                                    </label>
                                    <label class="choice-card">
                                        <input type="radio" name="size_choice" value="50" data-label="A3 Size Large" onchange="syncStudio()">
                                        <div class="choice-body">
                                            <span class="choice-title">A3 Large</span>
                                            <span class="choice-meta">Wide lectern-style support</span>
                                            <span class="choice-price">RM 50.00</span>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <!-- 2. Color Finishing -->
                            <div class="option-section">
                                <div class="option-heading">
                                    <span>2. Color Finishing</span>
                                    <span style="font-weight:500; text-transform:none; color:var(--text-muted);">Included</span>
                                </div>
                                <div class="option-grid-3">
                                    <label class="choice-card">
                                        <input type="radio" name="color_choice" value="0" data-label="White" checked onchange="syncStudio(true)">
                                        <div class="choice-body">
                                            <div class="swatch-row">
                                                <span class="color-swatch" style="background:#FAF7F2;"></span>
                                                <span class="choice-title">White</span>
                                            </div>
                                        </div>
                                    </label>
                                    <label class="choice-card">
                                        <input type="radio" name="color_choice" value="0" data-label="Brown" onchange="syncStudio(true)">
                                        <div class="choice-body">
                                            <div class="swatch-row">
                                                <span class="color-swatch" style="background:#6E472B;"></span>
                                                <span class="choice-title">Brown</span>
                                            </div>
                                        </div>
                                    </label>
                                    <label class="choice-card">
                                        <input type="radio" name="color_choice" value="0" data-label="Maroon" onchange="syncStudio(true)">
                                        <div class="choice-body">
                                            <div class="swatch-row">
                                                <span class="color-swatch" style="background:#6B242B;"></span>
                                                <span class="choice-title">Maroon</span>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <!-- 3. Wood Type -->
                            <div class="option-section">
                                <div class="option-heading">
                                    <span>3. Wood Type</span>
                                </div>
                                <div class="option-grid-3">
                                    <label class="choice-card">
                                        <input type="radio" name="wood_choice" value="0" data-label="Rubber Wood" checked onchange="syncStudio(true)">
                                        <div class="choice-body">
                                            <span class="choice-title">Rubber Wood</span>
                                            <span class="choice-meta">Smooth standard timber</span>
                                            <span class="choice-price">+RM 0.00</span>
                                        </div>
                                    </label>
                                    <label class="choice-card">
                                        <input type="radio" name="wood_choice" value="10" data-label="PVC Wood" onchange="syncStudio(true)">
                                        <div class="choice-body">
                                            <span class="choice-title">PVC Wood</span>
                                            <span class="choice-meta">Moisture resistant</span>
                                            <span class="choice-price">+RM 10.00</span>
                                        </div>
                                    </label>
                                    <label class="choice-card">
                                        <input type="radio" name="wood_choice" value="15" data-label="Premium Teak (Jati)" onchange="syncStudio(true)">
                                        <div class="choice-body">
                                            <span class="choice-title">Premium Teak</span>
                                            <span class="choice-meta">Solid Jati grain</span>
                                            <span class="choice-price">+RM 15.00</span>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <!-- 4. Name Engraving -->
                            <div class="option-section">
                                <div class="option-heading">
                                    <span>4. Name Engraving <em style="font-weight:500; text-transform:none; font-style:normal; color:var(--text-muted);">(RM 1 / letter, spaces free)</em></span>
                                    <span class="engraving-tip-wrap" id="engraving-tip">
                                        <button type="button" class="engraving-tip-btn" onclick="document.getElementById('engraving-tip').classList.toggle('open')">
                                            See example
                                        </button>
                                        <div class="engraving-popover">
                                            <img src="engraving-example.png" alt="Engraving Example">
                                            <span>Sample hand-carved name detail</span>
                                        </div>
                                    </span>
                                </div>
                                <input type="text" id="engraving_text" name="engraving_text" maxlength="40" placeholder="Optional — e.g. Ahmad Bin Ali" oninput="syncStudio()">
                                <span class="helper-text" id="engraving-helper">Leave blank for a clean, unengraved finish.</span>
                            </div>

                            <!-- Itemized Price Box -->
                            <div class="price-box">
                                <div class="breakdown-row">
                                    <span id="bd-size-label">A4 Size Standard</span>
                                    <span class="tabular-nums" id="bd-size-price">RM 40.00</span>
                                </div>
                                <div class="breakdown-row">
                                    <span id="bd-wood-label">Rubber Wood</span>
                                    <span class="tabular-nums" id="bd-wood-price">RM 0.00</span>
                                </div>
                                <div class="breakdown-row">
                                    <span id="bd-eng-label">Engraving (0 letters)</span>
                                    <span class="tabular-nums" id="bd-eng-price">RM 0.00</span>
                                </div>
                                <div class="breakdown-total">
                                    <span>Total</span>
                                    <span class="tabular-nums">RM <span id="display_price">40.00</span></span>
                                </div>
                            </div>

                            <button type="submit" class="btn-gold btn-block" style="padding: 13px 20px; font-size: 0.95rem;">
                                Proceed to Payment
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                            </button>
                        </form>
                    </div>

                    <!-- RIGHT: Sticky Live Preview (Interactive 3D + Photo Toggle) -->
                    <div class="card preview-card">
                        <div class="preview-mode-bar">
                            <span style="font-size:0.74rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--text-muted);">Live Preview</span>
                            <div class="preview-toggle" role="tablist">
                                <button type="button" class="preview-toggle-btn active" id="btn-mode-3d" onclick="setPreviewMode('3d')">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
                                    3D View
                                </button>
                                <button type="button" class="preview-toggle-btn" id="btn-mode-photo" onclick="setPreviewMode('photo')">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                    Photo
                                </button>
                            </div>
                        </div>

                        <div class="preview-3d-wrap" id="preview-3d-wrap">
                            <canvas id="rehal-3d-canvas"></canvas>
                            <div class="rehal-3d-loading" id="rehal-3d-loading">
                                <div class="rehal-3d-spinner"></div>
                                <span>Loading 3D studio...</span>
                            </div>
                            <div class="rehal-3d-toolbar">
                                <span class="rehal-3d-hint">Drag to rotate · Scroll to zoom</span>
                                <div class="rehal-3d-actions">
                                    <button type="button" class="rehal-3d-ctrl active" id="btn-auto-rotate" onclick="toggle3DRotate()" title="Toggle auto-rotation">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><polyline points="21 3 21 8 16 8"/></svg>
                                        Spin
                                    </button>
                                    <button type="button" class="rehal-3d-ctrl" onclick="reset3DView()" title="Reset camera view">
                                        Reset
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="preview-frame" id="preview-frame" style="display:none;">
                            <img id="preview_image" src="get_image.php?preview=White%20Rubber%20Wood" alt="Custom Rehal Preview">
                        </div>

                        <h3 class="card-title" id="preview_title">White Rubber Wood</h3>
                        <p class="card-subtitle" style="margin-bottom: 6px;">Interactive handcrafted finish preview tailored to your current selection.</p>

                        <div class="chip-row">
                            <span class="spec-chip" id="chip-size">A4 Size Standard</span>
                            <span class="spec-chip" id="chip-dim">~29 × 21 cm</span>
                            <span class="spec-chip" id="chip-color">White</span>
                            <span class="spec-chip" id="chip-wood">Rubber Wood</span>
                        </div>

                        <div class="engraving-banner" id="engraving-banner">
                            <small>Custom Carving Preview</small>
                            <strong id="engraving-banner-text"></strong>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <script>
    let lastPreviewKey = 'White Rubber Wood';
    let previewMode = '3d';
    let threeInitialized = false;

    function getCurrentStudioState() {
        const sizeEl  = document.querySelector('input[name="size_choice"]:checked');
        const colorEl = document.querySelector('input[name="color_choice"]:checked');
        const woodEl  = document.querySelector('input[name="wood_choice"]:checked');
        const engInput = document.getElementById('engraving_text');

        return {
            size: sizeEl ? sizeEl.getAttribute('data-label') : 'A4 Size Standard',
            color: colorEl ? colorEl.getAttribute('data-label') : 'White',
            wood: woodEl ? woodEl.getAttribute('data-label') : 'Rubber Wood',
            engraving: engInput ? engInput.value.trim() : '',
        };
    }

    function setPreviewMode(mode) {
        previewMode = mode;
        const wrap3d = document.getElementById('preview-3d-wrap');
        const frame  = document.getElementById('preview-frame');
        const btn3d  = document.getElementById('btn-mode-3d');
        const btnPh  = document.getElementById('btn-mode-photo');

        if (mode === '3d') {
            wrap3d.style.display = 'block';
            frame.style.display = 'none';
            btn3d.classList.add('active');
            btnPh.classList.remove('active');
            if (window.KayuWorks3D && window.KayuWorks3D.isReady) {
                window.KayuWorks3D.resize();
            }
        } else {
            wrap3d.style.display = 'none';
            frame.style.display = 'block';
            btn3d.classList.remove('active');
            btnPh.classList.add('active');
        }
    }

    function fallbackToPhotoPreview() {
        const loader = document.getElementById('rehal-3d-loading');
        if (loader) loader.classList.add('hidden');
        const btn3d = document.getElementById('btn-mode-3d');
        if (btn3d) {
            btn3d.disabled = true;
            btn3d.style.opacity = '0.45';
            btn3d.style.cursor = 'not-allowed';
            btn3d.title = '3D preview unavailable in this browser';
        }
        setPreviewMode('photo');
    }

    function toggle3DRotate() {
        if (!window.KayuWorks3D || !window.KayuWorks3D.isReady) return;
        const spinning = window.KayuWorks3D.toggleAutoRotate();
        const btn = document.getElementById('btn-auto-rotate');
        if (btn) btn.classList.toggle('active', spinning);
    }

    function reset3DView() {
        if (window.KayuWorks3D && window.KayuWorks3D.isReady) {
            window.KayuWorks3D.resetView();
        }
    }

    function init3DIfReady() {
        if (threeInitialized || !window.KayuWorks3D) return;
        threeInitialized = true;
        const ok = window.KayuWorks3D.init('preview-3d-wrap', 'rehal-3d-canvas', fallbackToPhotoPreview);
        const loader = document.getElementById('rehal-3d-loading');
        if (loader) loader.classList.add('hidden');
        if (ok) {
            window.KayuWorks3D.update(getCurrentStudioState());
        }
    }

    function syncStudio(forceImage) {
        const sizeEl = document.querySelector('input[name="size_choice"]:checked');
        const colorEl = document.querySelector('input[name="color_choice"]:checked');
        const woodEl = document.querySelector('input[name="wood_choice"]:checked');
        const engInput = document.getElementById('engraving_text');

        const sizeLabel = sizeEl.getAttribute('data-label');
        const colorLabel = colorEl.getAttribute('data-label');
        const woodLabel = woodEl.getAttribute('data-label');
        const sizePrice = parseFloat(sizeEl.value) || 0;
        const woodPrice = parseFloat(woodEl.value) || 0;

        const rawText = engInput.value.trim();
        const letters = rawText.replace(/\s+/g, '').length;
        const engPrice = letters * 1;
        const total = sizePrice + woodPrice + engPrice;

        // Hidden fields for payment.php
        document.getElementById('size_label').value = sizeLabel;
        document.getElementById('color_label').value = colorLabel;
        document.getElementById('wood_label').value = woodLabel;
        document.getElementById('total_amount').value = total.toFixed(2);

        // Breakdown UI
        document.getElementById('bd-size-label').innerText = sizeLabel;
        document.getElementById('bd-size-price').innerText = 'RM ' + sizePrice.toFixed(2);
        document.getElementById('bd-wood-label').innerText = woodLabel;
        document.getElementById('bd-wood-price').innerText = 'RM ' + woodPrice.toFixed(2);
        document.getElementById('bd-eng-label').innerText = 'Engraving (' + letters + ' letter' + (letters === 1 ? '' : 's') + ')';
        document.getElementById('bd-eng-price').innerText = 'RM ' + engPrice.toFixed(2);
        document.getElementById('display_price').innerText = total.toFixed(2);

        // Helper & preview chips
        document.getElementById('engraving-helper').innerText = letters > 0
            ? letters + ' chargeable letter' + (letters === 1 ? '' : 's') + ' (+RM ' + engPrice.toFixed(2) + ')'
            : 'Leave blank for a clean, unengraved finish.';

        document.getElementById('chip-size').innerText = sizeLabel;
        document.getElementById('chip-dim').innerText = sizeLabel === 'A3 Size Large' ? '~42 × 29 cm' : '~29 × 21 cm';
        document.getElementById('chip-color').innerText = colorLabel;
        document.getElementById('chip-wood').innerText = woodLabel;

        const banner = document.getElementById('engraving-banner');
        const bannerText = document.getElementById('engraving-banner-text');
        if (rawText.length > 0) {
            bannerText.innerText = rawText;
            banner.style.display = 'block';
        } else {
            banner.style.display = 'none';
        }

        // Sync live 3D model
        if (window.KayuWorks3D && window.KayuWorks3D.isReady) {
            window.KayuWorks3D.update({
                size: sizeLabel,
                color: colorLabel,
                wood: woodLabel,
                engraving: rawText,
            });
        }

        // Keep 2D photo preview in sync
        const comboKey = colorLabel + ' ' + woodLabel;
        document.getElementById('preview_title').innerText = comboKey;
        if (forceImage || comboKey !== lastPreviewKey) {
            lastPreviewKey = comboKey;
            const frame = document.getElementById('preview-frame');
            const img = document.getElementById('preview_image');
            frame.classList.add('loading');
            img.onload = function () { frame.classList.remove('loading'); };
            img.onerror = function () { frame.classList.remove('loading'); };
            img.src = 'get_image.php?preview=' + encodeURIComponent(comboKey);
        }
    }

    document.addEventListener('click', function (e) {
        const tip = document.getElementById('engraving-tip');
        if (tip && !tip.contains(e.target)) {
            tip.classList.remove('open');
        }
    });

    window.addEventListener('kayuworks3d:loaded', init3DIfReady);

    // Fallback automatically if CDN module fails to load (e.g. offline)
    setTimeout(function () {
        if (!threeInitialized) {
            fallbackToPhotoPreview();
        }
    }, 5500);

    document.addEventListener('DOMContentLoaded', function () {
        syncStudio(false);
        init3DIfReady();
    });
    </script>
    <script type="module" src="rehal_3d.js"></script>
</body>
</html>
