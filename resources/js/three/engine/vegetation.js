/**
 * SHMS 3D engine — vegetation
 * ------------------------------------------------------------------
 * Broadleaf shade trees, royal palms, shrubs and hedges built from bark
 * geometry plus hundreds of alpha-tested foliage cards. Foliage normals are
 * bent outward from each crown centre so canopies shade like soft volumes
 * instead of flat cards. All foliage of one type is merged into a single
 * mesh (one draw call) and casts alpha-tested shadows.
 */
import * as THREE from 'three';
import { mulberry32, leafCluster, palmFrond } from './textures.js';

function leafMaterial(variant) {
    const tex = leafCluster(variant);
    const material = new THREE.MeshStandardMaterial({
        name: `foliage${variant}`,
        map: tex.map,
        alphaTest: 0.45,
        side: THREE.DoubleSide,
        roughness: 0.82,
        metalness: 0,
    });
    return material;
}

/** Accumulates foliage cards with custom outward normals. */
class FoliageBuilder {
    constructor() {
        this.positions = [];
        this.normals = [];
        this.uvs = [];
    }

    /** One card centred at p with size s, random orientation, normals from crown centre c. */
    card(p, s, c, rand, up = 0.35) {
        const q = new THREE.Quaternion().setFromEuler(new THREE.Euler(rand() * Math.PI, rand() * Math.PI * 2, rand() * Math.PI));
        const corners = [
            [-0.5, -0.5],
            [0.5, -0.5],
            [0.5, 0.5],
            [-0.5, -0.5],
            [0.5, 0.5],
            [-0.5, 0.5],
        ];
        const uvs = [
            [0, 0],
            [1, 0],
            [1, 1],
            [0, 0],
            [1, 1],
            [0, 1],
        ];
        const v = new THREE.Vector3();
        const n = new THREE.Vector3();
        corners.forEach(([x, y], i) => {
            v.set(x * s, y * s, 0).applyQuaternion(q).add(p);
            n.copy(v).sub(c).normalize();
            n.y += up;
            n.normalize();
            this.positions.push(v.x, v.y, v.z);
            this.normals.push(n.x, n.y, n.z);
            this.uvs.push(uvs[i][0], uvs[i][1]);
        });
    }

    /** Ellipsoidal crown made of cards biased toward the surface. */
    crown(center, radii, count, size, rand) {
        const c = new THREE.Vector3(...center);
        const p = new THREE.Vector3();
        for (let i = 0; i < count; i += 1) {
            const theta = rand() * Math.PI * 2;
            const phi = Math.acos(2 * rand() - 1);
            const r = 0.55 + 0.45 * Math.pow(rand(), 0.5);
            p.set(Math.sin(phi) * Math.cos(theta) * radii[0] * r, Math.cos(phi) * radii[1] * r, Math.sin(phi) * Math.sin(theta) * radii[2] * r).add(c);
            this.card(p, size * (0.8 + rand() * 0.5), c, rand);
        }
    }

    build(material) {
        if (!this.positions.length) return null;
        const geometry = new THREE.BufferGeometry();
        geometry.setAttribute('position', new THREE.Float32BufferAttribute(this.positions, 3));
        geometry.setAttribute('normal', new THREE.Float32BufferAttribute(this.normals, 3));
        geometry.setAttribute('uv', new THREE.Float32BufferAttribute(this.uvs, 2));
        geometry.computeBoundingSphere();
        const mesh = new THREE.Mesh(geometry, material);
        mesh.castShadow = true;
        mesh.receiveShadow = true;
        mesh.name = material.name;
        return mesh;
    }
}

