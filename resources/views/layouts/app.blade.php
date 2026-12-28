<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#8E2948">
    <meta name="description" content="@yield('meta_description', 'ABC Student Hostel — Boutique student residence uniting sunlit rooms, curated dining, silent study spaces, and transparent SHMS administration.')">

    <title>@yield('title', 'ABC Student Hostel | Single Hostel Management System (SHMS)')</title>

    {{-- Vite Self-Hosted Design System (Cormorant Garamond, Manrope, Bootstrap 5.3, Icons, Alpine & GSAP) --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>
<body>
    @php
        $publicAppSettings = isset($appSettings) && is_array($appSettings)
            ? $appSettings
            : app(\App\Services\ApplicationSettingsService::class)->all();
        $showPublicBanner = !empty($publicAppSettings['public_banner_enabled'])
            && (trim((string) ($publicAppSettings['public_banner_title'] ?? '')) !== ''
                || trim((string) ($publicAppSettings['public_banner_message'] ?? '')) !== '');
        $bannerTone = (string) ($publicAppSettings['public_banner_style'] ?? 'info');
        $bannerStyleAttr = match ($bannerTone) {
            'highlight' => 'background-color: #FDF9EE; border-bottom: 1.5px solid var(--shms-champagne); color: var(--shms-heading);',
            'warning' => 'background-color: #FDF2F4; border-bottom: 1.5px solid var(--shms-primary); color: var(--shms-heading);',
            default => 'background-color: var(--shms-blush); border-bottom: 1.5px solid var(--shms-champagne); color: var(--shms-heading);',
        };
    @endphp
    <a href="#main-content" class="skip-link">Skip to main content</a>

    {{-- Section 1: Floating Luxury Header & Navigation --}}
    <x-header :app-settings="$publicAppSettings" />

    @if($showPublicBanner)
        <section id="shmsPublicNoticeBanner" aria-label="Official Residence Notice" style="{{ $bannerStyleAttr }}">
            <div class="container py-2">
                <div class="d-flex flex-wrap align-items-center gap-2 small">
                    <span class="badge font-mono-tabular" style="background-color: var(--shms-primary); color: var(--shms-white);">
                        <i class="bi bi-megaphone-fill me-1" aria-hidden="true"></i>Notice
                    </span>
                    @if(trim((string) ($publicAppSettings['public_banner_title'] ?? '')) !== '')
                        <strong style="color: var(--shms-heading);">{{ $publicAppSettings['public_banner_title'] }}:</strong>
                    @endif
                    <span style="color: var(--shms-muted);">{{ $publicAppSettings['public_banner_message'] }}</span>
                </div>
            </div>
        </section>
    @endif

    {{-- Main Page Content --}}
    <main id="main-content">
        @yield('content')
    </main>

    {{-- Section 15: Separate Warm-Ivory Luxury Footer --}}
    <x-footer :social-links="$socialLinks ?? []" :visitor-stats="$visitorStats ?? null" :app-settings="$publicAppSettings" />

    {{-- Floating Scroll-to-Top Control (Burgundy + Champagne Ring) --}}
    <button
        type="button"
        id="shmsFloatingTopBtn"
        class="shms-scroll-top"
        aria-label="Scroll back to top"
        title="Back to top">
        <svg class="shms-scroll-top-ring" viewBox="0 0 50 50" aria-hidden="true">
            <circle class="shms-scroll-top-track" cx="25" cy="25" r="22"></circle>
            <circle class="shms-scroll-top-progress" id="shmsScrollProgressRing" cx="25" cy="25" r="22"></circle>
        </svg>
        <i class="bi bi-arrow-up" aria-hidden="true"></i>
    </button>

    {{-- Functional Quick Section & Keyword Search Modal --}}
    <div class="modal fade shms-modal" id="shmsQuickSearchModal" tabindex="-1" aria-labelledby="shmsQuickSearchLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" x-data="shmsQuickSearch()">
                <div class="modal-header">
                    <div>
                        <div class="font-mono-tabular mb-1" style="font-size: 0.7rem; color: var(--shms-primary); letter-spacing: 0.1em; text-transform: uppercase;">
                            Residence Directory
                        </div>
                        <h5 class="modal-title font-editorial fs-3 mb-0" id="shmsQuickSearchLabel">Find Rooms, Facilities &amp; Info</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="input-group mb-3">
                        <span class="input-group-text" style="background: var(--shms-bg); border-color: var(--shms-border); color: var(--shms-primary);">
                            <i class="bi bi-search"></i>
                        </span>
                        <input
                            type="search"
                            class="form-control"
                            placeholder="Search rooms, Wi-Fi, veg menu, gate timings, rules..."
                            x-model="query"
                            aria-label="Search residence sections">
                    </div>

                    <div class="d-grid gap-2" style="max-height: 290px; overflow-y: auto;">
                        <template x-for="item in results" :key="item.href + '-' + item.title">
                            <button
                                type="button"
                                class="text-start p-2.5 px-3 py-2 rounded-2 d-flex justify-content-between align-items-center"
                                style="background: var(--shms-bg); border: 1px solid var(--shms-border); color: var(--shms-heading); transition: background-color 0.18s ease;"
                                @mouseenter="$el.style.backgroundColor='var(--shms-blush)'"
                                @mouseleave="$el.style.backgroundColor='var(--shms-bg)'"
                                @click="goTo(item.href)">
                                <span>
                                    <span class="d-block fw-bold small" x-text="item.title"></span>
                                    <span class="d-block" style="font-size: 0.76rem; color: var(--shms-muted);" x-text="item.subtitle"></span>
                                </span>
                                <i class="bi bi-arrow-up-right" style="color: var(--shms-primary);"></i>
                            </button>
                        </template>
                        <div class="text-center py-3 small" style="color: var(--shms-muted);" x-show="results.length === 0" x-cloak>
                            No matching section found. Try "Single", "Dining", "Timings", or "Admission".
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Preserved Review 1 Role-Based Portal Login Modal (Compact Luxury Proportions, 100% Auth Logic Preserved) --}}
    <div class="modal fade shms-modal" id="studentPortalModal" tabindex="-1" aria-labelledby="studentPortalModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered shms-portal-dialog">
            <div
                class="modal-content overflow-hidden"
                x-data="shmsRoleLoginModal({
                    initialRole: @js(old('selected_role', '')),
                    initialEmail: @js(old('email', '')),
                    authUser: @js(auth()->check() ? ['name' => auth()->user()->name, 'email' => auth()->user()->email, 'role' => auth()->user()->role] : null)
                })">
                <div class="modal-header" style="background-color: var(--shms-blush); border-bottom: 1.5px solid var(--shms-champagne); padding: 1.15rem 1.4rem;">
                    <div>
                        <div class="font-mono-tabular mb-1" style="font-size: 0.68rem; color: var(--shms-primary); letter-spacing: 0.12em; text-transform: uppercase;">
                            SHMS Portal
                        </div>
                        <h5 class="modal-title font-editorial fs-3 mb-0" id="studentPortalModalLabel" style="color: var(--shms-heading); line-height: 1.1;">
                            <span x-show="!selectedRole && !authUser">Select Your Portal</span>
                            <span x-show="selectedRole && !authUser" x-cloak x-text="currentRoleMeta.title + ' Sign In'"></span>
                            <span x-show="authUser" x-cloak>Authenticated Session</span>
                        </h5>
                        <p class="small mb-0 mt-1" style="font-size: 0.78rem; color: var(--shms-muted);" x-show="!selectedRole && !authUser">
                            Choose your account role to continue to sign in.
                        </p>
                    </div>
                    <button type="button" class="btn-close align-self-start" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body" style="padding: 1.25rem 1.4rem; background-color: var(--shms-bg); color: var(--shms-heading);">
                    {{-- Authenticated Session State --}}
                    <template x-if="authUser">
                        <div>
                            <div class="p-3 mb-3 rounded-2" style="background-color: var(--shms-white); border: 1px solid var(--shms-border); border-left: 3px solid var(--shms-primary);">
                                <div class="fw-bold small mb-1" style="color: var(--shms-primary);" x-text="'Signed in as ' + authUser.name + ' (' + roleLabel(authUser.role) + ')'"></div>
                                <div class="small" style="color: var(--shms-muted); font-size: 0.8rem;">
                                    Your session and database role are verified. Phase 2 management modules are queued next.
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a :href="portalDestination(authUser.role)" class="btn btn-shms-burgundy btn-sm">Open Portal</a>
                                <a href="{{ route('password.change') }}" class="btn btn-shms-outline btn-sm">Change Password</a>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-shms-peach btn-sm">Sign Out</button>
                                </form>
                            </div>
                        </div>
                    </template>

                    {{-- Step 1: Compact Four Role Selection Cards --}}
                    <div x-show="!authUser && !selectedRole">
                        <div class="shms-role-grid">
                            <template x-for="role in roles" :key="role.key">
                                <button
                                    type="button"
                                    class="shms-role-card"
                                    @click="chooseRole(role.key)">
                                    <span class="shms-role-icon" aria-hidden="true">
                                        <i class="bi" :class="role.icon"></i>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="d-block fw-bold mb-0.5" style="color: var(--shms-heading); font-size: 0.88rem;" x-text="role.title"></span>
                                        <span class="d-block" style="color: var(--shms-muted); font-size: 0.75rem; line-height: 1.38;" x-text="role.description"></span>
                                    </span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Step 2: Role-Specific Login Form --}}
                    <div x-show="!authUser && selectedRole" x-cloak>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3" style="border-bottom: 1px solid var(--shms-border);">
                            <div class="d-flex align-items-center gap-2">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-2" style="width: 34px; height: 34px; background-color: var(--shms-primary); color: #FFFFFF;">
                                    <i class="bi" :class="currentRoleMeta.icon"></i>
                                </span>
                                <div>
                                    <div class="fw-bold small" style="color: var(--shms-heading);" x-text="currentRoleMeta.title"></div>
                                    <div style="font-size: 0.76rem; color: var(--shms-muted);" x-text="currentRoleMeta.description"></div>
                                </div>
                            </div>
                            <button type="button" class="btn btn-shms-outline btn-sm" @click="backToRoles()">
                                <i class="bi bi-arrow-left"></i>
                                <span>Back to role selection</span>
                            </button>
                        </div>

                        <div class="alert alert-danger small mb-3" role="alert" x-show="errorMessage" x-cloak>
                            <i class="bi bi-exclamation-circle me-1"></i>
                            <span x-text="errorMessage"></span>
                        </div>

                        <form @submit.prevent="submitLogin($event)" novalidate>
                            <input type="hidden" name="selected_role" :value="selectedRole">

                            <div class="mb-3">
                                <label for="shmsLoginEmail" class="form-label small fw-bold" style="color: var(--shms-heading);">Email Address</label>
                                <input
                                    id="shmsLoginEmail"
                                    type="email"
                                    name="email"
                                    class="form-control"
                                    x-model="email"
                                    placeholder="name@abchostel.example"
                                    required
                                    autocomplete="username">
                            </div>

                            <div class="mb-3">
                                <label for="shmsLoginPassword" class="form-label small fw-bold" style="color: var(--shms-heading);">Password</label>
                                <div class="input-group">
                                    <input
                                        id="shmsLoginPassword"
                                        :type="showPassword ? 'text' : 'password'"
                                        name="password"
                                        class="form-control"
                                        x-model="password"
                                        placeholder="Enter your password"
                                        required
                                        autocomplete="current-password">
                                    <button
                                        type="button"
                                        class="btn btn-shms-outline"
                                        :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                        @click="showPassword = !showPassword">
                                        <i class="bi" :class="showPassword ? 'bi-eye-slash' : 'bi-eye'"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="shmsLoginRemember" x-model="remember">
                                    <label class="form-check-label small" for="shmsLoginRemember" style="color: var(--shms-heading);">Remember me</label>
                                </div>
                                <a href="{{ route('password.request') }}" class="small fw-semibold" style="color: var(--shms-primary); text-decoration: underline;">
                                    Forgot password?
                                </a>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-shms-burgundy" :disabled="submitting">
                                    <span x-show="!submitting" x-text="'Sign In as ' + currentRoleMeta.title"></span>
                                    <span x-show="submitting" x-cloak>
                                        <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                                        Verifying...
                                    </span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="modal-footer">
                    <span class="small me-auto" style="color: var(--shms-muted);">
                        Applying for admission? <a href="{{ route('home') }}#admission" data-bs-dismiss="modal" style="color: var(--shms-primary); font-weight: 700; text-decoration: underline;" onclick="document.getElementById('admission')?.scrollIntoView({behavior:'smooth'});">Apply for Admission</a>
                    </span>
                    <button type="button" class="btn btn-shms-outline btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function shmsQuickSearch() {
            const index = [
                { title: 'About Our Residence', subtitle: 'Hostel overview, architectural profile & pillars', href: '#about' },
                { title: 'Hostel Facilities Explorer', subtitle: 'Accommodation, Dining, Wi-Fi, Security, Study, Laundry', href: '#facilities' },
                { title: 'Room Categories & Comparison', subtitle: 'Single Sharing, Double Sharing, Triple Sharing, Dormitory', href: '#rooms' },
                { title: 'Residence Services', subtitle: 'Supervised campus living, power backup, RO water & housekeeping', href: '#services' },
                { title: 'Weekly Food Menu (Veg & Non-Veg)', subtitle: 'Monday to Sunday breakfast, lunch, snacks & dinner', href: '#dining' },
                { title: 'Admission & Online Enquiry', subtitle: 'Admission steps, fee heads, documents & application form', href: '#admission' },
                @if($publicAppSettings['public_gallery_enabled'] ?? true)
                { title: 'Editorial Photo Gallery', subtitle: 'Residence interiors, rooms & study spaces in full-screen lightbox', href: '#gallery' },
                @endif
                { title: 'Timings & Hostel Rules', subtitle: 'Gate hours (5:30 AM – 9:30 PM), quiet study & visitor policies', href: '#policies' },
                @if($publicAppSettings['public_announcements_enabled'] ?? true)
                { title: 'Announcements & Notices', subtitle: 'Latest sample hostel circulars & intake updates', href: '#announcements' },
                @endif
                @if($publicAppSettings['public_faq_enabled'] ?? true)
                { title: 'Frequently Asked Questions', subtitle: 'Documents, fee payments, dining & leave approvals', href: '#faq' },
                @endif
                { title: 'Contact & Campus Map', subtitle: 'Admissions desk phone, email & campus location map', href: '#contact' },
            ];
            return {
                query: '',
                get results() {
                    const q = this.query.trim().toLowerCase();
                    if (!q) return index;
                    return index.filter((item) =>
                        item.title.toLowerCase().includes(q) || item.subtitle.toLowerCase().includes(q),
                    );
                },
                goTo(href) {
                    const modalEl = document.getElementById('shmsQuickSearchModal');
                    const modal = modalEl && window.bootstrap ? window.bootstrap.Modal.getInstance(modalEl) : null;
                    if (modal) {
                        modalEl.addEventListener('hidden.bs.modal', () => {
                            document.querySelector(href)?.scrollIntoView({ behavior: 'smooth' });
                        }, { once: true });
                        modal.hide();
                    } else {
                        document.querySelector(href)?.scrollIntoView({ behavior: 'smooth' });
                    }
                },
            };
        }

        function shmsRoleLoginModal(initial) {
            const roles = [
                { key: 'super_admin', title: 'Super Admin', icon: 'bi-shield-lock', description: 'System administration and overall application control.' },
                { key: 'hostel_admin', title: 'Hostel Admin', icon: 'bi-building-gear', description: 'Hostel management and administration.' },
                { key: 'hostel_warden', title: 'Hostel Warden', icon: 'bi-person-badge', description: 'Daily hostel operations.' },
                { key: 'hostel_student', title: 'Hostel Student', icon: 'bi-mortarboard', description: 'Personal hostel and student services.' },
            ];
            return {
                roles,
                selectedRole: initial.initialRole || '',
                email: initial.initialEmail || '',
                password: '',
                remember: false,
                showPassword: false,
                forgotOpen: false,
                submitting: false,
                errorMessage: '',
                authUser: initial.authUser || null,

                get currentRoleMeta() {
                    return this.roles.find((r) => r.key === this.selectedRole) || this.roles[3];
                },

                roleLabel(key) {
                    return (this.roles.find((r) => r.key === key) || {}).title || key;
                },

                portalDestination(role) {
                    const map = {
                        super_admin: '{{ route('portal.super-admin.dashboard') }}',
                        hostel_admin: '{{ route('portal.hostel-admin.dashboard') }}',
                        hostel_warden: '{{ route('portal.warden.dashboard') }}',
                        hostel_student: '{{ route('portal.student.dashboard') }}',
                    };
                    return map[role] || map.hostel_student;
                },

                chooseRole(key) {
                    this.selectedRole = key;
                    this.errorMessage = '';
                    this.$nextTick(() => document.getElementById('shmsLoginEmail')?.focus());
                },

                backToRoles() {
                    this.selectedRole = '';
                    this.password = '';
                    this.errorMessage = '';
                },

                async submitLogin() {
                    this.errorMessage = '';
                    if (!this.email || !this.password) {
                        this.errorMessage = 'Please enter both your email address and password.';
                        return;
                    }
                    this.submitting = true;
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        const res = await fetch('{{ route('login.attempt') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token,
                            },
                            body: JSON.stringify({
                                email: this.email,
                                password: this.password,
                                selected_role: this.selectedRole,
                                remember: this.remember,
                            }),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            this.errorMessage = data.message || 'Unable to sign in with those credentials.';
                            return;
                        }
                        if (data.redirect_to) {
                            window.location.assign(data.redirect_to);
                            return;
                        }
                        this.authUser = {
                            name: this.email,
                            email: this.email,
                            role: data.role || this.selectedRole,
                        };
                        this.password = '';
                    } catch {
                        this.errorMessage = 'Network error while verifying credentials. Please try again.';
                    } finally {
                        this.submitting = false;
                    }
                },
            };
        }
    </script>

    @if(session('portal_notice'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const portalEl = document.getElementById('studentPortalModal');
                if (portalEl && window.bootstrap) {
                    new window.bootstrap.Modal(portalEl).show();
                }
            });
        </script>
    @endif

    @stack('scripts')
</body>
</html>
