"""
SHMS Architectural glTF 2.0 / Binary GLB Authoring Toolkit
==========================================================
Generates standard-compliant binary .glb assets with:
  - Embedded PNG PBR textures (baseColor, tangent-space normal, metallicRoughness + AO, emissive, alpha cutout)
  - Chamfered architectural solids, extruded 2D profiles, barrel vaults, revolved lathe solids,
    swept 3D multi-segment tubes, stair flights, louvered screens, window/door assemblies,
    and organic botanical trees & palms with spherical canopy normals.
  - Hierarchical named glTF scene nodes (e.g. Site_Landscape, Floor_0..Floor_3, Roof_Terrace, Anchors)
    so Three.js GLTFLoader can inspect, highlight, and cutaway individual architectural levels.

Note: Blender is not installed on this workstation; this offline Python + NumPy geometry and PBR
texture compiler produces genuine static .glb files loaded via Three.js GLTFLoader.
"""
from __future__ import annotations

import json
import math
import struct
import zlib
from pathlib import Path
from typing import Callable, Iterable

import numpy as np


# ---------------------------------------------------------------------------
# Minimal fast PNG encoder (RGB / RGBA uint8 -> PNG bytes)
# ---------------------------------------------------------------------------
def encode_png(arr: np.ndarray) -> bytes:
    """Encode an (H, W, 3) or (H, W, 4) uint8 numpy array as a compact PNG (Sub filter)."""
    arr = np.asarray(arr, dtype=np.uint8)
    h, w, c = arr.shape
    color_type = 2 if c == 3 else 6
    flat = arr.reshape(h, w * c).astype(np.int16)
    sub = flat.copy()
    sub[:, c:] = (flat[:, c:] - flat[:, :-c]) & 0xFF
    raw = np.concatenate([np.ones((h, 1), dtype=np.uint8), sub.astype(np.uint8)], axis=1).tobytes()

    def chunk(tag: bytes, data: bytes) -> bytes:
        crc = zlib.crc32(tag + data) & 0xFFFFFFFF
        return struct.pack(">I", len(data)) + tag + data + struct.pack(">I", crc)

    ihdr = struct.pack(">IIBBBBB", w, h, 8, color_type, 0, 0, 0)
    idat = zlib.compress(raw, level=9)
    return b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", ihdr) + chunk(b"IDAT", idat) + chunk(b"IEND", b"")


# ---------------------------------------------------------------------------
# Vectorized tileable noise & PBR map synthesis
# ---------------------------------------------------------------------------
def tileable_fbm(size: int, seed: int = 1, base_freq: int = 4, octaves: int = 4) -> np.ndarray:
    """Fast vectorized tileable fractal value noise in [0, 1], shape (size, size)."""
    rng = np.random.default_rng(seed)
    acc = np.zeros((size, size), dtype=np.float32)
    amp = 0.5
    norm = 0.0
    freq = base_freq
    ys = np.arange(size, dtype=np.float32) / size
    xs = np.arange(size, dtype=np.float32) / size
    gx, gy = np.meshgrid(xs, ys)

    for _ in range(octaves):
        grid = rng.random((freq, freq), dtype=np.float32)
        fx = gx * freq
        fy = gy * freq
        x0 = np.floor(fx).astype(np.int32) % freq
        y0 = np.floor(fy).astype(np.int32) % freq
        x1 = (x0 + 1) % freq
        y1 = (y0 + 1) % freq
        tx = fx - np.floor(fx)
        ty = fy - np.floor(fy)
        u = tx * tx * (3.0 - 2.0 * tx)
        v = ty * ty * (3.0 - 2.0 * ty)
        c00 = grid[y0, x0]
        c10 = grid[y0, x1]
        c01 = grid[y1, x0]
        c11 = grid[y1, x1]
        val = (1 - u) * (1 - v) * c00 + u * (1 - v) * c10 + (1 - u) * v * c01 + u * v * c11
        acc += amp * val
        norm += amp
        amp *= 0.5
        freq = min(size, freq * 2)
    return acc / max(norm, 1e-6)


def height_to_normal(height: np.ndarray, strength: float = 2.2) -> np.ndarray:
    """Convert tileable heightmap [0, 1] -> tangent-space normal map uint8 (H, W, 3)."""
    h = np.asarray(height, dtype=np.float32)
    dx = (np.roll(h, -1, axis=1) - np.roll(h, 1, axis=1)) * 0.5 * strength
    dy = (np.roll(h, -1, axis=0) - np.roll(h, 1, axis=0)) * 0.5 * strength
    nx = -dx
    ny = -dy
    nz = np.ones_like(h)
    inv = 1.0 / np.sqrt(nx * nx + ny * ny + nz * nz)
    rgb = np.stack([(nx * inv * 0.5 + 0.5), (ny * inv * 0.5 + 0.5), (nz * inv * 0.5 + 0.5)], axis=-1)
    return np.clip(rgb * 255.0, 0, 255).astype(np.uint8)


def orm_map(ao: np.ndarray, roughness: np.ndarray, metallic: np.ndarray) -> np.ndarray:
    """Pack glTF ORM texture: R = Ambient Occlusion, G = Roughness, B = Metallic."""
    rgb = np.stack([ao, roughness, metallic], axis=-1)
    return np.clip(rgb * 255.0, 0, 255).astype(np.uint8)


# ---------------------------------------------------------------------------
# Procedural Architectural PBR Texture Generators
# ---------------------------------------------------------------------------
def make_travertine_pbr(size: int = 512) -> dict[str, bytes]:
    n1 = tileable_fbm(size, seed=17, base_freq=4, octaves=4)
    vein = tileable_fbm(size, seed=31, base_freq=8, octaves=4)
    ys, xs = np.mgrid[0:size, 0:size].astype(np.float32) / size
    # Staggered ashlar travertine blocks (4 rows x 2 cols per 2.4m tile)
    rows, cols = 4, 2
    row_idx = np.floor(ys * rows).astype(np.int32)
    uu = (xs + (row_idx % 2) * (0.5 / cols)) % 1.0
    col_idx = np.floor(uu * cols).astype(np.int32)
    fu = (uu * cols) % 1.0
    fv = (ys * rows) % 1.0
    joint = (fu < 0.010) | (fu > 0.990) | (fv < 0.016) | (fv > 0.984)

    rng = np.random.default_rng(42)
    tones = rng.uniform(-11.0, 11.0, size=(rows, cols)).astype(np.float32)
    block_tone = tones[row_idx % rows, col_idx % cols]
    bands = np.sin((ys * 26.0 + n1 * 3.4) * math.pi * 2.0) * 0.5 + 0.5
    pits = (vein < 0.16).astype(np.float32) * -14.0
    delta = block_tone + (bands - 0.5) * 16.0 + (n1 - 0.5) * 12.0 + pits

    r = np.where(joint, 142.0, 221.0 + delta)
    g = np.where(joint, 132.0, 208.0 + delta * 0.95)
    b = np.where(joint, 117.0, 186.0 + delta * 0.88)
    albedo = np.clip(np.stack([r, g, b], axis=-1), 0, 255).astype(np.uint8)

    h = np.where(joint, 0.12, 0.72 + (bands - 0.5) * 0.12 + pits * 0.012)
    ao = np.where(joint, 0.58, 0.96 + pits * 0.008)
    rough = np.where(joint, 0.90, 0.48 + (1.0 - bands) * 0.14)
    metal = np.zeros_like(h)
    return {
        "albedo": encode_png(albedo),
        "normal": encode_png(height_to_normal(h, 3.2)),
        "orm": encode_png(orm_map(ao, rough, metal)),
    }


