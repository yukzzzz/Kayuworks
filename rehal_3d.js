// rehal_3d.js — Interactive Three.js 3D Rehal Preview for KayuWorks
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

const COLOR_PALETTES = {
    'White':  { base: '#EFE8DC', vein: '#D9CFC0', groove: '#7B644F', rim: 'rgba(255, 252, 245, 0.7)' },
    'Brown':  { base: '#7B4E2A', vein: '#533117', groove: '#2D180A', rim: 'rgba(220, 178, 130, 0.35)' },
    'Maroon': { base: '#6D252B', vein: '#461419', groove: '#280A0D', rim: 'rgba(218, 155, 145, 0.3)' },
};

const WOOD_SPECS = {
    'Rubber Wood':         { roughness: 0.56, metalness: 0.03, bumpScale: 0.018, grainStrength: 0.42, knotCount: 2 },
    'PVC Wood':            { roughness: 0.34, metalness: 0.06, bumpScale: 0.005, grainStrength: 0.14, knotCount: 0 },
    'Premium Teak (Jati)': { roughness: 0.44, metalness: 0.05, bumpScale: 0.028, grainStrength: 0.78, knotCount: 4 },
};

const DEFAULT_CAM_POS = new THREE.Vector3(3.15, 2.25, 4.05);
const DEFAULT_TARGET  = new THREE.Vector3(0, 0.9, 0);

let renderer = null;
let scene = null;
let camera = null;
let controls = null;
let containerEl = null;
let canvasEl = null;
let rehalGroup = null;
let woodMaterial = null;
let colorTex = null;
let bumpTex = null;
let engraveTex = null;
let engraveCanvas = null;
let engraveCtx = null;
let baseMinY = 0;

let currentScale = 1.0;
let targetScale  = 1.0;
let resettingCamera = false;
let animFrameId = null;
let resizeObserver = null;

let currentState = {
    size: 'A4 Size Standard',
    color: 'White',
    wood: 'Rubber Wood',
    engraving: '',
};

function hexToRgb(hex) {
    const clean = hex.replace('#', '');
    const num = parseInt(clean, 16);
    return { r: (num >> 16) & 255, g: (num >> 8) & 255, b: num & 255 };
}

function createWoodTextures(colorName, woodName) {
    const pal  = COLOR_PALETTES[colorName] || COLOR_PALETTES['White'];
    const spec = WOOD_SPECS[woodName] || WOOD_SPECS['Rubber Wood'];
    const size = 512;

    const cCanvas = document.createElement('canvas');
    cCanvas.width = size;
    cCanvas.height = size;
    const cCtx = cCanvas.getContext('2d');

    const bCanvas = document.createElement('canvas');
    bCanvas.width = size;
    bCanvas.height = size;
    const bCtx = bCanvas.getContext('2d');

    const baseRgb = hexToRgb(pal.base);
    const veinRgb = hexToRgb(pal.vein);

    cCtx.fillStyle = pal.base;
    cCtx.fillRect(0, 0, size, size);

    bCtx.fillStyle = '#808080';
    bCtx.fillRect(0, 0, size, size);

    // Subtle lengthwise wood grain streaks & cathedral waves
    const lineCount = woodName === 'PVC Wood' ? 40 : 120;
    for (let i = 0; i < lineCount; i++) {
        const yBase = (i / lineCount) * size;
        const alpha = (0.08 + ((i * 37) % 100) / 100 * 0.34) * spec.grainStrength;
        const waveAmp = (woodName === 'Premium Teak (Jati)' ? 10 : 4) * (0.4 + ((i * 19) % 10) / 10);
        const waveFreq = 0.012 + ((i * 13) % 7) * 0.002;
        const phase = (i * 0.73) % (Math.PI * 2);

        const r = Math.round(baseRgb.r * (1 - alpha) + veinRgb.r * alpha);
        const g = Math.round(baseRgb.g * (1 - alpha) + veinRgb.g * alpha);
        const b = Math.round(baseRgb.b * (1 - alpha) + veinRgb.b * alpha);

        cCtx.strokeStyle = `rgb(${r},${g},${b})`;
        cCtx.lineWidth = woodName === 'Premium Teak (Jati)' ? 1.5 + (i % 4) : 1.0 + (i % 2);
        cCtx.beginPath();

        const bVal = Math.round(128 - alpha * 70);
        bCtx.strokeStyle = `rgb(${bVal},${bVal},${bVal})`;
        bCtx.lineWidth = cCtx.lineWidth;
        bCtx.beginPath();

        for (let x = 0; x <= size; x += 8) {
            const y = yBase + Math.sin(x * waveFreq + phase) * waveAmp + Math.cos(x * 0.005 + i) * (waveAmp * 0.35);
            if (x === 0) {
                cCtx.moveTo(x, y);
                bCtx.moveTo(x, y);
            } else {
                cCtx.lineTo(x, y);
                bCtx.lineTo(x, y);
            }
        }
        cCtx.stroke();
        bCtx.stroke();
    }

    // Subtle organic wood knots for natural timber
    for (let k = 0; k < spec.knotCount; k++) {
        const kx = 90 + ((k * 173) % (size - 180));
        const ky = 80 + ((k * 227) % (size - 160));
        const kr = 14 + (k % 3) * 8;

        for (let ring = 4; ring >= 1; ring--) {
            const rx = kr * ring * 0.65;
            const ry = kr * ring * 0.28;
            cCtx.strokeStyle = `rgba(${veinRgb.r},${veinRgb.g},${veinRgb.b},${0.16 * spec.grainStrength})`;
            cCtx.lineWidth = 1.6;
            cCtx.beginPath();
            cCtx.ellipse(kx, ky, rx, ry, 0.08 * (k - 1), 0, Math.PI * 2);
            cCtx.stroke();
        }
    }

    const newColorTex = new THREE.CanvasTexture(cCanvas);
    newColorTex.wrapS = THREE.RepeatWrapping;
    newColorTex.wrapT = THREE.RepeatWrapping;
    newColorTex.repeat.set(0.42, 0.42);
    newColorTex.colorSpace = THREE.SRGBColorSpace;

    const newBumpTex = new THREE.CanvasTexture(bCanvas);
    newBumpTex.wrapS = THREE.RepeatWrapping;
    newBumpTex.wrapT = THREE.RepeatWrapping;
    newBumpTex.repeat.set(0.42, 0.42);

    return { colorTex: newColorTex, bumpTex: newBumpTex, spec };
}

