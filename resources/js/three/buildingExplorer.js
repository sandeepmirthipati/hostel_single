/**
 * SHMS 3D Building & Floor Explorer (Hero Stage)
 * ------------------------------------------------------------------
 * Loads the detailed 360-degree architectural GLB asset
 * (`/assets/3d/building/abc-student-hostel.glb`) via Three.js GLTFLoader
 * and drives interactive exploration with OrbitControls + GSAP:
 *  - Full 360-degree orbit rotation (Front, Rear, Left/West, Right/East elevations)
 *  - Controlled zoom (wheel, pinch, and HUD +/- controls) + camera reset
 *  - Raycast floor hover & click selection across Ground + 3 Upper Floors
 *  - Upper-floor architectural cutaway revealing interior room partitions & galleries
 *  - Projected HTML floor hotspots anchored to embedded GLB 3D anchor nodes
 *  - Physical sky, soft directional sunlight shadows, PMREM IBL & Day/Evening presets
 *  - Proper WebGL geometry/material/texture/listener cleanup
 */
import * as THREE from 'three';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { gsap } from 'gsap';
import { Atmosphere } from './engine/atmosphere.js';
import { disposeObject } from './engine/batch.js';

const BUILDING_GLB_URL = '/assets/3d/building/abc-student-hostel.glb';

const FLOOR_META_BOUNDS = [
    { level: 0, nodeName: 'Floor_0', anchorName: 'Anchor_Floor_0', yMin: 0.60, yMax: 4.40, highlightW: 33.4, highlightD: 24.4 },
    { level: 1, nodeName: 'Floor_1', anchorName: 'Anchor_Floor_1', yMin: 4.40, yMax: 7.70, highlightW: 33.4, highlightD: 24.4 },
    { level: 2, nodeName: 'Floor_2', anchorName: 'Anchor_Floor_2', yMin: 7.70, yMax: 11.00, highlightW: 33.4, highlightD: 24.4 },
    { level: 3, nodeName: 'Floor_3', anchorName: 'Anchor_Floor_3', yMin: 11.00, yMax: 14.30, highlightW: 33.4, highlightD: 24.4 },
];

const ELEVATION_PRESETS = {
    hero: { pos: [34.0, 17.5, 40.0], target: [0.0, 6.8, 0.8] },
    front: { pos: [0.0, 11.2, 49.5], target: [0.0, 7.2, 1.0] },
    rear: { pos: [0.0, 11.5, -49.5], target: [0.0, 7.2, -2.0] },
    west: { pos: [-50.5, 11.6, 0.5], target: [0.0, 7.2, -0.4] },
    east: { pos: [50.5, 11.6, 0.5], target: [0.0, 7.2, -0.4] },
};

const isReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const isMobileViewport = () =>
    window.matchMedia('(max-width: 767.98px)').matches || window.matchMedia('(pointer: coarse)').matches;

function emit(name, detail = {}) {
    window.dispatchEvent(new CustomEvent(name, { detail }));
}

/** Build a crisp Champagne-Gold architectural floor selection frame. */
function createFloorHighlightRing(w, h, d) {
    const geo = new THREE.EdgesGeometry(new THREE.BoxGeometry(w, h, d));
    const mat = new THREE.LineBasicMaterial({
        color: 0xb99a68,
        transparent: true,
        opacity: 0,
        depthTest: true,
    });
    return new THREE.LineSegments(geo, mat);
}

