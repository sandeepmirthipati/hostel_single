@extends('layouts.app')

@section('title', 'ABC Student Hostel | Interactive 3D Student Residence (SHMS)')
@section('meta_description', 'Explore ABC Student Hostel in interactive 3D. Safe, comfortable, and affordable student accommodation with 4 room categories, hygienic dining, and transparent SHMS administration.')

@push('styles')
<style>
    /* =====================================================================
       SHMS PREMIUM 3D HOMEPAGE — SECTION ARCHITECTURE
    ===================================================================== */
    .shms-sec {
        padding: 5.5rem 0;
        position: relative;
    }
    .shms-sec--ivory {
        background-color: var(--shms-ivory);
    }
    .shms-sec--white {
        background-color: var(--shms-white);
        border-top: 1px solid var(--shms-line);
        border-bottom: 1px solid var(--shms-line);
    }
    .shms-sec--sand {
        background-color: var(--shms-sand);
        border-top: 1px solid var(--shms-line);
        border-bottom: 1px solid var(--shms-line);
    }
    .shms-sec--dark {
        background-color: var(--shms-deep);
        color: var(--shms-ivory);
    }

    /* =====================================================================
       SECTION 2: INTERACTIVE 3D HERO & FLOOR EXPLORER
    ===================================================================== */
    .shms-hero-3d {
        position: relative;
        min-height: clamp(700px, 88vh, 900px);
        background-color: var(--shms-obsidian);
        color: var(--shms-ivory);
        overflow: hidden;
        display: flex;
        align-items: stretch;
        border-bottom: 1px solid rgba(185, 154, 104, 0.26);
    }

    .shms-hero-stage {
        position: absolute;
        inset: 0;
        z-index: 2;
    }

    .shms-hero-vignette {
        position: absolute;
        inset: 0;
        z-index: 3;
        pointer-events: none;
        background:
            linear-gradient(94deg, rgba(23, 25, 28, 0.88) 0%, rgba(23, 25, 28, 0.72) 25%, rgba(23, 25, 28, 0.24) 44%, rgba(23, 25, 28, 0) 60%),
            linear-gradient(180deg, rgba(23, 25, 28, 0.16) 0%, rgba(23, 25, 28, 0) 18%, rgba(23, 25, 28, 0) 74%, rgba(23, 25, 28, 0.78) 100%);
    }

    .shms-hero-overlay {
        position: relative;
        z-index: 5;
        width: 100%;
        padding: 4.25rem 0 2.5rem;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        pointer-events: none;
    }
    .shms-hero-copy-card,
    .shms-hero-hud,
    .shms-floor-drawer {
        pointer-events: auto;
    }

    .shms-hero-copy-card {
        max-width: 492px;
        background: transparent;
        border: none;
        border-left: 1px solid rgba(185, 154, 104, 0.55);
        padding: 0.25rem 0 0.25rem 1.85rem;
    }
    .shms-hero-h1 {
        font-family: var(--shms-font-serif);
        font-size: clamp(2.5rem, 4.1vw, 3.65rem);
        font-weight: 400;
        line-height: 1.07;
        letter-spacing: -0.022em;
        color: var(--shms-soft-white);
        margin-bottom: 0.75rem;
    }
    .shms-hero-sub {
        font-family: var(--shms-font-serif);
        font-weight: 400;
        font-size: clamp(1.12rem, 1.5vw, 1.3rem);
        line-height: 1.38;
        color: var(--shms-warm-ivory);
        margin-bottom: 1rem;
    }
    .shms-hero-lead {
        font-size: 0.96rem;
        line-height: 1.72;
        color: rgba(250, 248, 243, 0.78);
        max-width: 44ch;
        margin-bottom: 1.85rem;
    }

    /* Subtle Editorial Highlights inside Hero */
    .shms-trust-trio {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1.15rem;
        margin-top: 2.15rem;
        padding-top: 1.25rem;
        border-top: 1px solid rgba(233, 223, 204, 0.18);
    }
    .shms-trust-item {
        display: block;
    }
    .shms-trust-item + .shms-trust-item {
        border-left: 1px solid rgba(233, 223, 204, 0.14);
        padding-left: 1rem;
    }
    .shms-trust-num {
        font-family: var(--shms-font-mono);
        font-size: 0.68rem;
        color: var(--shms-gold);
        display: block;
        margin-bottom: 0.2rem;
    }
    .shms-trust-title {
        font-weight: 500;
        font-size: 0.84rem;
        color: var(--shms-soft-white);
        line-height: 1.25;
    }
    .shms-trust-caption {
        font-size: 0.74rem;
        color: rgba(233, 223, 204, 0.68);
        line-height: 1.35;
        margin-top: 2px;
    }

    /* Floating Floor Inspector Panel */
    .shms-floor-drawer {
        max-width: 372px;
        background: rgba(23, 25, 28, 0.94);
        border: 1px solid rgba(185, 154, 104, 0.45);
        border-radius: 2px;
        padding: 1.4rem 1.5rem;
    }

    /* Bottom 3D Architectural Control Bar */
    .shms-hero-hud {
        margin-top: 2rem;
        background: rgba(23, 25, 28, 0.92);
        border: 1px solid rgba(233, 223, 204, 0.18);
        border-radius: 2px;
        padding: 0.65rem 0.95rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }
    .shms-floor-pill {
        background: transparent;
        border: 1px solid rgba(233, 223, 204, 0.16);
        color: rgba(250, 248, 243, 0.86);
        border-radius: 2px;
        padding: 0.36rem 0.72rem;
        font-size: 0.78rem;
        font-weight: 500;
        transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease;
    }
    .shms-floor-pill:hover {
        background: rgba(250, 248, 243, 0.08);
        border-color: rgba(185, 154, 104, 0.48);
        color: var(--shms-soft-white);
    }
    .shms-floor-pill.is-active {
        background: var(--shms-gold);
        border-color: var(--shms-gold);
        color: var(--shms-obsidian);
        font-weight: 600;
    }

    /* =====================================================================
       SECTION 3: HOSTEL OVERVIEW (ARCHITECTURAL DOSSIER)
    ===================================================================== */
    .shms-manifesto-quote {
        font-family: var(--shms-font-serif);
        font-size: 1.22rem;
        line-height: 1.55;
        color: var(--shms-navy);
        border-left: 3px solid var(--shms-copper);
        padding-left: 1.15rem;
        margin: 1.5rem 0;
    }
    .shms-overview-pillars {
        list-style: none;
        padding: 0;
        margin: 1.5rem 0 0;
        display: grid;
        gap: 0.85rem;
    }
    .shms-overview-pillars li {
        display: flex;
        align-items: flex-start;
        gap: 0.8rem;
        padding: 0.85rem 1rem;
        background-color: var(--shms-white);
        border: 1px solid var(--shms-line);
        border-radius: var(--shms-radius-sm);
        font-size: 0.9rem;
    }
    .shms-overview-pillars i {
        color: var(--shms-copper);
        font-size: 1.05rem;
        margin-top: 0.1rem;
    }

    .shms-dossier {
        background-color: var(--shms-white);
        border: 1px solid var(--shms-line);
        border-radius: 2px;
        overflow: hidden;
    }
    .shms-dossier-header {
        background-color: var(--shms-navy);
        color: var(--shms-ivory);
        padding: 1.15rem 1.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 2px solid var(--shms-copper);
    }
    .shms-dossier-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .shms-dossier-cell {
        padding: 1rem 1.4rem;
        border-bottom: 1px solid var(--shms-line);
    }
    .shms-dossier-cell:nth-child(odd) {
        border-right: 1px solid var(--shms-line);
    }
    .shms-dossier-label {
        font-family: var(--shms-font-mono);
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.09em;
        color: var(--shms-muted);
        margin-bottom: 0.22rem;
    }
    .shms-dossier-val {
        font-weight: 700;
        font-size: 0.95rem;
        color: var(--shms-navy);
    }

    /* =====================================================================
       SECTION 4: HOSTEL STATISTICS PAVILION
    ===================================================================== */
    .shms-stats-sec {
        background:
            radial-gradient(circle at 18% 20%, rgba(185, 154, 104, 0.14) 0%, transparent 45%),
            linear-gradient(180deg, var(--shms-navy) 0%, var(--shms-deep) 100%);
        color: var(--shms-ivory);
        padding: 5rem 0;
        position: relative;
        overflow: hidden;
    }
    .shms-stats-sec::after {
        content: "";
        position: absolute;
        inset: 0;
        background-image: radial-gradient(rgba(250, 248, 243, 0.08) 1px, transparent 1px);
        background-size: 28px 28px;
        pointer-events: none;
    }
    .shms-stats-matrix {
        position: relative;
        z-index: 2;
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        border: 1px solid rgba(250, 248, 243, 0.16);
        border-radius: var(--shms-radius-md);
        background: rgba(23, 25, 28, 0.55);
        overflow: hidden;
    }
    .shms-stat-box {
        padding: 2.25rem 1.85rem;
        position: relative;
    }
    .shms-stat-box + .shms-stat-box {
        border-left: 1px solid rgba(250, 248, 243, 0.14);
    }
    .shms-stat-box::before {
        content: "";
        position: absolute;
        top: 0;
        left: 1.85rem;
        width: 36px;
        height: 3px;
        background-color: var(--shms-copper);
    }
    .shms-stat-num {
        font-family: var(--shms-font-serif);
        font-size: clamp(2.5rem, 4vw, 3.5rem);
        font-weight: 700;
        line-height: 1;
        color: var(--shms-white);
        font-variant-numeric: tabular-nums;
    }
    .shms-stat-title {
        font-weight: 700;
        font-size: 1rem;
        color: var(--shms-ivory);
        margin-top: 0.65rem;
    }
    .shms-stat-sub {
        font-family: var(--shms-font-mono);
        font-size: 0.74rem;
        color: rgba(250, 248, 243, 0.62);
        margin-top: 0.25rem;
    }

    /* =====================================================================
       SECTION 5: 3D FACILITIES STUDIO + 9-AMENITY LEDGER
    ===================================================================== */
    .shms-studio-shell {
        background-color: var(--shms-white);
        border: 1px solid var(--shms-line);
        border-radius: 2px;
        overflow: hidden;
    }
    .shms-facility-stage {
        height: 480px;
        background: #EFE8DC;
        border-right: 1px solid var(--shms-line);
    }
    .shms-mode-switch {
        display: inline-flex;
        border: 1px solid var(--shms-line-strong);
        border-radius: 2px;
        overflow: hidden;
        background: var(--shms-ivory);
    }
    .shms-mode-btn {
        background: transparent;
        border: none;
        padding: 0.36rem 0.78rem;
        font-family: var(--shms-font-sans);
        font-size: 0.76rem;
        font-weight: 500;
        color: var(--shms-graphite);
        transition: background-color 0.16s ease, color 0.16s ease;
    }
    .shms-mode-btn + .shms-mode-btn {
        border-left: 1px solid var(--shms-line);
    }
    .shms-mode-btn.is-active {
        background-color: var(--shms-obsidian);
        color: var(--shms-soft-white);
    }
    .shms-walk-hud {
        position: absolute;
        left: 14px;
        right: 14px;
        bottom: 14px;
        z-index: 6;
        background: rgba(23, 25, 28, 0.92);
        border: 1px solid rgba(185, 154, 104, 0.42);
        border-radius: 2px;
        padding: 0.65rem 0.9rem;
        color: var(--shms-soft-white);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem;
    }
    .shms-zone-btn {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.6rem;
        width: 100%;
        text-align: left;
        padding: 0.72rem 0.9rem;
        border-radius: 2px;
        border: 1px solid var(--shms-line);
        background-color: var(--shms-ivory);
        color: var(--shms-navy);
        font-size: 0.85rem;
        font-weight: 500;
        transition: border-color 0.18s ease, background-color 0.18s ease, color 0.18s ease;
    }
    .shms-zone-btn:hover {
        border-color: var(--shms-copper);
        background-color: var(--shms-white);
    }
    .shms-zone-btn.is-active {
        background-color: var(--shms-navy);
        border-color: var(--shms-navy);
        color: var(--shms-white);
    }
    .shms-zone-btn.is-active i {
        color: #B99A68;
    }

    .shms-amenity-ledger {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        border-top: 1px solid var(--shms-line);
        border-left: 1px solid var(--shms-line);
        border-radius: 2px;
        overflow: hidden;
        background-color: var(--shms-white);
    }
    .shms-amenity-cell {
        padding: 1.75rem 1.65rem;
        border-right: 1px solid var(--shms-line);
        border-bottom: 1px solid var(--shms-line);
        background-color: var(--shms-white);
        transition: background-color 0.2s ease;
        position: relative;
    }
    .shms-amenity-cell:hover {
        background-color: #FAF8F3;
    }
    .shms-amenity-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
    }
    .shms-amenity-icon {
        width: 40px;
        height: 40px;
        border-radius: 2px;
        background-color: var(--shms-ivory);
        border: 1px solid var(--shms-line);
        color: var(--shms-navy);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
    }
    .shms-amenity-cell:hover .shms-amenity-icon {
        background-color: var(--shms-copper);
        border-color: var(--shms-copper);
        color: var(--shms-white);
    }

    /* =====================================================================
       SECTION 6: 3D ROOM INTERIOR EXPLORER + COMPARISON MATRIX
    ===================================================================== */
    .shms-room-stage {
        height: 480px;
        background: #EFE8DC;
        border-right: 1px solid var(--shms-line);
    }
    .shms-room-tab {
        border: 1px solid var(--shms-line-strong);
        background-color: var(--shms-white);
        color: var(--shms-navy);
        border-radius: 2px;
        padding: 0.62rem 1.05rem;
        font-weight: 500;
        font-size: 0.87rem;
        display: inline-flex;
        align-items: center;
        gap: 0.6rem;
        transition: border-color 0.18s ease, background-color 0.18s ease, color 0.18s ease;
    }
    .shms-room-tab:hover {
        border-color: var(--shms-copper);
    }
    .shms-room-tab.is-active {
        background-color: var(--shms-navy);
        border-color: var(--shms-navy);
        color: var(--shms-white);
    }
    .shms-room-tab-price {
        font-family: var(--shms-font-mono);
        font-size: 0.74rem;
        padding: 0.12rem 0.42rem;
        border-radius: 2px;
        background: rgba(185, 154, 104, 0.14);
        color: var(--shms-obsidian);
    }
    .shms-room-tab.is-active .shms-room-tab-price {
        background: rgba(250, 248, 243, 0.14);
        color: #E9DFCC;
    }

    /* Architectural Comparison Matrix (replaces generic Bootstrap table look) */
    .shms-matrix-wrap {
        background-color: var(--shms-white);
        border: 1px solid var(--shms-line-strong);
        border-radius: var(--shms-radius-md);
        overflow: hidden;
    }
    .shms-matrix {
        width: 100%;
        border-collapse: collapse;
    }
    .shms-matrix thead th {
        background-color: var(--shms-navy);
        color: var(--shms-ivory);
        font-family: var(--shms-font-mono);
        font-size: 0.72rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        padding: 1rem 1.35rem;
        border: none;
        white-space: nowrap;
    }
    .shms-matrix tbody td,
    .shms-matrix tbody th {
        padding: 1.1rem 1.35rem;
        border-bottom: 1px solid var(--shms-line);
        vertical-align: middle;
        font-size: 0.92rem;
    }
    .shms-matrix tbody tr:last-child td,
    .shms-matrix tbody tr:last-child th {
        border-bottom: none;
    }
    .shms-matrix tbody tr {
        transition: background-color 0.16s ease;
    }
    .shms-matrix tbody tr:hover {
        background-color: rgba(233, 223, 204, 0.32);
    }

    /* =====================================================================
       SECTION 7: WEEKLY FOOD MENU
    ===================================================================== */
    .shms-day-rail {
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem;
    }
    .shms-day-tab {
        border: 1px solid var(--shms-line-strong);
        background-color: var(--shms-white);
        color: var(--shms-navy);
        border-radius: var(--shms-radius-sm);
        padding: 0.52rem 0.95rem;
        font-size: 0.84rem;
        font-weight: 700;
        transition: all 0.18s ease;
    }
    .shms-day-tab:hover {
        border-color: var(--shms-copper);
    }
    .shms-day-tab.is-active {
        background-color: var(--shms-navy);
        border-color: var(--shms-navy);
        color: var(--shms-white);
    }
    .shms-meal-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1rem;
    }
    .shms-meal-card {
        background-color: var(--shms-white);
        border: 1px solid var(--shms-line);
        border-top: 3px solid var(--shms-copper);
        border-radius: var(--shms-radius-md);
        padding: 1.35rem;
    }
    .shms-menu-today-row {
        background-color: rgba(185, 154, 104, 0.11) !important;
    }
    .shms-today-badge {
        display: inline-block;
        font-family: var(--shms-font-mono);
        font-size: 0.65rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        background-color: var(--shms-copper);
        color: var(--shms-white);
        padding: 0.14rem 0.45rem;
        border-radius: 4px;
        margin-left: 0.45rem;
    }

    /* =====================================================================
       SECTION 8: HOSTEL TIMINGS VERTICAL TIMELINE
    ===================================================================== */
    .shms-clock-card {
        background: linear-gradient(160deg, var(--shms-navy) 0%, var(--shms-deep) 100%);
        color: var(--shms-ivory);
        border-radius: var(--shms-radius-lg);
        padding: 2.25rem;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        border: 1px solid rgba(185, 154, 104, 0.35);
    }
    .shms-timeline {
        position: relative;
        padding-left: 2.1rem;
    }
    .shms-timeline::before {
        content: "";
        position: absolute;
        left: 11px;
        top: 14px;
        bottom: 14px;
        width: 2px;
        background: linear-gradient(180deg, var(--shms-copper) 0%, rgba(23, 25, 28, 0.2) 100%);
    }
    .shms-timeline-node {
        position: relative;
        background-color: var(--shms-ivory);
        border: 1px solid var(--shms-line);
        border-radius: var(--shms-radius-md);
        padding: 1.05rem 1.35rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        transition: border-color 0.2s ease, background-color 0.2s ease;
    }
    .shms-timeline-node + .shms-timeline-node {
        margin-top: 0.8rem;
    }
    .shms-timeline-node:hover {
        background-color: var(--shms-white);
        border-color: var(--shms-copper);
    }
    .shms-timeline-node::before {
        content: "";
        position: absolute;
        left: -1.68rem;
        top: 50%;
        transform: translateY(-50%);
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background-color: var(--shms-copper);
        border: 2.5px solid var(--shms-white);
        box-shadow: 0 0 0 2px var(--shms-copper);
    }
    .shms-time-pill {
        font-family: var(--shms-font-mono);
        font-size: 0.88rem;
        font-weight: 600;
        color: var(--shms-navy);
        background-color: var(--shms-white);
        border: 1px solid var(--shms-line-strong);
        border-radius: var(--shms-radius-xs);
        padding: 0.34rem 0.78rem;
        white-space: nowrap;
    }

    /* =====================================================================
       SECTION 9: RULES & REGULATIONS CHARTER
    ===================================================================== */
    .shms-rules-charter {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
    }
    .shms-rule-card {
        background-color: var(--shms-white);
        border: 1px solid var(--shms-line);
        border-radius: 2px;
        padding: 1.35rem 1.45rem;
        transition: border-color 0.2s ease, background-color 0.2s ease;
    }
    .shms-rule-card:hover {
        border-color: var(--shms-copper);
        background-color: #FAF8F3;
    }
    .shms-rule-index {
        font-family: var(--shms-font-mono);
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--shms-copper);
        background: var(--shms-copper-soft);
        border: 1px solid rgba(185, 154, 104, 0.3);
        width: 36px;
        height: 36px;
        border-radius: var(--shms-radius-xs);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    /* =====================================================================
       SECTION 10: ADMISSION JOURNEY & FEE BREAKDOWN
    ===================================================================== */
    .shms-journey {
        list-style: none;
        padding: 0;
        margin: 0;
        position: relative;
    }
    .shms-journey-item {
        display: flex;
        gap: 1.1rem;
        position: relative;
        padding-bottom: 1.5rem;
    }
    .shms-journey-item:last-child {
        padding-bottom: 0;
    }
    .shms-journey-item:not(:last-child)::before {
        content: "";
        position: absolute;
        left: 19px;
        top: 42px;
        bottom: 4px;
        width: 1.5px;
        background-color: var(--shms-line-strong);
    }
    .shms-journey-badge {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background-color: var(--shms-navy);
        border: 2px solid var(--shms-copper);
        color: var(--shms-white);
        font-family: var(--shms-font-mono);
        font-size: 0.78rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        position: relative;
        z-index: 1;
    }
    .shms-fee-ledger {
        background-color: var(--shms-ivory);
        border: 1px solid var(--shms-line-strong);
        border-top: 4px solid var(--shms-copper);
        border-radius: var(--shms-radius-md);
        overflow: hidden;
    }
    .shms-fee-item {
        padding: 1.05rem 1.5rem;
        border-bottom: 1px solid var(--shms-line);
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 1rem;
        background-color: var(--shms-white);
    }

    /* =====================================================================
       SECTION 11: MANAGEMENT & STAFF DIRECTORY
    ===================================================================== */
    .shms-staff-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1.25rem;
    }
    .shms-staff-card {
        background-color: var(--shms-white);
        border: 1px solid var(--shms-line);
        border-radius: 2px;
        padding: 1.65rem;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: border-color 0.2s ease, background-color 0.2s ease;
    }
    .shms-staff-card:hover {
        border-color: var(--shms-copper);
        background-color: #FAF8F3;
    }
    .shms-staff-monogram {
        width: 48px;
        height: 48px;
        border-radius: var(--shms-radius-sm);
        background-color: var(--shms-navy);
        color: var(--shms-ivory);
        border: 1px solid var(--shms-copper);
        font-family: var(--shms-font-serif);
        font-weight: 700;
        font-size: 1.05rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    /* =====================================================================
       SECTION 12: ANNOUNCEMENTS & NOTICES
    ===================================================================== */
    .shms-notice-list {
        background-color: var(--shms-white);
        border: 1px solid var(--shms-line-strong);
        border-radius: var(--shms-radius-md);
        overflow: hidden;
    }
    .shms-notice-row {
        padding: 1.45rem 1.65rem;
        border-bottom: 1px solid var(--shms-line);
        display: grid;
        grid-template-columns: 210px 1fr auto;
        gap: 1rem 1.5rem;
        align-items: center;
        transition: background-color 0.18s ease;
    }
    .shms-notice-row:last-child {
        border-bottom: none;
    }
    .shms-notice-row:hover {
        background-color: #FAF8F3;
    }

    /* =====================================================================
       SECTION 13: PREMIUM FAQ ACCORDION
    ===================================================================== */
    .shms-faq-stack {
        border: 1px solid var(--shms-line-strong);
        border-radius: var(--shms-radius-md);
        background-color: var(--shms-white);
        overflow: hidden;
    }
    .shms-faq-row + .shms-faq-row {
        border-top: 1px solid var(--shms-line);
    }
    .shms-faq-btn {
        width: 100%;
        text-align: left;
        background: transparent;
        border: none;
        padding: 1.35rem 1.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        cursor: pointer;
        transition: background-color 0.18s ease;
    }
    .shms-faq-btn:hover {
        background-color: rgba(250, 248, 243, 0.7);
    }
    .shms-faq-q {
        font-weight: 700;
        font-size: 1rem;
        color: var(--shms-navy);
    }
    .shms-faq-toggle {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        border: 1px solid var(--shms-line-strong);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        color: var(--shms-navy);
        transition: all 0.22s ease;
    }
    .shms-faq-btn[aria-expanded="true"] .shms-faq-toggle {
        background-color: var(--shms-copper);
        border-color: var(--shms-copper);
        color: var(--shms-white);
        transform: rotate(45deg);
    }
    .shms-faq-answer {
        padding: 0 1.5rem 1.4rem 3.85rem;
        color: var(--shms-muted);
        font-size: 0.94rem;
        line-height: 1.7;
    }

    /* =====================================================================
       SECTION 14: CONTACT & ADMISSION ENQUIRY SPLIT ARCHITECTURE
    ===================================================================== */
    .shms-contact-shell {
        border: 1px solid var(--shms-line);
        border-radius: 2px;
        overflow: hidden;
        background-color: var(--shms-white);
    }
    .shms-contact-concierge {
        background: linear-gradient(165deg, var(--shms-navy) 0%, var(--shms-deep) 100%);
        color: rgba(250, 248, 243, 0.84);
        padding: 2.5rem 2.25rem;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .shms-concierge-item {
        display: flex;
        gap: 0.95rem;
        padding: 0.95rem 0;
        border-bottom: 1px solid rgba(250, 248, 243, 0.11);
    }
    .shms-concierge-item:last-of-type {
        border-bottom: none;
    }
    .shms-concierge-icon {
        width: 40px;
        height: 40px;
        border-radius: var(--shms-radius-sm);
        background: rgba(185, 154, 104, 0.18);
        border: 1px solid rgba(185, 154, 104, 0.4);
        color: #B99A68;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .shms-form-pane {
        padding: 2.5rem 2.35rem;
        background-color: var(--shms-white);
    }
    .shms-form-pane .form-label {
        font-size: 0.82rem;
        font-weight: 700;
        color: var(--shms-navy);
        margin-bottom: 0.38rem;
    }
    .shms-form-pane .form-control,
    .shms-form-pane .form-select {
        background-color: var(--shms-ivory);
        border: 1px solid var(--shms-line-strong);
        border-radius: var(--shms-radius-sm);
        padding: 0.68rem 0.9rem;
        font-size: 0.92rem;
        color: var(--shms-text);
        transition: border-color 0.18s ease, background-color 0.18s ease, box-shadow 0.18s ease;
    }
    .shms-form-pane .form-control:focus,
    .shms-form-pane .form-select:focus {
        background-color: var(--shms-white);
        border-color: var(--shms-copper);
        box-shadow: 0 0 0 3px rgba(185, 154, 104, 0.18);
    }

    /* =====================================================================
       RESPONSIVE BREAKPOINTS
    ===================================================================== */
    @media (max-width: 991.98px) {
        .shms-sec {
            padding: 4.25rem 0;
        }
        .shms-hero-3d {
            min-height: auto;
            display: block;
        }
        .shms-hero-stage {
            position: relative;
            height: 410px;
        }
        .shms-hero-vignette {
            display: none;
        }
        .shms-hero-overlay {
            padding: 1.85rem 0 2.25rem;
        }
        .shms-hero-copy-card {
            max-width: 100%;
            padding-left: 1.25rem;
        }
        .shms-floor-drawer {
            max-width: 100%;
            margin-top: 1rem;
        }
        .shms-stats-matrix {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .shms-stat-box:nth-child(3) {
            border-left: none;
        }
        .shms-stat-box:nth-child(3),
        .shms-stat-box:nth-child(4) {
            border-top: 1px solid rgba(250, 248, 243, 0.14);
        }
        .shms-facility-stage,
        .shms-room-stage {
            height: 360px;
            border-right: none;
            border-bottom: 1px solid var(--shms-line);
        }
        .shms-amenity-ledger {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .shms-meal-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .shms-staff-grid {
            grid-template-columns: 1fr;
        }
        .shms-notice-row {
            grid-template-columns: 1fr;
            gap: 0.75rem;
        }
    }

    @media (max-width: 767.98px) {
        .shms-hero-stage {
            height: 340px;
        }
        .shms-hero-copy-card {
            padding: 0.15rem 0 0.15rem 1rem;
        }
        .shms-trust-trio {
            grid-template-columns: 1fr;
            gap: 0.75rem;
        }
        .shms-trust-item + .shms-trust-item {
            border-left: none;
            padding-left: 0;
            border-top: 1px solid rgba(233, 223, 204, 0.12);
            padding-top: 0.65rem;
        }
        .shms-dossier-grid {
            grid-template-columns: 1fr;
        }
        .shms-dossier-cell:nth-child(odd) {
            border-right: none;
        }
        .shms-amenity-ledger,
        .shms-meal-grid,
        .shms-rules-charter {
            grid-template-columns: 1fr;
        }
        .shms-faq-answer {
            padding-left: 1.5rem;
        }
        .shms-contact-concierge,
        .shms-form-pane {
            padding: 1.6rem 1.35rem;
        }
    }
</style>
@endPush

@section('content')

{{-- =====================================================================
     SECTION 2: INTERACTIVE 3D HERO & BUILDING FLOOR EXPLORER
===================================================================== --}}
<section
    id="home"
    class="shms-hero-3d"
    aria-labelledby="heroHeading"
    x-data="shmsHeroExplorer(@js($floors))">

    {{-- Real-Time Three.js Hostel Campus Viewport --}}
    <div
        id="shmsHero3DStage"
        class="shms-3d-viewport shms-hero-stage"
        tabindex="0"
        role="region"
        aria-label="Interactive 3D model of ABC Student Hostel. Use mouse drag or arrow keys to rotate, or select a floor below."
        data-floors='@json($floors)'>

        <div class="shms-3d-loader" aria-hidden="true">
            <div class="spinner-border spinner-border-sm" style="color: #B99A68;" role="status"></div>
            <span class="font-mono-tabular" style="font-size: 0.74rem; color: rgba(250, 248, 243, 0.78);">
                Loading 3D residence architecture...
            </span>
        </div>

        {{-- Non-WebGL Architectural Isometric SVG Fallback --}}
        <div class="shms-3d-fallback" aria-hidden="true">
            <svg width="520" height="320" viewBox="0 0 520 320" fill="none" xmlns="http://www.w3.org/2000/svg">
                <polygon points="260,290 60,210 260,130 460,210" fill="#292D32" stroke="#B99A68" stroke-width="1.5"/>
                <polygon points="95,205 95,85 215,40 215,160" fill="#FAF8F3" stroke="#17191C" stroke-width="1.5"/>
                <polygon points="215,160 215,40 250,55 250,175" fill="#E9DFCC" stroke="#17191C" stroke-width="1.5"/>
                <polygon points="305,175 305,55 425,100 425,220" fill="#FAF8F3" stroke="#17191C" stroke-width="1.5"/>
                <rect x="115" y="75" width="24" height="16" fill="#E9DFCC"/><rect x="155" y="62" width="24" height="16" fill="#292D32"/>
                <rect x="115" y="108" width="24" height="16" fill="#292D32"/><rect x="155" y="95" width="24" height="16" fill="#E9DFCC"/>
                <rect x="115" y="141" width="24" height="16" fill="#E9DFCC"/><rect x="155" y="128" width="24" height="16" fill="#E9DFCC"/>
                <rect x="335" y="92" width="24" height="16" fill="#E9DFCC"/><rect x="375" y="107" width="24" height="16" fill="#292D32"/>
                <rect x="335" y="125" width="24" height="16" fill="#292D32"/><rect x="375" y="140" width="24" height="16" fill="#E9DFCC"/>
            </svg>
        </div>

        <div class="shms-hotspot-layer" data-hotspot-layer></div>
    </div>

    <div class="shms-hero-vignette" aria-hidden="true"></div>

    {{-- Editorial Hero Copy & 3D Floor Explorer HUD --}}
    <div class="container shms-hero-overlay">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-4">
            {{-- Left Architectural Editorial Column (No Heavy Card Box) --}}
            <div class="shms-hero-copy-card">
                <div class="shms-kicker shms-kicker--light">ABC Student Hostel &middot; 3D Architectural Residence</div>
                <h1 id="heroHeading" class="shms-hero-h1">Welcome to Our Hostel</h1>
                <p class="shms-hero-sub">A Comfortable Place to Stay, Learn and Grow</p>
                <p class="shms-hero-lead">
                    Calm, purpose-built student accommodation pairing ventilated residential floors and four daily meals with structured on-site supervision.
                </p>

                <div class="d-flex flex-wrap align-items-center gap-3">
                    <a href="#contact" class="btn btn-shms-copper" style="padding: 0.82rem 1.6rem;">
                        <span>Apply for Admission</span>
                        <i class="bi bi-arrow-up-right"></i>
                    </a>
                    <a href="#facilities" class="btn btn-shms-ghost-light" style="padding: 0.82rem 1.4rem;">
                        <span>Explore Facilities</span>
                    </a>
                </div>

                {{-- 3 Subtle Editorial Highlights --}}
                <div class="shms-trust-trio" aria-label="Core Hostel Highlights">
                    <div class="shms-trust-item">
                        <span class="shms-trust-num">01</span>
                        <div class="shms-trust-title">Safe Stay</div>
                        <div class="shms-trust-caption">CCTV, gate hours &amp; warden</div>
                    </div>
                    <div class="shms-trust-item">
                        <span class="shms-trust-num">02</span>
                        <div class="shms-trust-title">Quality Food</div>
                        <div class="shms-trust-caption">Four daily dining windows</div>
                    </div>
                    <div class="shms-trust-item">
                        <span class="shms-trust-num">03</span>
                        <div class="shms-trust-title">Wi-Fi Facility</div>
                        <div class="shms-trust-caption">Study-grade floor coverage</div>
                    </div>
                </div>
            </div>

            {{-- Right Floor Inspector Panel (Active when a floor is selected) --}}
            <aside class="shms-floor-drawer" x-show="selectedLevel !== null" x-transition x-cloak aria-live="polite">
                <template x-if="selectedFloor">
                    <div>
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <span class="font-mono-tabular" style="font-size: 0.72rem; color: #B99A68;" x-text="'Level ' + selectedFloor.code + ' · ' + selectedFloor.rooms + ' rooms (illustrative)'"></span>
                                <h2 class="font-editorial text-white h5 mb-0 mt-1" x-text="selectedFloor.name + ' — ' + selectedFloor.title"></h2>
                            </div>
                            <button type="button" class="btn-close btn-close-white btn-sm" aria-label="Return to full building view" @click="chooseFloor(null)"></button>
                        </div>

                        <p class="small mb-3" style="color: rgba(250, 248, 243, 0.78);" x-text="selectedFloor.summary"></p>

                        <div class="mb-2">
                            <div class="font-mono-tabular mb-1" style="font-size: 0.7rem; color: rgba(233, 223, 204, 0.68);">Room categories</div>
                            <div class="d-flex flex-wrap gap-1">
                                <template x-for="cat in selectedFloor.categories" :key="cat">
                                    <span class="font-mono-tabular px-2 py-1" style="font-size: 0.72rem; background: rgba(185, 154, 104, 0.18); border: 1px solid rgba(185, 154, 104, 0.45); color: #E9DFCC;" x-text="cat"></span>
                                </template>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="font-mono-tabular mb-1" style="font-size: 0.7rem; color: rgba(233, 223, 204, 0.68);">Key spaces &amp; utilities</div>
                            <div class="d-flex flex-wrap gap-1">
                                <template x-for="am in selectedFloor.amenities" :key="am">
                                    <span class="px-2 py-1" style="font-size: 0.74rem; background: rgba(250, 248, 243, 0.08); color: rgba(250, 248, 243, 0.88);" x-text="am"></span>
                                </template>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 pt-2" style="border-top: 1px solid rgba(250, 248, 243, 0.14);">
                            <button type="button" class="btn btn-shms-copper btn-sm" @click="exploreFeaturedRoom(selectedFloor.featured_room)">
                                <span x-text="'Explore ' + selectedFloor.featured_room + ' in 3D'"></span>
                            </button>
                            <button type="button" class="btn btn-shms-ghost-light btn-sm" @click="chooseFloor(null)">
                                Full Building
                            </button>
                        </div>
                    </div>
                </template>
            </aside>
        </div>

        {{-- Bottom Interactive 3D Floor, Elevation & Lighting Control Bar --}}
        <div class="shms-hero-hud">
            <div class="d-flex flex-wrap align-items-center gap-1.5 gap-2">
                <span class="font-mono-tabular me-1" style="font-size: 0.72rem; color: #B99A68;">
                    Floors
                </span>
                <button
                    type="button"
                    class="shms-floor-pill"
                    :class="{ 'is-active': selectedLevel === null && activeView === 'hero' }"
                    @click="chooseFloor(null)">
                    All Floors
                </button>
                @foreach($floors as $floor)
                    <button
                        type="button"
                        class="shms-floor-pill"
                        :class="{ 'is-active': selectedLevel === {{ $floor['level'] }} }"
                        @click="chooseFloor({{ $floor['level'] }})">
                        <span class="font-mono-tabular me-1">{{ $floor['code'] }}</span>{{ $floor['name'] }}
                    </button>
                @endforeach
            </div>

            <div class="d-flex flex-wrap align-items-center gap-1.5 gap-2">
                <span class="font-mono-tabular me-1 d-none d-xl-inline" style="font-size: 0.72rem; color: rgba(233, 223, 204, 0.72);">
                    Elevations
                </span>
                <button type="button" class="shms-floor-pill" :class="{ 'is-active': selectedLevel === null && activeView === 'front' }" @click="setView('front')">Front</button>
                <button type="button" class="shms-floor-pill" :class="{ 'is-active': selectedLevel === null && activeView === 'rear' }" @click="setView('rear')">Rear</button>
                <button type="button" class="shms-floor-pill" :class="{ 'is-active': selectedLevel === null && activeView === 'west' }" @click="setView('west')">Left</button>
                <button type="button" class="shms-floor-pill" :class="{ 'is-active': selectedLevel === null && activeView === 'east' }" @click="setView('east')">Right</button>
                <button type="button" class="shms-floor-pill" aria-label="Zoom in" title="Zoom in" @click="zoom('in')"><i class="bi bi-plus-lg"></i></button>
                <button type="button" class="shms-floor-pill" aria-label="Zoom out" title="Zoom out" @click="zoom('out')"><i class="bi bi-dash-lg"></i></button>
                <button type="button" class="shms-floor-pill" aria-label="Reset 3D camera" title="Reset camera" @click="resetCamera()">
                    <span>Reset</span>
                </button>
                <button type="button" class="shms-floor-pill" @click="toggleLighting()">
                    <i class="bi" :class="lighting === 'evening' ? 'bi-sun' : 'bi-moon-stars'"></i>
                    <span class="ms-1" x-text="lighting === 'evening' ? 'Daylight' : 'Evening'"></span>
                </button>
            </div>
        </div>
    </div>
</section>

{{-- =====================================================================
     SECTION 3: HOSTEL OVERVIEW
===================================================================== --}}
<section id="overview" class="shms-sec shms-sec--ivory" aria-labelledby="overviewHeading">
    <div class="container">
        <div class="row g-4 g-lg-5 align-items-start">
            <div class="col-lg-5" data-shms-reveal>
                <div class="shms-kicker">01 &middot; Residence Identity</div>
                <h2 id="overviewHeading" class="shms-heading-lg mb-3">Hostel Overview</h2>
                <p class="shms-lead mb-0">
                    <strong>{{ $hostelProfile['name'] }}</strong> is an individual, purpose-managed student residence crafted around calm academic study, hygienic daily dining, and dependable security.
                </p>

                <blockquote class="shms-manifesto-quote">
                    &ldquo;Architecture that respects a student&rsquo;s daily rhythm—structured hours, naturally ventilated rooms, and transparent digital administration.&rdquo;
                </blockquote>

                <ul class="shms-overview-pillars">
                    <li>
                        <i class="bi bi-building-check"></i>
                        <span><strong>Single-Hostel Focus:</strong> Dedicated administration and on-site warden supervision across Blocks A &amp; B.</span>
                    </li>
                    <li>
                        <i class="bi bi-grid-3x3-gap"></i>
                        <span><strong>Verified Bed Allocation:</strong> Structured room and bed tracking that prevents overlapping assignments.</span>
                    </li>
                    <li>
                        <i class="bi bi-journal-check"></i>
                        <span><strong>Transparent Operations:</strong> Published weekly menus, clear fee heads, and documented resident policies.</span>
                    </li>
                </ul>
            </div>

            <div class="col-lg-7" data-shms-reveal>
                <div class="shms-dossier" role="region" aria-label="Hostel Profile Specification">
                    <div class="shms-dossier-header">
                        <div>
                            <div class="font-mono-tabular text-uppercase" style="font-size: 0.68rem; letter-spacing: 0.12em; color: #B99A68;">
                                Architectural &amp; Operational Profile
                            </div>
                            <div class="font-editorial fs-5 text-white">{{ $hostelProfile['name'] }}</div>
                        </div>
                        <span class="badge font-mono-tabular" style="background: rgba(185, 154, 104,0.24); border: 1px solid rgba(185, 154, 104,0.55); color: #E9DFCC;">
                            Sample Profile
                        </span>
                    </div>

                    <div class="shms-dossier-grid">
                        @foreach($overviewRows as $row)
                            <div class="shms-dossier-cell">
                                <div class="shms-dossier-label">{{ $row['particular'] }}</div>
                                <div class="shms-dossier-val">{{ $row['details'] }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mt-3">
                    <div class="shms-disclosure">
                        <i class="bi bi-info-circle"></i>
                        <span>Sample hostel profile details are displayed for demonstration. Live registration parameters will load from MySQL once the Hostel Profile module is connected.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- =====================================================================
     SECTION 4: HOSTEL STATISTICS
===================================================================== --}}
<section id="statistics" class="shms-stats-sec" aria-labelledby="statsHeading">
    <div class="container position-relative" style="z-index: 2;">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
            <div>
                <div class="shms-kicker shms-kicker--light">02 &middot; Scale &amp; Capacity</div>
                <h2 id="statsHeading" class="shms-heading-lg text-white mb-0">Hostel Statistics</h2>
            </div>
            <span class="font-mono-tabular text-uppercase px-3 py-2 rounded-1" style="font-size: 0.72rem; letter-spacing: 0.1em; background: rgba(250, 248, 243,0.07); border: 1px solid rgba(250, 248, 243,0.18); color: #B99A68;">
                Demo Figures &middot; Pending Live MySQL Integration
            </span>
        </div>

        <div class="shms-stats-matrix" id="shmsStatsGrid">
            @foreach($statistics as $stat)
                <div class="shms-stat-box">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <i class="bi {{ $stat['icon'] }} fs-5" style="color: #B99A68;" aria-hidden="true"></i>
                        <span class="font-mono-tabular" style="font-size: 0.68rem; color: rgba(250, 248, 243,0.45);">SHMS // 0{{ $loop->iteration }}</span>
                    </div>
                    <div class="shms-stat-num" data-count-target="{{ $stat['value'] }}">{{ $stat['value'] }}</div>
                    <div class="shms-stat-title">{{ $stat['label'] }}</div>
                    <div class="shms-stat-sub">{{ $stat['note'] }}</div>
                </div>
            @endforeach
        </div>

        <p class="mt-3 mb-0 small" style="color: rgba(250, 248, 243, 0.66);">
            <i class="bi bi-database me-1" style="color: #B99A68;"></i>
            Sample figures shown for architectural preview; actual building, room, bed, and active resident counts will be queried dynamically from MySQL.
        </p>
    </div>
</section>

{{-- =====================================================================
     SECTION 5: HOSTEL FACILITIES & 3D ARCHITECTURAL ENVIRONMENTS
===================================================================== --}}
<section
    id="facilities"
    class="shms-sec shms-sec--ivory"
    aria-labelledby="facilitiesHeading"
    x-data="shmsFacilitiesExplorer(@js($facilityZones))">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4" data-shms-reveal>
            <div>
                <div class="shms-kicker">03 &middot; Campus Infrastructure</div>
                <h2 id="facilitiesHeading" class="shms-heading-lg mb-2">Hostel Facilities</h2>
                <p class="shms-lead mb-0">
                    Explore four dedicated full-scale 3D environments—switch between Orbit view and Guided Walkthrough—followed by our nine-point residential specification.
                </p>
            </div>
            <div class="shms-mode-switch" role="group" aria-label="Facilities 3D navigation mode">
                <button type="button" class="shms-mode-btn" :class="{ 'is-active': viewMode === 'orbit' }" @click="setMode('orbit')">
                    Orbit View
                </button>
                <button type="button" class="shms-mode-btn" :class="{ 'is-active': viewMode === 'walkthrough' }" @click="setMode('walkthrough')">
                    Guided Walkthrough
                </button>
            </div>
        </div>

        {{-- Interactive 3D Facilities Environment Studio (1 Full-Scale Environment at a Time) --}}
        <div class="shms-studio-shell mb-5" data-shms-reveal>
            <div class="row g-0">
                <div class="col-lg-8">
                    <div
                        id="shmsFacilities3DStage"
                        class="shms-3d-viewport shms-facility-stage"
                        tabindex="0"
                        role="region"
                        aria-label="Interactive 3D hostel facility environment. Drag to orbit or use Guided Walkthrough."
                        data-zones='@json($facilityZones)'>
                        <div class="shms-3d-loader" aria-hidden="true">
                            <div class="spinner-border spinner-border-sm" style="color: var(--shms-copper);" role="status"></div>
                            <span class="font-mono-tabular" style="font-size: 0.72rem; color: var(--shms-navy);">
                                Loading 3D Facility Environment...
                            </span>
                        </div>
                        <div class="shms-3d-fallback" aria-hidden="true">
                            <svg width="360" height="220" viewBox="0 0 360 220" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <rect x="20" y="20" width="320" height="180" fill="#FAF8F3" stroke="#17191C" stroke-width="1.5"/>
                                <rect x="36" y="36" width="288" height="148" fill="#E9DFCC" stroke="#B99A68"/>
                            </svg>
                        </div>
                        <div class="shms-hotspot-layer" data-facility-hotspots></div>

                        {{-- Guided Walkthrough Waypoint Bar --}}
                        <div class="shms-walk-hud" x-show="viewMode === 'walkthrough'" x-transition x-cloak>
                            <div class="d-flex align-items-center gap-2">
                                <span class="font-mono-tabular" style="font-size: 0.7rem; color: #B99A68;" x-text="(waypointIndex + 1) + '/' + Math.max(waypoints.length, 1)"></span>
                                <span class="small fw-medium text-white" x-text="currentWaypoint.title"></span>
                            </div>
                            <div class="d-flex align-items-center gap-1.5">
                                <button type="button" class="shms-floor-pill" aria-label="Previous viewpoint" @click="stepWaypoint('prev')">Prev</button>
                                <button type="button" class="shms-floor-pill" aria-label="Next viewpoint" @click="stepWaypoint('next')">Next</button>
                                <button type="button" class="shms-floor-pill" :class="{ 'is-active': autoTour }" @click="toggleAutoTour()" x-text="autoTour ? 'Pause Tour' : 'Auto Tour'"></button>
                                <button type="button" class="shms-floor-pill" @click="resetCamera()">Reset</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 p-4 d-flex flex-column justify-content-between" style="background: var(--shms-white);">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="font-mono-tabular" style="font-size: 0.72rem; color: var(--shms-copper);">
                                Select 3D Environment
                            </span>
                            <button type="button" class="btn btn-shms-outline btn-sm py-1 px-2" @click="resetCamera()">
                                Reset View
                            </button>
                        </div>

                        <div class="d-grid gap-2 mb-4">
                            @foreach($facilityZones as $zone)
                                <button
                                    type="button"
                                    class="shms-zone-btn"
                                    :class="{ 'is-active': activeKey === '{{ $zone['key'] }}' }"
                                    @click="selectZone('{{ $zone['key'] }}')">
                                    <span class="d-flex align-items-center gap-2 text-truncate">
                                        <i class="bi {{ $zone['icon'] ?? 'bi-building' }}"></i>
                                        <span class="text-truncate">{{ $zone['title'] }}</span>
                                    </span>
                                    <span class="font-mono-tabular" style="font-size: 0.7rem; opacity: 0.72;">{{ $zone['code'] ?? '0'.$loop->iteration }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="pt-3" style="border-top: 1px solid var(--shms-line);" aria-live="polite">
                        <div class="font-mono-tabular mb-1" style="font-size: 0.7rem; color: var(--shms-copper);" x-text="currentZone.floor_location || currentZone.timing"></div>
                        <h3 class="font-editorial h4 mb-2" x-text="currentZone.title"></h3>
                        <p class="small mb-3" style="color: var(--shms-muted);" x-text="currentZone.description"></p>
                        <ul class="list-unstyled mb-0 small d-grid gap-1" style="color: var(--shms-graphite);">
                            <template x-for="feat in currentZone.features" :key="feat">
                                <li class="d-flex align-items-center gap-2">
                                    <i class="bi bi-check2" style="color: var(--shms-copper);"></i>
                                    <span x-text="feat"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        {{-- Complete 9 SRS Hostel Facilities Architectural Grid --}}
        <div class="shms-amenity-ledger" data-shms-reveal>
            @foreach($facilities as $facility)
                <article class="shms-amenity-cell">
                    <div class="shms-amenity-top">
                        <span class="shms-amenity-icon" aria-hidden="true">
                            <i class="bi {{ $facility['icon'] }}"></i>
                        </span>
                        <span class="font-mono-tabular" style="font-size: 0.72rem; color: var(--shms-muted);">
                            0{{ $loop->iteration }}
                        </span>
                    </div>
                    <h3 class="h6 fw-bold mb-2" style="color: var(--shms-navy); font-size: 1.04rem;">{{ $facility['title'] }}</h3>
                    <p class="small mb-0" style="color: var(--shms-muted);">{{ $facility['description'] }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- =====================================================================
     SECTION 6: ACCOMMODATION & INTERACTIVE 3D ROOM EXPLORER
===================================================================== --}}
<section
    id="rooms"
    class="shms-sec shms-sec--white"
    aria-labelledby="roomsHeading"
    x-data="shmsRoomStudio(@js($rooms))">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4" data-shms-reveal>
            <div>
                <div class="shms-kicker">04 &middot; Residential Suites &amp; Shared Rooms</div>
                <h2 id="roomsHeading" class="shms-heading-lg mb-2">Accommodation and Room Details</h2>
                <p class="shms-lead mb-0">
                    Inspect four distinct furnished 3D room models—orbit the interior or step inside with Guided Walkthrough—and compare illustrative monthly tariffs.
                </p>
            </div>
            <div class="shms-mode-switch" role="group" aria-label="Room 3D navigation mode">
                <button type="button" class="shms-mode-btn" :class="{ 'is-active': viewMode === 'orbit' }" @click="setMode('orbit')">
                    Orbit View
                </button>
                <button type="button" class="shms-mode-btn" :class="{ 'is-active': viewMode === 'walkthrough' }" @click="setMode('walkthrough')">
                    Guided Walkthrough
                </button>
            </div>
        </div>

        {{-- Room Category Selector Tabs --}}
        <div class="d-flex flex-wrap gap-2 mb-4" role="tablist" aria-label="3D Room Categories">
            @foreach($rooms as $room)
                <button
                    type="button"
                    class="shms-room-tab"
                    :class="{ 'is-active': activeKey === '{{ $room['key'] }}' }"
                    @click="selectRoomKey('{{ $room['key'] }}')">
                    <span>{{ $room['type'] }}</span>
                    <span class="shms-room-tab-price">{{ $room['monthly_fee'] }}</span>
                </button>
            @endforeach
        </div>

        {{-- Interactive 3D Room Interior Studio --}}
        <div class="shms-studio-shell mb-5" data-shms-reveal>
            <div class="row g-0 align-items-stretch">
                <div class="col-lg-8">
                    <div
                        id="shmsRoom3DStage"
                        class="shms-3d-viewport shms-room-stage"
                        tabindex="0"
                        role="region"
                        aria-label="Interactive 3D room interior explorer. Drag to orbit or use Guided Walkthrough.">
                        <div class="shms-3d-loader" aria-hidden="true">
                            <div class="spinner-border spinner-border-sm" style="color: var(--shms-copper);" role="status"></div>
                            <span class="font-mono-tabular" style="font-size: 0.72rem; color: var(--shms-navy);">
                                Loading 3D Room Model...
                            </span>
                        </div>
                        <div class="shms-3d-fallback" aria-hidden="true">
                            <svg width="320" height="200" viewBox="0 0 320 200" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <polygon points="160,180 40,120 160,60 280,120" fill="#FAF8F3" stroke="#17191C" stroke-width="1.5"/>
                                <polygon points="40,120 40,45 160,10 160,60" fill="#E9DFCC" stroke="#17191C" stroke-width="1.5"/>
                                <rect x="85" y="95" width="60" height="30" fill="#B99A68" fill-opacity="0.7"/>
                            </svg>
                        </div>
                        <div class="shms-hotspot-layer" data-room-hotspots></div>

                        {{-- Guided Walkthrough Waypoint Bar --}}
                        <div class="shms-walk-hud" x-show="viewMode === 'walkthrough'" x-transition x-cloak>
                            <div class="d-flex align-items-center gap-2">
                                <span class="font-mono-tabular" style="font-size: 0.7rem; color: #B99A68;" x-text="(waypointIndex + 1) + '/' + Math.max(waypoints.length, 1)"></span>
                                <span class="small fw-medium text-white" x-text="currentWaypoint.title"></span>
                            </div>
                            <div class="d-flex align-items-center gap-1.5">
                                <button type="button" class="shms-floor-pill" aria-label="Previous viewpoint" @click="stepWaypoint('prev')">Prev</button>
                                <button type="button" class="shms-floor-pill" aria-label="Next viewpoint" @click="stepWaypoint('next')">Next</button>
                                <button type="button" class="shms-floor-pill" :class="{ 'is-active': autoTour }" @click="toggleAutoTour()" x-text="autoTour ? 'Pause Tour' : 'Auto Tour'"></button>
                                <button type="button" class="shms-floor-pill" @click="resetCamera()">Reset</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 p-4 d-flex flex-column justify-content-between" style="background: var(--shms-ivory);">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="font-mono-tabular" style="font-size: 0.72rem; color: var(--shms-copper);" x-text="currentRoom.tag"></span>
                            <span class="font-mono-tabular" style="font-size: 0.72rem; color: var(--shms-muted);" x-text="currentRoom.floors"></span>
                        </div>

                        <h3 class="font-editorial h3 mb-2" x-text="currentRoom.type"></h3>
                        <div class="pb-3 mb-3 d-flex align-items-baseline justify-content-between" style="border-bottom: 1px solid var(--shms-line);">
                            <div>
                                <span class="font-editorial" style="font-size: 2rem; color: var(--shms-obsidian); line-height: 1;" x-text="currentRoom.monthly_fee"></span>
                                <span class="small ms-1" style="color: var(--shms-muted);">/ month (illustrative)</span>
                            </div>
                            <span class="font-mono-tabular small" style="color: var(--shms-obsidian);" x-text="currentRoom.capacity + (currentRoom.capacity === 1 ? ' Resident' : ' Residents')"></span>
                        </div>

                        <p class="small mb-3" style="color: var(--shms-muted); line-height: 1.65;" x-text="currentRoom.description"></p>

                        <div class="mb-3">
                            <div class="font-mono-tabular mb-2" style="font-size: 0.7rem; color: var(--shms-graphite);">
                                Inclusions &middot; <span x-text="currentRoom.area"></span>
                            </div>
                            <ul class="list-unstyled mb-0 small d-grid gap-1.5">
                                <template x-for="inc in currentRoom.inclusions" :key="inc">
                                    <li class="d-flex align-items-center gap-2">
                                        <i class="bi bi-check2" style="color: var(--shms-copper);"></i>
                                        <span x-text="inc"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>

                    <div class="d-grid gap-2 pt-3" style="border-top: 1px solid var(--shms-line);">
                        <button
                            type="button"
                            class="btn btn-shms-copper"
                            @click="enquireCurrentRoom()">
                            <span>Enquire for <span x-text="currentRoom.type"></span></span>
                            <i class="bi bi-arrow-down-right"></i>
                        </button>
                        <div class="text-center font-mono-tabular" style="font-size: 0.69rem; color: var(--shms-muted);">
                            Drag to orbit &middot; Tap pins &middot; Switch to Walkthrough above
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Complete Side-by-Side Accommodation Comparison Matrix --}}
        <div class="shms-matrix-wrap" data-shms-reveal>
            <div class="table-responsive">
                <table class="shms-matrix" aria-label="Accommodation and Room Comparison">
                    <thead>
                        <tr>
                            <th scope="col">Room Type</th>
                            <th scope="col">Capacity</th>
                            <th scope="col">Monthly Fee (Illustrative)</th>
                            <th scope="col">Key Furnishings</th>
                            <th scope="col" class="text-end">Availability</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rooms as $room)
                            <tr>
                                <th scope="row">
                                    <div class="fw-bold" style="color: var(--shms-navy);">{{ $room['type'] }}</div>
                                    <span class="font-mono-tabular" style="font-size: 0.7rem; color: var(--shms-copper);">{{ $room['tag'] }}</span>
                                </th>
                                <td class="font-mono-tabular fw-semibold">
                                    {{ $room['capacity'] }} {{ $room['capacity'] === 1 ? 'Bed' : 'Beds' }}
                                </td>
                                <td>
                                    <span class="font-mono-tabular fw-bold fs-6" style="color: var(--shms-navy);">{{ $room['monthly_fee'] }}</span>
                                    <span class="small" style="color: var(--shms-muted);"> / month</span>
                                </td>
                                <td class="small" style="color: var(--shms-muted);">{{ $room['highlights'] }}</td>
                                <td class="text-end">
                                    <button
                                        type="button"
                                        class="btn btn-shms-outline btn-sm"
                                        data-select-room="{{ $room['type'] }}">
                                        <span>Check availability</span>
                                        <i class="bi bi-arrow-down-right"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">
            <div class="shms-disclosure">
                <i class="bi bi-exclamation-circle"></i>
                <span><strong>Illustrative prices only:</strong> Sample tariffs and floor layouts are displayed for reference. Actual room fees and real-time vacant-bed availability come directly from hostel administration records.</span>
            </div>
        </div>
    </div>
