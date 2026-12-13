/**
 * SHMS 3D engine — atmosphere, sky, environment lighting & presets
 * ------------------------------------------------------------------
 * - Gradient sky dome with sun glow (palette-derived haze, no saturated sky)
 * - Distance fog matched to the horizon so the site dissolves cinematically
 * - Image-based lighting generated from the same sky via PMREM so glazing
 *   and metals reflect a coherent environment
 * - Directional sun with soft PCF shadows + hemisphere fill
 * - "day" and "evening" presets tweened with GSAP
 */
import * as THREE from 'three';
import { gsap } from 'gsap';

const SKY_VERTEX = /* glsl */ `
varying vec3 vDir;
void main() {
    vDir = normalize(position);
    vec4 p = modelViewMatrix * vec4(position, 1.0);
    gl_Position = projectionMatrix * p;
    gl_Position.z = gl_Position.w; // keep at far plane
}`;

const SKY_FRAGMENT = /* glsl */ `
uniform vec3 zenith;
uniform vec3 horizon;
uniform vec3 ground;
uniform vec3 sunDir;
uniform vec3 sunColor;
uniform float sunGlow;
varying vec3 vDir;
void main() {
    vec3 d = normalize(vDir);
    float h = d.y;
    vec3 col = h > 0.0
        ? mix(horizon, zenith, pow(smoothstep(0.0, 0.85, h), 0.55))
        : mix(horizon, ground, smoothstep(0.0, 0.08, -h));
    float s = max(dot(d, normalize(sunDir)), 0.0);
    col += sunColor * (pow(s, 6.0) * 0.18 + pow(s, 64.0) * 0.45 + pow(s, 900.0) * 3.0) * sunGlow;
    gl_FragColor = vec4(col, 1.0);
    #include <tonemapping_fragment>
    #include <colorspace_fragment>
}`;

export const PRESETS = {
    day: {
        zenith: 0xd2cbbd,
        horizon: 0xf3eee4,
        ground: 0xc9c2b2,
        fog: 0xece6db,
        fogNear: 110,
        fogFar: 520,
        sunColor: 0xfff0db,
        sunIntensity: 3.4,
        sunDir: [-0.52, 0.66, 0.54],
        sunGlow: 0.9,
        hemiSky: 0xf3efe7,
        hemiGround: 0x847a68,
        hemiIntensity: 0.95,
        envIntensity: 0.9,
        exposure: 0.92,
        windowGlow: 0.14,
        lampGlow: 0.25,
        pointIntensity: 0,
    },
    evening: {
        zenith: 0x17191c,
        horizon: 0x9c8460,
        ground: 0x1f1d1a,
        fog: 0x4a4236,
        fogNear: 80,
        fogFar: 380,
        sunColor: 0xffb46e,
        sunIntensity: 1.5,
        sunDir: [-0.78, 0.2, 0.42],
        sunGlow: 1.2,
        hemiSky: 0x4b4d52,
        hemiGround: 0x221f1b,
        hemiIntensity: 0.55,
        envIntensity: 0.5,
        exposure: 1.08,
        windowGlow: 2.1,
        lampGlow: 5,
        pointIntensity: 60,
    },
};

function skyMaterial(preset) {
    return new THREE.ShaderMaterial({
        uniforms: {
            zenith: { value: new THREE.Color(preset.zenith) },
            horizon: { value: new THREE.Color(preset.horizon) },
            ground: { value: new THREE.Color(preset.ground) },
            sunDir: { value: new THREE.Vector3(...preset.sunDir) },
            sunColor: { value: new THREE.Color(preset.sunColor) },
            sunGlow: { value: preset.sunGlow },
        },
        vertexShader: SKY_VERTEX,
        fragmentShader: SKY_FRAGMENT,
        side: THREE.BackSide,
        depthWrite: false,
        fog: false,
    });
}

