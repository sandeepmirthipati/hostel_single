@props(['socialLinks' => [], 'visitorStats' => null, 'appSettings' => null])
@php
    $publicAppSettings = is_array($appSettings)
        ? $appSettings
        : app(\App\Services\ApplicationSettingsService::class)->all();
@endphp

<style>
    /* =====================================================================
       SECTION 15: SEPARATE WARM-IVORY LUXURY FOOTER + LEFT ARCH ILLUSTRATION
    ===================================================================== */
    .shms-footer {
        position: relative;
        background-color: var(--shms-bg);
        color: var(--shms-heading);
        border-top: 2px solid var(--shms-champagne);
        overflow: hidden;
    }

    .shms-footer-arch-bg {
        position: absolute;
        left: -24px;
        bottom: 44px;
        width: 240px;
        height: 290px;
        pointer-events: none;
        opacity: 0.45;
        z-index: 0;
    }

    .shms-footer-main {
        position: relative;
        z-index: 1;
        padding: 3.65rem 0 2.9rem;
        border-bottom: 1px solid var(--shms-border);
    }

    .shms-footer-col-title {
        font-family: var(--shms-font-sans);
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.14em;
        color: var(--shms-primary);
        margin-bottom: 1.05rem;
    }

    .shms-footer-nav {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    .shms-footer-nav li + li {
        margin-top: 0.58rem;
    }
    .shms-footer-nav a,
    .shms-footer-nav button {
        display: inline-block;
        background: none;
        border: none;
        padding: 0;
        color: var(--shms-heading) !important;
        text-decoration: none !important;
        font-family: var(--shms-font-sans);
        font-size: 0.89rem;
        font-weight: 500;
        line-height: 1.45;
        cursor: pointer;
        transition: color 0.22s ease, transform 0.22s ease;
    }
    .shms-footer-nav a:hover,
    .shms-footer-nav a:focus-visible,
    .shms-footer-nav button:hover,
    .shms-footer-nav button:focus-visible {
        color: var(--shms-primary) !important;
        transform: translateX(3px);
    }

    .shms-footer-contact-link {
        color: var(--shms-heading) !important;
        text-decoration: none !important;
        transition: color 0.2s ease;
    }
    .shms-footer-contact-link:hover,
    .shms-footer-contact-link:focus-visible {
        color: var(--shms-primary) !important;
    }

    .shms-social-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.55rem;
        margin-top: 1.15rem;
    }
    .shms-social-link {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background-color: var(--shms-white);
        border: 1px solid var(--shms-border);
        color: var(--shms-primary) !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.92rem;
        transition: background-color 0.22s ease, border-color 0.22s ease, color 0.22s ease, transform 0.22s ease, box-shadow 0.22s ease;
    }
    .shms-social-link:hover,
    .shms-social-link:focus-visible {
        background-color: var(--shms-secondary);
        border-color: var(--shms-champagne);
        color: var(--shms-heading) !important;
        transform: translateY(-2px);
        box-shadow: 0 6px 14px rgba(84, 38, 56, 0.1);
    }

    .shms-footer-bottom {
        position: relative;
        z-index: 1;
        background-color: var(--shms-blush);
        padding: 1.15rem 0;
        font-size: 0.82rem;
        color: var(--shms-muted);
    }
    .shms-footer-legal button {
        background: none;
        border: none;
        padding: 0;
        color: var(--shms-heading);
        font-size: 0.82rem;
        font-weight: 600;
        transition: color 0.2s ease;
    }
    .shms-footer-legal button:hover,
    .shms-footer-legal button:focus-visible {
        color: var(--shms-primary);
    }

    .shms-visitor-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.3rem 0.85rem 0.3rem 0.38rem;
        border-radius: 999px;
        background-color: var(--shms-white);
        border: 1px solid var(--shms-border);
        box-shadow: 0 2px 10px rgba(84, 38, 56, 0.05);
        color: var(--shms-muted);
        font-size: 0.77rem;
        line-height: 1.2;
        white-space: nowrap;
        transition: border-color 0.22s ease, box-shadow 0.22s ease;
    }
    .shms-visitor-pill:hover {
        border-color: var(--shms-champagne);
        box-shadow: 0 4px 14px rgba(84, 38, 56, 0.08);
    }
    .shms-visitor-icon {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background-color: var(--shms-blush);
        border: 1px solid rgba(217, 180, 119, 0.55);
        color: var(--shms-primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.74rem;
        flex-shrink: 0;
    }
    .shms-visitor-label {
        font-weight: 500;
        color: var(--shms-muted);
    }
    .shms-visitor-num {
        color: var(--shms-heading);
        font-weight: 700;
    }
    .shms-visitor-unavailable {
        color: var(--shms-subtle);
        font-weight: 600;
    }

    @media (min-width: 992px) and (max-width: 1460px) {
        .shms-footer-legal {
            padding-right: 3.5rem;
        }
    }

    /* ---- Premium dark treatment (Deep Wine + Champagne Gold + Ivory/Blush text) ---- */
    .shms-footer {
        background: linear-gradient(180deg, #542638 0%, #3F1B2B 100%);
        color: var(--shms-bg);
        border-top: 3px solid var(--shms-champagne);
    }
    .shms-footer-arch-bg { opacity: 0.22; }
    .shms-footer-main { border-bottom: 1px solid rgba(217, 180, 119, 0.35); }
    .shms-footer-col-title {
        color: var(--shms-champagne);
        padding-bottom: 0.6rem;
        border-bottom: 1px solid rgba(217, 180, 119, 0.3);
        display: inline-block;
        min-width: 6.5rem;
    }
    .shms-footer-nav a,
    .shms-footer-nav button { color: rgba(255, 249, 245, 0.9) !important; }
    .shms-footer-nav a:hover,
    .shms-footer-nav a:focus-visible,
    .shms-footer-nav button:hover,
    .shms-footer-nav button:focus-visible { color: var(--shms-champagne) !important; }
    .shms-footer a:focus-visible,
    .shms-footer button:focus-visible {
        outline: 2px solid var(--shms-champagne);
        outline-offset: 3px;
        border-radius: 4px;
    }
    .shms-footer-contact-link { color: var(--shms-bg) !important; }
    .shms-footer-contact-link:hover,
    .shms-footer-contact-link:focus-visible { color: var(--shms-champagne) !important; }
    .shms-footer-contact {
        padding-top: 1rem;
        border-top: 1px solid rgba(217, 180, 119, 0.28);
        max-width: 345px;
    }
    .shms-social-link {
        background-color: rgba(255, 249, 245, 0.06);
        border-color: rgba(217, 180, 119, 0.5);
        color: var(--shms-champagne) !important;
    }
    .shms-social-link:hover,
    .shms-social-link:focus-visible {
        background-color: var(--shms-champagne);
        border-color: var(--shms-champagne);
        color: #3F1B2B !important;
        box-shadow: 0 6px 14px rgba(0, 0, 0, 0.25);
    }
    .shms-footer-bottom {
        background-color: #34121F;
        color: rgba(252, 235, 231, 0.78);
    }
    .shms-footer-legal button { color: rgba(255, 249, 245, 0.9); }
    .shms-footer-legal button:hover,
    .shms-footer-legal button:focus-visible { color: var(--shms-champagne); }
    .shms-visitor-pill {
        background-color: rgba(255, 249, 245, 0.06);
        border-color: rgba(217, 180, 119, 0.4);
        box-shadow: none;
        color: rgba(252, 235, 231, 0.78);
    }
    .shms-visitor-label { color: rgba(252, 235, 231, 0.78); }
    .shms-visitor-num { color: var(--shms-champagne); }
    .shms-visitor-unavailable { color: rgba(252, 235, 231, 0.6); }
    .shms-visitor-icon { background-color: rgba(217, 180, 119, 0.14); color: var(--shms-champagne); }
    @media (min-width: 992px) {
        .shms-footer-navzone { border-left: 1px solid rgba(217, 180, 119, 0.28); padding-left: 2.25rem !important; }
        .shms-footer-navcol + .shms-footer-navcol { border-left: 1px solid rgba(217, 180, 119, 0.14); padding-left: 1.5rem; }
    }

    @media (prefers-reduced-motion: reduce) {
        .shms-footer-nav a,
        .shms-footer-nav button,
        .shms-social-link {
            transition: none;
        }
        .shms-footer-nav a:hover,
        .shms-footer-nav button:hover,
        .shms-social-link:hover {
            transform: none;
        }
    }
</style>

<footer class="shms-footer" aria-label="Hostel Footer">
    {{-- Delicate Architectural Illustration on Left --}}
    <svg class="shms-footer-arch-bg d-none d-lg-block" viewBox="0 0 240 290" fill="none" aria-hidden="true">
        <path d="M18 282V112C18 55 64 10 120 10C176 10 222 55 222 112V282" stroke="#D9B477" stroke-width="1.2"/>
        <path d="M46 282V124C46 82 79 48 120 48C161 48 194 82 194 124V282" stroke="#EBDAD5" stroke-width="1.1"/>
        <path d="M78 282V144C78 120 97 100 120 100C143 100 162 120 162 144V282" stroke="#D9B477" stroke-width="1"/>
        <line x1="10" y1="282" x2="230" y2="282" stroke="#D9B477" stroke-width="1"/>
    </svg>

    <div class="shms-footer-main">
        <div class="container">
            <div class="row g-4 g-lg-5 align-items-start" data-shms-stagger-group>
                {{-- Column 1: Brand --}}
                <div class="col-lg-4 pe-lg-3" data-shms-stagger-item>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="shms-brand-crest" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M5 23.5H23" stroke="#D9B477" stroke-width="1.6" stroke-linecap="round"/>
                                <path d="M7 23.5V12.5C7 8.634 10.134 5.5 14 5.5C17.866 5.5 21 8.634 21 12.5V23.5" stroke="#FFFFFF" stroke-width="1.6"/>
                                <path d="M11 23.5V14C11 12.343 12.343 11 14 11C15.657 11 17 12.343 17 14V23.5" stroke="#D9B477" stroke-width="1.5"/>
                                <circle cx="14" cy="8.2" r="1.1" fill="#D9B477"/>
                            </svg>
                        </span>
                        <div>
                            <div class="font-editorial" style="font-size: 1.54rem; line-height: 1.05; color: var(--shms-bg);">{{ config('hostel.name') }}</div>
                            <div class="small" style="font-size: 0.7rem; color: var(--shms-champagne); font-weight: 700; letter-spacing: 0.09em; text-transform: uppercase;">
                                {{ config('hostel.tagline') }}
                            </div>
                        </div>
                    </div>

                    <p class="mb-3" style="max-width: 345px; font-size: 0.89rem; line-height: 1.6; color: rgba(252, 235, 231, 0.82);">
                        A thoughtfully managed student residence designed around comfortable living, supportive services and a welcoming community.
                    </p>

                    <div class="small d-grid gap-2 shms-footer-contact" style="color: var(--shms-bg);">
                        <div>
                            <i class="bi bi-telephone me-2" style="color: var(--shms-champagne);"></i>
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', config('hostel.contact.phone')) }}" class="shms-footer-contact-link">{{ config('hostel.contact.phone') }}</a>
                            <span style="color: rgba(252, 235, 231, 0.62);"> (Sample Desk)</span>
                        </div>
                        <div>
                            <i class="bi bi-envelope me-2" style="color: var(--shms-champagne);"></i>
                            <a href="mailto:{{ config('hostel.contact.email') }}" class="shms-footer-contact-link">{{ config('hostel.contact.email') }}</a>
                        </div>
                    </div>

                    @if(!empty($socialLinks))
                        <div class="shms-social-row" aria-label="Official Social Channels">
                            @foreach($socialLinks as $social)
                                <a
                                    href="{{ $social['url'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="shms-social-link"
                                    aria-label="{{ $social['label'] }}"
                                    title="{{ $social['label'] }}">
                                    <i class="bi {{ $social['icon'] }}" aria-hidden="true"></i>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Columns 2-4: Evenly Aligned Navigation Columns --}}
                <div class="col-lg-7 offset-lg-1 pt-lg-1 shms-footer-navzone" data-shms-stagger-item>
                    <div class="row g-4">
                        {{-- Column 2: Explore --}}
                        <div class="col-6 col-sm-4 shms-footer-navcol">
                            <h3 class="shms-footer-col-title">Explore</h3>
                            <ul class="shms-footer-nav">
                                <li><a href="#about">About Residence</a></li>
                                <li><a href="#facilities">Facilities</a></li>
                                <li><a href="#rooms">Room Categories</a></li>
                                <li><a href="#services">Services</a></li>
                                @if($publicAppSettings['public_gallery_enabled'] ?? true)
                                    <li><a href="#gallery">Gallery</a></li>
                                @endif
                            </ul>
                        </div>

                        {{-- Column 3: Information --}}
                        <div class="col-6 col-sm-4 shms-footer-navcol">
                            <h3 class="shms-footer-col-title">Information</h3>
                            <ul class="shms-footer-nav">
                                <li><a href="#admission">Admission &amp; Fees</a></li>
                                <li><a href="#dining">Dining</a></li>
                                <li><a href="#policies">Timings &amp; Rules</a></li>
                                @if($publicAppSettings['public_faq_enabled'] ?? true)
                                    <li><a href="#faq">Resident FAQ</a></li>
                                @endif
                                <li><a href="#contact">Contact &amp; Location</a></li>
                            </ul>
                        </div>

                        {{-- Column 4: Support --}}
                        <div class="col-12 col-sm-4 shms-footer-navcol">
                            <h3 class="shms-footer-col-title">Support</h3>
                            <ul class="shms-footer-nav">
                                <li>
                                    <button type="button" data-bs-toggle="modal" data-bs-target="#studentPortalModal">
                                        Portal Sign In
                                    </button>
                                </li>
                                <li>
                                    <button type="button" data-bs-toggle="modal" data-bs-target="#studentPortalModal">
                                        Student Support
                                    </button>
                                </li>
                                <li><a href="#contact">General Enquiry</a></li>
                                <li><a href="#admission">Apply for Admission</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @php
        $visitorAvailable = is_array($visitorStats) && ($visitorStats['available'] ?? false) === true && isset($visitorStats['count']);
        $visitorCount = $visitorAvailable ? (int) $visitorStats['count'] : null;
        $visitorLabel = is_array($visitorStats) && !empty($visitorStats['label']) ? $visitorStats['label'] : 'Recorded Visits';
        $visitorDescription = is_array($visitorStats) && !empty($visitorStats['description'])
            ? $visitorStats['description']
            : 'Database-recorded daily visits (refreshes & bots excluded)';
    @endphp

    <div class="shms-footer-bottom">
        <div class="container d-flex flex-column flex-lg-row justify-content-between align-items-center gap-3">
            <div class="text-center text-lg-start">
                &copy; {{ date('Y') }} <strong style="color: var(--shms-champagne);">{{ config('hostel.name') }}</strong>
                <span class="mx-1" aria-hidden="true">&middot;</span>
                <span>Single Hostel Management System (SHMS)</span>
            </div>

            @if($publicAppSettings['public_visitor_counter_enabled'] ?? true)
                <div
                    class="shms-visitor-pill"
                    id="shmsFooterVisitorBadge"
                    title="{{ $visitorDescription }}"
                    aria-label="{{ $visitorAvailable ? ($visitorLabel . ': ' . number_format($visitorCount)) : ($visitorLabel . ': Temporarily unavailable') }}">
                    <span class="shms-visitor-icon" aria-hidden="true">
                        <i class="bi bi-people-fill"></i>
                    </span>
                    <span class="shms-visitor-label">{{ $visitorLabel }}:</span>
                    @if($visitorAvailable)
                        <span
                            id="shmsFooterVisitorCount"
                            class="shms-visitor-num font-mono-tabular"
                            data-visitor-target="{{ $visitorCount }}">{{ number_format($visitorCount) }}</span>
                    @else
                        <span id="shmsFooterVisitorCount" class="shms-visitor-unavailable">Unavailable</span>
                    @endif
                </div>
            @endif

            <div class="d-flex flex-wrap align-items-center justify-content-center gap-3 shms-footer-legal">
                <button type="button" data-bs-toggle="modal" data-bs-target="#privacyPolicyModal">Privacy Policy</button>
                <span aria-hidden="true">&middot;</span>
                <button type="button" data-bs-toggle="modal" data-bs-target="#termsModal">Terms &amp; Conditions</button>
            </div>
        </div>
    </div>
