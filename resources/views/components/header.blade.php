<style>
    /* =====================================================================
       SECTION 1: BURGUNDY & BLUSH LUXURY FLOATING NAVBAR
    ===================================================================== */
    .shms-ribbon {
        background-color: var(--shms-blush);
        color: var(--shms-heading);
        font-size: 0.76rem;
        border-bottom: 1px solid var(--shms-border);
    }
    .shms-ribbon a {
        color: var(--shms-primary) !important;
        text-decoration: none !important;
        font-weight: 600;
        transition: color 0.2s ease;
    }
    .shms-ribbon a:hover {
        color: var(--shms-heading) !important;
    }
    .shms-ribbon-dot {
        display: inline-block;
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background-color: var(--shms-primary);
        margin-right: 0.5rem;
        vertical-align: middle;
        box-shadow: 0 0 0 3px rgba(217, 180, 119, 0.38);
    }

    .shms-header {
        position: sticky;
        top: 0;
        z-index: 1040;
        background-color: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-bottom: 1px solid var(--shms-border);
        transition: background-color 0.28s ease, box-shadow 0.28s ease, border-color 0.28s ease;
    }
    .shms-header.is-scrolled {
        background-color: var(--shms-navbar);
        border-bottom-color: rgba(217, 180, 119, 0.55);
        box-shadow: 0 10px 30px rgba(84, 38, 56, 0.08);
    }

    .shms-header-inner {
        min-height: var(--shms-nav-h);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.85rem;
    }

    /* Refined SHMS Monogram Crest + Editorial Wordmark */
    .shms-brand-lockup {
        display: inline-flex;
        align-items: center;
        gap: 0.78rem;
        text-decoration: none !important;
        color: var(--shms-heading) !important;
        flex-shrink: 0;
    }
    .shms-brand-crest {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        background-color: var(--shms-primary);
        border: 1.5px solid var(--shms-champagne);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 4px 12px rgba(142, 41, 72, 0.18);
        transition: transform 0.22s ease, background-color 0.22s ease;
    }
    .shms-brand-lockup:hover .shms-brand-crest {
        background-color: var(--shms-heading);
        transform: translateY(-1px);
    }
    .shms-brand-name {
        font-family: var(--shms-font-serif);
        font-weight: 700;
        font-size: 1.32rem;
        letter-spacing: -0.015em;
        color: var(--shms-heading);
        line-height: 1.05;
        display: block;
    }
    .shms-brand-tagline {
        font-family: var(--shms-font-sans);
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--shms-primary);
        display: block;
        margin-top: 2px;
    }

    /* Centered / Balanced Primary Navigation */
    .shms-nav {
        display: flex;
        align-items: center;
        gap: 0.82rem;
        list-style: none;
        margin: 0;
        padding: 0;
    }
    .shms-nav-item a.shms-nav-link {
        position: relative;
        display: inline-flex;
        align-items: center;
        padding: 0.45rem 0.12rem;
        font-family: var(--shms-font-sans);
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--shms-heading) !important;
        text-decoration: none !important;
        transition: color 0.2s ease;
        white-space: nowrap;
    }
    .shms-nav-item a.shms-nav-link::after {
        content: "";
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        height: 2px;
        border-radius: 2px;
        background: linear-gradient(90deg, var(--shms-primary), var(--shms-champagne));
        transform: scaleX(0);
        transform-origin: center;
        transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .shms-nav-item a.shms-nav-link:hover,
    .shms-nav-item a.shms-nav-link:focus-visible,
    .shms-nav-item a.shms-nav-link.active {
        color: var(--shms-primary) !important;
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
        gap: 0.48rem;
        flex-shrink: 0;
    }
    .shms-icon-btn {
        width: 38px;
        height: 38px;
        border-radius: 8px;
        border: 1px solid var(--shms-border);
        background-color: var(--shms-bg);
        color: var(--shms-heading);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
    }
    .shms-icon-btn:hover,
    .shms-icon-btn:focus-visible {
        background-color: var(--shms-blush);
        border-color: var(--shms-champagne);
        color: var(--shms-primary);
    }
    .shms-login-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.36rem;
        font-family: var(--shms-font-sans);
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--shms-heading);
        background-color: var(--shms-secondary);
        border: 1px solid var(--shms-secondary);
        border-radius: 8px;
        padding: 0.48rem 0.85rem;
        white-space: nowrap;
        transition: background-color 0.2s ease, border-color 0.2s ease, transform 0.2s ease;
    }
    .shms-login-btn:hover,
    .shms-login-btn:focus-visible {
        background-color: var(--shms-secondary-hover);
        border-color: var(--shms-champagne);
        color: var(--shms-heading);
        transform: translateY(-1px);
    }
    .shms-enquiry-cta {
        display: inline-flex;
        align-items: center;
        gap: 0.38rem;
        font-family: var(--shms-font-sans);
        font-size: 0.8rem;
        font-weight: 700;
        color: var(--shms-white) !important;
        text-decoration: none !important;
        background-color: var(--shms-primary);
        border: 1px solid var(--shms-primary);
        border-radius: 8px;
        padding: 0.48rem 0.96rem;
        white-space: nowrap;
        box-shadow: 0 6px 16px rgba(142, 41, 72, 0.22);
        transition: background-color 0.2s ease, border-color 0.2s ease, transform 0.2s ease;
    }
    .shms-enquiry-cta:hover,
    .shms-enquiry-cta:focus-visible {
        background-color: var(--shms-primary-dark);
        border-color: var(--shms-primary-dark);
        color: var(--shms-white) !important;
        transform: translateY(-1px);
    }

    /* Mobile Trigger & Slide-In Offcanvas */
    .shms-burger {
        width: 42px;
        height: 42px;
        border-radius: 8px;
        border: 1px solid var(--shms-border);
        background-color: var(--shms-bg);
        color: var(--shms-primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: background-color 0.2s ease, color 0.2s ease;
    }
    .shms-burger:hover {
        background-color: var(--shms-primary);
        color: var(--shms-white);
    }

    .shms-drawer {
        max-width: 340px;
        background-color: var(--shms-bg) !important;
        color: var(--shms-heading) !important;
        border-left: 3px solid var(--shms-champagne) !important;
    }
    .shms-drawer .offcanvas-header {
        background-color: var(--shms-blush);
        color: var(--shms-heading);
        border-bottom: 2px solid var(--shms-champagne);
        padding: 1.25rem 1.4rem;
    }
    .shms-drawer-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.72rem 0.5rem;
        color: var(--shms-heading) !important;
        text-decoration: none !important;
        font-weight: 600;
        font-size: 0.92rem;
        border-bottom: 1px solid var(--shms-border);
        transition: color 0.2s ease, padding-left 0.2s ease, background-color 0.2s ease;
    }
    .shms-drawer-link:hover,
    .shms-drawer-link.active {
        color: var(--shms-primary) !important;
        background-color: var(--shms-blush);
        padding-left: 0.8rem;
    }
    .shms-drawer-link.active i {
        color: var(--shms-primary);
    }