export class Atmosphere {
    /**
     * @param {THREE.WebGLRenderer} renderer
     * @param {THREE.Scene} scene
     * @param {{ shadowSize?: number, shadowExtent?: number, center?: number[], lite?: boolean }} options
     */
    constructor(renderer, scene, { shadowSize = 2048, shadowExtent = 34, center = [0, 0, 4], lite = false } = {}) {
        this.renderer = renderer;
        this.scene = scene;
        this.mode = 'day';
        this.center = new THREE.Vector3(...center);
        this.glowTargets = { windows: [], lamps: [] };
        const p = PRESETS.day;

        this.sky = new THREE.Mesh(new THREE.SphereGeometry(900, 48, 24), skyMaterial(p));
        this.sky.frustumCulled = false;
        this.sky.renderOrder = -10;
        scene.add(this.sky);

        scene.fog = new THREE.Fog(p.fog, p.fogNear, p.fogFar);

        this.hemi = new THREE.HemisphereLight(p.hemiSky, p.hemiGround, p.hemiIntensity);
        scene.add(this.hemi);

        this.sun = new THREE.DirectionalLight(p.sunColor, p.sunIntensity);
        this.sun.castShadow = true;
        this.sun.shadow.mapSize.set(shadowSize, shadowSize);
        const cam = this.sun.shadow.camera;
        cam.left = -shadowExtent;
        cam.right = shadowExtent;
        cam.top = shadowExtent;
        cam.bottom = -shadowExtent;
        cam.near = 1;
        cam.far = 220;
        this.sun.shadow.bias = -0.00025;
        this.sun.shadow.normalBias = 0.035;
        this.sun.shadow.radius = lite ? 2 : 3;
        this.sun.target.position.copy(this.center);
        scene.add(this.sun, this.sun.target);
        this.placeSun(p.sunDir);

        this.points = [];
        this.pmrem = new THREE.PMREMGenerator(renderer);
        this.envScene = new THREE.Scene();
        this.envSky = new THREE.Mesh(new THREE.SphereGeometry(50, 32, 16), skyMaterial(p));
        this.envScene.add(this.envSky);
        // Soft architectural "studio" panels add pleasing highlights to glazing.
        const panelMat = new THREE.MeshBasicMaterial({ color: 0xffffff, side: THREE.DoubleSide });
        this.envPanels = [];
        [[-30, 22, 20], [26, 16, 28], [0, 40, -10]].forEach(([x, y, z], i) => {
            const panel = new THREE.Mesh(new THREE.PlaneGeometry(i === 2 ? 30 : 18, i === 2 ? 30 : 10), panelMat.clone());
            panel.position.set(x, y, z);
            panel.lookAt(0, 0, 0);
            this.envScene.add(panel);
            this.envPanels.push(panel);
        });
        this.envTarget = null;
        this.applyInstant('day');
    }

    placeSun(dir) {
        const d = new THREE.Vector3(...dir).normalize();
        this.sun.position.copy(this.center).addScaledVector(d, 120);
    }

    addPointLight(position, color = 0xffd2a0, distance = 18) {
        const light = new THREE.PointLight(color, 0, distance, 2);
        light.position.set(...position);
        this.scene.add(light);
        this.points.push(light);
        return light;
    }

    registerGlow(kind, material) {
        this.glowTargets[kind].push(material);
    }

    rebuildEnvironment(preset) {
        const u = this.envSky.material.uniforms;
        u.zenith.value.set(preset.zenith);
        u.horizon.value.set(preset.horizon);
        u.ground.value.set(preset.ground);
        u.sunDir.value.set(...preset.sunDir);
        u.sunColor.value.set(preset.sunColor);
        u.sunGlow.value = preset.sunGlow * 1.6;
        const panelStrength = this.mode === 'evening' ? 0.25 : 1.4;
        this.envPanels.forEach((p) => p.material.color.setScalar(panelStrength));
        const previous = this.envTarget;
        this.envTarget = this.pmrem.fromScene(this.envScene, 0.035);
        this.scene.environment = this.envTarget.texture;
        if (previous) previous.dispose();
    }

