"""
SHMS Interior & Architectural Furniture Kit (glTF 2.0 / Binary GLB)
===================================================================
Shared PBR material library and high-craft architectural/furniture builders
for the 4 Facility environments and 4 Room environments.

Every enclosed interior builds named shell nodes:
  - Interior_Core
  - Shell_Wall_North  (inward normal +Z)
  - Shell_Wall_South  (inward normal -Z)
  - Shell_Wall_West   (inward normal +X)
  - Shell_Wall_East   (inward normal -X)
  - Shell_Ceiling     (inward normal -Y)
so the Three.js viewer can dynamically cutaway camera-facing walls in Orbit mode
and restore 100% full 4-wall + ceiling enclosure in Guided Walkthrough mode.
"""
from __future__ import annotations

import math
import numpy as np

from glb_toolkit import (
    GLBScene,
    NodeBuilder,
    encode_png,
    height_to_normal,
    make_bark_pbr,
    make_concrete_pbr,
    make_foliage_card_png,
    make_granite_pbr,
    make_lawn_pbr,
    make_palm_frond_png,
    make_pavers_pbr,
    make_stucco_pbr,
    make_teak_pbr,
    make_travertine_pbr,
    orm_map,
    rot_matrix,
    tileable_fbm,
)


# ---------------------------------------------------------------------------
# Additional Interior PBR Texture Synthesisers (Fabric, Rug, Limestone, Scenery)
# ---------------------------------------------------------------------------
def make_fabric_pbr(size: int = 256, base_rgb=(236, 229, 216), seed: int = 401) -> dict[str, bytes]:
    """Woven linen / bouclé textile PBR with crisp warp-weft micro-normal."""
    macro = tileable_fbm(size, seed=seed, base_freq=4, octaves=3)
    yy, xx = np.mgrid[0:size, 0:size].astype(np.float32)
    warp = np.sin(xx * (math.tau / 4.0)) * 0.5 + 0.5
    weft = np.sin(yy * (math.tau / 4.0)) * 0.5 + 0.5
    weave = (warp * 0.52 + weft * 0.48)
    delta = (macro - 0.5) * 11.0 + (weave - 0.5) * 9.0
    rgb = np.stack([
        base_rgb[0] + delta,
        base_rgb[1] + delta * 0.97,
        base_rgb[2] + delta * 0.93,
    ], axis=-1)
    albedo = np.clip(rgb, 0, 255).astype(np.uint8)
    h = 0.5 + (weave - 0.5) * 0.55 + (macro - 0.5) * 0.18
    ao = 0.88 + (weave - 0.5) * 0.14
    rough = np.full_like(h, 0.91)
    return {
        "albedo": encode_png(albedo),
        "normal": encode_png(height_to_normal(h, 1.85)),
        "orm": encode_png(orm_map(ao, rough, np.zeros_like(h))),
    }


def make_rug_pbr(size: int = 256) -> dict[str, bytes]:
    """Woven sisal / warm wool area rug with subtle border keyline."""
    yy, xx = np.mgrid[0:size, 0:size].astype(np.float32) / size
    n = tileable_fbm(size, seed=433, base_freq=8, octaves=3)
    rib = np.sin(yy * size * math.pi * 0.5) * 0.5 + 0.5
    border = (xx < 0.055) | (xx > 0.945) | (yy < 0.055) | (yy > 0.945)
    delta = (rib - 0.5) * 14.0 + (n - 0.5) * 12.0
    r = np.where(border, 146.0, 208.0 + delta)
    g = np.where(border, 128.0, 194.0 + delta * 0.95)
    b = np.where(border, 102.0, 171.0 + delta * 0.88)
    albedo = np.clip(np.stack([r, g, b], axis=-1), 0, 255).astype(np.uint8)
    h = np.where(border, 0.35, 0.55 + (rib - 0.5) * 0.4)
    return {
        "albedo": encode_png(albedo),
        "normal": encode_png(height_to_normal(h, 2.3)),
        "orm": encode_png(orm_map(0.86 + (rib - 0.5) * 0.14, np.full_like(h, 0.93), np.zeros_like(h))),
    }


def make_limestone_tile_pbr(size: int = 512, grid: int = 4) -> dict[str, bytes]:
    """Honed architectural warm limestone / terrazzo interior floor tiles."""
    blot = tileable_fbm(size, seed=457, base_freq=4, octaves=4)
    speck = tileable_fbm(size, seed=461, base_freq=32, octaves=2)
    ys, xs = np.mgrid[0:size, 0:size].astype(np.float32) / size
    fu = (xs * grid) % 1.0
    fv = (ys * grid) % 1.0
    joint = (fu < 0.012) | (fu > 0.988) | (fv < 0.012) | (fv > 0.988)
    cx = np.floor(xs * grid).astype(np.int32)
    cy = np.floor(ys * grid).astype(np.int32)
    rng = np.random.default_rng(463)
    tone = rng.uniform(-6.0, 6.0, size=(grid, grid)).astype(np.float32)[cy % grid, cx % grid]
    delta = tone + (blot - 0.5) * 12.0 + (speck - 0.5) * 7.0
    r = np.where(joint, 158.0, 232.0 + delta)
    g = np.where(joint, 150.0, 223.0 + delta * 0.96)
    b = np.where(joint, 138.0, 208.0 + delta * 0.91)
    albedo = np.clip(np.stack([r, g, b], axis=-1), 0, 255).astype(np.uint8)
    h = np.where(joint, 0.18, 0.75 + (speck - 0.5) * 0.12)
    ao = np.where(joint, 0.68, 0.97)
    rough = np.where(joint, 0.86, 0.36 + (blot - 0.5) * 0.08)
    return {
        "albedo": encode_png(albedo),
        "normal": encode_png(height_to_normal(h, 2.0)),
        "orm": encode_png(orm_map(ao, rough, np.zeros_like(h))),
    }


def make_daylight_window_pbr(w: int = 256, h: int = 256) -> dict[str, bytes]:
    """Soft architectural daylight view through interior glazing (warm sky, distant foliage & sun wash)."""
    yy, xx = np.mgrid[0:h, 0:w].astype(np.float32)
    u = xx / w
    v = yy / h  # 0 top, 1 bottom
    n = tileable_fbm(w, seed=503, base_freq=8, octaves=3)

    # Sky gradient (top 62%) -> soft warm tree canopy & courtyard stone horizon (bottom 38%)
    sky_r = 246.0 - v * 14.0
    sky_g = 241.0 - v * 16.0
    sky_b = 229.0 - v * 18.0

    foliage_line = 0.58 + 0.07 * np.sin(u * math.tau * 2.0 + n * 2.2)
    is_foliage = (v > foliage_line) & (v < 0.86)
    is_courtyard = v >= 0.86

    r = np.where(is_courtyard, 214.0 + (n - 0.5) * 12.0, np.where(is_foliage, 128.0 + (n - 0.5) * 26.0, sky_r))
    g = np.where(is_courtyard, 203.0 + (n - 0.5) * 12.0, np.where(is_foliage, 146.0 + (n - 0.5) * 28.0, sky_g))
    b = np.where(is_courtyard, 184.0 + (n - 0.5) * 10.0, np.where(is_foliage, 102.0 + (n - 0.5) * 18.0, sky_b))

    rgb = np.clip(np.stack([r, g, b], axis=-1), 0, 255).astype(np.uint8)
    em = np.clip(np.stack([r * 0.55, g * 0.53, b * 0.48], axis=-1), 0, 255).astype(np.uint8)
    rough = np.full((h, w), 0.08, dtype=np.float32)
    return {
        "albedo": encode_png(rgb),
        "emissive": encode_png(em),
        "orm": encode_png(orm_map(np.ones_like(rough), rough, np.full_like(rough, 0.05))),
    }