</footer>

{{-- Privacy Policy Modal --}}
<div class="modal fade shms-modal" id="privacyPolicyModal" tabindex="-1" aria-labelledby="privacyPolicyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-editorial fs-3 mb-0" id="privacyPolicyModalLabel" style="color: var(--shms-heading);">Privacy Policy</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body small shms-justify" style="color: var(--shms-muted);">
                <p><strong style="color: var(--shms-heading);">Data Collection &amp; Purpose:</strong> Details submitted through the Admission Enquiry form (student name, phone number, email, course or occupation, and preferred room type) are used solely to respond to admission enquiries and confirm bed availability.</p>
                <p><strong style="color: var(--shms-heading);">Access Control:</strong> Student identity documents and resident records are restricted to authorised hostel administrators within SHMS.</p>
                <p class="mb-0"><strong style="color: var(--shms-heading);">Public Directory Privacy:</strong> Only staff designations and official desk contacts approved for public display appear on this website.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-shms-burgundy btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- Terms & Conditions Modal --}}
<div class="modal fade shms-modal" id="termsModal" tabindex="-1" aria-labelledby="termsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-editorial fs-3 mb-0" id="termsModalLabel" style="color: var(--shms-heading);">Terms &amp; Conditions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body small shms-justify" style="color: var(--shms-muted);">
                <p><strong style="color: var(--shms-heading);">Illustrative Demonstration Records:</strong> Monthly room tariffs, occupancy counts, weekly dining menus, architectural visuals, and sample notices displayed on this public page are clearly marked demonstration data pending live MySQL module integration.</p>
                <p><strong style="color: var(--shms-heading);">Admission Confirmation:</strong> Submitting an online enquiry does not automatically reserve a bed. Allocation is completed after document verification, vacant-bed confirmation, and fee payment.</p>
                <p class="mb-0"><strong style="color: var(--shms-heading);">Resident Conduct:</strong> Admitted students agree to observe published gate timings, quiet study hours, dining windows, and visitor registration rules.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-shms-burgundy btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
