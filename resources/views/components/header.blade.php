<style>
    /* =====================================================================
       SECTION 1: HOSPITALITY BRAND HEADER & NAVIGATION
    ===================================================================== */
    .shms-ribbon {
        background-color: var(--shms-obsidian);
        color: rgba(233, 223, 204, 0.84);
        font-size: 0.76rem;
        border-bottom: 1px solid rgba(233, 223, 204, 0.1);
    }
    .shms-ribbon a {
        color: var(--shms-soft-white) !important;
        text-decoration: none !important;
        transition: color 0.18s ease;
    }
    .shms-ribbon a:hover {
        color: var(--shms-gold) !important;
    }
    .shms-ribbon-dot {
        display: inline-block;
        width: 5px;
        height: 5px;
        border-radius: 50%;
        background-color: var(--shms-gold);
        margin-right: 0.5rem;
        vertical-align: middle;
    }

    .shms-header {
        position: sticky;
        top: 0;
        z-index: 1040;
        background-color: var(--shms-soft-white);
        border-bottom: 1px solid var(--shms-line);
        transition: border-color 0.2s ease;
    }
    .shms-header.is-scrolled {
        border-bottom-color: var(--shms-line-strong);
    }

    .shms-header-inner {
        min-height: var(--shms-nav-h);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.5rem;
    }

    /* Refined Architectural Crest + Editorial Wordmark */
    .shms-brand-lockup {
        display: inline-flex;
        align-items: center;
        gap: 0.85rem;
        text-decoration: none !important;
        color: var(--shms-obsidian) !important;
        flex-shrink: 0;
    }
    .shms-brand-crest {
        width: 40px;
        height: 40px;
        border-radius: 2px;
        background-color: var(--shms-obsidian);
        border: 1px solid var(--shms-gold);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: background-color 0.18s ease;
    }
    .shms-brand-lockup:hover .shms-brand-crest {
        background-color: var(--shms-graphite);
    }
    .shms-brand-name {
        font-family: var(--shms-font-serif);
        font-weight: 500;
        font-size: 1.32rem;
        letter-spacing: -0.016em;
        color: var(--shms-obsidian);
        line-height: 1.08;
        display: block;
    }
    .shms-brand-tagline {
        font-family: var(--shms-font-sans);
        font-size: 0.72rem;
        font-weight: 400;
        letter-spacing: 0.03em;
        color: var(--shms-muted);
        display: block;
        margin-top: 2px;
    }

    /* Desktop Primary Navigation — Clean Editorial Underlines, Zero Pill Clutter */
    .shms-nav {
        display: flex;
        align-items: center;
        gap: 1.35rem;
        list-style: none;
        margin: 0;
        padding: 0;
    }
    .shms-nav-item a.shms-nav-link {
        position: relative;
        display: inline-flex;
        align-items: center;
        padding: 0.45rem 0;
        font-family: var(--shms-font-sans);
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--shms-graphite) !important;
        text-decoration: none !important;
        transition: color 0.18s ease;
        white-space: nowrap;
    }
    .shms-nav-item a.shms-nav-link::after {
        content: "";
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        height: 1.5px;
        background-color: var(--shms-gold);
        transform: scaleX(0);
        transform-origin: left center;
        transition: transform 0.22s ease;
    }
    .shms-nav-item a.shms-nav-link:hover,
    .shms-nav-item a.shms-nav-link:focus-visible,
    .shms-nav-item a.shms-nav-link.active {
        color: var(--shms-obsidian) !important;
        text-decoration: none !important;
    }
    .shms-nav-item a.shms-nav-link:hover::after,
    .shms-nav-item a.shms-nav-link.active::after {
        transform: scaleX(1);
    }

    /* Header Action Controls */
    .shms-header-ctas {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        flex-shrink: 0;
    }
    .shms-login-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-family: var(--shms-font-sans);
        font-size: 0.83rem;
        font-weight: 500;
        color: var(--shms-obsidian);
        background-color: transparent;
        border: 1px solid var(--shms-line-strong);
        border-radius: 2px;
        padding: 0.52rem 0.95rem;
        white-space: nowrap;
        transition: background-color 0.18s ease, color 0.18s ease, border-color 0.18s ease;
    }
    .shms-login-btn:hover,
    .shms-login-btn:focus-visible {
        background-color: var(--shms-obsidian);
        border-color: var(--shms-obsidian);
        color: var(--shms-soft-white);
    }
    .shms-enquiry-cta {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        font-family: var(--shms-font-sans);
        font-size: 0.83rem;
        font-weight: 600;
        color: var(--shms-obsidian) !important;
        text-decoration: none !important;
        background-color: var(--shms-gold);
        border: 1px solid var(--shms-gold);
        border-radius: 2px;
        padding: 0.52rem 1.08rem;
        white-space: nowrap;
        transition: background-color 0.18s ease, border-color 0.18s ease;
    }
    .shms-enquiry-cta:hover,
    .shms-enquiry-cta:focus-visible {
        background-color: var(--shms-warm-ivory);
        border-color: var(--shms-gold);
        color: var(--shms-obsidian) !important;
    }

    /* Mobile Trigger & Offcanvas */
    .shms-burger {
        width: 42px;
        height: 42px;
        border-radius: 2px;
        border: 1px solid var(--shms-line-strong);
        background-color: transparent;
        color: var(--shms-obsidian);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: background-color 0.18s ease;
    }
    .shms-burger:hover {
        background-color: var(--shms-warm-ivory);
    }

    .shms-drawer {
        max-width: 340px;
        background-color: var(--shms-obsidian) !important;
        color: var(--shms-soft-white) !important;
        border-left: 1px solid rgba(185, 154, 104, 0.28) !important;
    }
    .shms-drawer .offcanvas-header {
        border-bottom: 1px solid rgba(250, 248, 243, 0.1);
        padding: 1.25rem 1.4rem;
    }
    .shms-drawer-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.85rem 0.25rem;
        color: rgba(250, 248, 243, 0.84) !important;
        text-decoration: none !important;
        font-weight: 500;
        font-size: 0.94rem;
        border-bottom: 1px solid rgba(250, 248, 243, 0.08);
        transition: color 0.18s ease, padding-left 0.18s ease;
    }
    .shms-drawer-link:hover,
    .shms-drawer-link.active {
        color: var(--shms-gold) !important;
        padding-left: 0.55rem;
    }
