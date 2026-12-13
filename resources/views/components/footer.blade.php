<style>
    /* =====================================================================
       SECTION 15: HOSPITALITY BRAND FOOTER
    ===================================================================== */
    .shms-footer {
        background-color: var(--shms-obsidian);
        color: rgba(233, 223, 204, 0.78);
        border-top: 1px solid rgba(185, 154, 104, 0.35);
    }

    .shms-footer-cta-band {
        border-bottom: 1px solid rgba(250, 248, 243, 0.1);
        padding: 3.25rem 0;
    }

    .shms-footer-main {
        padding: 4.25rem 0 3.5rem;
        border-bottom: 1px solid rgba(250, 248, 243, 0.09);
    }

    .shms-footer-col-title {
        font-family: var(--shms-font-mono);
        font-size: 0.72rem;
        font-weight: 500;
        letter-spacing: 0.08em;
        color: var(--shms-gold);
        margin-bottom: 1.25rem;
    }

    .shms-footer-nav {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    .shms-footer-nav li + li {
        margin-top: 0.65rem;
    }
    .shms-footer-nav a,
    .shms-footer-nav button {
        background: none;
        border: none;
        padding: 0;
        color: rgba(250, 248, 243, 0.8) !important;
        text-decoration: none !important;
        font-family: var(--shms-font-sans);
        font-size: 0.9rem;
        font-weight: 400;
        cursor: pointer;
        transition: color 0.18s ease;
    }
    .shms-footer-nav a:hover,
    .shms-footer-nav button:hover {
        color: var(--shms-gold) !important;
    }

    .shms-footer-address {
        border-top: 1px solid rgba(250, 248, 243, 0.1);
        padding-top: 1.15rem;
        margin-top: 1.35rem;
        font-size: 0.85rem;
        line-height: 1.65;
        color: rgba(233, 223, 204, 0.75);
    }

    .shms-footer-bottom {
        padding: 1.4rem 0;
        font-size: 0.82rem;
        color: rgba(233, 223, 204, 0.62);
    }
    .shms-footer-legal button {
        background: none;
        border: none;
        padding: 0;
        color: rgba(233, 223, 204, 0.74);
        font-size: 0.82rem;
        transition: color 0.18s ease;
    }
    .shms-footer-legal button:hover {
        color: var(--shms-gold);
    }

    .shms-top-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.4rem 0.8rem;
        border-radius: 2px;
        border: 1px solid rgba(233, 223, 204, 0.2);
        color: var(--shms-soft-white) !important;
        text-decoration: none !important;
        font-family: var(--shms-font-mono);
        font-size: 0.72rem;
        transition: border-color 0.18s ease, color 0.18s ease;
    }
    .shms-top-btn:hover {
        border-color: var(--shms-gold);
        color: var(--shms-gold) !important;
    }
</style>

<footer class="shms-footer" aria-label="Hostel Footer">
    <div class="shms-footer-cta-band">
        <div class="container d-flex flex-column flex-lg-row align-items-lg-end justify-content-between gap-4">
            <div>
                <div class="font-mono-tabular mb-2" style="font-size: 0.74rem; color: var(--shms-gold);">
                    Admissions Desk &middot; Academic Session Intake
                </div>
                <h2 class="font-editorial text-white mb-0" style="font-size: clamp(1.85rem, 2.8vw, 2.5rem); line-height: 1.05;">
                    Plan Your Residence at ABC Student Hostel
                </h2>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="#rooms" class="btn btn-shms-ghost-light">
                    <span>Explore 3D Rooms</span>
                </a>
                <a href="#contact" class="btn btn-shms-copper">
                    <span>Submit Admission Enquiry</span>
                    <i class="bi bi-arrow-up-right"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="shms-footer-main">
        <div class="container">
            <div class="row g-4 g-lg-5">
                <div class="col-lg-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="shms-brand-crest" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M3 24.5H25" stroke="#B99A68" stroke-width="1.4"/>
                                <rect x="5" y="6" width="7" height="18.5" stroke="#FAF8F3" stroke-width="1.4"/>
                                <rect x="16" y="9" width="7" height="15.5" stroke="#FAF8F3" stroke-width="1.4"/>
                                <path d="M12 14.5H16" stroke="#B99A68" stroke-width="1.4"/>
                            </svg>
                        </span>
                        <div>
                            <div class="font-editorial text-white" style="font-size: 1.45rem; line-height: 1.04;">ABC Student Hostel</div>
                            <div class="small" style="font-size: 0.75rem; color: var(--shms-warm-ivory);">
                                Safe &middot; Comfortable &middot; Affordable
                            </div>
                        </div>
                    </div>

                    <p class="mb-0" style="max-width: 360px; font-size: 0.89rem; color: rgba(250, 248, 243, 0.72);">
                        Purpose-managed student accommodation uniting calm residential architecture, four daily meals, and structured Single Hostel Management System (SHMS) administration.
                    </p>

                    <div class="shms-footer-address">
                        <div>Door No. 42, Academic Avenue, Vidya Nagar, Hyderabad – 500001 (Sample)</div>
                        <div class="font-mono-tabular mt-1" style="font-size: 0.78rem; color: var(--shms-warm-ivory);">
                            Gate Hours 5:30 AM – 9:30 PM &middot; admissions@abchostel.example
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-4 col-lg-2 offset-lg-1">
                    <h3 class="shms-footer-col-title">About Hostel</h3>
                    <ul class="shms-footer-nav">
                        <li><a href="#overview">Hostel Profile</a></li>
                        <li><a href="#management">Management</a></li>
                        <li><a href="#contact">Contact</a></li>
                        <li>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#galleryInfoModal">
                                Gallery
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <h3 class="shms-footer-col-title">Quick Links</h3>
                    <ul class="shms-footer-nav">
                        <li><a href="#facilities">Facilities</a></li>
                        <li><a href="#rooms">Rooms</a></li>
                        <li><a href="#food-menu">Food Menu</a></li>
                        <li><a href="#rules">Hostel Rules</a></li>
                    </ul>
                </div>

                <div class="col-12 col-md-4 col-lg-3">
                    <h3 class="shms-footer-col-title">Student Services</h3>
                    <ul class="shms-footer-nav">
                        <li>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#studentPortalModal">
                                Student Login
                            </button>
                        </li>
                        <li><a href="#admission-fees">Payment Information</a></li>
                        <li>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#studentPortalModal">
                                Leave Requests
                            </button>
                        </li>
                        <li>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#studentPortalModal">
                                Complaints
                            </button>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="shms-footer-bottom">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
            <div>
                &copy; {{ date('Y') }} <strong class="text-white fw-medium">ABC Student Hostel</strong> &middot; Single Hostel Management System (SHMS)
            </div>
            <div class="d-flex flex-wrap align-items-center gap-3 shms-footer-legal">
                <button type="button" data-bs-toggle="modal" data-bs-target="#privacyPolicyModal">Privacy Policy</button>
                <span aria-hidden="true">&middot;</span>
                <button type="button" data-bs-toggle="modal" data-bs-target="#termsModal">Terms &amp; Conditions</button>
                <a href="#home" class="shms-top-btn ms-md-2" id="shmsBackToTop" aria-label="Back to top">
                    <i class="bi bi-arrow-up"></i> Top
                </a>
            </div>
        </div>
    </div>
