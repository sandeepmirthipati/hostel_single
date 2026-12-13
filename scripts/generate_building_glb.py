"""
Generate public/assets/3d/building/abc-student-hostel.glb
=========================================================
Complete 360-degree architectural glTF 2.0 binary model of ABC Student Hostel:
  - Named nodes:
      Site_Landscape
      Floor_0   (Ground Floor: Arrival Porte-Cochere, Reception, Cloister, Refectory & Rear Verandah, 6 Dormitories)
      Floor_1   (First Floor: 12 Shared Residential Rooms, South Sun-Terrace, Courtyard Galleries, Stair Towers)
      Floor_2   (Second Floor: 11 Academic Wing Rooms, Wrap Balconies, Teak Brise-Soleil Screens, Study Curtain Wall)
      Floor_3   (Third Floor: 11 Private Residences, Rear Executive Loggia, Panoramic Corner Balconies)
      Roof_Terrace (Cornice, Parapet, Stair Bulkheads, Student Pergola Lounge, 16-Panel Solar Array, Water Tanks)
      Anchor_Floor_0 .. Anchor_Floor_3
"""
from __future__ import annotations

import math
import sys
import time
from pathlib import Path

import numpy as np

ROOT = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ROOT / "scripts"))

from glb_toolkit import (  # noqa: E402
    GLBScene,
    NodeBuilder,
    make_asphalt_pbr,
    make_bark_pbr,
    make_concrete_pbr,
    make_foliage_card_png,
    make_granite_pbr,
    make_lawn_pbr,
    make_palm_frond_png,
    make_pavers_pbr,
    make_solar_pbr,
    make_stucco_pbr,
    make_teak_pbr,
    make_travertine_pbr,
    make_window_interior_pbr,
    rot_matrix,
)

# Architectural vertical datum (metres)
PODIUM_H = 0.60
F0_Y = PODIUM_H          # 0.60
F0_H = 3.80
F1_Y = F0_Y + F0_H       # 4.40
F_UPPER_H = 3.30
F2_Y = F1_Y + F_UPPER_H  # 7.70
F3_Y = F2_Y + F_UPPER_H  # 11.00
ROOF_Y = F3_Y + F_UPPER_H  # 14.30


def make_fascia_sign_pbr(w: int = 1024, h: int = 128) -> dict[str, bytes]:
    """Crisp vector-stroke architectural signboard: 'ABC STUDENT HOSTEL' in embossed Champagne Gold."""
    from glb_toolkit import encode_png, height_to_normal, orm_map

    strokes = {
        "A": [((0.08, 1.0), (0.5, 0.0)), ((0.5, 0.0), (0.92, 1.0)), ((0.24, 0.64), (0.76, 0.64))],
        "B": [((0.14, 0.0), (0.14, 1.0)), ((0.14, 0.0), (0.68, 0.0)), ((0.68, 0.0), (0.82, 0.24)), ((0.82, 0.24), (0.66, 0.48)), ((0.14, 0.48), (0.68, 0.48)), ((0.68, 0.48), (0.86, 0.74)), ((0.86, 0.74), (0.68, 1.0)), ((0.14, 1.0), (0.68, 1.0))],
        "C": [((0.86, 0.16), (0.64, 0.0)), ((0.64, 0.0), (0.32, 0.0)), ((0.32, 0.0), (0.12, 0.24)), ((0.12, 0.24), (0.12, 0.76)), ((0.12, 0.76), (0.32, 1.0)), ((0.32, 1.0), (0.64, 1.0)), ((0.64, 1.0), (0.86, 0.84))],
        "D": [((0.14, 0.0), (0.14, 1.0)), ((0.14, 0.0), (0.58, 0.0)), ((0.58, 0.0), (0.86, 0.26)), ((0.86, 0.26), (0.86, 0.74)), ((0.86, 0.74), (0.58, 1.0)), ((0.58, 1.0), (0.14, 1.0))],
        "E": [((0.16, 0.0), (0.16, 1.0)), ((0.16, 0.0), (0.82, 0.0)), ((0.16, 0.48), (0.70, 0.48)), ((0.16, 1.0), (0.84, 1.0))],
        "H": [((0.14, 0.0), (0.14, 1.0)), ((0.86, 0.0), (0.86, 1.0)), ((0.14, 0.50), (0.86, 0.50))],
        "L": [((0.16, 0.0), (0.16, 1.0)), ((0.16, 1.0), (0.84, 1.0))],
        "N": [((0.14, 0.0), (0.14, 1.0)), ((0.14, 0.0), (0.86, 1.0)), ((0.86, 0.0), (0.86, 1.0))],
        "O": [((0.34, 0.0), (0.66, 0.0)), ((0.66, 0.0), (0.88, 0.24)), ((0.88, 0.24), (0.88, 0.76)), ((0.88, 0.76), (0.66, 1.0)), ((0.66, 1.0), (0.34, 1.0)), ((0.34, 1.0), (0.12, 0.76)), ((0.12, 0.76), (0.12, 0.24)), ((0.12, 0.24), (0.34, 0.0))],
        "S": [((0.82, 0.14), (0.62, 0.0)), ((0.62, 0.0), (0.32, 0.0)), ((0.32, 0.0), (0.14, 0.20)), ((0.14, 0.20), (0.24, 0.44)), ((0.24, 0.44), (0.76, 0.56)), ((0.76, 0.56), (0.86, 0.80)), ((0.86, 0.80), (0.66, 1.0)), ((0.66, 1.0), (0.32, 1.0)), ((0.32, 1.0), (0.14, 0.84))],
        "T": [((0.08, 0.0), (0.92, 0.0)), ((0.50, 0.0), (0.50, 1.0))],
        "U": [((0.14, 0.0), (0.14, 0.74)), ((0.14, 0.74), (0.34, 1.0)), ((0.34, 1.0), (0.66, 1.0)), ((0.66, 1.0), (0.86, 0.74)), ((0.86, 0.74), (0.86, 0.0))],
    }

    yy, xx = np.mgrid[0:h, 0:w].astype(np.float32)
    mask = np.zeros((h, w), dtype=np.float32)

    # Border keyline
    b_mask = ((xx >= 14) & (xx <= w - 15) & ((np.abs(yy - 10) <= 1.6) | (np.abs(yy - (h - 11)) <= 1.6)))
    mask = np.maximum(mask, b_mask.astype(np.float32) * 0.8)

    text = "ABC STUDENT HOSTEL"
    char_w = 34.0
    char_h = 54.0
    gap = 15.0
    total_w = len(text) * char_w + (len(text) - 1) * gap
    x_cursor = (w - total_w) * 0.5
    y_top = (h - char_h) * 0.5
    half_th = 3.2

    for ch in text:
        if ch in strokes:
            x0_b = max(0, int(x_cursor - 6))
            x1_b = min(w, int(x_cursor + char_w + 7))
            y0_b = max(0, int(y_top - 6))
            y1_b = min(h, int(y_top + char_h + 7))
            px = xx[y0_b:y1_b, x0_b:x1_b]
            py = yy[y0_b:y1_b, x0_b:x1_b]
            sub = mask[y0_b:y1_b, x0_b:x1_b]
            for (u0, v0), (u1, v1) in strokes[ch]:
                ax, ay = x_cursor + u0 * char_w, y_top + v0 * char_h
                bx, by = x_cursor + u1 * char_w, y_top + v1 * char_h
                vx, vy = bx - ax, by - ay
                l2 = max(vx * vx + vy * vy, 1e-4)
                t = np.clip(((px - ax) * vx + (py - ay) * vy) / l2, 0.0, 1.0)
                dist = np.sqrt((px - (ax + t * vx)) ** 2 + (py - (ay + t * vy)) ** 2)
                cov = np.clip(half_th + 0.8 - dist, 0.0, 1.0)
                sub[:] = np.maximum(sub, cov)
        x_cursor += char_w + gap

    bg = np.array([34.0, 37.0, 42.0], dtype=np.float32)
    gold_hi = np.array([224.0, 196.0, 148.0], dtype=np.float32)
    gold_lo = np.array([175.0, 143.0, 94.0], dtype=np.float32)
    grad = (1.0 - (yy / h))[:, :, None]
    gold = gold_lo + (gold_hi - gold_lo) * grad
    albedo = bg[None, None, :] * (1.0 - mask[:, :, None]) + gold * mask[:, :, None]
    rough = 0.48 * (1.0 - mask) + 0.24 * mask
    metal = 0.55 * (1.0 - mask) + 0.92 * mask
    ao = np.full((h, w), 0.96, dtype=np.float32)
    return {
        "albedo": encode_png(np.clip(albedo, 0, 255).astype(np.uint8)),
        "normal": encode_png(height_to_normal(mask, 2.5)),
        "orm": encode_png(orm_map(ao, rough, metal)),
    }


