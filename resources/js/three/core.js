/**
 * SHMS 3D core
 * ------------------------------------------------------------------
 * Shared building blocks for every Three.js scene on the homepage:
 *  - Stage:       renderer + scene + camera, resize handling, and a render
 *                 loop that pauses when the canvas is off-screen or the tab is hidden.
 *  - CameraRig:   custom spherical camera with drag / touch / keyboard rotation,
 *                 inertia, gentle idle sway, smooth "fly to" goals and scroll offsets.
 *  - Hotspots:    projects HTML buttons onto 3D anchor points (accessible hotspots).
 *  - Helpers:     cached materials and box / cylinder factories (y = bottom).
 */
import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { gsap } from 'gsap';

export { THREE, gsap };

export const COLORS = {
    navy: 0x102638,
    deep: 0x091a29,
    ivory: 0xf6f3ec,
    sand: 0xe6ded0,
    copper: 0xb97845,
    white: 0xffffff,
    shell: 0xeee7da,
    slab: 0xf8f5ef,
    stone: 0xd8cebd,
    sage: 0x8e9b76,
    sageDark: 0x6c7b59,
    trunk: 0x76593f,
    glass: 0x1a3247,
    warm: 0xffcf93,
    wood: 0xb48b62,
    woodDark: 0x8a6646,
    tile: 0xdfe3e2,
};

export const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
export const isLite = () =>
    window.matchMedia('(max-width: 767.98px)').matches || window.matchMedia('(pointer: coarse)').matches;

export function emit(name, detail = {}) {
    window.dispatchEvent(new CustomEvent(name, { detail }));
}

export const nextFrame = () => new Promise((resolve) => requestAnimationFrame(() => resolve()));

/* ------------------------------------------------------------------ */
/* Materials & geometry helpers                                        */
/* ------------------------------------------------------------------ */
const materialCache = new Map();

/**
 * Cached MeshStandardMaterial. Pass { unique: true } for a material that
 * will be animated independently (opacity / emissive changes).
 */
export function mat(color, options = {}) {
    const { unique = false, ...params } = options;
    const key = `${color}|${JSON.stringify(params)}`;
    if (!unique && materialCache.has(key)) return materialCache.get(key);
    const material = new THREE.MeshStandardMaterial({ color, roughness: 0.82, metalness: 0, ...params });
    if (!unique) materialCache.set(key, material);
    return material;
}

/** Unlit glowing material (lit windows, lamp heads). */
export function glow(color) {
    const key = `glow|${color}`;
    if (materialCache.has(key)) return materialCache.get(key);
    const material = new THREE.MeshBasicMaterial({ color, toneMapped: false });
    materialCache.set(key, material);
    return material;
}

const UNIT_BOX = new THREE.BoxGeometry(1, 1, 1);
const UNIT_CYL = new THREE.CylinderGeometry(0.5, 0.5, 1, 20);

/** Box mesh whose y argument is its BOTTOM (easier architectural stacking). */
export function box(w, h, d, material, x = 0, y = 0, z = 0, { cast = true, receive = true } = {}) {
    const mesh = new THREE.Mesh(UNIT_BOX, material);
    mesh.scale.set(w, h, d);
    mesh.position.set(x, y + h / 2, z);
    mesh.castShadow = cast;
    mesh.receiveShadow = receive;
    return mesh;
}

/** Cylinder mesh whose y argument is its BOTTOM. */
export function cyl(radius, h, material, x = 0, y = 0, z = 0, { cast = true, receive = true } = {}) {
    const mesh = new THREE.Mesh(UNIT_CYL, material);
    mesh.scale.set(radius * 2, h, radius * 2);
    mesh.position.set(x, y + h / 2, z);
    mesh.castShadow = cast;
    mesh.receiveShadow = receive;
    return mesh;
}

export function unitBox() {
    return UNIT_BOX;
}

/** Copper outline (edges) of an axis-aligned box. */
export function outlineBox(w, h, d, color = COLORS.copper, opacity = 1) {
    const geometry = new THREE.EdgesGeometry(new THREE.BoxGeometry(w, h, d));
    const material = new THREE.LineBasicMaterial({ color, transparent: true, opacity, depthTest: true });
    return new THREE.LineSegments(geometry, material);
}

