"""
Generate Four Detailed Realistic 3D Facility Environments (.glb)
================================================================
Outputs:
  1. public/assets/3d/facilities/dining-hall.glb
  2. public/assets/3d/facilities/study-room.glb
  3. public/assets/3d/facilities/common-lounge.glb
  4. public/assets/3d/facilities/landscaped-courtyard.glb
"""
from __future__ import annotations

import math
import sys
import time
from pathlib import Path
import numpy as np

ROOT = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ROOT / "scripts"))

from glb_toolkit import GLBScene, NodeBuilder  # noqa: E402
from interior_kit import (  # noqa: E402
    add_bookcase,
    add_ceiling_fan,
    add_ergonomic_chair,
    add_foliage_lobe,
    add_framed_wall_art,
    add_interior_window_with_curtains,
    add_lounge_armchair,
    add_panel_door,
    add_pendant_light,
    add_potted_plant,
    add_study_desk,
    build_enclosed_room_shell,
    register_interior_materials,
)


# ---------------------------------------------------------------------------
# 1. DINING HALL (13.6m x 9.8m x 3.7m)
# ---------------------------------------------------------------------------
def build_dining_hall() -> dict:
    scene = GLBScene()
    register_interior_materials(scene)
    W, D, H = 13.6, 9.8, 3.70
    hw, hd = W * 0.5, D * 0.5

    nodes = build_enclosed_room_shell(
        scene, W, D, H,
        floor_mat="limestone_floor",
        wall_mat="plaster",
        wainscot_h=1.05,
        wainscot_mat="travertine",
    )
    core, w_n, w_s, w_w, w_e, ceil = nodes["core"], nodes["N"], nodes["S"], nodes["W"], nodes["E"], nodes["ceiling"]

    # Acoustic timber ceiling slats inside coffer + 6 warm brass dome pendants + 4 ceiling fans
    for sx in np.linspace(-4.8, 4.8, 17):
        ceil.box("teak", 0.07, 0.10, D - 1.4, float(sx), H - 0.12, 0.0, chamfer=0.006)
    for px in (-2.6, 1.4, 4.4):
        for pz in (-2.2, 2.2):
            add_pendant_light(ceil, px, H, pz, drop=0.82, shade_r=0.26)
    for fx in (-0.6, 3.0):
        for fz in (-2.2, 2.2):
            add_ceiling_fan(ceil, fx, H, fz, span_r=0.72)

    # North wall: 3 tall mullioned verandah windows with pleated linen curtains + travertine pilasters
    for wx in (-3.8, 0.4, 4.4):
        add_interior_window_with_curtains(w_n, "N", -hd, wx, 0.65, 2.55, 2.25, mullions=3, curtains=True)
    for px in (-5.6, -1.7, 2.4, 5.8):
        w_n.box("travertine", 0.34, H - 0.18, 0.12, px, 0.0, -hd + 0.06, chamfer=0.012)

    # East wall: 2 tall daylight windows + framed art
    for wz in (-2.2, 2.2):
        add_interior_window_with_curtains(w_e, "E", hw, wz, 0.78, 2.25, 2.05, mullions=2, curtains=True)
    add_framed_wall_art(w_e, "E", hw, 0.0, 1.85, 0.92, 1.15)

    # South wall: Double panelled entrance doors + menu board
    add_panel_door(w_s, "S", hd, 3.6, door_w=1.68, door_h=2.32, double_leaf=True)
    add_framed_wall_art(w_s, "S", hd, 1.2, 1.72, 1.15, 0.85)
    add_framed_wall_art(w_s, "S", hd, -2.2, 1.72, 0.88, 1.08)

    # West wall & Interior_Core: Hygienic 6.6m Bain-Marie Serving Counter (x = -4.9, z in [-2.6, +3.8])
    cx_srv = -4.95
    cz_srv = 0.65
    srv_len = 6.4
    core.box("travertine", 0.92, 0.92, srv_len, cx_srv, 0.0, cz_srv, chamfer=0.016)
    # Fluted vertical walnut slats on front face + warm LED toe-kick
    for sz in np.linspace(cz_srv - srv_len * 0.47, cz_srv + srv_len * 0.47, 28):
        core.box("walnut", 0.03, 0.74, 0.055, cx_srv + 0.46, 0.10, float(sz), chamfer=0.004)
    core.box("warm_luminaire", 0.04, 0.03, srv_len - 0.2, cx_srv + 0.43, 0.04, cz_srv, chamfer=0.003)
    # Brushed stainless countertop + customer tray slide rail
    core.box("brushed_steel", 1.00, 0.05, srv_len + 0.08, cx_srv, 0.92, cz_srv, chamfer=0.01)
    for bar_off in (0.58, 0.68, 0.78):
        core.tube("brushed_steel", [(cx_srv + bar_off, 0.86, cz_srv - srv_len * 0.48), (cx_srv + bar_off, 0.86, cz_srv + srv_len * 0.48)], [0.012, 0.012], segments=8)
    # 5 Recessed Stainless Chafing / Bain-Marie Dishes with Domed Roll-Top Lids + Soup Tureen
    for i, pan_z in enumerate(np.linspace(cz_srv - 2.3, cz_srv + 1.5, 5)):
        core.box("brushed_steel", 0.56, 0.08, 0.64, cx_srv, 0.96, float(pan_z), chamfer=0.012)
        core.box("champagne_brass", 0.50, 0.14, 0.58, cx_srv, 1.03, float(pan_z), chamfer=0.035)
        core.box("obsidian_metal", 0.04, 0.03, 0.14, cx_srv + 0.22, 1.17, float(pan_z), chamfer=0.005)
    # Hot tea / milk urn at south end of counter
    core.lathe("brushed_steel", [(0.0, 0.0), (0.16, 0.0), (0.17, 0.42), (0.14, 0.48), (0.04, 0.52), (0.0, 0.52)], cx_srv, 0.97, cz_srv + 2.45, segments=18)
    # Brass-framed Glass Sneeze-Guard Canopy over serving line
    for post_z in np.linspace(cz_srv - 2.85, cz_srv + 2.85, 5):
        core.tube("champagne_brass", [(cx_srv + 0.38, 0.97, float(post_z)), (cx_srv + 0.38, 1.52, float(post_z))], [0.016, 0.016], segments=8)
    core.box("clear_glass", 0.64, 0.02, srv_len - 0.4, cx_srv + 0.12, 1.52, cz_srv, chamfer=0.002)
    core.box("clear_glass", 0.02, 0.36, srv_len - 0.4, cx_srv + 0.40, 1.16, cz_srv, chamfer=0.002)

    # Back service credenza & wall menu cabinets along West wall behind counter
    w_w.box("walnut", 0.46, 0.90, 5.8, -hw + 0.24, 0.0, cz_srv, chamfer=0.012)
    w_w.box("travertine", 0.50, 0.04, 5.86, -hw + 0.26, 0.90, cz_srv, chamfer=0.008)
    w_w.box("obsidian_metal", 0.06, 0.82, 4.6, -hw + 0.04, 1.55, cz_srv, chamfer=0.008)
    w_w.box("champagne_brass", 0.07, 0.03, 4.64, -hw + 0.04, 2.36, cz_srv, chamfer=0.005)

    # Purified RO Drinking Water & Handwash Station (North-West corner, x = -5.1, z = -3.65)
    core.box("travertine", 1.15, 0.92, 0.72, -5.05, 0.0, -3.75, chamfer=0.014)
    core.box("brushed_steel", 0.76, 1.25, 0.52, -5.05, 0.92, -3.82, chamfer=0.016)
    core.box("obsidian_metal", 0.58, 0.28, 0.06, -5.05, 1.28, -3.55, chamfer=0.006)
    for tap_x in (-5.20, -4.90):
        core.tube("champagne_brass", [(tap_x, 1.44, -3.56), (tap_x, 1.44, -3.46), (tap_x, 1.38, -3.46)], [0.012, 0.012, 0.010], segments=8)

    # 6 Solid-Teak Refectory Dining Tables (2 cols x 3 rows) with 36 Sculpted Upholstered Chairs!
    table_xs = (-0.55, 3.35)
    table_zs = (-2.65, 0.0, 2.65)
    for tx in table_xs:
        for tz in table_zs:
            tw, td = 2.25, 0.92
            core.box("teak", tw, 0.05, td, tx, 0.72, tz, chamfer=0.014)
            core.box("walnut", tw - 0.28, 0.07, td - 0.28, tx, 0.66, tz, chamfer=0.008)
            for lx in (-tw * 0.5 + 0.14, tw * 0.5 - 0.14):
                for lz in (-td * 0.5 + 0.14, td * 0.5 - 0.14):
                    core.box("walnut", 0.065, 0.72, 0.065, tx + lx, 0.0, tz + lz, chamfer=0.01)
            # Tabletop ceramic carafe & condiment tray
            core.lathe("ceramic_ivory", [(0.0, 0.0), (0.05, 0.0), (0.06, 0.10), (0.035, 0.19), (0.04, 0.22), (0.0, 0.22)], tx - 0.12, 0.77, tz, segments=14)
            core.box("champagne_brass", 0.22, 0.016, 0.14, tx + 0.08, 0.77, tz, chamfer=0.004)

            # 3 chairs on -Z side (facing +Z -> ry = pi) & 3 chairs on +Z side (facing -Z -> ry = 0)
            for cx_off in (-0.72, 0.0, 0.72):
                seat_m = "upholstery_charcoal" if (int(abs(cx_off * 10)) % 2 == 0) else "boucle_oat"
                add_ergonomic_chair(core, tx + cx_off, 0.0, tz - 0.62, ry=math.pi, seat_mat=seat_m)
                add_ergonomic_chair(core, tx + cx_off, 0.0, tz + 0.62, ry=0.0, seat_mat=seat_m)

    # Indoor potted botanical accents
    add_potted_plant(core, 5.85, 0.0, -4.05, scale=1.15, seed=811)
    add_potted_plant(core, 5.85, 0.0, 4.05, scale=1.10, seed=812)

    # Interactive Hotspot Anchors
    scene.add_anchor("Anchor_Serving", (-4.65, 1.58, 0.65))
    scene.add_anchor("Anchor_ROWater", (-4.95, 1.68, -3.65))
    scene.add_anchor("Anchor_Seating", (-0.55, 1.15, 0.0))
    scene.add_anchor("Anchor_Verandah", (0.4, 1.75, -4.45))

    return scene.save_glb(ROOT / "public" / "assets" / "3d" / "facilities" / "dining-hall.glb")


