"""
Generate Four Genuinely Distinct Realistic 3D Room Environments (.glb)
======================================================================
Outputs:
  1. public/assets/3d/rooms/single-sharing.glb
  2. public/assets/3d/rooms/double-sharing.glb
  3. public/assets/3d/rooms/triple-sharing.glb
  4. public/assets/3d/rooms/dormitory.glb
"""
from __future__ import annotations

import math
import sys
import time
from pathlib import Path
import numpy as np

ROOT = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ROOT / "scripts"))

from glb_toolkit import GLBScene  # noqa: E402
from interior_kit import (  # noqa: E402
    add_bookcase,
    add_ceiling_fan,
    add_framed_wall_art,
    add_interior_window_with_curtains,
    add_lounge_armchair,
    add_nightstand_with_lamp,
    add_panel_door,
    add_pendant_light,
    add_potted_plant,
    add_realistic_bed,
    add_realistic_bunk_bed,
    add_study_desk,
    add_wardrobe_bank,
    build_enclosed_room_shell,
    register_interior_materials,
)


# ---------------------------------------------------------------------------
# 1. SINGLE SHARING (4.5m x 4.0m x 3.05m — Private Third-Floor Suite)
# ---------------------------------------------------------------------------
def build_single_room() -> dict:
    scene = GLBScene()
    register_interior_materials(scene)
    W, D, H = 4.5, 4.0, 3.05
    hw, hd = W * 0.5, D * 0.5

    nodes = build_enclosed_room_shell(scene, W, D, H, floor_mat="oak_floor", wall_mat="plaster", wainscot_h=0.88)
    core, w_n, w_s, w_w, w_e, ceil = nodes["core"], nodes["N"], nodes["S"], nodes["W"], nodes["E"], nodes["ceiling"]

    core.box("sisal_rug", 2.35, 0.016, 2.55, -0.15, 0.0, -0.15, chamfer=0.005)
    add_ceiling_fan(ceil, 0.0, H, 0.0, span_r=0.62)
    add_pendant_light(ceil, 1.35, H, -1.05, drop=0.75, shade_r=0.18)

    # North wall: Wide casement window with floor-to-ceiling pleated linen curtains
    add_interior_window_with_curtains(w_n, "N", -hd, 0.25, 0.78, 2.05, 1.78, mullions=2, curtains=True)
    # South wall: Panelled walnut & brass entry door
    add_panel_door(w_s, "S", hd, 1.25, door_w=0.96, door_h=2.16)
    # West wall: Framed relief artwork above bed
    add_framed_wall_art(w_w, "W", -hw, 0.15, 1.72, 0.78, 0.96)

    # Single oak bed along West wall (headboard against West wall -> ry = -pi/2? Wait: headboard is at local -Z;
    # for ry = +pi/2: wx = cx + lx*0 + lz*1 = cx + lz, so local -Z goes to -X (West wall)!)
    add_realistic_bed(core, -1.10, 0.0, 0.35, ry=math.pi * 0.5, bed_w=1.08, bed_l=2.06, throw_mat="throw_champagne")
    add_nightstand_with_lamp(core, -1.92, 0.0, -0.52, ry=math.pi * 0.5)

    # Personal solid-oak study desk facing North daylight window
    add_study_desk(core, -0.25, 0.0, -1.48, width=1.32, depth=0.62, seats=1, ry=0.0)
    # Wall-mounted study bookshelf on West wall near desk
    w_w.box("walnut", 0.24, 0.03, 0.96, -hw + 0.12, 1.55, -1.25, chamfer=0.005)
    w_w.box("book_obsidian", 0.18, 0.22, 0.04, -hw + 0.12, 1.58, -1.52, chamfer=0.003)
    w_w.box("book_gold", 0.17, 0.20, 0.035, -hw + 0.12, 1.58, -1.47, chamfer=0.003)
    w_w.box("book_ivory", 0.18, 0.23, 0.04, -hw + 0.12, 1.58, -1.42, chamfer=0.003)

    # Full-height 2-door lockable wardrobe along East wall (facing -X -> ry = -pi/2)
    add_wardrobe_bank(core, hw - 0.31, 0.0, 0.65, units=2, unit_w=0.68, h=2.28, d=0.58, ry=-math.pi * 0.5)

    # Window reading armchair + travertine side table in North-East corner
    add_lounge_armchair(core, 1.38, 0.0, -1.08, ry=-math.pi * 0.75, mat_key="boucle_oat")
    core.lathe("travertine", [(0.0, 0.0), (0.19, 0.0), (0.14, 0.44), (0.22, 0.45), (0.22, 0.48), (0.0, 0.48)], 1.65, 0.0, -0.35, segments=18)
    add_potted_plant(core, -1.82, 0.0, 1.55, scale=0.88, seed=901)

    scene.add_anchor("Anchor_Bed", (-1.10, 0.88, 0.35))
    scene.add_anchor("Anchor_Desk", (-0.25, 1.12, -1.48))
    scene.add_anchor("Anchor_Wardrobe", (1.65, 1.35, 0.65))
    scene.add_anchor("Anchor_ReadingChair", (1.38, 0.85, -1.08))

    return scene.save_glb(ROOT / "public" / "assets" / "3d" / "rooms" / "single-sharing.glb")


