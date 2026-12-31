// rehal_3d.js — Interactive Three.js 3D Preview of KayuWorks Modern Folding Table-Style Rehal
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

const COLOR_PALETTES = {
    'White':  { base: '#F1ECE4', vein: '#DBD2C3', groove: '#2B1B12', rim: 'rgba(255, 252, 245, 0.55)' },
    'Brown':  { base: '#7B4E2A', vein: '#533117', groove: '#231207', rim: 'rgba(220, 178, 130, 0.28)' },
    'Maroon': { base: '#6D252B', vein: '#461419', groove: '#21070A', rim: 'rgba(218, 155, 145, 0.25)' },
};

const WOOD_SPECS = {
    'Rubber Wood':         { roughness: 0.56, metalness: 0.03, bumpScale: 0.016, grainStrength: 0.42, knotCount: 2 },
    'PVC Wood':            { roughness: 0.34, metalness: 0.06, bumpScale: 0.005, grainStrength: 0.14, knotCount: 0 },
    'Premium Teak (Jati)': { roughness: 0.44, metalness: 0.05, bumpScale: 0.028, grainStrength: 0.80, knotCount: 4 },
};

// Camera framed at front-right 3/4 view to show tilted engraved board,
// front stopper ledge, slotted horizontal deck, rear kickstand, and folding legs.
const DEFAULT_CAM_POS = new THREE.Vector3(2.95, 2.35, 3.65);
const DEFAULT_TARGET  = new THREE.Vector3(0, 0.95, 0);

// Physical dimensions (units ≈ 10cm scaled nicely for viewport)
const BOARD_W       = 2.35;
const BOARD_D       = 1.72;
const BOARD_T       = 0.085;
const DECK_BOTTOM_Y = 0.86;
const DECK_TOP_Y    = DECK_BOTTOM_Y + BOARD_T;
const TILT_RAD      = THREE.MathUtils.degToRad(32);

let renderer = null;
let scene = null;
let camera = null;
let controls = null;
let containerEl = null;
let canvasEl = null;
let rehalGroup = null;
let woodMaterial = null;
let edgeMaterial = null;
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

    const lineCount = woodName === 'PVC Wood' ? 36 : 120;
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

    for (let k = 0; k < spec.knotCount; k++) {
        const kx = 90 + ((k * 173) % (size - 180));
        const ky = 80 + ((k * 227) % (size - 160));
        const kr = 14 + (k % 3) * 8;

        for (let ring = 4; ring >= 1; ring--) {
            cCtx.strokeStyle = `rgba(${veinRgb.r},${veinRgb.g},${veinRgb.b},${0.16 * spec.grainStrength})`;
            cCtx.lineWidth = 1.6;
            cCtx.beginPath();
            cCtx.ellipse(kx, ky, kr * ring * 0.65, kr * ring * 0.28, 0.08 * (k - 1), 0, Math.PI * 2);
            cCtx.stroke();
        }
    }

    const newColorTex = new THREE.CanvasTexture(cCanvas);
    newColorTex.wrapS = THREE.RepeatWrapping;
    newColorTex.wrapT = THREE.RepeatWrapping;
    newColorTex.repeat.set(0.45, 0.45);
    newColorTex.colorSpace = THREE.SRGBColorSpace;

    const newBumpTex = new THREE.CanvasTexture(bCanvas);
    newBumpTex.wrapS = THREE.RepeatWrapping;
    newBumpTex.wrapT = THREE.RepeatWrapping;
    newBumpTex.repeat.set(0.45, 0.45);

    return { colorTex: newColorTex, bumpTex: newBumpTex, spec };
}

