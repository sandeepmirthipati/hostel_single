/**
 * SHMS 3D engine — geometry batching
 * ------------------------------------------------------------------
 * Architectural models are assembled from hundreds of parts (piers,
 * mullions, balusters, fins…). Rendering each as its own mesh would cost
 * thousands of draw calls, so parts are accumulated per material in a
 * Batch and merged into one BufferGeometry per material on build().
 *
 * World-space UVs are generated after each part is placed so procedural
 * textures stay continuous across joints and keep real-world scale
 * (`material.userData.tile` = texture tile size in metres).
 */
import * as THREE from 'three';
import { mergeGeometries } from 'three/examples/jsm/utils/BufferGeometryUtils.js';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';

const UNIT_BOX = new THREE.BoxGeometry(1, 1, 1);
const UNIT_PLANE = new THREE.PlaneGeometry(1, 1);
const cylCache = new Map();
const roundCache = new Map();

const _q = new THREE.Quaternion();
const _e = new THREE.Euler();
const _p = new THREE.Vector3();
const _s = new THREE.Vector3();

/** Compose a TRS matrix (rotations in radians, XYZ order). */
export function trs(x = 0, y = 0, z = 0, rx = 0, ry = 0, rz = 0, sx = 1, sy = 1, sz = 1) {
    _e.set(rx, ry, rz);
    _q.setFromEuler(_e);
    _p.set(x, y, z);
    _s.set(sx, sy, sz);
    return new THREE.Matrix4().compose(_p, _q, _s);
}

function cylinderGeo(rTop, rBottom, segments, open) {
    const key = `${rTop.toFixed(3)}|${rBottom.toFixed(3)}|${segments}|${open}`;
    if (!cylCache.has(key)) cylCache.set(key, new THREE.CylinderGeometry(rTop, rBottom, 1, segments, 1, open));
    return cylCache.get(key);
}

function roundedGeo(w, h, d, r) {
    const key = `${w.toFixed(3)}|${h.toFixed(3)}|${d.toFixed(3)}|${r.toFixed(3)}`;
    if (!roundCache.has(key)) roundCache.set(key, new RoundedBoxGeometry(w, h, d, 2, Math.min(r, w / 2, h / 2, d / 2) * 0.999));
    return roundCache.get(key);
}

/** Planar world-space UV projection chosen per vertex from the dominant normal axis. */
function applyWorldUV(geometry, tile) {
    const pos = geometry.attributes.position;
    const nor = geometry.attributes.normal;
    const uv = new Float32Array(pos.count * 2);
    const inv = 1 / tile;
    for (let i = 0; i < pos.count; i += 1) {
        const x = pos.getX(i);
        const y = pos.getY(i);
        const z = pos.getZ(i);
        const ax = Math.abs(nor.getX(i));
        const ay = Math.abs(nor.getY(i));
        const az = Math.abs(nor.getZ(i));
        let u;
        let v;
        if (ay >= ax && ay >= az) {
            u = x;
            v = -z;
        } else if (ax >= az) {
            u = nor.getX(i) > 0 ? -z : z;
            v = y;
        } else {
            u = nor.getZ(i) > 0 ? x : -x;
            v = y;
        }
        uv[i * 2] = u * inv;
        uv[i * 2 + 1] = v * inv;
    }
    geometry.setAttribute('uv', new THREE.BufferAttribute(uv, 2));
}

function remapUV(geometry, rect) {
    const uv = geometry.attributes.uv;
    if (!uv) return;
    const [u0, v0, u1, v1] = rect;
    for (let i = 0; i < uv.count; i += 1) {
        uv.setXY(i, u0 + uv.getX(i) * (u1 - u0), v0 + uv.getY(i) * (v1 - v0));
    }
}

export class Batch {
    constructor() {
        this.buckets = new Map();
        this.frame = new THREE.Matrix4();
    }

    /** Run `fn` with an additional local transform pushed onto the frame stack. */
    within(matrix, fn) {
        const previous = this.frame.clone();
        this.frame = previous.clone().multiply(matrix);
        fn(this);
        this.frame = previous;
        return this;
    }