# ---------------------------------------------------------------------------
# 2. DOUBLE SHARING (5.6m x 4.5m x 3.05m — Symmetrical Mirrored Twin Suite)
# ---------------------------------------------------------------------------
def build_double_room() -> dict:
    scene = GLBScene()
    register_interior_materials(scene)
    W, D, H = 5.6, 4.5, 3.05
    hw, hd = W * 0.5, D * 0.5

    nodes = build_enclosed_room_shell(scene, W, D, H, floor_mat="oak_floor", wall_mat="plaster", wainscot_h=0.88)
    core, w_n, w_s, w_w, w_e, ceil = nodes["core"], nodes["N"], nodes["S"], nodes["W"], nodes["E"], nodes["ceiling"]

    core.box("sisal_rug", 2.45, 0.016, 3.15, 0.0, 0.0, -0.10, chamfer=0.005)
    add_ceiling_fan(ceil, 0.0, H, 0.15, span_r=0.66)
    add_pendant_light(ceil, -1.45, H, -1.35, drop=0.72, shade_r=0.17)
    add_pendant_light(ceil, 1.45, H, -1.35, drop=0.72, shade_r=0.17)

    # North wall: Twin tall casement windows with floor-to-ceiling pleated linen curtains
    for wx in (-1.35, 1.35):
        add_interior_window_with_curtains(w_n, "N", -hd, wx, 0.78, 1.65, 1.78, mullions=2, curtains=True)

    # South wall: Central panelled walnut entry door flanked by 2 separate full-height lockable wardrobes!
    add_panel_door(w_s, "S", hd, 0.0, door_w=0.98, door_h=2.18)
    add_wardrobe_bank(core, -1.68, 0.0, hd - 0.31, units=2, unit_w=0.62, h=2.28, d=0.58, ry=math.pi)
    add_wardrobe_bank(core, 1.68, 0.0, hd - 0.31, units=2, unit_w=0.62, h=2.28, d=0.58, ry=math.pi)

    # West & East walls: Framed relief art above each bed
    add_framed_wall_art(w_w, "W", -hw, 0.05, 1.72, 0.80, 0.96)
    add_framed_wall_art(w_e, "E", hw, 0.05, 1.72, 0.80, 0.96)

    # 2 Mirrored Single Beds (West bed headboard at West wall ry=+pi/2; East bed headboard at East wall ry=-pi/2)
    add_realistic_bed(core, -1.68, 0.0, 0.08, ry=math.pi * 0.5, bed_w=1.04, bed_l=2.06, throw_mat="throw_champagne")
    add_nightstand_with_lamp(core, -2.50, 0.0, -0.78, ry=math.pi * 0.5)

    add_realistic_bed(core, 1.68, 0.0, 0.08, ry=-math.pi * 0.5, bed_w=1.04, bed_l=2.06, throw_mat="upholstery_taupe")
    add_nightstand_with_lamp(core, 2.50, 0.0, -0.78, ry=-math.pi * 0.5)

    # 2 Separate Personal Window-Facing Study Desks along North wall
    add_study_desk(core, -1.35, 0.0, -1.72, width=1.24, depth=0.62, seats=1, ry=0.0, privacy_divider=False)
    add_study_desk(core, 1.35, 0.0, -1.72, width=1.24, depth=0.62, seats=1, ry=0.0, privacy_divider=False)

    add_potted_plant(core, 0.0, 0.0, -1.85, scale=0.92, seed=902)

    scene.add_anchor("Anchor_TwinBeds", (-1.68, 0.88, 0.08))
    scene.add_anchor("Anchor_DualDesks", (1.35, 1.12, -1.72))
    scene.add_anchor("Anchor_TwinWardrobes", (-1.68, 1.38, 1.65))
    scene.add_anchor("Anchor_Windows", (-1.35, 1.65, -2.05))

    return scene.save_glb(ROOT / "public" / "assets" / "3d" / "rooms" / "double-sharing.glb")


