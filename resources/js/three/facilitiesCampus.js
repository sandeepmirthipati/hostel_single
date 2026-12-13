/**
 * SHMS 3D Facilities Environments (Section 5: Hostel Facilities)
 * ------------------------------------------------------------------
 * Displays ONE full-scale, detailed architectural 3D environment at a time:
 *  1. Dining Hall          (/assets/3d/facilities/dining-hall.glb)
 *  2. Study Room           (/assets/3d/facilities/study-room.glb)
 *  3. Common Lounge        (/assets/3d/facilities/common-lounge.glb)
 *  4. Landscaped Courtyard (/assets/3d/facilities/landscaped-courtyard.glb)
 *
 * Supports both 360-degree Orbit Exploration (with dynamic cutaway walls)
 * and eye-level Guided Walkthrough (full 4-wall + ceiling immersion with
 * curated waypoints, Auto-Tour, pointer look, and keyboard movement).
 */
import { createArchitecturalViewer } from './architecturalViewer.js';

const FACILITY_SCENES = {
    dining: {
        glb: '/assets/3d/facilities/dining-hall.glb',
        bounds: [13.6, 9.8],
        ceilingY: 3.7,
        orbit: {
            pos: [10.4, 7.6, 10.8],
            target: [-0.4, 1.05, 0.0],
            minDistance: 6.5,
            maxDistance: 21.0,
        },
        hotspots: [
            {
                anchor: 'Anchor_Serving',
                title: 'Hygienic Serving Counter',
                detail: 'Stainless bain-marie line with glass sneeze-guard serving 4 daily meals.',
            },
            {
                anchor: 'Anchor_ROWater',
                title: 'Purified RO Drinking Water',
                detail: 'Chilled & ambient RO water dispenser with scheduled filter maintenance.',
            },
            {
                anchor: 'Anchor_Seating',
                title: 'Refectory Dining Tables',
                detail: 'Solid-teak 6-seat dining tables arranged along wide, ventilated aisles.',
            },
            {
                anchor: 'Anchor_Verandah',
                title: 'Garden Verandah Glazing',
                detail: 'Tall mullioned windows bringing natural daylight across the dining hall.',
            },
        ],
        waypoints: [
            {
                title: 'Main Dining Entrance',
                caption: 'Arrival view across refectory tables toward the verandah windows.',
                pos: [3.6, 1.62, 3.85],
                lookAt: [-1.2, 1.35, -1.2],
            },
            {
                title: 'Bain-Marie Serving Line',
                caption: 'Hygienic stainless counter with sneeze-guard canopy and tray rail.',
                pos: [-2.65, 1.62, 2.25],
                lookAt: [-5.1, 1.25, 0.45],
            },
            {
                title: 'RO Drinking Water Bay',
                caption: 'Dedicated purified drinking water station adjacent to dining aisles.',
                pos: [-2.85, 1.62, -2.45],
                lookAt: [-5.05, 1.35, -3.75],
            },
            {
                title: 'Daylight Refectory Aisle',
                caption: 'Natural north light, acoustic timber ceiling slats, and brass pendants.',
                pos: [1.45, 1.62, -3.15],
                lookAt: [0.4, 1.35, 1.85],
            },
        ],
    },
    study: {
        glb: '/assets/3d/facilities/study-room.glb',
        bounds: [12.4, 9.2],
        ceilingY: 3.55,
        orbit: {
            pos: [9.6, 7.2, 10.2],
            target: [0.0, 1.1, -0.1],
            minDistance: 6.2,
            maxDistance: 19.5,
        },
        hotspots: [
            {
                anchor: 'Anchor_Library',
                title: 'Academic Reference Shelves',
                detail: 'Full-height walnut bookcases with warm integrated shelf lighting.',
            },
            {
                anchor: 'Anchor_Carrels',
                title: 'Silent Study Carrels',
                detail: 'Acoustic privacy dividers, brass task lamps, and individual power points.',
            },
            {
                anchor: 'Anchor_ReferenceTable',
                title: '6-Seat Reading Table',
                detail: 'Solid-oak reference table with dual library lamps and power trough.',
            },
            {
                anchor: 'Anchor_Daylight',
                title: 'North Reading Windows',
                detail: 'Glare-free north daylight framed by floor-to-ceiling linen drapery.',
            },
        ],
        waypoints: [
            {
                title: 'Quiet Hall Threshold',
                caption: 'Central acoustic runner flanking reference shelves and study bays.',
                pos: [0.3, 1.60, 3.65],
                lookAt: [0.3, 1.35, -1.8],
            },
            {
                title: 'Reference Bookcase Wall',
                caption: 'Built-in walnut academic shelving beside individual reading carrels.',
                pos: [-3.35, 1.60, 2.25],
                lookAt: [-5.6, 1.55, -0.8],
            },
            {
                title: 'Partitioned Study Carrels',
                caption: 'Focused individual desks with acoustic screens and task lighting.',
                pos: [3.25, 1.60, -2.15],
                lookAt: [5.4, 1.25, 0.2],
            },
            {
                title: 'Central Reading Table',
                caption: 'Spacious oak reference table under linear architectural luminaires.',
                pos: [-0.95, 1.60, -2.85],
                lookAt: [1.35, 1.2, 0.1],
            },
        ],
    },
    lounge: {
        glb: '/assets/3d/facilities/common-lounge.glb',
        bounds: [11.8, 8.8],
        ceilingY: 3.55,
        orbit: {
            pos: [9.4, 7.0, 9.8],
            target: [-0.2, 0.95, -0.2],
            minDistance: 6.0,
            maxDistance: 19.0,
        },
        hotspots: [
            {
                anchor: 'Anchor_Sectional',
                title: 'Modular Lounge Seating',
                detail: 'Oatmeal bouclé sectional sofa, armchairs, and travertine coffee table.',
            },
            {
                anchor: 'Anchor_NoticeCredenza',
                title: 'Resident Notice Board & Periodicals',
                detail: 'Official hostel announcements board above fluted walnut credenza.',
            },
            {
                anchor: 'Anchor_ReadingTables',
                title: 'Recreation & Reading Corner',
                detail: 'Circular teak tables for chess, newspapers, and quiet conversation.',
            },
            {
                anchor: 'Anchor_DaylightBay',
                title: 'Courtyard View Glazing',
                detail: 'Tall casement windows with pleated linen curtains and indoor plants.',
            },
        ],
        waypoints: [
            {
                title: 'Lounge Entrance View',
                caption: 'Warm hospitality lounge uniting conversation seating and reading tables.',
                pos: [1.65, 1.60, 3.45],
                lookAt: [-1.5, 1.2, -1.0],
            },
            {
                title: 'Conversation Sectional',
                caption: 'Bouclé L-sofa and sculpted armchairs around the travertine table.',
                pos: [0.65, 1.60, 1.65],
                lookAt: [-1.95, 1.0, -1.2],
            },
            {
                title: 'Notice Board & Periodicals',
                caption: 'Fluted walnut feature wall with resident bulletin board and newspapers.',
                pos: [-3.05, 1.60, 1.85],
                lookAt: [-5.5, 1.5, -0.3],
            },
            {
                title: 'Recreation & Café Tables',
                caption: 'Sunlit east corner with circular teak game and reading tables.',
                pos: [1.75, 1.60, -2.65],
                lookAt: [3.55, 1.05, 0.3],
            },
        ],
    },
    courtyard: {
        glb: '/assets/3d/facilities/landscaped-courtyard.glb',
        bounds: [14.4, 12.4],
        ceilingY: 4.5,
        openAir: true,
        orbit: {
            pos: [13.5, 10.6, 14.2],
            target: [0.0, 1.25, 0.0],
            minDistance: 8.5,
            maxDistance: 26.0,
        },
        hotspots: [
            {
                anchor: 'Anchor_CentralTree',
                title: 'Central Specimen Shade Tree',
                detail: 'Raised travertine planter with wrap-around cantilevered teak seating.',
            },
            {
                anchor: 'Anchor_GardenBenches',
                title: 'Shaded Courtyard Benches',
                detail: 'Solid-teak benches overlooking manicured lawn quadrants.',
            },
            {
                anchor: 'Anchor_CloisterWalk',
                title: 'Covered Cloister Arcade',
                detail: 'Travertine colonnade connecting residential Blocks A & B.',
            },
            {
                anchor: 'Anchor_EveningBollards',
                title: 'Warm Pathway Bollards',
                detail: 'Low-glare brass-capped pathway lighting for evening walks.',
            },
        ],
        waypoints: [
            {
                title: 'South Promenade Axis',
                caption: 'Cruciform sandstone path leading to the central specimen tree.',
                pos: [0.0, 1.62, 5.85],
                lookAt: [0.0, 1.65, 0.0],
            },
            {
                title: 'West Garden Bench',
                caption: 'Shaded teak seating beside manicured lawn quadrants and bollards.',
                pos: [-5.25, 1.62, 0.0],
                lookAt: [0.0, 1.55, 0.0],
            },
            {
                title: 'North Cloister Colonnade',
                caption: 'Covered travertine walkway with teak soffit and upper gallery rail.',
                pos: [-3.2, 1.62, -7.85],
                lookAt: [3.2, 1.65, -7.85],
            },
            {
                title: 'East Courtyard Quadrant',
                caption: 'Evening walking promenade framed by residential gallery balustrades.',
                pos: [4.85, 1.62, -4.45],
                lookAt: [-0.8, 1.45, 0.5],
            },
        ],
    },
};