/** Ribbon strip along a polyline (used for palm fronds). */
function ribbon(points, widths, side) {
    const pos = [];
    const nor = [];
    const uv = [];
    for (let i = 0; i < points.length - 1; i += 1) {
        const a = points[i];
        const b = points[i + 1];
        const wa = widths[i];
        const wb = widths[i + 1];
        const pa0 = a.clone().addScaledVector(side, -wa);
        const pa1 = a.clone().addScaledVector(side, wa);
        const pb0 = b.clone().addScaledVector(side, -wb);
        const pb1 = b.clone().addScaledVector(side, wb);
        const tangent = b.clone().sub(a).normalize();
        const n = new THREE.Vector3().crossVectors(side, tangent).normalize();
        if (n.y < 0) n.negate();
        const ua = i / (points.length - 1);
        const ub = (i + 1) / (points.length - 1);
        [
            [pa0, ua, 0],
            [pb0, ub, 0],
            [pb1, ub, 1],
            [pa0, ua, 0],
            [pb1, ub, 1],
            [pa1, ua, 1],
        ].forEach(([p, u, v]) => {
            pos.push(p.x, p.y, p.z);
            nor.push(n.x, n.y * 1.4, n.z);
            uv.push(u, v);
        });
    }
    return { pos, nor, uv };
}

/**
 * Vegetation set. Use addTree / addPalm / addShrub / addHedge, then build(parent).
 * Trunks and branches go into the provided Batch with the bark materials.
 */
export class Vegetation {
    constructor(batch, { bark, palmTrunk }, { seed = 7, density = 1 } = {}) {
        this.batch = batch;
        this.bark = bark;
        this.palmTrunk = palmTrunk;
        this.rand = mulberry32(seed);
        this.density = density;
        this.foliage = [new FoliageBuilder(), new FoliageBuilder(), new FoliageBuilder()];
        this.fronds = { pos: [], nor: [], uv: [] };
    }

    /** Broadleaf shade tree (neem / rain-tree character). */
    addTree(x, z, { height = 8, spread = 3.2, variant = 0, y = 0 } = {}) {
        const rand = this.rand;
        const lean = (rand() - 0.5) * 0.5;
        const trunkTop = [x + lean, y + height * 0.42, z + (rand() - 0.5) * 0.4];
        const r0 = 0.12 + height * 0.022;
        this.batch.tube([x, y - 0.1, z], trunkTop, r0, this.bark, { rEnd: r0 * 0.7, segments: 10 });
        // flare at base
        this.batch.cyl(r0 * 0.75, r0 * 1.5, 0.45, this.bark, x, y - 0.05, z, { segments: 10 });
        const center = [trunkTop[0], y + height * 0.66, trunkTop[2]];
        const lobes = 4 + Math.floor(rand() * 2);
        const builder = this.foliage[variant % 3];
        for (let i = 0; i < lobes; i += 1) {
            const a = (i / lobes) * Math.PI * 2 + rand() * 0.6;
            const d = spread * (0.42 + rand() * 0.2);
            const lobe = [center[0] + Math.cos(a) * d, center[1] + (rand() - 0.3) * height * 0.12, center[2] + Math.sin(a) * d];
            // branch into each lobe
            this.batch.tube(trunkTop, [lobe[0], lobe[1] - spread * 0.25, lobe[2]], r0 * 0.45, this.bark, { rEnd: r0 * 0.18, segments: 7 });
            const lr = spread * (0.55 + rand() * 0.18);
            builder.crown(lobe, [lr, lr * 0.62, lr], Math.round(70 * this.density), 1.15, rand);
        }
        builder.crown([center[0], center[1] + height * 0.08, center[2]], [spread * 0.7, spread * 0.5, spread * 0.7], Math.round(90 * this.density), 1.2, rand);
    }