</footer>

{{-- Gallery Info Modal --}}
<div class="modal fade shms-modal" id="galleryInfoModal" tabindex="-1" aria-labelledby="galleryInfoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-editorial fs-3 mb-0" id="galleryInfoModalLabel">3D Architectural Tour &amp; Campus Visits</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body small" style="color: var(--shms-muted);">
                <p class="mb-2">
                    This public residence portal presents ABC Student Hostel through real-time interactive 3D environments—covering the four-storey exterior, individual campus facilities, and all four room categories—without stock or promotional photography.
                </p>
                <p class="mb-0">
                    Students and parents are welcome to tour the residence in person during office hours (<strong>Monday – Saturday, 9:00 AM – 6:00 PM</strong>) by submitting an admission enquiry.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-shms-outline btn-sm" data-bs-dismiss="modal">Close</button>
                <a href="#contact" class="btn btn-shms-copper btn-sm" data-bs-dismiss="modal" onclick="document.getElementById('contact')?.scrollIntoView({behavior:'smooth'});">Schedule a Visit</a>
            </div>
        </div>
    </div>
</div>

{{-- Privacy Policy Modal --}}
<div class="modal fade shms-modal" id="privacyPolicyModal" tabindex="-1" aria-labelledby="privacyPolicyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-editorial fs-3 mb-0" id="privacyPolicyModalLabel">Privacy Policy</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body small" style="color: var(--shms-muted);">
                <p><strong style="color: var(--shms-obsidian);">Data Collection &amp; Purpose:</strong> Details submitted through the Admission Enquiry form (student name, phone number, email, course or occupation, and preferred room type) are used solely to respond to admission enquiries and confirm bed availability.</p>
                <p><strong style="color: var(--shms-obsidian);">Access Control:</strong> Student identity documents and resident records are restricted to authorised hostel administrators within SHMS.</p>
                <p class="mb-0"><strong style="color: var(--shms-obsidian);">Public Directory Privacy:</strong> Only staff designations and official desk contacts approved for public display appear on this website.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-shms-navy btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- Terms & Conditions Modal --}}
<div class="modal fade shms-modal" id="termsModal" tabindex="-1" aria-labelledby="termsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-editorial fs-3 mb-0" id="termsModalLabel">Terms &amp; Conditions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body small" style="color: var(--shms-muted);">
                <p><strong style="color: var(--shms-obsidian);">Illustrative Demonstration Records:</strong> Monthly room tariffs, occupancy counts, weekly dining menus, and sample notices displayed on this public page are clearly marked demonstration data pending live MySQL module integration.</p>
                <p><strong style="color: var(--shms-obsidian);">Admission Confirmation:</strong> Submitting an online enquiry does not automatically reserve a bed. Allocation is completed after document verification, vacant-bed confirmation, and fee payment.</p>
                <p class="mb-0"><strong style="color: var(--shms-obsidian);">Resident Conduct:</strong> Admitted students agree to observe published gate timings, quiet study hours, dining windows, and visitor registration rules.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-shms-navy btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@pushOnce('scripts')
<script>
    (function () {
        document.addEventListener('DOMContentLoaded', function () {
            const backToTop = document.getElementById('shmsBackToTop');
            if (backToTop) {
                backToTop.addEventListener('click', function (e) {
                    e.preventDefault();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                });
            }
        });
    })();
</script>
@endPushOnce