</style>

{{-- Institutional Utility Bar --}}
<div class="shms-ribbon d-none d-lg-block">
    <div class="container py-1.5 py-2 d-flex justify-content-between align-items-center">
        <div>
            <span class="shms-ribbon-dot" aria-hidden="true"></span>
            <span>Admissions Open &middot; Student Residence &amp; Interactive 3D Architecture</span>
        </div>
        <div class="d-flex align-items-center gap-4 font-mono-tabular" style="font-size: 0.73rem;">
            <span>Gate Hours 5:30 AM – 9:30 PM</span>
            <a href="#contact">+91 98765 43210 (Sample Desk)</a>
        </div>
    </div>
</div>

{{-- Sticky Hospitality Header --}}
<header id="shmsHeader" class="shms-header">
    <div class="container shms-header-inner">
        <a class="shms-brand-lockup" href="{{ route('home') }}#home" aria-label="ABC Student Hostel Home">
            <span class="shms-brand-crest" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M3 24.5H25" stroke="#B99A68" stroke-width="1.4"/>
                    <rect x="5" y="6" width="7" height="18.5" stroke="#FAF8F3" stroke-width="1.4"/>
                    <rect x="16" y="9" width="7" height="15.5" stroke="#FAF8F3" stroke-width="1.4"/>
                    <path d="M12 14.5H16" stroke="#B99A68" stroke-width="1.4"/>
                    <path d="M7.5 10H9.5M7.5 14H9.5M7.5 18H9.5M18.5 13H20.5M18.5 17H20.5" stroke="#B99A68" stroke-width="1.2"/>
                </svg>
            </span>
            <span>
                <span class="shms-brand-name">ABC Student Hostel</span>
                <span class="shms-brand-tagline">Safe &middot; Comfortable &middot; Affordable</span>
            </span>
        </a>

        <nav class="d-none d-xl-block" aria-label="Primary Hostel Navigation">
            <ul class="shms-nav">
                <li class="shms-nav-item"><a class="shms-nav-link active" href="#home" data-nav-section="home">Home</a></li>
                <li class="shms-nav-item"><a class="shms-nav-link" href="#overview" data-nav-section="overview">About Us</a></li>
                <li class="shms-nav-item"><a class="shms-nav-link" href="#facilities" data-nav-section="facilities">Facilities</a></li>
                <li class="shms-nav-item"><a class="shms-nav-link" href="#rooms" data-nav-section="rooms">Rooms</a></li>
                <li class="shms-nav-item"><a class="shms-nav-link" href="#food-menu" data-nav-section="food-menu">Food Menu</a></li>
                <li class="shms-nav-item"><a class="shms-nav-link" href="#admission-fees" data-nav-section="admission-fees">Fees</a></li>
                <li class="shms-nav-item"><a class="shms-nav-link" href="#rules" data-nav-section="rules">Rules</a></li>
                <li class="shms-nav-item"><a class="shms-nav-link" href="#contact" data-nav-section="contact">Contact</a></li>
            </ul>
        </nav>

        <div class="shms-header-ctas d-none d-xl-flex">
            <button
                type="button"
                class="shms-login-btn"
                data-bs-toggle="modal"
                data-bs-target="#studentPortalModal">
                <span>Student Login</span>
            </button>
            <a href="#contact" class="shms-enquiry-cta">
                <span>Admission Enquiry</span>
                <i class="bi bi-arrow-up-right"></i>
            </a>
        </div>

        <button
            class="shms-burger d-xl-none"
            type="button"
            data-bs-toggle="offcanvas"
            data-bs-target="#shmsMobileNav"
            aria-controls="shmsMobileNav"
            aria-label="Open navigation menu">
            <i class="bi bi-list fs-4"></i>
        </button>
    </div>
