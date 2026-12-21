import './bootstrap';
import * as bootstrap from 'bootstrap';
import Alpine from 'alpinejs';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger.js';
import L from 'leaflet';

window.bootstrap = bootstrap;
window.Alpine = Alpine;
window.gsap = gsap;
window.ScrollTrigger = ScrollTrigger;
gsap.registerPlugin(ScrollTrigger);

/* ------------------------------------------------------------------ */
/* Luxury Photographic Hero Entrance & Gentle Parallax (GSAP)          */
/* ------------------------------------------------------------------ */
function initHeroEntrance() {
    const hero = document.querySelector('#home');
    if (!hero) return;

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const frame = hero.querySelector('.shms-hero-backdrop-stage');
    const bgImg = hero.querySelector('.shms-hero-photo-img');
    const headlineLines = hero.querySelectorAll('[data-hero-line]');
    const copyItems = hero.querySelectorAll('[data-hero-stagger]');
    const scrollCue = hero.querySelector('.shms-scroll-cue');

    if (prefersReducedMotion) {
        [...headlineLines, ...copyItems].forEach((el) => {
            el.style.opacity = '1';
            el.style.transform = 'none';
        });
        return;
    }

    const tl = gsap.timeline({ defaults: { ease: 'power3.out' } });

    if (frame) {
        tl.fromTo(
            frame,
            { clipPath: 'inset(0 0 8% 4% round 24px 0 0 24px)', opacity: 0.7 },
            { clipPath: 'inset(0 0 0% 0% round 24px 0 0 24px)', opacity: 1, duration: 1.2, clearProps: 'clipPath,opacity' },
            0,
        );
    }

    if (bgImg) {
        tl.fromTo(
            bgImg,
            { scale: 1.09 },
            { scale: 1, duration: 1.45, clearProps: 'transform' },
            0,
        );
    }

    if (headlineLines.length) {
        tl.fromTo(
            headlineLines,
            { y: 28, opacity: 0 },
            { y: 0, opacity: 1, duration: 0.75, stagger: 0.11, clearProps: 'transform,opacity' },
            0.16,
        );
    }

    if (copyItems.length) {
        tl.fromTo(
            copyItems,
            { y: 20, opacity: 0 },
            { y: 0, opacity: 1, duration: 0.7, stagger: 0.09, clearProps: 'transform,opacity' },
            0.24,
        );
    }

    if (scrollCue) {
        tl.fromTo(
            scrollCue,
            { y: 10, opacity: 0 },
            { y: 0, opacity: 1, duration: 0.55, clearProps: 'transform,opacity' },
            0.72,
        );
    }

    if (bgImg && window.innerWidth >= 992) {
        gsap.to(bgImg, {
            yPercent: 7,
            ease: 'none',
            scrollTrigger: {
                trigger: hero,
                start: 'top top',
                end: 'bottom top',
                scrub: 0.6,
            },
        });
    }
}

/* ------------------------------------------------------------------ */
/* Scroll-Triggered Statistics Counter (Runs Once on Viewport Entry)   */
/* ------------------------------------------------------------------ */
function initStatisticsCounter() {
    const statsSection = document.getElementById('statistics');
    const statsGrid = document.getElementById('shmsStatsGrid');
    if (!statsGrid) return;

    const counters = statsGrid.querySelectorAll('[data-count-target]');
    if (!counters.length) return;

    const setFinalValues = () => {
        counters.forEach((el) => {
            el.textContent = el.getAttribute('data-count-target');
        });
    };

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReducedMotion || !('IntersectionObserver' in window)) {
        setFinalValues();
        return;
    }

    // Reserve zero initial state until section actually enters viewport
    counters.forEach((el) => {
        el.textContent = '0';
    });

    let animated = false;
    const triggerCountUp = () => {
        if (animated) return;
        animated = true;
        counters.forEach((el) => {
            const target = parseInt(el.getAttribute('data-count-target'), 10);
            if (Number.isNaN(target)) return;
            const duration = 1400;
            const start = performance.now();
            const tick = (now) => {
                const p = Math.min((now - start) / duration, 1);
                const eased = 1 - Math.pow(1 - p, 3);
                el.textContent = String(Math.round(eased * target));
                if (p < 1) requestAnimationFrame(tick);
                else el.textContent = String(target);
            };
            requestAnimationFrame(tick);
        });
    };

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting && !animated) {
                    triggerCountUp();
                    observer.disconnect();
                } else if (!animated && entry.boundingClientRect.bottom < 0) {
                    // User loaded page deep-linked below #statistics
                    setFinalValues();
                    animated = true;
                    observer.disconnect();
                }
            });
        },
        { threshold: 0.42, rootMargin: '0px 0px -8% 0px' },
    );

    observer.observe(statsSection || statsGrid);
}