/** Smoothly fade all materials belonging to a floor node for cutaway inspection. */
function fadeFloorMaterials(materials, factor, duration = 0.55) {
    materials.forEach((mat) => {
        if (mat.userData.baseOpacity === undefined) {
            mat.userData.baseOpacity = mat.opacity ?? 1;
            mat.userData.wasTransparent = Boolean(mat.transparent);
            mat.userData.wasDepthWrite = mat.depthWrite !== false;
        }
        const targetOpacity = mat.userData.baseOpacity * factor;
        const restoring = factor >= 0.999;
        mat.transparent = restoring ? mat.userData.wasTransparent : true;
        mat.depthWrite = restoring ? mat.userData.wasDepthWrite : factor > 0.85;
        mat.needsUpdate = true;

        gsap.to(mat, {
            opacity: targetOpacity,
            duration: isReducedMotion() ? 0.05 : duration,
            ease: 'power2.out',
            overwrite: true,
            onComplete: () => {
                if (restoring) {
                    mat.transparent = mat.userData.wasTransparent;
                    mat.depthWrite = mat.userData.wasDepthWrite;
                    mat.needsUpdate = true;
                }
            },
        });
    });
}

export async function mountBuildingExplorer(container, { floors = [] } = {}) {
    if (!container) return null;

    const lite = isMobileViewport();
    const renderer = new THREE.WebGLRenderer({
        antialias: !lite,
        alpha: false,
        powerPreference: 'high-performance',
    });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, lite ? 1.5 : 2));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 0.94;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFShadowMap;

    const canvas = renderer.domElement;
    canvas.className = 'shms-canvas';
    canvas.setAttribute('aria-hidden', 'true');
    container.appendChild(canvas);

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(36, 1, 0.25, 950);

    // Physical Sky, Atmosphere Fog, Directional Sun Shadows & PMREM IBL
    const atmosphere = new Atmosphere(renderer, scene, {
        shadowSize: lite ? 1024 : 2048,
        shadowExtent: 36,
        center: [0, 5.5, 1.0],
        lite,
    });
    // Warm architectural evening fill lights (activated automatically in evening preset)
    atmosphere.addPointLight([0, 3.8, 12.8], 0xffd29a, 18); // Porte-Cochere
    atmosphere.addPointLight([0, 2.8, 1.2], 0xffcfa0, 16);  // Central Courtyard
    atmosphere.addPointLight([0, 3.6, -13.6], 0xffcfa0, 15); // Rear Dining Verandah

    // OrbitControls — full 360° horizontal rotation & controlled zoom
    const controls = new OrbitControls(camera, canvas);
    controls.enableDamping = true;
    controls.dampingFactor = 0.065;
    controls.enablePan = false;
    controls.rotateSpeed = 0.72;
    controls.zoomSpeed = 0.85;
    controls.minDistance = 17;
    controls.maxDistance = 68;
    controls.minPolarAngle = 0.24;
    controls.maxPolarAngle = Math.PI * 0.482; // never clip underground
    controls.minAzimuthAngle = -Infinity;
    controls.maxAzimuthAngle = Infinity;

    let width = 1;
    let height = 1;
    let viewOffsetFraction = 0;

    function applyProjection() {
        const wide = width >= 992;
        const frac = wide ? viewOffsetFraction : 0;
        camera.aspect = width / height;
        if (frac) {
            camera.setViewOffset(width, height, -width * frac, 0, width, height);
        } else {
            camera.clearViewOffset();
        }
        camera.updateProjectionMatrix();
    }

    function resize() {
        const w = container.clientWidth;
        const h = container.clientHeight;
        if (!w || !h) return;
        width = w;
        height = h;
        renderer.setSize(w, h, false);
        applyProjection();
    }

    viewOffsetFraction = 0.13;
    resize();
    const resizeObserver = new ResizeObserver(() => resize());
    resizeObserver.observe(container);

    // Set initial cinematic three-quarter hero composition
    const heroScale = width < 768 ? 1.16 : 1.0;
    camera.position.set(
        ELEVATION_PRESETS.hero.pos[0] * heroScale,
        ELEVATION_PRESETS.hero.pos[1] * heroScale,
        ELEVATION_PRESETS.hero.pos[2] * heroScale,
    );
    controls.target.set(...ELEVATION_PRESETS.hero.target);
    controls.update();

    /* -------------------------------------------------------------- */
    /* Load Architectural GLB Model via GLTFLoader                     */
    /* -------------------------------------------------------------- */
    const loader = new GLTFLoader();
    const gltf = await new Promise((resolve, reject) => {
        loader.load(BUILDING_GLB_URL, resolve, undefined, reject);
    });

    const buildingRoot = gltf.scene;
    buildingRoot.name = 'ABC_Student_Hostel_GLB';
    scene.add(buildingRoot);

    // Clone materials per architectural node so floors & roof cutaway independently
    const floorRecords = [];
    const pickMeshes = [];
    let roofMaterials = [];

    buildingRoot.traverse((obj) => {
        if (!obj.isMesh) return;
        const matName = obj.material?.name || '';
        const isTranslucentGlass = matName === 'balustrade_glass' || matName === 'stair_glass';
        obj.castShadow = !isTranslucentGlass;
        obj.receiveShadow = !isTranslucentGlass;
    });

    function collectUniqueNodeMaterials(node, tagFloorLevel = null) {
        const mats = [];
        if (!node) return mats;
        node.traverse((child) => {
            if (!child.isMesh || !child.material) return;
            const cloned = child.material.clone();
            cloned.userData = { ...child.material.userData };
            child.material = cloned;
            mats.push(cloned);

            if (cloned.name === 'window_glass') {
                atmosphere.registerGlow('windows', cloned);
            } else if (cloned.name === 'warm_luminaire') {
                atmosphere.registerGlow('lamps', cloned);
            }

            if (tagFloorLevel !== null) {
                child.userData.floorLevel = tagFloorLevel;
                pickMeshes.push(child);
            }
        });
        return mats;
    }

    const siteNode = buildingRoot.getObjectByName('Site_Landscape');
    collectUniqueNodeMaterials(siteNode, null);

    const roofNode = buildingRoot.getObjectByName('Roof_Terrace');
    roofMaterials = collectUniqueNodeMaterials(roofNode, null);

    FLOOR_META_BOUNDS.forEach((fb) => {
        const node = buildingRoot.getObjectByName(fb.nodeName);
        const materials = collectUniqueNodeMaterials(node, fb.level);
        const yCenter = (fb.yMin + fb.yMax) * 0.5;
        const h = fb.yMax - fb.yMin;

        const highlight = createFloorHighlightRing(fb.highlightW, h + 0.08, fb.highlightD);
        highlight.position.set(0, yCenter, -0.4);
        scene.add(highlight);

        let anchor = buildingRoot.getObjectByName(fb.anchorName);
        if (!anchor) {
            anchor = new THREE.Object3D();
            anchor.position.set(9.2, yCenter, 11.5);
            scene.add(anchor);
        }

        floorRecords.push({
            ...fb,
            yCenter,
            node,
            materials,
            highlight,
            anchor,
        });
    });

    // Apply crisp daylight lighting preset initially (also syncs window & lamp materials)
    let lightingMode = 'day';
    atmosphere.applyInstant('day');
    emit('shms:lighting-changed', { mode: lightingMode });

    /* -------------------------------------------------------------- */
    /* Projected HTML Floor Hotspots attached to GLB 3D Anchors        */
    /* -------------------------------------------------------------- */
    const hotspotLayer = container.querySelector('[data-hotspot-layer]') || container;
    const hotspotItems = [];
    const projVec = new THREE.Vector3();

    floorRecords.forEach((rec) => {
        const meta = floors.find((f) => Number(f.level) === rec.level) || {
            level: rec.level,
            code: rec.level === 0 ? 'G' : `0${rec.level}`,
            name: rec.level === 0 ? 'Ground Floor' : `Floor ${rec.level}`,
            title: '',
        };
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'shms-3d-hotspot';
        btn.setAttribute('aria-label', `Inspect ${meta.name}: ${meta.title}`);
        btn.innerHTML = `<span class="shms-3d-hotspot-code">${meta.code}</span><span class="shms-3d-hotspot-label">${meta.name}</span>`;
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            selectFloor(activeFloor === rec.level ? null : rec.level);
        });
        btn.addEventListener('mouseenter', () => setHoverFloor(rec.level));
        btn.addEventListener('mouseleave', () => setHoverFloor(null));
        hotspotLayer.appendChild(btn);
        hotspotItems.push({ level: rec.level, btn, anchor: rec.anchor, hidden: false });
    });

    function updateHotspots() {
        for (const item of hotspotItems) {
            item.anchor.getWorldPosition(projVec);
            projVec.project(camera);
            const visible = projVec.z <= 1 && Math.abs(projVec.x) <= 1.08 && Math.abs(projVec.y) <= 1.08;
            const rawX = (projVec.x * 0.5 + 0.5) * width;
            const rawY = (-projVec.y * 0.5 + 0.5) * height;
            const padX = Math.min(84, width * 0.18);
            const padY = 28;
            const x = THREE.MathUtils.clamp(rawX, padX, Math.max(padX, width - padX));
            const y = THREE.MathUtils.clamp(rawY, padY, Math.max(padY, height - padY));
            item.btn.style.transform = `translate3d(${x.toFixed(1)}px, ${y.toFixed(1)}px, 0) translate(-50%, -50%)`;
            if (visible === item.hidden) {
                item.hidden = !visible;
                item.btn.classList.toggle('is-hidden', !visible);
                item.btn.tabIndex = visible ? 0 : -1;
            }
        }
    }

    /* -------------------------------------------------------------- */
    /* Camera Transitions, Elevation Views & Floor Cutaway Selection   */
    /* -------------------------------------------------------------- */
    let activeFloor = null;
    let hoverFloor = null;
    let activeView = 'hero';

    function animateCamera(pos, target, offsetFrac = 0.13, duration = 1.05) {
        viewOffsetFraction = offsetFrac;
        applyProjection();
        const dur = isReducedMotion() ? 0.05 : duration;
        gsap.to(camera.position, {
            x: pos[0],
            y: pos[1],
            z: pos[2],
            duration: dur,
            ease: 'power3.inOut',
            overwrite: true,
        });
        gsap.to(controls.target, {
            x: target[0],
            y: target[1],
            z: target[2],
            duration: dur,
            ease: 'power3.inOut',
            overwrite: true,
        });
    }

    function refreshFloorHighlights() {
        floorRecords.forEach((rec) => {
            const selected = activeFloor === rec.level;
            const hovered = hoverFloor === rec.level;
            const opacity = selected ? 0.92 : hovered ? 0.48 : 0;
            gsap.to(rec.highlight.material, { opacity, duration: 0.22, overwrite: true });
        });
        hotspotItems.forEach((item) => {
            item.btn.classList.toggle('is-active', activeFloor === item.level);
        });
    }

    function setHoverFloor(level) {
        if (hoverFloor === level) return;
        hoverFloor = level;
        canvas.style.cursor = level !== null ? 'pointer' : '';
        refreshFloorHighlights();
        emit('shms:floor-hover', { level });
    }

    function restoreAllFloors() {
        floorRecords.forEach((rec) => fadeFloorMaterials(rec.materials, 1, 0.55));
        fadeFloorMaterials(roofMaterials, 1, 0.55);
    }

    function selectFloor(level) {
        activeFloor = level === null || level === undefined ? null : Number(level);
        refreshFloorHighlights();

        if (activeFloor === null) {
            restoreAllFloors();
            setElevationView('hero');
        } else {
            const rec = floorRecords.find((r) => r.level === activeFloor);
            if (rec) {
                const mobileScale = width < 768 ? 1.18 : 1.0;
                animateCamera(
                    [23.5 * mobileScale, rec.yCenter + 8.5, 26.5 * mobileScale],
                    [0.0, rec.yCenter + 0.4, 0.4],
                    0.12,
                    0.95,
                );
                // Cutaway floors above the selected floor + roof terrace to expose interior galleries & room bays
                floorRecords.forEach((other) => {
                    const factor = other.level > activeFloor ? 0.12 : other.level === activeFloor ? 1.0 : 0.82;
                    fadeFloorMaterials(other.materials, factor, 0.55);
                });
                fadeFloorMaterials(roofMaterials, 0.10, 0.55);
            }
        }
        emit('shms:floor-changed', { level: activeFloor });
    }

    function setElevationView(viewKey) {
        const key = ELEVATION_PRESETS[viewKey] ? viewKey : 'hero';
        activeView = key;
        if (activeFloor !== null) {
            activeFloor = null;
            refreshFloorHighlights();
            restoreAllFloors();
            emit('shms:floor-changed', { level: null });
        }
        const preset = ELEVATION_PRESETS[key];
        const mobileScale = width < 768 ? 1.16 : 1.0;
        const offset = 0.14;
        animateCamera(
            [preset.pos[0] * mobileScale, preset.pos[1] * mobileScale, preset.pos[2] * mobileScale],
            preset.target,
            offset,
            1.05,
        );
        emit('shms:building-view-changed', { view: activeView });
    }

    function zoomStep(deltaFactor) {
        const offset = camera.position.clone().sub(controls.target);
        const nextLen = THREE.MathUtils.clamp(offset.length() * deltaFactor, controls.minDistance, controls.maxDistance);
        offset.setLength(nextLen);
        const nextPos = controls.target.clone().add(offset);
        gsap.to(camera.position, {
            x: nextPos.x,
            y: nextPos.y,
            z: nextPos.z,
            duration: 0.35,
            ease: 'power2.out',
            overwrite: true,
        });
    }

    /* -------------------------------------------------------------- */
    /* Raycasting for Direct 3D Floor Hover & Click                    */
    /* -------------------------------------------------------------- */
    const raycaster = new THREE.Raycaster();
    const pointer = new THREE.Vector2();
    let downPos = null;
    let pointerDragged = false;

    function raycastFloor(event) {
        const rect = canvas.getBoundingClientRect();
        pointer.x = ((event.clientX - rect.left) / rect.width) * 2 - 1;
        pointer.y = -((event.clientY - rect.top) / rect.height) * 2 + 1;
        raycaster.setFromCamera(pointer, camera);
        const hits = raycaster.intersectObjects(pickMeshes, false);
        return hits.length ? hits[0].object.userData.floorLevel : null;
    }

    const onPointerDown = (e) => {
        downPos = { x: e.clientX, y: e.clientY };
        pointerDragged = false;
        canvas.classList.add('is-grabbing');
    };
    const onPointerMove = (e) => {
        if (downPos) {
            if (Math.hypot(e.clientX - downPos.x, e.clientY - downPos.y) > 5) {
                pointerDragged = true;
            }
            return;
        }
        setHoverFloor(raycastFloor(e));
    };
    const onPointerUp = () => {
        downPos = null;
        canvas.classList.remove('is-grabbing');
    };
    const onClick = (e) => {
        if (pointerDragged) {
            pointerDragged = false;
            return;
        }
        const hitLevel = raycastFloor(e);
        if (hitLevel !== null && hitLevel !== undefined) {
            selectFloor(activeFloor === hitLevel ? null : hitLevel);
        }
    };
    const onKeyDown = (e) => {
        const step = 0.14;
        const offset = camera.position.clone().sub(controls.target);
        const spherical = new THREE.Spherical().setFromVector3(offset);
        if (e.key === 'ArrowLeft') spherical.theta -= step;
        else if (e.key === 'ArrowRight') spherical.theta += step;
        else if (e.key === 'ArrowUp') spherical.phi = Math.max(controls.minPolarAngle, spherical.phi - step * 0.6);
        else if (e.key === 'ArrowDown') spherical.phi = Math.min(controls.maxPolarAngle, spherical.phi + step * 0.6);
        else if (e.key === '+' || e.key === '=') spherical.radius = Math.max(controls.minDistance, spherical.radius * 0.88);
        else if (e.key === '-') spherical.radius = Math.min(controls.maxDistance, spherical.radius * 1.14);
        else return;
        e.preventDefault();
        offset.setFromSpherical(spherical);
        camera.position.copy(controls.target).add(offset);
    };

    canvas.addEventListener('pointerdown', onPointerDown);
    canvas.addEventListener('pointermove', onPointerMove);
    window.addEventListener('pointerup', onPointerUp);
    canvas.addEventListener('click', onClick);
    container.addEventListener('keydown', onKeyDown);

    /* -------------------------------------------------------------- */
    /* Day / Evening Architectural Lighting Toggle                     */
    /* -------------------------------------------------------------- */
    function setLighting(mode) {
        const normalized = mode === 'evening' || mode === 'dusk' ? 'evening' : 'day';
        lightingMode = normalized;
        atmosphere.transition(normalized, isReducedMotion() ? 0 : 1.1);
        emit('shms:lighting-changed', { mode: normalized });
    }

    /* -------------------------------------------------------------- */
    /* Render Loop (pauses automatically when off-screen / hidden)     */
    /* -------------------------------------------------------------- */
    let visible = true;
    let running = false;

    function frame() {
        controls.update();
        updateHotspots();
        renderer.render(scene, camera);
    }

    function syncLoop() {
        const shouldRun = visible && !document.hidden;
        if (shouldRun && !running) {
            running = true;
            renderer.setAnimationLoop(frame);
        } else if (!shouldRun && running) {
            running = false;
            renderer.setAnimationLoop(null);
        }
    }

    const intersectionObserver = new IntersectionObserver(
        ([entry]) => {
            visible = entry.isIntersecting;
            syncLoop();
        },
        { rootMargin: '160px' },
    );
    intersectionObserver.observe(container);
    const onVisibility = () => syncLoop();
    document.addEventListener('visibilitychange', onVisibility);

    /* -------------------------------------------------------------- */
    /* External Event Bridge (Alpine HUD <-> Three.js Scene)           */
    /* -------------------------------------------------------------- */
    const onSelectFloor = (e) => selectFloor(e.detail?.level ?? null);
    const onResetCamera = () => setElevationView('hero');
    const onSelectView = (e) => setElevationView(e.detail?.view || 'hero');
    const onZoom = (e) => zoomStep(e.detail?.direction === 'out' ? 1.18 : 0.84);
    const onToggleLighting = (e) => {
        const requested = e.detail?.mode;
        if (requested) setLighting(requested);
        else setLighting(lightingMode === 'day' ? 'evening' : 'day');
    };

    window.addEventListener('shms:select-floor', onSelectFloor);
    window.addEventListener('shms:reset-hero-camera', onResetCamera);
    window.addEventListener('shms:building-view', onSelectView);
    window.addEventListener('shms:building-zoom', onZoom);
    window.addEventListener('shms:toggle-lighting', onToggleLighting);

    frame();
    syncLoop();
    container.classList.add('is-ready');

    function dispose() {
        renderer.setAnimationLoop(null);
        resizeObserver.disconnect();
        intersectionObserver.disconnect();
        document.removeEventListener('visibilitychange', onVisibility);
        canvas.removeEventListener('pointerdown', onPointerDown);
        canvas.removeEventListener('pointermove', onPointerMove);
        window.removeEventListener('pointerup', onPointerUp);
        canvas.removeEventListener('click', onClick);
        container.removeEventListener('keydown', onKeyDown);
        window.removeEventListener('shms:select-floor', onSelectFloor);
        window.removeEventListener('shms:reset-hero-camera', onResetCamera);
        window.removeEventListener('shms:building-view', onSelectView);
        window.removeEventListener('shms:building-zoom', onZoom);
        window.removeEventListener('shms:toggle-lighting', onToggleLighting);
        hotspotItems.forEach((h) => h.btn.remove());
        controls.dispose();
        atmosphere.dispose();
        disposeObject(buildingRoot, { textures: true });
        floorRecords.forEach((r) => disposeObject(r.highlight));
        renderer.dispose();
        canvas.remove();
    }

    return {
        renderer,
        scene,
        camera,
        controls,
        selectFloor,
        setElevationView,
        setLighting,
        dispose,
    };
}