def register_interior_materials(scene: GLBScene, include_landscape: bool = False) -> None:
    """Register rich architectural PBR materials for interiors (and optional courtyard greenery)."""
    stuc = make_stucco_pbr(512, (245, 241, 233))
    t_sa = scene.add_png_texture("plaster_albedo", stuc["albedo"])
    t_sn = scene.add_png_texture("plaster_normal", stuc["normal"])
    t_so = scene.add_png_texture("plaster_orm", stuc["orm"])
    scene.add_material("plaster", tile=2.4, albedo_tex=t_sa, normal_tex=t_sn, normal_scale=0.65, orm_tex=t_so)
    scene.add_material("plaster_warm", tile=2.4, base_color=(0.93, 0.89, 0.82, 1.0), albedo_tex=t_sa, normal_tex=t_sn, normal_scale=0.7, orm_tex=t_so)
    scene.add_material("ceiling_plaster", tile=2.8, base_color=(0.98, 0.97, 0.94, 1.0), albedo_tex=t_sa, normal_tex=t_sn, normal_scale=0.4, orm_tex=t_so)

    trav = make_travertine_pbr(512)
    t_ta = scene.add_png_texture("trav_albedo", trav["albedo"])
    t_tn = scene.add_png_texture("trav_normal", trav["normal"])
    t_to = scene.add_png_texture("trav_orm", trav["orm"])
    scene.add_material("travertine", tile=2.2, albedo_tex=t_ta, normal_tex=t_tn, normal_scale=0.95, orm_tex=t_to)

    lime = make_limestone_tile_pbr(512, grid=4)
    t_la = scene.add_png_texture("limestone_albedo", lime["albedo"])
    t_ln = scene.add_png_texture("limestone_normal", lime["normal"])
    t_lo = scene.add_png_texture("limestone_orm", lime["orm"])
    scene.add_material("limestone_floor", tile=2.4, albedo_tex=t_la, normal_tex=t_ln, normal_scale=0.85, orm_tex=t_lo)

    oak = make_teak_pbr(512, planks=10)
    t_oa = scene.add_png_texture("oak_albedo", oak["albedo"])
    t_on = scene.add_png_texture("oak_normal", oak["normal"])
    t_oo = scene.add_png_texture("oak_orm", oak["orm"])
    scene.add_material("oak_floor", tile=1.8, base_color=(1.04, 0.98, 0.90, 1.0), albedo_tex=t_oa, normal_tex=t_on, normal_scale=0.9, orm_tex=t_oo)
    scene.add_material("teak", tile=1.4, albedo_tex=t_oa, normal_tex=t_on, normal_scale=0.95, orm_tex=t_oo)
    scene.add_material("walnut", tile=1.3, base_color=(0.56, 0.44, 0.34, 1.0), albedo_tex=t_oa, normal_tex=t_on, normal_scale=0.85, orm_tex=t_oo)
    scene.add_material("cream_millwork", base_color=(0.94, 0.91, 0.85, 1.0), metallic=0.0, roughness=0.46)

    gran = make_granite_pbr(256)
    t_ga = scene.add_png_texture("granite_albedo", gran["albedo"])
    t_gn = scene.add_png_texture("granite_normal", gran["normal"])
    t_go = scene.add_png_texture("granite_orm", gran["orm"])
    scene.add_material("granite", tile=1.6, albedo_tex=t_ga, normal_tex=t_gn, normal_scale=0.75, orm_tex=t_go)

    # Woven textiles & area rug (strictly harmonious warm hospitality neutrals + obsidian/champagne accents)
    linen = make_fabric_pbr(256, (244, 240, 232), seed=401)
    t_fa = scene.add_png_texture("linen_albedo", linen["albedo"])
    t_fn = scene.add_png_texture("linen_normal", linen["normal"])
    t_fo = scene.add_png_texture("linen_orm", linen["orm"])
    scene.add_material("bed_linen", tile=0.75, albedo_tex=t_fa, normal_tex=t_fn, normal_scale=0.85, orm_tex=t_fo)
    scene.add_material("curtain_linen", tile=0.9, base_color=(0.95, 0.91, 0.84, 1.0), albedo_tex=t_fa, normal_tex=t_fn, normal_scale=0.75, orm_tex=t_fo, double_sided=True)
    scene.add_material("boucle_oat", tile=0.65, base_color=(0.90, 0.85, 0.76, 1.0), albedo_tex=t_fa, normal_tex=t_fn, normal_scale=1.1, orm_tex=t_fo)
    scene.add_material("throw_champagne", tile=0.65, base_color=(0.73, 0.61, 0.42, 1.0), albedo_tex=t_fa, normal_tex=t_fn, normal_scale=1.0, orm_tex=t_fo)
    scene.add_material("upholstery_charcoal", tile=0.65, base_color=(0.24, 0.26, 0.29, 1.0), albedo_tex=t_fa, normal_tex=t_fn, normal_scale=0.95, orm_tex=t_fo)
    scene.add_material("upholstery_taupe", tile=0.65, base_color=(0.58, 0.52, 0.43, 1.0), albedo_tex=t_fa, normal_tex=t_fn, normal_scale=0.95, orm_tex=t_fo)

    rug = make_rug_pbr(256)
    t_ra = scene.add_png_texture("rug_albedo", rug["albedo"], repeat=True)
    t_rn = scene.add_png_texture("rug_normal", rug["normal"], repeat=True)
    t_ro = scene.add_png_texture("rug_orm", rug["orm"], repeat=True)
    scene.add_material("sisal_rug", tile=1.6, albedo_tex=t_ra, normal_tex=t_rn, normal_scale=1.15, orm_tex=t_ro)

    # Daylight window scenery & glass
    dwin = make_daylight_window_pbr(256, 256)
    t_da = scene.add_png_texture("daylight_win_a", dwin["albedo"], repeat=False)
    t_de = scene.add_png_texture("daylight_win_e", dwin["emissive"], repeat=False)
    t_do = scene.add_png_texture("daylight_win_o", dwin["orm"], repeat=False)
    scene.add_material("daylight_glass", albedo_tex=t_da, orm_tex=t_do, emissive_tex=t_de, emissive_factor=(0.72, 0.68, 0.60))
    scene.add_material("clear_glass", base_color=(0.86, 0.89, 0.89, 0.30), metallic=0.05, roughness=0.06, alpha_mode="BLEND", double_sided=True)

    # Architectural Metals, Luminaires & Accents
    scene.add_material("obsidian_metal", base_color=(0.12, 0.13, 0.15, 1.0), metallic=0.72, roughness=0.38)
    scene.add_material("graphite_metal", base_color=(0.20, 0.22, 0.25, 1.0), metallic=0.68, roughness=0.36)
    scene.add_material("champagne_brass", base_color=(0.74, 0.61, 0.41, 1.0), metallic=0.88, roughness=0.26)
    scene.add_material("brushed_steel", base_color=(0.80, 0.81, 0.82, 1.0), metallic=0.90, roughness=0.22)
    scene.add_material("ceramic_ivory", base_color=(0.95, 0.93, 0.88, 1.0), metallic=0.02, roughness=0.24)
    scene.add_material("book_obsidian", base_color=(0.15, 0.16, 0.18, 1.0), metallic=0.0, roughness=0.65)
    scene.add_material("book_gold", base_color=(0.71, 0.58, 0.39, 1.0), metallic=0.1, roughness=0.58)
    scene.add_material("book_ivory", base_color=(0.90, 0.86, 0.78, 1.0), metallic=0.0, roughness=0.70)
    scene.add_material("soil", base_color=(0.25, 0.21, 0.17, 1.0), metallic=0.0, roughness=0.95)
    scene.add_material(
        "warm_luminaire",
        base_color=(1.0, 0.96, 0.88, 1.0),
        metallic=0.0,
        roughness=0.20,
        emissive_factor=(1.0, 0.84, 0.58),
    )

    # Foliage card for indoor potted plants & courtyard trees
    for i, shift in enumerate((0.0, 0.18)):
        fpng = make_foliage_card_png(256, seed=610 + i * 37, warm_shift=shift)
        ftex = scene.add_png_texture(f"foliage_card_{i}", fpng, repeat=False)
        scene.add_material(
            f"foliage_{i}",
            albedo_tex=ftex,
            metallic=0.0,
            roughness=0.76,
            alpha_mode="MASK",
            alpha_cutoff=0.44,
            double_sided=True,
        )

    if include_landscape:
        conc = make_concrete_pbr(512)
        scene.add_material(
            "concrete",
            tile=2.2,
            albedo_tex=scene.add_png_texture("conc_a", conc["albedo"]),
            normal_tex=scene.add_png_texture("conc_n", conc["normal"]),
            orm_tex=scene.add_png_texture("conc_o", conc["orm"]),
        )
        pav = make_pavers_pbr(512, grid=4, warm=True)
        scene.add_material(
            "pavers",
            tile=2.2,
            albedo_tex=scene.add_png_texture("pav_a", pav["albedo"]),
            normal_tex=scene.add_png_texture("pav_n", pav["normal"]),
            orm_tex=scene.add_png_texture("pav_o", pav["orm"]),
        )
        lawn = make_lawn_pbr(512)
        scene.add_material(
            "lawn",
            tile=4.5,
            albedo_tex=scene.add_png_texture("lawn_a", lawn["albedo"]),
            normal_tex=scene.add_png_texture("lawn_n", lawn["normal"]),
            orm_tex=scene.add_png_texture("lawn_o", lawn["orm"]),
        )
        bark = make_bark_pbr(256)
        t_ba = scene.add_png_texture("bark_a", bark["albedo"])
        t_bn = scene.add_png_texture("bark_n", bark["normal"])
        t_bo = scene.add_png_texture("bark_o", bark["orm"])
        scene.add_material("bark", tile=1.1, albedo_tex=t_ba, normal_tex=t_bn, orm_tex=t_bo)
        scene.add_material("palm_trunk", tile=1.3, base_color=(0.82, 0.78, 0.71, 1.0), albedo_tex=t_ba, normal_tex=t_bn, orm_tex=t_bo)
        frond = make_palm_frond_png(512, 128)
        scene.add_material(
            "palm_frond",
            albedo_tex=scene.add_png_texture("palm_frond_tex", frond, repeat=False),
            metallic=0.0,
            roughness=0.72,
            alpha_mode="MASK",
            alpha_cutoff=0.40,
            double_sided=True,
        )