# ---------------------------------------------------------------------------
# 3. TRIPLE SHARING (6.6m x 4.9m x 3.10m — Zoned Three-Resident Academic Suite)
# ---------------------------------------------------------------------------
def build_triple_room() -> dict:
    scene = GLBScene()
    register_interior_materials(scene)
    W, D, H = 6.6, 4.9, 3.10
    hw, hd = W * 0.5, D * 0.5

    nodes = build_enclosed_room_shell(scene, W, D, H, floor_mat="oak_floor", wall_mat="plaster", wainscot_h=0.90)
    core, w_n, w_s, w_w, w_e, ceil = nodes["core"], nodes["N"], nodes["S"], nodes["W"], nodes["E"], nodes["ceiling"]

    core.box("sisal_rug", 3.4, 0.016, 2.8, -0.85, 0.0, 0.45, chamfer=0.005)
    add_ceiling_fan(ceil, -1.35, H, 0.2, span_r=0.66)
    add_ceiling_fan(ceil, 1.45, H, 0.2, span_r=0.66)

    # North wall: Two wide panoramic casement windows with pleated linen curtains
    add_interior_window_with_curtains(w_n, "N", -hd, -1.35, 0.76, 2.15, 1.82, mullions=3, curtains=True)
    add_interior_window_with_curtains(w_n, "N", -hd, 1.65, 0.76, 1.75, 1.82, mullions=2, curtains=True)
    # East wall: Secondary cross-ventilation window
    add_interior_window_with_curtains(w_e, "E", hw, -0.65, 0.85, 1.65, 1.65, mullions=2, curtains=True)

    # South wall: Panelled entry door + framed artwork
    add_panel_door(w_s, "S", hd, -0.35, door_w=1.02, door_h=2.18)
    add_framed_wall_art(w_w, "W", -hw, -0.45, 1.74, 0.78, 0.96)
    add_framed_wall_art(w_w, "W", -hw, 1.25, 1.74, 0.78, 0.96)

    # 3 Individual Solid-Oak Single Beds:
    # Beds 1 & 2 parallel along West wall (headboards on West wall -> ry = +pi/2) with shared nightstand between
    add_realistic_bed(core, -2.18, 0.0, -0.42, ry=math.pi * 0.5, bed_w=1.02, bed_l=2.04, throw_mat="throw_champagne")
    add_nightstand_with_lamp(core, -2.98, 0.0, 0.44, ry=math.pi * 0.5)
    add_realistic_bed(core, -2.18, 0.0, 1.30, ry=math.pi * 0.5, bed_w=1.02, bed_l=2.04, throw_mat="upholstery_taupe")

    # Bed 3 in East Sleeping Alcove (headboard against East wall -> ry = -pi/2) with slatted walnut privacy divider!
    add_realistic_bed(core, 2.18, 0.0, -0.62, ry=-math.pi * 0.5, bed_w=1.02, bed_l=2.04, throw_mat="throw_champagne")
    add_nightstand_with_lamp(core, 2.98, 0.0, -1.48, ry=-math.pi * 0.5)
    # Vertical slatted walnut architectural screen separating Bed 3 from wardrobe/entry zone
    core.box("walnut", 1.35, 0.06, 0.08, 2.55, 0.0, 0.16, chamfer=0.008)
    core.box("walnut", 1.35, 0.06, 0.08, 2.55, 2.22, 0.16, chamfer=0.008)
    for sx in np.linspace(1.92, 3.18, 10):
        core.box("teak", 0.036, 2.16, 0.065, float(sx), 0.06, 0.16, chamfer=0.005)

    # Long 2.88m 3-Station Shared Academic Study Counter beneath North windows
    add_study_desk(core, -0.62, 0.0, -1.92, width=2.88, depth=0.64, seats=3, ry=0.0, privacy_divider=False)

    # 3-Bay Full-Height Personal Lockable Wardrobe & Locker Bank in South-East storage zone
    add_wardrobe_bank(core, 1.68, 0.0, hd - 0.31, units=3, unit_w=0.72, h=2.28, d=0.58, ry=math.pi)

    add_potted_plant(core, 1.12, 0.0, -1.95, scale=0.95, seed=903)

    scene.add_anchor("Anchor_ThreeBeds", (-2.18, 0.88, 0.44))
    scene.add_anchor("Anchor_AlcoveBed", (2.18, 0.92, -0.62))
    scene.add_anchor("Anchor_StudyBench", (-0.62, 1.14, -1.92))
    scene.add_anchor("Anchor_ThreeWardrobes", (1.68, 1.38, 1.85))

    return scene.save_glb(ROOT / "public" / "assets" / "3d" / "rooms" / "triple-sharing.glb")