def make_stucco_pbr(size: int = 512, base_rgb=(241, 236, 226)) -> dict[str, bytes]:
    macro = tileable_fbm(size, seed=11, base_freq=4, octaves=3)
    micro = tileable_fbm(size, seed=29, base_freq=32, octaves=3)
    delta = (macro - 0.5) * 11.0 + (micro - 0.5) * 10.0
    rgb = np.stack([base_rgb[0] + delta, base_rgb[1] + delta * 0.97, base_rgb[2] + delta * 0.92], axis=-1)
    albedo = np.clip(rgb, 0, 255).astype(np.uint8)
    h = 0.5 + (micro - 0.5) * 0.5 + (macro - 0.5) * 0.2
    ao = 0.92 + (micro - 0.5) * 0.10
    rough = 0.84 + (micro - 0.5) * 0.08
    return {
        "albedo": encode_png(albedo),
        "normal": encode_png(height_to_normal(h, 1.9)),
        "orm": encode_png(orm_map(ao, rough, np.zeros_like(h))),
    }


def make_concrete_pbr(size: int = 512, base_rgb=(196, 192, 184)) -> dict[str, bytes]:
    blot = tileable_fbm(size, seed=53, base_freq=4, octaves=4)
    fine = tileable_fbm(size, seed=61, base_freq=32, octaves=2)
    ys, xs = np.mgrid[0:size, 0:size].astype(np.float32) / size
    # Board-form horizontal shutter seams + tie holes
    seam = ((ys * 6.0) % 1.0 < 0.016)
    delta = (blot - 0.5) * 22.0 + (fine - 0.5) * 11.0 + np.where(seam, -18.0, 0.0)
    rgb = np.stack([base_rgb[0] + delta, base_rgb[1] + delta, base_rgb[2] + delta * 0.96], axis=-1)
    albedo = np.clip(rgb, 0, 255).astype(np.uint8)
    h = np.where(seam, 0.2, 0.62 + (fine - 0.5) * 0.35)
    ao = np.where(seam, 0.68, 0.94 + (blot - 0.5) * 0.08)
    rough = 0.78 + (blot - 0.5) * 0.12
    return {
        "albedo": encode_png(albedo),
        "normal": encode_png(height_to_normal(h, 2.4)),
        "orm": encode_png(orm_map(ao, rough, np.zeros_like(h))),
    }


def make_granite_pbr(size: int = 512) -> dict[str, bytes]:
    crystal = tileable_fbm(size, seed=71, base_freq=64, octaves=2)
    macro = tileable_fbm(size, seed=73, base_freq=8, octaves=3)
    ys, xs = np.mgrid[0:size, 0:size].astype(np.float32) / size
    joint = ((xs * 3.0) % 1.0 < 0.012) | ((ys * 3.0) % 1.0 < 0.012)
    speck = np.where(crystal > 0.78, 22.0, np.where(crystal < 0.18, -12.0, 0.0))
    delta = (macro - 0.5) * 10.0 + speck
    r = np.where(joint, 34.0, 56.0 + delta)
    g = np.where(joint, 35.0, 58.0 + delta)
    b = np.where(joint, 37.0, 61.0 + delta)
    albedo = np.clip(np.stack([r, g, b], axis=-1), 0, 255).astype(np.uint8)
    h = np.where(joint, 0.15, 0.68 + (crystal - 0.5) * 0.18)
    ao = np.where(joint, 0.60, 0.96)
    rough = np.where(joint, 0.85, 0.32 + (crystal - 0.5) * 0.12)
    return {
        "albedo": encode_png(albedo),
        "normal": encode_png(height_to_normal(h, 2.0)),
        "orm": encode_png(orm_map(ao, rough, np.full_like(h, 0.06))),
    }


def make_teak_pbr(size: int = 512, planks: int = 8) -> dict[str, bytes]:
    n1 = tileable_fbm(size, seed=83, base_freq=4, octaves=3)
    fine = tileable_fbm(size, seed=89, base_freq=64, octaves=2)
    ys, xs = np.mgrid[0:size, 0:size].astype(np.float32) / size
    p_idx = np.floor(ys * planks).astype(np.int32)
    fv = (ys * planks) % 1.0
    groove = (fv < 0.032) | (fv > 0.975)
    rng = np.random.default_rng(91)
    plank_tone = rng.uniform(-14.0, 14.0, size=(planks,)).astype(np.float32)[p_idx % planks]
    grain = np.sin((ys * planks * 11.0 + n1 * 4.5 + xs * 1.0) * math.pi * 2.0) * 0.5 + 0.5
    delta = plank_tone + (grain - 0.5) * 20.0 + (fine - 0.5) * 8.0
    r = np.where(groove, 58.0, 162.0 + delta)
    g = np.where(groove, 38.0, 111.0 + delta * 0.78)
    b = np.where(groove, 24.0, 69.0 + delta * 0.55)
    albedo = np.clip(np.stack([r, g, b], axis=-1), 0, 255).astype(np.uint8)
    h = np.where(groove, 0.10, 0.75 + (grain - 0.5) * 0.14)
    ao = np.where(groove, 0.50, 0.96)
    rough = np.where(groove, 0.88, 0.44 + (1.0 - grain) * 0.14)
    return {
        "albedo": encode_png(albedo),
        "normal": encode_png(height_to_normal(h, 2.8)),
        "orm": encode_png(orm_map(ao, rough, np.zeros_like(h))),
    }


def make_pavers_pbr(size: int = 512, grid: int = 4, warm: bool = True) -> dict[str, bytes]:
    blot = tileable_fbm(size, seed=97, base_freq=8, octaves=3)
    fine = tileable_fbm(size, seed=101, base_freq=64, octaves=2)
    ys, xs = np.mgrid[0:size, 0:size].astype(np.float32) / size
    cx = np.floor(xs * grid).astype(np.int32)
    cy = np.floor(ys * grid).astype(np.int32)
    fu = (xs * grid) % 1.0
    fv = (ys * grid) % 1.0
    joint = (fu < 0.022) | (fu > 0.978) | (fv < 0.022) | (fv > 0.978)
    rng = np.random.default_rng(105)
    tones = rng.uniform(-11.0, 11.0, size=(grid, grid)).astype(np.float32)[cy % grid, cx % grid]
    delta = tones + (blot - 0.5) * 14.0 + (fine - 0.5) * 9.0
    base = (210.0, 199.0, 181.0) if warm else (168.0, 165.0, 159.0)
    r = np.where(joint, 116.0, base[0] + delta)
    g = np.where(joint, 111.0, base[1] + delta * 0.96)
    b = np.where(joint, 102.0, base[2] + delta * 0.90)
    albedo = np.clip(np.stack([r, g, b], axis=-1), 0, 255).astype(np.uint8)
    h = np.where(joint, 0.12, 0.72 + (fine - 0.5) * 0.22)
    ao = np.where(joint, 0.55, 0.95)
    rough = np.where(joint, 0.92, 0.66 + (blot - 0.5) * 0.10)
    return {
        "albedo": encode_png(albedo),
        "normal": encode_png(height_to_normal(h, 3.0)),
        "orm": encode_png(orm_map(ao, rough, np.zeros_like(h))),
    }


def make_lawn_pbr(size: int = 512) -> dict[str, bytes]:
    macro = tileable_fbm(size, seed=113, base_freq=4, octaves=4)
    blades = tileable_fbm(size, seed=127, base_freq=64, octaves=2)
    ys, xs = np.mgrid[0:size, 0:size].astype(np.float32) / size
    mow = np.sin(xs * math.pi * 8.0) * 4.5
    delta = (macro - 0.5) * 26.0 + (blades - 0.5) * 24.0 + mow
    r = 78.0 + delta * 0.55
    g = 107.0 + delta * 0.92
    b = 54.0 + delta * 0.42
    albedo = np.clip(np.stack([r, g, b], axis=-1), 0, 255).astype(np.uint8)
    h = 0.5 + (blades - 0.5) * 0.7
    ao = 0.84 + (blades - 0.5) * 0.22
    rough = np.full_like(h, 0.93)
    return {
        "albedo": encode_png(albedo),
        "normal": encode_png(height_to_normal(h, 2.6)),
        "orm": encode_png(orm_map(ao, rough, np.zeros_like(h))),
    }