function drawIslamicStarMedallion(ctx, cx, cy, outerRadius, strokeColor) {
    ctx.save();
    ctx.translate(cx, cy);
    ctx.strokeStyle = strokeColor;
    ctx.fillStyle = strokeColor;
    ctx.lineJoin = 'miter';

    const sq = outerRadius * 1.414;

    // 8-pointed Islamic Star (Rub el Hizb): two overlapping rotated squares
    for (let i = 0; i < 2; i++) {
        ctx.save();
        ctx.rotate(i * (Math.PI / 4));

        // Outer border square
        ctx.lineWidth = 10;
        ctx.globalAlpha = 0.92;
        ctx.strokeRect(-sq / 2, -sq / 2, sq, sq);

        // Inner parallel border square
        ctx.lineWidth = 4.5;
        ctx.globalAlpha = 0.78;
        const innerSq = sq - 30;
        ctx.strokeRect(-innerSq / 2, -innerSq / 2, innerSq, innerSq);

        ctx.restore();
    }

    // Center ornamental double ring
    ctx.globalAlpha = 0.88;
    ctx.lineWidth = 5;
    ctx.beginPath();
    ctx.arc(0, 0, outerRadius * 0.56, 0, Math.PI * 2);
    ctx.stroke();

    ctx.globalAlpha = 0.72;
    ctx.lineWidth = 3;
    ctx.beginPath();
    ctx.arc(0, 0, outerRadius * 0.47, 0, Math.PI * 2);
    ctx.stroke();

    // Stylized geometric calligraphy rosette inside the medallion
    ctx.globalAlpha = 0.84;
    ctx.lineWidth = 4;
    const petalCount = 8;
    for (let p = 0; p < petalCount; p++) {
        const angle = (p * Math.PI * 2) / petalCount;
        ctx.save();
        ctx.rotate(angle);
        ctx.beginPath();
        ctx.moveTo(0, -outerRadius * 0.12);
        ctx.quadraticCurveTo(outerRadius * 0.16, -outerRadius * 0.28, 0, -outerRadius * 0.43);
        ctx.quadraticCurveTo(-outerRadius * 0.16, -outerRadius * 0.28, 0, -outerRadius * 0.12);
        ctx.stroke();
        ctx.restore();
    }

    // Central geometric flourish lines
    ctx.lineWidth = 6;
    ctx.beginPath();
    ctx.arc(0, 0, outerRadius * 0.14, 0, Math.PI * 2);
    ctx.stroke();

    ctx.beginPath();
    ctx.moveTo(-outerRadius * 0.28, 0);
    ctx.quadraticCurveTo(0, -outerRadius * 0.10, outerRadius * 0.28, 0);
    ctx.moveTo(-outerRadius * 0.24, outerRadius * 0.11);
    ctx.quadraticCurveTo(0, outerRadius * 0.22, outerRadius * 0.24, outerRadius * 0.11);
    ctx.lineWidth = 4.5;
    ctx.stroke();

    // 8 small accent dots in star points
    ctx.globalAlpha = 0.85;
    for (let p = 0; p < 8; p++) {
        const a = (p * Math.PI) / 4;
        const r = outerRadius * 0.82;
        ctx.beginPath();
        ctx.arc(Math.cos(a) * r, Math.sin(a) * r, 5, 0, Math.PI * 2);
        ctx.fill();
    }

    ctx.restore();
}

function redrawEngraving(text, colorName) {
    if (!engraveCtx || !engraveCanvas || !engraveTex) return;
    const w = engraveCanvas.width;
    const h = engraveCanvas.height;
    const pal = COLOR_PALETTES[colorName] || COLOR_PALETTES['White'];

    engraveCtx.clearRect(0, 0, w, h);

    // Subtle outer hairline border matching laser-cut deck aesthetics
    engraveCtx.globalAlpha = 0.22;
    engraveCtx.strokeStyle = pal.groove;
    engraveCtx.lineWidth = 3;
    engraveCtx.strokeRect(24, 24, w - 48, h - 48);

    // Upper-center 8-pointed Islamic Star (Rub el Hizb) medallion (as seen in reference photo)
    drawIslamicStarMedallion(engraveCtx, w / 2, h * 0.36, 178, pal.groove);

    // Live laser-engraved name below the medallion (defaults to "My Rehal" when empty)
    const displayText = (text || '').trim() || 'My Rehal';
    let fontSize = 116;
    const maxWidth = w - 140;
    engraveCtx.font = `700 ${fontSize}px "Playfair Display", Georgia, serif`;
    while (fontSize > 40 && engraveCtx.measureText(displayText).width > maxWidth) {
        fontSize -= 4;
        engraveCtx.font = `700 ${fontSize}px "Playfair Display", Georgia, serif`;
    }

    engraveCtx.textAlign = 'center';
    engraveCtx.textBaseline = 'middle';
    const textY = h * 0.81;

    // Subtle highlight edge for debossed laser-carved illusion
    engraveCtx.globalAlpha = 0.6;
    engraveCtx.fillStyle = pal.rim;
    engraveCtx.fillText(displayText, w / 2 + 2, textY + 2.5);

    // Main dark laser-carved lettering
    engraveCtx.globalAlpha = (text || '').trim().length > 0 ? 0.94 : 0.72;
    engraveCtx.fillStyle = pal.groove;
    engraveCtx.fillText(displayText, w / 2, textY);

    engraveCtx.globalAlpha = 1;
    engraveTex.needsUpdate = true;
}