    /**
     * Add a geometry instance.
     * @param {THREE.BufferGeometry} geometry
     * @param {THREE.Material} material
     * @param {THREE.Matrix4|null} matrix  local transform (inside the current frame)
     * @param {{uv?: 'world'|'keep', uvRect?: number[]}} options
     */
    add(geometry, material, matrix = null, { uv = 'world', uvRect = null } = {}) {
        const g = geometry.index ? geometry.toNonIndexed() : geometry.clone();
        const m = matrix ? this.frame.clone().multiply(matrix) : this.frame;
        g.applyMatrix4(m);
        if (uv === 'world') applyWorldUV(g, material.userData.tile || 1);
        else if (uvRect) remapUV(g, uvRect);
        for (const name of Object.keys(g.attributes)) {
            if (name !== 'position' && name !== 'normal' && name !== 'uv') g.deleteAttribute(name);
        }
        if (!g.attributes.uv) g.setAttribute('uv', new THREE.BufferAttribute(new Float32Array(g.attributes.position.count * 2), 2));
        if (!this.buckets.has(material)) this.buckets.set(material, []);
        this.buckets.get(material).push(g);
        return this;
    }

    /** Axis-aligned box; (x, y, z) is the centre of the BOTTOM face. */
    box(w, h, d, material, x = 0, y = 0, z = 0, { rx = 0, ry = 0, rz = 0, round = 0, uv = 'world' } = {}) {
        if (w <= 0 || h <= 0 || d <= 0) return this;
        if (round > 0) {
            return this.add(roundedGeo(w, h, d, round), material, trs(x, y + h / 2, z, rx, ry, rz), { uv });
        }
        return this.add(UNIT_BOX, material, trs(x, y + h / 2, z, rx, ry, rz, w, h, d), { uv });
    }

    /** Box from min/max corners (handy for walls). */
    span(x0, y0, z0, x1, y1, z1, material, options = {}) {
        const w = Math.abs(x1 - x0);
        const h = Math.abs(y1 - y0);
        const d = Math.abs(z1 - z0);
        return this.box(w, h, d, material, (x0 + x1) / 2, Math.min(y0, y1), (z0 + z1) / 2, options);
    }

    /** Vertical cylinder; (x, y, z) is the centre of the bottom cap. */
    cyl(rTop, rBottom, h, material, x = 0, y = 0, z = 0, { segments = 20, rx = 0, ry = 0, rz = 0, open = false, uv = 'world' } = {}) {
        return this.add(cylinderGeo(rTop, rBottom, segments, open), material, trs(x, y, z, rx, ry, rz).multiply(trs(0, h / 2, 0, 0, 0, 0, 1, h, 1)), { uv });
    }

    /** Cylinder between two points (tubes, rails, branches). */
    tube(a, b, radius, material, { segments = 10, rEnd = null } = {}) {
        const start = new THREE.Vector3(...a);
        const end = new THREE.Vector3(...b);
        const dir = end.clone().sub(start);
        const len = dir.length();
        if (len < 1e-4) return this;
        const q = new THREE.Quaternion().setFromUnitVectors(new THREE.Vector3(0, 1, 0), dir.normalize());
        const mid = start.clone().add(end).multiplyScalar(0.5);
        const m = new THREE.Matrix4().compose(mid, q, new THREE.Vector3(1, len, 1));
        return this.add(cylinderGeo(rEnd ?? radius, radius, segments, false), material, m, { uv: 'world' });
    }

    /** Flat quad (w × h) facing +Z in its local frame. */
    plane(w, h, material, matrix, { uvRect = null, uv = 'keep' } = {}) {
        return this.add(UNIT_PLANE, material, matrix.clone().multiply(trs(0, 0, 0, 0, 0, 0, w, h, 1)), { uv, uvRect });
    }

    /** Merge every bucket into a single mesh per material and add to `parent`. */
    build(parent, { cast = true, receive = true } = {}) {
        const meshes = [];
        this.buckets.forEach((geometries, material) => {
            const merged = mergeGeometries(geometries, false);
            geometries.forEach((g) => g.dispose());
            if (!merged) return;
            merged.computeBoundingSphere();
            merged.computeBoundingBox();
            const mesh = new THREE.Mesh(merged, material);
            mesh.castShadow = material.userData.castShadow ?? cast;
            mesh.receiveShadow = material.userData.receiveShadow ?? receive;
            mesh.name = material.name || 'batch';
            parent.add(mesh);
            meshes.push(mesh);
        });
        this.buckets.clear();
        return meshes;
    }
}

/** Recursively dispose geometries, materials and (optionally) their textures. */
export function disposeObject(root, { textures = false } = {}) {
    root.traverse((obj) => {
        if (obj.geometry) obj.geometry.dispose();
        const mats = Array.isArray(obj.material) ? obj.material : obj.material ? [obj.material] : [];
        mats.forEach((m) => {
            if (textures) {
                Object.values(m).forEach((v) => v?.isTexture && v.dispose());
            }
            m.dispose();
        });
    });
}