</style>

{{-- Subtle Luxury Utility Ribbon --}}
<div class="shms-ribbon d-none d-lg-block">
    <div class="container py-2 d-flex justify-content-between align-items-center">
        <div>
            <span class="shms-ribbon-dot" aria-hidden="true"></span>
            <span>Admissions Open &middot; Boutique Student Residence &amp; Hospitality</span>
        </div>
        <div class="d-flex align-items-center gap-4 font-mono-tabular" style="font-size: 0.74rem;">
            <span>Gate Hours 5:30 AM &ndash; 9:30 PM</span>
            <a href="#contact"><i class="bi bi-telephone-fill me-1" style="color: var(--shms-primary);"></i>+91 98765 43210 (Sample Desk)</a>
        </div>
    </div>
</div>

{{-- Floating Sticky White Navbar --}}
<header id="shmsHeader" class="shms-header">
    <div class="container shms-header-inner">
        <a class="shms-brand-lockup" href="{{ route('home') }}#home" aria-label="ABC Student Hostel Home">
            <span class="shms-brand-crest" aria-hidden="true">
                {{-- Refined Architectural Arch & Monogram Crest --}}
                <svg width="24" height="24" viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M5 23.5H23" stroke="#D9B477" stroke-width="1.6" stroke-linecap="round"/>
                    <path d="M7 23.5V12.5C7 8.634 10.134 5.5 14 5.5C17.866 5.5 21 8.634 21 12.5V23.5" stroke="#FFFFFF" stroke-width="1.6"/>
                    <path d="M11 23.5V14C11 12.343 12.343 11 14 11C15.657 11 17 12.343 17 14V23.5" stroke="#D9B477" stroke-width="1.5"/>
                    <circle cx="14" cy="8.2" r="1.1" fill="#D9B477"/>
                </svg>
            </span>
            <span>
                <span class="shms-brand-name">ABC Student Hostel</span>
                <span class="shms-brand-tagline">SHMS &middot; Residence &amp; Care</span>
            </span>
        </a>

        {{-- Primary Navigation in Exact Required Order --}}
        <nav class="d-none d-xl-block" aria-label="Primary Hostel Navigation">
            <ul class="shms-nav">
                <li class="shms-nav-item"><a class="shms-nav-link active" href="#home" data-nav-section="home">Home</a></li>
                <li class="shms-nav-item"><a class="shms-nav-link" href="#about" data-nav-section="about">About</a></li>
                <li class="shms-nav-item"><a class="shms-nav-link" href="#facilities" data-nav-section="facilities">Facilities</a></li>
                <li class="shms-nav-item"><a class="shms-nav-link" href="#rooms" data-nav-section="rooms">Rooms</a></li>
                <li class="shms-nav-item"><a class="shms-nav-link" href="#services" data-nav-section="services">Services</a></li>
                <li class="shms-nav-item"><a class="shms-nav-link" href="#dining" data-nav-section="dining">Dining</a></li>
                <li class="shms-nav-item"><a class="shms-nav-link" href="#admission" data-nav-section="admission">Admission</a></li>
                <li class="shms-nav-item"><a class="shms-nav-link" href="#gallery" data-nav-section="gallery">Gallery</a></li>
                <li class="shms-nav-item"><a class="shms-nav-link" href="#contact" data-nav-section="contact">Contact</a></li>
            </ul>
        </nav>

        <div class="shms-header-ctas d-none d-xl-flex">
            <button
                type="button"
                class="shms-icon-btn"
                data-bs-toggle="modal"
                data-bs-target="#shmsQuickSearchModal"
                aria-label="Search hostel sections, rooms, dining and rules"
                title="Quick Search">
                <i class="bi bi-search"></i>
            </button>
            <button
                type="button"
                class="shms-login-btn"
                data-bs-toggle="modal"
                data-bs-target="#studentPortalModal">
                <i class="bi bi-person-circle"></i>
                <span>Login</span>
            </button>
            <a href="#admission" class="shms-enquiry-cta">
                <span>Book Now</span>
                <i class="bi bi-arrow-up-right"></i>
            </a>
        </div>

        <div class="d-flex d-xl-none align-items-center gap-2">
            <button
                type="button"
                class="shms-icon-btn"
                data-bs-toggle="modal"
                data-bs-target="#shmsQuickSearchModal"
                aria-label="Search hostel sections">
                <i class="bi bi-search"></i>
            </button>
            <button
                class="shms-burger"
                type="button"
                data-bs-toggle="offcanvas"
                data-bs-target="#shmsMobileNav"
                aria-controls="shmsMobileNav"
                aria-label="Open navigation menu">
                <i class="bi bi-list fs-4"></i>
            </button>
        </div>
    </div>
