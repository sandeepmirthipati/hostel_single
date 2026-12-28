@extends('layouts.app')

@section('title', 'ABC Student Hostel | Single Hostel Management System (SHMS)')
@section('meta_description', 'A Better Way to Experience Student Living — ABC Student Hostel offers sunlit boutique accommodation, interactive room and facility discovery, weekly Veg & Non-Veg dining, and transparent SHMS administration.')

@push('styles')
<style>
    /* =====================================================================
       SECTION 2: CINEMATIC ARCHITECTURAL OPENING HERO (85-92vh)
    ===================================================================== */
    .shms-hero {
        position: relative;
        min-height: clamp(610px, 86vh, 840px);
        background-color: var(--shms-bg);
        display: flex;
        align-items: center;
        padding: 3rem 0 3.5rem;
        border-bottom: 1px solid var(--shms-border);
        overflow: hidden;
    }
    /* Wide layered architectural stage on desktop right */
    .shms-hero-backdrop-stage {
        position: absolute;
        top: 24px;
        right: 0;
        bottom: 24px;
        width: 57%;
        border-radius: 24px 0 0 24px;
        overflow: hidden;
        border: 1px solid var(--shms-border);
        border-right: none;
        box-shadow: var(--shms-shadow-lg);
        background-color: var(--shms-blush);
        z-index: 1;
    }
    .shms-hero-backdrop-stage::after {
        content: "";
        position: absolute;
        inset: 0;
        background: linear-gradient(90deg, rgba(255, 249, 245, 0.72) 0%, rgba(255, 249, 245, 0.16) 24%, rgba(255, 249, 245, 0) 48%);
        pointer-events: none;
    }
    .shms-hero-photo-img {
        width: 100%;
        height: 112%;
        object-fit: cover;
        object-position: center 45%;
        display: block;
        will-change: transform;
    }
    .shms-hero-inner {
        position: relative;
        z-index: 3;
        width: 100%;
    }
    .shms-hero-editorial {
        max-width: 600px;
        background: rgba(255, 249, 245, 0.9);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1px solid rgba(235, 218, 213, 0.85);
        border-left: 3px solid var(--shms-champagne);
        border-radius: var(--shms-radius-lg);
        padding: 2.35rem 2.5rem;
        box-shadow: var(--shms-shadow-md);
    }
    .shms-hero-h1 {
        font-family: var(--shms-font-serif);
        font-size: clamp(2.65rem, 4.3vw, 4.15rem);
        font-weight: 600;
        line-height: 1.03;
        letter-spacing: -0.025em;
        color: var(--shms-heading);
        margin-bottom: 1.1rem;
    }
    .shms-hero-line {
        display: block;
        overflow: hidden;
    }
    .shms-hero-lead {
        font-size: 1rem;
        line-height: 1.74;
        color: var(--shms-muted);
        max-width: 46ch;
        margin-bottom: 1.75rem;
    }
    .shms-hero-divider {
        width: 68px;
        height: 2px;
        background-color: var(--shms-champagne);
        margin: 1.1rem 0 1.2rem;
    }
    .shms-hero-floating-tag {
        position: absolute;
        right: 28px;
        bottom: 44px;
        z-index: 4;
        background: rgba(255, 255, 255, 0.94);
        backdrop-filter: blur(10px);
        border: 1px solid var(--shms-champagne);
        border-radius: var(--shms-radius-sm);
        padding: 0.72rem 1.05rem;
        box-shadow: var(--shms-shadow-md);
        display: inline-flex;
        align-items: center;
        gap: 0.75rem;
    }
    .shms-trust-trio {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1rem;
        margin-top: 1.75rem;
        padding-top: 1.2rem;
        border-top: 1px solid var(--shms-border);
    }
    .shms-trust-item + .shms-trust-item {
        border-left: 1px solid var(--shms-border);
        padding-left: 0.9rem;
    }
    .shms-trust-num {
        font-size: 0.7rem;
        font-weight: 700;
        color: var(--shms-champagne);
        letter-spacing: 0.1em;
        display: block;
        margin-bottom: 0.15rem;
    }
    .shms-trust-title {
        font-weight: 700;
        font-size: 0.86rem;
        color: var(--shms-heading);
    }
    .shms-trust-caption {
        font-size: 0.75rem;
        color: var(--shms-muted);
    }
    .shms-scroll-cue {
        display: inline-flex;
        align-items: center;
        gap: 0.65rem;
        color: var(--shms-primary) !important;
        font-size: 0.74rem;
        font-weight: 700;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        text-decoration: none !important;
        margin-top: 1.5rem;
    }
    .shms-scroll-cue-pill {
        width: 22px;
        height: 34px;
        border-radius: 999px;
        border: 1.5px solid var(--shms-champagne);
        background-color: var(--shms-white);
        position: relative;
        display: inline-block;
    }
    .shms-scroll-cue-pill::after {
        content: "";
        position: absolute;
        left: 50%;
        top: 6px;
        width: 3px;
        height: 7px;
        border-radius: 2px;
        background-color: var(--shms-primary);
        transform: translateX(-50%);
        animation: shmsScrollWheel 1.9s ease-in-out infinite;
    }
    @keyframes shmsScrollWheel {
        0% { opacity: 1; transform: translate(-50%, 0); }
        70% { opacity: 0.25; transform: translate(-50%, 10px); }
        100% { opacity: 0; transform: translate(-50%, 12px); }
    }

    /* =====================================================================
       SECTION 3 & 4: ABOUT / EDITORIAL PHOTOGRAPHY & STATISTICS
    ===================================================================== */
    .shms-editorial-photo {
        position: relative;
        border-radius: var(--shms-radius-lg);
        overflow: hidden;
        border: 1px solid var(--shms-border);
        box-shadow: var(--shms-shadow-md);
        background-color: var(--shms-white);
        aspect-ratio: 5 / 4;
    }
    .shms-editorial-photo img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .shms-editorial-photo:hover img {
        transform: scale(1.03);
    }
    .shms-photo-caption-pill {
        position: absolute;
        left: 16px;
        right: 16px;
        bottom: 16px;
        background: rgba(255, 255, 255, 0.94);
        backdrop-filter: blur(8px);
        border: 1px solid var(--shms-border);
        border-left: 3px solid var(--shms-champagne);
        border-radius: var(--shms-radius-sm);
        padding: 0.68rem 0.95rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--shms-heading);
    }
    .shms-benefit-item {
        display: flex;
        align-items: flex-start;
        gap: 0.95rem;
        padding: 0.95rem 1.1rem;
        background-color: var(--shms-white);
        border: 1px solid var(--shms-border);
        border-radius: var(--shms-radius-sm);
    }
    .shms-benefit-icon {
        width: 38px;
        height: 38px;
        border-radius: 8px;
        background-color: var(--shms-blush);
        border: 1px solid var(--shms-champagne);
        color: var(--shms-primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 1rem;
    }

    /* Statistics Band (Warm White & Champagne Editorial) */
    .shms-stats-sec {
        background-color: var(--shms-white);
        border-bottom: 1px solid var(--shms-border);
        padding: 4.5rem 0;
    }
    .shms-stats-matrix {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        background-color: var(--shms-blush);
        border: 1px solid var(--shms-border);
        border-radius: var(--shms-radius-lg);
        overflow: hidden;
        box-shadow: var(--shms-shadow-sm);
    }
    .shms-stat-box {
        padding: 2.15rem 1.75rem;
        position: relative;
    }
    .shms-stat-box + .shms-stat-box {
        border-left: 1px solid var(--shms-border);
    }
    .shms-stat-box::before {
        content: "";
        position: absolute;
        top: 0;
        left: 1.75rem;
        width: 44px;
        height: 3px;
        background-color: var(--shms-champagne);
    }
    .shms-stat-num {
        font-family: var(--shms-font-serif);
        font-size: clamp(2.65rem, 4vw, 3.65rem);
        font-weight: 700;
        line-height: 1;
        min-height: 1em;
        color: var(--shms-primary);
        font-variant-numeric: tabular-nums;
    }
    .shms-stat-title {
        font-weight: 700;
        font-size: 0.98rem;
        color: var(--shms-heading);
        margin-top: 0.65rem;
    }
    .shms-stat-sub {
        font-size: 0.78rem;
        color: var(--shms-muted);
        margin-top: 0.25rem;
    }

    /* =====================================================================
       SHARED CONTAINED EXPLORER GRID (FACILITIES & ROOMS — ZERO OVERLAP)
    ===================================================================== */
    .shms-explorer-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.45fr) minmax(0, 1fr);
        align-items: stretch;
    }
    .shms-explorer-media {
        position: relative;
        min-width: 0;
        min-height: 460px;
        overflow: hidden;
        background-color: var(--shms-bg);
    }
    .shms-explorer-details {
        min-width: 0;
        background-color: var(--shms-white);
        border-left: 1px solid var(--shms-border);
    }

    /* =====================================================================
       SECTION 5: INTERACTIVE VISUAL FACILITIES EXPLORER
    ===================================================================== */
    .shms-facility-explorer {
        background-color: var(--shms-white);
        border: 1px solid var(--shms-border);
        border-radius: var(--shms-radius-lg);
        overflow: hidden;
        box-shadow: var(--shms-shadow-md);
    }
    .shms-facility-stage {
        position: relative;
        height: 100%;
        background-color: var(--shms-blush);
        overflow: hidden;
    }
    .shms-facility-slide {
        position: absolute;
        inset: 0;
        opacity: 0;
        transform: scale(1.035);
        transition: opacity 0.78s cubic-bezier(0.22, 1, 0.36, 1), transform 1.05s cubic-bezier(0.22, 1, 0.36, 1);
        z-index: 1;
    }
    .shms-facility-slide.is-active {
        opacity: 1;
        transform: scale(1);
        z-index: 2;
    }
    .shms-facility-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .shms-facility-top-overlay {
        position: absolute;
        top: 16px;
        left: 16px;
        right: 16px;
        z-index: 4;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
    }
    .shms-pill-light {
        background: rgba(255, 255, 255, 0.92);
        backdrop-filter: blur(8px);
        color: var(--shms-heading);
        border: 1px solid var(--shms-border);
        border-radius: 999px;
        padding: 0.35rem 0.85rem;
        font-size: 0.75rem;
        font-weight: 600;
    }
    .shms-zoom-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.38rem;
        background: rgba(255, 255, 255, 0.94);
        color: var(--shms-primary);
        border: 1px solid var(--shms-champagne);
        border-radius: 999px;
        padding: 0.36rem 0.82rem;
        font-size: 0.75rem;
        font-weight: 700;
        transition: background-color 0.2s ease, color 0.2s ease;
    }
    .shms-zoom-pill:hover {
        background-color: var(--shms-primary);
        border-color: var(--shms-primary);
        color: var(--shms-white);
    }
    .shms-facility-caption-bar {
        position: absolute;
        left: 16px;
        right: 16px;
        bottom: 16px;
        z-index: 4;
        background: rgba(255, 255, 255, 0.94);
        backdrop-filter: blur(10px);
        border: 1px solid var(--shms-border);
        border-radius: var(--shms-radius-sm);
        padding: 0.75rem 1rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
    }
    .shms-circle-step {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        border: 1px solid var(--shms-border);
        background: var(--shms-bg);
        color: var(--shms-primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: background-color 0.2s ease, color 0.2s ease;
    }
    .shms-circle-step:hover {
        background: var(--shms-primary);
        border-color: var(--shms-primary);
        color: var(--shms-white);
    }
    .shms-facility-selector {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        width: 100%;
        padding: 0.72rem 0.95rem;
        border-radius: var(--shms-radius-sm);
        border: 1px solid var(--shms-border);
        background-color: var(--shms-bg);
        color: var(--shms-heading);
        font-size: 0.88rem;
        text-align: left;
        transition: all 0.22s ease;
    }
    .shms-facility-selector:hover {
        border-color: var(--shms-champagne);
        background-color: var(--shms-blush);
    }
    .shms-facility-selector.is-active {
        background-color: var(--shms-primary);
        border-color: var(--shms-primary);
        color: var(--shms-white);
        box-shadow: 0 8px 20px rgba(142, 41, 72, 0.2);
    }
    .shms-facility-code {
        font-size: 0.72rem;
        font-weight: 700;
        padding: 0.16rem 0.46rem;
        border-radius: 4px;
        background-color: var(--shms-white);
        color: var(--shms-primary);
        border: 1px solid var(--shms-border);
    }
    .shms-facility-selector.is-active .shms-facility-code {
        background-color: var(--shms-champagne);
        border-color: var(--shms-champagne);
        color: var(--shms-heading);
    }
    .shms-facility-mobile-strip {
        overflow-x: auto;
        scroll-snap-type: x mandatory;
        padding-bottom: 0.35rem;
    }
    .shms-facility-chip {
        flex: 0 0 auto;
        scroll-snap-align: start;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.38rem 0.75rem 0.38rem 0.4rem;
        border-radius: 999px;
        border: 1px solid var(--shms-border);
        background-color: var(--shms-white);
        color: var(--shms-heading);
        font-size: 0.8rem;
        font-weight: 600;
        white-space: nowrap;
    }
    .shms-facility-chip.is-active {
        background-color: var(--shms-primary);
        border-color: var(--shms-primary);
        color: var(--shms-white);
    }
    .shms-facility-chip-thumb {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        object-fit: cover;
    }

    /* =====================================================================
       SECTION 6: ROOM DISCOVERY EXPERIENCE & COMPARISON
    ===================================================================== */
    .shms-room-tabs {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.75rem;
    }
    .shms-room-tab {
        border: 1px solid var(--shms-border);
        background-color: var(--shms-white);
        color: var(--shms-heading);
        border-radius: var(--shms-radius-sm);
        padding: 0.85rem 1rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem;
        transition: all 0.22s ease;
    }
    .shms-room-tab:hover {
        border-color: var(--shms-champagne);
        transform: translateY(-1px);
    }
    .shms-room-tab.is-active {
        background-color: var(--shms-primary);
        border-color: var(--shms-primary);
        color: var(--shms-white);
        box-shadow: 0 10px 22px rgba(142, 41, 72, 0.2);
    }
    .shms-room-tab-price {
        font-size: 0.8rem;
        font-weight: 700;
        padding: 0.22rem 0.55rem;
        border-radius: 6px;
        background-color: var(--shms-blush);
        color: var(--shms-primary);
        white-space: nowrap;
    }
    .shms-room-tab.is-active .shms-room-tab-price {
        background-color: var(--shms-champagne);
        color: var(--shms-heading);
    }
    .shms-room-explorer-shell {
        border: 1px solid var(--shms-border);
        border-radius: var(--shms-radius-lg);
        overflow: hidden;
        background-color: var(--shms-white);
        box-shadow: var(--shms-shadow-md);
    }
    .shms-room-photo-stage {
        position: relative;
        height: 100%;
        background-color: var(--shms-bg);
        overflow: hidden;
    }
    .shms-room-photo-slide {
        position: absolute;
        inset: 0;
        opacity: 0;
        transform: scale(1.04);
        transition: opacity 0.5s ease, transform 0.75s cubic-bezier(0.22, 1, 0.36, 1);
        z-index: 1;
    }
    .shms-room-photo-slide.is-active {
        opacity: 1;
        transform: scale(1);
        z-index: 2;
    }
    .shms-room-photo-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .shms-compare-panel {
        background-color: var(--shms-white);
        border: 1px solid var(--shms-border);
        border-radius: var(--shms-radius-md);
        padding: 1.5rem;
        box-shadow: var(--shms-shadow-sm);
    }
    .shms-compare-table {
        width: 100%;
        border-collapse: collapse;
        border: 1px solid var(--shms-border);
        border-radius: var(--shms-radius-sm);
        overflow: hidden;
    }
    .shms-compare-table thead th {
        background-color: var(--shms-blush);
        color: var(--shms-heading);
        padding: 0.9rem 1rem;
        font-size: 0.85rem;
        border-bottom: 2px solid var(--shms-champagne);
        border-right: 1px solid var(--shms-border);
    }
    .shms-compare-table tbody th,
    .shms-compare-table tbody td {
        padding: 0.8rem 1rem;
        border-bottom: 1px solid var(--shms-border);
        border-right: 1px solid var(--shms-border);
        font-size: 0.86rem;
        vertical-align: middle;
    }
    .shms-compare-table tbody th {
        background-color: var(--shms-bg);
        color: var(--shms-primary);
        font-weight: 700;
    }

    /* =====================================================================
       SECTION 7 & 8: COMPACT 3×3 ICON SERVICES + 7-DAY AUTO-SCROLL MENU
    ===================================================================== */
    .shms-services-icon-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1.15rem;
    }
    .shms-service-tile {
        position: relative;
        background: linear-gradient(180deg, var(--shms-white) 0%, var(--shms-bg) 100%);
        border: 1px solid var(--shms-border);
        border-radius: var(--shms-radius-lg);
        min-height: 168px;
        height: 100%;
        padding: 1.6rem 1.25rem 1.45rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        gap: 0.95rem;
        overflow: hidden;
        box-shadow: var(--shms-shadow-sm);
        transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.3s ease, box-shadow 0.3s ease;
    }
    .shms-service-tile::before {
        content: "";
        position: absolute;
        top: 0;
        left: 22%;
        right: 22%;
        height: 3px;
        border-radius: 0 0 4px 4px;
        background: var(--shms-champagne);
        opacity: 0.55;
        transition: left 0.3s ease, right 0.3s ease, opacity 0.3s ease;
    }
    .shms-service-tile:hover,
    .shms-service-tile:focus-within {
        transform: translateY(-3px);
        border-color: var(--shms-champagne);
        box-shadow: var(--shms-shadow-md);
    }
    .shms-service-tile:hover::before,
    .shms-service-tile:focus-within::before {
        left: 10%;
        right: 10%;
        opacity: 1;
    }
    .shms-service-badge {
        width: 52px;
        height: 52px;
        border-radius: 50%;
        background-color: var(--shms-blush);
        border: 1px solid var(--shms-champagne);
        box-shadow: 0 0 0 5px var(--shms-champagne-soft);
        color: var(--shms-primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
        transition: background-color 0.3s ease, border-color 0.3s ease, color 0.3s ease;
    }
    .shms-service-tile:hover .shms-service-badge {
        background-color: var(--shms-heading);
        border-color: var(--shms-heading);
        color: var(--shms-champagne);
    }
    .shms-service-heading {
        font-family: var(--shms-font-serif);
        font-size: 1.2rem;
        font-weight: 700;
        line-height: 1.25;
        letter-spacing: 0.01em;
        color: var(--shms-heading);
        margin: 0;
    }
    @media (prefers-reduced-motion: reduce) {
        .shms-service-tile,
        .shms-service-badge {
            transition: none;
        }
        .shms-service-tile:hover,
        .shms-service-tile:hover .shms-service-badge {
            transform: none;
        }
    }

    .shms-diet-switch {
        display: inline-flex;
        padding: 4px;
        background-color: var(--shms-white);
        border: 1px solid var(--shms-border);
        border-radius: 10px;
        gap: 4px;
    }
    .shms-diet-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        border: none;
        background: transparent;
        color: var(--shms-heading);
        font-size: 0.82rem;
        font-weight: 700;
        padding: 0.48rem 0.95rem;
        border-radius: 7px;
        transition: all 0.2s ease;
    }
    .shms-diet-btn.is-active.is-veg {
        background-color: var(--shms-primary);
        color: var(--shms-white);
    }
    .shms-diet-btn.is-active.is-nonveg {
        background-color: var(--shms-heading);
        color: var(--shms-white);
    }
    .shms-diet-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        display: inline-block;
    }
    .shms-diet-dot--veg { background-color: #2E6F5E; border: 1.5px solid #FFFFFF; }
    .shms-diet-dot--nonveg { background-color: #D9B477; border: 1.5px solid #FFFFFF; }

    .shms-menu-stage {
        background-color: var(--shms-white);
        border: 1px solid var(--shms-border);
        border-radius: var(--shms-radius-lg);
        padding: 1.55rem;
        box-shadow: var(--shms-shadow-sm);
        overflow: hidden;
    }
    .shms-day-rail {
        display: flex;
        flex-wrap: wrap;
        gap: 0.42rem;
    }
    .shms-day-tab {
        border: 1px solid var(--shms-border);
        background-color: var(--shms-bg);
        color: var(--shms-heading);
        border-radius: 8px;
        padding: 0.42rem 0.88rem;
        font-size: 0.82rem;
        font-weight: 700;
        transition: all 0.2s ease;
    }
    .shms-day-tab:hover {
        border-color: var(--shms-champagne);
        background-color: var(--shms-blush);
    }
    .shms-day-tab.is-active {
        background-color: var(--shms-primary);
        border-color: var(--shms-primary);
        color: var(--shms-white);
    }
    .shms-menu-viewport {
        overflow-x: auto;
        scroll-snap-type: x mandatory;
        scroll-behavior: smooth;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
        scrollbar-color: var(--shms-champagne) var(--shms-bg);
        padding-bottom: 0.4rem;
    }
    .shms-menu-track {
        display: flex;
        gap: 1.15rem;
        align-items: stretch;
    }
    .shms-menu-day-card {
        flex: 0 0 calc((100% - 1.15rem) / 2);
        min-width: 0;
        scroll-snap-align: start;
        background-color: var(--shms-bg);
        border: 1px solid var(--shms-border);
        border-top: 3px solid var(--shms-border);
        border-radius: var(--shms-radius-md);
        padding: 1.25rem;
        transition: border-color 0.28s ease, box-shadow 0.28s ease, background-color 0.28s ease;
    }
    .shms-menu-day-card.is-active {
        background-color: var(--shms-white);
        border-color: var(--shms-champagne);
        border-top-color: var(--shms-primary);
        box-shadow: var(--shms-shadow-sm);
    }
    .shms-day-meals-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.75rem;
    }
    .shms-meal-card {
        background-color: var(--shms-white);
        border: 1px solid var(--shms-border);
        border-left: 4px solid var(--shms-champagne);
        border-radius: var(--shms-radius-sm);
        padding: 0.85rem 0.95rem;
        transition: box-shadow 0.25s ease;
    }
    .shms-meal-card:hover { box-shadow: var(--shms-shadow-sm); }
    /* Colour-coded meals (derived from the SHMS palette) */
    .shms-menu-day-card .shms-day-meals-grid > .shms-meal-card:nth-child(1),
    .shms-menu-day-card.is-active .shms-day-meals-grid > .shms-meal-card:nth-child(1) {
        background-color: var(--shms-blush);
        border-left-color: var(--shms-champagne);
    }
    .shms-menu-day-card .shms-day-meals-grid > .shms-meal-card:nth-child(2),
    .shms-menu-day-card.is-active .shms-day-meals-grid > .shms-meal-card:nth-child(2) {
        background-color: var(--shms-bg);
        border-left-color: var(--shms-heading);
    }
    .shms-menu-day-card .shms-day-meals-grid > .shms-meal-card:nth-child(3),
    .shms-menu-day-card.is-active .shms-day-meals-grid > .shms-meal-card:nth-child(3) {
        background-color: var(--shms-champagne-soft);
        border-color: var(--shms-champagne);
        border-left-color: var(--shms-champagne);
    }
    .shms-menu-day-card .shms-day-meals-grid > .shms-meal-card:nth-child(4),
    .shms-menu-day-card.is-active .shms-day-meals-grid > .shms-meal-card:nth-child(4) {
        background-color: var(--shms-heading);
        border-color: var(--shms-heading);
        border-left-color: var(--shms-champagne);
    }
    .shms-day-meals-grid > .shms-meal-card:nth-child(4) .font-editorial { color: var(--shms-bg) !important; }
    .shms-day-meals-grid > .shms-meal-card:nth-child(4) .font-mono-tabular { color: var(--shms-champagne) !important; }
    .shms-meal-card .font-mono-tabular { font-weight: 700; }
    .shms-menu-day-card.is-active .shms-meal-card:not(:nth-child(-n+4)) {
        background-color: var(--shms-bg);
    }

    /* =====================================================================
       SECTION 10: EDITORIAL GALLERY & BRIGHT LUXURY LIGHTBOX
    ===================================================================== */
    .shms-filter-pill {
        border: 1px solid var(--shms-border);
        background-color: var(--shms-white);
        color: var(--shms-heading);
        border-radius: 999px;
        padding: 0.42rem 0.98rem;
        font-size: 0.82rem;
        font-weight: 600;
        transition: all 0.2s ease;
    }
    .shms-filter-pill:hover {
        border-color: var(--shms-champagne);
        color: var(--shms-primary);
    }
    .shms-filter-pill.is-active {
        background-color: var(--shms-primary);
        border-color: var(--shms-primary);
        color: var(--shms-white);
    }
    .shms-masonry-grid {
        display: grid;
        grid-template-columns: repeat(12, minmax(0, 1fr));
        grid-auto-rows: 215px;
        gap: 1rem;
    }
    .shms-masonry-item {
        grid-column: span 4;
        grid-row: span 1;
        border-radius: var(--shms-radius-md);
        overflow: hidden;
        border: 1px solid var(--shms-border);
        background-color: var(--shms-white);
    }
    .shms-masonry-item--featured { grid-column: span 8; grid-row: span 2; }
    .shms-masonry-item--tall { grid-column: span 4; grid-row: span 2; }
    .shms-masonry-item--wide { grid-column: span 8; grid-row: span 1; }
    .shms-masonry-trigger {
        position: relative;
        display: block;
        width: 100%;
        height: 100%;
        padding: 0;
        border: none;
        background: transparent;
        cursor: pointer;
        text-align: left;
    }
    .shms-masonry-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .shms-masonry-trigger:hover .shms-masonry-img,
    .shms-masonry-trigger:focus-visible .shms-masonry-img {
        transform: scale(1.06);
    }
    .shms-masonry-overlay {
        position: absolute;
        left: 12px;
        right: 12px;
        bottom: 12px;
        background: rgba(255, 255, 255, 0.92);
        backdrop-filter: blur(8px);
        border: 1px solid var(--shms-border);
        border-radius: var(--shms-radius-sm);
        padding: 0.7rem 0.9rem;
        display: flex;
        flex-direction: column;
        transition: transform 0.25s ease;
    }
    .shms-masonry-trigger:hover .shms-masonry-overlay {
        transform: translateY(-2px);
    }
    .shms-masonry-cat {
        align-self: flex-start;
        font-size: 0.65rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        color: var(--shms-primary);
        margin-bottom: 0.15rem;
    }
    .shms-masonry-title {
        font-family: var(--shms-font-serif);
        font-size: 1.18rem;
        font-weight: 700;
        color: var(--shms-heading);
        line-height: 1.15;
    }
    .shms-masonry-caption {
        font-size: 0.74rem;
        color: var(--shms-muted);
        margin-top: 0.15rem;
    }

    /* Light Luxury Lightbox */
    .shms-lightbox {
        position: fixed;
        inset: 0;
        z-index: 2050;
        background: rgba(255, 249, 245, 0.96);
        backdrop-filter: blur(14px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 4.5rem 3.5rem 2.5rem;
    }
    .shms-lightbox-bar {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        padding: 1rem 1.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .shms-lightbox-close,
    .shms-lightbox-nav {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        border: 1px solid var(--shms-border);
        background: var(--shms-white);
        color: var(--shms-primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        box-shadow: var(--shms-shadow-sm);
        transition: background-color 0.2s ease, color 0.2s ease;
    }
    .shms-lightbox-close:hover,
    .shms-lightbox-nav:hover {
        background-color: var(--shms-primary);
        border-color: var(--shms-primary);
        color: var(--shms-white);
    }
    .shms-lightbox-nav {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
    }
    .shms-lightbox-nav--prev { left: 18px; }
    .shms-lightbox-nav--next { right: 18px; }
    .shms-lightbox-stage {
        max-width: min(1060px, 92vw);
        max-height: 82vh;
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    .shms-lightbox-img {
        max-width: 100%;
        max-height: 66vh;
        object-fit: contain;
        border-radius: var(--shms-radius-md);
        border: 1px solid var(--shms-border);
        box-shadow: var(--shms-shadow-lg);
    }
    .shms-lightbox-meta {
        text-align: center;
        margin-top: 1rem;
        max-width: 680px;
        background: var(--shms-white);
        border: 1px solid var(--shms-border);
        border-radius: var(--shms-radius-sm);
        padding: 0.75rem 1.25rem;
    }

    /* =====================================================================
       SECTION 11, 12, 13: POLICIES, HORIZONTAL TICKER, STAFF & FAQ
    ===================================================================== */
    .shms-timings-panel {
        background-color: var(--shms-white);
        border: 1px solid var(--shms-border);
        border-top: 4px solid var(--shms-champagne);
        border-radius: var(--shms-radius-lg);
        padding: 1.85rem;
        box-shadow: var(--shms-shadow-sm);
    }
    .shms-timings-table {
        width: 100%;
        border-collapse: collapse;
        background-color: var(--shms-bg);
    }
    .shms-timings-table thead th {
        background-color: var(--shms-blush);
        color: var(--shms-heading);
        font-size: 0.71rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.09em;
        padding: 0.72rem 0.9rem;
        border-bottom: 1.5px solid var(--shms-champagne);
    }
    .shms-timings-table tbody td {
        padding: 0.72rem 0.9rem;
        border-bottom: 1px solid var(--shms-border);
        vertical-align: middle;
    }
    .shms-timings-table tbody tr:last-child td {
        border-bottom: none;
    }

    .shms-rules-compact-list {
        display: grid;
        gap: 0.52rem;
    }
    .shms-rule-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.56rem 0.85rem;
        background-color: var(--shms-bg);
        border: 1px solid var(--shms-border);
        border-left: 3px solid var(--shms-primary);
        border-radius: 8px;
        transition: border-color 0.2s ease, background-color 0.2s ease;
    }
    .shms-rule-item:hover {
        background-color: var(--shms-white);
        border-color: var(--shms-champagne);
        border-left-color: var(--shms-primary);
    }
    .shms-rule-main {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        min-width: 0;
    }
    .shms-rule-num {
        flex-shrink: 0;
        font-size: 0.7rem;
        font-weight: 700;
        padding: 0.14rem 0.42rem;
        border-radius: 4px;
        background-color: var(--shms-blush);
        color: var(--shms-primary);
        border: 1px solid var(--shms-border);
    }
    .shms-rule-text {
        font-size: 0.84rem;
        font-weight: 600;
        color: var(--shms-heading);
        line-height: 1.35;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .shms-rule-cat {
        flex-shrink: 0;
        font-size: 0.67rem;
        color: var(--shms-muted);
        background-color: var(--shms-white);
        border: 1px solid var(--shms-border);
        border-radius: 999px;
        padding: 0.14rem 0.55rem;
        white-space: nowrap;
    }

    .shms-ticker-shell {
        background-color: var(--shms-white);
        border: 1px solid var(--shms-border);
        border-radius: var(--shms-radius-lg);
        padding: 1.25rem;
        box-shadow: var(--shms-shadow-sm);
        overflow: hidden;
    }
    .shms-ticker-viewport {
        overflow: hidden;
        position: relative;
        width: 100%;
    }
    .shms-ticker-track {
        display: flex;
        gap: 1.15rem;
        width: max-content;
        animation: shmsMarqueeX 36s linear infinite;
    }
    .shms-ticker-viewport:hover .shms-ticker-track,
    .shms-ticker-viewport:focus-within .shms-ticker-track,
    .shms-ticker-track.is-paused {
        animation-play-state: paused;
    }
    @keyframes shmsMarqueeX {
        0% { transform: translateX(0); }
        100% { transform: translateX(-50%); }
    }
    .shms-ticker-card {
        flex: 0 0 330px;
        background-color: var(--shms-bg);
        border: 1px solid var(--shms-border);
        border-left: 3px solid var(--shms-champagne);
        border-radius: var(--shms-radius-md);
        padding: 1.25rem;
    }
    @media (prefers-reduced-motion: reduce) {
        .shms-ticker-viewport { overflow-x: auto; }
        .shms-ticker-track { animation: none !important; flex-wrap: wrap; width: 100%; }
        .shms-ticker-clone { display: none !important; }
        .shms-ticker-card { flex: 1 1 280px; }
    }

    .shms-staff-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1.25rem;
    }
    .shms-staff-card {
        background-color: var(--shms-white);
        border: 1px solid var(--shms-border);
        border-top: 3px solid var(--shms-primary);
        border-radius: var(--shms-radius-md);
        padding: 1.6rem;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: var(--shms-shadow-sm);
    }
    .shms-staff-monogram {
        width: 46px;
        height: 46px;
        border-radius: 10px;
        background-color: var(--shms-blush);
        color: var(--shms-primary);
        border: 1.5px solid var(--shms-champagne);
        font-family: var(--shms-font-serif);
        font-weight: 700;
        font-size: 1.1rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .shms-faq-stack {
        border: 1px solid var(--shms-border);
        border-radius: var(--shms-radius-md);
        background-color: var(--shms-white);
        overflow: hidden;
        box-shadow: var(--shms-shadow-sm);
    }
    .shms-faq-row + .shms-faq-row {
        border-top: 1px solid var(--shms-border);
    }
    .shms-faq-btn {
        width: 100%;
        text-align: left;
        background: transparent;
        border: none;
        padding: 1.2rem 1.45rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        cursor: pointer;
        transition: background-color 0.2s ease;
    }
    .shms-faq-btn:hover {
        background-color: var(--shms-bg);
    }
    .shms-faq-q {
        font-weight: 700;
        font-size: 0.98rem;
        color: var(--shms-heading);
    }
    .shms-faq-toggle {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        border: 1px solid var(--shms-border-strong);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        color: var(--shms-primary);
        transition: all 0.22s ease;
    }
    .shms-faq-btn[aria-expanded="true"] .shms-faq-toggle {
        background-color: var(--shms-primary);
        border-color: var(--shms-primary);
        color: var(--shms-white);
        transform: rotate(45deg);
    }
    .shms-faq-answer {
        padding: 0 1.45rem 1.35rem 3.35rem;
        color: var(--shms-muted);
        font-size: 0.92rem;
        line-height: 1.72;
    }

    /* =====================================================================
       SECTION 9 & 14: ADMISSION, CONTACT & LOCATION EXPERIENCE
    ===================================================================== */
    .shms-contact-section {
        background: linear-gradient(180deg, var(--shms-blush) 0%, var(--shms-bg) 100%);
        border-top: 1px solid var(--shms-border);
        overflow: hidden;
    }
    .shms-contact-arch {
        position: absolute;
        top: 2.5rem;
        width: 240px;
        height: 360px;
        pointer-events: none;
        opacity: 0.48;
        z-index: 0;
    }
    .shms-contact-arch--left { left: -60px; }
    .shms-contact-arch--right { right: -60px; transform: scaleX(-1); }
    .shms-form-card {
        background-color: var(--shms-white);
        border: 1px solid var(--shms-border);
        border-top: 4px solid var(--shms-primary);
        border-radius: var(--shms-radius-lg);
        padding: 2.35rem;
        box-shadow: var(--shms-shadow-md);
    }
    .shms-form-card .form-label {
        font-size: 0.82rem;
        font-weight: 700;
        color: var(--shms-heading);
        margin-bottom: 0.38rem;
    }
    .shms-form-card .form-control,
    .shms-form-card .form-select {
        min-height: 46px;
        border-radius: 10px;
    }
    .shms-form-card textarea.form-control {
        min-height: 118px;
    }
    .shms-contact-desk-card {
        background-color: var(--shms-white);
        border: 1px solid var(--shms-border);
        border-top: 4px solid var(--shms-champagne);
        border-radius: var(--shms-radius-lg);
        padding: 2.35rem;
        box-shadow: var(--shms-shadow-md);
        position: relative;
        z-index: 1;
        min-width: 0;
    }
    .shms-concierge-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1.1rem 2rem;
    }
    .shms-concierge-item {
        display: flex;
        align-items: flex-start;
        gap: 0.95rem;
        padding: 1rem 1.1rem;
        background-color: var(--shms-bg);
        border: 1px solid var(--shms-border);
        border-radius: var(--shms-radius-md);
    }
    .shms-contact-direct-link {
        color: var(--shms-heading) !important;
        text-decoration: none !important;
        transition: color 0.2s ease;
    }
    .shms-contact-direct-link:hover,
    .shms-contact-direct-link:focus-visible {
        color: var(--shms-primary) !important;
        text-decoration: underline !important;
    }
    .shms-concierge-icon {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        background: var(--shms-blush);
        border: 1px solid var(--shms-champagne);
        color: var(--shms-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 1rem;
    }

    /* Location Map Inside Contact & Location Section */
    .shms-location-section {
        margin-top: 4rem;
        padding-top: 3.25rem;
        border-top: 1px solid var(--shms-border);
        position: relative;
        z-index: 1;
    }
    .shms-map-shell {
        border: 1px solid var(--shms-border);
        border-radius: 22px;
        overflow: hidden;
        background-color: var(--shms-white);
        box-shadow: var(--shms-shadow-lg);
    }
    .shms-map-shell.is-fullscreen {
        border-radius: 0;
        display: flex;
        flex-direction: column;
        background-color: var(--shms-bg);
    }
    .shms-map-header {
        background-color: var(--shms-white);
        border-bottom: 1px solid var(--shms-border);
        padding: 1.15rem 1.5rem;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
    }
    .shms-map-stage {
        position: relative;
        width: 100%;
    }
    .shms-map-viewport {
        position: relative;
        width: 100%;
    }
    .shms-map-canvas {
        width: 100%;
        height: 420px;
        background-color: var(--shms-bg);
        z-index: 1;
    }
    .shms-map-shell.is-fullscreen .shms-map-canvas {
        height: calc(100vh - 90px);
    }
    .leaflet-container img {
        max-width: none !important;
    }
    .shms-map-canvas .leaflet-tile-pane {
        filter: sepia(12%) saturate(80%) brightness(103%) contrast(96%);
    }
    .shms-map-controls {
        position: absolute;
        top: 16px;
        right: 16px;
        z-index: 450;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .shms-map-ctrl-btn {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.96);
        border: 1px solid var(--shms-border);
        color: var(--shms-primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        box-shadow: var(--shms-shadow-sm);
        transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
    }
    .shms-map-ctrl-btn:hover,
    .shms-map-ctrl-btn:focus-visible {
        background-color: var(--shms-primary);
        border-color: var(--shms-primary);
        color: var(--shms-white);
    }
    .shms-map-floating-card {
        position: absolute;
        left: 18px;
        bottom: 18px;
        z-index: 450;
        max-width: 315px;
        background: rgba(255, 255, 255, 0.96);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1px solid var(--shms-border);
        border-left: 3px solid var(--shms-champagne);
        border-radius: 14px;
        padding: 1rem 1.15rem;
        box-shadow: var(--shms-shadow-md);
    }
    .shms-map-pin-wrapper {
        position: relative;
        width: 44px;
        height: 44px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .shms-map-pin {
        position: relative;
        z-index: 2;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background-color: var(--shms-primary);
        border: 2px solid var(--shms-champagne);
        box-shadow: 0 6px 18px rgba(84, 38, 56, 0.32);
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .shms-map-pin-pulse {
        position: absolute;
        inset: 0;
        border-radius: 50%;
        border: 2px solid var(--shms-champagne);
        background-color: rgba(142, 41, 72, 0.16);
        animation: shmsMapPulse 2.4s ease-out infinite;
    }
    @keyframes shmsMapPulse {
        0% { transform: scale(0.8); opacity: 0.85; }
        100% { transform: scale(1.65); opacity: 0; }
    }
    .leaflet-popup-content-wrapper {
        border-radius: 12px;
        border: 1px solid var(--shms-border);
        box-shadow: var(--shms-shadow-md);
        background: var(--shms-white);
        color: var(--shms-heading);
    }
    .shms-map-popup-status {
        font-size: 0.65rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--shms-primary);
        margin-bottom: 2px;
    }
    .shms-map-popup-title {
        font-family: var(--shms-font-serif);
        font-size: 1.15rem;
        font-weight: 700;
        color: var(--shms-heading);
        line-height: 1.15;
    }
    .shms-map-popup-addr {
        font-size: 0.78rem;
        color: var(--shms-muted);
        margin: 4px 0 8px;
    }
    .shms-map-popup-link {
        font-size: 0.78rem;
        font-weight: 700;
        color: var(--shms-primary) !important;
        text-decoration: underline !important;
    }

    .shms-matrix {
        width: 100%;
        border-collapse: collapse;
    }
    .shms-matrix thead th {
        background-color: var(--shms-blush);
        color: var(--shms-heading);
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        padding: 0.95rem 1.15rem;
        border-bottom: 2px solid var(--shms-champagne);
    }
    .shms-matrix tbody td,
    .shms-matrix tbody th {
        padding: 0.95rem 1.15rem;
        border-bottom: 1px solid var(--shms-border);
        font-size: 0.9rem;
        vertical-align: middle;
    }

    /* =====================================================================
       RESPONSIVE BREAKPOINTS (1440x900, 768x1024, 390x844)
    ===================================================================== */
    @media (max-width: 991.98px) {
        .shms-hero { min-height: auto; display: block; padding: 1.75rem 0 2.75rem; }
        .shms-hero-backdrop-stage {
            position: relative;
            top: auto;
            right: auto;
            bottom: auto;
            width: 100%;
            aspect-ratio: 16 / 10;
            border-radius: var(--shms-radius-lg);
            border: 1px solid var(--shms-border);
            margin-top: 1.75rem;
        }
        .shms-hero-backdrop-stage::after { display: none; }
        .shms-hero-editorial { max-width: 100%; padding: 1.75rem; }
        .shms-hero-floating-tag { right: 16px; bottom: 16px; }
        .shms-explorer-grid { grid-template-columns: minmax(0, 1fr); }
        .shms-explorer-media { min-height: 0; aspect-ratio: 4 / 3; }
        .shms-explorer-details { border-left: none; border-top: 1px solid var(--shms-border); }
        .shms-concierge-grid { grid-template-columns: minmax(0, 1fr); gap: 0.85rem; }
        .shms-contact-arch { display: none; }
        .shms-map-canvas { height: 350px; }
        .shms-map-floating-card {
            position: static;
            max-width: 100%;
            margin: 1rem;
            box-shadow: none;
            background: var(--shms-bg);
        }
        .shms-stats-matrix { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .shms-stat-box:nth-child(3) { border-left: none; }
        .shms-stat-box:nth-child(3), .shms-stat-box:nth-child(4) { border-top: 1px solid var(--shms-border); }
        .shms-room-tabs { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .shms-services-icon-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .shms-menu-day-card { flex: 0 0 86%; }
        .shms-staff-grid { grid-template-columns: 1fr; }
        .shms-masonry-grid { grid-template-columns: repeat(6, minmax(0, 1fr)); grid-auto-rows: 195px; }
        .shms-masonry-item, .shms-masonry-item--tall { grid-column: span 3; grid-row: span 1; }
        .shms-masonry-item--featured, .shms-masonry-item--wide { grid-column: span 6; grid-row: span 1; }
    }

    @media (max-width: 767.98px) {
        .shms-hero { padding: 1.25rem 0 2.25rem; }
        .shms-hero-editorial { padding: 1.35rem; }
        .shms-hero-floating-tag { display: none; }
        .shms-trust-trio { grid-template-columns: 1fr; gap: 0.75rem; }
        .shms-trust-item + .shms-trust-item { border-left: none; padding-left: 0; border-top: 1px solid var(--shms-border); padding-top: 0.65rem; }
        .shms-room-tabs { display: flex; overflow-x: auto; scroll-snap-type: x mandatory; padding-bottom: 0.35rem; }
        .shms-room-tab { flex: 0 0 245px; scroll-snap-align: start; }
        .shms-services-icon-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.75rem; }
        .shms-service-tile { min-height: 132px; padding: 1.1rem 0.85rem; }
        .shms-service-heading { font-size: 1.08rem; }
        .shms-menu-stage { padding: 1.1rem; }
        .shms-menu-day-card { flex: 0 0 100%; padding: 1rem; }
        .shms-day-meals-grid { grid-template-columns: 1fr; }
        .shms-timings-panel { padding: 1.25rem 1rem; }
        .shms-timings-table thead th,
        .shms-timings-table tbody td { padding: 0.56rem 0.5rem; font-size: 0.78rem; }
        .shms-timings-table .badge { font-size: 0.64rem; padding: 0.22rem 0.42rem; }
        .shms-rule-item { flex-wrap: wrap; align-items: flex-start; }
        .shms-rule-text { white-space: normal; overflow: visible; }
        .shms-faq-answer { padding-left: 1.25rem; padding-right: 1.25rem; }
        .shms-form-card, .shms-contact-desk-card { padding: 1.5rem; }
        .shms-map-canvas { height: 300px; }
        .shms-map-header { padding: 1rem 1.15rem; }
        .shms-masonry-grid { grid-template-columns: 1fr; grid-auto-rows: 225px; }
        .shms-masonry-item, .shms-masonry-item--featured, .shms-masonry-item--tall, .shms-masonry-item--wide { grid-column: span 1; grid-row: span 1; }
        .shms-lightbox { padding: 4rem 1rem 1.5rem; }
        .shms-lightbox-nav--prev { left: 8px; }
        .shms-lightbox-nav--next { right: 8px; }
    }
</style>
@endPush

@section('content')
@php
    $publicAppSettings = isset($appSettings) && is_array($appSettings)
        ? $appSettings
        : app(\App\Services\ApplicationSettingsService::class)->all();
@endphp

{{-- =====================================================================
     SECTION 2: CINEMATIC ARCHITECTURAL OPENING HERO (86vh, ZERO 3D)
===================================================================== --}}
<section id="home" class="shms-hero" aria-labelledby="heroHeading">
    <div class="container shms-hero-inner">
        <div class="shms-hero-editorial">
            <div class="shms-kicker" data-hero-stagger>ABC Student Hostel &middot; Boutique Residence</div>
            <h1 id="heroHeading" class="shms-hero-h1">
                <span class="shms-hero-line" data-hero-line>A Better Way to</span>
                <span class="shms-hero-line" data-hero-line>Experience</span>
                <span class="shms-hero-line" data-hero-line>Student Living.</span>
            </h1>
            <div class="shms-hero-divider" data-hero-stagger aria-hidden="true"></div>
            <p class="shms-hero-lead" data-hero-stagger>
                Welcome to a calm, sunlit student residence uniting thoughtfully furnished living spaces, four daily hygienic meals, silent academic study rooms, and attentive on-site supervision.
            </p>

            <div class="d-flex flex-wrap align-items-center gap-3" data-hero-stagger>
                <a href="#about" class="btn btn-shms-burgundy">
                    <span>Explore Residence</span>
                    <i class="bi bi-arrow-right"></i>
                </a>
                <a href="#facilities" class="btn btn-shms-peach">
                    <span>Discover Our Facilities</span>
                    <i class="bi bi-compass"></i>
                </a>
            </div>

            <div class="shms-trust-trio" aria-label="Residence Pillars" data-hero-stagger>
                <div class="shms-trust-item">
                    <span class="shms-trust-num">01</span>
                    <div class="shms-trust-title">Safe Living</div>
                    <div class="shms-trust-caption">CCTV &amp; supervised gates</div>
                </div>
                <div class="shms-trust-item">
                    <span class="shms-trust-num">02</span>
                    <div class="shms-trust-title">Quality Dining</div>
                    <div class="shms-trust-caption">Veg &amp; Non-Veg schedules</div>
                </div>
                <div class="shms-trust-item">
                    <span class="shms-trust-num">03</span>
                    <div class="shms-trust-title">Focused Study</div>
                    <div class="shms-trust-caption">Silent hall &amp; campus Wi-Fi</div>
                </div>
            </div>

            <a href="#about" class="shms-scroll-cue" aria-label="Scroll down to residence overview">
                <span class="shms-scroll-cue-pill" aria-hidden="true"></span>
                <span>Scroll to explore</span>
            </a>
        </div>
    </div>

    <figure class="shms-hero-backdrop-stage mb-0" data-shms-parallax>
        <img
            src="/assets/images/hostel/hero/residence-lounge.jpg"
            alt="Illustrative sunlit interior lounge of ABC Student Hostel overlooking a green courtyard"
            class="shms-hero-photo-img"
            loading="eager"
            decoding="async">
        <figcaption class="shms-hero-floating-tag">
            <i class="bi bi-stars" style="color: var(--shms-champagne);" aria-hidden="true"></i>
            <span class="small fw-semibold" style="color: var(--shms-heading);">Sunlit Residence Lounge &middot; Illustrative Sample Visual</span>
        </figcaption>
    </figure>
</section>

{{-- =====================================================================
     SECTION 3: ABOUT / RESIDENCE OVERVIEW (EDITORIAL TWO-COLUMN)
===================================================================== --}}
<section id="about" class="shms-sec shms-sec--blush" aria-labelledby="aboutHeading">
    <div class="container">
        <div class="row g-4 g-lg-5 align-items-center">
            <div class="col-lg-6" data-shms-reveal>
                <figure class="shms-editorial-photo mb-0" data-shms-image-reveal>
                    <img
                        src="/assets/images/hostel/campus/courtyard-exterior.jpg"
                        alt="Illustrative architectural visual of the hostel courtyard colonnade and residential facade"
                        loading="lazy"
                        decoding="async">
                    <figcaption class="shms-photo-caption-pill">
                        <span>Blocks A &amp; B Courtyard Colonnade</span>
                        <span class="badge" style="background: var(--shms-champagne-soft); color: var(--shms-heading); border: 1px solid var(--shms-champagne);">Illustrative Visual</span>
                    </figcaption>
                </figure>
            </div>

            <div class="col-lg-6" data-shms-reveal>
                <div class="shms-kicker">Discover Our Residence</div>
                <h2 id="aboutHeading" class="shms-heading-lg mb-3">Designed Around Calm Academic Living</h2>
                <p class="shms-lead shms-justify mb-4">
                    <strong>{{ $hostelProfile['name'] }}</strong> provides purpose-managed student accommodation shaped around quiet academic routines, nutritious in-house dining, and transparent Single Hostel Management System (SHMS) administration.
                </p>

                <div class="d-grid gap-3 mb-4" data-shms-stagger-group>
                    <div class="shms-benefit-item" data-shms-stagger-item>
                        <span class="shms-benefit-icon" aria-hidden="true"><i class="bi bi-building-check"></i></span>
                        <div>
                            <div class="fw-bold small" style="color: var(--shms-heading);">Single-Hostel Focus &amp; Warden Care</div>
                            <div class="small shms-justify" style="color: var(--shms-muted);">Dedicated administration and active on-site wardens supporting daily safety and resident welfare.</div>
                        </div>
                    </div>
                    <div class="shms-benefit-item" data-shms-stagger-item>
                        <span class="shms-benefit-icon" aria-hidden="true"><i class="bi bi-grid-3x3-gap"></i></span>
                        <div>
                            <div class="fw-bold small" style="color: var(--shms-heading);">Structured Bed-Level Allocation</div>
                            <div class="small shms-justify" style="color: var(--shms-muted);">Clear room and bed tracking across Single, Double, Triple, and Dormitory categories.</div>
                        </div>
                    </div>
                    <div class="shms-benefit-item" data-shms-stagger-item>
                        <span class="shms-benefit-icon" aria-hidden="true"><i class="bi bi-journal-check"></i></span>
                        <div>
                            <div class="fw-bold small" style="color: var(--shms-heading);">Transparent Schedules &amp; Policies</div>
                            <div class="small shms-justify" style="color: var(--shms-muted);">Published Veg &amp; Non-Veg meal timetables, clear fee components, and documented resident rules.</div>
                        </div>
                    </div>
                </div>

                <a href="#facilities" class="btn btn-shms-burgundy">
                    <span>Explore More</span>
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
</section>

{{-- =====================================================================
     SECTION 4: RESIDENCE METRICS (ANIMATED ONCE, NO DUPLICATES)
===================================================================== --}}
@if($publicAppSettings['public_statistics_enabled'] ?? true)
<section id="statistics" class="shms-stats-sec" aria-labelledby="statsHeading">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4" data-shms-reveal>
            <div>
                <div class="shms-kicker">Residence Scale</div>
                <h2 id="statsHeading" class="shms-heading-lg mb-0">At a Glance</h2>
            </div>
            <span class="badge font-mono-tabular px-3 py-2 align-self-start align-self-lg-end" style="background: var(--shms-bg); border: 1px solid var(--shms-champagne); color: var(--shms-heading);">
                Illustrative Sample Figures &middot; Pending Live MySQL
            </span>
        </div>

        <div class="shms-stats-matrix" id="shmsStatsGrid">
            @foreach($statistics as $stat)
                <div class="shms-stat-box">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <i class="bi {{ $stat['icon'] }} fs-4" style="color: var(--shms-primary);" aria-hidden="true"></i>
                        <span class="font-mono-tabular" style="font-size: 0.72rem; color: var(--shms-subtle);">0{{ $loop->iteration }}</span>
                    </div>
                    <div class="shms-stat-num" data-count-target="{{ $stat['value'] }}">0</div>
                    <div class="shms-stat-title">{{ $stat['label'] }}</div>
                    <div class="shms-stat-sub">{{ $stat['note'] }}</div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- SECTION 5: FACILITIES INTERACTIVE VISUAL EXPLORER --}}
@include('home.partials.facilities-cinematic')

{{-- SECTION 6: ROOM DISCOVERY EXPERIENCE & COMPARISON --}}
@include('home.partials.rooms-explorer')

{{-- SECTIONS 7 & 8: SERVICES MOSAIC + DINING & WEEKLY FOOD MENU --}}
@include('home.partials.services-dining')

{{-- =====================================================================
     SECTION 9: ADMISSION & ENQUIRY EXPERIENCE (SPLIT LAYOUT)
===================================================================== --}}
<section id="admission" class="shms-sec shms-sec--ivory" aria-labelledby="admissionHeading">
    <div class="container">
        <div class="row g-4 g-lg-5 align-items-start">
            {{-- Left: Admission Overview, Process, Fees & Documents --}}
            <div class="col-lg-5" data-shms-reveal>
                <div class="shms-kicker">{{ ($publicAppSettings['admission_enquiry_enabled'] ?? true) ? 'Admissions Open' : 'Admissions Status' }}</div>
                <h2 id="admissionHeading" class="shms-heading-lg mb-3">Admission &amp; Enquiry</h2>
                <p class="shms-lead shms-justify mb-4">
                    Begin your stay with a straightforward six-step admission process, clear fee components, and transparent documentation verification at the hostel administration desk.
                </p>

                <div class="p-4 rounded-3 mb-3" style="background: var(--shms-white); border: 1px solid var(--shms-border);">
                    <h3 class="font-editorial h4 mb-3" style="color: var(--shms-heading);">Quick Admission Checklist</h3>
                    <ul class="list-unstyled d-grid gap-2 small mb-0">
                        @foreach($requiredDocuments as $doc)
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-check2-circle mt-1" style="color: var(--shms-primary);"></i>
                                <span style="color: var(--shms-muted);">{{ $doc }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="p-4 rounded-3 mb-4" style="background: var(--shms-blush); border: 1px solid var(--shms-border);">
                    <div class="font-mono-tabular text-uppercase mb-2" style="font-size: 0.7rem; letter-spacing: 0.1em; color: var(--shms-primary);">
                        Fee Components
                    </div>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        @foreach($feeComponents as $comp)
                            <span class="badge px-2.5 py-1.5" style="background: var(--shms-white); color: var(--shms-heading); border: 1px solid var(--shms-border);">
                                {{ $comp['name'] }}
                            </span>
                        @endforeach
                    </div>
                    <a href="#policies" class="small fw-bold" style="color: var(--shms-primary);">
                        View Full Procedure, Fees &amp; Rules <i class="bi bi-arrow-down-short"></i>
                    </a>
                </div>
            </div>

            {{-- Right: Primary Admission Enquiry Form (Preserves CSRF & Validation, or Paused Notice when disabled) --}}
            <div class="col-lg-7" data-shms-reveal>
                @if($publicAppSettings['admission_enquiry_enabled'] ?? true)
                <div
                    class="shms-form-card"
                    x-data="shmsEnquiryForm({
                        roomType: @js(old('preferred_room_type', '')),
                        message: @js(old('message', ''))
                    })"
                    @shms-select-room.window="selectRoom($event.detail)">

                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h3 class="font-editorial h3 mb-1" style="color: var(--shms-heading);">Submit Admission Enquiry</h3>
                            <p class="small mb-0" style="color: var(--shms-muted);">
                                Fields marked <span style="color: var(--shms-primary);" class="fw-bold">*</span> are required.
                            </p>
                        </div>
                        <span class="badge font-mono-tabular px-2.5 py-1.5" style="font-size: 0.7rem; background: var(--shms-bg); border: 1px solid var(--shms-border); color: var(--shms-primary);">
                            <i class="bi bi-shield-check me-1"></i>CSRF Protected
                        </span>
                    </div>

                    <div
                        class="alert alert-success py-2 px-3 small d-flex align-items-center justify-content-between mb-3"
                        x-show="roomPreselectedNotice"
                        x-transition
                        x-cloak>
                        <span><i class="bi bi-check-circle-fill me-1"></i>Preferred room set to <strong x-text="roomType"></strong>.</span>
                        <button type="button" class="btn-close btn-sm" aria-label="Dismiss" @click="roomPreselectedNotice = false"></button>
                    </div>

                    @if(session('enquiry_success'))
                        @php($enq = session('enquiry_success'))
                        <div class="alert alert-success mb-4" role="alert">
                            <div class="d-flex align-items-start gap-2">
                                <i class="bi bi-check-circle-fill fs-5 mt-1"></i>
                                <div>
                                    <div class="fw-bold">Admission Enquiry Received</div>
                                    <div class="small mt-1">
                                        Thank you, <strong>{{ $enq['student_name'] }}</strong>. Your enquiry for <strong>{{ $enq['room_type'] }}</strong> (expected joining: <span class="font-mono-tabular">{{ $enq['joining_date'] }}</span>) has been validated and logged.
                                    </div>
                                    <div class="small mt-2 font-mono-tabular">
                                        Reference ID: <strong>{{ $enq['reference_id'] }}</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($errors->admission->any())
                        <div class="alert alert-danger mb-4" role="alert">
                            <div class="fw-bold small mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Please review the highlighted fields:</div>
                            <ul class="mb-0 small ps-3">
                                @foreach($errors->admission->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="alert alert-warning small mb-3" role="alert" x-show="clientError" x-cloak>
                        <i class="bi bi-exclamation-circle me-1"></i><span x-text="clientError"></span>
                    </div>

                    <form
                        action="{{ route('enquiry.store') }}"
                        method="POST"
                        novalidate
                        @submit="validateBeforeSubmit($event)">
                        @csrf

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="student_name" class="form-label">Student Name <span class="text-danger">*</span></label>
                                <input
                                    type="text"
                                    id="student_name"
                                    name="student_name"
                                    class="form-control {{ $errors->admission->has('student_name') ? 'is-invalid' : '' }}"
                                    value="{{ old('student_name') }}"
                                    placeholder="e.g., Arjun Reddy"
                                    required
                                    minlength="2"
                                    maxlength="100"
                                    autocomplete="name">
                                @if($errors->admission->has('student_name'))
                                    <div class="invalid-feedback">{{ $errors->admission->first('student_name') }}</div>
                                @endif
                            </div>

                            <div class="col-md-6">
                                <label for="mobile_number" class="form-label">Mobile Number <span class="text-danger">*</span></label>
                                <input
                                    type="tel"
                                    id="mobile_number"
                                    name="mobile_number"
                                    class="form-control {{ $errors->admission->has('mobile_number') ? 'is-invalid' : '' }}"
                                    value="{{ old('mobile_number') }}"
                                    placeholder="e.g., +91 98765 43210"
                                    required
                                    pattern="[0-9+\-\s\(\)]{10,15}"
                                    autocomplete="tel">
                                @if($errors->admission->has('mobile_number'))
                                    <div class="invalid-feedback">{{ $errors->admission->first('mobile_number') }}</div>
                                @endif
                            </div>

                            <div class="col-md-6">
                                <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    class="form-control {{ $errors->admission->has('email') ? 'is-invalid' : '' }}"
                                    value="{{ old('email') }}"
                                    placeholder="student@example.com"
                                    required
                                    maxlength="120"
                                    autocomplete="email">
                                @if($errors->admission->has('email'))
                                    <div class="invalid-feedback">{{ $errors->admission->first('email') }}</div>
                                @endif
                            </div>

                            <div class="col-md-6">
                                <label for="course_occupation" class="form-label">Course / Occupation <span class="text-danger">*</span></label>
                                <input
                                    type="text"
                                    id="course_occupation"
                                    name="course_occupation"
                                    class="form-control {{ $errors->admission->has('course_occupation') ? 'is-invalid' : '' }}"
                                    value="{{ old('course_occupation') }}"
                                    placeholder="e.g., B.Tech CSE, 2nd Year"
                                    required
                                    minlength="2"
                                    maxlength="120">
                                @if($errors->admission->has('course_occupation'))
                                    <div class="invalid-feedback">{{ $errors->admission->first('course_occupation') }}</div>
                                @endif
                            </div>

                            <div class="col-md-6">
                                <label for="preferred_room_type" class="form-label">Preferred Room Type <span class="text-danger">*</span></label>
                                <select
                                    id="preferred_room_type"
                                    name="preferred_room_type"
                                    class="form-select {{ $errors->admission->has('preferred_room_type') ? 'is-invalid' : '' }}"
                                    x-model="roomType"
                                    required>
                                    <option value="">Select room type...</option>
                                    <option value="Single Sharing">Single Sharing (1 Bed &middot; ₹8,000 illustrative)</option>
                                    <option value="Double Sharing">Double Sharing (2 Beds &middot; ₹6,000 illustrative)</option>
                                    <option value="Triple Sharing">Triple Sharing (3 Beds &middot; ₹5,000 illustrative)</option>
                                    <option value="Dormitory">Dormitory (4 Beds &middot; ₹4,000 illustrative)</option>
                                </select>
                                @if($errors->admission->has('preferred_room_type'))
                                    <div class="invalid-feedback">{{ $errors->admission->first('preferred_room_type') }}</div>
                                @endif
                            </div>

                            <div class="col-md-6">
                                <label for="expected_joining_date" class="form-label">Expected Joining Date <span class="text-danger">*</span></label>
                                <input
                                    type="date"
                                    id="expected_joining_date"
                                    name="expected_joining_date"
                                    class="form-control {{ $errors->admission->has('expected_joining_date') ? 'is-invalid' : '' }}"
                                    value="{{ old('expected_joining_date') }}"
                                    min="{{ date('Y-m-d') }}"
                                    required>
                                @if($errors->admission->has('expected_joining_date'))
                                    <div class="invalid-feedback">{{ $errors->admission->first('expected_joining_date') }}</div>
                                @endif
                            </div>

                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center">
                                    <label for="message" class="form-label">Message <span class="fw-normal" style="color: var(--shms-muted);">(Optional)</span></label>
                                    <span class="font-mono-tabular" style="font-size: 0.72rem; color: var(--shms-muted);" x-text="message.length + ' / 1000'">0 / 1000</span>
                                </div>
                                <textarea
                                    id="message"
                                    name="message"
                                    rows="3"
                                    maxlength="1000"
                                    x-model="message"
                                    class="form-control {{ $errors->admission->has('message') ? 'is-invalid' : '' }}"
                                    placeholder="Share preferred room wing, campus visit timing, or admission questions...">{{ old('message') }}</textarea>
                                @if($errors->admission->has('message'))
                                    <div class="invalid-feedback">{{ $errors->admission->first('message') }}</div>
                                @endif
                            </div>

                            <div class="col-12 pt-2 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                                <button type="submit" class="btn btn-shms-burgundy px-4" :disabled="submitting">
                                    <span x-show="!submitting"><i class="bi bi-send-fill me-2"></i>Submit Admission Enquiry</span>
                                    <span x-show="submitting" x-cloak><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Submitting...</span>
                                </button>
                                <span class="small" style="color: var(--shms-muted);">
                                    <i class="bi bi-lock-fill me-1" style="color: var(--shms-primary);"></i>Validated by SHMS Laravel backend.
                                </span>
                            </div>
                        </div>
                    </form>
                </div>
                @else
                <div class="shms-form-card" aria-label="Online Admission Enquiries Paused">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h3 class="font-editorial h3 mb-1" style="color: var(--shms-heading);">Online Admission Enquiries Paused</h3>
                            <p class="small mb-0" style="color: var(--shms-muted);">
                                Direct hostel office guidance remains available during working hours.
                            </p>
                        </div>
                        <span class="badge font-mono-tabular px-2.5 py-1.5" style="font-size: 0.7rem; background: var(--shms-blush); border: 1px solid var(--shms-champagne); color: var(--shms-primary);">
                            <i class="bi bi-pause-circle me-1"></i>Intake Paused
                        </span>
                    </div>

                    @if($errors->admission->any())
                        <div class="alert alert-danger mb-3" role="alert">
                            <ul class="mb-0 small ps-3">
                                @foreach($errors->admission->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="p-3 rounded-2 mb-3 small" style="background-color: var(--shms-bg); border: 1px solid var(--shms-border); border-left: 3px solid var(--shms-primary); color: var(--shms-heading);">
                        {{ $publicAppSettings['admission_closed_message'] }}
                    </div>

                    <div class="small mb-3" style="color: var(--shms-muted);">
                        <strong style="color: var(--shms-heading);">Office Hours:</strong> {{ $hostelProfile['office_hours'] }}
                    </div>

                    <a href="#contact" class="btn btn-shms-burgundy btn-sm">
                        <span>Contact Hostel Office</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- SECTION 10: EDITORIAL PHOTOGRAPHY GALLERY + BRIGHT LIGHTBOX --}}
@if($publicAppSettings['public_gallery_enabled'] ?? true)
    @include('home.partials.gallery')
@endif

{{-- SECTIONS 11, 12, 13: POLICIES & RULES, HORIZONTAL NOTICES, LEADERSHIP & FAQ --}}
@include('home.partials.policies-notices-faq')

{{-- =====================================================================
     SECTION 14: CONTACT & INTERACTIVE LOCATION EXPERIENCE (ONE SECTION)
===================================================================== --}}
<section id="contact" class="shms-sec shms-contact-section" aria-labelledby="contactHeading">
    {{-- Delicate Architectural Background Linework at Outer Edges --}}
    <svg class="shms-contact-arch shms-contact-arch--left d-none d-xl-block" viewBox="0 0 240 360" fill="none" aria-hidden="true">
        <path d="M20 350V140C20 74 74 20 140 20C206 20 220 74 220 140V350" stroke="#D9B477" stroke-width="1.2"/>
        <path d="M48 350V152C48 102 89 62 139 62C189 62 196 102 196 152V350" stroke="#EBDAD5" stroke-width="1.1"/>
        <line x1="10" y1="350" x2="230" y2="350" stroke="#D9B477" stroke-width="1"/>
    </svg>
    <svg class="shms-contact-arch shms-contact-arch--right d-none d-xl-block" viewBox="0 0 240 360" fill="none" aria-hidden="true">
        <path d="M20 350V140C20 74 74 20 140 20C206 20 220 74 220 140V350" stroke="#D9B477" stroke-width="1.2"/>
        <path d="M48 350V152C48 102 89 62 139 62C189 62 196 102 196 152V350" stroke="#EBDAD5" stroke-width="1.1"/>
        <line x1="10" y1="350" x2="230" y2="350" stroke="#D9B477" stroke-width="1"/>
    </svg>

    <div class="container position-relative">
        <div class="mb-4 mb-lg-5" data-shms-reveal>
            <div class="shms-kicker">Get In Touch</div>
            <h2 id="contactHeading" class="shms-heading-lg mb-2">We&rsquo;re Here to Help.</h2>
            <p class="shms-lead shms-justify mb-0">
                Whether you&rsquo;re a parent planning a visit, a student needing assistance, or someone looking to learn more about our residence, our team is here to help.
            </p>
        </div>

        <div class="shms-contact-desk-card" data-shms-reveal>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4 pb-3" style="border-bottom: 1px solid var(--shms-border);">
                <div>
                    <div class="font-mono-tabular text-uppercase mb-1" style="font-size: 0.7rem; letter-spacing: 0.12em; color: var(--shms-primary);">
                        Residence Desk
                    </div>
                    <h3 class="font-editorial h2 mb-1" style="color: var(--shms-heading);">Visit or Reach Us</h3>
                    <p class="small mb-0" style="color: var(--shms-muted);">
                        Speak with our hostel office or stop by during working hours for assistance.
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="#location-map" class="btn btn-shms-peach btn-sm">
                        <i class="bi bi-compass"></i>
                        <span>Get Directions</span>
                    </a>
                    <a href="#admission" class="btn btn-shms-burgundy btn-sm">
                        <span>Apply for Admission</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

            <div class="shms-concierge-grid" data-shms-stagger-group>
                <div class="shms-concierge-item" data-shms-stagger-item>
                    <span class="shms-concierge-icon" aria-hidden="true"><i class="bi bi-geo-alt-fill"></i></span>
                    <div>
                        <div class="font-mono-tabular text-uppercase" style="font-size: 0.68rem; color: var(--shms-primary); letter-spacing: 0.08em;">
                            Hostel Address (Sample Placeholder)
                        </div>
                        <div class="fw-bold small mt-0.5" style="color: var(--shms-heading);">{{ $hostelProfile['address'] }}</div>
                        <div class="small" style="color: var(--shms-muted);">{{ $hostelProfile['location'] }} &ndash; {{ $hostelProfile['pin_code'] }}</div>
                    </div>
                </div>

                <div class="shms-concierge-item" data-shms-stagger-item>
                    <span class="shms-concierge-icon" aria-hidden="true"><i class="bi bi-telephone-fill"></i></span>
                    <div>
                        <div class="font-mono-tabular text-uppercase" style="font-size: 0.68rem; color: var(--shms-primary); letter-spacing: 0.08em;">
                            Primary Contact Number
                        </div>
                        <div class="fw-bold small font-mono-tabular mt-0.5">
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $hostelProfile['contact_number']) }}" class="shms-contact-direct-link">
                                {{ $hostelProfile['contact_number'] }}
                            </a>
                        </div>
                        <div class="small" style="color: var(--shms-muted);">{{ $hostelProfile['phone_note'] }}</div>
                    </div>
                </div>

                <div class="shms-concierge-item" data-shms-stagger-item>
                    <span class="shms-concierge-icon" aria-hidden="true"><i class="bi bi-envelope-fill"></i></span>
                    <div>
                        <div class="font-mono-tabular text-uppercase" style="font-size: 0.68rem; color: var(--shms-primary); letter-spacing: 0.08em;">
                            Official Email Address
                        </div>
                        <div class="fw-bold small mt-0.5">
                            <a href="mailto:{{ $hostelProfile['email'] }}" class="shms-contact-direct-link">
                                {{ $hostelProfile['email'] }}
                            </a>
                        </div>
                        <div class="small" style="color: var(--shms-muted);">Responds during office working hours</div>
                    </div>
                </div>

                <div class="shms-concierge-item" data-shms-stagger-item>
                    <span class="shms-concierge-icon" aria-hidden="true"><i class="bi bi-clock-fill"></i></span>
                    <div>
                        <div class="font-mono-tabular text-uppercase" style="font-size: 0.68rem; color: var(--shms-primary); letter-spacing: 0.08em;">
                            Office Hours
                        </div>
                        <div class="fw-bold small mt-0.5" style="color: var(--shms-heading);">{{ $hostelProfile['office_hours'] }}</div>
                        <div class="small" style="color: var(--shms-muted);">Gate Hours: {{ $hostelProfile['gate_hours'] }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- =================================================================
             LOCATION MAP (WIDE HORIZONTAL COMPOSITION INSIDE #contact)
        ================================================================= --}}
        <div id="location-map" class="shms-location-section">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4" data-shms-reveal>
                <div>
                    <div class="shms-kicker">Find Our Residence</div>
                    <h3 class="shms-heading-lg mb-2">Your Next Destination</h3>
                    <p class="shms-lead shms-justify mb-0">
                        Plan your visit and find your way to our residence.
                    </p>
                </div>
                <a
                    href="{{ $locationConfig['directions_url'] }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn btn-shms-burgundy align-self-start align-self-lg-end">
                    <span>View Directions</span>
                    <i class="bi bi-box-arrow-up-right"></i>
                </a>
            </div>

            <div class="shms-map-shell" id="shmsMapShell" data-shms-reveal>
                <div class="shms-map-header">
                    <div class="d-flex align-items-center gap-3">
                        <span class="shms-concierge-icon" aria-hidden="true"><i class="bi bi-geo-alt-fill"></i></span>
                        <div>
                            <div class="fw-bold" style="color: var(--shms-heading);">{{ $locationConfig['name'] }}</div>
                            <div class="small" style="color: var(--shms-muted);">
                                {{ $locationConfig['address'] }}, {{ $locationConfig['city_state'] }} &ndash; {{ $locationConfig['pin_code'] }}
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="badge px-3 py-2" style="background-color: var(--shms-champagne-soft); color: var(--shms-heading); border: 1px solid var(--shms-champagne);">
                            <i class="bi bi-exclamation-circle me-1" style="color: var(--shms-primary);"></i>{{ $locationConfig['status_label'] }}
                        </span>
                        <a
                            href="{{ $locationConfig['directions_url'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn btn-shms-peach btn-sm">
                            <span>View Directions</span>
                            <i class="bi bi-arrow-up-right"></i>
                        </a>
                    </div>
                </div>

                <div class="shms-map-stage">
                    <div class="shms-map-floating-card" aria-label="Residence Map Location Card">
                        <div class="font-mono-tabular text-uppercase mb-1" style="font-size: 0.65rem; letter-spacing: 0.1em; color: var(--shms-primary);">
                            {{ $locationConfig['status_label'] }}
                        </div>
                        <div class="font-editorial fs-5 fw-bold" style="color: var(--shms-heading);">{{ $locationConfig['name'] }}</div>
                        <p class="small mb-2" style="color: var(--shms-muted); font-size: 0.78rem; line-height: 1.45;">
                            {{ $locationConfig['address'] }}, {{ $locationConfig['city_state'] }}
                        </p>
                        <a
                            href="{{ $locationConfig['directions_url'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn btn-shms-burgundy btn-sm w-100">
                            <span>Open Directions</span>
                            <i class="bi bi-box-arrow-up-right"></i>
                        </a>
                    </div>

                    <div class="shms-map-viewport">
                        <div class="shms-map-controls" aria-label="Map Controls">
                            <button type="button" class="shms-map-ctrl-btn" id="shmsMapZoomIn" aria-label="Zoom in map" title="Zoom in">
                                <i class="bi bi-plus-lg"></i>
                            </button>
                            <button type="button" class="shms-map-ctrl-btn" id="shmsMapZoomOut" aria-label="Zoom out map" title="Zoom out">
                                <i class="bi bi-dash-lg"></i>
                            </button>
                            <button type="button" class="shms-map-ctrl-btn" id="shmsMapRecenter" aria-label="Center map on hostel marker" title="Recenter on hostel">
                                <i class="bi bi-crosshair"></i>
                            </button>
                            <button type="button" class="shms-map-ctrl-btn" id="shmsMapFullscreen" aria-label="Toggle fullscreen map" title="Fullscreen map">
                                <i class="bi bi-arrows-fullscreen"></i>
                            </button>
                        </div>

                        <div
                            id="shmsResidenceMap"
                            class="shms-map-canvas"
                            role="region"
                            aria-label="{{ $locationConfig['status_label'] }} map for {{ $locationConfig['name'] }}"
                            data-lat="{{ $locationConfig['lat'] }}"
                            data-lng="{{ $locationConfig['lng'] }}"
                            data-zoom="{{ $locationConfig['zoom'] }}"
                            data-name="{{ $locationConfig['name'] }}"
                            data-address="{{ $locationConfig['address'] }}, {{ $locationConfig['city_state'] }} – {{ $locationConfig['pin_code'] }}"
                            data-status="{{ $locationConfig['status_label'] }}"
                            data-directions-url="{{ $locationConfig['directions_url'] }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-3">
                <div class="shms-disclosure">
                    <i class="bi bi-geo-alt"></i>
                    <span><strong>Location Accuracy Notice:</strong> {{ $locationConfig['disclaimer'] }}</span>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- =====================================================================
     SUPPORTING MODALS (COMPLETE VEG & NON-VEG MENU + ALL HOSTEL RULES)
===================================================================== --}}
<div class="modal fade shms-modal" id="completeFoodMenuModal" tabindex="-1" aria-labelledby="completeFoodMenuModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content" x-data="{ modalDiet: 'veg' }">
            <div class="modal-header">
                <div>
                    <div class="font-mono-tabular text-uppercase mb-1" style="font-size: 0.68rem; letter-spacing: 0.1em; color: var(--shms-primary);">
                        Illustrative Sample Dining Schedule
                    </div>
                    <h5 class="modal-title font-editorial fs-3 mb-0" id="completeFoodMenuModalLabel">Complete Weekly Food Menu (Veg &amp; Non-Veg)</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="shms-diet-switch" role="tablist">
                        <button type="button" class="shms-diet-btn" :class="{ 'is-active is-veg': modalDiet === 'veg' }" @click="modalDiet = 'veg'">
                            <span class="shms-diet-dot shms-diet-dot--veg"></span> Vegetarian Menu
                        </button>
                        <button type="button" class="shms-diet-btn" :class="{ 'is-active is-nonveg': modalDiet === 'nonveg' }" @click="modalDiet = 'nonveg'">
                            <span class="shms-diet-dot shms-diet-dot--nonveg"></span> Non-Vegetarian Menu
                        </button>
                    </div>
                    <span class="small" style="color: var(--shms-muted);">Illustrative sample content pending live dining module</span>
                </div>

                <div class="table-responsive border rounded-3 mb-3" style="border-color: var(--shms-border) !important;" x-show="modalDiet === 'veg'">
                    <table class="shms-matrix">
                        <thead>
                            <tr>
                                <th scope="col">Day</th>
                                <th scope="col">Breakfast (7:30 AM)</th>
                                <th scope="col">Lunch (12:30 PM)</th>
                                <th scope="col">Snacks (5:00 PM)</th>
                                <th scope="col">Dinner (8:00 PM)</th>
                                <th scope="col">Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($weeklyMenuVeg as $item)
                                <tr>
                                    <th scope="row" class="fw-bold">{{ $item['day'] }}</th>
                                    <td>{{ $item['breakfast'] }}</td>
                                    <td>{{ $item['lunch'] }}</td>
                                    <td>{{ $item['snacks'] }}</td>
                                    <td>{{ $item['dinner'] }}</td>
                                    <td class="small" style="color: var(--shms-muted);">{{ $item['full_note'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="table-responsive border rounded-3 mb-3" style="border-color: var(--shms-border) !important;" x-show="modalDiet === 'nonveg'" x-cloak>
                    <table class="shms-matrix">
                        <thead>
                            <tr>
                                <th scope="col">Day</th>
                                <th scope="col">Breakfast (7:30 AM)</th>
                                <th scope="col">Lunch (12:30 PM)</th>
                                <th scope="col">Snacks (5:00 PM)</th>
                                <th scope="col">Dinner (8:00 PM)</th>
                                <th scope="col">Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($weeklyMenuNonVeg as $item)
                                <tr>
                                    <th scope="row" class="fw-bold">{{ $item['day'] }}</th>
                                    <td>{{ $item['breakfast'] }}</td>
                                    <td>{{ $item['lunch'] }}</td>
                                    <td>{{ $item['snacks'] }}</td>
                                    <td>{{ $item['dinner'] }}</td>
                                    <td class="small" style="color: var(--shms-muted);">{{ $item['full_note'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-3 rounded-2 small shms-justify" style="background: var(--shms-bg); border: 1px solid var(--shms-border); color: var(--shms-muted);">
                    <strong style="color: var(--shms-primary);">Dining Policy:</strong> Purified RO drinking water is available throughout the dining hall. Vegetarian and Non-Vegetarian dishes are prepared and served with clear separation.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-shms-burgundy btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade shms-modal" id="allHostelRulesModal" tabindex="-1" aria-labelledby="allHostelRulesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="font-mono-tabular text-uppercase mb-1" style="font-size: 0.68rem; letter-spacing: 0.1em; color: var(--shms-primary);">
                        SHMS Resident Charter
                    </div>
                    <h5 class="modal-title font-editorial fs-3 mb-0" id="allHostelRulesModalLabel">Complete Hostel Rules &amp; Operational Policies</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body small shms-justify" style="color: var(--shms-muted);">
                <h6 class="fw-bold mb-2" style="color: var(--shms-primary);">1. Discipline, Study Hours &amp; Cleanliness</h6>
                <ul class="mb-3">
                    <li>Maintain personal hygiene, discipline, and cleanliness across rooms, washrooms, and corridors.</li>
                    <li>Observe strict silence during designated evening and night study hours in residential wings and the study hall.</li>
                    <li>Take care of hostel beds, desks, lockers, electrical fittings, and shared amenities.</li>
                </ul>

                <h6 class="fw-bold mb-2" style="color: var(--shms-primary);">2. Gate Timings, Attendance &amp; Overnight Leave</h6>
                <ul class="mb-3">
                    <li>Main hostel gates open at <strong>5:30 AM</strong> and close at <strong>9:30 PM</strong> daily.</li>
                    <li>Prior written or digital leave approval from the Hostel Warden is mandatory before staying out overnight or travelling outstation.</li>
                    <li>Daily resident attendance is recorded by the Hostel Warden.</li>
                </ul>

                <h6 class="fw-bold mb-2" style="color: var(--shms-primary);">3. Dining Hall &amp; Visitor Protocol</h6>
                <ul class="mb-3">
                    <li>Follow scheduled dining hours (Breakfast 7:30 AM, Lunch 12:30 PM, Snacks 5:00 PM, Dinner 8:00 PM) and avoid food wastage.</li>
                    <li>Visitors must sign the reception register and meet residents strictly in designated common areas during approved visiting hours.</li>
                </ul>

                <h6 class="fw-bold mb-2" style="color: var(--shms-primary);">4. Fee Payments &amp; Vacating Clearance</h6>
                <ul class="mb-0">
                    <li>Clear monthly hostel rent and mess invoices on or before the due date.</li>
                    <li>Provide advance vacating intimation so final dues and refundable security deposit settlement can be completed smoothly.</li>
                </ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-shms-burgundy btn-sm" data-bs-dismiss="modal">Close Charter</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    /**
     * Alpine Controller: Section 5 — Interactive Visual Facilities Explorer (Slow Auto-Scroll)
     */
    function shmsFacilitiesExplorer(scenes) {
        return {
            scenes: scenes,
            activeIndex: 0,
            isHovering: false,
            userPaused: false,
            isVisible: false,
            manualCooldownUntil: 0,
            intervalId: null,
            touchStartX: 0,

            init() {
                const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (prefersReducedMotion) return;

                if ('IntersectionObserver' in window) {
                    const io = new IntersectionObserver(
                        (entries) => {
                            this.isVisible = Boolean(entries[0]?.isIntersecting);
                        },
                        { threshold: 0.25 },
                    );
                    io.observe(this.$el);
                } else {
                    this.isVisible = true;
                }

                this.intervalId = setInterval(() => {
                    if (
                        !document.hidden
                        && this.isVisible
                        && !this.isHovering
                        && !this.userPaused
                        && Date.now() >= this.manualCooldownUntil
                    ) {
                        this.nextScene(false);
                    }
                }, 6000);
            },

            get currentScene() {
                return this.scenes[this.activeIndex] || this.scenes[0];
            },

            pauseAuto() {
                this.isHovering = true;
            },

            resumeAuto() {
                this.isHovering = false;
            },

            onFocusOut(event) {
                if (!this.$el.contains(event.relatedTarget)) {
                    this.isHovering = false;
                }
            },

            toggleUserPause() {
                this.userPaused = !this.userPaused;
            },

            noteManualInteraction() {
                this.manualCooldownUntil = Date.now() + 10000;
            },

            selectScene(index, fromUser = false) {
                if (index >= 0 && index < this.scenes.length) {
                    this.activeIndex = index;
                    if (fromUser) this.noteManualInteraction();
                }
            },

            nextScene(fromUser = false) {
                this.activeIndex = (this.activeIndex + 1) % this.scenes.length;
                if (fromUser) this.noteManualInteraction();
            },

            prevScene(fromUser = false) {
                this.activeIndex = (this.activeIndex - 1 + this.scenes.length) % this.scenes.length;
                if (fromUser) this.noteManualInteraction();
            },

            onTouchStart(e) {
                this.touchStartX = e.changedTouches?.[0]?.screenX || 0;
                this.noteManualInteraction();
            },

            onTouchEnd(e) {
                const endX = e.changedTouches?.[0]?.screenX || 0;
                const diff = this.touchStartX - endX;
                if (Math.abs(diff) > 42) {
                    if (diff > 0) this.nextScene(true);
                    else this.prevScene(true);
                }
            },

            openFullscreen(src, title, caption) {
                this.noteManualInteraction();
                window.dispatchEvent(new CustomEvent('shms:open-lightbox', { detail: { src, title, caption, category: 'Facility' } }));
            },
        };
    }

    /**
     * Alpine Controller: Section 6 — Room Discovery & Comparison
     */
    function shmsRoomExplorer(rooms) {
        return {
            rooms: rooms,
            activeKey: 'double',
            showCompare: false,
            compareKeys: ['single', 'double', 'triple'],

            get currentRoom() {
                return this.rooms.find((r) => r.key === this.activeKey) || this.rooms[0];
            },

            get comparedRooms() {
                const selected = this.rooms.filter((r) => this.compareKeys.includes(r.key));
                return selected.length ? selected : this.rooms.slice(0, 2);
            },

            selectRoom(key) {
                this.activeKey = key;
            },

            isCompared(key) {
                return this.compareKeys.includes(key);
            },

            toggleCompareKey(key) {
                if (this.compareKeys.includes(key)) {
                    if (this.compareKeys.length > 2) {
                        this.compareKeys = this.compareKeys.filter((k) => k !== key);
                    }
                } else {
                    this.compareKeys = [...this.compareKeys, key];
                }
            },

            openFullscreen(src, title, caption) {
                window.dispatchEvent(new CustomEvent('shms:open-lightbox', { detail: { src, title, caption, category: 'Accommodation' } }));
            },

            enquireCurrentRoom() {
                const type = this.currentRoom?.type;
                if (!type) return;
                window.dispatchEvent(new CustomEvent('shms-select-room', { detail: type }));
                document.getElementById('admission')?.scrollIntoView({ behavior: 'smooth' });
                setTimeout(() => document.getElementById('student_name')?.focus({ preventScroll: true }), 450);
            },
        };
    }

    /**
     * Alpine Controller: Section 8 — Monday-to-Sunday Smooth Horizontal Food Menu Carousel
     */
    function shmsFoodMenu(vegItems, nonVegItems) {
        const weekdays = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        const todayName = weekdays[new Date().getDay()];
        const todayIdx = vegItems.findIndex((item) => item.day === todayName);

        return {
            diet: 'veg',
            vegMenu: vegItems,
            nonVegMenu: nonVegItems,
            todayName: todayName,
            selectedIndex: todayIdx >= 0 ? todayIdx : 0,
            isHovering: false,
            userPaused: false,
            isVisible: false,
            programmaticScroll: false,
            manualCooldownUntil: 0,
            intervalId: null,

            init() {
                this.$nextTick(() => this.scrollToDay(this.selectedIndex, false));

                const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (prefersReducedMotion) return;

                if ('IntersectionObserver' in window) {
                    const io = new IntersectionObserver(
                        (entries) => {
                            this.isVisible = Boolean(entries[0]?.isIntersecting);
                        },
                        { threshold: 0.25 },
                    );
                    io.observe(this.$el);
                } else {
                    this.isVisible = true;
                }

                this.intervalId = setInterval(() => {
                    if (
                        !document.hidden
                        && this.isVisible
                        && !this.isHovering
                        && !this.userPaused
                        && Date.now() >= this.manualCooldownUntil
                    ) {
                        this.nextDay(false);
                    }
                }, 5500);
            },

            get activeMenu() {
                return this.diet === 'nonveg' ? this.nonVegMenu : this.vegMenu;
            },

            setDiet(type) {
                this.diet = type;
                this.interactPause();
                this.$nextTick(() => this.scrollToDay(this.selectedIndex, false));
            },

            pauseAuto() {
                this.isHovering = true;
            },

            resumeAuto() {
                this.isHovering = false;
            },

            onFocusOut(event) {
                if (!this.$el.contains(event.relatedTarget)) {
                    this.isHovering = false;
                }
            },

            toggleUserPause() {
                this.userPaused = !this.userPaused;
            },

            interactPause() {
                this.manualCooldownUntil = Date.now() + 10000;
            },

            selectDay(idx, fromUser = false) {
                if (idx >= 0 && idx < this.activeMenu.length) {
                    this.selectedIndex = idx;
                    if (fromUser) this.interactPause();
                    this.scrollToDay(idx, true);
                }
            },

            nextDay(fromUser = false) {
                const next = (this.selectedIndex + 1) % this.activeMenu.length;
                this.selectDay(next, fromUser);
            },

            prevDay(fromUser = false) {
                const prev = (this.selectedIndex - 1 + this.activeMenu.length) % this.activeMenu.length;
                this.selectDay(prev, fromUser);
            },

            scrollToDay(idx, smooth = true) {
                const viewport = this.$refs.menuViewport;
                if (!viewport) return;
                const card = viewport.querySelector(`[data-day-index="${idx}"]`);
                if (!card) return;
                const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                this.programmaticScroll = true;
                viewport.scrollTo({
                    left: Math.max(0, card.offsetLeft - 2),
                    behavior: smooth && !prefersReducedMotion ? 'smooth' : 'auto',
                });
                setTimeout(() => {
                    this.programmaticScroll = false;
                }, 650);
            },

            syncFromScroll() {
                if (this.programmaticScroll) return;
                const viewport = this.$refs.menuViewport;
                if (!viewport) return;
                const cards = viewport.querySelectorAll('[data-day-index]');
                let closestIdx = this.selectedIndex;
                let closestDist = Infinity;
                const scrollLeft = viewport.scrollLeft;
                cards.forEach((card, i) => {
                    const dist = Math.abs(card.offsetLeft - scrollLeft);
                    if (dist < closestDist) {
                        closestDist = dist;
                        closestIdx = i;
                    }
                });
                this.selectedIndex = closestIdx;
            },
        };
    }

    /**
     * Alpine Controller: Section 11 — Live Hostel Timings Status
     */
    function shmsTimingsStatus() {
        const schedule = [
            { label: 'Hostel Opening', mins: 5 * 60 + 30, time: '5:30 AM' },
            { label: 'Breakfast', mins: 7 * 60 + 30, time: '7:30 AM' },
            { label: 'Lunch', mins: 12 * 60 + 30, time: '12:30 PM' },
            { label: 'Evening Snacks', mins: 17 * 60, time: '5:00 PM' },
            { label: 'Dinner', mins: 20 * 60, time: '8:00 PM' },
            { label: 'Hostel Entry Closing', mins: 21 * 60 + 30, time: '9:30 PM' },
        ];

        return {
            gateOpen: true,
            nextEventText: '',
            currentTimeText: '',
            init() {
                this.refresh();
                setInterval(() => this.refresh(), 60000);
            },
            refresh() {
                const now = new Date();
                const currentMins = now.getHours() * 60 + now.getMinutes();
                this.currentTimeText = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                this.gateOpen = currentMins >= 5 * 60 + 30 && currentMins < 21 * 60 + 30;

                const upcoming = schedule.find((item) => item.mins > currentMins);
                this.nextEventText = upcoming
                    ? 'Next: ' + upcoming.label + ' at ' + upcoming.time
                    : 'Next: Hostel Opening tomorrow at 5:30 AM';
            },
        };
    }

    /**
     * Alpine Controller: Section 9 — Admission Enquiry Form
     */
    function shmsEnquiryForm(initial) {
        return {
            roomType: initial.roomType || '',
            message: initial.message || '',
            roomPreselectedNotice: false,
            clientError: '',
            submitting: false,

            selectRoom(type) {
                this.roomType = type;
                this.roomPreselectedNotice = true;
                this.clientError = '';
            },

            validateBeforeSubmit(event) {
                const form = event.target;
                this.clientError = '';

                if (!form.checkValidity()) {
                    event.preventDefault();
                    form.classList.add('was-validated');
                    form.querySelector(':invalid')?.focus();
                    this.clientError = 'Please complete all required fields with valid details before submitting.';
                    return;
                }
                this.submitting = true;
            },
        };
    }



    /**
     * Alpine Controller: Section 10 — Editorial Masonry Gallery & Global Lightbox
     */
    function shmsEditorialGallery(items) {
        return {
            items: items,
            filter: 'All',
            lightboxOpen: false,
            lightboxIndex: 0,
            singleOverride: null,
            touchStartX: 0,

            get filteredItems() {
                if (this.filter === 'All') return this.items;
                return this.items.filter((i) => i.category === this.filter);
            },

            get activeList() {
                return this.singleOverride ? [this.singleOverride] : this.filteredItems;
            },

            get currentLightbox() {
                return this.activeList[this.lightboxIndex] || { src: '', title: '', caption: '', category: '' };
            },

            init() {
                window.addEventListener('shms:open-lightbox', (e) => {
                    if (!e.detail?.src) return;
                    this.singleOverride = e.detail;
                    this.lightboxIndex = 0;
                    this.lightboxOpen = true;
                    document.body.style.overflow = 'hidden';
                });
            },

            setFilter(cat) {
                this.filter = cat;
            },

            openLightbox(idx) {
                this.singleOverride = null;
                this.lightboxIndex = idx;
                this.lightboxOpen = true;
                document.body.style.overflow = 'hidden';
            },

            closeLightbox() {
                this.lightboxOpen = false;
                this.singleOverride = null;
                document.body.style.overflow = '';
            },

            nextImage() {
                if (this.activeList.length <= 1) return;
                this.lightboxIndex = (this.lightboxIndex + 1) % this.activeList.length;
            },

            prevImage() {
                if (this.activeList.length <= 1) return;
                this.lightboxIndex = (this.lightboxIndex - 1 + this.activeList.length) % this.activeList.length;
            },

            onTouchStart(e) {
                this.touchStartX = e.changedTouches?.[0]?.screenX || 0;
            },

            onTouchEnd(e) {
                const endX = e.changedTouches?.[0]?.screenX || 0;
                const diff = this.touchStartX - endX;
                if (Math.abs(diff) > 48) {
                    if (diff > 0) this.nextImage();
                    else this.prevImage();
                }
            },
        };
    }
</script>
@endPush