function redrawEngraving(text, colorName) {
    if (!engraveCtx || !engraveCanvas || !engraveTex) return;
    const w = engraveCanvas.width;
    const h = engraveCanvas.height;
    const pal = COLOR_PALETTES[colorName] || COLOR_PALETTES['White'];

    engraveCtx.clearRect(0, 0, w, h);

    // Traditional carved geometric double-border frame
    const pad = 42;
    engraveCtx.strokeStyle = pal.groove;
    engraveCtx.globalAlpha = 0.55;
    engraveCtx.lineWidth = 5;
    engraveCtx.strokeRect(pad, pad, w - pad * 2, h - pad * 2);

    engraveCtx.lineWidth = 2.5;
    engraveCtx.strokeRect(pad + 16, pad + 16, w - (pad + 16) * 2, h - (pad + 16) * 2);

    // Small decorative corner diamonds
    const corners = [
        [pad + 16, pad + 16],
        [w - pad - 16, pad + 16],
        [pad + 16, h - pad - 16],
        [w - pad - 16, h - pad - 16],
    ];
    engraveCtx.fillStyle = pal.groove;
    corners.forEach(([cx, cy]) => {
        engraveCtx.beginPath();
        engraveCtx.moveTo(cx, cy - 11);
        engraveCtx.lineTo(cx + 11, cy);
        engraveCtx.lineTo(cx, cy + 11);
        engraveCtx.lineTo(cx - 11, cy);
        engraveCtx.closePath();
        engraveCtx.fill();
    });

    // Subtle top ornament arc / emblem
    engraveCtx.globalAlpha = 0.45;
    engraveCtx.beginPath();
    engraveCtx.moveTo(w / 2 - 58, 118);
    engraveCtx.lineTo(w / 2 - 14, 118);
    engraveCtx.moveTo(w / 2 + 14, 118);
    engraveCtx.lineTo(w / 2 + 58, 118);
    engraveCtx.lineWidth = 3;
    engraveCtx.stroke();

    engraveCtx.beginPath();
    engraveCtx.moveTo(w / 2, 106);
    engraveCtx.lineTo(w / 2 + 10, 118);
    engraveCtx.lineTo(w / 2, 130);
    engraveCtx.lineTo(w / 2 - 10, 118);
    engraveCtx.closePath();
    engraveCtx.fill();

    // Small KayuWorks emblem below when engraving is empty
    const cleanText = (text || '').trim();
    if (cleanText.length > 0) {
        let fontSize = 96;
        const maxWidth = w - 180;
        engraveCtx.font = `700 ${fontSize}px Georgia, "Playfair Display", serif`;
        while (fontSize > 34 && engraveCtx.measureText(cleanText).width > maxWidth) {
            fontSize -= 4;
            engraveCtx.font = `700 ${fontSize}px Georgia, "Playfair Display", serif`;
        }

        engraveCtx.textAlign = 'center';
        engraveCtx.textBaseline = 'middle';
        const textY = h * 0.54;

        // Lower-right subtle highlight rim for debossed laser-carved look
        engraveCtx.globalAlpha = 0.8;
        engraveCtx.fillStyle = pal.rim;
        engraveCtx.fillText(cleanText, w / 2 + 2.5, textY + 3);

        // Main carved groove
        engraveCtx.globalAlpha = 0.92;
        engraveCtx.fillStyle = pal.groove;
        engraveCtx.fillText(cleanText, w / 2, textY);
    } else {
        // Subtle traditional motif center diamond when no name entered
        engraveCtx.globalAlpha = 0.34;
        engraveCtx.strokeStyle = pal.groove;
        engraveCtx.lineWidth = 4;
        const cx = w / 2;
        const cy = h * 0.55;
        for (let r = 0; r < 2; r++) {
            engraveCtx.save();
            engraveCtx.translate(cx, cy);
            engraveCtx.rotate(r * (Math.PI / 4));
            engraveCtx.strokeRect(-42, -42, 84, 84);
            engraveCtx.restore();
        }
    }

    engraveCtx.globalAlpha = 1;
    engraveTex.needsUpdate = true;
}

