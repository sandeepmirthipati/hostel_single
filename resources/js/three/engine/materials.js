/**
 * SHMS 3D engine — physically based material library
 * ------------------------------------------------------------------
 * Natural architectural materials (render, stone, timber, glass, metal).
 * These are physical surface materials inside the 3D environment, not UI
 * colours. Champagne-gold metal is used only for signage / accent trims.
 */
import * as THREE from 'three';
import * as T from './textures.js';

function std(name, params, tile = 1, extra = {}) {
    const material = new THREE.MeshStandardMaterial({ roughness: 0.8, metalness: 0, ...params });
    material.name = name;
    material.userData.tile = tile;
    Object.assign(material.userData, extra);
    return material;
}

/**
 * Architectural materials for the building shell. Call once per floor when
 * floors must fade independently (materials are cheap; textures are shared).
 */
export function architecturalMaterials() {
    const plaster = T.plaster();
    const concrete = T.concrete();
    const travertine = T.travertine();
    const granite = T.granite();
    const slats = T.woodSlats();
    const timber = T.timber();
    const atlas = T.interiorAtlas();

    const glazing = new THREE.MeshPhysicalMaterial({
        name: 'glazing',
        color: 0x8d8d8a,
        map: atlas.map,
        emissive: new THREE.Color(0xffd6a0),
        emissiveMap: atlas.emissive,
        emissiveIntensity: 0.12,
        roughness: 0.06,
        metalness: 0.0,
        clearcoat: 1,
        clearcoatRoughness: 0.04,
        ior: 1.52,
        specularIntensity: 1,
        envMapIntensity: 1.7,
    });
    glazing.userData.atlas = atlas;
    glazing.userData.castShadow = false;

    const balustradeGlass = new THREE.MeshPhysicalMaterial({
        name: 'balustradeGlass',
        color: 0xdfe5e1,
        roughness: 0.05,
        metalness: 0,
        transparent: true,
        opacity: 0.32,
        envMapIntensity: 1.6,
        side: THREE.DoubleSide,
        depthWrite: false,
    });
    balustradeGlass.userData.castShadow = false;
    balustradeGlass.userData.receiveShadow = false;

    return {
        plaster: std('plaster', { map: plaster.map, bumpMap: plaster.bump, bumpScale: 0.6, roughness: 0.93 }, 2.5),
        plasterWarm: std('plasterWarm', { map: plaster.map, bumpMap: plaster.bump, bumpScale: 0.6, roughness: 0.93, color: 0xf1e6d2 }, 2.5),
        concrete: std('concrete', { map: concrete.map, bumpMap: concrete.bump, bumpScale: 0.8, roughness: 0.86 }, 2),
        travertine: std('travertine', { map: travertine.map, bumpMap: travertine.bump, bumpScale: 0.9, roughness: 0.52 }, 2.4),
        granite: std('granite', { map: granite.map, bumpMap: granite.bump, bumpScale: 0.4, roughness: 0.32, metalness: 0.05 }, 1.2),
        slats: std('woodSlats', { map: slats.map, bumpMap: slats.bump, bumpScale: 1.4, roughness: 0.62 }, 1.0),
        timber: std('timber', { map: timber.map, bumpMap: timber.bump, bumpScale: 0.8, roughness: 0.58 }, 1.6),
        frame: std('aluminiumFrame', { color: 0x2c2f34, roughness: 0.36, metalness: 0.75 }, 1),
        steel: std('stainless', { color: 0xcfd1d2, roughness: 0.22, metalness: 1 }, 1),
        darkMetal: std('graphiteMetal', { color: 0x2a2d31, roughness: 0.42, metalness: 0.55 }, 1),
        gold: std('champagneMetal', { color: 0xb99a68, roughness: 0.28, metalness: 1 }, 1),
        interior: std('interiorMass', { color: 0x3a3732, roughness: 0.95 }, 1, { castShadow: true }),
        glazing,
        balustradeGlass,
    };
}

/** Landscape / site materials. */
export function siteMaterials() {
    const grass = T.grass();
    const pavers = T.pavers();
    const asphalt = T.asphalt();
    const concrete = T.concrete();
    const granite = T.granite();
    const timber = T.timber();
    const plaster = T.plaster();
    const barkTex = T.bark();
    const palmTex = T.palmTrunk();
    const rail = T.railing();

    const railMat = std('railing', { map: rail.map, transparent: false, alphaTest: 0.5, side: THREE.DoubleSide, roughness: 0.45, metalness: 0.5 }, 2);

    return {
        grass: std('lawn', { map: grass.map, bumpMap: grass.bump, bumpScale: 1.2, roughness: 0.97 }, 5),
        grassFar: std('lawnFar', { map: grass.map, roughness: 1, color: 0xd8dccb }, 9),
        pavers: std('pavers', { map: pavers.map, bumpMap: pavers.bump, bumpScale: 0.9, roughness: 0.72 }, 2.4),
        asphalt: std('asphalt', { map: asphalt.map, bumpMap: asphalt.bump, bumpScale: 0.8, roughness: 0.9 }, 4),
        concrete: std('siteConcrete', { map: concrete.map, bumpMap: concrete.bump, bumpScale: 0.8, roughness: 0.86 }, 2),
        granite: std('siteGranite', { map: granite.map, bumpMap: granite.bump, bumpScale: 0.4, roughness: 0.34 }, 1.2),
        timber: std('siteTimber', { map: timber.map, bumpMap: timber.bump, bumpScale: 0.8, roughness: 0.6 }, 1.6),
        plaster: std('sitePlaster', { map: plaster.map, bumpMap: plaster.bump, bumpScale: 0.6, roughness: 0.93 }, 2.5),
        soil: std('soil', { color: 0x4a3d30, roughness: 1 }, 1),
        bark: std('bark', { map: barkTex.map, bumpMap: barkTex.bump, bumpScale: 1.5, roughness: 0.95 }, 1.2),
        palmTrunk: std('palmTrunk', { map: palmTex.map, bumpMap: palmTex.bump, bumpScale: 1.2, roughness: 0.9 }, 1.5),
        darkMetal: std('siteMetal', { color: 0x2a2d31, roughness: 0.42, metalness: 0.6 }, 1),
        steel: std('siteSteel', { color: 0xcfd1d2, roughness: 0.25, metalness: 1 }, 1),
        lamp: new THREE.MeshStandardMaterial({
            name: 'lampGlow',
            color: 0xf5ead6,
            emissive: new THREE.Color(0xffdcaa),
            emissiveIntensity: 0.2,
            roughness: 0.4,
        }),
        rail: railMat,
    };
}

/** Clone every material in a set (used to give each floor independent opacity). */
export function cloneSet(set) {
    const out = {};
    Object.entries(set).forEach(([key, material]) => {
        const clone = material.clone();
        clone.userData = { ...material.userData };
        out[key] = clone;
    });
    return out;
}