</header>

{{-- Responsive Mobile Navigation Drawer --}}
<div class="offcanvas offcanvas-end shms-drawer" tabindex="-1" id="shmsMobileNav" aria-labelledby="shmsMobileNavLabel">
    <div class="offcanvas-header">
        <div>
            <div class="font-editorial fs-4 text-white" id="shmsMobileNavLabel">ABC Student Hostel</div>
            <div class="small" style="font-size: 0.76rem; color: var(--shms-warm-ivory);">
                Student Accommodation
            </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close navigation menu"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column justify-content-between p-4">
        <div>
            <div class="mb-3 pb-3 small" style="border-bottom: 1px solid rgba(250, 248, 243, 0.1);">
                <span class="shms-ribbon-dot"></span>
                <span class="text-white fw-medium">Admissions Open</span>
                <span class="d-block mt-1 font-mono-tabular" style="font-size: 0.73rem; color: rgba(233, 223, 204, 0.72);">Gate Hours: 5:30 AM – 9:30 PM</span>
            </div>

            <nav aria-label="Mobile Hostel Navigation">
                <a class="shms-drawer-link active" href="#home" data-mobile-nav="home"><span>Home &amp; 3D Residence</span><i class="bi bi-arrow-up-right small"></i></a>
                <a class="shms-drawer-link" href="#overview" data-mobile-nav="overview"><span>About Us</span><i class="bi bi-arrow-up-right small"></i></a>
                <a class="shms-drawer-link" href="#facilities" data-mobile-nav="facilities"><span>Facilities &amp; 3D Spaces</span><i class="bi bi-arrow-up-right small"></i></a>
                <a class="shms-drawer-link" href="#rooms" data-mobile-nav="rooms"><span>Rooms &amp; 3D Suites</span><i class="bi bi-arrow-up-right small"></i></a>
                <a class="shms-drawer-link" href="#food-menu" data-mobile-nav="food-menu"><span>Food Menu</span><i class="bi bi-arrow-up-right small"></i></a>
                <a class="shms-drawer-link" href="#admission-fees" data-mobile-nav="admission-fees"><span>Fees &amp; Admission</span><i class="bi bi-arrow-up-right small"></i></a>
                <a class="shms-drawer-link" href="#rules" data-mobile-nav="rules"><span>Hostel Rules</span><i class="bi bi-arrow-up-right small"></i></a>
                <a class="shms-drawer-link" href="#contact" data-mobile-nav="contact"><span>Contact &amp; Enquiry</span><i class="bi bi-arrow-up-right small"></i></a>
            </nav>
        </div>

        <div class="d-grid gap-2 pt-3 mt-3" style="border-top: 1px solid rgba(250, 248, 243, 0.1);">
            <a href="#contact" class="btn btn-shms-copper" data-mobile-close-scroll="#contact">
                <span>Admission Enquiry</span>
                <i class="bi bi-arrow-right"></i>
            </a>
            <button
                type="button"
                class="btn btn-shms-ghost-light"
                data-bs-dismiss="offcanvas"
                data-bs-toggle="modal"
                data-bs-target="#studentPortalModal">
                <span>Student Login</span>
            </button>
        </div>
    </div>