function createRoundedRectShape(width, height, radius) {
    const hw = width / 2;
    const hh = height / 2;
    const r = Math.min(radius, hw, hh);
    const s = new THREE.Shape();
    s.moveTo(-hw + r, -hh);
    s.lineTo(hw - r, -hh);
    s.quadraticCurveTo(hw, -hh, hw, -hh + r);
    s.lineTo(hw, hh - r);
    s.quadraticCurveTo(hw, hh, hw - r, hh);
    s.lineTo(-hw + r, hh);
    s.quadraticCurveTo(-hw, hh, -hw, hh - r);
    s.lineTo(-hw, -hh + r);
    s.quadraticCurveTo(-hw, -hh, -hw + r, -hh);
    return s;
}

function makePanelMesh(width, depth, thickness, cornerRadius, faceMat, sideMat) {
    const shape = createRoundedRectShape(width, depth, cornerRadius);
    const geom = new THREE.ExtrudeGeometry(shape, {
        depth: thickness,
        bevelEnabled: true,
        bevelThickness: 0.008,
        bevelSize: 0.008,
        bevelSegments: 2,
        curveSegments: 16,
    });
    // Lay flat on XZ plane: bottom at y = 0, top at y = thickness
    geom.rotateX(-Math.PI / 2);
    const mesh = new THREE.Mesh(geom, [faceMat, sideMat]);
    mesh.castShadow = true;
    mesh.receiveShadow = true;
    return mesh;
}

