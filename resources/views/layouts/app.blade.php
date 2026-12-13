<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#17191C">
    <meta name="description" content="@yield('meta_description', 'ABC Student Hostel — Architectural student accommodation with interactive 3D building, facilities and room exploration, four daily meals, and structured SHMS administration.')">

    <title>@yield('title', 'ABC Student Hostel | Single Hostel Management System (SHMS)')</title>

    {{-- Vite Self-Hosted Design System (Newsreader, DM Sans, IBM Plex Mono, Bootstrap 5.3, Icons, Alpine, GSAP & Three.js) --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>
<body>
    <a href="#main-content" class="skip-link">Skip to main content</a>

    {{-- Section 1: Header & Navigation --}}
    <x-header />

    {{-- Main Page Content --}}
    <main id="main-content">
        @yield('content')
    </main>

    {{-- Section 15: Footer --}}
    <x-footer />

    {{-- Shared Role-Based Portal Login Modal (Opens over homepage without navigation) --}}
    <div class="modal fade shms-modal" id="studentPortalModal" tabindex="-1" aria-labelledby="studentPortalModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div
                class="modal-content"
                style="background-color: #17191C; color: #FAF8F3; border: 1px solid rgba(185, 154, 104, 0.42);"
                x-data="shmsRoleLoginModal({
                    initialRole: @js(old('selected_role', '')),
                    initialEmail: @js(old('email', '')),
                    authUser: @js(auth()->check() ? ['name' => auth()->user()->name, 'email' => auth()->user()->email, 'role' => auth()->user()->role] : null)
                })">
                <div class="modal-header" style="background-color: #17191C; border-bottom: 1px solid rgba(233, 223, 204, 0.14); padding: 1.35rem 1.65rem;">
                    <div>
                        <div class="font-mono-tabular mb-1" style="font-size: 0.72rem; color: #B99A68;">
                            ABC Student Hostel &middot; SHMS Portal
                        </div>
                        <h5 class="modal-title font-editorial text-white fs-3 mb-0" id="studentPortalModalLabel">
                            <span x-show="!selectedRole && !authUser">Select Your Portal Role</span>
                            <span x-show="selectedRole && !authUser" x-cloak x-text="currentRoleMeta.title + ' Sign In'"></span>
                            <span x-show="authUser" x-cloak>Authenticated Session</span>
                        </h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body" style="padding: 1.65rem; background-color: #FAF8F3; color: #17191C;">
                    {{-- Authenticated Session State (Dashboard Pending in Next Milestone) --}}
                    <template x-if="authUser">
                        <div>
                            <div class="p-3 mb-3" style="background-color: #E9DFCC; border-left: 3px solid #B99A68;">
                                <div class="fw-semibold mb-1" style="color: #17191C;" x-text="'Signed in as ' + authUser.name + ' (' + roleLabel(authUser.role) + ')'"></div>
                                <div class="small" style="color: #292D32;">
                                    Your credentials and database role are verified. Role-specific management dashboards are scheduled for the next milestone and are not part of Review 1.
                                </div>
                            </div>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-shms-navy btn-sm">Sign Out</button>
                            </form>
                        </div>
                    </template>

                    {{-- Step 1: Four Role Selection Cards --}}
                    <div x-show="!authUser && !selectedRole">
                        <p class="small mb-3" style="color: #292D32;">
                            Choose your SHMS role to continue to sign in. Permissions are enforced server-side by your verified account role.
                        </p>
                        <div class="row g-3">
                            <template x-for="role in roles" :key="role.key">
                                <div class="col-md-6">
                                    <button
                                        type="button"
                                        class="w-100 text-start p-3 h-100 d-flex align-items-start gap-3"
                                        style="background-color: #FAF8F3; border: 1px solid rgba(23, 25, 28, 0.18); border-radius: 2px; transition: border-color 0.18s ease, background-color 0.18s ease;"
                                        @mouseenter="$el.style.borderColor='#B99A68'; $el.style.backgroundColor='#E9DFCC';"
                                        @mouseleave="$el.style.borderColor='rgba(23, 25, 28, 0.18)'; $el.style.backgroundColor='#FAF8F3';"
                                        @click="chooseRole(role.key)">
                                        <span class="d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; background-color: #17191C; color: #B99A68; border-radius: 2px;">
                                            <i class="bi" :class="role.icon"></i>
                                        </span>
                                        <span>
                                            <span class="d-block fw-semibold mb-1" style="color: #17191C; font-size: 0.95rem;" x-text="role.title"></span>
                                            <span class="d-block small" style="color: #292D32; line-height: 1.45;" x-text="role.description"></span>
                                        </span>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Step 2: Role-Specific Login Form --}}
                    <div x-show="!authUser && selectedRole" x-cloak>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3" style="border-bottom: 1px solid rgba(23, 25, 28, 0.12);">
                            <div class="d-flex align-items-center gap-2">
                                <span class="d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background-color: #17191C; color: #B99A68; border-radius: 2px;">
                                    <i class="bi" :class="currentRoleMeta.icon"></i>
                                </span>
                                <div>
                                    <div class="fw-semibold small" style="color: #17191C;" x-text="currentRoleMeta.title"></div>
                                    <div style="font-size: 0.75rem; color: #292D32;" x-text="currentRoleMeta.description"></div>
                                </div>
                            </div>
                            <button type="button" class="btn btn-shms-outline btn-sm" @click="backToRoles()">
                                <i class="bi bi-arrow-left"></i>
                                <span>Back to role selection</span>
                            </button>
                        </div>

                        <div class="alert small mb-3" role="alert" x-show="errorMessage" x-cloak>
                            <i class="bi bi-exclamation-circle me-1" style="color: #B99A68;"></i>
                            <span x-text="errorMessage"></span>
                        </div>

                        <div class="alert small mb-3" role="status" x-show="forgotOpen" x-cloak>
                            <div class="fw-semibold mb-1" style="color: #17191C;">Password Reset Unavailable</div>
                            <div style="color: #292D32;">
                                Automated email delivery is not configured in this environment. Please contact the Hostel Admin desk to reset your account password.
                            </div>
                        </div>

                        <form @submit.prevent="submitLogin($event)" novalidate>
                            <input type="hidden" name="selected_role" :value="selectedRole">

                            <div class="mb-3">
                                <label for="shmsLoginEmail" class="form-label small fw-semibold" style="color: #17191C;">Email Address</label>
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
                                <label for="shmsLoginPassword" class="form-label small fw-semibold" style="color: #17191C;">Password</label>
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
                                    <label class="form-check-label small" for="shmsLoginRemember" style="color: #292D32;">Remember me</label>
                                </div>
                                <button type="button" class="btn btn-link btn-sm p-0 small" style="color: #292D32; text-decoration: underline;" @click="forgotOpen = !forgotOpen">
                                    Forgot password?
                                </button>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-shms-copper" :disabled="submitting">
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

                <div class="modal-footer" style="background-color: #17191C; border-top: 1px solid rgba(233, 223, 204, 0.14); padding: 0.9rem 1.65rem;">
                    <span class="small me-auto" style="color: rgba(233, 223, 204, 0.72);">
                        Applying for admission? <a href="{{ route('home') }}#contact" data-bs-dismiss="modal" style="color: #B99A68; text-decoration: underline;" onclick="document.getElementById('contact')?.scrollIntoView({behavior:'smooth'});">Submit Enquiry</a>
                    </span>
                    <button type="button" class="btn btn-shms-ghost-light btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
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

                chooseRole(key) {
                    this.selectedRole = key;
                    this.errorMessage = '';
                    this.forgotOpen = false;
                    this.$nextTick(() => document.getElementById('shmsLoginEmail')?.focus());
                },

                backToRoles() {
                    this.selectedRole = '';
                    this.password = '';
                    this.errorMessage = '';
                    this.forgotOpen = false;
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