    applyInstant(mode) {
        this.mode = PRESETS[mode] ? mode : 'day';
        const p = PRESETS[this.mode];
        const u = this.sky.material.uniforms;
        u.zenith.value.set(p.zenith);
        u.horizon.value.set(p.horizon);
        u.ground.value.set(p.ground);
        u.sunDir.value.set(...p.sunDir);
        u.sunColor.value.set(p.sunColor);
        u.sunGlow.value = p.sunGlow;
        this.scene.fog.color.set(p.fog);
        this.scene.fog.near = p.fogNear;
        this.scene.fog.far = p.fogFar;
        this.hemi.color.set(p.hemiSky);
        this.hemi.groundColor.set(p.hemiGround);
        this.hemi.intensity = p.hemiIntensity;
        this.sun.color.set(p.sunColor);
        this.sun.intensity = p.sunIntensity;
        this.placeSun(p.sunDir);
        this.scene.environmentIntensity = p.envIntensity;
        this.renderer.toneMappingExposure = p.exposure;
        this.glowTargets.windows.forEach((m) => (m.emissiveIntensity = p.windowGlow));
        this.glowTargets.lamps.forEach((m) => (m.emissiveIntensity = p.lampGlow));
        this.points.forEach((l) => (l.intensity = p.pointIntensity));
        this.rebuildEnvironment(p);
    }

    /** Smoothly transition to a lighting preset. */
    transition(mode, duration = 1.4) {
        if (!PRESETS[mode]) return;
        if (duration <= 0) {
            this.applyInstant(mode);
            return;
        }
        this.mode = mode;
        const p = PRESETS[mode];
        const u = this.sky.material.uniforms;
        const ease = 'power2.inOut';
        const tweenColor = (color, hex) => {
            const to = new THREE.Color(hex);
            gsap.to(color, { r: to.r, g: to.g, b: to.b, duration, ease, overwrite: true });
        };
        tweenColor(u.zenith.value, p.zenith);
        tweenColor(u.horizon.value, p.horizon);
        tweenColor(u.ground.value, p.ground);
        tweenColor(u.sunColor.value, p.sunColor);
        tweenColor(this.scene.fog.color, p.fog);
        tweenColor(this.hemi.color, p.hemiSky);
        tweenColor(this.hemi.groundColor, p.hemiGround);
        tweenColor(this.sun.color, p.sunColor);
        const sunDir = { x: u.sunDir.value.x, y: u.sunDir.value.y, z: u.sunDir.value.z };
        gsap.to(sunDir, {
            x: p.sunDir[0],
            y: p.sunDir[1],
            z: p.sunDir[2],
            duration,
            ease,
            onUpdate: () => {
                u.sunDir.value.set(sunDir.x, sunDir.y, sunDir.z);
                this.placeSun([sunDir.x, sunDir.y, sunDir.z]);
            },
        });
        gsap.to(u.sunGlow, { value: p.sunGlow, duration, ease });
        gsap.to(this.scene.fog, { near: p.fogNear, far: p.fogFar, duration, ease });
        gsap.to(this.hemi, { intensity: p.hemiIntensity, duration, ease });
        gsap.to(this.sun, { intensity: p.sunIntensity, duration, ease });
        gsap.to(this.scene, { environmentIntensity: p.envIntensity, duration, ease });
        gsap.to(this.renderer, { toneMappingExposure: p.exposure, duration, ease });
        this.glowTargets.windows.forEach((m) => gsap.to(m, { emissiveIntensity: p.windowGlow, duration, ease }));
        this.glowTargets.lamps.forEach((m) => gsap.to(m, { emissiveIntensity: p.lampGlow, duration, ease }));
        this.points.forEach((l) => gsap.to(l, { intensity: p.pointIntensity, duration, ease }));
        // Rebuild image-based lighting halfway through so reflections follow the sky.
        gsap.delayedCall(duration * 0.5, () => this.rebuildEnvironment(p));
    }

    dispose() {
        this.pmrem.dispose();
        if (this.envTarget) this.envTarget.dispose();
        this.sky.geometry.dispose();
        this.sky.material.dispose();
        this.envSky.geometry.dispose();
        this.envSky.material.dispose();
        this.envPanels.forEach((p) => {
            p.geometry.dispose();
            p.material.dispose();
        });
    }
}