# ---------------------------------------------------------------------------
# 2. STUDY ROOM (12.4m x 9.2m x 3.55m)
# ---------------------------------------------------------------------------
def build_study_room() -> dict:
    scene = GLBScene()
    register_interior_materials(scene)
    W, D, H = 12.4, 9.2, 3.55
    hw, hd = W * 0.5, D * 0.5

    nodes = build_enclosed_room_shell(
        scene, W, D, H,
        floor_mat="oak_floor",
        wall_mat="plaster",
        wainscot_h=0.96,
        wainscot_mat="cream_millwork",
    )
    core, w_n, w_s, w_w, w_e, ceil = nodes["core"], nodes["N"], nodes["S"], nodes["W"], nodes["E"], nodes["ceiling"]

    # Central woven acoustic carpet runner
    core.box("sisal_rug", 4.6, 0.016, 6.6, 0.25, 0.0, 0.1, chamfer=0.005)

    # Coffered ceiling with suspended linear architectural LED task bars & 3 silent ceiling fans
    for lx in (-3.2, 0.3, 3.8):
        ceil.box("obsidian_metal", 0.09, 0.07, 5.8, lx, H - 0.52, 0.0, chamfer=0.006)
        ceil.box("warm_luminaire", 0.07, 0.025, 5.72, lx, H - 0.535, 0.0, chamfer=0.004)
        for cz_rod in (-2.4, 0.0, 2.4):
            ceil.tube("obsidian_metal", [(lx, H, cz_rod), (lx, H - 0.45, cz_rod)], [0.007, 0.007], segments=6)
    for fz in (-2.4, 2.4):
        add_ceiling_fan(ceil, 0.3, H, fz, span_r=0.68)

    # North wall: 3 panoramic daylight academic windows with floor-to-ceiling pleated linen curtains
    for wx in (-3.6, 0.2, 4.0):
        add_interior_window_with_curtains(w_n, "N", -hd, wx, 0.72, 2.35, 2.10, mullions=2, curtains=True)

    # South wall: Double panelled timber doors + acoustic timber slat panels
    add_panel_door(w_s, "S", hd, 0.3, door_w=1.56, door_h=2.28, double_leaf=True)
    for sx in np.linspace(-4.8, -1.4, 22):
        w_s.box("teak", 0.045, 2.15, 0.03, float(sx), 1.02, hd - 0.02, chamfer=0.004)
    for sx in np.linspace(2.0, 5.2, 20):
        w_s.box("teak", 0.045, 2.15, 0.03, float(sx), 1.02, hd - 0.02, chamfer=0.004)

    # West wall: Full-Height Built-In Walnut Academic Reference Library (4 bays x 5 shelves of hardcover books!)
    for i, bz in enumerate((-2.85, -0.95, 0.95, 2.85)):
        add_bookcase(core, -hw + 0.22, 0.0, bz, w=1.82, h=2.52, d=0.38, shelves=5, ry=math.pi * 0.5, seed=710 + i)

    # East wall: Acoustic fluted paneling + 2 daylight windows + 6 Partitioned Individual Silent Study Carrels!
    for wz in (-2.3, 2.3):
        add_interior_window_with_curtains(w_e, "E", hw, wz, 0.88, 1.95, 1.85, mullions=2, curtains=True)
    add_framed_wall_art(w_e, "E", hw, 0.0, 1.85, 0.85, 1.05)

    # East carrel bank (3 double-seat partitioned silent study carrels facing East wall, ry = -pi/2)
    for cz_c in (-2.55, 0.0, 2.55):
        add_study_desk(core, hw - 0.62, 0.0, cz_c, width=2.15, depth=0.68, seats=2, ry=-math.pi * 0.5, privacy_divider=True)

    # West reading bay carrels (2 double-seat partitioned carrels facing North window light)
    for cz_w in (-1.85, 1.65):
        add_study_desk(core, -2.55, 0.0, cz_w, width=2.15, depth=0.68, seats=2, ry=0.0, privacy_divider=True)

    # Central 6-Seat Solid-Oak Collaborative Reference Table with Brass Library Lamps
    tx, tz = 1.25, -0.15
    tw, td = 1.45, 3.45
    core.box("teak", tw, 0.055, td, tx, 0.73, tz, chamfer=0.014)
    core.box("walnut", tw - 0.45, 0.68, td - 1.1, tx, 0.05, tz, chamfer=0.014)
    core.box("obsidian_metal", tw - 0.30, 0.05, td - 0.95, tx, 0.0, tz, chamfer=0.008)
    # Central brass power trough & 2 warm banker reading lamps
    core.box("champagne_brass", 0.12, 0.012, 2.2, tx, 0.786, tz, chamfer=0.003)
    for lz in (-0.95, 0.95):
        core.lathe("champagne_brass", [(0.0, 0.0), (0.09, 0.0), (0.08, 0.03), (0.024, 0.04), (0.024, 0.32), (0.0, 0.32)], tx, 0.785, tz + lz, segments=16)
        core.box("champagne_brass", 0.16, 0.06, 0.28, tx, 1.10, tz + lz, chamfer=0.014)
        core.box("warm_luminaire", 0.13, 0.03, 0.24, tx, 1.075, tz + lz, chamfer=0.008)
        core.box("book_obsidian", 0.26, 0.038, 0.20, tx - 0.35, 0.785, tz + lz * 0.5, chamfer=0.005)
        core.box("book_ivory", 0.24, 0.030, 0.18, tx + 0.35, 0.785, tz - lz * 0.4, chamfer=0.005)

    for cz_off in (-1.05, 0.0, 1.05):
        add_ergonomic_chair(core, tx - 0.88, 0.0, tz + cz_off, ry=-math.pi * 0.5, seat_mat="upholstery_charcoal")
        add_ergonomic_chair(core, tx + 0.88, 0.0, tz + cz_off, ry=math.pi * 0.5, seat_mat="upholstery_charcoal")

    add_potted_plant(core, -4.85, 0.0, -3.95, scale=1.05, seed=821)
    add_potted_plant(core, 5.35, 0.0, 3.95, scale=1.05, seed=822)

    scene.add_anchor("Anchor_Library", (-5.55, 1.65, 0.0))
    scene.add_anchor("Anchor_Carrels", (5.25, 1.25, 0.0))
    scene.add_anchor("Anchor_ReferenceTable", (1.25, 1.22, -0.15))
    scene.add_anchor("Anchor_Daylight", (0.2, 1.75, -4.2))

    return scene.save_glb(ROOT / "public" / "assets" / "3d" / "facilities" / "study-room.glb")