</header>

{{-- Responsive Mobile Navigation Drawer --}}
<div class="offcanvas offcanvas-end shms-drawer" tabindex="-1" id="shmsMobileNav" aria-labelledby="shmsMobileNavLabel">
    <div class="offcanvas-header">
        <div>
            <div class="font-editorial fs-4" id="shmsMobileNavLabel" style="color: var(--shms-heading);">ABC Student Hostel</div>
            <div class="small" style="font-size: 0.74rem; color: var(--shms-primary); font-weight: 600;">
                Student Residence &middot; SHMS
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close navigation menu"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column justify-content-between p-4">
        <div>
            <div class="mb-3 p-2 rounded-2 small" style="background: var(--shms-white); border: 1px solid var(--shms-border);">
                <span class="shms-ribbon-dot"></span>
                <span class="fw-bold" style="color: var(--shms-primary);">Admissions Open</span>
                <span class="d-block mt-1 font-mono-tabular" style="font-size: 0.72rem; color: var(--shms-muted);">Gate Hours: 5:30 AM &ndash; 9:30 PM</span>
            </div>

            <nav aria-label="Mobile Hostel Navigation">
                <a class="shms-drawer-link active" href="#home" data-mobile-nav="home"><span>Home</span><i class="bi bi-arrow-up-right small"></i></a>
                <a class="shms-drawer-link" href="#about" data-mobile-nav="about"><span>About Residence</span><i class="bi bi-arrow-up-right small"></i></a>
                <a class="shms-drawer-link" href="#facilities" data-mobile-nav="facilities"><span>Facilities Explorer</span><i class="bi bi-arrow-up-right small"></i></a>
                <a class="shms-drawer-link" href="#rooms" data-mobile-nav="rooms"><span>Room Discovery</span><i class="bi bi-arrow-up-right small"></i></a>
                <a class="shms-drawer-link" href="#services" data-mobile-nav="services"><span>Residence Services</span><i class="bi bi-arrow-up-right small"></i></a>
                <a class="shms-drawer-link" href="#dining" data-mobile-nav="dining"><span>Dining &amp; Food Menu</span><i class="bi bi-arrow-up-right small"></i></a>
                <a class="shms-drawer-link" href="#admission" data-mobile-nav="admission"><span>Admission &amp; Enquiry</span><i class="bi bi-arrow-up-right small"></i></a>
                <a class="shms-drawer-link" href="#gallery" data-mobile-nav="gallery"><span>Photo Gallery</span><i class="bi bi-arrow-up-right small"></i></a>
                <a class="shms-drawer-link" href="#contact" data-mobile-nav="contact"><span>Contact &amp; Map</span><i class="bi bi-arrow-up-right small"></i></a>
            </nav>
        </div>

        <div class="d-grid gap-2 pt-3 mt-3" style="border-top: 1px solid var(--shms-border);">
            <a href="#admission" class="btn btn-shms-burgundy" data-mobile-close-scroll="#admission">
                <span>Book Now / Apply</span>
                <i class="bi bi-arrow-right"></i>
            </a>
            <button
                type="button"
                class="btn btn-shms-peach"
                data-bs-dismiss="offcanvas"
                data-bs-toggle="modal"
                data-bs-target="#studentPortalModal">
                <i class="bi bi-person-circle"></i>
                <span>Portal Login</span>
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

            /* Exact Homepage Section Order for Scroll-Spy */
            const sectionIds = [
                'home',
                'about',
                'facilities',
                'rooms',
                'services',
                'dining',
                'admission',
                'gallery',
                'contact',
            ];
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
                    { rootMargin: '-22% 0px -62% 0px', threshold: 0.01 },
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