function createRehalBoardShape() {
    // Traditional handcrafted rehal silhouette (centered on X = 0, Y = 0)
    const hw = 1.02;  // half-width (total ~2.04)
    const hh = 1.38;  // half-height (total ~2.76)

    const shape = new THREE.Shape();
    // Bottom-left foot
    shape.moveTo(-hw + 0.08, -hh);
    shape.lineTo(-0.34, -hh);
    // Curved bottom arch notch between feet
    shape.quadraticCurveTo(-0.28, -hh + 0.24, 0, -hh + 0.30);
    shape.quadraticCurveTo(0.28, -hh + 0.24, 0.34, -hh);
    // Bottom-right foot
    shape.lineTo(hw - 0.08, -hh);
    shape.quadraticCurveTo(hw, -hh, hw, -hh + 0.12);

    // Right edge curving slightly inward near pivot waist
    shape.lineTo(hw, -0.35);
    shape.quadraticCurveTo(hw - 0.04, 0, hw, 0.35);
    shape.lineTo(hw, hh - 0.42);

    // Ornate scalloped upper crest
    shape.quadraticCurveTo(hw, hh - 0.16, hw - 0.24, hh - 0.12);
    shape.quadraticCurveTo(0.46, hh - 0.10, 0.32, hh + 0.04);
    shape.quadraticCurveTo(0.14, hh + 0.20, 0, hh + 0.22);
    shape.quadraticCurveTo(-0.14, hh + 0.20, -0.32, hh + 0.04);
    shape.quadraticCurveTo(-0.46, hh - 0.10, -hw + 0.24, hh - 0.12);
    shape.quadraticCurveTo(-hw, hh - 0.16, -hw, hh - 0.42);

    // Left edge back to bottom-left foot
    shape.lineTo(-hw, 0.35);
    shape.quadraticCurveTo(-hw + 0.04, 0, -hw, -0.35);
    shape.lineTo(-hw, -hh + 0.12);
    shape.quadraticCurveTo(-hw, -hh, -hw + 0.08, -hh);

    return shape;
}