# ---------------------------------------------------------------------------
# 3. COMMON LOUNGE (11.8m x 8.8m x 3.55m)
# ---------------------------------------------------------------------------
def build_common_lounge() -> dict:
    scene = GLBScene()
    register_interior_materials(scene)
    W, D, H = 11.8, 8.8, 3.55
    hw, hd = W * 0.5, D * 0.5

    nodes = build_enclosed_room_shell(
        scene, W, D, H,
        floor_mat="oak_floor",
        wall_mat="plaster",
        wainscot_h=0.88,
        wainscot_mat="cream_millwork",
    )
    core, w_n, w_s, w_w, w_e, ceil = nodes["core"], nodes["N"], nodes["S"], nodes["W"], nodes["E"], nodes["ceiling"]

    # Woven sisal area rugs anchoring the main conversation lounge & café reading zone
    core.box("sisal_rug", 4.9, 0.018, 4.4, -1.45, 0.0, -0.35, chamfer=0.006)
    core.box("sisal_rug", 3.2, 0.016, 4.8, 3.45, 0.0, -0.25, chamfer=0.006)

    # Warm pendant cluster + ceiling fans
    add_pendant_light(ceil, -1.65, H, -0.45, drop=0.88, shade_r=0.30)
    add_pendant_light(ceil, -1.15, H, -0.10, drop=1.02, shade_r=0.22)
    add_pendant_light(ceil, 3.45, H, -1.35, drop=0.82, shade_r=0.24)
    add_pendant_light(ceil, 3.45, H, 1.25, drop=0.82, shade_r=0.24)
    add_ceiling_fan(ceil, -1.45, H, 2.25, span_r=0.68)
    add_ceiling_fan(ceil, 3.35, H, 0.0, span_r=0.66)

    # North & East walls: Panoramic windows with pleated floor-to-ceiling linen drapes
    for wx in (-2.6, 2.2):
        add_interior_window_with_curtains(w_n, "N", -hd, wx, 0.62, 2.65, 2.25, mullions=3, curtains=True)
    for wz in (-1.75, 1.75):
        add_interior_window_with_curtains(w_e, "E", hw, wz, 0.75, 2.05, 1.98, mullions=2, curtains=True)

    # South wall: Double panelled timber doors + triptych architectural relief art
    add_panel_door(w_s, "S", hd, 1.85, door_w=1.60, door_h=2.28, double_leaf=True)
    for ax in (-2.9, -1.8, -0.7):
        add_framed_wall_art(w_s, "S", hd, ax, 1.78, 0.82, 1.06)

    # West wall: Fluted Walnut Architectural Media & Periodical Credenza + Resident Notice Board
    for sz in np.linspace(-3.4, 3.4, 38):
        w_w.box("walnut", 0.032, 2.45, 0.055, -hw + 0.02, 0.88, float(sz), chamfer=0.004)
    # Low walnut credenza cabinet (x = -5.42, z in [-2.6, +2.2])
    core.box("walnut", 0.56, 0.58, 4.6, -hw + 0.30, 0.08, -0.2, chamfer=0.014)
    core.box("travertine", 0.60, 0.038, 4.66, -hw + 0.31, 0.66, -0.2, chamfer=0.008)
    for dz_c in (-1.7, -0.56, 0.56, 1.7):
        core.box("cream_millwork", 0.02, 0.46, 1.06, -hw + 0.59, 0.14, dz_c - 0.2, chamfer=0.005)
        core.box("champagne_brass", 0.024, 0.14, 0.018, -hw + 0.605, 0.36, dz_c - 0.2, chamfer=0.003)
    # Newspaper stacks & ceramic vessel on credenza
    core.box("book_ivory", 0.32, 0.04, 0.42, -hw + 0.34, 0.70, -1.35, chamfer=0.004)
    core.box("book_gold", 0.28, 0.035, 0.36, -hw + 0.34, 0.74, -1.35, chamfer=0.004, ry=0.06)
    core.lathe("ceramic_ivory", [(0.0, 0.0), (0.09, 0.0), (0.13, 0.14), (0.08, 0.32), (0.0, 0.32)], -hw + 0.34, 0.70, 1.25, segments=18)

    # Framed Hostel Resident Notice Board with pinned paper cards on West wall
    w_w.box("champagne_brass", 0.05, 1.18, 2.35, -hw + 0.045, 1.26, -0.2, chamfer=0.008)
    w_w.box("boucle_oat", 0.02, 1.08, 2.25, -hw + 0.068, 1.31, -0.2, chamfer=0.004)
    for nz in (-0.92, -0.20, 0.52):
        for ny in (1.44, 1.88):
            w_w.box("ceramic_ivory", 0.012, 0.34, 0.52, -hw + 0.082, ny, nz, chamfer=0.002)
            w_w.box("champagne_brass", 0.018, 0.024, 0.024, -hw + 0.09, ny + 0.29, nz, chamfer=0.002)

    # Deep Modular L-Shaped Oatmeal Bouclé Sectional Sofa
    # Main run along z = -1.95 (facing South/West, x in [-3.1, -0.2]) + return chaise along x = -0.35 (z in [-1.95, +0.55])
    core.box("walnut", 3.10, 0.12, 0.96, -1.65, 0.04, -1.85, chamfer=0.012)
    core.box("boucle_oat", 3.04, 0.24, 0.90, -1.65, 0.16, -1.85, chamfer=0.042)
    core.box("boucle_oat", 3.04, 0.44, 0.22, -1.65, 0.38, -2.20, chamfer=0.038)
    core.box("boucle_oat", 0.22, 0.38, 0.90, -3.08, 0.36, -1.85, chamfer=0.032)
    # Return wing on right of sectional (x = -0.25, z in [-1.4, +0.55])
    core.box("walnut", 0.96, 0.12, 2.05, -0.25, 0.04, -0.40, chamfer=0.012)
    core.box("boucle_oat", 0.90, 0.24, 1.98, -0.25, 0.16, -0.40, chamfer=0.042)
    core.box("boucle_oat", 0.22, 0.44, 1.98, 0.10, 0.38, -0.40, chamfer=0.038)
    # Throw pillows on sectional
    for px, pz, pry in ((-2.65, -1.95, 0.22), (-1.65, -1.98, -0.08), (-0.42, -1.88, -0.35), (-0.18, 0.18, 0.15)):
        core.box("throw_champagne", 0.42, 0.32, 0.13, px, 0.40, pz, chamfer=0.03, ry=pry)

    # Solid Travertine & Walnut Plinth Coffee Table in center of lounge
    core.box("walnut", 1.32, 0.26, 0.84, -1.78, 0.04, -0.45, chamfer=0.014)
    core.box("travertine", 1.44, 0.065, 0.94, -1.78, 0.30, -0.45, chamfer=0.016)
    core.box("book_obsidian", 0.32, 0.036, 0.24, -2.02, 0.365, -0.48, chamfer=0.004)
    core.box("champagne_brass", 0.36, 0.022, 0.26, -1.48, 0.365, -0.40, chamfer=0.005)

    # 2 Sculpted Lounge Armchairs completing the conversation circle + floor lamp
    add_lounge_armchair(core, -2.85, 0.0, 0.92, ry=math.pi * 0.82, mat_key="upholstery_taupe")
    add_lounge_armchair(core, -1.45, 0.0, 1.15, ry=math.pi, mat_key="upholstery_taupe")
    core.lathe("travertine", [(0.0, 0.0), (0.18, 0.0), (0.17, 0.05), (0.0, 0.05)], -3.45, 0.0, -2.15, segments=18)
    core.tube("champagne_brass", [(-3.45, 0.05, -2.15), (-3.45, 1.65, -2.15), (-3.10, 1.92, -1.90)], [0.015, 0.014, 0.012], segments=10)
    core.lathe("warm_luminaire", [(0.0, 0.0), (0.18, -0.18), (0.17, -0.20), (0.0, -0.16)], -3.10, 1.92, -1.90, segments=18)

    # East Recreation / Periodical Café Corner: 2 Circular Teak Tables + 8 Upholstered Chairs
    for tz in (-1.35, 1.25):
        core.lathe(
            "obsidian_metal",
            [(0.0, 0.0), (0.28, 0.0), (0.26, 0.03), (0.045, 0.05), (0.045, 0.71), (0.18, 0.72), (0.0, 0.72)],
            3.45, 0.0, tz, segments=20,
        )
        core.lathe("teak", [(0.0, 0.72), (0.56, 0.72), (0.57, 0.745), (0.55, 0.765), (0.0, 0.765)], 3.45, 0.0, tz, segments=28)
        # Wooden chess / board-game board inlaid on table 1
        core.box("walnut", 0.34, 0.014, 0.34, 3.45, 0.765, tz, chamfer=0.003)
        core.box("cream_millwork", 0.28, 0.006, 0.28, 3.45, 0.779, tz, chamfer=0.002)
        for ang_i in range(4):
            ang = ang_i * (math.pi * 0.5) + math.pi * 0.25
            chx = 3.45 + math.cos(ang) * 0.76
            chz = tz + math.sin(ang) * 0.76
            add_ergonomic_chair(core, chx, 0.0, chz, ry=math.atan2(chx - 3.45, chz - tz), seat_mat="boucle_oat")

    add_potted_plant(core, -5.05, 0.0, -3.65, scale=1.2, seed=831)
    add_potted_plant(core, 5.10, 0.0, -3.65, scale=1.15, seed=832)
    add_potted_plant(core, -5.05, 0.0, 3.55, scale=1.05, seed=833)

    scene.add_anchor("Anchor_Sectional", (-1.65, 0.95, -1.25))
    scene.add_anchor("Anchor_NoticeCredenza", (-5.25, 1.65, -0.2))
    scene.add_anchor("Anchor_ReadingTables", (3.45, 1.05, -1.35))
    scene.add_anchor("Anchor_DaylightBay", (2.2, 1.75, -3.95))

    return scene.save_glb(ROOT / "public" / "assets" / "3d" / "facilities" / "common-lounge.glb")