</section>

{{-- =====================================================================
     SECTION 7: WEEKLY FOOD MENU
===================================================================== --}}
<section
    id="food-menu"
    class="shms-sec shms-sec--sand"
    aria-labelledby="foodMenuHeading"
    x-data="shmsFoodMenu(@js($weeklyMenu))">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4" data-shms-reveal>
            <div>
                <div class="shms-kicker">05 &middot; In-House Dining Hall</div>
                <h2 id="foodMenuHeading" class="shms-heading-lg mb-2">Weekly Food Menu</h2>
                <p class="shms-lead mb-0">
                    Four balanced, freshly cooked meals served daily according to a published weekly schedule.
                    <span class="fw-bold" style="color: var(--shms-navy);" x-show="todayName" x-cloak>
                        Today&rsquo;s Schedule: <span style="color: var(--shms-copper);" x-text="todayName"></span>
                    </span>
                </p>
            </div>
            <div>
                <button
                    type="button"
                    class="btn btn-shms-navy btn-sm"
                    data-bs-toggle="modal"
                    data-bs-target="#completeFoodMenuModal">
                    <i class="bi bi-journal-text"></i>
                    <span>View Complete Food Menu</span>
                </button>
            </div>
        </div>

        {{-- Interactive Day Selector + 4-Course Spotlight --}}
        <div class="mb-4" data-shms-reveal>
            <div class="shms-day-rail mb-3" role="tablist" aria-label="Select day of the week">
                <template x-for="(item, idx) in menu" :key="item.day">
                    <button
                        type="button"
                        class="shms-day-tab"
                        :class="{ 'is-active': selectedIndex === idx }"
                        @click="selectedIndex = idx">
                        <span x-text="item.day"></span>
                        <span class="ms-1" style="color: #B99A68;" x-show="item.day === todayName" x-cloak>&bull;</span>
                    </button>
                </template>
            </div>

            <div class="shms-meal-grid" x-show="menu[selectedIndex]">
                <div class="shms-meal-card">
                    <div class="font-mono-tabular text-uppercase mb-1" style="font-size: 0.7rem; color: var(--shms-copper);">07:30 AM &middot; Morning</div>
                    <div class="small fw-semibold mb-1" style="color: var(--shms-muted);">Breakfast</div>
                    <div class="font-editorial fs-5 fw-bold" style="color: var(--shms-navy);" x-text="menu[selectedIndex].breakfast"></div>
                </div>
                <div class="shms-meal-card">
                    <div class="font-mono-tabular text-uppercase mb-1" style="font-size: 0.7rem; color: var(--shms-copper);">12:30 PM &middot; Afternoon</div>
                    <div class="small fw-semibold mb-1" style="color: var(--shms-muted);">Lunch</div>
                    <div class="font-editorial fs-5 fw-bold" style="color: var(--shms-navy);" x-text="menu[selectedIndex].lunch"></div>
                </div>
                <div class="shms-meal-card">
                    <div class="font-mono-tabular text-uppercase mb-1" style="font-size: 0.7rem; color: var(--shms-copper);">05:00 PM &middot; Evening</div>
                    <div class="small fw-semibold mb-1" style="color: var(--shms-muted);">Snacks</div>
                    <div class="font-editorial fs-5 fw-bold" style="color: var(--shms-navy);" x-text="menu[selectedIndex].snacks"></div>
                </div>
                <div class="shms-meal-card">
                    <div class="font-mono-tabular text-uppercase mb-1" style="font-size: 0.7rem; color: var(--shms-copper);">08:00 PM &middot; Night</div>
                    <div class="small fw-semibold mb-1" style="color: var(--shms-muted);">Dinner</div>
                    <div class="font-editorial fs-5 fw-bold" style="color: var(--shms-navy);" x-text="menu[selectedIndex].dinner"></div>
                </div>
            </div>
        </div>

        {{-- Full 7-Day Reference Matrix (Desktop & Tablet) --}}
        <div class="shms-matrix-wrap d-none d-md-block" data-shms-reveal>
            <div class="table-responsive">
                <table class="shms-matrix" aria-label="Weekly Hostel Food Menu">
                    <thead>
                        <tr>
                            <th scope="col" style="width: 18%;">Day</th>
                            <th scope="col">Breakfast (7:30 AM)</th>
                            <th scope="col">Lunch (12:30 PM)</th>
                            <th scope="col">Snacks (5:00 PM)</th>
                            <th scope="col">Dinner (8:00 PM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($weeklyMenu as $item)
                            <tr :class="{ 'shms-menu-today-row': todayName === '{{ $item['day'] }}' }">
                                <th scope="row" class="fw-bold" style="color: var(--shms-navy);">
                                    {{ $item['day'] }}
                                    <span class="shms-today-badge" x-show="todayName === '{{ $item['day'] }}'" x-cloak>Today</span>
                                </th>
                                <td>{{ $item['breakfast'] }}</td>
                                <td>{{ $item['lunch'] }}</td>
                                <td>{{ $item['snacks'] }}</td>
                                <td>{{ $item['dinner'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">
            <div class="shms-disclosure" style="background: rgba(250, 248, 243,0.65);">
                <i class="bi bi-info-circle"></i>
                <span>Sample weekly menu shown for demonstration. Live daily and weekly menus are published by the Hostel Admin or Warden from the Food Menu database module.</span>
            </div>
        </div>
    </div>
</section>

{{-- =====================================================================
     SECTION 8: HOSTEL TIMINGS
===================================================================== --}}
<section
    id="timings"
    class="shms-sec shms-sec--white"
    aria-labelledby="timingsHeading"
    x-data="shmsTimingsStatus()">
    <div class="container">
        <div class="row g-4 g-lg-5 align-items-stretch">
            <div class="col-lg-5" data-shms-reveal>
                <div class="shms-clock-card">
                    <div>
                        <div class="shms-kicker shms-kicker--light">06 &middot; Daily Discipline</div>
                        <h2 id="timingsHeading" class="shms-heading-lg text-white mb-3">Hostel Timings</h2>
                        <p class="small mb-4" style="color: rgba(250, 248, 243,0.75); line-height: 1.7;">
                            Consistent gate and dining schedules foster a calm study atmosphere while ensuring every student&rsquo;s safety and attendance accountability.
                        </p>
                    </div>

                    <div class="p-3.5 p-3 rounded-3" style="background: rgba(250, 248, 243,0.06); border: 1px solid rgba(250, 248, 243,0.16);">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="font-mono-tabular text-uppercase" style="font-size: 0.68rem; letter-spacing: 0.1em; color: rgba(250, 248, 243,0.65);">
                                Live Gate Status
                            </span>
                            <span
                                class="badge font-mono-tabular"
                                :style="gateOpen ? 'background:#B99A68;color:#FAF8F3;' : 'background:#B99A68;color:#FAF8F3;'"
                                x-text="gateOpen ? 'GATE OPEN' : 'CURFEW HOURS'">
                            </span>
                        </div>
                        <div class="font-editorial fs-5 text-white mb-1" x-text="nextEventText">Checking schedule...</div>
                        <div class="font-mono-tabular small" style="color: #B99A68;" x-text="'Local Time · ' + currentTimeText"></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7" data-shms-reveal>
                <div class="shms-timeline" aria-label="Daily Hostel Schedule">
                    @foreach($timings as $timing)
                        <div class="shms-timeline-node">
                            <div class="d-flex align-items-center gap-3">
                                <span class="rounded-2 d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; background: var(--shms-white); border: 1px solid var(--shms-line); color: var(--shms-copper);">
                                    <i class="bi {{ $timing['icon'] }}"></i>
                                </span>
                                <div>
                                    <div class="fw-bold" style="color: var(--shms-navy);">{{ $timing['activity'] }}</div>
                                    <div class="font-mono-tabular" style="font-size: 0.72rem; color: var(--shms-muted);">{{ $timing['category'] }}</div>
                                </div>
                            </div>
                            <span class="shms-time-pill">{{ $timing['time'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

{{-- =====================================================================
     SECTION 9: HOSTEL RULES AND REGULATIONS
===================================================================== --}}
<section id="rules" class="shms-sec shms-sec--ivory" aria-labelledby="rulesHeading">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4" data-shms-reveal>
            <div>
                <div class="shms-kicker">07 &middot; Code of Residence</div>
                <h2 id="rulesHeading" class="shms-heading-lg mb-2">Hostel Rules and Regulations</h2>
                <p class="shms-lead mb-0">
                    Eight foundational resident principles upholding quiet study hours, safety, punctuality, and care for shared facilities.
                </p>
            </div>
            <div>
                <button
                    type="button"
                    class="btn btn-shms-outline btn-sm"
                    data-bs-toggle="modal"
                    data-bs-target="#allHostelRulesModal">
                    <i class="bi bi-file-earmark-text"></i>
                    <span>View All Hostel Rules</span>
                </button>
            </div>
        </div>

        <div class="shms-rules-charter" data-shms-reveal>
            @foreach($rules as $rule)
                <article class="shms-rule-card" x-data="{ expanded: true }">
                    <div class="d-flex align-items-start gap-3">
                        <span class="shms-rule-index">{{ $rule['number'] }}</span>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <h3 class="h6 fw-bold mb-1" style="color: var(--shms-navy);">{{ $rule['title'] }}</h3>
                                <button
                                    type="button"
                                    class="btn btn-sm p-0 border-0 text-muted"
                                    :aria-expanded="expanded"
                                    aria-label="Toggle rule detail"
                                    @click="expanded = !expanded">
                                    <i class="bi" :class="expanded ? 'bi-dash' : 'bi-plus'"></i>
                                </button>
                            </div>
                            <p class="small mb-0 mt-1" style="color: var(--shms-muted);" x-show="expanded" x-transition>{{ $rule['detail'] }}</p>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- =====================================================================
     SECTION 10: ADMISSION AND FEE INFORMATION
===================================================================== --}}
<section id="admission-fees" class="shms-sec shms-sec--white" aria-labelledby="admissionFeesHeading">
    <div class="container">
        <div class="mb-5" data-shms-reveal>
            <div class="shms-kicker">08 &middot; Onboarding &amp; Tariff Structure</div>
            <h2 id="admissionFeesHeading" class="shms-heading-lg mb-2">Admission and Fee Information</h2>
            <p class="shms-lead mb-0">
                A structured six-step admission journey paired with transparent, itemised fee heads and official payment receipts.
            </p>
        </div>

        <div class="row g-4 g-lg-5 align-items-start">
            {{-- 6-Step Admission Procedure --}}
            <div class="col-lg-6" data-shms-reveal>
                <h3 class="font-editorial h4 mb-4">Admission Procedure</h3>
                <ol class="shms-journey">
                    @foreach($admissionSteps as $step)
                        <li class="shms-journey-item">
                            <span class="shms-journey-badge">{{ $step['step'] }}</span>
                            <div>
                                <div class="fw-bold mb-1" style="color: var(--shms-navy); font-size: 0.98rem;">{{ $step['title'] }}</div>
                                <p class="small mb-0" style="color: var(--shms-muted);">{{ $step['description'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>

            {{-- 5 Fee Components Ledger --}}
            <div class="col-lg-6" data-shms-reveal>
                <div class="shms-fee-ledger">
                    <div class="p-4 d-flex justify-content-between align-items-center" style="background: var(--shms-ivory); border-bottom: 1px solid var(--shms-line);">
                        <div>
                            <h3 class="font-editorial h4 mb-0">Fee Components</h3>
                            <div class="small" style="color: var(--shms-muted);">Standardised heads configured per admission</div>
                        </div>
                        <i class="bi bi-receipt-cutoff fs-3" style="color: var(--shms-copper);" aria-hidden="true"></i>
                    </div>

                    <div>
                        @foreach($feeComponents as $component)
                            <div class="shms-fee-item">
                                <div>
                                    <div class="fw-bold" style="color: var(--shms-navy);">{{ $component['name'] }}</div>
                                    <div class="small mt-1" style="color: var(--shms-muted);">{{ $component['note'] }}</div>
                                </div>
                                <span class="font-mono-tabular px-2 py-1 rounded-1" style="font-size: 0.7rem; font-weight: 600; background: var(--shms-copper-soft); color: var(--shms-copper); white-space: nowrap;">
                                    {{ $component['frequency'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <div class="p-4" style="background: var(--shms-ivory);">
                        <div class="font-mono-tabular text-uppercase mb-2" style="font-size: 0.69rem; letter-spacing: 0.1em; color: var(--shms-muted);">
                            Accepted Payment Modes
                        </div>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="badge text-bg-white border px-2.5 py-1.5" style="background:#FAF8F3; color: var(--shms-navy);"><i class="bi bi-cash-coin me-1" style="color: var(--shms-copper);"></i>Cash</span>
                            <span class="badge text-bg-white border px-2.5 py-1.5" style="background:#FAF8F3; color: var(--shms-navy);"><i class="bi bi-qr-code-scan me-1" style="color: var(--shms-copper);"></i>UPI</span>
                            <span class="badge text-bg-white border px-2.5 py-1.5" style="background:#FAF8F3; color: var(--shms-navy);"><i class="bi bi-bank me-1" style="color: var(--shms-copper);"></i>Bank Transfer</span>
                            <span class="badge text-bg-white border px-2.5 py-1.5" style="background:#FAF8F3; color: var(--shms-navy);"><i class="bi bi-credit-card me-1" style="color: var(--shms-copper);"></i>Card</span>
                        </div>
                        <a href="#contact" class="btn btn-shms-copper w-100">
                            <span>Apply for Admission</span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- =====================================================================
     SECTION 11: HOSTEL MANAGEMENT AND STAFF
===================================================================== --}}
<section id="management" class="shms-sec shms-sec--ivory" aria-labelledby="managementHeading">
    <div class="container">
        <div class="mb-4" data-shms-reveal>
            <div class="shms-kicker">09 &middot; Leadership &amp; Supervision</div>
            <h2 id="managementHeading" class="shms-heading-lg mb-2">Hostel Management and Staff</h2>
            <p class="shms-lead mb-0">
                Experienced administrative and residential officers responsible for admissions, student welfare, daily dining, and campus discipline.
            </p>
        </div>

        <div class="shms-staff-grid" data-shms-reveal>
            @foreach($staffMembers as $staff)
                <article class="shms-staff-card">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="shms-staff-monogram" aria-hidden="true">{{ $staff['initials'] ?? 'SH' }}</span>
                            <span class="font-mono-tabular px-2.5 py-1 rounded-1" style="font-size: 0.72rem; font-weight: 600; background: var(--shms-sand); color: var(--shms-navy);">
                                {{ $staff['designation'] }}
                            </span>
                        </div>
                        <h3 class="h5 fw-bold mb-2" style="color: var(--shms-navy);">{{ $staff['name'] }}</h3>
                        <p class="small mb-3" style="color: var(--shms-muted);">{{ $staff['responsibility'] }}</p>
                    </div>

                    <div class="pt-3 font-mono-tabular small" style="border-top: 1px solid var(--shms-line); color: var(--shms-navy); font-size: 0.78rem;">
                        <i class="bi bi-person-lines-fill me-1" style="color: var(--shms-copper);"></i>{{ $staff['contact'] }}
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-3">
            <div class="shms-disclosure">
                <i class="bi bi-shield-lock"></i>
                <span>Only staff details approved for public access are displayed. Sample contacts shown above will be replaced by live database staff records configured by the Hostel Admin.</span>
            </div>
        </div>
    </div>
</section>

{{-- =====================================================================
     SECTION 12: ANNOUNCEMENTS AND NOTICES
===================================================================== --}}
<section id="announcements" class="shms-sec shms-sec--white" aria-labelledby="announcementsHeading">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4" data-shms-reveal>
            <div>
                <div class="shms-kicker">10 &middot; Official Bulletin</div>
                <h2 id="announcementsHeading" class="shms-heading-lg mb-2">Announcements and Notices</h2>
                <p class="shms-lead mb-0">
                    Important updates regarding admission intake, weekly dining revisions, and hostel operational schedules.
                </p>
            </div>
            <span class="font-mono-tabular text-uppercase px-3 py-2 rounded-1" style="font-size: 0.71rem; letter-spacing: 0.09em; background: var(--shms-ivory); border: 1px solid var(--shms-line-strong); color: var(--shms-navy);">
                Sample Notices &middot; Demo Data
            </span>
        </div>

        <div class="shms-notice-list" data-shms-reveal>
            @foreach($announcements as $notice)
                <article class="shms-notice-row">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge" style="background: var(--shms-copper-soft); color: var(--shms-copper); border: 1px solid rgba(185, 154, 104,0.35);">
                                {{ $notice['status'] ?? 'Active' }}
                            </span>
                            <span class="font-mono-tabular text-uppercase" style="font-size: 0.7rem; color: var(--shms-navy); font-weight: 600;">
                                {{ $notice['category'] }}
                            </span>
                        </div>
                        <div class="font-mono-tabular" style="font-size: 0.72rem; color: var(--shms-muted);">
                            {{ $notice['date'] }}
                        </div>
                    </div>

                    <div>
                        <h3 class="h6 fw-bold mb-1" style="color: var(--shms-navy); font-size: 1.02rem;">{{ $notice['title'] }}</h3>
                        <p class="small mb-0" style="color: var(--shms-muted);">{{ $notice['summary'] }}</p>
                    </div>

                    <div>
                        <a href="{{ $notice['action_href'] }}" class="btn btn-shms-outline btn-sm">
                            <span>{{ $notice['action_label'] }}</span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-3">
            <div class="shms-disclosure">
                <i class="bi bi-megaphone"></i>
                <span>Example announcements shown; published notices with publication and expiry dates will populate dynamically from the Notices database table.</span>
            </div>
        </div>
    </div>
</section>

{{-- =====================================================================
     SECTION 13: FREQUENTLY ASKED QUESTIONS
===================================================================== --}}
<section id="faq" class="shms-sec shms-sec--ivory" aria-labelledby="faqHeading">
    <div class="container">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-4" data-shms-reveal>
                <div class="shms-kicker">11 &middot; Resident Guidance</div>
                <h2 id="faqHeading" class="shms-heading-lg mb-3">Frequently Asked Questions</h2>
                <p class="small mb-4" style="color: var(--shms-muted); line-height: 1.7;">
                    Clear answers to common questions about applying for admission, required verification documents, dining schedules, fee payments, and warden-approved leave.
                </p>

                <div class="p-4 rounded-3" style="background: var(--shms-white); border: 1px solid var(--shms-line-strong);">
                    <div class="font-editorial h6 fw-bold mb-1" style="color: var(--shms-navy);">Need Personal Assistance?</div>
                    <p class="small mb-3" style="color: var(--shms-muted);">Our admission desk is available Monday through Saturday to answer parent and student enquiries.</p>
                    <a href="#contact" class="btn btn-shms-copper btn-sm">
                        <span>Ask the Hostel Desk</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

            <div class="col-lg-8" data-shms-reveal>
                <div class="shms-faq-stack" x-data="{ openIndex: 0 }">
                    @foreach($faqs as $index => $faq)
                        <div class="shms-faq-row">
                            <h3 class="mb-0">
                                <button
                                    type="button"
                                    class="shms-faq-btn"
                                    :aria-expanded="openIndex === {{ $index }}"
                                    aria-controls="faq-panel-{{ $index }}"
                                    @click="openIndex = openIndex === {{ $index }} ? null : {{ $index }}">
                                    <span class="d-flex align-items-center gap-3">
                                        <span class="font-mono-tabular" style="font-size: 0.78rem; color: var(--shms-copper);">0{{ $index + 1 }}</span>
                                        <span class="shms-faq-q">{{ $faq['question'] }}</span>
                                    </span>
                                    <span class="shms-faq-toggle" aria-hidden="true">
                                        <i class="bi bi-plus-lg"></i>
                                    </span>
                                </button>
                            </h3>
                            <div
                                id="faq-panel-{{ $index }}"
                                class="shms-faq-answer"
                                x-show="openIndex === {{ $index }}"
                                x-transition
                                @if($index !== 0) x-cloak @endif>
                                {{ $faq['answer'] }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

{{-- =====================================================================
     SECTION 14: CONTACT AND ADMISSION ENQUIRY
===================================================================== --}}
<section id="contact" class="shms-sec shms-sec--sand" aria-labelledby="contactHeading">
    <div class="container">
        <div class="mb-4" data-shms-reveal>
            <div class="shms-kicker">12 &middot; Admissions &amp; Visits</div>
            <h2 id="contactHeading" class="shms-heading-lg mb-2">Contact and Admission Enquiry</h2>
            <p class="shms-lead mb-0">
                Reach the hostel administration office directly or submit an online admission enquiry to verify bed availability for your preferred room category.
            </p>
        </div>

        <div class="shms-contact-shell" data-shms-reveal>
            <div class="row g-0">
                {{-- Left: Hostel Contact Concierge --}}
                <div class="col-lg-5">
                    <div class="shms-contact-concierge">
                        <div>
                            <div class="font-mono-tabular text-uppercase mb-1" style="font-size: 0.69rem; letter-spacing: 0.12em; color: #B99A68;">
                                Official Administration Desk
                            </div>
                            <h3 class="font-editorial text-white h4 mb-2">Hostel Contact Information</h3>
                            <p class="small mb-4" style="color: rgba(250, 248, 243,0.68);">
                                Sample contact coordinates — configurable via the Hostel Registration module.
                            </p>

                            <div class="shms-concierge-item">
                                <span class="shms-concierge-icon" aria-hidden="true"><i class="bi bi-geo-alt"></i></span>
                                <div>
                                    <div class="font-mono-tabular text-uppercase" style="font-size: 0.68rem; color: rgba(250, 248, 243,0.58);">Hostel Address</div>
                                    <div class="fw-semibold text-white">{{ $hostelProfile['address'] }}</div>
                                    <div class="small">{{ $hostelProfile['location'] }} – {{ $hostelProfile['pin_code'] }}</div>
                                </div>
                            </div>

                            <div class="shms-concierge-item">
                                <span class="shms-concierge-icon" aria-hidden="true"><i class="bi bi-telephone"></i></span>
                                <div>
                                    <div class="font-mono-tabular text-uppercase" style="font-size: 0.68rem; color: rgba(250, 248, 243,0.58);">Official Contact Number</div>
                                    <div class="fw-semibold text-white font-mono-tabular">{{ $hostelProfile['contact_number'] }}</div>
                                    <div class="small">Admissions &amp; Warden Office</div>
                                </div>
                            </div>

                            <div class="shms-concierge-item">
                                <span class="shms-concierge-icon" aria-hidden="true"><i class="bi bi-envelope"></i></span>
                                <div>
                                    <div class="font-mono-tabular text-uppercase" style="font-size: 0.68rem; color: rgba(250, 248, 243,0.58);">Official Email Address</div>
                                    <div class="fw-semibold text-white">{{ $hostelProfile['email'] }}</div>
                                </div>
                            </div>

                            <div class="shms-concierge-item">
                                <span class="shms-concierge-icon" aria-hidden="true"><i class="bi bi-clock"></i></span>
                                <div>
                                    <div class="font-mono-tabular text-uppercase" style="font-size: 0.68rem; color: rgba(250, 248, 243,0.58);">Office Working Hours</div>
                                    <div class="fw-semibold text-white">{{ $hostelProfile['office_hours'] }}</div>
                                    <div class="small">In-person campus visits welcome</div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 p-3 rounded-2 small" style="background: rgba(250, 248, 243,0.06); border: 1px solid rgba(250, 248, 243,0.14);">
                            <i class="bi bi-card-checklist me-1" style="color: #B99A68;"></i>
                            Carry a valid student or government ID card when visiting the campus for an in-person room walkthrough.
                        </div>
                    </div>
                </div>

                {{-- Right: Admission Enquiry Form (Preserves CSRF, Client & Laravel Server-Side Validation) --}}
                <div class="col-lg-7">
                    <div
                        class="shms-form-pane"
                        x-data="shmsEnquiryForm({
                            roomType: @js(old('preferred_room_type', '')),
                            message: @js(old('message', ''))
                        })"
                        @shms-select-room.window="selectRoom($event.detail)">

                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                            <div>
                                <h3 class="font-editorial h4 mb-1">Admission Enquiry Form</h3>
                                <p class="small mb-0" style="color: var(--shms-muted);">
                                    Complete your details below. Fields marked <span class="text-danger">*</span> are mandatory.
                                </p>
                            </div>
                            <span class="font-mono-tabular px-2.5 py-1 rounded-1" style="font-size: 0.68rem; background: var(--shms-ivory); border: 1px solid var(--shms-line); color: var(--shms-navy);">
                                <i class="bi bi-shield-check me-1" style="color: var(--shms-copper);"></i>CSRF Protected
                            </span>
                        </div>

                        {{-- Room Preselected Confirmation Banner --}}
                        <div
                            class="alert py-2 px-3 small d-flex align-items-center justify-content-between mb-3"
                            style="background: var(--shms-copper-soft); border: 1px solid rgba(185, 154, 104,0.4); color: var(--shms-navy);"
                            x-show="roomPreselectedNotice"
                            x-transition
                            x-cloak>
                            <span><i class="bi bi-check-circle-fill me-1" style="color: var(--shms-copper);"></i>Preferred room set to <strong x-text="roomType"></strong>. Complete your enquiry below.</span>
                            <button type="button" class="btn-close btn-sm" aria-label="Dismiss" @click="roomPreselectedNotice = false"></button>
                        </div>

                        {{-- Server-Side Validated Success Feedback --}}
                        @if(session('enquiry_success'))
                            @php($enq = session('enquiry_success'))
                            <div class="alert alert-success border-success-subtle mb-4" role="alert">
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
                                        <div class="small text-secondary mt-1">
                                            Note: Permanent MySQL storage will be connected when the Admission Management module is built.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Server-Side Validation Error Summary --}}
                        @if($errors->any())
                            <div class="alert alert-danger mb-4" role="alert">
                                <div class="fw-bold small mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Please review the highlighted fields:</div>
                                <ul class="mb-0 small ps-3">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        {{-- Client-Side Validation Feedback --}}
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
                                        class="form-control @error('student_name') is-invalid @enderror"
                                        value="{{ old('student_name') }}"
                                        placeholder="e.g., Arjun Reddy"
                                        required
                                        minlength="2"
                                        maxlength="100"
                                        autocomplete="name">
                                    @error('student_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="mobile_number" class="form-label">Mobile Number <span class="text-danger">*</span></label>
                                    <input
                                        type="tel"
                                        id="mobile_number"
                                        name="mobile_number"
                                        class="form-control @error('mobile_number') is-invalid @enderror"
                                        value="{{ old('mobile_number') }}"
                                        placeholder="e.g., +91 98765 43210"
                                        required
                                        pattern="[0-9+\-\s\(\)]{10,15}"
                                        autocomplete="tel">
                                    @error('mobile_number')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                    <input
                                        type="email"
                                        id="email"
                                        name="email"
                                        class="form-control @error('email') is-invalid @enderror"
                                        value="{{ old('email') }}"
                                        placeholder="student@example.com"
                                        required
                                        maxlength="120"
                                        autocomplete="email">
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="course_occupation" class="form-label">Course / Occupation <span class="text-danger">*</span></label>
                                    <input
                                        type="text"
                                        id="course_occupation"
                                        name="course_occupation"
                                        class="form-control @error('course_occupation') is-invalid @enderror"
                                        value="{{ old('course_occupation') }}"
                                        placeholder="e.g., B.Tech CSE, 2nd Year"
                                        required
                                        minlength="2"
                                        maxlength="120">
                                    @error('course_occupation')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="preferred_room_type" class="form-label">Preferred Room Type <span class="text-danger">*</span></label>
                                    <select
                                        id="preferred_room_type"
                                        name="preferred_room_type"
                                        class="form-select @error('preferred_room_type') is-invalid @enderror"
                                        x-model="roomType"
                                        required>
                                        <option value="">Select room type...</option>
                                        <option value="Single Sharing">Single Sharing (1 Bed · ₹8,000 illustrative)</option>
                                        <option value="Double Sharing">Double Sharing (2 Beds · ₹6,000 illustrative)</option>
                                        <option value="Triple Sharing">Triple Sharing (3 Beds · ₹5,000 illustrative)</option>
                                        <option value="Dormitory">Dormitory (4 Beds · ₹4,000 illustrative)</option>
                                    </select>
                                    @error('preferred_room_type')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="expected_joining_date" class="form-label">Expected Joining Date <span class="text-danger">*</span></label>
                                    <input
                                        type="date"
                                        id="expected_joining_date"
                                        name="expected_joining_date"
                                        class="form-control @error('expected_joining_date') is-invalid @enderror"
                                        value="{{ old('expected_joining_date') }}"
                                        min="{{ date('Y-m-d') }}"
                                        required>
                                    @error('expected_joining_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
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
                                        class="form-control @error('message') is-invalid @enderror"
                                        placeholder="Mention preferred floor, campus visit timing, or any specific accommodation questions...">{{ old('message') }}</textarea>
                                    @error('message')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12 pt-2 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                                    <button type="submit" class="btn btn-shms-copper px-4" :disabled="submitting">
                                        <span x-show="!submitting"><i class="bi bi-send me-2"></i>Submit Enquiry</span>
                                        <span x-show="submitting" x-cloak><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Submitting...</span>
                                    </button>
                                    <span class="small" style="color: var(--shms-muted);">
                                        <i class="bi bi-lock me-1" style="color: var(--shms-copper);"></i>Used strictly for hostel admission follow-up.
                                    </span>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- =====================================================================
     SUPPORTING MODALS (COMPLETE FOOD MENU & ALL HOSTEL RULES)
===================================================================== --}}
<div class="modal fade shms-modal" id="completeFoodMenuModal" tabindex="-1" aria-labelledby="completeFoodMenuModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="font-mono-tabular text-uppercase mb-1" style="font-size: 0.68rem; letter-spacing: 0.12em; color: var(--shms-copper);">
                        Sample Dining Schedule
                    </div>
                    <h5 class="modal-title font-editorial mb-0" id="completeFoodMenuModalLabel">Complete Weekly Food Menu &amp; Dining Guidelines</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="shms-matrix-wrap mb-3">
                    <div class="table-responsive">
                        <table class="shms-matrix">
                            <thead>
                                <tr>
                                    <th scope="col">Day</th>
                                    <th scope="col">Breakfast (7:30 AM)</th>
                                    <th scope="col">Lunch (12:30 PM)</th>
                                    <th scope="col">Snacks (5:00 PM)</th>
                                    <th scope="col">Dinner (8:00 PM)</th>
                                    <th scope="col">Accompaniments &amp; Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($weeklyMenu as $item)
                                    <tr>
                                        <th scope="row" class="fw-bold" style="color: var(--shms-navy);">{{ $item['day'] }}</th>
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
                </div>
                <div class="p-3 rounded-2 small" style="background: var(--shms-white); border: 1px solid var(--shms-line); color: var(--shms-muted);">
                    <strong style="color: var(--shms-navy);">Dining Policy:</strong> Purified RO drinking water is available throughout the dining hall. Menus are reviewed periodically by the Hostel Admin and Warden and published to student dashboards.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-shms-navy btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade shms-modal" id="allHostelRulesModal" tabindex="-1" aria-labelledby="allHostelRulesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="font-mono-tabular text-uppercase mb-1" style="font-size: 0.68rem; letter-spacing: 0.12em; color: var(--shms-copper);">
                        SHMS Resident Charter
                    </div>
                    <h5 class="modal-title font-editorial mb-0" id="allHostelRulesModalLabel">Complete Hostel Rules &amp; Operational Policies</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body small" style="color: var(--shms-muted);">
                <h6 class="fw-bold mb-2" style="color: var(--shms-navy);">1. Discipline, Study Hours &amp; Cleanliness</h6>
                <ul class="mb-3">
                    <li>Maintain personal hygiene, discipline, and cleanliness across rooms, washrooms, and corridors.</li>
                    <li>Observe strict silence during designated evening and night study hours in residential wings and the study hall.</li>
                    <li>Take care of hostel beds, desks, lockers, electrical fittings, and shared amenities.</li>
                </ul>

                <h6 class="fw-bold mb-2" style="color: var(--shms-navy);">2. Gate Timings, Attendance &amp; Overnight Leave</h6>
                <ul class="mb-3">
                    <li>Main hostel gates open at <strong>5:30 AM</strong> and close at <strong>9:30 PM</strong> daily.</li>
                    <li>Prior written/digital leave approval from the Hostel Warden is mandatory before staying out overnight or travelling outstation.</li>
                    <li>Daily resident attendance is recorded by the Hostel Warden.</li>
                </ul>

                <h6 class="fw-bold mb-2" style="color: var(--shms-navy);">3. Dining Hall &amp; Visitor Protocol</h6>
                <ul class="mb-3">
                    <li>Follow scheduled dining hours (Breakfast 7:30 AM, Lunch 12:30 PM, Snacks 5:00 PM, Dinner 8:00 PM) and avoid food wastage.</li>
                    <li>Visitors must sign the reception register and meet residents strictly in designated common areas during approved visiting hours.</li>
                </ul>

                <h6 class="fw-bold mb-2" style="color: var(--shms-navy);">4. Fee Payments &amp; Vacating Clearance</h6>
                <ul class="mb-0">
                    <li>Clear monthly hostel rent and mess invoices on or before the due date.</li>
                    <li>Provide advance vacating intimation so final dues and refundable security deposit settlement can be completed smoothly.</li>
                </ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-shms-navy btn-sm" data-bs-dismiss="modal">Close Charter</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    /**
     * Alpine Controller: Section 2 — 3D Hero & Floor Explorer
     */
    function shmsHeroExplorer(floors) {
        const roomKeyByType = {
            'Single Sharing': 'single',
            'Double Sharing': 'double',
            'Triple Sharing': 'triple',
            'Dormitory': 'dormitory',
        };

        return {
            floors: floors,
            selectedLevel: null,
            selectedFloor: null,
            activeView: 'hero',
            lighting: 'day',

            syncFloor(level) {
                this.selectedLevel = level === null || level === undefined ? null : Number(level);
                this.selectedFloor =
                    this.selectedLevel === null
                        ? null
                        : this.floors.find((f) => Number(f.level) === this.selectedLevel) || null;
            },

            init() {
                window.addEventListener('shms:floor-changed', (e) => {
                    this.syncFloor(e.detail?.level ?? null);
                });
                window.addEventListener('shms:building-view-changed', (e) => {
                    if (e.detail?.view) this.activeView = e.detail.view;
                });
                window.addEventListener('shms:lighting-changed', (e) => {
                    if (e.detail?.mode) this.lighting = e.detail.mode;
                });
            },

            chooseFloor(level) {
                const next = this.selectedLevel === level ? null : level;
                this.syncFloor(next);
                if (next === null) this.activeView = 'hero';
                window.dispatchEvent(new CustomEvent('shms:select-floor', { detail: { level: next } }));
            },

            setView(view) {
                this.activeView = view;
                this.syncFloor(null);
                window.dispatchEvent(new CustomEvent('shms:building-view', { detail: { view } }));
            },

            zoom(direction) {
                window.dispatchEvent(new CustomEvent('shms:building-zoom', { detail: { direction } }));
            },

            resetCamera() {
                this.activeView = 'hero';
                this.syncFloor(null);
                window.dispatchEvent(new CustomEvent('shms:reset-hero-camera'));
            },

            toggleLighting() {
                const next = this.lighting === 'evening' ? 'day' : 'evening';
                window.dispatchEvent(new CustomEvent('shms:toggle-lighting', { detail: { mode: next } }));
            },

            exploreFeaturedRoom(roomType) {
                const key = roomKeyByType[roomType] || 'double';
                window.dispatchEvent(new CustomEvent('shms:select-room-3d', { detail: { key } }));
                document.getElementById('rooms')?.scrollIntoView({ behavior: 'smooth' });
            },
        };
    }

    /**
     * Alpine Controller: Section 5 — 3D Facilities Environments
     */
    function shmsFacilitiesExplorer(zones) {
        return {
            zones: zones,
            activeKey: 'dining',
            viewMode: 'orbit',
            waypoints: [],
            waypointIndex: 0,
            autoTour: false,

            get currentZone() {
                return this.zones.find((z) => z.key === this.activeKey) || this.zones[0];
            },

            get currentWaypoint() {
                return this.waypoints[this.waypointIndex] || { title: 'Guided Tour', caption: '' };
            },

            init() {
                window.addEventListener('shms:facility-changed', (e) => {
                    if (e.detail?.key) this.activeKey = e.detail.key;
                    if (e.detail?.mode) this.viewMode = e.detail.mode;
                    if (Array.isArray(e.detail?.waypoints)) this.waypoints = e.detail.waypoints;
                    if (typeof e.detail?.waypointIndex === 'number') this.waypointIndex = e.detail.waypointIndex;
                });
                window.addEventListener('shms:facility-mode-changed', (e) => {
                    if (e.detail?.mode) this.viewMode = e.detail.mode;
                });
                window.addEventListener('shms:facility-waypoint-changed', (e) => {
                    if (typeof e.detail?.index === 'number') this.waypointIndex = e.detail.index;
                });
                window.addEventListener('shms:facility-autotour-changed', (e) => {
                    this.autoTour = Boolean(e.detail?.active);
                });
            },

            selectZone(key) {
                if (!key) return;
                this.activeKey = key;
                window.dispatchEvent(new CustomEvent('shms:select-facility-zone', { detail: { key } }));
            },

            setMode(mode) {
                this.viewMode = mode;
                window.dispatchEvent(new CustomEvent('shms:facility-set-mode', { detail: { mode } }));
            },

            stepWaypoint(direction) {
                window.dispatchEvent(new CustomEvent('shms:facility-step-waypoint', { detail: { direction } }));
            },

            toggleAutoTour() {
                window.dispatchEvent(new CustomEvent('shms:facility-toggle-autotour'));
            },

            resetCamera() {
                window.dispatchEvent(new CustomEvent('shms:facility-reset-camera'));
            },
        };
    }

    /**
     * Alpine Controller: Section 6 — 3D Room Interior Studio
     */
    function shmsRoomStudio(rooms) {
        return {
            rooms: rooms,
            activeKey: 'double',
            viewMode: 'orbit',
            waypoints: [],
            waypointIndex: 0,
            autoTour: false,

            get currentRoom() {
                return this.rooms.find((r) => r.key === this.activeKey) || this.rooms[0];
            },

            get currentWaypoint() {
                return this.waypoints[this.waypointIndex] || { title: 'Guided Tour', caption: '' };
            },

            init() {
                window.addEventListener('shms:room-changed', (e) => {
                    if (e.detail?.key) this.activeKey = e.detail.key;
                    if (e.detail?.mode) this.viewMode = e.detail.mode;
                    if (Array.isArray(e.detail?.waypoints)) this.waypoints = e.detail.waypoints;
                    if (typeof e.detail?.waypointIndex === 'number') this.waypointIndex = e.detail.waypointIndex;
                });
                window.addEventListener('shms:room-mode-changed', (e) => {
                    if (e.detail?.mode) this.viewMode = e.detail.mode;
                });
                window.addEventListener('shms:room-waypoint-changed', (e) => {
                    if (typeof e.detail?.index === 'number') this.waypointIndex = e.detail.index;
                });
                window.addEventListener('shms:room-autotour-changed', (e) => {
                    this.autoTour = Boolean(e.detail?.active);
                });
            },

            selectRoomKey(key) {
                this.activeKey = key;
                window.dispatchEvent(new CustomEvent('shms:select-room-3d', { detail: { key } }));
            },

            setMode(mode) {
                this.viewMode = mode;
                window.dispatchEvent(new CustomEvent('shms:room-set-mode', { detail: { mode } }));
            },

            stepWaypoint(direction) {
                window.dispatchEvent(new CustomEvent('shms:room-step-waypoint', { detail: { direction } }));
            },

            toggleAutoTour() {
                window.dispatchEvent(new CustomEvent('shms:room-toggle-autotour'));
            },

            resetCamera() {
                window.dispatchEvent(new CustomEvent('shms:room-reset-camera'));
            },

            enquireCurrentRoom() {
                const type = this.currentRoom?.type;
                if (!type) return;
                window.dispatchEvent(new CustomEvent('shms-select-room', { detail: type }));
                document.getElementById('contact')?.scrollIntoView({ behavior: 'smooth' });
                setTimeout(() => document.getElementById('student_name')?.focus({ preventScroll: true }), 450);
            },
        };
    }

    /**
     * Alpine Controller: Section 7 — Weekly Food Menu
     */
    function shmsFoodMenu(menuItems) {
        const weekdays = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        const todayName = weekdays[new Date().getDay()];
        const todayIdx = menuItems.findIndex((item) => item.day === todayName);

        return {
            menu: menuItems,
            todayName: todayName,
            selectedIndex: todayIdx >= 0 ? todayIdx : 0,
        };
    }

    /**
     * Alpine Controller: Section 8 — Live Hostel Timings Status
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
     * Alpine Controller: Section 14 — Admission Enquiry Form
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
     * Room Matrix CTA Bridge & Scroll-Triggered Statistics Counter
     */
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-select-room]').forEach((btn) => {
            btn.addEventListener('click', function () {
                const roomType = this.getAttribute('data-select-room');
                window.dispatchEvent(new CustomEvent('shms-select-room', { detail: roomType }));
                document.getElementById('contact')?.scrollIntoView({ behavior: 'smooth' });
                setTimeout(() => document.getElementById('student_name')?.focus({ preventScroll: true }), 450);
            });
        });

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const statsGrid = document.getElementById('shmsStatsGrid');
        if (!prefersReducedMotion && statsGrid && 'IntersectionObserver' in window) {
            let animated = false;
            const observer = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting && !animated) {
                            animated = true;
                            statsGrid.querySelectorAll('[data-count-target]').forEach((el) => {
                                const target = parseInt(el.getAttribute('data-count-target'), 10);
                                if (Number.isNaN(target)) return;
                                const duration = 800;
                                const start = performance.now();
                                const tick = (now) => {
                                    const p = Math.min((now - start) / duration, 1);
                                    const eased = 1 - Math.pow(1 - p, 3);
                                    el.textContent = Math.round(eased * target);
                                    if (p < 1) requestAnimationFrame(tick);
                                    else el.textContent = target;
                                };
                                requestAnimationFrame(tick);
                            });
                            observer.disconnect();
                        }
                    });
                },
                { threshold: 0.3 },
            );
            observer.observe(statsGrid);
        }
    });
</script>
@endPush