/** Soft radial shadow / glow decal drawn on a canvas texture. */
export function radialDecal(size, inner = 'rgba(0,0,0,0.45)', outer = 'rgba(0,0,0,0)') {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 256;
    const ctx = canvas.getContext('2d');
    const gradient = ctx.createRadialGradient(128, 128, 10, 128, 128, 128);
    gradient.addColorStop(0, inner);
    gradient.addColorStop(1, outer);
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, 256, 256);
    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    const mesh = new THREE.Mesh(
        new THREE.PlaneGeometry(size, size),
        new THREE.MeshBasicMaterial({ map: texture, transparent: true, depthWrite: false, toneMapped: false }),
    );
    mesh.rotation.x = -Math.PI / 2;
    return mesh;
}

/** Text plate (signage) rendered with the page's loaded web fonts. */
export function textPlate(lines, { width = 512, height = 128, bg = '#102638', fg = '#F6F3EC', accent = '#B97845' } = {}) {
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = bg;
    ctx.fillRect(0, 0, width, height);
    ctx.fillStyle = accent;
    ctx.fillRect(0, height - 8, width, 8);
    ctx.fillStyle = fg;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.font = `700 ${Math.round(height * 0.34)}px Manrope, system-ui, sans-serif`;
    ctx.fillText(lines[0], width / 2, height * (lines[1] ? 0.4 : 0.5));
    if (lines[1]) {
        ctx.font = `500 ${Math.round(height * 0.16)}px "JetBrains Mono", monospace`;
        ctx.fillStyle = '#E6DED0';
        ctx.fillText(lines[1], width / 2, height * 0.74);
    }
    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = 4;
    return new THREE.MeshBasicMaterial({ map: texture, toneMapped: false });
}

/** Fade every material in a list to an opacity (handles transparency flags). */
export function fadeMaterials(materials, opacity, duration = 0.8) {
    materials.forEach((material) => {
        if (material.userData.baseOpacity === undefined) material.userData.baseOpacity = material.opacity;
        const target = material.userData.baseOpacity * opacity;
        material.transparent = true;
        material.depthWrite = opacity > 0.95;
        gsap.to(material, {
            opacity: target,
            duration,
            ease: 'power2.out',
            overwrite: true,
            onComplete: () => {
                if (opacity >= 0.999 && material.userData.baseOpacity >= 0.999) {
                    material.transparent = false;
                    material.depthWrite = true;
                    material.needsUpdate = true;
                }
            },
        });
        material.needsUpdate = true;
    });
}

/* ------------------------------------------------------------------ */
/* Stage                                                               */
/* ------------------------------------------------------------------ */
export class Stage {
    constructor(container, { fov = 35, shadows = true, exposure = 1, envIntensity = 0.8, maxDpr = 2 } = {}) {
        this.container = container;
        this.lite = isLite();
        this.tickers = [];
        this.elapsed = 0;
        this.visible = false;
        this.running = false;
        this.viewOffset = 0;
        this.width = 1;
        this.height = 1;
        this.accumulator = 0;
        this.minFrame = this.lite ? 1 / 40 : 0;

        const renderer = new THREE.WebGLRenderer({
            antialias: !this.lite,
            alpha: true,
            powerPreference: 'high-performance',
        });
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, this.lite ? 1.5 : maxDpr));
        renderer.outputColorSpace = THREE.SRGBColorSpace;
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = exposure;
        renderer.shadowMap.enabled = shadows && !this.lite;
        renderer.shadowMap.type = THREE.PCFShadowMap;
        renderer.setClearColor(0x000000, 0);
        this.renderer = renderer;

        this.canvas = renderer.domElement;
        this.canvas.className = 'shms-canvas';
        this.canvas.setAttribute('aria-hidden', 'true');
        container.appendChild(this.canvas);

        this.scene = new THREE.Scene();
        const pmrem = new THREE.PMREMGenerator(renderer);
        this.scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
        this.scene.environmentIntensity = envIntensity;
        pmrem.dispose();

        this.camera = new THREE.PerspectiveCamera(fov, 1, 0.1, 250);
        this.clock = new THREE.Clock();

        this.resize();
        new ResizeObserver(() => this.resize()).observe(container);
        new IntersectionObserver(
            ([entry]) => {
                this.visible = entry.isIntersecting;
                this.updateRunning();
            },
            { rootMargin: '150px' },
        ).observe(container);
        document.addEventListener('visibilitychange', () => this.updateRunning());
    }

    resize() {
        const w = this.container.clientWidth;
        const h = this.container.clientHeight;
        if (!w || !h) return;
        this.width = w;
        this.height = h;
        this.renderer.setSize(w, h, false);
        this.camera.aspect = w / h;
        this.applyViewOffset();
    }

    /** Shift the rendered subject horizontally (fraction of width, + = right). */
    setViewOffset(fraction) {
        this.viewOffset = fraction;
        this.applyViewOffset();
    }

    applyViewOffset() {
        if (this.viewOffset) {
            this.camera.setViewOffset(this.width, this.height, -this.width * this.viewOffset, 0, this.width, this.height);
        } else {
            this.camera.clearViewOffset();
        }
        this.camera.updateProjectionMatrix();
    }

    onTick(fn) {
        this.tickers.push(fn);
    }

    updateRunning() {
        const shouldRun = this.visible && !document.hidden;
        if (shouldRun && !this.running) {
            this.running = true;
            this.clock.getDelta();
            this.renderer.setAnimationLoop(() => this.frame());
        } else if (!shouldRun && this.running) {
            this.running = false;
            this.renderer.setAnimationLoop(null);
        }
    }

    frame() {
        const dt = Math.min(this.clock.getDelta(), 0.05);
        this.accumulator += dt;
        if (this.accumulator < this.minFrame) return;
        const step = this.accumulator;
        this.accumulator = 0;
        this.elapsed += step;
        for (const tick of this.tickers) tick(step, this.elapsed);
        this.renderer.render(this.scene, this.camera);
    }

    /** Render once immediately (used before the loop starts). */
    renderNow() {
        for (const tick of this.tickers) tick(0, this.elapsed);
        this.renderer.render(this.scene, this.camera);
    }
}