function buildRehalModel() {
    const group = new THREE.Group();
    const shape = createRehalBoardShape();

    const extrudeDepth = 0.11;
    const bevel = 0.022;
    const boardGeom = new THREE.ExtrudeGeometry(shape, {
        depth: extrudeDepth,
        bevelEnabled: true,
        bevelThickness: bevel,
        bevelSize: bevel,
        bevelSegments: 3,
        curveSegments: 24,
    });
    // Center geometry along Z so rotations pivot around its middle thickness
    boardGeom.translate(0, 0, -extrudeDepth / 2);

    woodMaterial = new THREE.MeshStandardMaterial({
        color: 0xffffff,
        roughness: 0.56,
        metalness: 0.03,
        bumpScale: 0.018,
    });

    const boardAngle = THREE.MathUtils.degToRad(39);

    // Board A — Front-facing book rest (tilted back toward -Z, facing +Z/+Y)
    const boardA = new THREE.Mesh(boardGeom, woodMaterial);
    boardA.rotation.x = -boardAngle;
    boardA.position.x = -0.004;
    boardA.castShadow = true;
    boardA.receiveShadow = true;

    // Board B — Rear interlocking panel (tilted forward toward +Z, offset slightly on Z to avoid z-fighting)
    const boardB = new THREE.Mesh(boardGeom, woodMaterial);
    boardB.rotation.x = boardAngle;
    boardB.position.set(0.004, 0, -0.002);
    boardB.castShadow = true;
    boardB.receiveShadow = true;

    // Subtle brass dowel pins along the center interlocking hinge
    const brassMat = new THREE.MeshStandardMaterial({
        color: 0xC59B5F,
        metalness: 0.78,
        roughness: 0.28,
    });
    const pinGeom = new THREE.CylinderGeometry(0.036, 0.036, 2.08, 16);
    pinGeom.rotateZ(Math.PI / 2);
    const pinMesh = new THREE.Mesh(pinGeom, brassMat);
    pinMesh.castShadow = true;

    const capGeom = new THREE.CylinderGeometry(0.056, 0.056, 0.04, 16);
    capGeom.rotateZ(Math.PI / 2);
    const capLeft = new THREE.Mesh(capGeom, brassMat);
    capLeft.position.x = -1.045;
    const capRight = new THREE.Mesh(capGeom, brassMat);
    capRight.position.x = 1.045;

    // Carved engraving overlay plane flush on the front face of Board A (upper book-rest area)
    engraveCanvas = document.createElement('canvas');
    engraveCanvas.width = 1024;
    engraveCanvas.height = 512;
    engraveCtx = engraveCanvas.getContext('2d');
    engraveTex = new THREE.CanvasTexture(engraveCanvas);
    engraveTex.colorSpace = THREE.SRGBColorSpace;
    engraveTex.anisotropy = 4;

    const engraveMat = new THREE.MeshBasicMaterial({
        map: engraveTex,
        transparent: true,
        depthWrite: false,
    });
    const engravePlane = new THREE.Mesh(new THREE.PlaneGeometry(1.72, 0.88), engraveMat);
    engravePlane.position.set(0, 0.70, extrudeDepth / 2 + bevel + 0.004);
    boardA.add(engravePlane);

    // Mirror subtle border on Board B back face too so 360° spin looks crafted from every angle
    const backPlane = new THREE.Mesh(new THREE.PlaneGeometry(1.72, 0.88), engraveMat);
    backPlane.position.set(0, 0.70, -(extrudeDepth / 2 + bevel + 0.004));
    backPlane.rotation.y = Math.PI;
    boardB.add(backPlane);

    group.add(boardA, boardB, pinMesh, capLeft, capRight);

    // Compute grounded offset so bottom feet rest flush on y = 0
    group.updateMatrixWorld(true);
    const box = new THREE.Box3().setFromObject(group);
    baseMinY = box.min.y;
    group.position.y = -baseMinY;

    return group;
}

function applyAppearance(state) {
    if (!woodMaterial || !rehalGroup) return;

    const { colorTex: newCol, bumpTex: newBump, spec } = createWoodTextures(state.color, state.wood);

    if (colorTex) colorTex.dispose();
    if (bumpTex) bumpTex.dispose();

    colorTex = newCol;
    bumpTex  = newBump;

    woodMaterial.map = colorTex;
    woodMaterial.bumpMap = bumpTex;
    woodMaterial.bumpScale = spec.bumpScale;
    woodMaterial.roughness = spec.roughness;
    woodMaterial.metalness = spec.metalness;
    woodMaterial.needsUpdate = true;

    redrawEngraving(state.engraving, state.color);

    targetScale = (state.size === 'A3 Size Large') ? 1.22 : 1.0;
}

function resizeRenderer() {
    if (!renderer || !camera || !containerEl) return;
    const width  = containerEl.clientWidth || 400;
    const height = containerEl.clientHeight || 320;
    if (width <= 0 || height <= 0) return;
    renderer.setSize(width, height, false);
    camera.aspect = width / height;
    camera.updateProjectionMatrix();
}

function animate() {
    animFrameId = requestAnimationFrame(animate);

    // Smooth A4 / A3 scale transition while keeping feet grounded on y = 0
    if (rehalGroup && Math.abs(targetScale - currentScale) > 0.001) {
        currentScale += (targetScale - currentScale) * 0.12;
        rehalGroup.scale.setScalar(currentScale);
        rehalGroup.position.y = -baseMinY * currentScale;
    }

    // Smooth camera reset
    if (resettingCamera && camera && controls) {
        camera.position.lerp(DEFAULT_CAM_POS, 0.1);
        controls.target.lerp(DEFAULT_TARGET, 0.1);
        if (camera.position.distanceTo(DEFAULT_CAM_POS) < 0.02) {
            camera.position.copy(DEFAULT_CAM_POS);
            controls.target.copy(DEFAULT_TARGET);
            resettingCamera = false;
        }
    }

    if (controls) controls.update();
    if (renderer && scene && camera) renderer.render(scene, camera);
}