    /** Royal palm with ringed trunk, crownshaft and arching fronds. */
    addPalm(x, z, { height = 10, y = 0 } = {}) {
        const rand = this.rand;
        const bend = new THREE.Vector3((rand() - 0.5) * 0.6, 0, (rand() - 0.5) * 0.6);
        const segs = 5;
        let prev = new THREE.Vector3(x, y - 0.1, z);
        for (let i = 1; i <= segs; i += 1) {
            const t = i / segs;
            const p = new THREE.Vector3(x + bend.x * t * t, y + height * 0.86 * t, z + bend.z * t * t);
            const r = 0.24 - 0.06 * t + (i === 2 ? 0.02 : 0);
            this.batch.tube(prev.toArray(), p.toArray(), r + 0.01, this.palmTrunk, { rEnd: r, segments: 12 });
            prev = p;
        }
        const top = prev.clone();
        // smooth green crownshaft
        this.batch.cyl(0.17, 0.2, height * 0.12, this.crownMaterial || this.palmTrunk, top.x, top.y - 0.05, top.z, { segments: 12 });
        const crown = top.clone();
        crown.y += height * 0.12;
        const count = 14;
        for (let i = 0; i < count; i += 1) {
            const a = (i / count) * Math.PI * 2 + rand() * 0.3;
            const dir = new THREE.Vector3(Math.cos(a), 0, Math.sin(a));
            const side = new THREE.Vector3(-dir.z, 0, dir.x);
            const len = 3.2 + rand() * 0.8;
            const lift = 0.9 + rand() * 0.9 - (i % 3 === 0 ? 1.2 : 0);
            const pts = [];
            const widths = [];
            const steps = 7;
            for (let s = 0; s <= steps; s += 1) {
                const t = s / steps;
                pts.push(crown.clone().addScaledVector(dir, len * t).add(new THREE.Vector3(0, lift * Math.sin(t * Math.PI * 0.55) - t * t * 2.0, 0)));
                widths.push(0.08 + 0.42 * Math.sin(Math.PI * Math.min(1, t * 1.1)));
            }
            const strip = ribbon(pts, widths, side);
            this.fronds.pos.push(...strip.pos);
            this.fronds.nor.push(...strip.nor);
            this.fronds.uv.push(...strip.uv);
        }
    }

    /** Rounded flowering shrub / clipped bush. */
    addShrub(x, z, { radius = 0.7, height = 0.9, variant = 1, y = 0 } = {}) {
        const builder = this.foliage[variant % 3];
        builder.crown([x, y + height * 0.55, z], [radius, height * 0.55, radius], Math.round(34 * this.density * (radius / 0.7) ** 1.4), 0.55, this.rand);
    }

    /** Clipped hedge row from (x0,z0) to (x1,z1). */
    addHedge(x0, z0, x1, z1, { height = 1.0, width = 0.8, y = 0, variant = 1 } = {}) {
        const len = Math.hypot(x1 - x0, z1 - z0);
        const n = Math.max(2, Math.round(len / 0.7));
        for (let i = 0; i <= n; i += 1) {
            const t = i / n;
            this.addShrub(x0 + (x1 - x0) * t, z0 + (z1 - z0) * t, { radius: width * 0.62, height, variant, y });
        }
    }

    build(parent) {
        const meshes = [];
        this.foliage.forEach((builder, i) => {
            const mesh = builder.build(leafMaterial(i));
            if (mesh) {
                parent.add(mesh);
                meshes.push(mesh);
            }
        });
        if (this.fronds.pos.length) {
            const geometry = new THREE.BufferGeometry();
            geometry.setAttribute('position', new THREE.Float32BufferAttribute(this.fronds.pos, 3));
            const nor = new THREE.Float32BufferAttribute(this.fronds.nor, 3);
            geometry.setAttribute('normal', nor);
            geometry.normalizeNormals();
            geometry.setAttribute('uv', new THREE.Float32BufferAttribute(this.fronds.uv, 2));
            geometry.computeBoundingSphere();
            const material = new THREE.MeshStandardMaterial({
                name: 'palmFronds',
                map: palmFrond().map,
                alphaTest: 0.4,
                side: THREE.DoubleSide,
                roughness: 0.75,
            });
            const mesh = new THREE.Mesh(geometry, material);
            mesh.castShadow = true;
            mesh.receiveShadow = true;
            parent.add(mesh);
            meshes.push(mesh);
        }
        return meshes;
    }
}