/* ------------------------------------------------------------------ */
/* Camera rig                                                          */
/* ------------------------------------------------------------------ */
export class CameraRig {
    constructor(
        stage,
        {
            target = [0, 1, 0],
            radius = 20,
            theta = 0,
            phi = 1.1,
            minPhi = 0.35,
            maxPhi = 1.38,
            thetaLimit = null,
            sway = 0.12,
            ease = 3.2,
        } = {},
    ) {
        this.stage = stage;
        this.camera = stage.camera;
        this.goal = { tx: target[0], ty: target[1], tz: target[2], radius, theta, phi };
        this.cur = { ...this.goal };
        this.drag = { theta: 0, phi: 0, vTheta: 0, vPhi: 0 };
        this.scroll = { theta: 0, phi: 0, radius: 0, ty: 0 };
        this.minPhi = minPhi;
        this.maxPhi = maxPhi;
        this.thetaLimit = thetaLimit;
        this.swayAmount = reducedMotion() ? 0 : sway;
        this.swayMix = 1;
        this.swayTime = 0;
        this.ease = ease;
        this.dragging = false;
        this.hovering = false;
        this.lastWasDrag = false;
        this.lookTarget = new THREE.Vector3();
        this.bindInput();
        stage.onTick((dt) => this.update(dt));
        this.update(0);
    }

    bindInput() {
        const el = this.stage.canvas;
        el.style.touchAction = 'pan-y';
        let down = null;

        el.addEventListener('pointerenter', () => (this.hovering = true));
        el.addEventListener('pointerleave', () => (this.hovering = false));

        el.addEventListener('pointerdown', (event) => {
            if (event.button !== 0) return;
            down = { id: event.pointerId, x: event.clientX, y: event.clientY, lx: event.clientX, ly: event.clientY, moved: false, touch: event.pointerType === 'touch' };
            this.dragging = true;
            this.drag.vTheta = 0;
            this.drag.vPhi = 0;
        });

        el.addEventListener('pointermove', (event) => {
            if (!down || event.pointerId !== down.id) return;
            const dx = event.clientX - down.lx;
            const dy = event.clientY - down.ly;
            down.lx = event.clientX;
            down.ly = event.clientY;
            if (!down.moved && Math.hypot(event.clientX - down.x, event.clientY - down.y) > 5) {
                down.moved = true;
                el.classList.add('is-grabbing');
                try {
                    el.setPointerCapture(event.pointerId);
                } catch {
                    /* ignore */
                }
            }
            if (!down.moved) return;
            const k = 0.0058;
            this.drag.vTheta = -dx * k;
            this.drag.vPhi = down.touch ? 0 : -dy * k * 0.6;
            this.drag.theta += this.drag.vTheta;
            this.drag.phi += this.drag.vPhi;
            this.clampDrag();
        });

        const release = (event) => {
            if (!down || (event && event.pointerId !== down.id)) return;
            this.lastWasDrag = down.moved;
            down = null;
            this.dragging = false;
            el.classList.remove('is-grabbing');
        };
        el.addEventListener('pointerup', release);
        el.addEventListener('pointercancel', release);

        // Keyboard rotation for accessibility (container is focusable).
        const focusTarget = this.stage.container;
        focusTarget.addEventListener('keydown', (event) => {
            const step = 0.18;
            if (event.key === 'ArrowLeft') this.drag.theta += step;
            else if (event.key === 'ArrowRight') this.drag.theta -= step;
            else if (event.key === 'ArrowUp') this.drag.phi -= step * 0.6;
            else if (event.key === 'ArrowDown') this.drag.phi += step * 0.6;
            else return;
            event.preventDefault();
            this.clampDrag();
        });
    }