# ---------------------------------------------------------------------------
# Architectural Enclosure Shell (Floor, 4 Cutaway-Aware Walls, Coffered Ceiling)
# ---------------------------------------------------------------------------
def build_enclosed_room_shell(
    scene: GLBScene,
    w: float,
    d: float,
    h: float,
    *,
    floor_mat: str = "oak_floor",
    wall_mat: str = "plaster",
    wainscot_h: float = 0.92,
    wainscot_mat: str = "cream_millwork",
) -> dict[str, NodeBuilder]:
    """
    Create Interior_Core + 4 directional Shell_Wall_* + Shell_Ceiling nodes
    with architectural slab plinth, flooring, timber skirting, wainscot dado rail,
    and recessed coffered tray ceiling with warm indirect cove LED strip!
    """
    core = scene.add_node("Interior_Core")
    w_n = scene.add_node("Shell_Wall_North")
    w_s = scene.add_node("Shell_Wall_South")
    w_w = scene.add_node("Shell_Wall_West")
    w_e = scene.add_node("Shell_Wall_East")
    ceil = scene.add_node("Shell_Ceiling")

    wt = 0.18
    hw, hd = w * 0.5, d * 0.5

    # Base architectural slab + finished floor surface (y = 0.00 is finished floor level!)
    core.box("obsidian_metal", w + wt * 2 + 0.16, 0.16, d + wt * 2 + 0.16, 0.0, -0.18, 0.0, chamfer=0.02)
    core.box(floor_mat, w + 0.04, 0.025, d + 0.04, 0.0, -0.025, 0.0, chamfer=0.004)

    # North wall (z = -hd - wt/2, inward face at z = -hd)
    w_n.box(wall_mat, w + wt * 2, h, wt, 0.0, 0.0, -hd - wt * 0.5, chamfer=0.012)
    w_n.box("walnut", w, 0.11, 0.022, 0.0, 0.0, -hd + 0.011, chamfer=0.004)
    if wainscot_h > 0:
        w_n.box(wainscot_mat, w, wainscot_h - 0.11, 0.016, 0.0, 0.11, -hd + 0.008, chamfer=0.004)
        w_n.box("teak", w, 0.036, 0.028, 0.0, wainscot_h, -hd + 0.014, chamfer=0.006)

    # South wall (z = +hd + wt/2, inward face at z = +hd)
    w_s.box(wall_mat, w + wt * 2, h, wt, 0.0, 0.0, hd + wt * 0.5, chamfer=0.012)
    w_s.box("walnut", w, 0.11, 0.022, 0.0, 0.0, hd - 0.011, chamfer=0.004)
    if wainscot_h > 0:
        w_s.box(wainscot_mat, w, wainscot_h - 0.11, 0.016, 0.0, 0.11, hd - 0.008, chamfer=0.004)
        w_s.box("teak", w, 0.036, 0.028, 0.0, wainscot_h, hd - 0.014, chamfer=0.006)

    # West wall (x = -hw - wt/2, inward face at x = -hw)
    w_w.box(wall_mat, wt, h, d, -hw - wt * 0.5, 0.0, 0.0, chamfer=0.012)
    w_w.box("walnut", 0.022, 0.11, d, -hw + 0.011, 0.0, 0.0, chamfer=0.004)
    if wainscot_h > 0:
        w_w.box(wainscot_mat, 0.016, wainscot_h - 0.11, d, -hw + 0.008, 0.11, 0.0, chamfer=0.004)
        w_w.box("teak", 0.028, 0.036, d, -hw + 0.014, wainscot_h, 0.0, chamfer=0.006)

    # East wall (x = +hw + wt/2, inward face at x = +hw)
    w_e.box(wall_mat, wt, h, d, hw + wt * 0.5, 0.0, 0.0, chamfer=0.012)
    w_e.box("walnut", 0.022, 0.11, d, hw - 0.011, 0.0, 0.0, chamfer=0.004)
    if wainscot_h > 0:
        w_e.box(wainscot_mat, 0.016, wainscot_h - 0.11, d, hw - 0.008, 0.11, 0.0, chamfer=0.004)
        w_e.box("teak", 0.028, 0.036, d, hw - 0.014, wainscot_h, 0.0, chamfer=0.006)

    # Coffered Architectural Ceiling + Perimeter Drop Soffit + Indirect Warm LED Cove
    ceil.box("ceiling_plaster", w + wt * 2, 0.16, d + wt * 2, 0.0, h, 0.0, chamfer=0.012)
    soffit_w = min(0.52, w * 0.12)
    soffit_d = min(0.52, d * 0.12)
    soffit_h = 0.16
    y_sof = h - soffit_h
    ceil.span("ceiling_plaster", -hw, y_sof, -hd, hw, h, -hd + soffit_d, chamfer=0.008)
    ceil.span("ceiling_plaster", -hw, y_sof, hd - soffit_d, hw, h, hd, chamfer=0.008)
    ceil.span("ceiling_plaster", -hw, y_sof, -hd + soffit_d, -hw + soffit_w, h, hd - soffit_d, chamfer=0.008)
    ceil.span("ceiling_plaster", hw - soffit_w, y_sof, -hd + soffit_d, hw, h, hd - soffit_d, chamfer=0.008)

    # Warm indirect cove LED strips tucked along inner coffer lip
    iw = w - soffit_w * 2
    id_ = d - soffit_d * 2
    ceil.box("warm_luminaire", iw, 0.024, 0.03, 0.0, y_sof + 0.03, -id_ * 0.5, chamfer=0.003)
    ceil.box("warm_luminaire", iw, 0.024, 0.03, 0.0, y_sof + 0.03, id_ * 0.5, chamfer=0.003)
    ceil.box("warm_luminaire", 0.03, 0.024, id_, -iw * 0.5, y_sof + 0.03, 0.0, chamfer=0.003)
    ceil.box("warm_luminaire", 0.03, 0.024, id_, iw * 0.5, y_sof + 0.03, 0.0, chamfer=0.003)

    return {
        "core": core,
        "N": w_n,
        "S": w_s,
        "W": w_w,
        "E": w_e,
        "ceiling": ceil,
    }


