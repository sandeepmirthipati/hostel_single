/**
 * SHMS 3D engine — procedural PBR texture library
 * ------------------------------------------------------------------
 * Blender is not available in this environment, so every surface texture
 * is synthesised at runtime from seeded, tileable fBm noise on <canvas>.
 * Each generator returns a colour map (sRGB) and, where useful, a matching
 * height map that is used as a bump map so light catches joints, grain and
 * render texture. Textures are cached and shared between scenes.
 *
 * Licence: original procedural code written for this project (no third-party
 * texture assets are used).
 */
import * as THREE from 'three';

/* ------------------------------------------------------------------ */
/* Seeded random + tileable value noise                                */
/* ------------------------------------------------------------------ */
export function mulberry32(seed) {
    let s = seed >>> 0;
    return function rand() {
        s = (s + 0x6d2b79f5) | 0;
        let t = Math.imul(s ^ (s >>> 15), 1 | s);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

export function makeNoise(seed = 1) {
    const rand = mulberry32(seed);
    const perm = new Uint16Array(512);
    const vals = new Float32Array(256);
    for (let i = 0; i < 256; i += 1) {
        perm[i] = i;
        vals[i] = rand();
    }
    for (let i = 255; i > 0; i -= 1) {
        const j = Math.floor(rand() * (i + 1));
        const t = perm[i];
        perm[i] = perm[j];
        perm[j] = t;
    }
    for (let i = 0; i < 256; i += 1) perm[i + 256] = perm[i];

    const lattice = (x, y) => vals[perm[(perm[x & 255] + y) & 255]];

    /** Periodic value noise: tiles every `p` units. */
    function noise(x, y, p = 256) {
        const xi = Math.floor(x);
        const yi = Math.floor(y);
        const xf = x - xi;
        const yf = y - yi;
        const x0 = ((xi % p) + p) % p;
        const y0 = ((yi % p) + p) % p;
        const x1 = (x0 + 1) % p;
        const y1 = (y0 + 1) % p;
        const u = xf * xf * (3 - 2 * xf);
        const w = yf * yf * (3 - 2 * yf);
        const a = lattice(x0, y0);
        const b = lattice(x1, y0);
        const c = lattice(x0, y1);
        const d = lattice(x1, y1);
        return a + (b - a) * u + (c - a) * w + (a - b - c + d) * u * w;
    }

    /** Tileable fractal noise over a unit square (u, v in [0, 1)). */
    function fbm(u, v, base = 4, octaves = 4) {
        let sum = 0;
        let amp = 0.5;
        let norm = 0;
        let f = base;
        for (let i = 0; i < octaves; i += 1) {
            sum += amp * noise(u * f, v * f, f);
            norm += amp;
            amp *= 0.5;
            f *= 2;
        }
        return sum / norm;
    }

    return { noise, fbm, rand };
}

/* ------------------------------------------------------------------ */
/* Canvas helpers                                                      */
/* ------------------------------------------------------------------ */
const cache = new Map();
let maxAnisotropy = 4;

export function setMaxAnisotropy(value) {
    maxAnisotropy = Math.max(1, Math.min(8, value || 4));
}

function makeCanvas(w, h = w) {
    const canvas = document.createElement('canvas');
    canvas.width = w;
    canvas.height = h;
    return canvas;
}

function toTexture(canvas, { srgb = true, repeat = true } = {}) {
    const texture = new THREE.CanvasTexture(canvas);
    if (srgb) texture.colorSpace = THREE.SRGBColorSpace;
    if (repeat) texture.wrapS = texture.wrapT = THREE.RepeatWrapping;
    texture.anisotropy = maxAnisotropy;
    texture.generateMipmaps = true;
    texture.minFilter = THREE.LinearMipmapLinearFilter;
    texture.needsUpdate = true;
    return texture;
}

/**
 * Per-pixel painter. `fn(u, v, x, y)` returns [r, g, b, height(0..1)].
 * Produces { map, bump }.
 */
function pixelPair(size, fn) {
    const colorCanvas = makeCanvas(size);
    const bumpCanvas = makeCanvas(size);
    const cctx = colorCanvas.getContext('2d');
    const bctx = bumpCanvas.getContext('2d');
    const cimg = cctx.createImageData(size, size);
    const bimg = bctx.createImageData(size, size);
    const cd = cimg.data;
    const bd = bimg.data;
    for (let y = 0; y < size; y += 1) {
        const v = y / size;
        for (let x = 0; x < size; x += 1) {
            const u = x / size;
            const [r, g, b, h] = fn(u, v, x, y);
            const i = (y * size + x) * 4;
            cd[i] = r;
            cd[i + 1] = g;
            cd[i + 2] = b;
            cd[i + 3] = 255;
            const hv = Math.max(0, Math.min(255, h * 255));
            bd[i] = bd[i + 1] = bd[i + 2] = hv;
            bd[i + 3] = 255;
        }
    }
    cctx.putImageData(cimg, 0, 0);
    bctx.putImageData(bimg, 0, 0);
    return { map: toTexture(colorCanvas), bump: toTexture(bumpCanvas, { srgb: false }) };
}

function cached(key, factory) {
    if (!cache.has(key)) cache.set(key, factory());
    return cache.get(key);
}

const clamp255 = (v) => Math.max(0, Math.min(255, v));

/* ------------------------------------------------------------------ */
/* Architectural surfaces                                              */
/* ------------------------------------------------------------------ */

/** Fine exterior render / plaster (warm off-white). Tile ≈ 2.5 m. */
export function plaster(size = 512) {
    return cached(`plaster${size}`, () => {
        const n = makeNoise(11);
        return pixelPair(size, (u, v) => {
            const blot = n.fbm(u, v, 3, 3);
            const grain = n.fbm(u, v, 64, 2);
            const k = (blot - 0.5) * 14 + (grain - 0.5) * 10;
            return [clamp255(238 + k), clamp255(233 + k), clamp255(224 + k * 0.95), 0.45 + (grain - 0.5) * 0.9];
        });
    });
}

/** Board-formed light concrete for slab edges, coping and plinths. Tile ≈ 2 m. */
export function concrete(size = 512) {
    return cached(`concrete${size}`, () => {
        const n = makeNoise(23);
        return pixelPair(size, (u, v) => {
            const blot = n.fbm(u, v, 4, 4);
            const fine = n.fbm(u, v, 48, 2);
            const pore = n.noise(u * 220, v * 220, 220) > 0.93 ? -26 : 0;
            const k = (blot - 0.5) * 22 + (fine - 0.5) * 12 + pore;
            return [clamp255(204 + k), clamp255(200 + k), clamp255(192 + k), 0.5 + (fine - 0.5) * 0.7 + pore / 120];
        });
    });
}

/** Warm travertine cladding with staggered panel joints. Tile = 2.4 m × 2.4 m (4 × 4 panels). */
export function travertine(size = 1024) {
    return cached(`travertine${size}`, () => {
        const n = makeNoise(37);
        const rows = 4;
        const cols = 2;
        const tone = [];
        for (let i = 0; i < rows * cols * 2; i += 1) tone.push((n.rand() - 0.5) * 16);
        return pixelPair(size, (u, v) => {
            const row = Math.floor(v * rows);
            const shift = row % 2 ? 0.5 / cols : 0;
            const uu = (u + shift) % 1;
            const col = Math.floor(uu * cols);
            const fu = (uu * cols) % 1;
            const fv = (v * rows) % 1;
            const joint = fu < 0.006 || fu > 0.994 || fv < 0.012 || fv > 0.988;
            const vein = n.noise(u * 6, v * 90 + n.fbm(u, v, 4, 3) * 18, 6);
            const pits = n.noise(u * 300, v * 300, 300) > 0.9 ? -18 : 0;
            const t = tone[(row * cols + col) % tone.length];
            const k = t + (vein - 0.5) * 22 + pits;
            if (joint) return [150, 140, 126, 0.1];
            return [clamp255(216 + k), clamp255(202 + k), clamp255(180 + k * 0.9), 0.6 + (vein - 0.5) * 0.3 + pits / 100];
        });
    });
}

/** Dark honed granite for plinths and copings. Tile ≈ 1.2 m. */
export function granite(size = 512) {
    return cached(`granite${size}`, () => {
        const n = makeNoise(41);
        return pixelPair(size, (u, v) => {
            const s = n.noise(u * 180, v * 180, 180);
            const s2 = n.noise(u * 90 + 7, v * 90, 90);
            const speck = s > 0.82 ? 38 : s < 0.12 ? -14 : 0;
            const k = (s2 - 0.5) * 14 + speck;
            return [clamp255(56 + k), clamp255(58 + k), clamp255(61 + k), 0.5 + speck / 200];
        });
    });
}

/** Vertical teak-tone timber slats with grain and shadow grooves. 10 slats per tile (tile ≈ 1 m). */
export function woodSlats(size = 512) {
    return cached(`woodSlats${size}`, () => {
        const n = makeNoise(53);
        const slats = 10;
        const tones = Array.from({ length: slats }, () => (n.rand() - 0.5) * 26);
        return pixelPair(size, (u, v) => {
            const s = Math.floor(u * slats);
            const fu = (u * slats) % 1;
            const groove = fu < 0.08 || fu > 0.94;
            const grain = Math.sin((u * slats * 9 + n.fbm(u, v, 2, 3) * 7 + v) * Math.PI * 2) * 0.5 + 0.5;
            const fine = n.noise(u * 420, v * 30, 30);
            const k = tones[s] + (grain - 0.5) * 18 + (fine - 0.5) * 10;
            if (groove) return [clamp255(70 + k * 0.4), clamp255(46 + k * 0.3), clamp255(28 + k * 0.2), 0.05];
            return [clamp255(158 + k), clamp255(106 + k * 0.8), clamp255(66 + k * 0.6), 0.75 + (grain - 0.5) * 0.15];
        });
    });
}

/** Smooth timber (soffits, benches, decking boards running along U). Tile ≈ 1.6 m. */
export function timber(size = 512) {
    return cached(`timber${size}`, () => {
        const n = makeNoise(59);
        const boards = 8;
        const tones = Array.from({ length: boards }, () => (n.rand() - 0.5) * 22);
        return pixelPair(size, (u, v) => {
            const b = Math.floor(v * boards);
            const fv = (v * boards) % 1;
            const gap = fv < 0.035;
            const grain = Math.sin((v * boards * 14 + n.fbm(u, v, 3, 3) * 6 + u) * Math.PI * 2) * 0.5 + 0.5;
            const k = tones[b] + (grain - 0.5) * 16;
            if (gap) return [60, 40, 26, 0.05];
            return [clamp255(170 + k), clamp255(120 + k * 0.85), clamp255(78 + k * 0.7), 0.7 + (grain - 0.5) * 0.15];
        });
    });
}

/** Large-format sandstone pavers 600 × 600 with joints. Tile = 2.4 m (4 × 4 pavers). */
export function pavers(size = 1024) {
    return cached(`pavers${size}`, () => {
        const n = makeNoise(67);
        const grid = 4;
        const tones = Array.from({ length: grid * grid }, () => (n.rand() - 0.5) * 20);
        return pixelPair(size, (u, v) => {
            const cx = Math.floor(u * grid);
            const cy = Math.floor(v * grid);
            const fu = (u * grid) % 1;
            const fv = (v * grid) % 1;
            const joint = fu < 0.012 || fu > 0.988 || fv < 0.012 || fv > 0.988;
            const blot = n.fbm(u, v, 8, 3);
            const fine = n.noise(u * 260, v * 260, 260);
            const k = tones[cy * grid + cx] + (blot - 0.5) * 16 + (fine - 0.5) * 10;
            if (joint) return [128, 122, 112, 0.05];
            return [clamp255(210 + k), clamp255(200 + k), clamp255(184 + k * 0.9), 0.65 + (fine - 0.5) * 0.25];
        });
    });
}

/** Manicured lawn. Tile ≈ 5 m. */
export function grass(size = 512) {
    return cached(`grass${size}`, () => {
        const n = makeNoise(71);
        return pixelPair(size, (u, v) => {
            const patch = n.fbm(u, v, 3, 4);
            const blades = n.noise(u * 256, v * 256, 256);
            const blades2 = n.noise(u * 128 + 3, v * 128, 128);
            const k = (patch - 0.5) * 34 + (blades - 0.5) * 30 + (blades2 - 0.5) * 16;
            return [clamp255(84 + k * 0.6), clamp255(108 + k), clamp255(56 + k * 0.45), 0.5 + (blades - 0.5) * 0.8];
        });
    });
}

/** Asphalt road surface. Tile ≈ 4 m. */
export function asphalt(size = 512) {
    return cached(`asphalt${size}`, () => {
        const n = makeNoise(79);
        return pixelPair(size, (u, v) => {
            const agg = n.noise(u * 300, v * 300, 300);
            const blot = n.fbm(u, v, 4, 3);
            const k = (agg - 0.5) * 26 + (blot - 0.5) * 14 + (agg > 0.86 ? 22 : 0);
            return [clamp255(62 + k), clamp255(62 + k), clamp255(64 + k), 0.5 + (agg - 0.5) * 0.6];
        });
    });
}

/** Wood bark (vertical fissures). */
export function bark(size = 256) {
    return cached(`bark${size}`, () => {
        const n = makeNoise(83);
        return pixelPair(size, (u, v) => {
            const f = n.fbm(u * 1, v, 6, 4);
            const fiss = Math.abs(Math.sin((u * 14 + f * 2.5) * Math.PI));
            const k = (fiss - 0.5) * 40 + (f - 0.5) * 20;
            return [clamp255(92 + k), clamp255(78 + k * 0.9), clamp255(64 + k * 0.8), fiss];
        });
    });
}

/** Palm trunk rings. */
export function palmTrunk(size = 256) {
    return cached(`palmTrunk${size}`, () => {
        const n = makeNoise(89);
        return pixelPair(size, (u, v) => {
            const ring = Math.abs(Math.sin(v * Math.PI * 18));
            const f = n.fbm(u, v, 6, 3);
            const k = (ring - 0.5) * 30 + (f - 0.5) * 18;
            return [clamp255(168 + k), clamp255(160 + k), clamp255(146 + k), ring * 0.8 + 0.1];
        });
    });
}

/** Solar PV cells (near-black glass with silver busbars). Tile = 1 panel. */
export function solarCells(size = 256) {
    return cached(`solar${size}`, () => {
        const canvas = makeCanvas(size, size * 1.7);
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#c8cacc';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        const cols = 6;
        const rows = 10;
        const cw = canvas.width / cols;
        const ch = canvas.height / rows;
        for (let r = 0; r < rows; r += 1) {
            for (let c = 0; c < cols; c += 1) {
                ctx.fillStyle = (r + c) % 2 ? '#15181d' : '#181c22';
                ctx.fillRect(c * cw + 1.5, r * ch + 1.5, cw - 3, ch - 3);
                ctx.fillStyle = 'rgba(200,204,210,0.35)';
                ctx.fillRect(c * cw + cw * 0.33, r * ch + 2, 0.8, ch - 4);
                ctx.fillRect(c * cw + cw * 0.66, r * ch + 2, 0.8, ch - 4);
            }
        }
        return { map: toTexture(canvas, { repeat: false }) };
    });
}

/* ------------------------------------------------------------------ */
/* Vegetation cards (RGBA, used with alphaTest)                        */
/* ------------------------------------------------------------------ */

/** Broadleaf foliage cluster card. */
export function leafCluster(variant = 0, size = 256) {
    return cached(`leaf${variant}${size}`, () => {
        const canvas = makeCanvas(size);
        const ctx = canvas.getContext('2d');
        const rand = mulberry32(101 + variant * 17);
        const palettes = [
            [[58, 84, 40], [74, 102, 48], [92, 118, 58], [110, 132, 66]],
            [[52, 76, 44], [66, 94, 50], [84, 110, 60], [100, 124, 70]],
            [[70, 92, 44], [88, 110, 52], [104, 124, 60], [124, 140, 72]],
        ][variant % 3];
        const count = 260;
        for (let i = 0; i < count; i += 1) {
            const a = rand() * Math.PI * 2;
            const r = Math.sqrt(rand()) * size * 0.44;
            const x = size / 2 + Math.cos(a) * r;
            const y = size / 2 + Math.sin(a) * r * 0.92;
            const len = size * (0.045 + rand() * 0.035);
            const [cr, cg, cb] = palettes[Math.floor(rand() * palettes.length)];
            const shade = 0.75 + (1 - r / (size * 0.44)) * 0.3 + rand() * 0.1;
            ctx.save();
            ctx.translate(x, y);
            ctx.rotate(rand() * Math.PI * 2);
            ctx.fillStyle = `rgb(${cr * shade | 0},${cg * shade | 0},${cb * shade | 0})`;
            ctx.beginPath();
            ctx.ellipse(0, 0, len, len * 0.42, 0, 0, Math.PI * 2);
            ctx.fill();
            ctx.strokeStyle = `rgba(30,40,20,0.35)`;
            ctx.lineWidth = 0.6;
            ctx.beginPath();
            ctx.moveTo(-len, 0);
            ctx.lineTo(len, 0);
            ctx.stroke();
            ctx.restore();
        }
        const texture = toTexture(canvas, { repeat: false });
        return { map: texture };
    });
}

/** Palm frond card: midrib with drooping leaflets, along +U. */
export function palmFrond(size = 512) {
    return cached(`frond${size}`, () => {
        const canvas = makeCanvas(size, size / 4);
        const ctx = canvas.getContext('2d');
        const h = canvas.height;
        const rand = mulberry32(131);
        ctx.strokeStyle = 'rgb(118,124,72)';
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.moveTo(0, h / 2);
        ctx.lineTo(size, h / 2);
        ctx.stroke();
        for (let x = 10; x < size - 6; x += 5) {
            const t = x / size;
            const len = h * 0.48 * Math.sin(Math.PI * Math.min(1, t * 1.15)) + 4;
            [-1, 1].forEach((side) => {
                const g = 90 + rand() * 40;
                ctx.strokeStyle = `rgb(${g * 0.62 | 0},${g | 0},${g * 0.45 | 0})`;
                ctx.lineWidth = 2.2;
                ctx.beginPath();
                ctx.moveTo(x, h / 2);
                ctx.quadraticCurveTo(x + len * 0.35, h / 2 + side * len * 0.6, x + len * 0.55, h / 2 + side * len);
                ctx.stroke();
            });
        }
        return { map: toTexture(canvas, { repeat: false }) };
    });
}

/** Metal railing (vertical balusters) as an alpha card. Tile = 2 m. */
export function railing(size = 256) {
    return cached(`railing${size}`, () => {
        const canvas = makeCanvas(size, size / 2);
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = '#2b2e33';
        ctx.fillRect(0, 0, canvas.width, 6);
        ctx.fillRect(0, canvas.height - 6, canvas.width, 6);
        for (let x = 4; x < canvas.width; x += 13) ctx.fillRect(x, 0, 3, canvas.height);
        return { map: toTexture(canvas) };
    });
}

/* ------------------------------------------------------------------ */
/* Window interiors atlas (4 × 2 cells)                                */
/* ------------------------------------------------------------------ */

/**
 * Painted interior "backplates" seen through glazing: back wall, side walls,
 * ceiling light, flooring, curtains and furniture silhouettes. A matching
 * emissive atlas makes cells 0–4 read as lit rooms in evening mode.
 */
export function interiorAtlas() {
    return cached('interiorAtlas', () => {
        const cell = 256;
        const cols = 4;
        const rows = 2;
        const color = makeCanvas(cell * cols, cell * rows);
        const glowCanvas = makeCanvas(cell * cols, cell * rows);
        const ctx = color.getContext('2d');
        const gtx = glowCanvas.getContext('2d');
        const rand = mulberry32(151);
        const walls = ['#e7dccb', '#ece4d6', '#ddd2c0', '#e9e0cf', '#d8cdbb', '#e4d9c6', '#dcd3c4', '#e6dccb'];
        const curtains = ['#d9cdb6', '#b9a789', '#cfc6b6', '#a99d8a', '#e2d8c5', '#c4b49a', '#bfb7aa', '#d4c7ae'];

        for (let i = 0; i < cols * rows; i += 1) {
            const ox = (i % cols) * cell;
            const oy = Math.floor(i / cols) * cell;
            const lit = i < 5;
            const inset = cell * 0.2;
            const draw = (c, glowMode) => {
                c.save();
                c.translate(ox, oy);
                const wall = walls[i];
                // Side walls / ceiling / floor in one-point perspective
                c.fillStyle = glowMode ? (lit ? '#7a6243' : '#050505') : shade(wall, -26);
                c.fillRect(0, 0, cell, cell);
                c.fillStyle = glowMode ? (lit ? '#c99f67' : '#0a0806') : wall;
                c.fillRect(inset, inset * 0.8, cell - inset * 2, cell - inset * 1.7);
                // ceiling
                c.fillStyle = glowMode ? (lit ? '#a8865a' : '#060504') : shade(wall, 10);
                poly(c, [0, 0, cell, 0, cell - inset, inset * 0.8, inset, inset * 0.8]);
                // floor (timber tone)
                c.fillStyle = glowMode ? (lit ? '#5a4128' : '#030302') : '#9c7a58';
                poly(c, [0, cell, cell, cell, cell - inset, cell - inset * 0.9, inset, cell - inset * 0.9]);
                // ceiling light
                const grd = c.createRadialGradient(cell / 2, inset * 0.55, 2, cell / 2, inset * 0.55, cell * 0.55);
                grd.addColorStop(0, glowMode ? (lit ? 'rgba(255,226,170,1)' : 'rgba(0,0,0,0)') : 'rgba(255,250,240,0.9)');
                grd.addColorStop(1, 'rgba(0,0,0,0)');
                c.fillStyle = grd;
                c.fillRect(0, 0, cell, cell);
                // furniture silhouette (desk / bed / shelf)
                const kind = i % 3;
                c.fillStyle = glowMode ? (lit ? '#3a2a1a' : '#020202') : '#6f5a45';
                if (kind === 0) {
                    c.fillRect(inset + 10, cell * 0.62, cell * 0.36, 8);
                    c.fillRect(inset + 14, cell * 0.62, 5, cell * 0.16);
                    c.fillRect(inset + cell * 0.32, cell * 0.62, 5, cell * 0.16);
                } else if (kind === 1) {
                    c.fillRect(cell * 0.45, cell * 0.66, cell * 0.38, cell * 0.12);
                    c.fillStyle = glowMode ? (lit ? '#c8b28c' : '#030303') : '#efe8db';
                    c.fillRect(cell * 0.45, cell * 0.63, cell * 0.38, cell * 0.05);
                } else {
                    c.fillRect(cell - inset - 46, inset + 20, 36, cell * 0.5);
                }
                // curtains with folds
                const cw = cell * (0.16 + rand() * 0.14);
                [0, 1].forEach((side) => {
                    const x0 = side ? cell - cw : 0;
                    for (let f = 0; f < 6; f += 1) {
                        const fx = x0 + (f / 6) * cw;
                        const base = curtains[i];
                        c.fillStyle = glowMode
                            ? lit
                                ? f % 2
                                    ? '#d6b889'
                                    : '#b89a6c'
                                : '#060606'
                            : shade(base, f % 2 ? 8 : -10);
                        c.fillRect(fx, 0, cw / 6 + 1, cell);
                    }
                });
                c.restore();
            };
            draw(ctx, false);
            draw(gtx, true);
        }
        const map = toTexture(color, { repeat: false });
        const emissive = toTexture(glowCanvas, { repeat: false });
        return { map, emissive, cols, rows };
    });
}

function poly(ctx, pts) {
    ctx.beginPath();
    ctx.moveTo(pts[0], pts[1]);
    for (let i = 2; i < pts.length; i += 2) ctx.lineTo(pts[i], pts[i + 1]);
    ctx.closePath();
    ctx.fill();
}

function shade(hex, amt) {
    const v = parseInt(hex.slice(1), 16);
    const r = clamp255(((v >> 16) & 255) + amt);
    const g = clamp255(((v >> 8) & 255) + amt);
    const b = clamp255((v & 255) + amt);
    return `rgb(${r},${g},${b})`;
}

/* ------------------------------------------------------------------ */
/* Signage                                                             */
/* ------------------------------------------------------------------ */

/** Brushed champagne-metal letters on a transparent card. */
export function signLetters(text, sub = '', { width = 2048, height = 256 } = {}) {
    return cached(`sign:${text}:${sub}`, () => {
        const canvas = makeCanvas(width, height);
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, width, height);
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        const grad = ctx.createLinearGradient(0, 0, 0, height);
        grad.addColorStop(0, '#E9DFCC');
        grad.addColorStop(0.5, '#B99A68');
        grad.addColorStop(1, '#8f7550');
        ctx.fillStyle = grad;
        ctx.font = `600 ${Math.round(height * (sub ? 0.5 : 0.62))}px "Playfair Display", Georgia, serif`;
        if ('letterSpacing' in ctx) ctx.letterSpacing = `${Math.round(height * 0.08)}px`;
        ctx.fillText(text, width / 2, height * (sub ? 0.4 : 0.52));
        if (sub) {
            ctx.font = `600 ${Math.round(height * 0.16)}px Manrope, system-ui, sans-serif`;
            if ('letterSpacing' in ctx) ctx.letterSpacing = `${Math.round(height * 0.09)}px`;
            ctx.fillStyle = '#E9DFCC';
            ctx.fillText(sub, width / 2, height * 0.84);
        }
        return { map: toTexture(canvas, { repeat: false }) };
    });
}

export function disposeTextureCache() {
    cache.forEach((entry) => Object.values(entry).forEach((t) => t?.isTexture && t.dispose()));
    cache.clear();
}