# ---------------------------------------------------------------------------
# 4. LANDSCAPED COURTYARD (18.4m x 16.4m Open-Air Architectural Cloister)
# ---------------------------------------------------------------------------
def _add_courtyard_tree(nb: NodeBuilder, cx: float, y0: float, cz: float, rng: np.random.Generator, scale: float = 1.0) -> None:
    trunk_pts = [
        (cx, y0, cz),
        (cx + 0.08 * scale, y0 + 1.05 * scale, cz - 0.05 * scale),
        (cx - 0.05 * scale, y0 + 2.25 * scale, cz + 0.06 * scale),
    ]
    nb.tube("bark", trunk_pts, [0.30 * scale, 0.23 * scale, 0.17 * scale], segments=12)
    top = trunk_pts[-1]
    limbs = [
        (1.65, 1.85, 0.95, (1.55, 1.05, 1.45), "foliage_0"),
        (-1.55, 1.95, 1.15, (1.48, 1.05, 1.42), "foliage_1"),
        (1.25, 2.05, -1.45, (1.50, 1.02, 1.45), "foliage_0"),
        (-1.35, 1.80, -1.35, (1.45, 1.00, 1.40), "foliage_1"),
        (0.05, 2.55, 0.08, (1.85, 1.18, 1.80), "foliage_0"),
    ]
    for dx, dy, dz, rads, fmat in limbs:
        end = (top[0] + dx * scale, top[1] + dy * scale, top[2] + dz * scale)
        mid = ((top[0] + end[0]) * 0.5, top[1] + dy * 0.56 * scale, (top[2] + end[2]) * 0.5)
        nb.tube("bark", [top, mid, end], [0.14 * scale, 0.09 * scale, 0.04 * scale], segments=8)
        add_foliage_lobe(
            nb, fmat,
            (end[0], end[1] + 0.18 * scale, end[2]),
            (rads[0] * scale, rads[1] * scale, rads[2] * scale),
            34, 0.92 * scale, rng,
        )


