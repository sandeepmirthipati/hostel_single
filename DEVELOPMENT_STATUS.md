# SHMS – Development Status

**Project:** Single Hostel Management System (SHMS)  
**Workspace:** `d:\xampp\htdocs\hostel`  
**Current Milestone:** Review 1 Complete — Public Homepage, 4+4 Dedicated 3D Environments, & Role-Based Login Modal  
**Last Updated:** 2026-12-13

---

## 1. Phase 1 Audit Findings (Why Legacy Models Appeared Previously)

1. **Active Dev Servers:** Both `php artisan serve` (`http://127.0.0.1:8000`) and Vite HMR (`public/hot` -> `http://[::1]:5173`) were running concurrently. When CSS palette tokens were updated prior to replacing `resources/js/app.js` imports, Vite HMR refreshed the live page with the new palette while still mounting the legacy procedural files.
2. **Legacy 3D Implementation Identified:**
   - **Zero `.glb` / `.gltf` assets** previously existed anywhere in `public/`.
   - `resources/js/three/heroCampus.js` constructed the building entirely from scaled unit cubes (`BoxGeometry(1,1,1)`), cylinders, and low-poly `IcosahedronGeometry(0.5, 0)` trees via `resources/js/three/core.js`.
   - `resources/js/three/facilitiesCampus.js` renders all 6 facility zones on a single miniature 16×14 cutaway plinth box (scheduled for full replacement in Phase 3 after building review).
   - `resources/js/three/roomExplorer.js` renders a 2-wall cutaway white box with primitive box furniture and orbit-only camera (scheduled for full 4-room GLB + Orbit/Walkthrough replacement in Phase 4 after building review).