def register_materials(scene: GLBScene) -> dict:
    """Create all embedded PBR textures and glTF materials."""
    trav = make_travertine_pbr(512)
    t_trav_a = scene.add_png_texture("travertine_albedo", trav["albedo"])
    t_trav_n = scene.add_png_texture("travertine_normal", trav["normal"])
    t_trav_o = scene.add_png_texture("travertine_orm", trav["orm"])
    scene.add_material("travertine", tile=2.4, albedo_tex=t_trav_a, normal_tex=t_trav_n, normal_scale=1.1, orm_tex=t_trav_o)

    stuc = make_stucco_pbr(512, (242, 237, 227))
    t_stuc_a = scene.add_png_texture("stucco_albedo", stuc["albedo"])
    t_stuc_n = scene.add_png_texture("stucco_normal", stuc["normal"])
    t_stuc_o = scene.add_png_texture("stucco_orm", stuc["orm"])
    scene.add_material("stucco", tile=2.6, albedo_tex=t_stuc_a, normal_tex=t_stuc_n, normal_scale=0.85, orm_tex=t_stuc_o)
    scene.add_material("stucco_warm", tile=2.6, base_color=(0.94, 0.90, 0.83, 1.0), albedo_tex=t_stuc_a, normal_tex=t_stuc_n, normal_scale=0.85, orm_tex=t_stuc_o)

    conc = make_concrete_pbr(512)
    t_conc_a = scene.add_png_texture("concrete_albedo", conc["albedo"])
    t_conc_n = scene.add_png_texture("concrete_normal", conc["normal"])
    t_conc_o = scene.add_png_texture("concrete_orm", conc["orm"])
    scene.add_material("concrete", tile=2.2, albedo_tex=t_conc_a, normal_tex=t_conc_n, normal_scale=0.95, orm_tex=t_conc_o)

    gran = make_granite_pbr(512)
    t_gran_a = scene.add_png_texture("granite_albedo", gran["albedo"])
    t_gran_n = scene.add_png_texture("granite_normal", gran["normal"])
    t_gran_o = scene.add_png_texture("granite_orm", gran["orm"])
    scene.add_material("granite", tile=1.8, albedo_tex=t_gran_a, normal_tex=t_gran_n, normal_scale=0.8, orm_tex=t_gran_o)

    teak = make_teak_pbr(512, planks=8)
    t_teak_a = scene.add_png_texture("teak_albedo", teak["albedo"])
    t_teak_n = scene.add_png_texture("teak_normal", teak["normal"])
    t_teak_o = scene.add_png_texture("teak_orm", teak["orm"])
    scene.add_material("teak", tile=1.6, albedo_tex=t_teak_a, normal_tex=t_teak_n, normal_scale=1.1, orm_tex=t_teak_o)

    pav = make_pavers_pbr(512, grid=4, warm=True)
    t_pav_a = scene.add_png_texture("pavers_albedo", pav["albedo"])
    t_pav_n = scene.add_png_texture("pavers_normal", pav["normal"])
    t_pav_o = scene.add_png_texture("pavers_orm", pav["orm"])
    scene.add_material("pavers", tile=2.4, albedo_tex=t_pav_a, normal_tex=t_pav_n, normal_scale=1.0, orm_tex=t_pav_o)

    lawn = make_lawn_pbr(512)
    t_lawn_a = scene.add_png_texture("lawn_albedo", lawn["albedo"])
    t_lawn_n = scene.add_png_texture("lawn_normal", lawn["normal"])
    t_lawn_o = scene.add_png_texture("lawn_orm", lawn["orm"])
    scene.add_material("lawn", tile=5.5, albedo_tex=t_lawn_a, normal_tex=t_lawn_n, normal_scale=1.1, orm_tex=t_lawn_o)

    asph = make_asphalt_pbr(512)
    t_asph_a = scene.add_png_texture("asphalt_albedo", asph["albedo"])
    t_asph_n = scene.add_png_texture("asphalt_normal", asph["normal"])
    t_asph_o = scene.add_png_texture("asphalt_orm", asph["orm"])
    scene.add_material("asphalt", tile=4.2, albedo_tex=t_asph_a, normal_tex=t_asph_n, normal_scale=0.9, orm_tex=t_asph_o)

    bark = make_bark_pbr(256)
    t_bark_a = scene.add_png_texture("bark_albedo", bark["albedo"])
    t_bark_n = scene.add_png_texture("bark_normal", bark["normal"])
    t_bark_o = scene.add_png_texture("bark_orm", bark["orm"])
    scene.add_material("bark", tile=1.1, albedo_tex=t_bark_a, normal_tex=t_bark_n, normal_scale=1.2, orm_tex=t_bark_o)
    scene.add_material("palm_trunk", tile=1.4, base_color=(0.82, 0.78, 0.71, 1.0), albedo_tex=t_bark_a, normal_tex=t_bark_n, normal_scale=0.9, orm_tex=t_bark_o)

    # Architectural fascia signage, solar & window interiors
    fascia = make_fascia_sign_pbr()
    t_fas_a = scene.add_png_texture("fascia_sign_albedo", fascia["albedo"], repeat=False)
    t_fas_n = scene.add_png_texture("fascia_sign_normal", fascia["normal"], repeat=False)
    t_fas_o = scene.add_png_texture("fascia_sign_orm", fascia["orm"], repeat=False)
    scene.add_material("fascia_sign", albedo_tex=t_fas_a, normal_tex=t_fas_n, normal_scale=1.2, orm_tex=t_fas_o)

    solar = make_solar_pbr(256)
    t_sol_a = scene.add_png_texture("solar_albedo", solar["albedo"], repeat=False)
    t_sol_o = scene.add_png_texture("solar_orm", solar["orm"], repeat=False)
    scene.add_material("solar_glass", tile=1.0, albedo_tex=t_sol_a, orm_tex=t_sol_o)

    win = make_window_interior_pbr(192)
    t_win_a = scene.add_png_texture("window_interior_albedo", win["albedo"], repeat=False)
    t_win_e = scene.add_png_texture("window_interior_emissive", win["emissive"], repeat=False)
    t_win_o = scene.add_png_texture("window_interior_orm", win["orm"], repeat=False)
    scene.add_material(
        "window_glass",
        tile=1.0,
        albedo_tex=t_win_a,
        orm_tex=t_win_o,
        emissive_tex=t_win_e,
        emissive_factor=(0.24, 0.21, 0.17),
    )

    # Clear architectural glazing (stair towers & balustrades)
    scene.add_material(
        "stair_glass",
        base_color=(0.74, 0.80, 0.82, 0.42),
        metallic=0.05,
        roughness=0.07,
        alpha_mode="BLEND",
        double_sided=True,
    )
    scene.add_material(
        "balustrade_glass",
        base_color=(0.82, 0.86, 0.86, 0.34),
        metallic=0.0,
        roughness=0.06,
        alpha_mode="BLEND",
        double_sided=True,
    )

    # Metals & Architectural Finishes
    scene.add_material("graphite_metal", base_color=(0.17, 0.18, 0.20, 1.0), metallic=0.72, roughness=0.36)
    scene.add_material("champagne_metal", base_color=(0.73, 0.60, 0.41, 1.0), metallic=0.88, roughness=0.28)
    scene.add_material("brushed_steel", base_color=(0.78, 0.80, 0.81, 1.0), metallic=0.90, roughness=0.24)
    scene.add_material("soil", base_color=(0.27, 0.22, 0.17, 1.0), metallic=0.0, roughness=0.96)
    scene.add_material("water_tank", base_color=(0.86, 0.84, 0.80, 1.0), metallic=0.08, roughness=0.52)
    scene.add_material(
        "warm_luminaire",
        base_color=(0.99, 0.94, 0.84, 1.0),
        metallic=0.0,
        roughness=0.25,
        emissive_factor=(0.95, 0.78, 0.52),
    )

    # Botanical alpha-cutout materials
    for i, shift in enumerate((0.0, -0.15, 0.22)):
        png = make_foliage_card_png(256, seed=310 + i * 29, warm_shift=shift)
        tex = scene.add_png_texture(f"foliage_leaf_{i}", png, repeat=False)
        scene.add_material(
            f"foliage_{i}",
            albedo_tex=tex,
            metallic=0.0,
            roughness=0.78,
            alpha_mode="MASK",
            alpha_cutoff=0.45,
            double_sided=True,
        )

    frond_png = make_palm_frond_png(512, 128)
    t_frond = scene.add_png_texture("palm_frond", frond_png, repeat=False)
    scene.add_material(
        "palm_frond",
        albedo_tex=t_frond,
        metallic=0.0,
        roughness=0.72,
        alpha_mode="MASK",
        alpha_cutoff=0.40,
        double_sided=True,
    )

    return {"win_cols": win["cols"], "win_rows": win["rows"]}