# ---------------------------------------------------------------------------
# Windows with Pleated Floor-to-Ceiling Drapery Curtains & Panelled Doors
# ---------------------------------------------------------------------------
def _wall_axes(wall_key: str):
    """For wall 'N' (-Z), 'S' (+Z), 'W' (-X), 'E' (+X), return inward normal (nx, nz), tangent (tx, tz), and quad ry."""
    if wall_key == "N":
        return (0.0, 1.0), (1.0, 0.0), 0.0
    if wall_key == "S":
        return (0.0, -1.0), (-1.0, 0.0), math.pi
    if wall_key == "W":
        return (1.0, 0.0), (0.0, -1.0), math.pi * 0.5
    return (-1.0, 0.0), (0.0, 1.0), -math.pi * 0.5


def add_interior_window_with_curtains(
    wall_nb: NodeBuilder,
    wall_key: str,
    wall_coord: float,
    lat_center: float,
    y_sill: float,
    win_w: float,
    win_h: float,
    *,
    mullions: int = 2,
    curtains: bool = True,
) -> None:
    """
    Architectural casement window mounted on the inward face of wall_key at wall_coord,
    complete with timber sill, anodized mullions, daylight exterior view quad,
    champagne-brass curtain rod, and sinusoidal pleated linen drapery panels!
    """
    (nx, nz), (tx, tz), ry = _wall_axes(wall_key)

    def pbox(mat: str, bw: float, bh: float, bd: float, lat: float, yy: float, inward: float, ch: float = 0.006):
        cx = (wall_coord + nx * inward) if abs(nx) > 0.5 else (lat_center + tx * lat)
        cz = (wall_coord + nz * inward) if abs(nz) > 0.5 else (lat_center + tz * lat)
        if abs(nz) > 0.5:
            wall_nb.box(mat, bw, bh, bd, cx, yy, cz, chamfer=ch)
        else:
            wall_nb.box(mat, bd, bh, bw, cx, yy, cz, chamfer=ch)

    # Outer timber casing & stone/oak sill board
    pbox("walnut", win_w + 0.14, 0.07, 0.055, 0.0, y_sill + win_h, 0.025)
    pbox("travertine", win_w + 0.18, 0.045, 0.14, 0.0, y_sill - 0.045, 0.055, 0.008)
    for s in (-1, 1):
        pbox("walnut", 0.07, win_h + 0.04, 0.05, s * (win_w * 0.5 + 0.035), y_sill - 0.02, 0.024)

    # Graphite casement frame + mullions + transom
    ft = 0.048
    pbox("graphite_metal", win_w, ft, 0.06, 0.0, y_sill, 0.03)
    pbox("graphite_metal", win_w, ft, 0.06, 0.0, y_sill + win_h - ft, 0.03)
    pbox("graphite_metal", ft, win_h, 0.06, -win_w * 0.5 + ft * 0.5, y_sill, 0.03)
    pbox("graphite_metal", ft, win_h, 0.06, win_w * 0.5 - ft * 0.5, y_sill, 0.03)
    for m in range(1, mullions):
        mlat = -win_w * 0.5 + (win_w / mullions) * m
        pbox("graphite_metal", 0.038, win_h - ft * 2, 0.05, mlat, y_sill + ft, 0.032)
    pbox("graphite_metal", win_w - ft * 2, 0.036, 0.05, 0.0, y_sill + win_h * 0.70, 0.032)

    # Daylight scenery pane
    qx = (wall_coord + nx * 0.024) if abs(nx) > 0.5 else lat_center
    qz = (wall_coord + nz * 0.024) if abs(nz) > 0.5 else lat_center
    wall_nb.quad("daylight_glass", win_w - 0.08, win_h - 0.08, qx, y_sill + win_h * 0.5, qz, ry=ry)

    if not curtains:
        return

    # Champagne-brass curtain rod + finials above window
    rod_y = y_sill + win_h + 0.14
    rod_half = win_w * 0.5 + 0.34
    ax = (wall_coord + nx * 0.11) if abs(nx) > 0.5 else (lat_center - tx * rod_half)
    az = (wall_coord + nz * 0.11) if abs(nz) > 0.5 else (lat_center - tz * rod_half)
    bx = (wall_coord + nx * 0.11) if abs(nx) > 0.5 else (lat_center + tx * rod_half)
    bz = (wall_coord + nz * 0.11) if abs(nz) > 0.5 else (lat_center + tz * rod_half)
    wall_nb.tube("champagne_brass", [(ax, rod_y, az), (bx, rod_y, bz)], [0.015, 0.015], segments=10)
    for s in (-1, 1):
        pbox("champagne_brass", 0.03, 0.03, 0.10, s * (rod_half - 0.08), rod_y - 0.015, 0.055, 0.004)

    # Sinusoidal 3D pleated floor-to-ceiling linen curtain panels on left & right of window!
    curt_w = min(0.46, win_w * 0.28)
    curt_top = rod_y - 0.02
    curt_bot = 0.03
    curt_h = curt_top - curt_bot
    folds = 18
    for side in (-1, 1):
        lat_start = side * (win_w * 0.5 - 0.08)
        lat_end = side * (win_w * 0.5 + curt_w - 0.08)
        l0, l1 = min(lat_start, lat_end), max(lat_start, lat_end)
        xs = np.linspace(l0, l1, folds + 1)
        poly = []
        for i, lx in enumerate(xs):
            wave = math.sin((i / folds) * math.pi * 5.5) * 0.036
            poly.append((lx, 0.11 + wave))
        for i, lx in enumerate(reversed(xs)):
            idx_rev = folds - i
            wave = math.sin((idx_rev / folds) * math.pi * 5.5) * 0.036
            poly.append((lx, 0.095 + wave))
        # Build vertical pleated curtain strip directly as quads for crisp smooth normals
        bucket = wall_nb.bucket("curtain_linen")
        verts = []
        norms = []
        idxs = []
        for i in range(folds):
            la, lb = float(xs[i]), float(xs[i + 1])
            wa = 0.11 + math.sin((i / folds) * math.pi * 5.5) * 0.038
            wb = 0.11 + math.sin(((i + 1) / folds) * math.pi * 5.5) * 0.038
            pa_x = (wall_coord + nx * wa) if abs(nx) > 0.5 else (lat_center + tx * la)
            pa_z = (wall_coord + nz * wa) if abs(nz) > 0.5 else (lat_center + tz * la)
            pb_x = (wall_coord + nx * wb) if abs(nx) > 0.5 else (lat_center + tx * lb)
            pb_z = (wall_coord + nz * wb) if abs(nz) > 0.5 else (lat_center + tz * lb)
            dx_e = pb_x - pa_x
            dz_e = pb_z - pa_z
            n_cand = np.array([-dz_e, 0.0, dx_e], dtype=np.float32)
            if n_cand[0] * nx + n_cand[2] * nz < 0:
                n_cand = -n_cand
            n_cand /= max(float(np.linalg.norm(n_cand)), 1e-6)
            v0 = len(verts)
            verts.extend([
                [pa_x, curt_bot, pa_z],
                [pb_x, curt_bot, pb_z],
                [pb_x, curt_bot + curt_h, pb_z],
                [pa_x, curt_bot + curt_h, pa_z],
            ])
            norms.extend([n_cand, n_cand, n_cand, n_cand])
            idxs.extend([v0, v0 + 1, v0 + 2, v0, v0 + 2, v0 + 3])
        bucket.add_raw(np.asarray(verts, dtype=np.float32), np.asarray(norms, dtype=np.float32), np.asarray(idxs, dtype=np.uint32))