export async function mountFacilitiesCampus(container) {
    if (!container) return null;

    const viewer = createArchitecturalViewer(container, {
        scenes: FACILITY_SCENES,
        initialKey: 'dining',
        hotspotSelector: '[data-facility-hotspots]',
        eventPrefix: 'shms:facility',
    });

    const onSelect = (e) => {
        if (e.detail?.key) viewer.loadEnvironment(e.detail.key);
    };
    const onMode = (e) => {
        if (e.detail?.mode) viewer.setMode(e.detail.mode);
    };
    const onWaypoint = (e) => {
        if (e.detail?.direction === 'next') viewer.nextWaypoint();
        else if (e.detail?.direction === 'prev') viewer.prevWaypoint();
        else if (typeof e.detail?.index === 'number') viewer.goToWaypoint(e.detail.index);
    };
    const onAutoTour = () => viewer.toggleAutoTour();
    const onReset = () => viewer.resetCamera();

    window.addEventListener('shms:select-facility-zone', onSelect);
    window.addEventListener('shms:facility-set-mode', onMode);
    window.addEventListener('shms:facility-step-waypoint', onWaypoint);
    window.addEventListener('shms:facility-toggle-autotour', onAutoTour);
    window.addEventListener('shms:facility-reset-camera', onReset);

    await viewer.readyPromise;
    return viewer;
}