# ---------------------------------------------------------------------------
# Reusable Architectural Component Builders
# ---------------------------------------------------------------------------
def win_uv_rect(seed_idx: int, cols: int = 4, rows: int = 2) -> tuple[float, float, float, float]:
    c = seed_idx % cols
    r = (seed_idx // cols) % rows
    pad = 0.008
    u0 = c / cols + pad
    u1 = (c + 1) / cols - pad
    v0 = r / rows + pad
    v1 = (r + 1) / rows - pad
    return (u0, v0, u1, v1)


def add_framed_window(
    nb: NodeBuilder,
    cx: float,
    y_sill: float,
    cz: float,
    w: float,
    h: float,
    facing: str,
    cell_idx: int,
    *,
    mullions: int = 2,
    transom: bool = True,
    sill: bool = True,
    chajja: bool = True,
    louver_side: int = 0,
) -> None:
    """
    Detailed architectural window assembly facing 'N' (-Z), 'S' (+Z), 'E' (+X), or 'W' (-X):
    stone sill, projecting chajja sun-hood, outer anodized frame, mullions, transom,
    and recessed interior perspective glass pane.
    """
    frame_t = 0.055
    frame_d = 0.14
    rot_map = {"S": 0.0, "N": math.pi, "E": math.pi * 0.5, "W": -math.pi * 0.5}
    dir_map = {"S": (0, 1), "N": (0, -1), "E": (1, 0), "W": (-1, 0)}
    ry = rot_map[facing]
    dx, dz = dir_map[facing]
    tx, tz = -dz, dx  # lateral tangent vector along facade

    def place_box(mat: str, bw: float, bh: float, bd: float, lat: float, yy: float, out: float, ch: float = 0.01) -> None:
        px = cx + tx * lat + dx * out
        pz = cz + tz * lat + dz * out
        if facing in ("S", "N"):
            nb.box(mat, bw, bh, bd, px, yy, pz, chamfer=ch)
        else:
            nb.box(mat, bd, bh, bw, px, yy, pz, chamfer=ch)

    # Outer frame (top, bottom, left, right)
    place_box("graphite_metal", w, frame_t, frame_d, 0.0, y_sill, 0.02, 0.008)
    place_box("graphite_metal", w, frame_t, frame_d, 0.0, y_sill + h - frame_t, 0.02, 0.008)
    place_box("graphite_metal", frame_t, h, frame_d, -w * 0.5 + frame_t * 0.5, y_sill, 0.02, 0.008)
    place_box("graphite_metal", frame_t, h, frame_d, w * 0.5 - frame_t * 0.5, y_sill, 0.02, 0.008)

    # Vertical mullions
    if mullions >= 2:
        for m in range(1, mullions):
            lat = -w * 0.5 + (w / mullions) * m
            place_box("graphite_metal", 0.042, h - frame_t * 2, frame_d * 0.85, lat, y_sill + frame_t, 0.02, 0.006)

    # Horizontal upper transom bar
    if transom:
        place_box("graphite_metal", w - frame_t * 2, 0.042, frame_d * 0.85, 0.0, y_sill + h * 0.72, 0.02, 0.006)

    # Stone sill with drip projection
    if sill:
        place_box("granite", w + 0.16, 0.065, 0.24, 0.0, y_sill - 0.065, 0.08, 0.012)

    # Climate-responsive concrete sun-hood (chajja) above window
    if chajja:
        place_box("concrete", w + 0.28, 0.075, 0.42, 0.0, y_sill + h + 0.01, 0.18, 0.014)

    # Optional vertical teak brise-soleil fin screening beside window
    if louver_side != 0:
        for f_i in range(4):
            lat = louver_side * (w * 0.5 + 0.14 + f_i * 0.11)
            place_box("teak", 0.045, h + 0.08, 0.26, lat, y_sill - 0.02, 0.14, 0.008)

    # Recessed interior-mapped glazing quad
    gx = cx + dx * 0.015
    gz = cz + dz * 0.015
    nb.quad(
        "window_glass",
        w - frame_t * 1.6,
        h - frame_t * 1.6,
        gx,
        y_sill + h * 0.5,
        gz,
        ry=ry,
        uv_rect=win_uv_rect(cell_idx),
    )


def add_glazed_door(
    nb: NodeBuilder,
    cx: float,
    y0: float,
    cz: float,
    w: float,
    h: float,
    facing: str,
    cell_idx: int,
    *,
    double_leaf: bool = True,
    gold_handles: bool = False,
) -> None:
    """Architectural glazed single/double door with frame, stiles, transom, and vertical pull handles."""
    rot_map = {"S": 0.0, "N": math.pi, "E": math.pi * 0.5, "W": -math.pi * 0.5}
    dir_map = {"S": (0, 1), "N": (0, -1), "E": (1, 0), "W": (-1, 0)}
    ry = rot_map[facing]
    dx, dz = dir_map[facing]
    tx, tz = -dz, dx

    def place_box(mat: str, bw: float, bh: float, bd: float, lat: float, yy: float, out: float, ch: float = 0.008) -> None:
        px = cx + tx * lat + dx * out
        pz = cz + tz * lat + dz * out
        if facing in ("S", "N"):
            nb.box(mat, bw, bh, bd, px, yy, pz, chamfer=ch)
        else:
            nb.box(mat, bd, bh, bw, px, yy, pz, chamfer=ch)

    place_box("graphite_metal", w, 0.06, 0.15, 0.0, y0 + h - 0.06, 0.02)
    place_box("graphite_metal", 0.06, h, 0.15, -w * 0.5 + 0.03, y0, 0.02)
    place_box("graphite_metal", 0.06, h, 0.15, w * 0.5 - 0.03, y0, 0.02)
    place_box("granite", w + 0.10, 0.035, 0.22, 0.0, y0, 0.04)
    # Transom bar at 2.15m
    if h > 2.35:
        place_box("graphite_metal", w - 0.12, 0.05, 0.14, 0.0, y0 + 2.15, 0.02)
    if double_leaf:
        place_box("graphite_metal", 0.07, min(h - 0.06, 2.15), 0.13, 0.0, y0 + 0.03, 0.02)
        h_mat = "champagne_metal" if gold_handles else "brushed_steel"
        for s in (-1, 1):
            place_box(h_mat, 0.026, 0.58, 0.06, s * 0.11, y0 + 0.92, 0.09, 0.005)
    else:
        place_box("champagne_metal", 0.026, 0.36, 0.06, w * 0.34, y0 + 0.96, 0.09, 0.005)

    nb.quad(
        "window_glass",
        w - 0.10,
        h - 0.08,
        cx + dx * 0.02,
        y0 + h * 0.5,
        cz + dz * 0.02,
        ry=ry,
        uv_rect=win_uv_rect(cell_idx),
    )


def add_balcony(
    nb: NodeBuilder,
    cx: float,
    y_slab: float,
    cz_wall: float,
    width: float,
    depth: float,
    facing: str,
    cell_idx: int,
    *,
    screen_side: int = 0,
    floor_h: float = F_UPPER_H,
) -> None:
    """
    Cantilevered architectural balcony with chamfered concrete deck, inlaid teak wood planks,
    laminated glass balustrade, graphite posts, brushed steel/champagne top handrail,
    sliding glass balcony doors, and optional vertical teak brise-soleil privacy screen.
    """
    dir_map = {"S": (0, 1), "N": (0, -1), "E": (1, 0), "W": (-1, 0)}
    dx, dz = dir_map[facing]
    tx, tz = -dz, dx

    def place_box(mat: str, bw: float, bh: float, bd: float, lat: float, yy: float, out: float, ch: float = 0.014) -> None:
        px = cx + tx * lat + dx * out
        pz = cz_wall + tz * lat + dz * out
        if facing in ("S", "N"):
            nb.box(mat, bw, bh, bd, px, yy, pz, chamfer=ch)
        else:
            nb.box(mat, bd, bh, bw, px, yy, pz, chamfer=ch)

    # Chamfered structural concrete balcony slab + curb + teak deck inlay
    place_box("concrete", width, 0.20, depth, 0.0, y_slab, depth * 0.5, 0.025)
    place_box("teak", width - 0.16, 0.03, depth - 0.16, 0.0, y_slab + 0.20, depth * 0.5, 0.006)

    # Glass balustrade (front + both sides) + graphite posts + brushed top handrail
    rail_h = 1.04
    rail_y = y_slab + 0.20
    front_out = depth - 0.05
    n_posts = max(3, int(round(width / 1.15)) + 1)
    for i in range(n_posts):
        lat = -width * 0.5 + 0.05 + (width - 0.10) * (i / (n_posts - 1))
        place_box("graphite_metal", 0.045, rail_h, 0.045, lat, rail_y, front_out, 0.006)
    # Corner wall posts
    for s in (-1, 1):
        lat_s = s * (width * 0.5 - 0.05)
        place_box("graphite_metal", 0.045, rail_h, 0.045, lat_s, rail_y, 0.08, 0.006)
        # Side glass & side top rail
        place_box("balustrade_glass", 0.02, rail_h - 0.14, depth - 0.16, lat_s, rail_y + 0.07, depth * 0.5, 0.002)
        place_box("champagne_metal", 0.055, 0.04, depth - 0.04, lat_s, rail_y + rail_h, depth * 0.5, 0.008)

    # Front glass panel & front top rail
    place_box("balustrade_glass", width - 0.12, rail_h - 0.14, 0.02, 0.0, rail_y + 0.07, front_out, 0.002)
    place_box("champagne_metal", width, 0.042, 0.058, 0.0, rail_y + rail_h, front_out, 0.008)

    # Sliding glass balcony door on the building wall behind the balcony
    door_w = min(width - 0.55, 2.45)
    add_glazed_door(nb, cx, y_slab + 0.22, cz_wall, door_w, 2.32, facing, cell_idx, double_leaf=True)

    # Vertical slatted teak brise-soleil privacy screen on one edge of the balcony
    if screen_side != 0:
        s_lat = screen_side * (width * 0.5 - 0.06)
        n_blades = max(5, int(depth / 0.16))
        for b_i in range(n_blades):
            out = 0.14 + b_i * ((depth - 0.22) / max(n_blades - 1, 1))
            place_box("teak", 0.042, floor_h - 0.24, 0.11, s_lat, y_slab + 0.20, out, 0.006)


def add_louver_panel(
    nb: NodeBuilder,
    cx: float,
    y0: float,
    cz: float,
    w: float,
    h: float,
    facing: str,
) -> None:
    """Architectural ventilated AC / MEP louver grille niche so side/rear facades look authentic."""
    dir_map = {"S": (0, 1), "N": (0, -1), "E": (1, 0), "W": (-1, 0)}
    dx, dz = dir_map[facing]
    tx, tz = -dz, dx

    def place_box(mat: str, bw: float, bh: float, bd: float, lat: float, yy: float, out: float) -> None:
        px = cx + tx * lat + dx * out
        pz = cz + tz * lat + dz * out
        if facing in ("S", "N"):
            nb.box(mat, bw, bh, bd, px, yy, pz, chamfer=0.005)
        else:
            nb.box(mat, bd, bh, bw, px, yy, pz, chamfer=0.005)

    place_box("graphite_metal", w, h, 0.05, 0.0, y0, 0.01)
    slats = max(5, int(h / 0.11))
    for i in range(slats):
        yy = y0 + 0.06 + i * ((h - 0.12) / max(slats - 1, 1))
        place_box("champagne_metal", w - 0.08, 0.026, 0.07, 0.0, yy, 0.04)


def add_stair_flight(
    nb: NodeBuilder,
    side_sign: int,
    y_bottom: float,
    floor_h: float,
) -> None:
    """
    Projecting glass-and-travertine external staircase tower on West (-1) or East (+1) wing
    centred at z = -1.6 (z in [-3.1, -0.1], x in [16.4..18.35]).
    Includes real 3D stepped stair flights, half-landing, inner rails, and mullioned curtain wall!
    """
    s = side_sign  # -1 = West, +1 = East
    x_inner = s * 16.35
    x_outer = s * 18.35
    x_mid = (x_inner + x_outer) * 0.5
    z0, z1 = -3.15, -0.05
    z_mid = (z0 + z1) * 0.5

    # North & South travertine flanking shear piers of the stair tower
    nb.span("travertine", min(x_inner, x_outer), y_bottom, z0, max(x_inner, x_outer), y_bottom + floor_h, z0 + 0.36)
    nb.span("travertine", min(x_inner, x_outer), y_bottom, z1 - 0.36, max(x_inner, x_outer), y_bottom + floor_h, z1)

    # Outer curtain wall glazing + mullions + transoms
    glass_w = (z1 - z0) - 0.72
    nb.box("stair_glass", 0.04, floor_h - 0.12, glass_w, x_outer - s * 0.08, y_bottom + 0.06, z_mid, chamfer=0.002)
    for mz in (z0 + 0.38, z_mid - 0.42, z_mid + 0.42, z1 - 0.38):
        nb.box("graphite_metal", 0.09, floor_h, 0.055, x_outer - s * 0.07, y_bottom, mz, chamfer=0.006)
    for ty in (y_bottom + 0.04, y_bottom + floor_h * 0.5, y_bottom + floor_h - 0.08):
        nb.box("graphite_metal", 0.09, 0.055, glass_w, x_outer - s * 0.07, ty, z_mid, chamfer=0.006)

    # Half-landing slab at outer edge + two 8-step flights inside the glass tower!
    y_half = y_bottom + floor_h * 0.5
    nb.span("concrete", min(x_mid, x_outer - s * 0.14), y_half - 0.14, z0 + 0.36, max(x_mid, x_outer - s * 0.14), y_half, z1 - 0.36)
    steps = 7
    dx_run = abs(x_mid - x_inner) / steps
    dy_step = (floor_h * 0.5) / steps
    # Flight 1 (bottom -> half landing, South half)
    for k in range(steps):
        sx = x_inner + s * (k + 0.5) * dx_run
        sy = y_bottom + k * dy_step
        nb.box("concrete", dx_run + 0.03, dy_step + 0.04, 1.02, sx, sy, z_mid + 0.56, chamfer=0.008)
    # Flight 2 (half landing -> next floor, North half)
    for k in range(steps):
        sx = x_mid - s * (k + 0.5) * dx_run
        sy = y_half + k * dy_step
        nb.box("concrete", dx_run + 0.03, dy_step + 0.04, 1.02, sx, sy, z_mid - 0.56, chamfer=0.008)
    # Sloped stainless handrail tubes inside stair tower
    nb.tube(
        "brushed_steel",
        [(x_inner + s * 0.1, y_bottom + 0.92, z_mid + 0.06), (x_mid, y_half + 0.92, z_mid + 0.06)],
        [0.024, 0.024],
        segments=8,
    )
    nb.tube(
        "brushed_steel",
        [(x_mid, y_half + 0.92, z_mid - 0.06), (x_inner + s * 0.1, y_bottom + floor_h + 0.92, z_mid - 0.06)],
        [0.024, 0.024],
        segments=8,
    )


# ---------------------------------------------------------------------------
# Botanical Trees, Palms, Shrubs & Site Furniture
# ---------------------------------------------------------------------------
def add_foliage_crown(
    nb: NodeBuilder,
    mat_key: str,
    center: tuple[float, float, float],
    radii: tuple[float, float, float],
    card_count: int,
    card_size: float,
    rng: np.random.Generator,
) -> None:
    """Populate outward-normal botanical leaf-cluster cards inside an ellipsoidal lobe."""
    cx, cy, cz = center
    rx, ry, rz = radii
    bucket = nb.bucket(mat_key)
    corners = np.array([[-0.5, -0.5, 0.0], [0.5, -0.5, 0.0], [0.5, 0.5, 0.0], [-0.5, 0.5, 0.0]], dtype=np.float32)
    uv_q = np.array([[0.0, 1.0], [1.0, 1.0], [1.0, 0.0], [0.0, 0.0]], dtype=np.float32)
    idx_q = np.array([0, 1, 2, 0, 2, 3], dtype=np.uint32)

    all_pos = []
    all_nor = []
    all_uv = []
    all_idx = []
    v_off = 0

    for _ in range(card_count):
        theta = float(rng.uniform(0, math.tau))
        phi = math.acos(float(rng.uniform(-0.85, 1.0)))
        rr = 0.52 + 0.48 * math.sqrt(float(rng.uniform(0, 1)))
        px = cx + math.sin(phi) * math.cos(theta) * rx * rr
        py = cy + math.cos(phi) * ry * rr
        pz = cz + math.sin(phi) * math.sin(theta) * rz * rr

        R = rot_matrix(
            float(rng.uniform(0, math.pi)),
            float(rng.uniform(0, math.tau)),
            float(rng.uniform(0, math.pi)),
        )
        sz = card_size * float(rng.uniform(0.82, 1.24))
        verts = (corners * sz) @ R.T + np.array([px, py, pz], dtype=np.float32)
        # Outward dome normals from crown centre so canopy shades like a lush botanical volume
        out_n = verts - np.array([cx, cy - ry * 0.25, cz], dtype=np.float32)
        out_n[:, 1] += ry * 0.35
        n_len = np.linalg.norm(out_n, axis=1, keepdims=True)
        out_n = out_n / np.maximum(n_len, 1e-5)

        all_pos.append(verts)
        all_nor.append(out_n)
        all_uv.append(uv_q)
        all_idx.append(idx_q + v_off)
        v_off += 4

    bucket.add_raw(
        np.vstack(all_pos),
        np.vstack(all_nor),
        np.concatenate(all_idx),
        uv=np.vstack(all_uv),
    )


def add_shade_tree(
    nb: NodeBuilder,
    x: float,
    y: float,
    z: float,
    height: float,
    spread: float,
    variant: int,
    rng: np.random.Generator,
) -> None:
    """Organic multi-limb Indian shade tree (curved tapered trunk, root flare, branches & leaf lobes)."""
    lean_x = float(rng.uniform(-0.42, 0.42))
    lean_z = float(rng.uniform(-0.42, 0.42))
    r_base = 0.16 + height * 0.022
    fork = (x + lean_x, y + height * 0.40, z + lean_z)
    mid = (x + lean_x * 0.45, y + height * 0.20, z + lean_z * 0.45)
    nb.tube("bark", [(x, y - 0.08, z), (x, y + 0.35, z), mid, fork], [r_base * 1.45, r_base, r_base * 0.84, r_base * 0.68], segments=10)

    mat_key = f"foliage_{variant % 3}"
    lobes = 5
    crown_cy = y + height * 0.68
    for i in range(lobes):
        ang = (i / lobes) * math.tau + float(rng.uniform(-0.25, 0.25))
        dist = spread * float(rng.uniform(0.42, 0.60))
        lx = fork[0] + math.cos(ang) * dist
        lz = fork[2] + math.sin(ang) * dist
        ly = crown_cy + float(rng.uniform(-0.35, 0.45))
        b_mid = ((fork[0] + lx) * 0.5, (fork[1] + ly) * 0.5 - 0.15, (fork[2] + lz) * 0.5)
        nb.tube("bark", [fork, b_mid, (lx, ly - spread * 0.20, lz)], [r_base * 0.46, r_base * 0.28, r_base * 0.14], segments=7)
        lr = spread * float(rng.uniform(0.50, 0.65))
        add_foliage_crown(nb, mat_key, (lx, ly, lz), (lr, lr * 0.62, lr), 42, 1.25, rng)

    add_foliage_crown(nb, mat_key, (fork[0], crown_cy + height * 0.10, fork[2]), (spread * 0.68, spread * 0.48, spread * 0.68), 54, 1.32, rng)


def add_royal_palm(
    nb: NodeBuilder,
    x: float,
    y: float,
    z: float,
    height: float,
    rng: np.random.Generator,
) -> None:
    """Curved royal palm with tapered ringed trunk, crownshaft, and 13 arched pinnate fronds."""
    bx = float(rng.uniform(-0.55, 0.55))
    bz = float(rng.uniform(-0.55, 0.55))
    pts = []
    rads = []
    steps = 6
    for i in range(steps + 1):
        t = i / steps
        pts.append((x + bx * (t * t), y - 0.05 + height * 0.86 * t, z + bz * (t * t)))
        rads.append(0.26 - 0.09 * t + (0.02 if i == 1 else 0.0))
    nb.tube("palm_trunk", pts, rads, segments=12)

    top = pts[-1]
    crown_y = top[1] + height * 0.11
    nb.tube("foliage_1", [top, (top[0], crown_y, top[2])], [0.18, 0.15], segments=10)

    # Arching ribbon fronds
    bucket = nb.bucket("palm_frond")
    fronds = 13
    for i in range(fronds):
        ang = (i / fronds) * math.tau + float(rng.uniform(-0.14, 0.14))
        dx, dz = math.cos(ang), math.sin(ang)
        sx, sz = -dz, dx
        length = float(rng.uniform(3.0, 3.7))
        lift = float(rng.uniform(0.75, 1.55)) - (0.65 if i % 3 == 0 else 0.0)
        segs = 6
        f_pos = []
        f_nor = []
        f_uv = []
        f_idx = []
        for s in range(segs + 1):
            t = s / segs
            fx = top[0] + dx * length * t
            fz = top[2] + dz * length * t
            fy = crown_y + lift * math.sin(t * math.pi * 0.55) - (t * t) * 1.95
            hw = 0.08 + 0.44 * math.sin(math.pi * min(1.0, t * 1.08))
            f_pos.append([fx - sx * hw, fy, fz - sz * hw])
            f_pos.append([fx + sx * hw, fy, fz + sz * hw])
            f_nor.append([dx * 0.25, 0.96, dz * 0.25])
            f_nor.append([dx * 0.25, 0.96, dz * 0.25])
            f_uv.append([t, 0.0])
            f_uv.append([t, 1.0])
            if s < segs:
                v0 = s * 2
                f_idx.extend([v0, v0 + 2, v0 + 3, v0, v0 + 3, v0 + 1])
        bucket.add_raw(
            np.asarray(f_pos, dtype=np.float32),
            np.asarray(f_nor, dtype=np.float32),
            np.asarray(f_idx, dtype=np.uint32),
            uv=np.asarray(f_uv, dtype=np.float32),
        )


def add_bench(nb: NodeBuilder, x: float, y: float, z: float, ry: float = 0.0) -> None:
    """Architectural slatted teak & graphite-steel outdoor bench with backrest."""
    ca, sa = math.cos(ry), math.sin(ry)

    def loc(lx: float, ly: float, lz: float, mat: str, w: float, h: float, d: float) -> None:
        wx = x + lx * ca + lz * sa
        wz = z - lx * sa + lz * ca
        nb.box(mat, w, h, d, wx, y + ly, wz, chamfer=0.008, ry=ry)

    for lx in (-0.72, 0.72):
        loc(lx, 0.0, 0.0, "graphite_metal", 0.06, 0.44, 0.50)
        loc(lx, 0.42, -0.21, "graphite_metal", 0.05, 0.40, 0.05)
    for sz in (-0.16, 0.0, 0.16):
        loc(0.0, 0.43, sz, "teak", 1.72, 0.045, 0.12)
    for by in (0.58, 0.73):
        loc(0.0, by, -0.22, "teak", 1.72, 0.04, 0.11)


def add_bollard_lamp(nb: NodeBuilder, x: float, y: float, z: float) -> None:
    """Architectural warm LED bollard lantern."""
    nb.lathe("graphite_metal", [(0.09, 0.0), (0.09, 0.06), (0.065, 0.08), (0.065, 0.62), (0.0, 0.62)], x, y, z, segments=14)
    nb.lathe("warm_luminaire", [(0.058, 0.62), (0.058, 0.80), (0.0, 0.80)], x, y, z, segments=14)
    nb.lathe("graphite_metal", [(0.0, 0.80), (0.085, 0.80), (0.085, 0.85), (0.0, 0.87)], x, y, z, segments=14)


def add_cafe_set(nb: NodeBuilder, x: float, y: float, z: float) -> None:
    """Outdoor circular teak dining table + 4 chairs for the Rear Refectory Verandah."""
    nb.lathe("graphite_metal", [(0.26, 0.0), (0.24, 0.04), (0.045, 0.06), (0.045, 0.72), (0.0, 0.72)], x, y, z, segments=16)
    nb.lathe("teak", [(0.0, 0.72), (0.58, 0.72), (0.58, 0.76), (0.0, 0.76)], x, y, z, segments=20)
    for ang in (0.0, math.pi * 0.5, math.pi, math.pi * 1.5):
        cx = x + math.cos(ang) * 0.82
        cz = z + math.sin(ang) * 0.82
        nb.box("teak", 0.42, 0.04, 0.42, cx, y + 0.44, cz, chamfer=0.008)
        nb.box("graphite_metal", 0.04, 0.44, 0.04, cx - 0.16, y, cz - 0.16, chamfer=0.004)
        nb.box("graphite_metal", 0.04, 0.44, 0.04, cx + 0.16, y, cz - 0.16, chamfer=0.004)
        nb.box("graphite_metal", 0.04, 0.44, 0.04, cx - 0.16, y, cz + 0.16, chamfer=0.004)
        nb.box("graphite_metal", 0.04, 0.44, 0.04, cx + 0.16, y, cz + 0.16, chamfer=0.004)
        bx = cx + math.cos(ang) * 0.18
        bz = cz + math.sin(ang) * 0.18
        nb.box("teak", 0.40 if abs(math.sin(ang)) > 0.5 else 0.05, 0.36, 0.05 if abs(math.sin(ang)) > 0.5 else 0.40, bx, y + 0.48, bz, chamfer=0.006)


# ---------------------------------------------------------------------------
# Node 1: Site_Landscape
# ---------------------------------------------------------------------------
def build_site_landscape(scene: GLBScene, rng: np.random.Generator) -> None:
    nb = scene.add_node("Site_Landscape")

    # Campus parcel lawn plinth (64m x 54m) + granite perimeter plinth border
    nb.box("granite", 64.4, 0.24, 54.4, 0.0, -0.24, 1.0, chamfer=0.04)
    nb.box("lawn", 63.6, 0.04, 53.6, 0.0, -0.02, 1.0, chamfer=0.01)

    # Arrival asphalt driveway + turning loop in South forecourt
    nb.span("asphalt", -19.5, 0.0, 15.6, 19.5, 0.03, 21.4, chamfer=0.005)
    nb.span("asphalt", -4.2, 0.0, 21.2, 4.2, 0.03, 27.6, chamfer=0.005)
    # Granite road kerbs
    nb.span("granite", -19.8, 0.0, 15.3, -4.4, 0.12, 15.6)
    nb.span("granite", 4.4, 0.0, 15.3, 19.8, 0.12, 15.6)
    nb.span("granite", -19.8, 0.0, 21.4, -4.4, 0.12, 21.7)
    nb.span("granite", 4.4, 0.0, 21.4, 19.8, 0.12, 21.7)

    # Perimeter sandstone garden promenade encircling all 4 sides of the building
    nb.span("pavers", -21.8, 0.01, -18.8, -18.6, 0.06, 15.3, chamfer=0.01)   # West promenade
    nb.span("pavers", 18.6, 0.01, -18.8, 21.8, 0.06, 15.3, chamfer=0.01)     # East promenade
    nb.span("pavers", -21.8, 0.01, -19.2, 21.8, 0.06, -15.6, chamfer=0.01)   # North / Rear garden promenade
    nb.span("pavers", -19.8, 0.01, 13.4, 19.8, 0.06, 15.4, chamfer=0.01)     # South forecourt pedestrian plaza

    # Main architectural granite building podium (y = 0.0 .. 0.60)
    nb.span("granite", -18.6, 0.0, -15.6, 18.6, PODIUM_H - 0.04, 13.5, chamfer=0.03)
    nb.span("pavers", -18.45, PODIUM_H - 0.04, -15.45, 18.45, PODIUM_H, 13.35, chamfer=0.015)

    # Ceremonial South Entrance Steps (4 wide granite risers) + Flanking Planters
    for step_i in range(4):
        y_top = (step_i + 1) * (PODIUM_H / 4.0)
        z_front = 15.2 - step_i * 0.44
        nb.span("granite", -4.4, 0.0, 13.4, 4.4, y_top, z_front, chamfer=0.015)
        nb.box("warm_luminaire", 8.2, 0.018, 0.03, 0.0, y_top - 0.03, z_front + 0.005, chamfer=0.002)
    for sx in (-5.1, 5.1):
        nb.box("travertine", 1.35, 0.72, 2.15, sx, 0.04, 14.3, chamfer=0.02)
        nb.box("soil", 1.05, 0.66, 1.85, sx, 0.06, 14.3, chamfer=0.005)
        add_foliage_crown(nb, "foliage_1", (sx, 0.92, 14.3), (0.65, 0.42, 0.92), 26, 0.58, rng)

    # Accessible ADA Wheelchair Ramp (West forecourt, x = -11.4..-5.8) + Stainless Handrails
    ramp_poly = [(-11.4, 0.05), (-5.8, 0.05), (-5.8, PODIUM_H), (-6.8, PODIUM_H)]
    nb.extrude("pavers", ramp_poly, 1.45, x=0.0, y=0.0, z=14.2)
    for rz in (13.55, 14.85):
        nb.tube("brushed_steel", [(-11.3, 0.95, rz), (-6.7, PODIUM_H + 0.92, rz), (-5.85, PODIUM_H + 0.92, rz)], [0.024, 0.024, 0.024], segments=8)
        for rx_p, ry_p in ((-11.2, 0.06), (-8.9, 0.31), (-6.7, PODIUM_H)):
            nb.box("brushed_steel", 0.04, 0.92, 0.04, rx_p, ry_p, rz, chamfer=0.004)

    # Rear Garden Granite Steps (leading down from Rear Dining Verandah to North Garden)
    for step_i in range(4):
        y_top = (step_i + 1) * (PODIUM_H / 4.0)
        z_back = -17.1 + step_i * 0.40
        nb.span("granite", -3.2, 0.0, z_back, 3.2, y_top, -15.4, chamfer=0.015)

    # Central Landscaped Courtyard (x in [-7.2, 7.2], z in [-4.0, 6.0], y = PODIUM_H)
    nb.span("lawn", -6.9, PODIUM_H, -3.8, -1.1, PODIUM_H + 0.03, 0.4, chamfer=0.005)
    nb.span("lawn", 1.1, PODIUM_H, -3.8, 6.9, PODIUM_H + 0.03, 0.4, chamfer=0.005)
    nb.span("lawn", -6.9, PODIUM_H, 2.0, -1.1, PODIUM_H + 0.03, 5.8, chamfer=0.005)
    nb.span("lawn", 1.1, PODIUM_H, 2.0, 6.9, PODIUM_H + 0.03, 5.8, chamfer=0.005)
    # Central sculptural circular stone planter & specimen courtyard tree
    nb.lathe("travertine", [(0.0, 0.0), (2.05, 0.0), (2.05, 0.48), (1.72, 0.48), (1.72, 0.08), (0.0, 0.08)], 0.0, PODIUM_H, 1.2, segments=24)
    nb.lathe("teak", [(1.70, 0.48), (2.14, 0.48), (2.14, 0.54), (1.70, 0.54)], 0.0, PODIUM_H, 1.2, segments=24)
    nb.lathe("soil", [(0.0, 0.08), (1.70, 0.08), (1.70, 0.42), (0.0, 0.42)], 0.0, PODIUM_H, 1.2, segments=20)
    add_shade_tree(nb, 0.0, PODIUM_H + 0.40, 1.2, height=6.4, spread=2.6, variant=2, rng=rng)

    for bx, bz, bry in ((-3.8, 1.2, 0.0), (3.8, 1.2, 0.0), (-3.8, -1.6, 0.0), (3.8, -1.6, 0.0)):
        add_bench(nb, bx, PODIUM_H, bz, ry=bry)
    for lx, lz in ((-1.35, -2.6), (1.35, -2.6), (-1.35, 4.4), (1.35, 4.4), (-5.6, 1.2), (5.6, 1.2)):
        add_bollard_lamp(nb, lx, PODIUM_H, lz)

    # Raised foundation planter beds along East, West, and Rear facades
    for side in (-1, 1):
        for pz_a, pz_b in ((-11.6, -3.6), (0.4, 10.6)):
            x_c = side * 17.35
            nb.box("travertine", 1.15, 0.46, pz_b - pz_a, x_c, PODIUM_H, (pz_a + pz_b) * 0.5, chamfer=0.02)
            nb.box("soil", 0.88, 0.40, pz_b - pz_a - 0.24, x_c, PODIUM_H + 0.02, (pz_a + pz_b) * 0.5, chamfer=0.005)
            n_sh = max(3, int((pz_b - pz_a) / 1.5))
            for k in range(n_sh):
                sz = pz_a + 0.65 + k * ((pz_b - pz_a - 1.3) / max(n_sh - 1, 1))
                add_foliage_crown(nb, f"foliage_{(k + 1) % 3}", (x_c, PODIUM_H + 0.64, sz), (0.52, 0.36, 0.60), 16, 0.52, rng)

    # Perimeter Compound Wall, Wrought-Iron Grilles & Monumental South Gateway
    gate_z = 23.4
    for px in list(np.linspace(-28.0, -5.0, 6)) + list(np.linspace(5.0, 28.0, 6)):
        nb.box("travertine", 0.62, 1.82, 0.62, float(px), 0.0, gate_z, chamfer=0.02)
        nb.box("granite", 0.74, 0.10, 0.74, float(px), 1.82, gate_z, chamfer=0.015)
    for seg_x0, seg_x1 in ((-28.0, -5.0), (5.0, 28.0)):
        nb.span("granite", seg_x0, 0.0, gate_z - 0.18, seg_x1, 0.62, gate_z + 0.18)
        nb.span("graphite_metal", seg_x0, 0.65, gate_z - 0.03, seg_x1, 0.70, gate_z + 0.03, chamfer=0.005)
        nb.span("graphite_metal", seg_x0, 1.58, gate_z - 0.03, seg_x1, 1.64, gate_z + 0.03, chamfer=0.005)
        for pk in np.arange(seg_x0 + 0.45, seg_x1 - 0.35, 0.32):
            nb.box("graphite_metal", 0.028, 0.96, 0.028, float(pk), 0.65, gate_z, chamfer=0.003)

    # Main Gate Pillars + Lantern Globes + Boom Barrier
    for gx in (-4.7, 4.7):
        nb.box("travertine", 0.95, 2.55, 0.95, gx, 0.0, gate_z, chamfer=0.03)
        nb.box("granite", 1.12, 0.14, 1.12, gx, 2.55, gate_z, chamfer=0.02)
        nb.box("champagne_metal", 0.62, 0.32, 0.05, gx, 1.55, gate_z + 0.49, chamfer=0.008)
        nb.lathe("warm_luminaire", [(0.0, 0.0), (0.20, 0.08), (0.24, 0.24), (0.18, 0.40), (0.0, 0.46)], gx, 2.69, gate_z, segments=16)

    # Boom barrier pedestal & arm
    nb.box("graphite_metal", 0.38, 1.05, 0.38, -3.85, 0.02, 22.1, chamfer=0.015)
    nb.box("champagne_metal", 3.4, 0.07, 0.05, -2.05, 0.92, 22.1, chamfer=0.008)

    # Security & Guard Pavilion (x = -7.6, z = 20.6)
    nb.box("granite", 3.6, 0.18, 3.0, -7.6, 0.0, 20.4, chamfer=0.02)
    nb.box("travertine", 3.1, 2.55, 2.5, -7.6, 0.18, 20.4, chamfer=0.025)
    nb.box("concrete", 4.1, 0.18, 3.4, -7.4, 2.73, 20.4, chamfer=0.025)
    nb.box("teak", 3.8, 0.03, 3.1, -7.4, 2.70, 20.4, chamfer=0.005)
    add_framed_window(nb, -7.6, 1.05, 21.66, 1.85, 1.25, "S", 0, mullions=2, chajja=False)
    add_framed_window(nb, -6.04, 1.05, 20.4, 1.55, 1.25, "E", 1, mullions=2, chajja=False)
    add_glazed_door(nb, -7.6, 0.18, 19.14, 0.98, 2.15, "N", 2, double_leaf=False)

    # Covered Two-Wheeler Pavilion with Sculpted Curved Barrel-Vault Canopy (East Forecourt)
    px_c, pz_c = 15.4, 18.4
    nb.box("pavers", 8.8, 0.08, 4.6, px_c, 0.0, pz_c, chamfer=0.015)
    # Barrel vault arch profile in XY extruded 8.6m along X (rotated ry = pi/2)
    arch_pts = []
    segs_a = 18
    for i in range(segs_a + 1):
        a = -0.58 + 1.16 * (i / segs_a)
        arch_pts.append((math.sin(a) * 3.8, math.cos(a) * 3.8 - 3.15))
    for i in range(segs_a, -1, -1):
        a = -0.58 + 1.16 * (i / segs_a)
        arch_pts.append((math.sin(a) * 3.94, math.cos(a) * 3.94 - 3.15))
    nb.extrude("graphite_metal", arch_pts, 8.6, x=px_c, y=2.35, z=pz_c, ry=math.pi * 0.5)
    for col_x in (px_c - 3.8, px_c, px_c + 3.8):
        for col_z in (pz_c - 1.9, pz_c + 1.9):
            nb.tube("graphite_metal", [(col_x, 0.08, col_z), (col_x, 2.48, col_z)], [0.075, 0.065], segments=10)
            nb.box("granite", 0.28, 0.12, 0.28, col_x, 0.08, col_z, chamfer=0.01)
    # Stainless cycle/scooter wheel racks
    for rk in range(8):
        rx = px_c - 3.15 + rk * 0.90
        nb.tube("brushed_steel", [(rx, 0.08, pz_c - 0.55), (rx, 0.58, pz_c - 0.32), (rx, 0.58, pz_c + 0.32), (rx, 0.08, pz_c + 0.55)], [0.024, 0.024, 0.024, 0.024], segments=8)

    # Garden Benches & Bollard Lamps along West, East, and Rear Gardens
    for bx, bz, bry in (
        (-20.2, -5.0, math.pi * 0.5),
        (-20.2, 5.0, math.pi * 0.5),
        (20.2, -5.0, -math.pi * 0.5),
        (20.2, 5.0, -math.pi * 0.5),
        (-8.5, -17.4, math.pi),
        (8.5, -17.4, math.pi),
    ):
        add_bench(nb, bx, 0.06, bz, ry=bry)

    for lx, lz in (
        (-4.6, 15.8), (4.6, 15.8), (-12.0, 15.2), (12.0, 15.2),
        (-19.0, 10.0), (-19.0, 0.0), (-19.0, -10.0),
        (19.0, 10.0), (19.0, 0.0), (19.0, -10.0),
        (-12.0, -16.2), (-4.0, -16.2), (4.0, -16.2), (12.0, -16.2),
    ):
        add_bollard_lamp(nb, lx, 0.05, lz)

    # 360-degree Botanical Landscaping: Broadleaf Shade Trees & Royal Palms
    tree_specs = [
        (-25.5, 16.5, 8.8, 3.5, 0),
        (-26.0, 5.5, 8.2, 3.2, 1),
        (-25.2, -6.5, 9.2, 3.6, 2),
        (-23.5, -18.5, 8.6, 3.4, 0),
        (-15.5, -21.5, 8.4, 3.3, 1),
        (-7.4, -22.4, 8.6, 3.2, 2),
        (7.4, -22.4, 8.6, 3.2, 2),
        (15.5, -21.5, 8.5, 3.3, 0),
        (23.8, -18.2, 8.8, 3.5, 1),
        (25.6, -6.2, 9.0, 3.5, 2),
        (26.0, 5.8, 8.3, 3.2, 0),
        (25.2, 16.8, 8.6, 3.3, 1),
    ]
    for tx_t, tz_t, th, tsp, tvar in tree_specs:
        add_shade_tree(nb, tx_t, 0.0, tz_t, height=th, spread=tsp, variant=tvar, rng=rng)

    for px_p, pz_p, ph in (
        (-15.2, 22.0, 10.4),
        (-10.8, 22.2, 9.8),
        (9.8, 22.2, 10.1),
        (21.8, 21.8, 10.6),
    ):
        add_royal_palm(nb, px_p, 0.0, pz_p, height=ph, rng=rng)


# ---------------------------------------------------------------------------
# Node 2: Floor_0 (Ground Floor — Arrival, Reception, Refectory & Dormitories)
# ---------------------------------------------------------------------------
def build_ground_floor(scene: GLBScene) -> None:
    nb = scene.add_node("Floor_0")
    y0 = F0_Y
    H = F0_H

    # Interior finished floor slab across West Wing, East Wing, North Refectory, and South Reception
    nb.span("pavers", -16.4, y0, -12.2, -7.4, y0 + 0.14, 11.4)
    nb.span("pavers", 7.4, y0, -12.2, 16.4, y0 + 0.14, 11.4)
    nb.span("pavers", -7.4, y0, -12.2, 7.4, y0 + 0.14, -4.2)
    nb.span("pavers", -7.4, y0, 6.2, 7.4, y0 + 0.14, 11.0)

    # Main structural enclosure & interior room cross-walls (West & East Wings)
    for s in (-1, 1):
        xa, xb = (s * 7.4, s * 16.4)
        x_min, x_max = min(xa, xb), max(xa, xb)
        # Granite base plinth skirt + stucco structural mass (with inner gallery setback)
        gal_min = min(s * 9.05, s * 16.35)
        gal_max = max(s * 9.05, s * 16.35)
        nb.span("granite", gal_min, y0 + 0.14, -12.15, gal_max, y0 + 0.50, 11.35)
        nb.span("stucco", gal_min, y0 + 0.50, -12.10, gal_max, y0 + H - 0.24, 11.30)

        # Travertine Structural Corner & Bay Pilaster Piers along Outer Side, Front & Rear
        side_face = "W" if s < 0 else "E"
        inward_face = "E" if s < 0 else "W"
        x_outer = s * 16.35
        x_inner = s * 9.05

        for pz in (-12.0, -7.6, -3.3, 0.1, 3.9, 7.7, 11.2):
            nb.box("travertine", 0.55, H - 0.10, 0.62, x_outer, y0 + 0.10, pz, chamfer=0.02)

        # Ground-floor outer bedroom bays (4 window bays + 1 external staircase tower at z = -1.6)
        for b_i, wz in enumerate((-9.8, -5.45, 2.0, 5.8, 9.45)):
            add_framed_window(
                nb, x_outer, y0 + 1.02, wz, 2.15, 2.05, side_face, b_i,
                mullions=2, louver_side=1 if b_i % 2 == 0 else -1,
            )

        # Projecting Glass-and-Travertine External Staircase Tower + Side Fire-Exit Door
        add_stair_flight(nb, s, y0, H)
        add_glazed_door(nb, s * 17.35, y0 + 0.12, 0.0, 1.15, 2.25, "S", 3, double_leaf=False)
        nb.box("graphite_metal", 1.55, 0.08, 0.95, s * 17.35, y0 + 2.48, 0.45, chamfer=0.01)

        # Rainwater downpipes on side-rear corner
        nb.tube("graphite_metal", [(x_outer + s * 0.18, y0, -11.4), (x_outer + s * 0.18, y0 + H, -11.4)], [0.048, 0.048], segments=8)

        # Front (South, z = +11.30) & Rear (North, z = -12.10) Gable End Facades of West/East Wings
        for gx_off in (-2.0, 2.0):
            nb.box("travertine", 0.62, H - 0.10, 0.55, (x_min + x_max) * 0.5 + gx_off * 1.8, y0 + 0.10, 11.28, chamfer=0.02)
            nb.box("travertine", 0.62, H - 0.10, 0.55, (x_min + x_max) * 0.5 + gx_off * 1.8, y0 + 0.10, -12.08, chamfer=0.02)

        add_framed_window(nb, s * 12.7, y0 + 1.02, 11.32, 3.2, 2.10, "S", 1 if s < 0 else 2, mullions=3, louver_side=s)
        add_framed_window(nb, s * 12.7, y0 + 1.02, -12.12, 3.1, 2.05, "N", 4 if s < 0 else 5, mullions=3, louver_side=-s)

        # Courtyard-facing Covered Cloister Arcade (columns at x = s * 7.55)
        for az in (-3.8, -1.3, 1.2, 3.7, 6.0):
            nb.box("granite", 0.56, 0.34, 0.56, s * 7.58, y0 + 0.14, az, chamfer=0.015)
            nb.box("travertine", 0.46, H - 0.72, 0.46, s * 7.58, y0 + 0.48, az, chamfer=0.02)
            nb.box("concrete", 0.58, 0.24, 0.58, s * 7.58, y0 + H - 0.48, az, chamfer=0.015)
        # Cloister arcade lintel beam
        nb.span("travertine", min(s * 7.32, s * 7.84), y0 + H - 0.64, -4.2, max(s * 7.32, s * 7.84), y0 + H - 0.24, 6.2)
        # Inner courtyard gallery doors & windows
        for d_i, dz in enumerate((-2.55, 2.45)):
            add_glazed_door(nb, x_inner, y0 + 0.14, dz, 1.35, 2.35, inward_face, d_i + 2, double_leaf=True)
        add_framed_window(nb, x_inner, y0 + 1.02, -0.05, 1.95, 1.85, inward_face, 6, mullions=2, chajja=False)

    # North Refectory / Dining Wing (x in [-7.4, 7.4], z in [-12.15, -4.2])
    nb.span("granite", -7.4, y0 + 0.14, -12.15, 7.4, y0 + 0.50, -4.25)
    nb.span("stucco_warm", -7.4, y0 + 0.50, -12.10, 7.4, y0 + H - 0.24, -4.30)
    # Courtyard-facing Refectory Glazing & Doors (z = -4.30, facing South into courtyard)
    for rx_i, rx in enumerate((-4.6, 0.0, 4.6)):
        if rx_i == 1:
            add_glazed_door(nb, rx, y0 + 0.14, -4.28, 2.45, 2.65, "S", 0, double_leaf=True, gold_handles=True)
        else:
            add_framed_window(nb, rx, y0 + 0.85, -4.28, 2.85, 2.20, "S", rx_i + 1, mullions=3, chajja=False)

    # Rear Elevation (North, z = -12.12): 4 French Dining Doors + Covered Rear Dining Verandah!
    for fd_i, fx in enumerate((-5.2, -1.75, 1.75, 5.2)):
        add_glazed_door(nb, fx, y0 + 0.14, -12.12, 2.05, 2.68, "N", fd_i % 6, double_leaf=True, gold_handles=True)

    # Covered Rear Dining Verandah Loggia (z = -12.15 .. -15.10)
    nb.span("pavers", -7.6, y0, -15.2, 7.6, y0 + 0.15, -12.15)
    nb.span("concrete", -7.8, y0 + H - 0.34, -15.25, 7.8, y0 + H - 0.08, -12.1)
    nb.span("teak", -7.5, y0 + H - 0.38, -14.95, 7.5, y0 + H - 0.34, -12.2)
    for vx in (-7.2, -4.3, -1.8, 1.8, 4.3, 7.2):
        nb.box("granite", 0.54, 0.34, 0.54, vx, y0 + 0.15, -14.85, chamfer=0.015)
        nb.box("travertine", 0.44, H - 0.86, 0.44, vx, y0 + 0.49, -14.85, chamfer=0.02)
        nb.box("warm_luminaire", 0.24, 0.03, 0.24, vx, y0 + H - 0.40, -13.6, chamfer=0.004)
    # Verandah terrace balustrades (leaving central stair opening x in [-1.8, 1.8])
    for seg_a, seg_b in ((-7.0, -2.0), (2.0, 7.0)):
        mid_x = (seg_a + seg_b) * 0.5
        w_seg = seg_b - seg_a
        nb.box("balustrade_glass", w_seg, 0.88, 0.025, mid_x, y0 + 0.22, -14.85, chamfer=0.002)
        nb.box("champagne_metal", w_seg + 0.1, 0.042, 0.06, mid_x, y0 + 1.12, -14.85, chamfer=0.008)
    # Outdoor café tables & chairs on Rear Dining Verandah
    for tx_c in (-5.5, -3.1, 3.1, 5.5):
        add_cafe_set(nb, tx_c, y0 + 0.15, -13.55)

    # Rear North-East Kitchen / Laundry Service Vestibule (x = 9.4..13.0, z = -12.1..-13.9)
    nb.span("concrete", 9.2, y0 + 2.65, -13.9, 13.0, y0 + 2.82, -12.1)
    add_glazed_door(nb, 10.4, y0 + 0.14, -12.14, 1.45, 2.35, "N", 5, double_leaf=True)
    add_louver_panel(nb, 12.2, y0 + 0.85, -12.14, 1.35, 1.55, "N")

    # South Arrival Reception Pavilion (x in [-7.4, 7.4], z in [6.2, 11.0])
    # Left (Warden Suite) & Right (Visitor Concierge) volumes framing a central glazed Arrival Foyer!
    for s in (-1, 1):
        x0_r, x1_r = min(s * 2.3, s * 7.4), max(s * 2.3, s * 7.4)
        nb.span("granite", x0_r, y0 + 0.14, 6.2, x1_r, y0 + 0.50, 11.0)
        nb.span("travertine", x0_r, y0 + 0.50, 6.25, x1_r, y0 + H - 0.24, 10.95)
        add_framed_window(nb, s * 4.9, y0 + 0.92, 10.98, 2.85, 2.15, "S", 0 if s < 0 else 1, mullions=3, chajja=False)
        add_framed_window(nb, s * 4.9, y0 + 0.92, 6.22, 2.65, 2.05, "N", 2, mullions=2, chajja=False)

    # Central Double-Transom Glazed Main Entrance Portal (x in [-2.3, 2.3])
    nb.span("travertine", -2.5, y0 + 3.05, 6.2, 2.5, y0 + H - 0.24, 11.0)
    add_glazed_door(nb, 0.0, y0 + 0.14, 10.92, 3.20, 2.88, "S", 0, double_leaf=True, gold_handles=True)
    add_glazed_door(nb, 0.0, y0 + 0.14, 6.28, 2.80, 2.75, "N", 1, double_leaf=True, gold_handles=True)

    # Grand Cantilevered Porte-Cochere Canopy (x in [-6.4, 6.4], z in [10.8, 15.1])
    nb.span("concrete", -6.4, y0 + H - 0.32, 10.8, 6.4, y0 + H + 0.08, 15.1, chamfer=0.03)
    nb.span("graphite_metal", -6.48, y0 + H - 0.18, 10.78, 6.48, y0 + H + 0.12, 15.16, chamfer=0.02)
    nb.span("teak", -6.1, y0 + H - 0.36, 11.0, 6.1, y0 + H - 0.32, 14.85, chamfer=0.008)
    # Recessed linear & spot soffit luminaires under Porte-Cochere
    for lx in (-4.0, -1.4, 1.4, 4.0):
        for lz in (12.1, 13.9):
            nb.lathe("warm_luminaire", [(0.0, 0.0), (0.14, 0.0), (0.14, 0.03), (0.0, 0.03)], lx, y0 + H - 0.39, lz, segments=14)
    # Tapered Architectural V-Strut Columns on Granite Plinths
    for side in (-1, 1):
        base_x = side * 4.45
        nb.box("granite", 0.72, 0.32, 0.72, base_x, y0, 14.35, chamfer=0.02)
        nb.tube("graphite_metal", [(base_x, y0 + 0.32, 14.35), (base_x - side * 0.55, y0 + H - 0.34, 14.55)], [0.11, 0.085], segments=12)
        nb.tube("graphite_metal", [(base_x, y0 + 0.32, 14.35), (base_x + side * 0.45, y0 + H - 0.34, 12.65)], [0.11, 0.085], segments=12)

    # Architectural Fascia Crest & Brushed Champagne-Gold Signboard above Porte-Cochere
    nb.box("travertine", 8.6, 0.82, 0.38, 0.0, y0 + H + 0.12, 14.85, chamfer=0.02)
    nb.box("champagne_metal", 8.24, 0.045, 0.10, 0.0, y0 + H + 0.19, 15.05, chamfer=0.006)
    nb.box("champagne_metal", 8.24, 0.045, 0.10, 0.0, y0 + H + 0.82, 15.05, chamfer=0.006)
    nb.quad("fascia_sign", 8.12, 0.58, 0.0, y0 + H + 0.53, 15.06, ry=0.0)

    # Continuous Ground-Floor Ceiling / First-Floor Podium Slab Band around entire building
    nb.span("concrete", -16.65, y0 + H - 0.24, -12.45, -7.25, y0 + H, 11.65, chamfer=0.025)
    nb.span("concrete", 7.25, y0 + H - 0.24, -12.45, 16.65, y0 + H, 11.65, chamfer=0.025)
    nb.span("concrete", -7.45, y0 + H - 0.24, -12.45, 7.45, y0 + H, -4.05, chamfer=0.025)
    nb.span("concrete", -7.45, y0 + H - 0.24, 6.05, 7.45, y0 + H, 11.20, chamfer=0.025)


# ---------------------------------------------------------------------------
# Nodes 3..5: Floor_1, Floor_2, Floor_3 (Upper Residential Floors)
# ---------------------------------------------------------------------------
def build_upper_floor(scene: GLBScene, level: int, rng: np.random.Generator) -> None:
    """
    Build Floor_1 (level=1), Floor_2 (level=2), or Floor_3 (level=3).
    Includes complete interior floor plates, room partitions, gallery corridors,
    4-sided elevations, projecting cantilevered balconies, teak brise-soleil screens,
    external glass staircase towers, and AC service louver niches.
    """
    nb = scene.add_node(f"Floor_{level}")
    y0 = F1_Y + (level - 1) * F_UPPER_H
    H = F_UPPER_H
    seed_off = level * 3

    # 1. Floor-1 South Resident Landscaped Sun-Terrace (on top of Ground Reception, y = 4.40)
    if level == 1:
        nb.span("pavers", -7.3, y0, 6.15, 7.3, y0 + 0.12, 11.05, chamfer=0.015)
        # Front (South) & Courtyard (North) glass terrace railings
        nb.box("balustrade_glass", 14.2, 0.96, 0.025, 0.0, y0 + 0.16, 10.95, chamfer=0.002)
        nb.box("champagne_metal", 14.4, 0.045, 0.065, 0.0, y0 + 1.14, 10.95, chamfer=0.008)
        nb.box("balustrade_glass", 14.2, 0.96, 0.025, 0.0, y0 + 0.16, 6.25, chamfer=0.002)
        nb.box("champagne_metal", 14.4, 0.045, 0.065, 0.0, y0 + 1.14, 6.25, chamfer=0.008)
        for p_x in (-5.6, -1.9, 1.9, 5.6):
            nb.box("graphite_metal", 0.05, 1.02, 0.05, p_x, y0 + 0.12, 10.95, chamfer=0.006)
            nb.box("graphite_metal", 0.05, 1.02, 0.05, p_x, y0 + 0.12, 6.25, chamfer=0.006)
        for bx in (-3.6, 3.6):
            add_bench(nb, bx, y0 + 0.12, 8.6, ry=0.0)
        for sx in (-6.2, 6.2):
            nb.box("travertine", 1.25, 0.56, 3.2, sx, y0 + 0.12, 8.6, chamfer=0.02)
            nb.box("soil", 0.96, 0.50, 2.9, sx, y0 + 0.14, 8.6, chamfer=0.005)
            add_foliage_crown(nb, "foliage_2", (sx, y0 + 0.85, 8.6), (0.58, 0.38, 1.25), 22, 0.55, rng)

    # 2. West & East Residential Wings (x in [-16.4..-7.4] and [+7.4..+16.4], z in [-12.2..+11.4])
    for s in (-1, 1):
        side_face = "W" if s < 0 else "E"
        inward_face = "E" if s < 0 else "W"
        x_outer = s * 16.35
        x_room_in = s * 9.10
        x_gal_edge = s * 7.45
        r_min, r_max = min(x_room_in, x_outer), max(x_room_in, x_outer)
        g_min, g_max = min(x_gal_edge, x_outer), max(x_gal_edge, x_outer)

        # Interior floor finish across room + gallery corridor
        nb.span("teak", r_min, y0, -12.15, r_max, y0 + 0.12, 11.35)
        nb.span("pavers", min(x_gal_edge, x_room_in), y0, -12.15, max(x_gal_edge, x_room_in), y0 + 0.12, 11.35)

        # Structural room enclosure + interior cross-partition walls (visible when upper floors cutaway!)
        nb.span("stucco", r_min, y0 + 0.12, -12.10, r_max, y0 + H - 0.24, -11.82)
        nb.span("stucco", r_min, y0 + 0.12, 11.02, r_max, y0 + H - 0.24, 11.30)
        nb.span("stucco", r_min, y0 + 0.12, -12.10, r_min + 0.26, y0 + H - 0.24, 11.30)
        nb.span("stucco", r_max - 0.26, y0 + 0.12, -12.10, r_max, y0 + H - 0.24, 11.30)
        for part_z in (-7.6, -3.3, 0.1, 3.9, 7.7):
            nb.span("stucco_warm", r_min + 0.24, y0 + 0.12, part_z - 0.11, r_max - 0.24, y0 + H - 0.24, part_z + 0.11)

        # Travertine Structural Piers on Outer Side Elevation
        for pz in (-12.0, -7.6, -3.3, 0.1, 3.9, 7.7, 11.2):
            nb.box("travertine", 0.55, H - 0.20, 0.62, x_outer, y0 + 0.04, pz, chamfer=0.02)

        # 4 Side Residential Bays (Cantilevered Balconies + Windows + AC Louver Niches!) + 1 Stair Tower
        side_bays = [
            (-9.8, True, 0),
            (-5.45, False, 1),
            (2.0, True, 2),
            (5.8, False, 3),
            (9.45, True, 4),
        ]
        for b_z, has_balc, idx_b in side_bays:
            if has_balc:
                scr = 1 if (level + idx_b) % 2 == 0 else -1
                add_balcony(nb, x_outer, y0, b_z, 2.85, 1.25, side_face, seed_off + idx_b, screen_side=scr)
            else:
                add_framed_window(nb, x_outer, y0 + 0.90, b_z - 0.45, 2.05, 1.85, side_face, seed_off + idx_b, mullions=2)
                add_louver_panel(nb, x_outer, y0 + 0.90, b_z + 1.15, 0.88, 1.85, side_face)

        # Continuing External Glass-and-Travertine Staircase Tower + Rainwater Downpipes
        add_stair_flight(nb, s, y0, H)
        nb.tube("graphite_metal", [(x_outer + s * 0.18, y0, -11.4), (x_outer + s * 0.18, y0 + H, -11.4)], [0.048, 0.048], segments=8)

        # Front (South, z = +11.30) Wing Gable Facade — Wide Luxury Cantilevered Balcony + Teak Screen!
        for gx_off in (-3.8, 3.8):
            nb.box("travertine", 0.64, H - 0.20, 0.56, s * 11.9 + gx_off, y0 + 0.04, 11.28, chamfer=0.02)
        scr_front = s if level % 2 == 1 else -s
        add_balcony(nb, s * 11.9, y0, 11.32, 5.4, 1.45, "S", seed_off + (1 if s < 0 else 2), screen_side=scr_front)

        # Rear (North, z = -12.10) Wing Gable Facade — Rear Bedroom Balconies + Travertine Piers!
        for gx_off in (-3.8, 3.8):
            nb.box("travertine", 0.64, H - 0.20, 0.56, s * 11.9 + gx_off, y0 + 0.04, -12.08, chamfer=0.02)
        add_balcony(nb, s * 11.9, y0, -12.12, 4.6, 1.25, "N", seed_off + (4 if s < 0 else 5), screen_side=-scr_front)

        # Inner Courtyard Gallery Corridor (Balustrade, Columns & Room Doors along x = x_room_in)
        gal_len = 15.6  # z from -4.2 to +11.4
        gal_cz = 3.6
        nb.box("balustrade_glass", 0.025, 0.94, gal_len - 0.4, x_gal_edge, y0 + 0.16, gal_cz, chamfer=0.002)
        nb.box("champagne_metal", 0.06, 0.042, gal_len - 0.2, x_gal_edge, y0 + 1.12, gal_cz, chamfer=0.008)
        for col_z in (-3.8, -0.2, 3.6, 7.4, 11.0):
            nb.box("travertine", 0.34, H - 0.34, 0.34, x_gal_edge, y0 + 0.12, col_z, chamfer=0.015)
        for rm_z in (-5.6, -1.8, 2.0, 5.8, 9.4):
            # Room entrance timber door with transom along inner corridor
            nb.box("teak", 0.08, 2.15, 0.98, x_room_in, y0 + 0.12, rm_z, chamfer=0.008)
            nb.box("champagne_metal", 0.10, 0.12, 0.20, x_room_in, y0 + 1.55, rm_z, chamfer=0.004)

        # Ceiling / Next-Floor Slab Band for this wing
        nb.span("concrete", g_min - 0.25, y0 + H - 0.24, -12.45, g_max + 0.25, y0 + H, 11.65, chamfer=0.025)

    # 3. North Connecting Academic & Residential Wing (x in [-7.4, 7.4], z in [-12.15, -4.2])
    nb.span("teak", -7.4, y0, -12.10, 7.4, y0 + 0.12, -5.85)
    nb.span("pavers", -7.4, y0, -5.85, 7.4, y0 + 0.12, -4.20)
    nb.span("stucco_warm", -7.4, y0 + 0.12, -12.10, 7.4, y0 + H - 0.24, -5.85)

    # Courtyard Gallery Corridor along North Wing (z = -4.25, facing South into courtyard)
    nb.box("balustrade_glass", 14.4, 0.94, 0.025, 0.0, y0 + 0.16, -4.25, chamfer=0.002)
    nb.box("champagne_metal", 14.6, 0.042, 0.06, 0.0, y0 + 1.12, -4.25, chamfer=0.008)
    for col_x in (-4.8, -1.6, 1.6, 4.8):
        nb.box("travertine", 0.34, H - 0.34, 0.34, col_x, y0 + 0.12, -4.28, chamfer=0.015)
    for win_x in (-4.6, 0.0, 4.6):
        add_framed_window(nb, win_x, y0 + 0.90, -5.84, 2.45, 1.85, "S", seed_off + 2, mullions=2, chajja=False)

    # Rear Elevation (North, z = -12.12) of Central Wing:
    if level in (1, 2):
        # Panoramic 3-bay Study Hall / Academic Gallery Windows with Chajjas, Juliet Balustrades & Teak Fins
        for p_x in (-7.2, -2.4, 2.4, 7.2):
            nb.box("travertine", 0.56, H - 0.20, 0.56, p_x, y0 + 0.04, -12.10, chamfer=0.02)
        for b_i, wx in enumerate((-4.8, 0.0, 4.8)):
            add_framed_window(nb, wx, y0 + 0.62, -12.12, 3.55, 2.18, "N", seed_off + b_i, mullions=3, chajja=True)
            # Juliet balcony metal & glass guard
            nb.box("balustrade_glass", 3.50, 0.78, 0.025, wx, y0 + 0.64, -12.32, chamfer=0.002)
            nb.box("champagne_metal", 3.60, 0.04, 0.055, wx, y0 + 1.44, -12.32, chamfer=0.006)
    else:
        # Level 3: Continuous Executive Private-Suite North Loggia Balcony!
        add_balcony(nb, 0.0, y0, -12.12, 12.6, 1.35, "N", seed_off + 6, screen_side=0)
        for lx in (-4.2, 4.2):
            add_glazed_door(nb, lx, y0 + 0.22, -12.12, 2.15, 2.32, "N", seed_off + 7, double_leaf=True)

    nb.span("concrete", -7.45, y0 + H - 0.24, -12.45, 7.45, y0 + H, -4.05, chamfer=0.025)


# ---------------------------------------------------------------------------
# Node 6: Roof_Terrace
# ---------------------------------------------------------------------------
def build_roof_terrace(scene: GLBScene, rng: np.random.Generator) -> None:
    nb = scene.add_node("Roof_Terrace")
    y0 = ROOF_Y

    # Projecting Architectural Roof Cornice Overhang + Paver Terrace Deck
    nb.span("concrete", -16.85, y0, -12.65, -7.15, y0 + 0.30, 11.85, chamfer=0.03)
    nb.span("concrete", 7.15, y0, -12.65, 16.85, y0 + 0.30, 11.85, chamfer=0.03)
    nb.span("concrete", -7.45, y0, -12.65, 7.45, y0 + 0.30, -3.95, chamfer=0.03)

    nb.span("pavers", -16.1, y0 + 0.30, -11.9, -7.7, y0 + 0.36, 11.1)
    nb.span("pavers", 7.7, y0 + 0.30, -11.9, 16.1, y0 + 0.36, 11.1)
    nb.span("pavers", -7.7, y0 + 0.30, -11.9, 7.7, y0 + 0.36, -4.5)

    # 1.05m Perimeter Parapet Walls with Honed Dark Granite Coping Stones (all 360° edges!)
    par_h = 0.98
    y_p = y0 + 0.30

    def parapet_run(x0: float, z0: float, x1: float, z1: float) -> None:
        nb.span("stucco", x0, y_p, z0, x1, y_p + par_h, z1, chamfer=0.015)
        nb.span("granite", x0 - 0.05, y_p + par_h, z0 - 0.05, x1 + 0.05, y_p + par_h + 0.09, z1 + 0.05, chamfer=0.018)

    # Outer West, East, South Gables, North Rear, and Inner Courtyard Parapets
    parapet_run(-16.55, -12.35, -16.20, 11.55)
    parapet_run(16.20, -12.35, 16.55, 11.55)
    parapet_run(-16.55, 11.20, -7.35, 11.55)
    parapet_run(7.35, 11.20, 16.55, 11.55)
    parapet_run(-16.55, -12.35, 16.55, -12.00)
    parapet_run(-7.70, -4.55, -7.35, 11.55)
    parapet_run(7.35, -4.55, 7.70, 11.55)
    parapet_run(-7.70, -4.55, 7.70, -4.20)

    # West & East Staircase Bulkhead / Lift Machine Overrun Pavilions
    for s in (-1, 1):
        inward = "E" if s < 0 else "W"
        bx0, bx1 = min(s * 14.9, s * 18.35), max(s * 14.9, s * 18.35)
        nb.span("travertine", bx0, y0, -3.20, bx1, y0 + 2.85, 0.0, chamfer=0.025)
        nb.span("concrete", bx0 - 0.22, y0 + 2.85, -3.42, bx1 + 0.22, y0 + 3.05, 0.22, chamfer=0.025)
        add_glazed_door(nb, s * 14.9, y_p + 0.06, -1.6, 1.05, 2.15, inward, 3, double_leaf=False)
        add_louver_panel(nb, s * 18.35, y0 + 1.25, -1.6, 1.65, 1.15, "W" if s < 0 else "E")

    # Central North Rooftop Student Pergola Lounge (x in [-5.4, 5.4], z in [-10.8, -5.4])
    py = y_p + 0.06
    for px in (-5.2, -1.75, 1.75, 5.2):
        for pz in (-10.6, -5.6):
            nb.box("graphite_metal", 0.16, 2.65, 0.16, px, py, pz, chamfer=0.01)
        nb.box("graphite_metal", 0.16, 0.18, 5.3, px, py + 2.65, -8.1, chamfer=0.01)
    for rx in np.linspace(-5.4, 5.4, 17):
        nb.box("teak", 0.09, 0.16, 5.6, float(rx), py + 2.83, -8.1, chamfer=0.008)
    for bx in (-3.4, 0.0, 3.4):
        add_bench(nb, bx, py, -9.4, ry=0.0)
    for sx in (-4.8, 4.8):
        nb.box("travertine", 0.95, 0.55, 2.6, sx, py, -8.1, chamfer=0.018)
        nb.box("soil", 0.72, 0.48, 2.35, sx, py + 0.02, -8.1, chamfer=0.005)
        add_foliage_crown(nb, "foliage_0", (sx, py + 0.76, -8.1), (0.48, 0.34, 1.05), 18, 0.48, rng)

    # Solar PV Array on West Wing Roof (2 rows x 7 tilted monocrystalline panels facing South)
    for row_z in (2.2, 6.4):
        nb.box("brushed_steel", 6.8, 0.08, 0.08, -11.9, py + 0.25, row_z + 0.85, chamfer=0.005)
        nb.box("brushed_steel", 6.8, 0.08, 0.08, -11.9, py + 0.78, row_z - 0.65, chamfer=0.005)
        for leg_x in (-15.0, -11.9, -8.8):
            nb.box("brushed_steel", 0.07, 0.26, 0.07, leg_x, py, row_z + 0.85, chamfer=0.004)
            nb.box("brushed_steel", 0.07, 0.79, 0.07, leg_x, py, row_z - 0.65, chamfer=0.004)
        for p_i in range(6):
            px_s = -14.65 + p_i * 1.10
            nb.box("brushed_steel", 1.02, 0.045, 1.72, px_s, py + 0.52, row_z + 0.10, chamfer=0.006, rx=0.33)
            nb.quad("solar_glass", 0.96, 1.66, px_s, py + 0.555, row_z + 0.11, rx=-math.pi * 0.5 + 0.33)

    # Dual Elevated Cylindrical Domestic Water Storage Tanks on East Wing Rear Roof
    nb.span("concrete", 9.6, py, -10.4, 14.2, py + 0.55, -6.2, chamfer=0.02)
    tank_prof = [
        (0.0, 0.0), (1.05, 0.0), (1.08, 0.08), (1.05, 0.45), (1.08, 0.50),
        (1.05, 1.15), (1.08, 1.20), (1.05, 1.75), (0.92, 1.92), (0.32, 2.02), (0.32, 2.14), (0.0, 2.14),
    ]
    for tx_w in (10.85, 13.05):
        nb.lathe("water_tank", tank_prof, tx_w, py + 0.55, -8.3, segments=22)
    # Screened architectural louver enclosure around tanks
    for f_side, f_cx, f_cz, fw in (("S", 11.9, -5.95, 4.8), ("W", 9.45, -8.3, 4.6)):
        add_louver_panel(nb, f_cx, py + 0.15, f_cz, fw, 1.55, f_side)


def generate_building() -> dict:
    t0 = time.perf_counter()
    rng = np.random.default_rng(2026)
    scene = GLBScene()
    register_materials(scene)

    build_site_landscape(scene, rng)
    build_ground_floor(scene)
    for lvl in (1, 2, 3):
        build_upper_floor(scene, lvl, rng)
    build_roof_terrace(scene, rng)

    # Embedded 3D building hotspot anchors (attached directly to the East Wing South-Courtyard corner piers)
    scene.add_anchor("Anchor_Floor_0", (9.2, F0_Y + F0_H * 0.52, 11.5))
    scene.add_anchor("Anchor_Floor_1", (9.2, F1_Y + F_UPPER_H * 0.52, 11.5))
    scene.add_anchor("Anchor_Floor_2", (9.2, F2_Y + F_UPPER_H * 0.52, 11.5))
    scene.add_anchor("Anchor_Floor_3", (9.2, F3_Y + F_UPPER_H * 0.52, 11.5))

    out_file = ROOT / "public" / "assets" / "3d" / "building" / "abc-student-hostel.glb"
    stats = scene.save_glb(out_file)
    stats["seconds"] = round(time.perf_counter() - t0, 2)
    return stats


if __name__ == "__main__":
    info = generate_building()
    print("Generated GLB:", info)