def add_panel_door(
    wall_nb: NodeBuilder,
    wall_key: str,
    wall_coord: float,
    lat_center: float,
    *,
    door_w: float = 0.98,
    door_h: float = 2.18,
    double_leaf: bool = False,
) -> None:
    """Architectural recessed-panel walnut/teak interior door with architrave casing, transom & brass lever."""
    (nx, nz), (tx, tz), _ = _wall_axes(wall_key)

    def pbox(mat: str, bw: float, bh: float, bd: float, lat: float, yy: float, inward: float, ch: float = 0.006):
        cx = (wall_coord + nx * inward) if abs(nx) > 0.5 else (lat_center + tx * lat)
        cz = (wall_coord + nz * inward) if abs(nz) > 0.5 else (lat_center + tz * lat)
        if abs(nz) > 0.5:
            wall_nb.box(mat, bw, bh, bd, cx, yy, cz, chamfer=ch)
        else:
            wall_nb.box(mat, bd, bh, bw, cx, yy, cz, chamfer=ch)

    # Door architrave jambs, header & threshold
    pbox("walnut", door_w + 0.16, 0.08, 0.055, 0.0, door_h, 0.026, 0.008)
    for s in (-1, 1):
        pbox("walnut", 0.08, door_h, 0.055, s * (door_w * 0.5 + 0.04), 0.0, 0.026, 0.008)
    pbox("travertine", door_w + 0.04, 0.018, 0.09, 0.0, 0.0, 0.035, 0.004)

    # Door leaf / leaves with raised architectural stile-and-rail panels
    leaves = [(-door_w * 0.25, door_w * 0.49), (door_w * 0.25, door_w * 0.49)] if double_leaf else [(0.0, door_w - 0.02)]
    for l_off, lw in leaves:
        pbox("teak", lw, door_h - 0.02, 0.042, l_off, 0.018, 0.022, 0.006)
        pbox("walnut", lw - 0.16, 0.68, 0.014, l_off, 0.18, 0.044, 0.005)
        pbox("walnut", lw - 0.16, 1.02, 0.014, l_off, 0.98, 0.044, 0.005)

    # Champagne-brass escutcheon plate & lever handle
    if double_leaf:
        for s in (-1, 1):
            pbox("champagne_brass", 0.032, 0.18, 0.014, s * 0.07, 0.96, 0.048, 0.003)
            pbox("champagne_brass", 0.11, 0.022, 0.045, s * 0.11, 1.04, 0.068, 0.004)
    else:
        h_lat = door_w * 0.36
        pbox("champagne_brass", 0.034, 0.18, 0.014, h_lat, 0.96, 0.048, 0.003)
        pbox("champagne_brass", 0.12, 0.022, 0.045, h_lat - 0.04, 1.04, 0.068, 0.004)


def add_ceiling_fan(ceil_nb: NodeBuilder, cx: float, y_ceil: float, cz: float, span_r: float = 0.68) -> None:
    """Architectural 3-blade sculpted walnut & graphite ceiling fan."""
    ceil_nb.lathe(
        "graphite_metal",
        [(0.0, 0.0), (0.08, 0.0), (0.07, -0.04), (0.022, -0.05), (0.022, -0.26), (0.13, -0.28), (0.14, -0.34), (0.0, -0.35)],
        cx,
        y_ceil,
        cz,
        segments=18,
    )
    for b in range(3):
        ang = b * (math.tau / 3.0)
        bx = cx + math.cos(ang) * (span_r * 0.55)
        bz = cz + math.sin(ang) * (span_r * 0.55)
        ceil_nb.box("walnut", span_r * 0.88, 0.016, 0.13, bx, y_ceil - 0.32, bz, chamfer=0.004, ry=-ang)


def add_pendant_light(ceil_nb: NodeBuilder, cx: float, y_ceil: float, cz: float, drop: float = 0.72, shade_r: float = 0.22) -> None:
    """Warm architectural dome/globe pendant luminaire suspended from ceiling."""
    ceil_nb.tube("obsidian_metal", [(cx, y_ceil, cz), (cx, y_ceil - drop, cz)], [0.008, 0.008], segments=8)
    ceil_nb.lathe(
        "champagne_brass",
        [(0.0, 0.0), (0.06, 0.0), (shade_r * 0.72, -0.08), (shade_r, -0.18), (shade_r * 0.96, -0.20), (0.0, -0.19)],
        cx,
        y_ceil - drop + 0.16,
        cz,
        segments=22,
    )
    ceil_nb.lathe(
        "warm_luminaire",
        [(0.0, -0.10), (shade_r * 0.45, -0.14), (shade_r * 0.52, -0.22), (0.30 * shade_r, -0.27), (0.0, -0.28)],
        cx,
        y_ceil - drop + 0.16,
        cz,
        segments=18,
    )


def add_framed_wall_art(
    wall_nb: NodeBuilder,
    wall_key: str,
    wall_coord: float,
    lat_center: float,
    y_center: float,
    w: float = 0.78,
    h: float = 0.98,
) -> None:
    """Minimalist architectural relief artwork in a slim walnut & brass shadow frame."""
    (nx, nz), (tx, tz), _ = _wall_axes(wall_key)

    def pbox(mat: str, bw: float, bh: float, bd: float, lat: float, yy: float, inward: float):
        cx = (wall_coord + nx * inward) if abs(nx) > 0.5 else (lat_center + tx * lat)
        cz = (wall_coord + nz * inward) if abs(nz) > 0.5 else (lat_center + tz * lat)
        if abs(nz) > 0.5:
            wall_nb.box(mat, bw, bh, bd, cx, yy, cz, chamfer=0.004)
        else:
            wall_nb.box(mat, bd, bh, bw, cx, yy, cz, chamfer=0.004)

    y0 = y_center - h * 0.5
    pbox("walnut", w, h, 0.032, 0.0, y0, 0.018)
    pbox("plaster_warm", w - 0.06, h - 0.06, 0.012, 0.0, y0 + 0.03, 0.034)
    pbox("travertine", w * 0.54, h * 0.56, 0.010, -w * 0.06, y0 + h * 0.22, 0.041)
    pbox("champagne_brass", w * 0.28, h * 0.32, 0.012, w * 0.12, y0 + h * 0.28, 0.045)


# ---------------------------------------------------------------------------
# High-Craft Furniture Builders (Beds, Bunks, Wardrobes, Desks, Chairs, Sofas)
# ---------------------------------------------------------------------------
def _place_local(
    nb: NodeBuilder,
    origin: tuple[float, float, float],
    ry: float,
    mat: str,
    w: float,
    h: float,
    d: float,
    lx: float,
    ly: float,
    lz: float,
    chamfer: float = 0.014,
    local_ry: float = 0.0,
) -> None:
    ca, sa = math.cos(ry), math.sin(ry)
    wx = origin[0] + lx * ca + lz * sa
    wy = origin[1] + ly
    wz = origin[2] - lx * sa + lz * ca
    nb.box(mat, w, h, d, wx, wy, wz, chamfer=chamfer, ry=ry + local_ry)