/* ------------------------------------------------------------------ */
/* Floating Scroll-to-Top Control with Progress Ring                   */
/* ------------------------------------------------------------------ */
function initScrollToTop() {
    const btn = document.getElementById('shmsFloatingTopBtn');
    const ring = document.getElementById('shmsScrollProgressRing');
    if (!btn) return;

    const radius = 22;
    const circumference = 2 * Math.PI * radius;
    if (ring) {
        ring.style.strokeDasharray = `${circumference}`;
        ring.style.strokeDashoffset = `${circumference}`;
    }

    const update = () => {
        const scrollTop = window.scrollY || document.documentElement.scrollTop;
        const docHeight = document.documentElement.scrollHeight - window.innerHeight;
        const ratio = docHeight > 0 ? Math.min(1, Math.max(0, scrollTop / docHeight)) : 0;

        btn.classList.toggle('is-visible', scrollTop > 320);
        if (ring) {
            ring.style.strokeDashoffset = `${circumference * (1 - ratio)}`;
        }
    };

    update();
    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update, { passive: true });

    btn.addEventListener('click', () => {
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({
            top: 0,
            behavior: prefersReducedMotion ? 'auto' : 'smooth',
        });
    });
}

/* ------------------------------------------------------------------ */
/* Cinematic Scroll Storytelling: Section, Image Clip & Stagger        */
/* ------------------------------------------------------------------ */
function initScrollAnimations() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    document.querySelectorAll('[data-shms-reveal]').forEach((el) => {
        gsap.fromTo(
            el,
            { y: 24, opacity: 0.15 },
            {
                y: 0,
                opacity: 1,
                duration: 0.72,
                ease: 'power2.out',
                clearProps: 'transform,opacity',
                scrollTrigger: {
                    trigger: el,
                    start: 'top 89%',
                    once: true,
                },
            },
        );
    });

    document.querySelectorAll('[data-shms-image-reveal]').forEach((el) => {
        gsap.fromTo(
            el,
            { clipPath: 'inset(0 0 12% 0 round 16px)', scale: 1.04 },
            {
                clipPath: 'inset(0 0 0% 0 round 16px)',
                scale: 1,
                duration: 0.95,
                ease: 'power3.out',
                clearProps: 'clipPath,transform',
                scrollTrigger: {
                    trigger: el,
                    start: 'top 86%',
                    once: true,
                },
            },
        );
    });

    document.querySelectorAll('[data-shms-stagger-group]').forEach((group) => {
        const items = group.querySelectorAll('[data-shms-stagger-item]');
        if (!items.length) return;
        gsap.fromTo(
            items,
            { y: 20, opacity: 0.2 },
            {
                y: 0,
                opacity: 1,
                duration: 0.65,
                stagger: 0.08,
                ease: 'power2.out',
                clearProps: 'transform,opacity',
                scrollTrigger: {
                    trigger: group,
                    start: 'top 88%',
                    once: true,
                },
            },
        );
    });

    if (window.innerWidth >= 992) {
        document.querySelectorAll('[data-shms-parallax]').forEach((el) => {
            gsap.to(el, {
                y: -18,
                ease: 'none',
                scrollTrigger: {
                    trigger: el,
                    start: 'top bottom',
                    end: 'bottom top',
                    scrub: 0.5,
                },
            });
        });
    }

    window.addEventListener('load', () => ScrollTrigger.refresh(), { once: true });
    document.fonts?.ready?.then(() => ScrollTrigger.refresh());
}