def make_asphalt_pbr(size: int = 512) -> dict[str, bytes]:
    agg = tileable_fbm(size, seed=131, base_freq=64, octaves=2)
    blot = tileable_fbm(size, seed=137, base_freq=8, octaves=3)
    delta = (agg - 0.5) * 22.0 + (blot - 0.5) * 12.0 + np.where(agg > 0.84, 16.0, 0.0)
    rgb = np.stack([58.0 + delta, 59.0 + delta, 61.0 + delta], axis=-1)
    albedo = np.clip(rgb, 0, 255).astype(np.uint8)
    h = 0.5 + (agg - 0.5) * 0.6
    return {
        "albedo": encode_png(albedo),
        "normal": encode_png(height_to_normal(h, 2.2)),
        "orm": encode_png(orm_map(0.9 + (agg - 0.5) * 0.14, np.full_like(h, 0.86), np.zeros_like(h))),
    }


def make_bark_pbr(size: int = 256) -> dict[str, bytes]:
    n1 = tileable_fbm(size, seed=149, base_freq=8, octaves=3)
    ys, xs = np.mgrid[0:size, 0:size].astype(np.float32) / size
    fiss = np.abs(np.sin((xs * 14.0 + n1 * 2.4) * math.pi))
    delta = (fiss - 0.5) * 38.0 + (n1 - 0.5) * 18.0
    rgb = np.stack([96.0 + delta, 81.0 + delta * 0.9, 66.0 + delta * 0.78], axis=-1)
    albedo = np.clip(rgb, 0, 255).astype(np.uint8)
    return {
        "albedo": encode_png(albedo),
        "normal": encode_png(height_to_normal(fiss, 3.4)),
        "orm": encode_png(orm_map(0.68 + fiss * 0.3, np.full_like(fiss, 0.92), np.zeros_like(fiss))),
    }


def make_solar_pbr(size: int = 256) -> dict[str, bytes]:
    ys, xs = np.mgrid[0:size, 0:size].astype(np.float32) / size
    cols, rows = 6, 10
    fu = (xs * cols) % 1.0
    fv = (ys * rows) % 1.0
    grid = (fu < 0.05) | (fu > 0.95) | (fv < 0.04) | (fv > 0.96)
    bus = (np.abs(fu - 0.33) < 0.012) | (np.abs(fu - 0.67) < 0.012)
    r = np.where(grid, 185.0, np.where(bus, 145.0, 22.0))
    g = np.where(grid, 190.0, np.where(bus, 152.0, 27.0))
    b = np.where(grid, 196.0, np.where(bus, 160.0, 38.0))
    albedo = np.clip(np.stack([r, g, b], axis=-1), 0, 255).astype(np.uint8)
    rough = np.where(grid, 0.42, 0.12)
    metal = np.where(grid | bus, 0.8, 0.15)
    return {
        "albedo": encode_png(albedo),
        "orm": encode_png(orm_map(np.ones_like(rough), rough, metal)),
    }