window.KayuWorks3D = {
    isReady: false,

    init(containerId, canvasId, onFallback) {
        containerEl = document.getElementById(containerId);
        canvasEl    = document.getElementById(canvasId);
        if (!containerEl || !canvasEl) {
            if (typeof onFallback === 'function') onFallback();
            return false;
        }

        try {
            renderer = new THREE.WebGLRenderer({ canvas: canvasEl, antialias: true, alpha: true });
            renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
            renderer.outputColorSpace = THREE.SRGBColorSpace;
            renderer.toneMapping = THREE.ACESFilmicToneMapping;
            renderer.toneMappingExposure = 1.08;
            renderer.shadowMap.enabled = true;
            renderer.shadowMap.type = THREE.PCFSoftShadowMap;

            scene = new THREE.Scene();

            const w = containerEl.clientWidth || 400;
            const h = containerEl.clientHeight || 320;
            camera = new THREE.PerspectiveCamera(36, w / h, 0.1, 100);
            camera.position.copy(DEFAULT_CAM_POS);

            controls = new OrbitControls(camera, renderer.domElement);
            controls.target.copy(DEFAULT_TARGET);
            controls.enableDamping = true;
            controls.dampingFactor = 0.06;
            controls.enablePan = false;
            controls.minDistance = 2.6;
            controls.maxDistance = 8.5;
            controls.maxPolarAngle = Math.PI / 2 - 0.04;
            controls.autoRotate = true;
            controls.autoRotateSpeed = 1.1;
            controls.addEventListener('start', () => {
                resettingCamera = false;
            });

            // Warm 3-point studio lighting
            const hemiLight = new THREE.HemisphereLight(0xFFF6E6, 0x6F543D, 0.95);
            scene.add(hemiLight);

            const keyLight = new THREE.DirectionalLight(0xFFEED2, 1.55);
            keyLight.position.set(4.5, 6.5, 4.2);
            keyLight.castShadow = true;
            keyLight.shadow.mapSize.width = 1024;
            keyLight.shadow.mapSize.height = 1024;
            keyLight.shadow.camera.near = 1;
            keyLight.shadow.camera.far = 20;
            const d = 3.2;
            keyLight.shadow.camera.left = -d;
            keyLight.shadow.camera.right = d;
            keyLight.shadow.camera.top = d;
            keyLight.shadow.camera.bottom = -d;
            keyLight.shadow.bias = -0.0005;
            scene.add(keyLight);

            const fillLight = new THREE.DirectionalLight(0xE8D8C3, 0.58);
            fillLight.position.set(-4.5, 3.0, -2.5);
            scene.add(fillLight);

            const rimLight = new THREE.DirectionalLight(0xFFF2DC, 0.42);
            rimLight.position.set(0, 3.5, -5.0);
            scene.add(rimLight);

            // Soft ground shadow plane
            const floor = new THREE.Mesh(
                new THREE.PlaneGeometry(14, 14),
                new THREE.ShadowMaterial({ opacity: 0.22 })
            );
            floor.rotation.x = -Math.PI / 2;
            floor.position.y = 0;
            floor.receiveShadow = true;
            scene.add(floor);

            rehalGroup = buildRehalModel();
            scene.add(rehalGroup);

            applyAppearance(currentState);
            resizeRenderer();

            if (typeof ResizeObserver !== 'undefined') {
                resizeObserver = new ResizeObserver(() => resizeRenderer());
                resizeObserver.observe(containerEl);
            } else {
                window.addEventListener('resize', resizeRenderer);
            }

            this.isReady = true;
            animate();
            return true;
        } catch (err) {
            console.warn('KayuWorks 3D preview fallback:', err);
            if (typeof onFallback === 'function') onFallback();
            return false;
        }
    },

    update(nextState) {
        currentState = {
            size: nextState.size || currentState.size,
            color: nextState.color || currentState.color,
            wood: nextState.wood || currentState.wood,
            engraving: typeof nextState.engraving === 'string' ? nextState.engraving : currentState.engraving,
        };
        if (this.isReady) {
            applyAppearance(currentState);
        }
    },

    resetView() {
        resettingCamera = true;
    },

    toggleAutoRotate() {
        if (!controls) return false;
        controls.autoRotate = !controls.autoRotate;
        return controls.autoRotate;
    },

    resize() {
        resizeRenderer();
    },
};

// Notify custom_order.php once module finishes loading
window.dispatchEvent(new CustomEvent('kayuworks3d:loaded'));