def _add_courtyard_bench(nb: NodeBuilder, cx: float, y0: float, cz: float, ry: float = 0.0) -> None:
    ca, sa = math.cos(ry), math.sin(ry)
    for lx in (-0.82, 0.82):
        wx, wz = cx + lx * ca, cz - lx * sa
        nb.box("obsidian_metal", 0.06, 0.44, 0.54, wx, y0, wz, chamfer=0.008, ry=ry)
        bx, bz = cx + lx * ca - 0.23 * sa, cz - lx * sa - 0.23 * ca
        nb.box("obsidian_metal", 0.05, 0.42, 0.05, bx, y0 + 0.42, bz, chamfer=0.006, ry=ry)
    for sz in (-0.17, -0.02, 0.13):
        wx, wz = cx + sz * sa, cz + sz * ca
        nb.box("teak", 1.92, 0.04, 0.11, wx, y0 + 0.44, wz, chamfer=0.008, ry=ry)
    for by in (0.58, 0.74):
        wx, wz = cx - 0.22 * sa, cz - 0.22 * ca
        nb.box("teak", 1.92, 0.09, 0.036, wx, y0 + by, wz, chamfer=0.008, ry=ry)


def _add_bollard(nb: NodeBuilder, cx: float, y0: float, cz: float) -> None:
    nb.lathe("obsidian_metal", [(0.0, 0.0), (0.09, 0.0), (0.08, 0.56), (0.0, 0.56)], cx, y0, cz, segments=14)
    nb.lathe("warm_luminaire", [(0.065, 0.56), (0.072, 0.56), (0.072, 0.74), (0.0, 0.74)], cx, y0, cz, segments=14)
    nb.lathe("champagne_brass", [(0.0, 0.74), (0.10, 0.74), (0.09, 0.79), (0.0, 0.80)], cx, y0, cz, segments=14)