def add_realistic_bed(
    nb: NodeBuilder,
    cx: float,
    y0: float,
    cz: float,
    *,
    ry: float = 0.0,
    bed_w: float = 1.06,
    bed_l: float = 2.08,
    throw_mat: str = "throw_champagne",
) -> None:
    """
    Single hospitality residence bed centred at (cx, y0, cz), headboard at local -Z, foot at +Z:
    tapered solid-oak legs, timber platform rail, fluted upholstered headboard in oak surround,
    chamfered orthopaedic mattress, folded crisp linen duvet, champagne throw blanket, and two plump pillows.
    """
    org = (cx, y0, cz)
    # 4 solid oak corner legs
    for sx in (-1, 1):
        for sz in (-1, 1):
            _place_local(nb, org, ry, "walnut", 0.065, 0.22, 0.065, sx * (bed_w * 0.5 - 0.06), 0.0, sz * (bed_l * 0.5 - 0.06), 0.012)

    # Oak bedstead perimeter frame
    _place_local(nb, org, ry, "teak", bed_w + 0.05, 0.15, bed_l + 0.05, 0.0, 0.18, 0.0, 0.018)

    # Tall oak headboard frame + upholstered bouclé headboard cushion panels at -Z
    hb_z = -bed_l * 0.5 - 0.01
    _place_local(nb, org, ry, "walnut", bed_w + 0.10, 1.06, 0.065, 0.0, 0.0, hb_z, 0.016)
    for p_i in range(3):
        px = (-1 + p_i) * (bed_w * 0.31)
        _place_local(nb, org, ry, "boucle_oat", bed_w * 0.29, 0.64, 0.055, px, 0.34, hb_z + 0.036, 0.018)

    # Orthopaedic mattress + crisp folded ivory duvet + folded sheet collar + textured foot throw
    _place_local(nb, org, ry, "bed_linen", bed_w - 0.04, 0.21, bed_l - 0.06, 0.0, 0.31, 0.02, 0.042)
    _place_local(nb, org, ry, "bed_linen", bed_w + 0.01, 0.09, bed_l * 0.66, 0.0, 0.46, 0.28, 0.035)
    _place_local(nb, org, ry, "cream_millwork", bed_w + 0.015, 0.045, 0.22, 0.0, 0.51, -0.34, 0.018)
    _place_local(nb, org, ry, throw_mat, bed_w + 0.03, 0.065, 0.54, 0.0, 0.505, bed_l * 0.5 - 0.34, 0.022)

    # Back bolster pillow + front accent pillow
    _place_local(nb, org, ry, "bed_linen", bed_w * 0.68, 0.14, 0.34, 0.0, 0.51, -bed_l * 0.5 + 0.30, 0.045)
    _place_local(nb, org, ry, throw_mat, bed_w * 0.44, 0.11, 0.24, 0.0, 0.53, -bed_l * 0.5 + 0.52, 0.035)


def add_nightstand_with_lamp(nb: NodeBuilder, cx: float, y0: float, cz: float, ry: float = 0.0) -> None:
    """Solid-oak bedside nightstand with drawer pull & warm ceramic drum table lamp."""
    org = (cx, y0, cz)
    _place_local(nb, org, ry, "teak", 0.48, 0.44, 0.42, 0.0, 0.08, 0.0, 0.014)
    for sx in (-0.19, 0.19):
        for sz in (-0.16, 0.16):
            _place_local(nb, org, ry, "walnut", 0.04, 0.09, 0.04, sx, 0.0, sz, 0.006)
    _place_local(nb, org, ry, "cream_millwork", 0.40, 0.16, 0.02, 0.0, 0.31, 0.21, 0.005)
    _place_local(nb, org, ry, "champagne_brass", 0.11, 0.018, 0.025, 0.0, 0.39, 0.225, 0.004)

    # Turned ceramic lamp base + warm glowing linen shade
    nb.lathe(
        "ceramic_ivory",
        [(0.0, 0.0), (0.075, 0.0), (0.095, 0.08), (0.08, 0.17), (0.028, 0.21), (0.028, 0.24), (0.0, 0.24)],
        cx,
        y0 + 0.52,
        cz,
        segments=18,
    )
    nb.lathe(
        "warm_luminaire",
        [(0.11, 0.21), (0.145, 0.21), (0.125, 0.39), (0.09, 0.39), (0.0, 0.38)],
        cx,
        y0 + 0.52,
        cz,
        segments=20,
    )


def add_realistic_bunk_bed(
    nb: NodeBuilder,
    cx: float,
    y0: float,
    cz: float,
    *,
    ry: float = 0.0,
    bed_w: float = 1.06,
    bed_l: float = 2.12,
) -> None:
    """
    Architectural two-tier student bunk system (2 berths):
    powder-coated obsidian steel corner posts, solid-oak berth frames & privacy headboards,
    2 orthopaedic mattresses with pillows & throws, upper safety guardrails, integrated rung ladder,
    under-bed roll-out storage drawers, and individual berth reading sconces!
    """
    org = (cx, y0, cz)
    ca, sa = math.cos(ry), math.sin(ry)

    # 4 full-height structural tubular steel posts
    for sx in (-1, 1):
        for sz in (-1, 1):
            lx, lz = sx * (bed_w * 0.5 + 0.01), sz * (bed_l * 0.5 + 0.01)
            wx = cx + lx * ca + lz * sa
            wz = cz - lx * sa + lz * ca
            nb.tube("obsidian_metal", [(wx, y0, wz), (wx, y0 + 1.98, wz)], [0.032, 0.032], segments=12)

    # Under-bed twin storage drawers
    for dz in (-0.48, 0.48):
        _place_local(nb, org, ry, "cream_millwork", bed_w - 0.06, 0.20, 0.88, 0.0, 0.04, dz, 0.01)
        _place_local(nb, org, ry, "champagne_brass", 0.018, 0.02, 0.14, bed_w * 0.5 - 0.02, 0.15, dz, 0.004)

    # Lower berth (y = 0.28) & Upper berth (y = 1.32)
    for b_idx, by in enumerate((0.28, 1.32)):
        _place_local(nb, org, ry, "teak", bed_w + 0.02, 0.11, bed_l + 0.02, 0.0, by, 0.0, 0.012)
        _place_local(nb, org, ry, "walnut", bed_w - 0.02, 0.42, 0.045, 0.0, by + 0.11, -bed_l * 0.5 + 0.02, 0.01)
        _place_local(nb, org, ry, "walnut", bed_w - 0.02, 0.28, 0.045, 0.0, by + 0.11, bed_l * 0.5 - 0.02, 0.01)
        _place_local(nb, org, ry, "bed_linen", bed_w - 0.06, 0.17, bed_l - 0.10, 0.0, by + 0.10, 0.0, 0.032)
        _place_local(nb, org, ry, "bed_linen", bed_w - 0.04, 0.06, bed_l * 0.62, 0.0, by + 0.23, 0.24, 0.024)
        t_mat = "throw_champagne" if b_idx == 0 else "upholstery_taupe"
        _place_local(nb, org, ry, t_mat, bed_w - 0.02, 0.05, 0.46, 0.0, by + 0.26, bed_l * 0.5 - 0.34, 0.018)
        _place_local(nb, org, ry, "bed_linen", bed_w * 0.62, 0.11, 0.30, 0.0, by + 0.27, -bed_l * 0.5 + 0.26, 0.035)
        # Individual warm reading light sconce at headboard
        _place_local(nb, org, ry, "warm_luminaire", 0.12, 0.05, 0.06, 0.0, by + 0.44, -bed_l * 0.5 + 0.06, 0.008)

    # Upper safety guardrails (full length on -X side, partial on +X leaving ladder opening at foot)
    _place_local(nb, org, ry, "obsidian_metal", 0.032, 0.032, bed_l - 0.06, -bed_w * 0.5, 1.72, 0.0, 0.005)
    _place_local(nb, org, ry, "teak", 0.028, 0.16, bed_l - 0.14, -bed_w * 0.5, 1.52, 0.0, 0.006)
    _place_local(nb, org, ry, "obsidian_metal", 0.032, 0.032, bed_l * 0.66, bed_w * 0.5, 1.72, -bed_l * 0.16, 0.005)
    _place_local(nb, org, ry, "teak", 0.028, 0.16, bed_l * 0.64, bed_w * 0.5, 1.52, -bed_l * 0.16, 0.006)

    # Integrated access ladder on +X foot side
    lad_z0, lad_z1 = bed_l * 0.22, bed_l * 0.46
    for lz in (lad_z0, lad_z1):
        _place_local(nb, org, ry, "obsidian_metal", 0.032, 1.46, 0.032, bed_w * 0.5 + 0.03, 0.24, lz, 0.005)
    for r_i in range(5):
        _place_local(nb, org, ry, "champagne_brass", 0.035, 0.028, lad_z1 - lad_z0, bed_w * 0.5 + 0.03, 0.42 + r_i * 0.26, (lad_z0 + lad_z1) * 0.5, 0.005)


