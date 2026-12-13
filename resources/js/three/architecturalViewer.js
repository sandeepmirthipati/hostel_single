/**
 * SHMS Architectural 3D Environment Viewer (Facilities & Rooms)
 * ------------------------------------------------------------------
 * Loads dedicated binary glTF 2.0 (.glb) architectural environments via
 * Three.js GLTFLoader and provides:
 *  - Orbit Exploration Mode: 360-degree OrbitControls with view-dependent
 *    architectural wall & ceiling cutaway so interior furniture and backdrop
 *    walls/windows/curtains/doors read cleanly from every angle.
 *  - Guided Walkthrough Mode: Full 4-wall + coffered-ceiling immersion at
 *    human eye level (1.58m) with curated architectural waypoints, Auto-Tour,
 *    360-degree pointer look-around, and collision-bounded keyboard movement.
 *  - Interactive 3D Hotspot Pins anchored to embedded GLB Anchor_* nodes.
 */
import * as THREE from 'three';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { gsap } from 'gsap';
import { disposeObject } from './engine/batch.js';

const SHELL_OUTWARD_NORMALS = {
    Shell_Wall_North: new THREE.Vector3(0, 0, -1),
    Shell_Wall_South: new THREE.Vector3(0, 0, 1),
    Shell_Wall_West: new THREE.Vector3(-1, 0, 0),
    Shell_Wall_East: new THREE.Vector3(1, 0, 0),
};

const isReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const isMobileViewport = () =>
    window.matchMedia('(max-width: 767.98px)').matches || window.matchMedia('(pointer: coarse)').matches;

function buildStudioEnvironment(renderer) {
    const pmrem = new THREE.PMREMGenerator(renderer);
    const envScene = new THREE.Scene();
    envScene.background = new THREE.Color(0xefe8dc);

    const domeGeo = new THREE.SphereGeometry(40, 24, 16);
    const domeMat = new THREE.MeshBasicMaterial({ color: 0xf4eee3, side: THREE.BackSide });
    envScene.add(new THREE.Mesh(domeGeo, domeMat));

    const panelGeo = new THREE.PlaneGeometry(18, 12);
    const warmMat = new THREE.MeshBasicMaterial({ color: 0xfff8ec, side: THREE.DoubleSide });
    const softMat = new THREE.MeshBasicMaterial({ color: 0xe6dccb, side: THREE.DoubleSide });

    const p1 = new THREE.Mesh(panelGeo, warmMat);
    p1.position.set(14, 16, 14);
    p1.lookAt(0, 0, 0);
    const p2 = new THREE.Mesh(panelGeo, softMat);
    p2.position.set(-16, 12, -10);
    p2.lookAt(0, 0, 0);
    const p3 = new THREE.Mesh(new THREE.PlaneGeometry(24, 24), warmMat);
    p3.position.set(0, 24, 0);
    p3.lookAt(0, 0, 0);
    envScene.add(p1, p2, p3);

    const target = pmrem.fromScene(envScene, 0.04);
    domeGeo.dispose();
    domeMat.dispose();
    panelGeo.dispose();
    p3.geometry.dispose();
    warmMat.dispose();
    softMat.dispose();
    pmrem.dispose();
    return target;
}