    /** True when the last pointer sequence was a drag (used to ignore click-after-drag). */
    consumeDrag() {
        const was = this.lastWasDrag;
        this.lastWasDrag = false;
        return was;
    }

    clampDrag() {
        if (this.thetaLimit !== null) {
            this.drag.theta = THREE.MathUtils.clamp(this.drag.theta, -this.thetaLimit, this.thetaLimit);
        }
        const phi = this.goal.phi + this.scroll.phi;
        this.drag.phi = THREE.MathUtils.clamp(this.drag.phi, this.minPhi - phi, this.maxPhi - phi);
    }

    /** Smoothly move toward a new framing. */
    flyTo({ target, radius, theta, phi } = {}) {
        if (target) {
            this.goal.tx = target[0];
            this.goal.ty = target[1];
            this.goal.tz = target[2];
        }
        if (radius !== undefined) this.goal.radius = radius;
        if (theta !== undefined) this.goal.theta = theta;
        if (phi !== undefined) this.goal.phi = phi;
        this.clampDrag();
    }

    /** Ease the user's manual rotation back to zero. */
    resetDrag(duration = 1.2) {
        gsap.to(this.drag, { theta: 0, phi: 0, vTheta: 0, vPhi: 0, duration, ease: 'power3.inOut', overwrite: true });
    }

    jump() {
        Object.assign(this.cur, this.goal);
    }

    update(dt) {
        if (!this.dragging && (Math.abs(this.drag.vTheta) > 1e-5 || Math.abs(this.drag.vPhi) > 1e-5)) {
            const frames = dt * 60;
            this.drag.theta += this.drag.vTheta * frames;
            this.drag.phi += this.drag.vPhi * frames;
            const decay = Math.exp(-dt * 6);
            this.drag.vTheta *= decay;
            this.drag.vPhi *= decay;
            this.clampDrag();
        }

        const k = 1 - Math.exp(-dt * this.ease);
        for (const key of Object.keys(this.goal)) {
            this.cur[key] += (this.goal[key] - this.cur[key]) * k;
        }

        const idle = !this.hovering && !this.dragging;
        this.swayMix += ((idle ? 1 : 0) - this.swayMix) * (1 - Math.exp(-dt * 1.5));
        this.swayTime += dt * this.swayMix;
        const sway = this.swayAmount * Math.sin(this.swayTime * 0.16) * this.swayMix;

        const theta = this.cur.theta + this.drag.theta + this.scroll.theta + sway;
        const phi = THREE.MathUtils.clamp(this.cur.phi + this.drag.phi + this.scroll.phi, 0.02, Math.PI / 2 - 0.02);
        const radius = Math.max(2, this.cur.radius + this.scroll.radius);
        this.lookTarget.set(this.cur.tx, this.cur.ty + this.scroll.ty, this.cur.tz);

        this.camera.position.set(
            this.lookTarget.x + radius * Math.sin(phi) * Math.sin(theta),
            this.lookTarget.y + radius * Math.cos(phi),
            this.lookTarget.z + radius * Math.sin(phi) * Math.cos(theta),
        );
        this.camera.lookAt(this.lookTarget);
    }
}

/* ------------------------------------------------------------------ */
/* Hotspots: HTML buttons pinned to 3D anchors                         */
/* ------------------------------------------------------------------ */
export class Hotspots {
    constructor(stage) {
        this.stage = stage;
        this.items = [];
        this.world = new THREE.Vector3();
        this.toCamera = new THREE.Vector3();
        stage.onTick(() => this.update());
    }