def add_wardrobe_bank(
    nb: NodeBuilder,
    cx: float,
    y0: float,
    cz: float,
    *,
    units: int = 1,
    unit_w: float = 0.86,
    h: float = 2.24,
    d: float = 0.58,
    ry: float = 0.0,
) -> None:
    """Full-height architectural wardrobe / personal locker millwork facing local +Z."""
    org = (cx, y0, cz)
    total_w = units * unit_w
    # Walnut plinth + carcass + top crown reveal
    _place_local(nb, org, ry, "walnut", total_w + 0.04, 0.09, d, 0.0, 0.0, 0.0, 0.008)
    _place_local(nb, org, ry, "teak", total_w + 0.04, h - 0.09, d - 0.02, 0.0, 0.09, -0.01, 0.012)

    for i in range(units):
        ux = -total_w * 0.5 + unit_w * (i + 0.5)
        # Main tall door + upper luggage cabinet door in warm cream millwork
        main_h = (h - 0.15) * 0.74
        top_h = (h - 0.15) * 0.24
        _place_local(nb, org, ry, "cream_millwork", unit_w - 0.035, main_h, 0.026, ux, 0.11, d * 0.5, 0.006)
        _place_local(nb, org, ry, "cream_millwork", unit_w - 0.035, top_h, 0.026, ux, 0.13 + main_h, d * 0.5, 0.006)
        # Champagne-brass vertical architectural pull + lock escutcheon
        hx = ux + (unit_w * 0.34 if i % 2 == 0 else -unit_w * 0.34)
        _place_local(nb, org, ry, "champagne_brass", 0.022, 0.34, 0.032, hx, 0.92, d * 0.5 + 0.02, 0.004)


def add_ergonomic_chair(nb: NodeBuilder, cx: float, y0: float, cz: float, ry: float = 0.0, seat_mat: str = "upholstery_charcoal") -> None:
    """Sculpted hospitality study / dining chair facing local -Z (tucked toward -Z desk/table)."""
    org = (cx, y0, cz)
    # 4 splayed tapered legs
    for sx in (-0.19, 0.19):
        for sz in (-0.18, 0.19):
            _place_local(nb, org, ry, "walnut", 0.036, 0.45, 0.036, sx, 0.0, sz, 0.006)
    # Upholstered seat cushion + oak under-frame
    _place_local(nb, org, ry, "teak", 0.44, 0.035, 0.42, 0.0, 0.42, 0.0, 0.008)
    _place_local(nb, org, ry, seat_mat, 0.45, 0.055, 0.43, 0.0, 0.445, 0.0, 0.018)
    # Curved wrap-around bentwood & upholstered backrest at local +Z
    _place_local(nb, org, ry, "walnut", 0.035, 0.36, 0.035, -0.19, 0.45, 0.19, 0.006)
    _place_local(nb, org, ry, "walnut", 0.035, 0.36, 0.035, 0.19, 0.45, 0.19, 0.006)
    _place_local(nb, org, ry, "teak", 0.46, 0.19, 0.038, 0.0, 0.65, 0.20, 0.012)
    _place_local(nb, org, ry, seat_mat, 0.42, 0.15, 0.032, 0.0, 0.67, 0.18, 0.012)


def add_study_desk(
    nb: NodeBuilder,
    cx: float,
    y0: float,
    cz: float,
    *,
    width: float = 1.25,
    depth: float = 0.64,
    seats: int = 1,
    ry: float = 0.0,
    privacy_divider: bool = False,
) -> None:
    """
    Architectural study desk / academic counter (user sits on +Z side facing -Z):
    chamfered solid-oak worktop, graphite portal frame legs, drawer pedestal, power outlet plate,
    articulated brass architect task lamp(s), open laptop / stacked books, and ergonomic chair(s).
    """
    org = (cx, y0, cz)
    # Chamfered solid oak worktop at y = 0.74
    _place_local(nb, org, ry, "teak", width, 0.042, depth, 0.0, 0.72, 0.0, 0.012)
    # Modesty panel
    _place_local(nb, org, ry, "walnut", width - 0.12, 0.32, 0.022, 0.0, 0.38, -depth * 0.5 + 0.06, 0.005)
    # Sleek obsidian steel portal legs
    for sx in (-width * 0.5 + 0.05, width * 0.5 - 0.05):
        _place_local(nb, org, ry, "obsidian_metal", 0.042, 0.72, 0.042, sx, 0.0, -depth * 0.5 + 0.06, 0.006)
        _place_local(nb, org, ry, "obsidian_metal", 0.042, 0.72, 0.042, sx, 0.0, depth * 0.5 - 0.06, 0.006)
        _place_local(nb, org, ry, "obsidian_metal", 0.042, 0.038, depth - 0.12, sx, 0.02, 0.0, 0.006)

    if seats == 1:
        # Under-desk 2-drawer oak pedestal on right
        _place_local(nb, org, ry, "cream_millwork", 0.36, 0.34, depth - 0.14, width * 0.5 - 0.25, 0.37, 0.0, 0.008)
        _place_local(nb, org, ry, "champagne_brass", 0.10, 0.015, 0.02, width * 0.5 - 0.25, 0.62, depth * 0.5 - 0.06, 0.003)

    if privacy_divider:
        _place_local(nb, org, ry, "boucle_oat", width, 0.38, 0.032, 0.0, 0.76, -depth * 0.5 + 0.02, 0.008)
        for sx in (-1, 1):
            _place_local(nb, org, ry, "walnut", 0.026, 0.38, depth * 0.45, sx * (width * 0.5 - 0.015), 0.76, -depth * 0.26, 0.006)

    ca, sa = math.cos(ry), math.sin(ry)
    spacing = width / seats
    for i in range(seats):
        sx = -width * 0.5 + spacing * (i + 0.5)
        if seats > 1 and i > 0:
            _place_local(nb, org, ry, "walnut", 0.024, 0.28, depth * 0.42, -width * 0.5 + spacing * i, 0.76, -depth * 0.24, 0.005)
        # Task lamp at top-left of each station
        lx, lz = sx - min(0.32, spacing * 0.32), -depth * 0.5 + 0.16
        wx = cx + lx * ca + lz * sa
        wz = cz - lx * sa + lz * ca
        nb.lathe("champagne_brass", [(0.0, 0.0), (0.075, 0.0), (0.07, 0.022), (0.0, 0.024)], wx, y0 + 0.762, wz, segments=16)
        nb.tube("champagne_brass", [(wx, y0 + 0.78, wz), (wx, y0 + 1.08, wz), (wx + 0.06 * sa, y0 + 1.15, wz + 0.06 * ca)], [0.010, 0.010, 0.009], segments=8)
        _place_local(nb, org, ry, "warm_luminaire", 0.11, 0.045, 0.08, lx, 1.10, lz + 0.07, 0.01)

        # Stacked hardcover books + sleek open notebook/laptop
        _place_local(nb, org, ry, "book_obsidian", 0.22, 0.032, 0.16, sx + min(0.28, spacing * 0.26), 0.762, -depth * 0.20, 0.004)
        _place_local(nb, org, ry, "book_gold", 0.20, 0.028, 0.15, sx + min(0.28, spacing * 0.26), 0.794, -depth * 0.20, 0.004, local_ry=0.08)
        _place_local(nb, org, ry, "book_ivory", 0.32, 0.012, 0.22, sx, 0.762, 0.06, 0.003)

        # Ergonomic study chair
        ch_z = depth * 0.5 + 0.18
        cwx = cx + sx * ca + ch_z * sa
        cwz = cz - sx * sa + ch_z * ca
        add_ergonomic_chair(nb, cwx, y0, cwz, ry=ry)