3. **3D Authoring Environment & Honest Tooling Disclosure:**
   - **Blender CLI / GUI is not installed** on this Windows workstation (checked `PATH`, `C:\Program Files\Blender Foundation`, `D:\`, `LOCALAPPDATA`, and `APPDATA`).
   - Instead of falling back to primitive Three.js boxes, we engineered an offline **Python 3.11 + NumPy glTF 2.0 Binary (`.glb`) Architectural Compiler** (`scripts/glb_toolkit.py`) that authors genuine static `.glb` assets with embedded PNG PBR texture maps (`baseColorTexture`, tangent-space `normalTexture`, packed `metallicRoughnessTexture` + `occlusionTexture`, `emissiveTexture`, and alpha-cutout botanical foliage maps), bevelled/chamfered architectural solids, extruded 2D profiles, barrel-vault arches, lathe-revolved solids, swept 3D tubes, and named glTF scene nodes loaded at runtime via `GLTFLoader`.

---

## 2. Technology Stack & Mandatory Five-Colour Design System

| Layer | Technology | Implementation Details |
| --- | --- | --- |
| Backend & Templates | PHP 8.2.12, Laravel 12, Blade | `HomeController`, CSRF-validated Admission Enquiry (`POST /admission-enquiry`) |
| UI & Reactive State | HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons, Alpine.js 3.17 | Centralized CSS design tokens & full Bootstrap theme-colour overrides in `resources/css/app.css` |
| Approved Interface Palette | **Obsidian & Champagne Gold (5 Colours Only)** | Obsidian `#17191C`, Graphite `#292D32`, Champagne Gold `#B99A68`, Warm Ivory `#E9DFCC`, Soft White `#FAF8F3` (plus opacity variations only) |
| Typography | `Playfair Display` (headings), `Manrope` (UI/body), `JetBrains Mono` (labels/metrics) | Self-hosted via `@fontsource/*` |
| 3D Engine (Hero Stage) | Three.js `0.187.0` (`GLTFLoader`, `OrbitControls`, `PCFShadowMap`, `ACESFilmicToneMapping`, `PMREMGenerator`) | Loads `/assets/3d/building/abc-student-hostel.glb` (`8.32 MB`, `76,082` triangles, `26` PBR materials, `39` embedded PNG textures) |
| Motion | GSAP `3.15.1` + `ScrollTrigger` | Camera elevation/floor transitions, cutaway material fades, Day/Evening atmosphere transitions (`prefers-reduced-motion` respected) |

---

## 3. Staged Redesign Progress

### Completed in Stage 1 (Phases 1 & 2)

- [x] **Phase 1 — Full Project & 3D Audit** — Documented all scenes, routes, tests, Vite hot-server state, and tooling constraints.
- [x] **Global 5-Colour Obsidian & Champagne Gold UI System** — Centralized tokens in `resources/css/app.css`, overridden all Bootstrap semantic variables/utilities (`primary`, `success`, `danger`, `warning`, `info`, alerts, forms, badges, modals), and remapped Blade view styles to the 5 approved colours.
- [x] **Phase 2 — Complete 360° Architectural Hostel Building Replacement**:
  - **Deleted** legacy low-poly `resources/js/three/heroCampus.js`.
  - **Created** `public/assets/3d/building/abc-student-hostel.glb` via `scripts/glb_toolkit.py` and `scripts/generate_building_glb.py`:
    - **10 Named glTF Nodes:** `Site_Landscape`, `Floor_0`, `Floor_1`, `Floor_2`, `Floor_3`, `Roof_Terrace`, and `Anchor_Floor_0`..`Anchor_Floor_3`.
    - **Front (South) Elevation:** Tapered V-column Porte-Cochère canopy with teak soffit & downlights, embossed Champagne-Gold `ABC STUDENT HOSTEL` fascia signage, granite steps with linear LEDs, ADA wheelchair ramp with stainless handrails, glazed reception lobby, First-Floor landscaped resident sun-terrace, cantilevered wing balconies with laminated glass railings & vertical teak brise-soleil screens, perimeter compound wall with iron grilles, gate pillars with globe lanterns, boom barrier, security guardhouse, and curved barrel-vault two-wheeler parking pavilion.
    - **Left (West) & Right (East) Side Elevations:** 5 structural travertine-framed bays per wing, cantilevered side balconies, recessed casement windows with stone sills & concrete chajja sun-hoods, ventilated AC/MEP louver niches, full-height 4-storey projecting **Glass-and-Travertine External Staircase Towers** with visible 3D stepped concrete stair flights & half-landings inside, side fire-exit doors with rain canopies, rainwater downpipes, and raised foundation shrub planters.
    - **Rear (North) Elevation:** Ground-floor covered **Rear Dining Verandah** with 6 travertine colonnade piers, 4 French dining doors, and 4 outdoor circular teak café tables & 16 chairs; Floors 1–2 panoramic Study-Hall windows with chajjas & Juliet glass railings; Floor 3 continuous Executive North Loggia Balcony; rear wing bedroom balconies; rear granite steps & landscaped garden promenade.
    - **Central Courtyard & Interior Floor Plates:** Cloistered ground-floor arcade, cruciform sandstone courtyard paths, circular stone tree planter with specimen tree, benches & bollards; upper floors feature inlaid teak room flooring, interior room cross-partition walls, and courtyard gallery corridors with room doors (exposed during floor cutaway).
    - **Roof & Terrace:** Overhanging cornice, granite-coped parapets, East/West staircase bulkhead towers, North rooftop student pergola lounge, 12-panel tilted Solar PV array, and dual elevated cylindrical domestic water tanks.
    - **Botanical Landscaping:** Organic multi-limb curved-trunk broadleaf shade trees and royal palms with arched pinnate fronds (zero icosahedrons).
  - **Created** `resources/js/three/buildingExplorer.js` using `GLTFLoader` + `OrbitControls` (360° drag orbit, controlled zoom, elevation presets `Front`/`Rear`/`Left`/`Right`/`Reset`, direct raycast floor hover & click selection, upper-floor cutaway fade, projected floor hotspots, and `Daylight` / `Evening` physical sky & IBL presets).

### Queued Next (Awaiting Building Hero Review)

- [x] **Phase 3 — Separate Realistic Facility 3D Environments (`.glb`)** — Replaced `facilitiesCampus.js` miniature cutaway with 4 dedicated `.glb` architectural scenes (`dining-hall.glb`, `study-room.glb`, `common-lounge.glb`, `landscaped-courtyard.glb`) with Orbit + Guided Walkthrough modes and hotspots.
- [x] **Phase 4 — Four Separate Realistic Room 3D Environments (`.glb`) + Orbit & Guided Walkthrough Modes** — Replaced `roomExplorer.js` white box with 4 distinct interior `.glb` models (`single-sharing.glb`, `double-sharing.glb`, `triple-sharing.glb`, `dormitory.glb`).
- [x] **Phase 5 — Editorial Refinement & Role-Based Login Modal (Review 1)** — Updated typography to `Cormorant Garamond` + `Manrope`, refined hero & all 15 sections, implemented 4-role login modal (`#studentPortalModal`) with `LoginController`, `EnsureUserHasRole` middleware, rate limiting, and honest pending password-reset/dashboard status.
- [x] **Phase 6 — Verification** — `php artisan test` (12 passed, 89 assertions), `npm run build` passed, and headless Chrome QA verified HTTP 200, modal flow, zero console errors, and zero overflow at `1440x900` and `390x844`.

---

## 4. Stage 1 Verification Summary

| Check | Result | Details |
| --- | --- | --- |
| `php artisan test` | **PASS** | **7 passed (73 assertions)** — all 15 sections, zero `<img>` tags, anchors/modals valid, enquiry validation, and `abc-student-hostel.glb` binary magic verified |
| `npm run build` | **PASS** | Compiled `buildingExplorer-*.js`, `three-*.js`, `gsap-*.js`, `app-*.css` cleanly (`heroCampus.js` removed) |
| Live Browser Network Audit | **PASS** | `GET http://127.0.0.1:8000/assets/3d/building/abc-student-hostel.glb` -> `200 OK` (`model/gltf-binary`), `failedRequests: []` |
| Live Browser Console Audit | **PASS** | `consoleErrors: []` (zero errors, zero warnings) |
| Responsive Overflow Check | **PASS** | `1440x900` (`overflow: false`), `390x844` (`overflow: false`) |
| 360° Elevation & Cutaway Proof | **PASS** | Real Chrome WebGL screenshots captured for 3/4 Hero, Front, Rear, Left (West), Right (East), Floor 02 Cutaway + Inspector, Evening Mode, and Mobile Hero |