    /**
     * @param {HTMLElement} el      Button element positioned absolutely inside the stage.
     * @param {THREE.Object3D} anchor Object whose world position the hotspot follows.
     * @param {THREE.Vector3|null} normal World-space facing direction (hidden when facing away).
     */
    add(el, anchor, normal = null) {
        const item = { el, anchor, normal, hidden: false, forceHidden: false };
        this.items.push(item);
        return item;
    }

    clear() {
        this.items.forEach((item) => item.el.remove());
        this.items = [];
    }

    update() {
        const { camera, width, height } = this.stage;
        for (const item of this.items) {
            item.anchor.getWorldPosition(this.world);
            let visible = !item.forceHidden;
            if (visible && item.normal) {
                this.toCamera.copy(camera.position).sub(this.world).normalize();
                visible = item.normal.dot(this.toCamera) > 0.08;
            }
            this.world.project(camera);
            if (this.world.z > 1 || Math.abs(this.world.x) > 1.1 || Math.abs(this.world.y) > 1.1) visible = false;
            const rawX = (this.world.x * 0.5 + 0.5) * width;
            const rawY = (-this.world.y * 0.5 + 0.5) * height;
            const padX = Math.min(88, width * 0.22);
            const padY = 26;
            const x = THREE.MathUtils.clamp(rawX, padX, Math.max(padX, width - padX));
            const y = THREE.MathUtils.clamp(rawY, padY, Math.max(padY, height - padY));
            item.el.style.transform = `translate3d(${x.toFixed(1)}px, ${y.toFixed(1)}px, 0) translate(-50%, -50%)`;
            if (visible === item.hidden) {
                item.hidden = !visible;
                item.el.classList.toggle('is-hidden', !visible);
                item.el.tabIndex = visible ? 0 : -1;
            }
        }
    }
}

/* ------------------------------------------------------------------ */
/* Picking                                                             */
/* ------------------------------------------------------------------ */
const raycaster = new THREE.Raycaster();
const pointer = new THREE.Vector2();

export function pick(stage, event, objects) {
    const rect = stage.canvas.getBoundingClientRect();
    pointer.x = ((event.clientX - rect.left) / rect.width) * 2 - 1;
    pointer.y = -((event.clientY - rect.top) / rect.height) * 2 + 1;
    raycaster.setFromCamera(pointer, stage.camera);
    const hits = raycaster.intersectObjects(objects, false);
    return hits.length ? hits[0] : null;
}

/* ------------------------------------------------------------------ */
/* Landscaping helpers                                                 */
/* ------------------------------------------------------------------ */

/** Low-poly trees as two instanced meshes (trunks + canopies). */
export function instancedTrees(positions, { scale = 1 } = {}) {
    const group = new THREE.Group();
    const trunkGeo = new THREE.CylinderGeometry(0.06, 0.09, 1, 6);
    const canopyGeo = new THREE.IcosahedronGeometry(0.5, 0);
    const trunks = new THREE.InstancedMesh(trunkGeo, mat(COLORS.trunk), positions.length);
    const canopies = new THREE.InstancedMesh(canopyGeo, mat(0xffffff, { flatShading: true, roughness: 0.9 }), positions.length * 2);
    const m = new THREE.Matrix4();
    const q = new THREE.Quaternion();
    const s = new THREE.Vector3();
    const p = new THREE.Vector3();
    const greens = [new THREE.Color(0x7f9068), new THREE.Color(0x6b7c57), new THREE.Color(0x8c9c72), new THREE.Color(0x5f7050)];
    let c = 0;
    positions.forEach(([x, z, size = 1], i) => {
        const k = size * scale;
        p.set(x, 0.45 * k, z);
        s.set(1, 0.9 * k, 1);
        m.compose(p, q.identity(), s);
        trunks.setMatrixAt(i, m);
        for (let j = 0; j < 2; j += 1) {
            const sz = (j === 0 ? 1.15 : 0.8) * k;
            p.set(x + (j ? 0.12 * k : 0), (j === 0 ? 1.15 : 1.6) * k, z + (j ? -0.08 * k : 0));
            q.setFromEuler(new THREE.Euler(0, (i + j) * 1.3, 0));
            s.set(sz, sz * 0.95, sz);
            m.compose(p, q, s);
            canopies.setMatrixAt(c, m);
            canopies.setColorAt(c, greens[(i + j) % greens.length]);
            c += 1;
        }
    });
    trunks.castShadow = canopies.castShadow = true;
    canopies.receiveShadow = true;
    group.add(trunks, canopies);
    return group;
}