/* ------------------------------------------------------------------ */
/* Interactive Burgundy & Blush Residence Location Map (Leaflet)       */
/* Bounded street-level view prevents repeated-world-map tiling.       */
/* ------------------------------------------------------------------ */
function initResidenceMap() {
    const canvas = document.getElementById('shmsResidenceMap');
    const shell = document.getElementById('shmsMapShell');
    if (!canvas || !shell) return;

    const lat = Number(canvas.dataset.lat);
    const lng = Number(canvas.dataset.lng);
    const zoom = Number(canvas.dataset.zoom || 15);
    const name = canvas.dataset.name || 'ABC Student Hostel';
    const address = canvas.dataset.address || '';
    const statusLabel = canvas.dataset.status || 'Illustrative Sample Location';
    const directionsUrl = canvas.dataset.directionsUrl || '#';

    if (Number.isNaN(lat) || Number.isNaN(lng)) return;

    const bounds = L.latLngBounds(
        L.latLng(lat - 0.14, lng - 0.18),
        L.latLng(lat + 0.14, lng + 0.18),
    );

    const map = L.map(canvas, {
        center: [lat, lng],
        zoom: zoom,
        minZoom: 11,
        maxZoom: 19,
        maxBounds: bounds,
        maxBoundsViscosity: 0.9,
        worldCopyJump: false,
        zoomControl: false,
        scrollWheelZoom: false,
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        subdomains: ['a', 'b', 'c'],
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
        noWrap: true,
    }).addTo(map);

    const markerIcon = L.divIcon({
        className: 'shms-map-pin-wrapper',
        html: `
            <span class="shms-map-pin-pulse" aria-hidden="true"></span>
            <span class="shms-map-pin">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M4 20H20" stroke="#D9B477" stroke-width="1.8" stroke-linecap="round"/>
                    <path d="M6 20V11C6 7.686 8.686 5 12 5C15.314 5 18 7.686 18 11V20" stroke="#FFFFFF" stroke-width="1.8"/>
                    <path d="M10 20V13C10 11.895 10.895 11 12 11C13.105 11 14 11.895 14 13V20" stroke="#D9B477" stroke-width="1.6"/>
                </svg>
            </span>
        `,
        iconSize: [44, 44],
        iconAnchor: [22, 22],
        popupAnchor: [0, -24],
    });

    const esc = (str) =>
        String(str).replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));

    const popupHtml = `
        <div class="shms-map-popup">
            <div class="shms-map-popup-status">${esc(statusLabel)}</div>
            <div class="shms-map-popup-title">${esc(name)}</div>
            <div class="shms-map-popup-addr">${esc(address)}</div>
            <a href="${esc(directionsUrl)}" target="_blank" rel="noopener noreferrer" class="shms-map-popup-link">
                View Directions &rarr;
            </a>
        </div>
    `;

    const marker = L.marker([lat, lng], { icon: markerIcon }).addTo(map);
    marker.bindPopup(popupHtml, { closeButton: true, maxWidth: 260 });

    document.getElementById('shmsMapZoomIn')?.addEventListener('click', () => map.zoomIn());
    document.getElementById('shmsMapZoomOut')?.addEventListener('click', () => map.zoomOut());
    document.getElementById('shmsMapRecenter')?.addEventListener('click', () => {
        map.setView([lat, lng], zoom, { animate: true });
        marker.openPopup();
    });

    const fsBtn = document.getElementById('shmsMapFullscreen');
    if (fsBtn) {
        fsBtn.addEventListener('click', () => {
            if (!document.fullscreenElement) {
                shell.requestFullscreen?.().catch(() => {});
            } else {
                document.exitFullscreen?.().catch(() => {});
            }
        });
        document.addEventListener('fullscreenchange', () => {
            const isFs = document.fullscreenElement === shell;
            shell.classList.toggle('is-fullscreen', isFs);
            const icon = fsBtn.querySelector('i');
            if (icon) icon.className = isFs ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
            setTimeout(() => map.invalidateSize(), 160);
        });
    }

    if ('ResizeObserver' in window) {
        const ro = new ResizeObserver(() => map.invalidateSize());
        ro.observe(canvas);
    }
    window.addEventListener('load', () => map.invalidateSize(), { once: true });
}

/* ------------------------------------------------------------------ */
/* Footer Genuine Visitor Counter (Scroll-Triggered Count-Up)         */
/* ------------------------------------------------------------------ */
function initFooterVisitorCounter() {
    const badge = document.getElementById('shmsFooterVisitorBadge');
    const counterEl = document.getElementById('shmsFooterVisitorCount');
    if (!badge || !counterEl) return;

    const rawTarget = counterEl.getAttribute('data-visitor-target');
    if (rawTarget === null) return;

    const target = parseInt(rawTarget, 10);
    if (Number.isNaN(target) || target <= 0) return;

    const fmt = new Intl.NumberFormat('en-US');
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReducedMotion || !('IntersectionObserver' in window)) {
        counterEl.textContent = fmt.format(target);
        return;
    }

    let animated = false;
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting && !animated) {
                    animated = true;
                    const duration = 900;
                    const start = performance.now();
                    const tick = (now) => {
                        const progress = Math.min((now - start) / duration, 1);
                        const eased = 1 - Math.pow(1 - progress, 3);
                        counterEl.textContent = fmt.format(Math.round(eased * target));
                        if (progress < 1) requestAnimationFrame(tick);
                        else counterEl.textContent = fmt.format(target);
                    };
                    requestAnimationFrame(tick);
                    observer.disconnect();
                }
            });
        },
        { threshold: 0.2 },
    );

    observer.observe(badge);
}

document.addEventListener('DOMContentLoaded', () => {
    Alpine.start();
    initHeroEntrance();
    initStatisticsCounter();
    initScrollToTop();
    initScrollAnimations();
    initResidenceMap();
    initFooterVisitorCounter();
});