</div>

@pushOnce('scripts')
<script>
    (function () {
        document.addEventListener('DOMContentLoaded', function () {
            const header = document.getElementById('shmsHeader');
            const desktopLinks = document.querySelectorAll('[data-nav-section]');
            const mobileLinks = document.querySelectorAll('[data-mobile-nav]');
            const mobileDrawerEl = document.getElementById('shmsMobileNav');

            const syncHeaderState = () => {
                if (!header) return;
                header.classList.toggle('is-scrolled', window.scrollY > 18);
            };
            syncHeaderState();
            window.addEventListener('scroll', syncHeaderState, { passive: true });

            const sectionIds = ['home', 'overview', 'facilities', 'rooms', 'food-menu', 'admission-fees', 'rules', 'contact'];
            const sections = sectionIds.map((id) => document.getElementById(id)).filter(Boolean);

            const setActiveSection = (activeId) => {
                desktopLinks.forEach((link) => {
                    link.classList.toggle('active', link.getAttribute('data-nav-section') === activeId);
                });
                mobileLinks.forEach((link) => {
                    link.classList.toggle('active', link.getAttribute('data-mobile-nav') === activeId);
                });
            };

            if ('IntersectionObserver' in window && sections.length > 0) {
                const observer = new IntersectionObserver(
                    (entries) => {
                        entries.forEach((entry) => {
                            if (entry.isIntersecting) setActiveSection(entry.target.id);
                        });
                    },
                    { rootMargin: '-25% 0px -60% 0px', threshold: 0.01 },
                );
                sections.forEach((section) => observer.observe(section));
            }

            const handleMobileScroll = (el, selector) => {
                el.addEventListener('click', function (e) {
                    const target = document.querySelector(selector);
                    if (!target) return;
                    e.preventDefault();
                    const offcanvas = mobileDrawerEl && window.bootstrap
                        ? window.bootstrap.Offcanvas.getOrCreateInstance(mobileDrawerEl)
                        : null;
                    if (offcanvas) {
                        mobileDrawerEl.addEventListener(
                            'hidden.bs.offcanvas',
                            function onHidden() {
                                mobileDrawerEl.removeEventListener('hidden.bs.offcanvas', onHidden);
                                target.scrollIntoView({ behavior: 'smooth' });
                            },
                            { once: true },
                        );
                        offcanvas.hide();
                    } else {
                        target.scrollIntoView({ behavior: 'smooth' });
                    }
                });
            };

            mobileLinks.forEach((link) => {
                const href = link.getAttribute('href');
                if (href && href.startsWith('#')) handleMobileScroll(link, href);
            });
            document.querySelectorAll('[data-mobile-close-scroll]').forEach((btn) => {
                handleMobileScroll(btn, btn.getAttribute('data-mobile-close-scroll'));
            });
        });
    })();
</script>
@endPushOnce