def add_bookcase(
    nb: NodeBuilder,
    cx: float,
    y0: float,
    cz: float,
    *,
    w: float = 1.8,
    h: float = 2.35,
    d: float = 0.36,
    shelves: int = 5,
    ry: float = 0.0,
    seed: int = 701,
) -> None:
    """Architectural walnut bookcase populated with realistic varied hardcover book rows."""
    org = (cx, y0, cz)
    rng = np.random.default_rng(seed)
    _place_local(nb, org, ry, "walnut", w, h, 0.026, 0.0, 0.0, -d * 0.5 + 0.013, 0.006)
    for sx in (-w * 0.5 + 0.02, w * 0.5 - 0.02):
        _place_local(nb, org, ry, "walnut", 0.04, h, d, sx, 0.0, 0.0, 0.006)
    _place_local(nb, org, ry, "walnut", w, 0.06, d, 0.0, 0.0, 0.0, 0.006)
    _place_local(nb, org, ry, "walnut", w + 0.04, 0.05, d + 0.03, 0.0, h - 0.05, 0.01, 0.008)

    book_mats = ("book_obsidian", "book_gold", "book_ivory", "walnut", "cream_millwork")
    span_h = (h - 0.14) / shelves
    for s_i in range(shelves):
        sy = 0.06 + s_i * span_h
        if s_i > 0:
            _place_local(nb, org, ry, "teak", w - 0.08, 0.028, d - 0.03, 0.0, sy, 0.01, 0.005)
        # Warm shelf LED strip on upper shelves
        if s_i in (2, 4):
            _place_local(nb, org, ry, "warm_luminaire", w - 0.16, 0.012, 0.018, 0.0, sy + span_h - 0.03, d * 0.35, 0.002)
        # Populate books across shelf
        cursor = -w * 0.5 + 0.09
        limit = w * 0.5 - 0.10
        while cursor < limit:
            if rng.random() < 0.16:
                cursor += float(rng.uniform(0.08, 0.18))
                continue
            bw = float(rng.uniform(0.028, 0.052))
            bh = min(span_h - 0.08, float(rng.uniform(0.19, 0.27)))
            bd = float(rng.uniform(0.18, 0.23))
            bmat = book_mats[int(rng.integers(0, len(book_mats)))]
            _place_local(nb, org, ry, bmat, bw, bh, bd, cursor + bw * 0.5, sy + 0.028, -0.01, 0.004)
            cursor += bw + 0.005


def add_lounge_armchair(nb: NodeBuilder, cx: float, y0: float, cz: float, ry: float = 0.0, mat_key: str = "boucle_oat") -> None:
    """Sculpted hospitality lounge armchair with walnut frame, plush seat, angled back & lumbar pillow."""
    org = (cx, y0, cz)
    for sx in (-0.34, 0.34):
        for sz in (-0.32, 0.32):
            _place_local(nb, org, ry, "walnut", 0.048, 0.24, 0.048, sx, 0.0, sz, 0.008)
        _place_local(nb, org, ry, "walnut", 0.065, 0.34, 0.72, sx, 0.22, 0.0, 0.014)
    _place_local(nb, org, ry, "teak", 0.74, 0.08, 0.72, 0.0, 0.18, 0.0, 0.012)
    _place_local(nb, org, ry, mat_key, 0.62, 0.16, 0.64, 0.0, 0.26, 0.03, 0.038)
    _place_local(nb, org, ry, mat_key, 0.62, 0.44, 0.15, 0.0, 0.38, -0.26, 0.038)
    _place_local(nb, org, ry, "throw_champagne", 0.38, 0.18, 0.10, 0.0, 0.42, -0.14, 0.028)


def add_potted_plant(nb: NodeBuilder, cx: float, y0: float, cz: float, scale: float = 1.0, seed: int = 801) -> None:
    """Turned ceramic planter with soil, organic woody stems, and lush botanical foliage crown."""
    rng = np.random.default_rng(seed)
    h_pot = 0.42 * scale
    r_pot = 0.22 * scale
    nb.lathe(
        "ceramic_ivory",
        [(0.0, 0.0), (r_pot * 0.72, 0.0), (r_pot, h_pot * 0.55), (r_pot * 0.94, h_pot), (r_pot * 0.84, h_pot), (r_pot * 0.84, h_pot * 0.88), (0.0, h_pot * 0.88)],
        cx,
        y0,
        cz,
        segments=20,
    )
    nb.lathe("soil", [(0.0, 0.0), (r_pot * 0.83, 0.0), (r_pot * 0.83, 0.03), (0.0, 0.03)], cx, y0 + h_pot * 0.86, cz, segments=16)
    for b_ang in (0.2, 2.3, 4.4):
        tx = cx + math.cos(b_ang) * 0.10 * scale
        tz = cz + math.sin(b_ang) * 0.10 * scale
        nb.tube(
            "walnut",
            [(cx, y0 + h_pot * 0.85, cz), ((cx + tx) * 0.5, y0 + h_pot + 0.35 * scale, (cz + tz) * 0.5), (tx, y0 + h_pot + 0.68 * scale, tz)],
            [0.024 * scale, 0.018 * scale, 0.010 * scale],
            segments=8,
        )
    add_foliage_lobe(nb, "foliage_0", (cx, y0 + h_pot + 0.68 * scale, cz), (0.42 * scale, 0.46 * scale, 0.42 * scale), 26, 0.36 * scale, rng)


def add_foliage_lobe(
    nb: NodeBuilder,
    mat_key: str,
    center: tuple[float, float, float],
    radii: tuple[float, float, float],
    card_count: int,
    card_size: float,
    rng: np.random.Generator,
) -> None:
    """Outward-normal botanical leaf-cluster cards inside an ellipsoidal volume."""
    cx, cy, cz = center
    rx, ry, rz = radii
    bucket = nb.bucket(mat_key)
    corners = np.array([[-0.5, -0.5, 0.0], [0.5, -0.5, 0.0], [0.5, 0.5, 0.0], [-0.5, 0.5, 0.0]], dtype=np.float32)
    uv_q = np.array([[0.0, 1.0], [1.0, 1.0], [1.0, 0.0], [0.0, 0.0]], dtype=np.float32)
    idx_q = np.array([0, 1, 2, 0, 2, 3], dtype=np.uint32)

    all_pos, all_nor, all_uv, all_idx = [], [], [], []
    v_off = 0
    for _ in range(card_count):
        theta = float(rng.uniform(0, math.tau))
        phi = math.acos(float(rng.uniform(-0.82, 1.0)))
        rr = 0.48 + 0.52 * math.sqrt(float(rng.uniform(0, 1)))
        px = cx + math.sin(phi) * math.cos(theta) * rx * rr
        py = cy + math.cos(phi) * ry * rr
        pz = cz + math.sin(phi) * math.sin(theta) * rz * rr
        R = rot_matrix(float(rng.uniform(0, math.pi)), float(rng.uniform(0, math.tau)), float(rng.uniform(0, math.pi)))
        sz = card_size * float(rng.uniform(0.82, 1.22))
        verts = (corners * sz) @ R.T + np.array([px, py, pz], dtype=np.float32)
        out_n = verts - np.array([cx, cy - ry * 0.25, cz], dtype=np.float32)
        out_n /= np.maximum(np.linalg.norm(out_n, axis=1, keepdims=True), 1e-5)
        all_pos.append(verts)
        all_nor.append(out_n)
        all_uv.append(uv_q)
        all_idx.append(idx_q + v_off)
        v_off += 4
    if all_pos:
        bucket.add_raw(np.vstack(all_pos), np.vstack(all_nor), np.concatenate(all_idx), uv=np.vstack(all_uv))