def make_window_interior_pbr(cell: int = 192) -> dict[str, bytes]:
    """
    4x2 architectural interior room atlas behind glazing:
    One-point room perspective (ceiling, back wall, timber floor, curtains,
    bookshelves/wardrobes/desks/beds, and warm ceiling luminaire glow).
    """
    cols, rows = 4, 2
    W, H = cell * cols, cell * rows
    albedo = np.zeros((H, W, 3), dtype=np.float32)
    emissive = np.zeros((H, W, 3), dtype=np.float32)
    rng = np.random.default_rng(211)

    wall_tints = [
        (228, 218, 201), (235, 227, 214), (218, 208, 191), (231, 221, 206),
        (214, 203, 186), (226, 215, 198), (221, 213, 199), (229, 219, 202),
    ]
    curtain_tints = [
        (206, 192, 168), (179, 162, 136), (198, 188, 171), (168, 155, 135),
        (214, 202, 181), (189, 173, 148), (184, 175, 161), (202, 189, 165),
    ]
    lit_cells = {0, 1, 2, 4, 5}

    yy, xx = np.mgrid[0:cell, 0:cell].astype(np.float32) / cell
    for idx in range(cols * rows):
        ox = (idx % cols) * cell
        oy = (idx // cols) * cell
        wt = np.array(wall_tints[idx], dtype=np.float32)
        ct = np.array(curtain_tints[idx], dtype=np.float32)
        is_lit = idx in lit_cells

        # Room perspective planes
        in_x = (xx > 0.18) & (xx < 0.82)
        in_y = (yy > 0.16) & (yy < 0.78)
        back = in_x & in_y
        ceil = (yy <= 0.16) & (xx >= yy) & (xx <= 1.0 - yy)
        floor = (yy >= 0.78) & (xx >= (1.0 - yy)) & (xx <= yy)

        tile = np.zeros((cell, cell, 3), dtype=np.float32)
        tile[:] = wt * 0.74  # side walls
        tile[back] = wt * 0.96
        tile[ceil] = wt * 1.03
        tile[floor] = np.array([142.0, 106.0, 72.0])

        # Radial warm ceiling lamp falloff
        dist = np.sqrt((xx - 0.5) ** 2 + ((yy - 0.14) * 1.15) ** 2)
        glow_falloff = np.clip(1.0 - dist * 1.35, 0.0, 1.0) ** 1.8
        lamp_disk = ((xx - 0.5) ** 2 + (yy - 0.13) ** 2) < 0.0045

        # Furniture silhouettes (bookshelf, bed/headboard, study desk)
        kind = idx % 3
        if kind == 0:
            desk = (xx > 0.24) & (xx < 0.62) & (yy > 0.63) & (yy < 0.68)
            legs = ((np.abs(xx - 0.27) < 0.02) | (np.abs(xx - 0.59) < 0.02)) & (yy >= 0.68) & (yy < 0.84)
            shelf = (xx > 0.64) & (xx < 0.79) & (yy > 0.28) & (yy < 0.76)
            tile[desk | legs] = [96, 68, 45]
            tile[shelf] = [112, 84, 58]
        elif kind == 1:
            bed_base = (xx > 0.34) & (xx < 0.78) & (yy > 0.68) & (yy < 0.80)
            bedding = (xx > 0.35) & (xx < 0.77) & (yy > 0.62) & (yy <= 0.68)
            headboard = (xx > 0.68) & (xx < 0.79) & (yy > 0.50) & (yy <= 0.68)
            tile[bed_base | headboard] = [104, 74, 49]
            tile[bedding] = [236, 229, 214]
        else:
            wardrobe = (xx > 0.20) & (xx < 0.42) & (yy > 0.24) & (yy < 0.78)
            desk = (xx > 0.48) & (xx < 0.78) & (yy > 0.64) & (yy < 0.69)
            tile[wardrobe] = [128, 98, 68]
            tile[desk] = [94, 67, 44]

        # Draped side curtains with vertical pleats
        cw_l = 0.13 + float(rng.uniform(0.0, 0.08))
        cw_r = 0.13 + float(rng.uniform(0.0, 0.08))
        curt = (xx < cw_l) | (xx > (1.0 - cw_r))
        pleat = 0.88 + 0.16 * np.sin(xx * math.pi * 46.0)
        for c_i in range(3):
            tile[:, :, c_i] = np.where(curt, ct[c_i] * pleat, tile[:, :, c_i])

        # Apply subtle ambient shading + ceiling warm wash
        vignette = np.clip(1.05 - 0.45 * np.sqrt((xx - 0.5) ** 2 + (yy - 0.5) ** 2), 0.6, 1.05)
        tile = tile * vignette[:, :, None] + glow_falloff[:, :, None] * np.array([48.0, 36.0, 20.0])
        tile[lamp_disk] = [255.0, 246.0, 224.0]

        # Exterior sky reflection veil on glass so daylight glazing reads crisp & architectural
        sky_veil = (1.0 - yy) * 0.16
        tile = tile * 0.78 + sky_veil[:, :, None] * np.array([225.0, 228.0, 232.0])

        em = np.zeros_like(tile)
        if is_lit:
            em = tile * (0.42 + 0.68 * glow_falloff[:, :, None]) * np.array([1.0, 0.84, 0.60])
            em[lamp_disk] = [255.0, 232.0, 186.0]

        albedo[oy : oy + cell, ox : ox + cell] = tile
        emissive[oy : oy + cell, ox : ox + cell] = em

    rough = np.full((H, W), 0.08, dtype=np.float32)
    metal = np.full((H, W), 0.05, dtype=np.float32)
    return {
        "albedo": encode_png(np.clip(albedo, 0, 255).astype(np.uint8)),
        "emissive": encode_png(np.clip(emissive, 0, 255).astype(np.uint8)),
        "orm": encode_png(orm_map(np.ones_like(rough), rough, metal)),
        "cols": cols,
        "rows": rows,
    }


def make_foliage_card_png(size: int = 256, seed: int = 301, warm_shift: float = 0.0) -> bytes:
    """Alpha-tested botanical branchlet cluster with distinct elliptical leaves."""
    img = np.zeros((size, size, 4), dtype=np.float32)
    rng = np.random.default_rng(seed)
    yy, xx = np.mgrid[0:size, 0:size].astype(np.float32)

    palettes = np.array([
        [56 + warm_shift * 18, 86, 38],
        [72 + warm_shift * 20, 103, 46],
        [88 + warm_shift * 22, 118, 55],
        [106 + warm_shift * 20, 132, 64],
    ], dtype=np.float32)

    # Render ~190 individual angled elliptical leaves with midrib shading
    for _ in range(190):
        ang = rng.uniform(0, math.tau)
        rad = math.sqrt(rng.uniform(0, 1)) * size * 0.41
        cx = size * 0.5 + math.cos(ang) * rad
        cy = size * 0.5 + math.sin(ang) * rad * 0.94
        la = rng.uniform(0, math.tau)
        ca, sa = math.cos(la), math.sin(la)
        rl = size * rng.uniform(0.048, 0.082)
        rw = rl * rng.uniform(0.38, 0.52)

        x0 = max(0, int(cx - rl - 2))
        x1 = min(size, int(cx + rl + 3))
        y0 = max(0, int(cy - rl - 2))
        y1 = min(size, int(cy + rl + 3))
        if x1 <= x0 or y1 <= y0:
            continue

        dx = xx[y0:y1, x0:x1] - cx
        dy = yy[y0:y1, x0:x1] - cy
        u = (dx * ca + dy * sa) / rl
        v = (-dx * sa + dy * ca) / rw
        # Pointed leaf equation
        pinch = 1.0 - 0.25 * (u * u)
        mask = (u * u + (v / np.maximum(pinch, 0.2)) ** 2) <= 1.0
        if not np.any(mask):
            continue

        col = palettes[int(rng.integers(0, len(palettes)))]
        crown_shade = 0.78 + 0.28 * (1.0 - rad / (size * 0.44))
        vein = np.where(np.abs(v) < 0.12, 1.10, 1.0 - 0.10 * np.abs(v))
        patch = img[y0:y1, x0:x1]
        for ch in range(3):
            patch[:, :, ch] = np.where(mask, np.clip(col[ch] * crown_shade * vein, 0, 255), patch[:, :, ch])
        patch[:, :, 3] = np.where(mask, 255.0, patch[:, :, 3])

    return encode_png(img.astype(np.uint8))


def make_palm_frond_png(w: int = 512, h: int = 128) -> bytes:
    """Alpha-tested pinnate palm frond with central rachis and drooping leaflets."""
    img = np.zeros((h, w, 4), dtype=np.float32)
    yy, xx = np.mgrid[0:h, 0:w].astype(np.float32)
    mid = h * 0.5
    # Central rachis stem
    stem = np.abs(yy - mid) <= (2.2 - 1.3 * (xx / w))
    img[stem] = [110, 122, 66, 255]

    rng = np.random.default_rng(409)
    for x_start in range(10, w - 8, 7):
        t = x_start / w
        span = (h * 0.46) * math.sin(math.pi * min(1.0, t * 1.12)) + 3.0
        for side in (-1.0, 1.0):
            x0 = max(0, int(x_start - 2))
            x1 = min(w, int(x_start + span * 0.65 + 4))
            y0 = 0 if side < 0 else int(mid)
            y1 = int(mid + 1) if side < 0 else h
            lx = xx[y0:y1, x0:x1] - x_start
            ly = (yy[y0:y1, x0:x1] - mid) * side
            s = np.clip(ly / max(span, 1.0), 0.0, 1.0)
            curve_x = s * span * 0.48 + (s * s) * span * 0.14
            half_w = 1.85 * (1.0 - s * 0.82)
            mask = (ly >= 0) & (ly <= span) & (np.abs(lx - curve_x) <= half_w)
            g_col = float(rng.uniform(96.0, 128.0))
            patch = img[y0:y1, x0:x1]
            patch[:, :, 0] = np.where(mask, g_col * 0.62, patch[:, :, 0])
            patch[:, :, 1] = np.where(mask, g_col, patch[:, :, 1])
            patch[:, :, 2] = np.where(mask, g_col * 0.42, patch[:, :, 2])
            patch[:, :, 3] = np.where(mask, 255.0, patch[:, :, 3])

    return encode_png(img.astype(np.uint8))


# ---------------------------------------------------------------------------
# Geometry Accumulator & Parametric Architectural Solids
# ---------------------------------------------------------------------------
class MeshBucket:
    """Accumulates indexed triangle geometry for one material within one glTF node."""

    def __init__(self, tile: float = 1.0):
        self.tile = tile
        self.positions: list[np.ndarray] = []
        self.normals: list[np.ndarray] = []
        self.uvs: list[np.ndarray] = []
        self.indices: list[np.ndarray] = []
        self.vert_count = 0

    def empty(self) -> bool:
        return self.vert_count == 0

    def add_raw(
        self,
        pos: np.ndarray,
        nor: np.ndarray,
        idx: np.ndarray,
        uv: np.ndarray | None = None,
        uv_rect: tuple[float, float, float, float] | None = None,
    ) -> None:
        pos = np.asarray(pos, dtype=np.float32)
        nor = np.asarray(nor, dtype=np.float32)
        n_len = np.linalg.norm(nor, axis=1, keepdims=True)
        nor = nor / np.maximum(n_len, 1e-6)
        idx = np.asarray(idx, dtype=np.uint32) + self.vert_count

        if uv is None:
            uv = world_box_uv(pos, nor, self.tile)
        else:
            uv = np.asarray(uv, dtype=np.float32).copy()
            if uv_rect is not None:
                u0, v0, u1, v1 = uv_rect
                uv[:, 0] = u0 + uv[:, 0] * (u1 - u0)
                uv[:, 1] = v0 + uv[:, 1] * (v1 - v0)

        self.positions.append(pos)
        self.normals.append(nor)
        self.uvs.append(uv)
        self.indices.append(idx)
        self.vert_count += len(pos)

    def finalize(self) -> tuple[np.ndarray, np.ndarray, np.ndarray, np.ndarray]:
        pos = np.vstack(self.positions).astype(np.float32)
        nor = np.vstack(self.normals).astype(np.float32)
        uv = np.vstack(self.uvs).astype(np.float32)
        idx = np.concatenate(self.indices).astype(np.uint32)
        return pos, nor, uv, idx


def world_box_uv(pos: np.ndarray, nor: np.ndarray, tile: float) -> np.ndarray:
    """Tri-planar dominant-axis UV projection in real-world metres."""
    ax = np.abs(nor[:, 0])
    ay = np.abs(nor[:, 1])
    az = np.abs(nor[:, 2])
    uv = np.zeros((len(pos), 2), dtype=np.float32)

    top_mask = (ay >= ax) & (ay >= az)
    x_mask = (~top_mask) & (ax >= az)
    z_mask = (~top_mask) & (~x_mask)

    uv[top_mask, 0] = pos[top_mask, 0]
    uv[top_mask, 1] = -pos[top_mask, 2]

    uv[x_mask, 0] = np.where(nor[x_mask, 0] >= 0, -pos[x_mask, 2], pos[x_mask, 2])
    uv[x_mask, 1] = pos[x_mask, 1]

    uv[z_mask, 0] = np.where(nor[z_mask, 2] >= 0, pos[z_mask, 0], -pos[z_mask, 0])
    uv[z_mask, 1] = pos[z_mask, 1]
    return uv / max(tile, 1e-4)


def rot_matrix(rx: float = 0.0, ry: float = 0.0, rz: float = 0.0) -> np.ndarray:
    cx, sx = math.cos(rx), math.sin(rx)
    cy, sy = math.cos(ry), math.sin(ry)
    cz, sz = math.cos(rz), math.sin(rz)
    mx = np.array([[1, 0, 0], [0, cx, -sx], [0, sx, cx]], dtype=np.float32)
    my = np.array([[cy, 0, sy], [0, 1, 0], [-sy, 0, cy]], dtype=np.float32)
    mz = np.array([[cz, -sz, 0], [sz, cz, 0], [0, 0, 1]], dtype=np.float32)
    return mz @ my @ mx


def transform_mesh(
    pos: np.ndarray,
    nor: np.ndarray,
    translate=(0.0, 0.0, 0.0),
    rotate=(0.0, 0.0, 0.0),
    scale=(1.0, 1.0, 1.0),
) -> tuple[np.ndarray, np.ndarray]:
    s = np.asarray(scale, dtype=np.float32)
    p = pos * s
    n = nor / np.where(np.abs(s) < 1e-6, 1.0, s)
    if any(abs(a) > 1e-6 for a in rotate):
        R = rot_matrix(*rotate)
        p = p @ R.T
        n = n @ R.T
    p = p + np.asarray(translate, dtype=np.float32)
    return p, n


def add_quad_list(quads: list[tuple[np.ndarray, np.ndarray]]) -> tuple[np.ndarray, np.ndarray, np.ndarray]:
    """Convert list of (4x3 vertices CCW, normal 3) into pos, nor, idx arrays."""
    n_q = len(quads)
    pos = np.zeros((n_q * 4, 3), dtype=np.float32)
    nor = np.zeros((n_q * 4, 3), dtype=np.float32)
    idx = np.zeros((n_q * 6,), dtype=np.uint32)
    for i, (verts, n) in enumerate(quads):
        v0 = i * 4
        pos[v0 : v0 + 4] = verts
        nor[v0 : v0 + 4] = n
        idx[i * 6 : i * 6 + 6] = [v0, v0 + 1, v0 + 2, v0, v0 + 2, v0 + 3]
    return pos, nor, idx


def chamfer_box_arrays(w: float, h: float, d: float, c: float = 0.02) -> tuple[np.ndarray, np.ndarray, np.ndarray]:
    """
    Architectural bevelled solid centred at (0, h/2, 0) so y=0 is bottom!
    Includes 6 primary faces + 12 bevelled edge chamfers + 8 corner triangles
    so light catches crisp realistic architectural edges.
    """
    c = min(c, w * 0.28, h * 0.28, d * 0.28)
    if c <= 0.009:
        hx, hy, hz = w * 0.5, h * 0.5, d * 0.5
        quads = [
            (np.array([[-hx, -hy, hz], [hx, -hy, hz], [hx, hy, hz], [-hx, hy, hz]]), np.array([0, 0, 1])),
            (np.array([[hx, -hy, -hz], [-hx, -hy, -hz], [-hx, hy, -hz], [hx, hy, -hz]]), np.array([0, 0, -1])),
            (np.array([[hx, -hy, hz], [hx, -hy, -hz], [hx, hy, -hz], [hx, hy, hz]]), np.array([1, 0, 0])),
            (np.array([[-hx, -hy, -hz], [-hx, -hy, hz], [-hx, hy, hz], [-hx, hy, -hz]]), np.array([-1, 0, 0])),
            (np.array([[-hx, hy, hz], [hx, hy, hz], [hx, hy, -hz], [-hx, hy, -hz]]), np.array([0, 1, 0])),
            (np.array([[-hx, -hy, -hz], [hx, -hy, -hz], [hx, -hy, hz], [-hx, -hy, hz]]), np.array([0, -1, 0])),
        ]
        pos, nor, idx = add_quad_list(quads)
        pos[:, 1] += hy
        return pos, nor, idx

    hx, hy, hz = w * 0.5, h * 0.5, d * 0.5
    ix, iy, iz = hx - c, hy - c, hz - c
    s2 = 0.70710678

    quads = [
        # 6 main faces
        (np.array([[-ix, -iy, hz], [ix, -iy, hz], [ix, iy, hz], [-ix, iy, hz]]), np.array([0, 0, 1])),
        (np.array([[ix, -iy, -hz], [-ix, -iy, -hz], [-ix, iy, -hz], [ix, iy, -hz]]), np.array([0, 0, -1])),
        (np.array([[hx, -iy, iz], [hx, -iy, -iz], [hx, iy, -iz], [hx, iy, iz]]), np.array([1, 0, 0])),
        (np.array([[-hx, -iy, -iz], [-hx, -iy, iz], [-hx, iy, iz], [-hx, iy, -iz]]), np.array([-1, 0, 0])),
        (np.array([[-ix, hy, iz], [ix, hy, iz], [ix, hy, -iz], [-ix, hy, -iz]]), np.array([0, 1, 0])),
        (np.array([[-ix, -hy, -iz], [ix, -hy, -iz], [ix, -hy, iz], [-ix, -hy, iz]]), np.array([0, -1, 0])),
        # 4 vertical edge chamfers
        (np.array([[ix, -iy, hz], [hx, -iy, iz], [hx, iy, iz], [ix, iy, hz]]), np.array([s2, 0, s2])),
        (np.array([[hx, -iy, -iz], [ix, -iy, -hz], [ix, iy, -hz], [hx, iy, -iz]]), np.array([s2, 0, -s2])),
        (np.array([[-ix, -iy, -hz], [-hx, -iy, -iz], [-hx, iy, -iz], [-ix, iy, -hz]]), np.array([-s2, 0, -s2])),
        (np.array([[-hx, -iy, iz], [-ix, -iy, hz], [-ix, iy, hz], [-hx, iy, iz]]), np.array([-s2, 0, s2])),
        # 4 top horizontal chamfers
        (np.array([[-ix, iy, hz], [ix, iy, hz], [ix, hy, iz], [-ix, hy, iz]]), np.array([0, s2, s2])),
        (np.array([[ix, iy, -hz], [-ix, iy, -hz], [-ix, hy, -iz], [ix, hy, -iz]]), np.array([0, s2, -s2])),
        (np.array([[hx, iy, iz], [hx, iy, -iz], [ix, hy, -iz], [ix, hy, iz]]), np.array([s2, s2, 0])),
        (np.array([[-hx, iy, -iz], [-hx, iy, iz], [-ix, hy, iz], [-ix, hy, -iz]]), np.array([-s2, s2, 0])),
        # 4 bottom horizontal chamfers
        (np.array([[-ix, -hy, iz], [ix, -hy, iz], [ix, -iy, hz], [-ix, -iy, hz]]), np.array([0, -s2, s2])),
        (np.array([[ix, -hy, -iz], [-ix, -hy, -iz], [-ix, -iy, -hz], [ix, -iy, -hz]]), np.array([0, -s2, -s2])),
        (np.array([[ix, -hy, iz], [ix, -hy, -iz], [hx, -iy, -iz], [hx, -iy, iz]]), np.array([s2, -s2, 0])),
        (np.array([[-ix, -hy, -iz], [-ix, -hy, iz], [-hx, -iy, iz], [-hx, -iy, -iz]]), np.array([-s2, -s2, 0])),
    ]
    pos_q, nor_q, idx_q = add_quad_list(quads)

    # 8 corner triangles
    s3 = 0.57735027
    corners = []
    for sx in (-1.0, 1.0):
        for sy in (-1.0, 1.0):
            for sz in (-1.0, 1.0):
                p_x = np.array([sx * hx, sy * iy, sz * iz], dtype=np.float32)
                p_y = np.array([sx * ix, sy * hy, sz * iz], dtype=np.float32)
                p_z = np.array([sx * ix, sy * iy, sz * hz], dtype=np.float32)
                n_c = np.array([sx * s3, sy * s3, sz * s3], dtype=np.float32)
                # Ensure CCW winding with respect to outward corner normal
                cross = np.cross(p_y - p_x, p_z - p_x)
                verts = np.stack([p_x, p_y, p_z] if np.dot(cross, n_c) > 0 else [p_x, p_z, p_y], axis=0)
                corners.append((verts, n_c))

    c_pos = np.vstack([v for v, _ in corners]).astype(np.float32)
    c_nor = np.vstack([np.repeat(n[None, :], 3, axis=0) for _, n in corners]).astype(np.float32)
    base = len(pos_q)
    c_idx = np.arange(base, base + len(c_pos), dtype=np.uint32)

    pos = np.vstack([pos_q, c_pos])
    pos[:, 1] += hy
    nor = np.vstack([nor_q, c_nor])
    idx = np.concatenate([idx_q, c_idx])
    return pos, nor, idx


def extrude_polygon_2d(
    poly_xy: list[tuple[float, float]],
    depth: float,
) -> tuple[np.ndarray, np.ndarray, np.ndarray]:
    """
    Extrude a convex or star-shaped 2D polygon [(x, y), ...] (CCW) along Z in [-depth/2, +depth/2].
    """
    pts = np.asarray(poly_xy, dtype=np.float32)
    # Enforce CCW winding
    area = 0.5 * float(np.sum(pts[:, 0] * np.roll(pts[:, 1], -1) - np.roll(pts[:, 0], -1) * pts[:, 1]))
    if area < 0:
        pts = pts[::-1]
    n = len(pts)
    hz = depth * 0.5

    quads = []
    for i in range(n):
        a = pts[i]
        b = pts[(i + 1) % n]
        edge = b - a
        en = np.array([edge[1], -edge[0], 0.0], dtype=np.float32)
        en /= max(np.linalg.norm(en), 1e-6)
        verts = np.array([
            [a[0], a[1], hz],
            [b[0], b[1], hz],
            [b[0], b[1], -hz],
            [a[0], a[1], -hz],
        ], dtype=np.float32)
        quads.append((verts, en))
    pos_s, nor_s, idx_s = add_quad_list(quads)

    # Front (+hz) & back (-hz) caps via ear-clipping triangulation (works for any simple polygon!)
    tris_2d = ear_clip(pts)
    f_pos = np.column_stack([pts, np.full(n, hz, dtype=np.float32)])
    f_nor = np.repeat(np.array([[0.0, 0.0, 1.0]], dtype=np.float32), n, axis=0)
    b_pos = np.column_stack([pts, np.full(n, -hz, dtype=np.float32)])
    b_nor = np.repeat(np.array([[0.0, 0.0, -1.0]], dtype=np.float32), n, axis=0)

    base_f = len(pos_s)
    f_idx = np.array([k + base_f for tri in tris_2d for k in tri], dtype=np.uint32)
    base_b = base_f + n
    b_idx = np.array([k + base_b for tri in tris_2d for k in (tri[0], tri[2], tri[1])], dtype=np.uint32)

    return (
        np.vstack([pos_s, f_pos, b_pos]),
        np.vstack([nor_s, f_nor, b_nor]),
        np.concatenate([idx_s, f_idx, b_idx]),
    )


def ear_clip(pts: np.ndarray) -> list[tuple[int, int, int]]:
    """Simple polygon ear-clipping triangulation for 2D CCW vertices."""
    rem = list(range(len(pts)))
    tris: list[tuple[int, int, int]] = []
    guard = 0
    while len(rem) > 3 and guard < len(pts) * len(pts) + 8:
        guard += 1
        m = len(rem)
        clipped = False
        for i in range(m):
            ia, ib, ic = rem[(i - 1) % m], rem[i], rem[(i + 1) % m]
            a, b, c = pts[ia], pts[ib], pts[ic]
            cross = (b[0] - a[0]) * (c[1] - a[1]) - (b[1] - a[1]) * (c[0] - a[0])
            if cross <= 1e-6:
                continue
            # Check no other vertex inside triangle (a, b, c)
            inside = False
            for idx_other in rem:
                if idx_other in (ia, ib, ic):
                    continue
                p = pts[idx_other]
                c1 = (b[0] - a[0]) * (p[1] - a[1]) - (b[1] - a[1]) * (p[0] - a[0])
                c2 = (c[0] - b[0]) * (p[1] - b[1]) - (c[1] - b[1]) * (p[0] - b[0])
                c3 = (a[0] - c[0]) * (p[1] - c[1]) - (a[1] - c[1]) * (p[0] - c[0])
                if c1 >= -1e-6 and c2 >= -1e-6 and c3 >= -1e-6:
                    inside = True
                    break
            if not inside:
                tris.append((ia, ib, ic))
                rem.pop(i)
                clipped = True
                break
        if not clipped:
            break
    if len(rem) == 3:
        tris.append((rem[0], rem[1], rem[2]))
    return tris


def lathe_arrays(
    profile_ry: list[tuple[float, float]],
    segments: int = 24,
) -> tuple[np.ndarray, np.ndarray, np.ndarray]:
    """
    Revolve a 2D profile [(radius, y), ...] around the +Y axis with smooth circumferential normals.
    Include (0, y_bottom) and/or (0, y_top) in profile_ry to close caps cleanly.
    """
    prof = np.asarray(profile_ry, dtype=np.float32)
    m = len(prof)
    angles = np.linspace(0.0, math.tau, segments + 1, dtype=np.float32)

    # Tangents along profile to compute accurate outward surface normals
    dr = np.gradient(prof[:, 0])
    dy = np.gradient(prof[:, 1])
    nr_p = dy
    ny_p = -dr
    nlen = np.sqrt(nr_p * nr_p + ny_p * ny_p)
    nr_p = np.where(nlen > 1e-6, nr_p / np.maximum(nlen, 1e-6), 0.0)
    ny_p = np.where(nlen > 1e-6, ny_p / np.maximum(nlen, 1e-6), 1.0)

    pos = []
    nor = []
    for j in range(m):
        r, y = float(prof[j, 0]), float(prof[j, 1])
        nr, ny = float(nr_p[j]), float(ny_p[j])
        for a in angles:
            ca, sa = math.cos(a), math.sin(a)
            pos.append([r * ca, y, r * sa])
            if r < 1e-5:
                nor.append([0.0, 1.0 if j == m - 1 else -1.0, 0.0])
            else:
                nor.append([nr * ca, ny, nr * sa])

    idx = []
    stride = segments + 1
    for j in range(m - 1):
        for s in range(segments):
            a = j * stride + s
            b = j * stride + s + 1
            c = (j + 1) * stride + s + 1
            d = (j + 1) * stride + s
            idx.extend([a, d, c, a, c, b])
    return np.asarray(pos, dtype=np.float32), np.asarray(nor, dtype=np.float32), np.asarray(idx, dtype=np.uint32)


def swept_tube_arrays(
    points: list[tuple[float, float, float]],
    radii: list[float],
    segments: int = 12,
    cap_ends: bool = True,
) -> tuple[np.ndarray, np.ndarray, np.ndarray]:
    """Sweep a circular cross-section along a 3D polyline with parallel-transport frames."""
    pts = np.asarray(points, dtype=np.float32)
    m = len(pts)
    tangents = np.zeros_like(pts)
    for i in range(m):
        if i == 0:
            t = pts[1] - pts[0]
        elif i == m - 1:
            t = pts[-1] - pts[-2]
        else:
            t = pts[i + 1] - pts[i - 1]
        tangents[i] = t / max(np.linalg.norm(t), 1e-6)

    # Initial normal perpendicular to tangent[0]
    up = np.array([0.0, 0.0, 1.0], dtype=np.float32)
    if abs(float(np.dot(tangents[0], up))) > 0.92:
        up = np.array([1.0, 0.0, 0.0], dtype=np.float32)
    n_vec = np.cross(tangents[0], up)
    n_vec /= max(np.linalg.norm(n_vec), 1e-6)

    angles = np.linspace(0.0, math.tau, segments + 1, dtype=np.float32)
    pos = []
    nor = []
    for i in range(m):
        t = tangents[i]
        # Re-orthogonalize parallel transport frame
        n_vec = n_vec - t * float(np.dot(n_vec, t))
        nl = np.linalg.norm(n_vec)
        if nl < 1e-5:
            n_vec = np.array([1.0, 0.0, 0.0], dtype=np.float32)
        else:
            n_vec = n_vec / nl
        b_vec = np.cross(t, n_vec)
        r = radii[i]
        for a in angles:
            radial = math.cos(a) * n_vec + math.sin(a) * b_vec
            pos.append(pts[i] + radial * r)
            nor.append(radial)

    stride = segments + 1
    idx = []
    for i in range(m - 1):
        for s in range(segments):
            a = i * stride + s
            b = i * stride + s + 1
            c = (i + 1) * stride + s + 1
            d = (i + 1) * stride + s
            idx.extend([a, b, c, a, c, d])

    if cap_ends and radii[0] > 1e-4:
        c0 = len(pos)
        pos.append(pts[0])
        nor.append(-tangents[0])
        for s in range(segments):
            idx.extend([c0, s + 1, s])
    if cap_ends and radii[-1] > 1e-4:
        c1 = len(pos)
        pos.append(pts[-1])
        nor.append(tangents[-1])
        off = (m - 1) * stride
        for s in range(segments):
            idx.extend([c1, off + s, off + s + 1])

    return np.asarray(pos, dtype=np.float32), np.asarray(nor, dtype=np.float32), np.asarray(idx, dtype=np.uint32)


def plane_quad_arrays(w: float, h: float) -> tuple[np.ndarray, np.ndarray, np.ndarray, np.ndarray]:
    """Unit quad centred at (0, 0, 0) facing +Z with [0,1]x[0,1] UVs."""
    hw, hh = w * 0.5, h * 0.5
    pos = np.array([[-hw, -hh, 0.0], [hw, -hh, 0.0], [hw, hh, 0.0], [-hw, hh, 0.0]], dtype=np.float32)
    nor = np.repeat(np.array([[0.0, 0.0, 1.0]], dtype=np.float32), 4, axis=0)
    uv = np.array([[0.0, 1.0], [1.0, 1.0], [1.0, 0.0], [0.0, 0.0]], dtype=np.float32)
    idx = np.array([0, 1, 2, 0, 2, 3], dtype=np.uint32)
    return pos, nor, idx, uv


# ---------------------------------------------------------------------------
# High-level Scene Node Builder & glTF 2.0 Binary (.glb) Serializer
# ---------------------------------------------------------------------------
class NodeBuilder:
    """Collects geometry buckets per material key for a named glTF scene node."""

    def __init__(self, name: str, mat_tiles: dict[str, float]):
        self.name = name
        self.mat_tiles = mat_tiles
        self.buckets: dict[str, MeshBucket] = {}

    def bucket(self, mat_key: str) -> MeshBucket:
        if mat_key not in self.buckets:
            self.buckets[mat_key] = MeshBucket(tile=self.mat_tiles.get(mat_key, 1.0))
        return self.buckets[mat_key]

    def box(
        self,
        mat: str,
        w: float,
        h: float,
        d: float,
        x: float = 0.0,
        y: float = 0.0,
        z: float = 0.0,
        chamfer: float = 0.018,
        ry: float = 0.0,
        rx: float = 0.0,
        rz: float = 0.0,
    ) -> None:
        if w <= 1e-4 or h <= 1e-4 or d <= 1e-4:
            return
        pos, nor, idx = chamfer_box_arrays(w, h, d, chamfer)
        pos, nor = transform_mesh(pos, nor, translate=(x, y, z), rotate=(rx, ry, rz))
        self.bucket(mat).add_raw(pos, nor, idx)

    def span(
        self,
        mat: str,
        x0: float,
        y0: float,
        z0: float,
        x1: float,
        y1: float,
        z1: float,
        chamfer: float = 0.016,
    ) -> None:
        self.box(
            mat,
            abs(x1 - x0),
            abs(y1 - y0),
            abs(z1 - z0),
            (x0 + x1) * 0.5,
            min(y0, y1),
            (z0 + z1) * 0.5,
            chamfer=chamfer,
        )

    def extrude(
        self,
        mat: str,
        poly_xy: list[tuple[float, float]],
        depth: float,
        x: float = 0.0,
        y: float = 0.0,
        z: float = 0.0,
        rx: float = 0.0,
        ry: float = 0.0,
        rz: float = 0.0,
    ) -> None:
        pos, nor, idx = extrude_polygon_2d(poly_xy, depth)
        pos, nor = transform_mesh(pos, nor, translate=(x, y, z), rotate=(rx, ry, rz))
        self.bucket(mat).add_raw(pos, nor, idx)

    def lathe(
        self,
        mat: str,
        profile_ry: list[tuple[float, float]],
        x: float = 0.0,
        y: float = 0.0,
        z: float = 0.0,
        segments: int = 24,
        rx: float = 0.0,
        ry: float = 0.0,
        rz: float = 0.0,
    ) -> None:
        pos, nor, idx = lathe_arrays(profile_ry, segments=segments)
        pos, nor = transform_mesh(pos, nor, translate=(x, y, z), rotate=(rx, ry, rz))
        self.bucket(mat).add_raw(pos, nor, idx)

    def tube(
        self,
        mat: str,
        points: list[tuple[float, float, float]],
        radii: list[float],
        segments: int = 12,
        cap_ends: bool = True,
    ) -> None:
        pos, nor, idx = swept_tube_arrays(points, radii, segments=segments, cap_ends=cap_ends)
        self.bucket(mat).add_raw(pos, nor, idx)

    def quad(
        self,
        mat: str,
        w: float,
        h: float,
        x: float,
        y: float,
        z: float,
        ry: float = 0.0,
        rx: float = 0.0,
        rz: float = 0.0,
        uv_rect: tuple[float, float, float, float] | None = None,
    ) -> None:
        pos, nor, idx, uv = plane_quad_arrays(w, h)
        pos, nor = transform_mesh(pos, nor, translate=(x, y, z), rotate=(rx, ry, rz))
        self.bucket(mat).add_raw(pos, nor, idx, uv=uv, uv_rect=uv_rect)


class GLBScene:
    """Assembles textures, PBR materials, named nodes & anchor empties, and writes a binary .glb."""

    def __init__(self):
        self.images: list[tuple[str, bytes]] = []
        self.textures: list[dict] = []
        self.materials: list[dict] = []
        self.mat_index: dict[str, int] = {}
        self.mat_tiles: dict[str, float] = {}
        self.nodes_builders: list[NodeBuilder] = []
        self.anchors: list[tuple[str, tuple[float, float, float]]] = []

    def add_png_texture(self, name: str, png_bytes: bytes, repeat: bool = True) -> int:
        img_idx = len(self.images)
        self.images.append((name, png_bytes))
        sampler_idx = 0 if repeat else 1
        tex_idx = len(self.textures)
        self.textures.append({"name": name, "source": img_idx, "sampler": sampler_idx})
        return tex_idx

    def add_material(
        self,
        key: str,
        *,
        tile: float = 1.0,
        base_color: tuple[float, float, float, float] = (1.0, 1.0, 1.0, 1.0),
        metallic: float = 0.0,
        roughness: float = 0.8,
        albedo_tex: int | None = None,
        normal_tex: int | None = None,
        normal_scale: float = 1.0,
        orm_tex: int | None = None,
        emissive_tex: int | None = None,
        emissive_factor: tuple[float, float, float] = (0.0, 0.0, 0.0),
        alpha_mode: str = "OPAQUE",
        alpha_cutoff: float = 0.45,
        double_sided: bool = False,
    ) -> int:
        pbr: dict = {
            "baseColorFactor": list(base_color),
            "metallicFactor": 1.0 if orm_tex is not None else metallic,
            "roughnessFactor": 1.0 if orm_tex is not None else roughness,
        }
        if albedo_tex is not None:
            pbr["baseColorTexture"] = {"index": albedo_tex}
        if orm_tex is not None:
            pbr["metallicRoughnessTexture"] = {"index": orm_tex}

        mat_def: dict = {
            "name": key,
            "pbrMetallicRoughness": pbr,
            "doubleSided": double_sided,
        }
        if normal_tex is not None:
            mat_def["normalTexture"] = {"index": normal_tex, "scale": normal_scale}
        if orm_tex is not None:
            mat_def["occlusionTexture"] = {"index": orm_tex, "strength": 0.9}
        if emissive_tex is not None:
            mat_def["emissiveTexture"] = {"index": emissive_tex}
            mat_def["emissiveFactor"] = list(emissive_factor)
        elif any(v > 0 for v in emissive_factor):
            mat_def["emissiveFactor"] = list(emissive_factor)

        if alpha_mode != "OPAQUE":
            mat_def["alphaMode"] = alpha_mode
            if alpha_mode == "MASK":
                mat_def["alphaCutoff"] = alpha_cutoff

        idx = len(self.materials)
        self.materials.append(mat_def)
        self.mat_index[key] = idx
        self.mat_tiles[key] = tile
        return idx

    def add_node(self, name: str) -> NodeBuilder:
        nb = NodeBuilder(name, self.mat_tiles)
        self.nodes_builders.append(nb)
        return nb

    def add_anchor(self, name: str, pos: tuple[float, float, float]) -> None:
        self.anchors.append((name, pos))

    def save_glb(self, out_path: str | Path) -> dict:
        out_path = Path(out_path)
        out_path.parent.mkdir(parents=True, exist_ok=True)

        bin_blob = bytearray()
        buffer_views: list[dict] = []
        accessors: list[dict] = []

        def push_bytes(data: bytes, target: int | None = None) -> int:
            while len(bin_blob) % 4 != 0:
                bin_blob.append(0)
            offset = len(bin_blob)
            bin_blob.extend(data)
            bv: dict = {"buffer": 0, "byteOffset": offset, "byteLength": len(data)}
            if target is not None:
                bv["target"] = target
            bv_idx = len(buffer_views)
            buffer_views.append(bv)
            return bv_idx

        def push_accessor(arr: np.ndarray, acc_type: str, comp_type: int, target: int, include_bounds: bool = False) -> int:
            bv_idx = push_bytes(arr.tobytes(), target=target)
            acc: dict = {
                "bufferView": bv_idx,
                "componentType": comp_type,
                "count": int(len(arr)),
                "type": acc_type,
            }
            if include_bounds:
                acc["min"] = np.min(arr, axis=0).astype(float).tolist()
                acc["max"] = np.max(arr, axis=0).astype(float).tolist()
            acc_idx = len(accessors)
            accessors.append(acc)
            return acc_idx

        # 1. Embed PNG images
        gltf_images = []
        for name, png_bytes in self.images:
            bv_idx = push_bytes(png_bytes)
            gltf_images.append({"name": name, "bufferView": bv_idx, "mimeType": "image/png"})

        # 2. Build meshes & nodes
        gltf_meshes = []
        gltf_nodes = []
        root_children = []
        total_tris = 0
        total_verts = 0

        for nb in self.nodes_builders:
            primitives = []
            for mat_key, bucket in nb.buckets.items():
                if bucket.empty():
                    continue
                pos, nor, uv, idx = bucket.finalize()
                total_verts += len(pos)
                total_tris += len(idx) // 3
                acc_pos = push_accessor(pos, "VEC3", 5126, 34962, include_bounds=True)
                acc_nor = push_accessor(nor, "VEC3", 5126, 34962)
                acc_uv = push_accessor(uv, "VEC2", 5126, 34962)
                if len(pos) < 65535:
                    acc_idx = push_accessor(idx.astype(np.uint16), "SCALAR", 5123, 34963)
                else:
                    acc_idx = push_accessor(idx.astype(np.uint32), "SCALAR", 5125, 34963)
                primitives.append({
                    "attributes": {"POSITION": acc_pos, "NORMAL": acc_nor, "TEXCOORD_0": acc_uv},
                    "indices": acc_idx,
                    "material": self.mat_index[mat_key],
                })
            if not primitives:
                continue
            mesh_idx = len(gltf_meshes)
            gltf_meshes.append({"name": f"{nb.name}_Mesh", "primitives": primitives})
            node_idx = len(gltf_nodes)
            gltf_nodes.append({"name": nb.name, "mesh": mesh_idx})
            root_children.append(node_idx)

        for anchor_name, (ax, ay, az) in self.anchors:
            node_idx = len(gltf_nodes)
            gltf_nodes.append({"name": anchor_name, "translation": [float(ax), float(ay), float(az)]})
            root_children.append(node_idx)

        while len(bin_blob) % 4 != 0:
            bin_blob.append(0)

        gltf = {
            "asset": {
                "version": "2.0",
                "generator": "SHMS Architectural GLB Compiler (Python + NumPy)",
                "copyright": "Original procedural architectural asset created for SHMS",
            },
            "scene": 0,
            "scenes": [{"name": "SHMS_Architectural_Scene", "nodes": root_children}],
            "nodes": gltf_nodes,
            "meshes": gltf_meshes,
            "materials": self.materials,
            "textures": self.textures,
            "images": gltf_images,
            "samplers": [
                {"magFilter": 9729, "minFilter": 9987, "wrapS": 10497, "wrapT": 10497},
                {"magFilter": 9729, "minFilter": 9987, "wrapS": 33071, "wrapT": 33071},
            ],
            "accessors": accessors,
            "bufferViews": buffer_views,
            "buffers": [{"byteLength": len(bin_blob)}],
        }

        json_bytes = json.dumps(gltf, separators=(",", ":")).encode("utf-8")
        while len(json_bytes) % 4 != 0:
            json_bytes += b" "

        total_length = 12 + 8 + len(json_bytes) + 8 + len(bin_blob)
        header = struct.pack("<III", 0x46546C67, 2, total_length)
        json_chunk = struct.pack("<II", len(json_bytes), 0x4E4F534A) + json_bytes
        bin_chunk = struct.pack("<II", len(bin_blob), 0x004E4942) + bytes(bin_blob)

        out_path.write_bytes(header + json_chunk + bin_chunk)
        return {
            "path": str(out_path),
            "bytes": total_length,
            "vertices": total_verts,
            "triangles": total_tris,
            "nodes": len(gltf_nodes),
            "materials": len(self.materials),
            "textures": len(self.images),
        }