export function createArchitecturalViewer(
    container,
    {
        scenes = {},
        initialKey,
        hotspotSelector = '[data-hotspot-layer]',
        eventPrefix = 'shms:env',
    } = {},
) {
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
    renderer.toneMappingExposure = 1.02;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFShadowMap;

    const canvas = renderer.domElement;
    canvas.className = 'shms-canvas';
    canvas.setAttribute('aria-hidden', 'true');
    container.appendChild(canvas);

    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0xefe8dc);
    scene.fog = new THREE.Fog(0xefe8dc, 34, 88);

    const envTarget = buildStudioEnvironment(renderer);
    scene.environment = envTarget.texture;
    scene.environmentIntensity = 0.72;

    const camera = new THREE.PerspectiveCamera(36, 1, 0.12, 180);

    // Coherent architectural lighting (daylight sun + soft fill + interior warm ceiling wash)
    const hemi = new THREE.HemisphereLight(0xfcf8f0, 0x7c705d, 0.96);
    scene.add(hemi);

    const sun = new THREE.DirectionalLight(0xfff1dc, 2.15);
    sun.position.set(11, 17, 12);
    sun.castShadow = true;
    sun.shadow.mapSize.set(lite ? 1024 : 2048, lite ? 1024 : 2048);
    sun.shadow.camera.left = -15;
    sun.shadow.camera.right = 15;
    sun.shadow.camera.top = 15;
    sun.shadow.camera.bottom = -15;
    sun.shadow.camera.near = 1;
    sun.shadow.camera.far = 55;
    sun.shadow.bias = -0.00035;
    sun.shadow.normalBias = 0.03;
    scene.add(sun, sun.target);

    const fillDir = new THREE.DirectionalLight(0xf3ece0, 0.65);
    fillDir.position.set(-10, 9, -11);
    scene.add(fillDir);

    // Interior ceiling fill lights so enclosed Walkthrough mode has warm, natural illumination
    const interiorLightA = new THREE.PointLight(0xffe7c2, 5.5, 18, 1.4);
    interiorLightA.position.set(-2.2, 2.75, 0.0);
    const interiorLightB = new THREE.PointLight(0xffe7c2, 5.5, 18, 1.4);
    interiorLightB.position.set(2.2, 2.75, 0.0);
    scene.add(interiorLightA, interiorLightB);

    // OrbitControls for Orbit Exploration Mode
    const controls = new OrbitControls(camera, canvas);
    controls.enableDamping = true;
    controls.dampingFactor = 0.07;
    controls.enablePan = false;
    controls.rotateSpeed = 0.72;
    controls.zoomSpeed = 0.85;
    controls.minPolarAngle = 0.28;
    controls.maxPolarAngle = Math.PI * 0.475;

    let width = 1;
    let height = 1;
    function resize() {
        const w = container.clientWidth;
        const h = container.clientHeight;
        if (!w || !h) return;
        width = w;
        height = h;
        renderer.setSize(w, h, false);
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
    }
    resize();
    const resizeObserver = new ResizeObserver(() => resize());
    resizeObserver.observe(container);

    const loader = new GLTFLoader();
    const hotspotLayer = container.querySelector(hotspotSelector) || container;
    const emit = (suffix, detail = {}) => {
        window.dispatchEvent(new CustomEvent(`${eventPrefix}-${suffix}`, { detail }));
    };

    let activeKey = null;
    let activeRoot = null;
    let shellWalls = [];
    let shellCeiling = null;
    let hotspotItems = [];
    let mode = 'orbit'; // 'orbit' | 'walkthrough'
    let waypointIndex = 0;
    let autoTourTimer = null;
    let autoTourActive = false;
    let loadToken = 0;

    // First-person walkthrough look & bounded movement state
    const walkState = {
        yaw: 0,
        pitch: -0.05,
        dragging: false,
        lastX: 0,
        lastY: 0,
        keys: new Set(),
    };
    const walkLookVec = new THREE.Vector3();
    const horizCamDir = new THREE.Vector3();
    const projVec = new THREE.Vector3();

    function stopAutoTour() {
        if (autoTourTimer) {
            clearInterval(autoTourTimer);
            autoTourTimer = null;
        }
        if (autoTourActive) {
            autoTourActive = false;
            emit('autotour-changed', { active: false });
        }
    }

    function clearHotspots() {
        hotspotItems.forEach((item) => item.el.remove());
        hotspotItems = [];
    }

    function buildHotspots(cfg, root) {
        clearHotspots();
        (cfg.hotspots || []).forEach((hs, idx) => {
            let anchor = hs.anchor ? root.getObjectByName(hs.anchor) : null;
            if (!anchor) {
                anchor = new THREE.Object3D();
                anchor.position.set(...(hs.pos || [0, 1.2, 0]));
                root.add(anchor);
            }
            const el = document.createElement('button');
            el.type = 'button';
            el.className = 'shms-3d-pin';
            el.setAttribute('aria-label', `${hs.title}: ${hs.detail}`);
            el.innerHTML = `<span class="shms-3d-pin-dot"></span><span class="shms-3d-pin-card"><strong>${hs.title}</strong><small>${hs.detail}</small></span>`;
            el.addEventListener('click', (e) => {
                e.stopPropagation();
                stopAutoTour();
                const wasOpen = el.classList.contains('is-open');
                hotspotLayer.querySelectorAll('.shms-3d-pin.is-open').forEach((n) => n.classList.remove('is-open'));
                if (!wasOpen) {
                    el.classList.add('is-open');
                    focusHotspot(hs, anchor);
                }
                emit('hotspot-selected', { index: idx, title: hs.title, detail: hs.detail });
            });
            hotspotLayer.appendChild(el);
            hotspotItems.push({ el, anchor, hs });
        });
    }

    function focusHotspot(hs, anchor) {
        const worldPos = new THREE.Vector3();
        anchor.getWorldPosition(worldPos);
        const dur = isReducedMotion() ? 0.05 : 0.85;

        if (mode === 'orbit') {
            const offset = camera.position.clone().sub(controls.target);
            const targetDist = Math.max(controls.minDistance * 1.15, Math.min(offset.length() * 0.82, controls.maxDistance));
            offset.setLength(targetDist);
            const nextTarget = worldPos.clone().lerp(new THREE.Vector3(0, worldPos.y * 0.65, 0), 0.35);
            const nextCam = nextTarget.clone().add(offset);
            nextCam.y = Math.max(2.2, nextCam.y);
            gsap.to(controls.target, { x: nextTarget.x, y: nextTarget.y, z: nextTarget.z, duration: dur, ease: 'power2.inOut', overwrite: true });
            gsap.to(camera.position, { x: nextCam.x, y: nextCam.y, z: nextCam.z, duration: dur, ease: 'power2.inOut', overwrite: true });
        } else {
            // In Walkthrough mode, smoothly turn eye gaze toward the hotspot
            const dx = worldPos.x - camera.position.x;
            const dy = worldPos.y - camera.position.y;
            const dz = worldPos.z - camera.position.z;
            const horiz = Math.max(Math.hypot(dx, dz), 0.001);
            const targetYaw = Math.atan2(dx, dz);
            const targetPitch = THREE.MathUtils.clamp(Math.atan2(dy, horiz), -0.58, 0.48);
            // Shortest angular delta for yaw
            let delta = ((targetYaw - walkState.yaw + Math.PI) % (Math.PI * 2)) - Math.PI;
            if (delta < -Math.PI) delta += Math.PI * 2;
            gsap.to(walkState, {
                yaw: walkState.yaw + delta,
                pitch: targetPitch,
                duration: dur * 0.8,
                ease: 'power2.out',
                overwrite: true,
            });
        }
    }

    function updateShellCutaway() {
        if (!activeRoot) return;
        const cfg = scenes[activeKey];
        if (!cfg || cfg.openAir) {
            shellWalls.forEach((w) => { w.node.visible = true; });
            if (shellCeiling) shellCeiling.visible = true;
            return;
        }
        if (mode === 'walkthrough') {
            shellWalls.forEach((w) => { w.node.visible = true; });
            if (shellCeiling) shellCeiling.visible = true;
            return;
        }
        // Orbit mode: hide ceiling and dynamically cutaway walls between camera and room center
        if (shellCeiling) shellCeiling.visible = false;
        horizCamDir.set(camera.position.x - controls.target.x, 0, camera.position.z - controls.target.z);
        if (horizCamDir.lengthSq() > 1e-5) {
            horizCamDir.normalize();
            shellWalls.forEach((w) => {
                w.node.visible = horizCamDir.dot(w.outward) <= 0.20;
            });
        }
    }

    function updateHotspots() {
        for (const item of hotspotItems) {
            item.anchor.getWorldPosition(projVec);
            projVec.project(camera);
            const inFront = projVec.z > 0 && projVec.z <= 1.0 && Math.abs(projVec.x) <= 0.96 && Math.abs(projVec.y) <= 0.94;
            const x = (projVec.x * 0.5 + 0.5) * width;
            const y = (-projVec.y * 0.5 + 0.5) * height;
            item.el.style.transform = `translate3d(${x.toFixed(1)}px, ${y.toFixed(1)}px, 0) translate(-50%, -50%)`;
            item.el.classList.toggle('is-hidden', !inFront);
            item.el.tabIndex = inFront ? 0 : -1;
        }
    }

    function applyOrbitPreset(cfg, instant = false) {
        const mobileScale = width < 768 ? 1.16 : 1.0;
        const orbit = cfg.orbit || { pos: [6.5, 5.2, 7.2], target: [0, 1.0, 0], minDistance: 4.5, maxDistance: 16 };
        controls.minDistance = orbit.minDistance || 4.0;
        controls.maxDistance = orbit.maxDistance || 18.0;

        const targetPos = [orbit.pos[0] * mobileScale, orbit.pos[1] * mobileScale, orbit.pos[2] * mobileScale];
        const dur = instant || isReducedMotion() ? 0 : 0.9;

        if (dur === 0) {
            camera.fov = 36;
            camera.updateProjectionMatrix();
            camera.position.set(...targetPos);
            controls.target.set(...orbit.target);
            controls.update();
        } else {
            gsap.to(camera, {
                fov: 36,
                duration: dur,
                ease: 'power2.inOut',
                onUpdate: () => camera.updateProjectionMatrix(),
            });
            gsap.to(camera.position, {
                x: targetPos[0],
                y: targetPos[1],
                z: targetPos[2],
                duration: dur,
                ease: 'power3.inOut',
                overwrite: true,
            });
            gsap.to(controls.target, {
                x: orbit.target[0],
                y: orbit.target[1],
                z: orbit.target[2],
                duration: dur,
                ease: 'power3.inOut',
                overwrite: true,
            });
        }
    }

    function goToWaypoint(index, instant = false) {
        const cfg = scenes[activeKey];
        if (!cfg || !cfg.waypoints || !cfg.waypoints.length) return;
        const count = cfg.waypoints.length;
        waypointIndex = ((index % count) + count) % count;
        const wp = cfg.waypoints[waypointIndex];

        const dx = wp.lookAt[0] - wp.pos[0];
        const dy = wp.lookAt[1] - wp.pos[1];
        const dz = wp.lookAt[2] - wp.pos[2];
        const horiz = Math.max(Math.hypot(dx, dz), 0.001);
        const targetYaw = Math.atan2(dx, dz);
        const targetPitch = THREE.MathUtils.clamp(Math.atan2(dy, horiz), -0.55, 0.45);

        const dur = instant || isReducedMotion() ? 0 : 0.95;
        if (dur === 0) {
            camera.position.set(...wp.pos);
            walkState.yaw = targetYaw;
            walkState.pitch = targetPitch;
        } else {
            let delta = ((targetYaw - walkState.yaw + Math.PI) % (Math.PI * 2)) - Math.PI;
            if (delta < -Math.PI) delta += Math.PI * 2;
            gsap.to(camera.position, {
                x: wp.pos[0],
                y: wp.pos[1],
                z: wp.pos[2],
                duration: dur,
                ease: 'power2.inOut',
                overwrite: true,
            });
            gsap.to(walkState, {
                yaw: walkState.yaw + delta,
                pitch: targetPitch,
                duration: dur,
                ease: 'power2.inOut',
                overwrite: true,
            });
        }

        emit('waypoint-changed', {
            index: waypointIndex,
            total: count,
            title: wp.title,
            caption: wp.caption || '',
        });
    }

    function setMode(nextMode) {
        const normalized = nextMode === 'walkthrough' ? 'walkthrough' : 'orbit';
        if (mode === normalized && activeRoot) {
            if (mode === 'orbit') applyOrbitPreset(scenes[activeKey], false);
            return;
        }
        stopAutoTour();
        mode = normalized;
        hotspotLayer.querySelectorAll('.shms-3d-pin.is-open').forEach((n) => n.classList.remove('is-open'));

        const cfg = scenes[activeKey];
        if (!cfg) return;

        if (mode === 'walkthrough') {
            controls.enabled = false;
            hemi.intensity = 1.22;
            interiorLightA.intensity = cfg.openAir ? 1.5 : 10.5;
            interiorLightB.intensity = cfg.openAir ? 1.5 : 10.5;
            gsap.to(camera, {
                fov: 56,
                duration: isReducedMotion() ? 0 : 0.65,
                ease: 'power2.out',
                onUpdate: () => camera.updateProjectionMatrix(),
            });
            goToWaypoint(0, false);
        } else {
            hemi.intensity = 0.96;
            interiorLightA.intensity = 5.5;
            interiorLightB.intensity = 5.5;
            controls.enabled = true;
            applyOrbitPreset(cfg, false);
        }
        updateShellCutaway();
        emit('mode-changed', { mode, key: activeKey });
    }

    function toggleAutoTour() {
        if (autoTourActive) {
            stopAutoTour();
            return;
        }
        if (mode !== 'walkthrough') {
            setMode('walkthrough');
        }
        autoTourActive = true;
        emit('autotour-changed', { active: true });
        autoTourTimer = setInterval(() => {
            goToWaypoint(waypointIndex + 1, false);
        }, 3800);
    }

    async function loadEnvironment(key) {
        const targetKey = scenes[key] ? key : Object.keys(scenes)[0];
        if (!targetKey || (targetKey === activeKey && activeRoot)) return;

        stopAutoTour();
        const myToken = ++loadToken;
        const cfg = scenes[targetKey];

        container.classList.remove('is-ready');
        clearHotspots();

        const gltf = await new Promise((resolve, reject) => {
            loader.load(cfg.glb, resolve, undefined, reject);
        });
        if (myToken !== loadToken) {
            disposeObject(gltf.scene, { textures: true });
            return;
        }

        if (activeRoot) {
            scene.remove(activeRoot);
            disposeObject(activeRoot, { textures: true });
            activeRoot = null;
        }

        activeKey = targetKey;
        activeRoot = gltf.scene;
        shellWalls = [];
        shellCeiling = null;

        activeRoot.traverse((obj) => {
            if (obj.name && SHELL_OUTWARD_NORMALS[obj.name]) {
                shellWalls.push({ node: obj, outward: SHELL_OUTWARD_NORMALS[obj.name] });
            } else if (obj.name === 'Shell_Ceiling') {
                shellCeiling = obj;
            }
            if (obj.isMesh) {
                const matName = obj.material?.name || '';
                const isGlass = matName === 'clear_glass' || matName === 'daylight_glass';
                obj.castShadow = !isGlass;
                obj.receiveShadow = !isGlass;
            }
        });

        scene.add(activeRoot);

        // Adjust shadow extent & interior lights to match this environment's footprint
        const ext = Math.max(cfg.bounds ? Math.max(cfg.bounds[0], cfg.bounds[1]) * 0.78 : 10, 7);
        sun.shadow.camera.left = -ext;
        sun.shadow.camera.right = ext;
        sun.shadow.camera.top = ext;
        sun.shadow.camera.bottom = -ext;
        sun.shadow.camera.updateProjectionMatrix();

        const lightX = cfg.bounds ? cfg.bounds[0] * 0.24 : 2.0;
        const lightY = cfg.ceilingY ? cfg.ceilingY - 0.55 : 2.65;
        interiorLightA.position.set(-lightX, lightY, 0);
        interiorLightB.position.set(lightX, lightY, 0);

        buildHotspots(cfg, activeRoot);

        if (mode === 'walkthrough') {
            controls.enabled = false;
            camera.fov = 56;
            camera.updateProjectionMatrix();
            hemi.intensity = 1.22;
            interiorLightA.intensity = cfg.openAir ? 1.5 : 10.5;
            interiorLightB.intensity = cfg.openAir ? 10.5 : 10.5;
            goToWaypoint(0, true);
        } else {
            controls.enabled = true;
            hemi.intensity = 0.96;
            interiorLightA.intensity = 5.5;
            interiorLightB.intensity = 5.5;
            applyOrbitPreset(cfg, true);
        }

        updateShellCutaway();
        renderer.render(scene, camera);
        container.classList.add('is-ready');

        emit('changed', {
            key: activeKey,
            mode,
            waypoints: (cfg.waypoints || []).map((w) => ({ title: w.title, caption: w.caption || '' })),
            waypointIndex,
        });
    }

    /* -------------------------------------------------------------- */
    /* Walkthrough Pointer Look & Bounded Keyboard Walk                */
    /* -------------------------------------------------------------- */
    const onPointerDown = (e) => {
        canvas.classList.add('is-grabbing');
        if (mode === 'walkthrough') {
            stopAutoTour();
            walkState.dragging = true;
            walkState.lastX = e.clientX;
            walkState.lastY = e.clientY;
        }
    };
    const onPointerMove = (e) => {
        if (mode !== 'walkthrough' || !walkState.dragging) return;
        const dx = e.clientX - walkState.lastX;
        const dy = e.clientY - walkState.lastY;
        walkState.lastX = e.clientX;
        walkState.lastY = e.clientY;
        walkState.yaw -= dx * 0.0042;
        walkState.pitch = THREE.MathUtils.clamp(walkState.pitch - dy * 0.0032, -0.62, 0.52);
    };
    const onPointerUp = () => {
        walkState.dragging = false;
        canvas.classList.remove('is-grabbing');
    };
    const onCanvasClick = () => {
        hotspotLayer.querySelectorAll('.shms-3d-pin.is-open').forEach((n) => n.classList.remove('is-open'));
    };

    const onKeyDown = (e) => {
        if (['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'KeyW', 'KeyA', 'KeyS', 'KeyD'].includes(e.code)) {
            if (mode === 'walkthrough') {
                e.preventDefault();
                stopAutoTour();
                walkState.keys.add(e.code);
            }
        }
    };
    const onKeyUp = (e) => {
        walkState.keys.delete(e.code);
    };

    canvas.addEventListener('pointerdown', onPointerDown);
    window.addEventListener('pointermove', onPointerMove);
    window.addEventListener('pointerup', onPointerUp);
    canvas.addEventListener('click', onCanvasClick);
    container.addEventListener('keydown', onKeyDown);
    window.addEventListener('keyup', onKeyUp);

    /* -------------------------------------------------------------- */
    /* Animation Loop (Pauses automatically when scrolled off-screen)  */
    /* -------------------------------------------------------------- */
    let visible = true;
    let running = false;
    let lastTime = performance.now();

    function updateWalkthroughCamera(dt) {
        if (walkState.keys.size > 0 && activeKey && scenes[activeKey]) {
            const cfg = scenes[activeKey];
            const speed = 2.6 * dt;
            const fwdX = Math.sin(walkState.yaw);
            const fwdZ = Math.cos(walkState.yaw);
            const rightX = -Math.cos(walkState.yaw);
            const rightZ = Math.sin(walkState.yaw);

            let mx = 0;
            let mz = 0;
            if (walkState.keys.has('KeyW') || walkState.keys.has('ArrowUp')) { mx += fwdX; mz += fwdZ; }
            if (walkState.keys.has('KeyS') || walkState.keys.has('ArrowDown')) { mx -= fwdX; mz -= fwdZ; }
            if (walkState.keys.has('KeyD')) { mx += rightX; mz += rightZ; }
            if (walkState.keys.has('KeyA')) { mx -= rightX; mz -= rightZ; }
            if (walkState.keys.has('ArrowLeft')) walkState.yaw += 1.45 * dt;
            if (walkState.keys.has('ArrowRight')) walkState.yaw -= 1.45 * dt;

            if (mx !== 0 || mz !== 0) {
                const len = Math.hypot(mx, mz);
                const limX = cfg.bounds ? cfg.bounds[0] * 0.5 - 0.65 : 3.5;
                const limZ = cfg.bounds ? cfg.bounds[1] * 0.5 - 0.65 : 3.0;
                camera.position.x = THREE.MathUtils.clamp(camera.position.x + (mx / len) * speed, -limX, limX);
                camera.position.z = THREE.MathUtils.clamp(camera.position.z + (mz / len) * speed, -limZ, limZ);
            }
        }

        const cosP = Math.cos(walkState.pitch);
        walkLookVec.set(
            camera.position.x + Math.sin(walkState.yaw) * cosP,
            camera.position.y + Math.sin(walkState.pitch),
            camera.position.z + Math.cos(walkState.yaw) * cosP,
        );
        camera.lookAt(walkLookVec);
    }

    function frame(now) {
        const dt = Math.min((now - lastTime) / 1000, 0.05);
        lastTime = now;

        if (mode === 'orbit') {
            controls.update();
        } else {
            updateWalkthroughCamera(dt);
        }
        updateShellCutaway();
        updateHotspots();
        renderer.render(scene, camera);
    }

    function syncLoop() {
        const shouldRun = visible && !document.hidden;
        if (shouldRun && !running) {
            running = true;
            lastTime = performance.now();
            renderer.setAnimationLoop(frame);
        } else if (!shouldRun && running) {
            running = false;
            renderer.setAnimationLoop(null);
        }
    }

    const io = new IntersectionObserver(
        ([entry]) => {
            visible = entry.isIntersecting;
            syncLoop();
        },
        { rootMargin: '180px' },
    );
    io.observe(container);
    const onVisChange = () => syncLoop();
    document.addEventListener('visibilitychange', onVisChange);

    // Launch initial environment
    const startKey = initialKey && scenes[initialKey] ? initialKey : Object.keys(scenes)[0];
    const readyPromise = loadEnvironment(startKey).then(() => {
        syncLoop();
    });

    function resetCamera() {
        stopAutoTour();
        if (!activeKey || !scenes[activeKey]) return;
        if (mode === 'walkthrough') {
            goToWaypoint(0, false);
        } else {
            applyOrbitPreset(scenes[activeKey], false);
        }
    }

    function dispose() {
        stopAutoTour();
        renderer.setAnimationLoop(null);
        resizeObserver.disconnect();
        io.disconnect();
        document.removeEventListener('visibilitychange', onVisChange);
        canvas.removeEventListener('pointerdown', onPointerDown);
        window.removeEventListener('pointermove', onPointerMove);
        window.removeEventListener('pointerup', onPointerUp);
        canvas.removeEventListener('click', onCanvasClick);
        container.removeEventListener('keydown', onKeyDown);
        window.removeEventListener('keyup', onKeyUp);
        clearHotspots();
        controls.dispose();
        if (activeRoot) disposeObject(activeRoot, { textures: true });
        envTarget.dispose();
        renderer.dispose();
        canvas.remove();
    }

    return {
        readyPromise,
        loadEnvironment,
        setMode,
        goToWaypoint,
        nextWaypoint: () => { stopAutoTour(); goToWaypoint(waypointIndex + 1, false); },
        prevWaypoint: () => { stopAutoTour(); goToWaypoint(waypointIndex - 1, false); },
        toggleAutoTour,
        resetCamera,
        dispose,
    };
}