def build_landscaped_courtyard() -> dict:
    scene = GLBScene()
    register_interior_materials(scene, include_landscape=True)
    rng = np.random.default_rng(2027)

    # All open-air cloister architecture lives in Interior_Core (always visible in both Orbit & Walkthrough!)
    core = scene.add_node("Interior_Core")

    W_OUT, D_OUT = 21.6, 19.6
    W_CT, D_CT = 15.2, 13.2
    hw_o, hd_o = W_OUT * 0.5, D_OUT * 0.5
    hw_c, hd_c = W_CT * 0.5, D_CT * 0.5

    # Ground podium & warm sandstone courtyard paving
    core.box("obsidian_metal", W_OUT + 0.5, 0.24, D_OUT + 0.5, 0.0, -0.26, 0.0, chamfer=0.03)
    core.box("pavers", W_OUT, 0.04, D_OUT, 0.0, -0.02, 0.0, chamfer=0.01)

    # 4 Manicured Lawn Quadrants framed by raised honed granite kerbs (leaving 2.6m cruciform stone promenade!)
    for sx in (-1, 1):
        for sz in (-1, 1):
            x0, x1 = sorted((sx * 1.45, sx * (hw_c - 0.85)))
            z0, z1 = sorted((sz * 1.45, sz * (hd_c - 0.85)))
            core.span("travertine", x0 - 0.08, 0.0, z0 - 0.08, x1 + 0.08, 0.11, z1 + 0.08, chamfer=0.016)
            core.span("lawn", x0, 0.02, z0, x1, 0.125, z1, chamfer=0.008)
            # Corner flowering/foliage shrub cluster at outer corner of each lawn quadrant
            cx_s = sx * (hw_c - 1.55)
            cz_s = sz * (hd_c - 1.55)
            add_foliage_lobe(core, "foliage_1", (cx_s, 0.36, cz_s), (0.85, 0.42, 0.85), 22, 0.52, rng)

    # Central Raised Travertine Specimen Tree Planter + Integrated Cantilevered Circular Teak Bench!
    core.lathe(
        "travertine",
        [(0.0, 0.0), (1.85, 0.0), (1.88, 0.46), (1.62, 0.48), (1.62, 0.38), (0.0, 0.38)],
        0.0, 0.0, 0.0, segments=32,
    )
    core.lathe("soil", [(0.0, 0.36), (1.60, 0.36), (1.60, 0.42), (0.0, 0.42)], 0.0, 0.0, 0.0, segments=28)
    # Cantilevered circular teak seating ring around the central planter
    core.lathe(
        "teak",
        [(1.86, 0.38), (2.28, 0.38), (2.30, 0.43), (1.86, 0.44)],
        0.0, 0.0, 0.0, segments=32,
    )
    _add_courtyard_tree(core, 0.0, 0.38, 0.0, rng, scale=1.02)

    # 4 Shaded Teak Courtyard Benches + 8 Warm Pathway Bollard Luminaires
    _add_courtyard_bench(core, -3.85, 0.0, -0.78, ry=0.0)
    _add_courtyard_bench(core, 3.85, 0.0, 0.78, ry=math.pi)
    _add_courtyard_bench(core, 0.78, 0.0, -3.65, ry=-math.pi * 0.5)
    _add_courtyard_bench(core, -0.78, 0.0, 3.65, ry=math.pi * 0.5)

    for bx, bz in (
        (-2.8, -1.25), (2.8, -1.25), (-2.8, 1.25), (2.8, 1.25),
        (-1.25, -2.8), (1.25, -2.8), (-1.25, 2.8), (1.25, 2.8),
    ):
        _add_bollard(core, bx, 0.0, bz)

    # Surrounding 4-Sided Travertine Cloister Arcade (Ground Colonnade + Teak Soffit + Upper Gallery Balustrade!)
    col_h = 3.35
    gal_y = col_h + 0.24

    # Cloister covered walkway ceiling slabs & teak soffits on all 4 sides
    for z0, z1 in ((-hd_o, -hd_c), (hd_c, hd_o)):
        core.span("concrete", -hw_o, col_h, z0, hw_o, gal_y, z1, chamfer=0.02)
        core.span("teak", -hw_o + 0.2, col_h - 0.03, z0 + 0.15, hw_o - 0.2, col_h, z1 - 0.15, chamfer=0.006)
    for x0, x1 in ((-hw_o, -hw_c), (hw_c, hw_o)):
        core.span("concrete", x0, col_h, -hd_c, x1, gal_y, hd_c, chamfer=0.02)
        core.span("teak", x0 + 0.15, col_h - 0.03, -hd_c + 0.1, x1 - 0.15, col_h, hd_c - 0.1, chamfer=0.006)

    # Travertine colonnade piers + warm soffit downlights around courtyard perimeter
    for px in np.linspace(-hw_c, hw_c, 6):
        for pz in (-hd_c, hd_c):
            core.box("travertine", 0.44, col_h, 0.44, float(px), 0.0, pz, chamfer=0.016)
            core.box("travertine", 0.54, 0.12, 0.54, float(px), 0.0, pz, chamfer=0.014)
            core.lathe("warm_luminaire", [(0.0, 0.0), (0.09, 0.0), (0.09, 0.03), (0.0, 0.03)], float(px), col_h - 0.05, pz + (1.4 if pz > 0 else -1.4), segments=12)
    for pz in np.linspace(-hd_c + 2.64, hd_c - 2.64, 4):
        for px in (-hw_c, hw_c):
            core.box("travertine", 0.44, col_h, 0.44, px, 0.0, float(pz), chamfer=0.016)
            core.box("travertine", 0.54, 0.12, 0.54, px, 0.0, float(pz), chamfer=0.014)

    # Outer backing arcade walls (low profile at 4.75m with upper gallery glass balustrade so Orbit camera sees right into courtyard!)
    back_h = 3.35
    core.span("plaster_warm", -hw_o, 0.0, -hd_o, hw_o, back_h, -hd_o + 0.24, chamfer=0.015)
    core.span("plaster_warm", -hw_o, 0.0, hd_o - 0.24, hw_o, back_h, hd_o, chamfer=0.015)
    core.span("plaster_warm", -hw_o, 0.0, -hd_o, -hw_o + 0.24, back_h, hd_o, chamfer=0.015)
    core.span("plaster_warm", hw_o - 0.24, 0.0, -hd_o, hw_o, back_h, hd_o, chamfer=0.015)

    # Cloister Residence Doors & Windows along outer arcade walls
    for wx in (-5.2, 0.0, 5.2):
        if abs(wx) < 0.1:
            add_panel_door(core, "N", -hd_o + 0.24, 0.0, door_w=1.65, door_h=2.35, double_leaf=True)
            add_panel_door(core, "S", hd_o - 0.24, 0.0, door_w=1.65, door_h=2.35, double_leaf=True)
        else:
            add_interior_window_with_curtains(core, "N", -hd_o + 0.24, wx, 0.85, 2.05, 1.75, mullions=2, curtains=False)
            add_interior_window_with_curtains(core, "S", hd_o - 0.24, wx, 0.85, 2.05, 1.75, mullions=2, curtains=False)
    for wz in (-3.6, 3.6):
        add_interior_window_with_curtains(core, "W", -hw_o + 0.24, wz, 0.85, 2.05, 1.75, mullions=2, curtains=False)
        add_interior_window_with_curtains(core, "E", hw_o - 0.24, wz, 0.85, 2.05, 1.75, mullions=2, curtains=False)

    # First-Floor Terrace Gallery Glass & Champagne-Brass Balustrade crowning the 4-sided cloister!
    core.box("clear_glass", W_CT, 0.92, 0.025, 0.0, gal_y + 0.04, -hd_c + 0.10, chamfer=0.002)
    core.box("clear_glass", W_CT, 0.92, 0.025, 0.0, gal_y + 0.04, hd_c - 0.10, chamfer=0.002)
    core.box("clear_glass", 0.025, 0.92, D_CT, -hw_c + 0.10, gal_y + 0.04, 0.0, chamfer=0.002)
    core.box("clear_glass", 0.025, 0.92, D_CT, hw_c - 0.10, gal_y + 0.04, 0.0, chamfer=0.002)
    core.box("champagne_brass", W_CT + 0.08, 0.042, 0.06, 0.0, gal_y + 0.98, -hd_c + 0.10, chamfer=0.006)
    core.box("champagne_brass", W_CT + 0.08, 0.042, 0.06, 0.0, gal_y + 0.98, hd_c - 0.10, chamfer=0.006)
    core.box("champagne_brass", 0.06, 0.042, D_CT + 0.08, -hw_c + 0.10, gal_y + 0.98, 0.0, chamfer=0.006)
    core.box("champagne_brass", 0.06, 0.042, D_CT + 0.08, hw_c - 0.10, gal_y + 0.98, 0.0, chamfer=0.006)

    # Potted plants along cloister colonnade
    for px, pz in ((-6.8, -5.8), (6.8, -5.8), (-6.8, 5.8), (6.8, 5.8)):
        add_potted_plant(core, px, 0.0, pz, scale=1.25, seed=840 + int(px + pz + 30))

    scene.add_anchor("Anchor_CentralTree", (0.0, 1.45, 0.0))
    scene.add_anchor("Anchor_GardenBenches", (-3.85, 0.95, -0.78))
    scene.add_anchor("Anchor_CloisterWalk", (0.0, 1.85, -7.8))
    scene.add_anchor("Anchor_EveningBollards", (2.8, 0.95, 1.25))

    return scene.save_glb(ROOT / "public" / "assets" / "3d" / "facilities" / "landscaped-courtyard.glb")


def main() -> None:
    t0 = time.perf_counter()
    builders = [
        ("Dining Hall", build_dining_hall),
        ("Study Room", build_study_room),
        ("Common Lounge", build_common_lounge),
        ("Landscaped Courtyard", build_landscaped_courtyard),
    ]
    for label, fn in builders:
        t1 = time.perf_counter()
        stats = fn()
        print(f"[OK] {label}: {stats['triangles']:,} tris | {stats['bytes'] / 1024:.0f} KB | {time.perf_counter() - t1:.2f}s -> {stats['path']}")
    print(f"All 4 facility GLBs compiled in {time.perf_counter() - t0:.2f}s.")


if __name__ == "__main__":
    main()