# ---------------------------------------------------------------------------
# 4. DORMITORY (7.0m x 5.3m x 3.25m — Four-Berth Architectural Bunk Residence)
# ---------------------------------------------------------------------------
def build_dormitory_room() -> dict:
    scene = GLBScene()
    register_interior_materials(scene)
    W, D, H = 7.0, 5.3, 3.25
    hw, hd = W * 0.5, D * 0.5

    nodes = build_enclosed_room_shell(
        scene, W, D, H,
        floor_mat="limestone_floor",
        wall_mat="plaster",
        wainscot_h=0.98,
        wainscot_mat="cream_millwork",
    )
    core, w_n, w_s, w_w, w_e, ceil = nodes["core"], nodes["N"], nodes["S"], nodes["W"], nodes["E"], nodes["ceiling"]

    # Durable central woven runner rug between bunk bays
    core.box("sisal_rug", 2.85, 0.016, 3.85, 0.0, 0.0, 0.15, chamfer=0.005)

    # Dual ceiling fans + suspended linear warm luminaire
    add_ceiling_fan(ceil, -1.45, H, 0.25, span_r=0.68)
    add_ceiling_fan(ceil, 1.45, H, 0.25, span_r=0.68)
    ceil.box("obsidian_metal", 3.4, 0.06, 0.09, 0.0, H - 0.42, -1.65, chamfer=0.006)
    ceil.box("warm_luminaire", 3.32, 0.025, 0.07, 0.0, H - 0.435, -1.65, chamfer=0.004)

    # North wall: Wide panoramic twin casement windows with pleated curtains for cross-ventilation
    for wx in (-1.55, 1.55):
        add_interior_window_with_curtains(w_n, "N", -hd, wx, 0.82, 2.05, 1.88, mullions=3, curtains=True)

    # South wall: Wide panelled timber entry door
    add_panel_door(w_s, "S", hd, -1.65, door_w=1.12, door_h=2.24)
    add_framed_wall_art(w_s, "S", hd, -0.35, 1.72, 0.68, 0.88)

    # 2 Architectural Steel-and-Oak Two-Tier Bunk Systems (4 Berths Total):
    # Bunk 1 along West wall (length along Z -> ry = 0, ladder facing inward +X!)
    add_realistic_bunk_bed(core, -hw + 0.66, 0.0, 0.35, ry=0.0, bed_w=1.08, bed_l=2.16)
    # Bunk 2 along East wall (length along Z -> ry = pi so ladder faces inward -X!)
    add_realistic_bunk_bed(core, hw - 0.66, 0.0, 0.35, ry=math.pi, bed_w=1.08, bed_l=2.16)

    # 4-Unit Full-Height Key-Locked Personal Locker / Wardrobe Bank along South-East wall
    add_wardrobe_bank(core, 1.45, 0.0, hd - 0.31, units=4, unit_w=0.68, h=2.32, d=0.58, ry=math.pi)

    # 4-Seat Shared Study & Laptop Counter beneath North daylight windows
    add_study_desk(core, 0.0, 0.0, -2.08, width=3.15, depth=0.64, seats=4, ry=0.0, privacy_divider=False)

    # Upholstered bench seat for luggage / footwear near West-South wall
    core.box("walnut", 1.25, 0.14, 0.44, -2.55, 0.24, hd - 0.32, chamfer=0.01)
    core.box("boucle_oat", 1.22, 0.08, 0.42, -2.55, 0.38, hd - 0.32, chamfer=0.02)
    for lx in (-3.08, -2.02):
        core.box("obsidian_metal", 0.04, 0.24, 0.38, lx, 0.0, hd - 0.32, chamfer=0.005)

    add_potted_plant(core, -2.85, 0.0, -2.05, scale=0.95, seed=904)

    scene.add_anchor("Anchor_WestBunk", (-2.84, 1.45, 0.35))
    scene.add_anchor("Anchor_EastBunk", (2.84, 1.45, 0.35))
    scene.add_anchor("Anchor_FourLockers", (1.45, 1.38, 2.02))
    scene.add_anchor("Anchor_StudyCounter", (0.0, 1.14, -2.08))

    return scene.save_glb(ROOT / "public" / "assets" / "3d" / "rooms" / "dormitory.glb")


def main() -> None:
    t0 = time.perf_counter()
    builders = [
        ("Single Sharing", build_single_room),
        ("Double Sharing", build_double_room),
        ("Triple Sharing", build_triple_room),
        ("Dormitory", build_dormitory_room),
    ]
    for label, fn in builders:
        t1 = time.perf_counter()
        stats = fn()
        print(f"[OK] {label}: {stats['triangles']:,} tris | {stats['bytes'] / 1024:.0f} KB | {time.perf_counter() - t1:.2f}s -> {stats['path']}")
    print(f"All 4 room GLBs compiled in {time.perf_counter() - t0:.2f}s.")


if __name__ == "__main__":
    main()
