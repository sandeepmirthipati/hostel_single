import './bootstrap';
import * as bootstrap from 'bootstrap';
import Alpine from 'alpinejs';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger.js';

window.bootstrap = bootstrap;
window.Alpine = Alpine;
gsap.registerPlugin(ScrollTrigger);

/* ------------------------------------------------------------------ */
/* WebGL capability check                                              */
/* ------------------------------------------------------------------ */
function supportsWebGL() {
    try {
        const canvas = document.createElement('canvas');
        return Boolean(
            window.WebGLRenderingContext &&
                (canvas.getContext('webgl2') || canvas.getContext('webgl') || canvas.getContext('experimental-webgl')),
        );
    } catch {
        return false;
    }
}

/* ------------------------------------------------------------------ */
/* Progressive lazy-mounting of 3D architectural stages                */
/* ------------------------------------------------------------------ */
function init3DStages() {
    const stages = [
        {
            selector: '#shmsHero3DStage',
            immediate: true,
            mount: async (el) => {
                const floors = JSON.parse(el.dataset.floors || '[]');
                const mod = await import('./three/buildingExplorer.js');
                return mod.mountBuildingExplorer(el, { floors });
            },
        },
        {
            selector: '#shmsFacilities3DStage',
            immediate: false,
            mount: async (el) => {
                const zones = JSON.parse(el.dataset.zones || '[]');
                const mod = await import('./three/facilitiesCampus.js');
                return mod.mountFacilitiesCampus(el, { zones });
            },
        },
        {
            selector: '#shmsRoom3DStage',
            immediate: false,
            mount: async (el) => {
                const mod = await import('./three/roomExplorer.js');
                return mod.mountRoomExplorer(el);
            },
        },
    ];

    const webglOk = supportsWebGL();

    stages.forEach(({ selector, immediate, mount }) => {
        const el = document.querySelector(selector);
        if (!el) return;

        if (!webglOk) {
            el.classList.add('is-fallback');
            return;
        }

        let started = false;
        const launch = () => {
            if (started) return;
            started = true;
            mount(el).catch((err) => {
                console.warn('SHMS 3D stage fallback activated:', err);
                el.classList.add('is-fallback');
            });
        };

        if (immediate) {
            requestAnimationFrame(() => launch());
        } else if ('IntersectionObserver' in window) {
            const io = new IntersectionObserver(
                (entries) => {
                    if (entries.some((entry) => entry.isIntersecting)) {
                        io.disconnect();
                        launch();
                    }
                },
                { rootMargin: '320px 0px' },
            );
            io.observe(el);
        } else {
            launch();
        }
    });
}

/* ------------------------------------------------------------------ */
/* Controlled GSAP Section Reveal & Scroll Animations                  */
/* ------------------------------------------------------------------ */
function initScrollAnimations() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    document.querySelectorAll('[data-shms-reveal]').forEach((el) => {
        gsap.fromTo(
            el,
            { y: 16, opacity: 0.92 },
            {
                y: 0,
                opacity: 1,
                duration: 0.45,
                ease: 'power2.out',
                clearProps: 'transform,opacity',
                scrollTrigger: {
                    trigger: el,
                    start: 'top 95%',
                    once: true,
                },
            },
        );
    });

    window.addEventListener('load', () => ScrollTrigger.refresh(), { once: true });
    document.fonts?.ready?.then(() => ScrollTrigger.refresh());
}

document.addEventListener('DOMContentLoaded', () => {
    Alpine.start();
    init3DStages();
    initScrollAnimations();
});
