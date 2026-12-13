/**
 * SHMS 3D Room Interior Explorer (Section 6: Accommodation & Room Details)
 * ------------------------------------------------------------------
 * Loads four genuinely distinct architectural glTF 2.0 (.glb) room models:
 *  - single    -> /assets/3d/rooms/single-sharing.glb
 *  - double    -> /assets/3d/rooms/double-sharing.glb
 *  - triple    -> /assets/3d/rooms/triple-sharing.glb
 *  - dormitory -> /assets/3d/rooms/dormitory.glb
 *
 * Supports both 360-degree Orbit Exploration (dynamic cutaway walls) and
 * eye-level Guided Walkthrough (full 4-wall + coffered ceiling immersion).
 */
import { createArchitecturalViewer } from './architecturalViewer.js';

const ROOM_SCENES = {
    single: {
        glb: '/assets/3d/rooms/single-sharing.glb',
        bounds: [4.5, 4.0],
        ceilingY: 3.05,
        orbit: {
            pos: [4.9, 4.1, 5.4],
            target: [-0.05, 0.92, -0.05],
            minDistance: 3.6,
            maxDistance: 11.5,
        },
        hotspots: [
            {
                anchor: 'Anchor_Bed',
                title: 'Single Oak Bedstead',
                detail: 'Orthopaedic mattress, fluted bouclé headboard, and bedside lamp.',
            },
            {
                anchor: 'Anchor_Desk',
                title: 'Personal Study Desk',
                detail: '1.32m solid-oak worktop, drawer pedestal, brass task lamp & power point.',
            },
            {
                anchor: 'Anchor_Wardrobe',
                title: 'Full-Height Wardrobe',
                detail: 'Two-door lockable personal wardrobe with upper luggage cabinet.',
            },
            {
                anchor: 'Anchor_ReadingChair',
                title: 'Window Reading Corner',
                detail: 'Sculpted lounge armchair beside curtained casement window.',
            },
        ],
        waypoints: [
            {
                title: 'Suite Entry Threshold',
                caption: 'Overview of the private bedstead, window desk, and reading corner.',
                pos: [1.05, 1.56, 1.38],
                lookAt: [-0.55, 1.05, -0.85],
            },
            {
                title: 'Daylight Study Desk',
                caption: 'Personal study station framed by pleated floor-to-ceiling curtains.',
                pos: [-0.15, 1.56, 0.15],
                lookAt: [-0.25, 1.05, -1.65],
            },
            {
                title: 'Reading Armchair & Wardrobe',
                caption: 'Quiet armchair nook and full-height lockable personal storage.',
                pos: [-0.85, 1.56, -0.85],
                lookAt: [1.55, 1.15, 0.15],
            },
        ],
    },
    double: {
        glb: '/assets/3d/rooms/double-sharing.glb',
        bounds: [5.6, 4.5],
        ceilingY: 3.05,
        orbit: {
            pos: [5.6, 4.5, 6.2],
            target: [0.0, 0.95, -0.05],
            minDistance: 4.2,
            maxDistance: 13.0,
        },
        hotspots: [
            {
                anchor: 'Anchor_TwinBeds',
                title: 'Mirrored Twin Beds',
                detail: 'Two individual oak beds on opposite walls for balanced privacy.',
            },
            {
                anchor: 'Anchor_DualDesks',
                title: 'Two Personal Study Desks',
                detail: 'Separate window-facing desks, brass task lamps, and ergonomic chairs.',
            },
            {
                anchor: 'Anchor_TwinWardrobes',
                title: 'Dual Lockable Wardrobes',
                detail: 'Dedicated full-height wardrobe and upper cabinet for each resident.',
            },
            {
                anchor: 'Anchor_Windows',
                title: 'Twin Casement Windows',
                detail: 'Natural daylight and cross-ventilation with pleated linen curtains.',
            },
        ],
        waypoints: [
            {
                title: 'Central Entry Axis',
                caption: 'Balanced twin layout with central walkway and twin daylight windows.',
                pos: [0.0, 1.56, 1.55],
                lookAt: [0.0, 1.10, -1.65],
            },
            {
                title: 'Twin Study Stations',
                caption: 'Two dedicated solid-oak study desks facing natural north light.',
                pos: [0.0, 1.56, 0.15],
                lookAt: [1.35, 1.05, -1.75],
            },
            {
                title: 'Sleeping Bays & Wardrobes',
                caption: 'View back toward the twin beds and full-height lockable wardrobes.',
                pos: [0.0, 1.56, -1.15],
                lookAt: [-1.45, 1.15, 1.25],
            },
        ],
    },
    triple: {
        glb: '/assets/3d/rooms/triple-sharing.glb',
        bounds: [6.6, 4.9],
        ceilingY: 3.10,
        orbit: {
            pos: [6.3, 4.9, 6.9],
            target: [0.0, 0.98, 0.0],
            minDistance: 4.6,
            maxDistance: 14.5,
        },
        hotspots: [
            {
                anchor: 'Anchor_ThreeBeds',
                title: 'West Sleeping Zone (2 Beds)',
                detail: 'Generous aisle spacing between solid-oak beds and shared nightstand.',
            },
            {
                anchor: 'Anchor_AlcoveBed',
                title: 'Screened Third Bed Alcove',
                detail: 'Third bed zoned by a vertical slatted walnut privacy screen.',
            },
            {
                anchor: 'Anchor_StudyBench',
                title: '3-Station Academic Counter',
                detail: '2.88m solid-oak counter with 3 task lamps and 3 ergonomic chairs.',
            },
            {
                anchor: 'Anchor_ThreeWardrobes',
                title: '3-Bay Personal Wardrobe Bank',
                detail: 'Three individual full-height key-locked wardrobes with luggage tops.',
            },
        ],
        waypoints: [
            {
                title: 'Room Entry Overview',
                caption: 'Spacious three-bed layout with daylight study bench and screened alcove.',
                pos: [-0.35, 1.58, 1.78],
                lookAt: [-0.55, 1.10, -1.75],
            },
            {
                title: 'Three-Seat Study Counter',
                caption: 'Three individual study stations beneath panoramic north windows.',
                pos: [-0.35, 1.58, -0.35],
                lookAt: [-0.62, 1.05, -2.0],
            },
            {
                title: 'Slatted Alcove & Storage',
                caption: 'East sleeping alcove and three-bay full-height personal wardrobe bank.',
                pos: [0.45, 1.58, -1.15],
                lookAt: [2.05, 1.20, 0.85],
            },
        ],
    },
    dormitory: {
        glb: '/assets/3d/rooms/dormitory.glb',
        bounds: [7.0, 5.3],
        ceilingY: 3.25,
        orbit: {
            pos: [6.7, 5.2, 7.3],
            target: [0.0, 1.08, 0.0],
            minDistance: 4.8,
            maxDistance: 15.5,
        },
        hotspots: [
            {
                anchor: 'Anchor_WestBunk',
                title: 'Two-Tier Bunk System (West)',
                detail: 'Steel-and-oak bunks with guardrails, ladder, sconces & drawers.',
            },
            {
                anchor: 'Anchor_EastBunk',
                title: 'Two-Tier Bunk System (East)',
                detail: 'Four total orthopaedic berths across two architectural bunk units.',
            },
            {
                anchor: 'Anchor_FourLockers',
                title: '4 Full-Height Secure Lockers',
                detail: 'Dedicated key-locked personal locker and upper cabinet per berth.',
            },
            {
                anchor: 'Anchor_StudyCounter',
                title: '4-Seat Shared Study Counter',
                detail: '3.15m reading and laptop counter beneath twin ventilated windows.',
            },
        ],
        waypoints: [
            {
                title: 'Dormitory Entry Hall',
                caption: 'Wide central aisle flanked by architectural two-tier bunk systems.',
                pos: [-1.15, 1.60, 1.95],
                lookAt: [0.25, 1.25, -1.65],
            },
            {
                title: 'Four-Seat Study Counter',
                caption: 'Daylight academic counter with four chairs and individual task lamps.',
                pos: [0.0, 1.60, -0.45],
                lookAt: [0.0, 1.08, -2.15],
            },
            {
                title: 'Four-Unit Locker Bank',
                caption: 'Full-height key-locked personal storage and luggage bench.',
                pos: [-0.45, 1.60, -1.15],
                lookAt: [1.55, 1.30, 1.95],
            },
        ],
    },
};

export async function mountRoomExplorer(container) {
    if (!container) return null;

    const viewer = createArchitecturalViewer(container, {
        scenes: ROOM_SCENES,
        initialKey: 'double',
        hotspotSelector: '[data-room-hotspots]',
        eventPrefix: 'shms:room',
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

    window.addEventListener('shms:select-room-3d', onSelect);
    window.addEventListener('shms:room-set-mode', onMode);
    window.addEventListener('shms:room-step-waypoint', onWaypoint);
    window.addEventListener('shms:room-toggle-autotour', onAutoTour);
    window.addEventListener('shms:room-reset-camera', onReset);

    await viewer.readyPromise;
    return viewer;
}