function buildRehalModel() {
    const group = new THREE.Group();

    woodMaterial = new THREE.MeshStandardMaterial({
        color: 0xffffff,
        roughness: 0.56,
        metalness: 0.03,
        bumpScale: 0.016,
    });

    // Authentic dark laser-cut wood edge (matching both reference photos)
    edgeMaterial = new THREE.MeshStandardMaterial({
        color: 0x2B1B12,
        roughness: 0.78,
        metalness: 0.04,
    });

    const slotMat = new THREE.MeshStandardMaterial({
        color: 0x1E120B,
        roughness: 0.85,
        metalness: 0.02,
    });

    const brassMat = new THREE.MeshStandardMaterial({
        color: 0xC59B5F,
        metalness: 0.76,
        roughness: 0.30,
    });

    // ---------------------------------------------------------
    // 1. HORIZONTAL BASE DECK (middle flat slotted platform)
    // ---------------------------------------------------------
    const deck = makePanelMesh(BOARD_W, BOARD_D, BOARD_T, 0.09, woodMaterial, edgeMaterial);
    deck.position.set(0, DECK_BOTTOM_Y, 0);
    group.add(deck);

    // 3 dark angle-adjustment slots on top of horizontal deck
    const slotPositionsZ = [-0.14, -0.34, -0.54];
    slotPositionsZ.forEach((sz) => {
        const slot = new THREE.Mesh(new THREE.BoxGeometry(0.56, 0.012, 0.055), slotMat);
        slot.position.set(0, DECK_TOP_Y + 0.008, sz);
        group.add(slot);
    });

    // Rectangular center cutout recess visible on the horizontal deck
    const deckCutout = new THREE.Mesh(new THREE.BoxGeometry(0.46, 0.012, 0.38), slotMat);
    deckCutout.position.set(0, DECK_TOP_Y + 0.008, 0.22);
    group.add(deckCutout);

    // Subtle dark front lip trim along deck front edge
    const deckTrim = new THREE.Mesh(new THREE.BoxGeometry(BOARD_W - 0.14, 0.018, 0.03), edgeMaterial);
    deckTrim.position.set(0, DECK_BOTTOM_Y + BOARD_T / 2, BOARD_D / 2 + 0.006);
    group.add(deckTrim);

    // ---------------------------------------------------------
    // 2. TWO FOLDING SIDE LEGS (slightly splayed beneath deck)
    // ---------------------------------------------------------
    const legDepth = 1.48;
    const legThick = 0.072;
    const splayRad = THREE.MathUtils.degToRad(9);
    const legHeight = DECK_BOTTOM_Y / Math.cos(splayRad);

    // Extruded leg panel shape with gently rounded bottom corners & top pivot edge
    const legShape = createRoundedRectShape(legDepth, legHeight, 0.09);
    const legGeom = new THREE.ExtrudeGeometry(legShape, {
        depth: legThick,
        bevelEnabled: true,
        bevelThickness: 0.007,
        bevelSize: 0.007,
        bevelSegments: 2,
        curveSegments: 16,
    });
    legGeom.translate(0, 0, -legThick / 2);
    // Rotate so wide panel faces outward along ±X
    legGeom.rotateY(Math.PI / 2);

    const legOffsetX = 0.88;
    const legCenterY = DECK_BOTTOM_Y / 2;

    const leftLeg = new THREE.Mesh(legGeom, [woodMaterial, edgeMaterial]);
    leftLeg.position.set(-legOffsetX, legCenterY, 0);
    leftLeg.rotation.z = -splayRad;
    leftLeg.castShadow = true;
    leftLeg.receiveShadow = true;

    const rightLeg = new THREE.Mesh(legGeom, [woodMaterial, edgeMaterial]);
    rightLeg.position.set(legOffsetX, legCenterY, 0);
    rightLeg.rotation.z = splayRad;
    rightLeg.castShadow = true;
    rightLeg.receiveShadow = true;

    // Subtle dark laser-cut horizontal notch accent on outer leg faces (matching ref photo 2)
    const legDetailGeom = new THREE.BoxGeometry(0.012, 0.16, 0.36);
    const leftDetail = new THREE.Mesh(legDetailGeom, edgeMaterial);
    leftDetail.position.set(-legThick / 2 - 0.008, 0.14, 0);
    leftLeg.add(leftDetail);

    const rightDetail = new THREE.Mesh(legDetailGeom, edgeMaterial);
    rightDetail.position.set(legThick / 2 + 0.008, 0.14, 0);
    rightLeg.add(rightDetail);

    group.add(leftLeg, rightLeg);

    // Center folding under-brace / tab linking the underside of the deck (seen in ref photo 2)
    const bracePanel = new THREE.Mesh(
        new THREE.BoxGeometry(0.95, 0.24, 0.055),
        [edgeMaterial, edgeMaterial, edgeMaterial, edgeMaterial, woodMaterial, woodMaterial]
    );
    bracePanel.position.set(0, DECK_BOTTOM_Y - 0.14, 0.14);
    bracePanel.rotation.x = THREE.MathUtils.degToRad(16);
    bracePanel.castShadow = true;
    bracePanel.receiveShadow = true;
    group.add(bracePanel);

    // Cross rail under the rear edge for structural sturdiness
    const rearRail = new THREE.Mesh(
        new THREE.BoxGeometry(legOffsetX * 2 - 0.04, 0.12, 0.055),
        [edgeMaterial, edgeMaterial, edgeMaterial, edgeMaterial, woodMaterial, woodMaterial]
    );
    rearRail.position.set(0, DECK_BOTTOM_Y - 0.12, -0.52);
    rearRail.castShadow = true;
    group.add(rearRail);

    // ---------------------------------------------------------
    // 3. FRONT HINGES (connecting horizontal deck & top reading board)
    // ---------------------------------------------------------
    const hingeZ = BOARD_D / 2 - 0.04;
    const hingeY = DECK_TOP_Y + 0.008;
    const hingeGeom = new THREE.CylinderGeometry(0.022, 0.022, 0.24, 14);
    hingeGeom.rotateZ(Math.PI / 2);
    [-0.74, 0.74].forEach((hx) => {
        const hinge = new THREE.Mesh(hingeGeom, brassMat);
        hinge.position.set(hx, hingeY, hingeZ);
        hinge.castShadow = true;
        group.add(hinge);
    });

    // ---------------------------------------------------------
    // 4. TILTED TOP READING BOARD + BOOK-STOPPER LEDGE
    // ---------------------------------------------------------
    const topPivot = new THREE.Group();
    topPivot.position.set(0, hingeY, hingeZ);
    topPivot.rotation.x = TILT_RAD;

    const topBoard = makePanelMesh(BOARD_W, BOARD_D, BOARD_T, 0.09, woodMaterial, edgeMaterial);
    // Shift backward from the front hinge so z goes from 0 (front) to -BOARD_D (top/rear)
    topBoard.position.set(0, 0, -BOARD_D / 2);
    topPivot.add(topBoard);

    // Raised front book-stopper ledge along the front-bottom edge
    const stopperMats = [edgeMaterial, edgeMaterial, edgeMaterial, edgeMaterial, woodMaterial, edgeMaterial];
    const stopper = new THREE.Mesh(new THREE.BoxGeometry(BOARD_W - 0.04, 0.135, 0.068), stopperMats);
    stopper.position.set(0, BOARD_T + 0.064, -0.036);
    stopper.castShadow = true;
    stopper.receiveShadow = true;
    topPivot.add(stopper);

    // Crisp dark front accent strip along the stopper face (echoes ref photo 1 & 2)
    const stopperTrim = new THREE.Mesh(new THREE.BoxGeometry(BOARD_W - 0.06, 0.04, 0.01), edgeMaterial);
    stopperTrim.position.set(0, BOARD_T + 0.065, 0.002);
    topPivot.add(stopperTrim);

    // Live laser-engraved artwork overlay on the tilted reading board
    engraveCanvas = document.createElement('canvas');
    engraveCanvas.width = 1024;
    engraveCanvas.height = 768;
    engraveCtx = engraveCanvas.getContext('2d');
    engraveTex = new THREE.CanvasTexture(engraveCanvas);
    engraveTex.colorSpace = THREE.SRGBColorSpace;
    engraveTex.anisotropy = 4;

    const engraveMat = new THREE.MeshBasicMaterial({
        map: engraveTex,
        transparent: true,
        depthWrite: false,
    });
    const engravePlane = new THREE.Mesh(new THREE.PlaneGeometry(BOARD_W - 0.14, BOARD_D - 0.24), engraveMat);
    engravePlane.rotation.x = -Math.PI / 2;
    engravePlane.position.set(0, BOARD_T + 0.011, -BOARD_D / 2 - 0.05);
    topPivot.add(engravePlane);

    group.add(topPivot);

    // ---------------------------------------------------------
    // 5. ADJUSTABLE REAR KICKSTAND / PROP (flush between slot & board)
    // ---------------------------------------------------------
    const slotAnchor = new THREE.Vector3(0, DECK_TOP_Y + 0.004, -0.14);
    const boardContactLocal = 0.96; // distance backward from hinge along top board underside
    const boardAnchor = new THREE.Vector3(
        0,
        hingeY + boardContactLocal * Math.sin(TILT_RAD),
        hingeZ - boardContactLocal * Math.cos(TILT_RAD)
    );

    const delta = new THREE.Vector3().subVectors(boardAnchor, slotAnchor);
    const propLen = delta.length();
    const propMid = new THREE.Vector3().addVectors(slotAnchor, boardAnchor).multiplyScalar(0.5);
    const propAngleX = Math.atan2(delta.z, delta.y);

    const propFrame = new THREE.Group();
    propFrame.position.copy(propMid);
    propFrame.rotation.x = propAngleX;

    const strutGeom = new THREE.BoxGeometry(0.085, propLen, 0.05);
    const strutMats = [edgeMaterial, edgeMaterial, edgeMaterial, edgeMaterial, woodMaterial, woodMaterial];
    [-0.32, 0.32].forEach((sx) => {
        const strut = new THREE.Mesh(strutGeom, strutMats);
        strut.position.x = sx;
        strut.castShadow = true;
        strut.receiveShadow = true;
        propFrame.add(strut);
    });
    const propCross = new THREE.Mesh(new THREE.BoxGeometry(0.72, 0.085, 0.05), strutMats);
    propCross.position.y = propLen * 0.25;
    propCross.castShadow = true;
    propFrame.add(propCross);

    group.add(propFrame);

    // Ensure feet sit flush on y = 0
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

    if (rehalGroup && Math.abs(targetScale - currentScale) > 0.001) {
        currentScale += (targetScale - currentScale) * 0.12;
        rehalGroup.scale.setScalar(currentScale);
        rehalGroup.position.y = -baseMinY * currentScale;
    }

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
            controls.autoRotateSpeed = 1.0;
            controls.addEventListener('start', () => {
                resettingCamera = false;
            });

            // Warm 3-point studio lighting
            const hemiLight = new THREE.HemisphereLight(0xFFF6E6, 0x6F543D, 0.98);
            scene.add(hemiLight);

            const keyLight = new THREE.DirectionalLight(0xFFEED2, 1.55);
            keyLight.position.set(4.5, 6.8, 4.5);
            keyLight.castShadow = true;
            keyLight.shadow.mapSize.width = 1024;
            keyLight.shadow.mapSize.height = 1024;
            keyLight.shadow.camera.near = 1;
            keyLight.shadow.camera.far = 20;
            const d = 3.5;
            keyLight.shadow.camera.left = -d;
            keyLight.shadow.camera.right = d;
            keyLight.shadow.camera.top = d;
            keyLight.shadow.camera.bottom = -d;
            keyLight.shadow.bias = -0.0005;
            scene.add(keyLight);

            const fillLight = new THREE.DirectionalLight(0xE8D8C3, 0.62);
            fillLight.position.set(-4.5, 3.0, -2.5);
            scene.add(fillLight);

            const rimLight = new THREE.DirectionalLight(0xFFF2DC, 0.45);
            rimLight.position.set(0, 3.5, -5.0);
            scene.add(rimLight);

            // Soft ground shadow plane
            const floor = new THREE.Mesh(
                new THREE.PlaneGeometry(14, 14),
                new THREE.ShadowMaterial({ opacity: 0.24 })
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

window.dispatchEvent(new CustomEvent('kayuworks3d:loaded'));
