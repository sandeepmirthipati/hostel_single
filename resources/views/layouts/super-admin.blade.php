<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Super Admin Dashboard | SHMS')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .shms-admin-shell {
            min-height: 100vh;
            background-color: var(--shms-bg);
            color: var(--shms-heading);
            display: flex;
            flex-direction: column;
        }
        .shms-admin-frame {
            flex: 1 0 auto;
            display: flex;
            min-height: 100vh;
        }
        .shms-admin-sidebar {
            width: 276px;
            flex-shrink: 0;
            background-color: var(--shms-white);
            border-right: 1px solid var(--shms-border);
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
        }
        .shms-admin-brand {
            padding: 1.25rem 1.3rem;
            border-bottom: 1px solid var(--shms-border);
            background-color: var(--shms-blush);
        }
        .shms-admin-crest {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background-color: var(--shms-primary);
            border: 1.5px solid var(--shms-champagne);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .shms-admin-nav-group {
            padding: 1rem 0.85rem;
            flex: 1 1 auto;
        }
        .shms-admin-nav-heading {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: var(--shms-subtle);
            padding: 0.35rem 0.75rem 0.45rem;
        }
        .shms-admin-nav-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.6rem;
            width: 100%;
            padding: 0.62rem 0.82rem;
            border-radius: var(--shms-radius-sm);
            color: var(--shms-heading);
            font-size: 0.875rem;
            font-weight: 600;
            border: 1px solid transparent;
            background: transparent;
            text-align: left;
            transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease;
        }
        .shms-admin-nav-link + .shms-admin-nav-link,
        .shms-admin-nav-link + form,
        form + .shms-admin-nav-link {
            margin-top: 0.22rem;
        }
        .shms-admin-nav-link:hover,
        .shms-admin-nav-link:focus-visible {
            background-color: var(--shms-bg);
            border-color: var(--shms-border);
            color: var(--shms-primary);
        }
        .shms-admin-nav-link.is-active {
            background-color: var(--shms-blush);
            border-color: var(--shms-champagne);
            color: var(--shms-primary);
            font-weight: 700;
        }
        .shms-admin-nav-link.is-active i {
            color: var(--shms-primary);
        }
        .shms-admin-nav-pill {
            font-size: 0.64rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 0.15rem 0.45rem;
            border-radius: 999px;
            background-color: var(--shms-bg);
            border: 1px solid var(--shms-border);
            color: var(--shms-subtle);
            flex-shrink: 0;
        }
        .shms-admin-sidebar-footer {
            padding: 0.9rem 1rem 1.15rem;
            border-top: 1px solid var(--shms-border);
            background-color: var(--shms-bg);
        }
        .shms-admin-content-wrap {
            flex: 1 1 auto;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }
        .shms-admin-topbar {
            background-color: var(--shms-white);
            border-bottom: 1px solid var(--shms-border);
            padding: 0.9rem 1.5rem;
            position: sticky;
            top: 0;
            z-index: 1020;
        }
        .shms-admin-main {
            flex: 1 0 auto;
            padding: 1.65rem 1.5rem 2.25rem;
        }
        .shms-admin-card {
            background-color: var(--shms-white);
            border: 1px solid var(--shms-border);
            border-radius: var(--shms-radius-md);
            box-shadow: var(--shms-shadow-sm);
        }
        .shms-admin-card-head {
            padding: 1.05rem 1.25rem;
            border-bottom: 1px solid var(--shms-border);
            background-color: var(--shms-white);
            border-top-left-radius: var(--shms-radius-md);
            border-top-right-radius: var(--shms-radius-md);
        }
        .shms-admin-card-body {
            padding: 1.25rem;
        }
        .shms-stat-card {
            background-color: var(--shms-white);
            border: 1px solid var(--shms-border);
            border-top: 3px solid var(--shms-primary);
            border-radius: var(--shms-radius-md);
            padding: 1.15rem 1.2rem;
            box-shadow: var(--shms-shadow-sm);
            height: 100%;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .shms-stat-card:hover {
            border-color: var(--shms-champagne);
            box-shadow: var(--shms-shadow-md);
        }
        .shms-stat-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background-color: var(--shms-blush);
            border: 1px solid var(--shms-border);
            color: var(--shms-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .shms-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.24rem 0.65rem;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            border: 1px solid var(--shms-border);
            background-color: var(--shms-bg);
            color: var(--shms-muted);
        }
        .shms-status-badge--active {
            background-color: #F3FAF7;
            border-color: rgba(46, 111, 94, 0.28);
            color: #26594B;
        }
        .shms-status-badge--planned {
            background-color: var(--shms-blush);
            border-color: var(--shms-champagne);
            color: var(--shms-heading);
        }
        .shms-empty-state {
            background-color: var(--shms-bg);
            border: 1px dashed var(--shms-champagne);
            border-radius: var(--shms-radius-sm);
            padding: 1.5rem 1.25rem;
            text-align: center;
        }
        .shms-admin-footer {
            background-color: var(--shms-white);
            border-top: 1px solid var(--shms-border);
            padding: 0.9rem 1.5rem;
            font-size: 0.8rem;
            color: var(--shms-muted);
        }
        .shms-mobile-sidebar {
            max-width: 300px;
            background-color: var(--shms-white);
            border-right: 2px solid var(--shms-champagne);
        }
        @media (max-width: 991.98px) {
            .shms-admin-topbar,
            .shms-admin-main,
            .shms-admin-footer {
                padding-left: 1rem;
                padding-right: 1rem;
            }
        }
    </style>
    @stack('styles')
</head>
<body class="shms-admin-shell">
    <a href="#shmsAdminMain" class="skip-link">Skip to main administration content</a>

    @php
        $navItems = [
            [
                'label' => 'Dashboard',
                'route' => 'portal.super-admin.dashboard',
                'icon' => 'bi-speedometer2',
                'badge' => null,
            ],
            [
                'label' => 'Hostel Admin Management',
                'route' => 'portal.super-admin.hostel-admins',
                'activePattern' => 'portal.super-admin.hostel-admins*',
                'icon' => 'bi-building-gear',
                'badge' => null,
            ],
            [
                'label' => 'User Management',
                'route' => 'portal.super-admin.users',
                'activePattern' => 'portal.super-admin.users*',
                'icon' => 'bi-people',
                'badge' => null,
            ],
            [
                'label' => 'System Configuration',
                'route' => 'portal.super-admin.system-configuration',
                'activePattern' => 'portal.super-admin.system-configuration*',
                'icon' => 'bi-sliders',
                'badge' => null,
            ],
            [
                'label' => 'Application Settings',
                'route' => 'portal.super-admin.application-settings',
                'activePattern' => 'portal.super-admin.application-settings*',
                'icon' => 'bi-gear',
                'badge' => null,
            ],
            [
                'label' => 'Audit Logs',
                'route' => 'portal.super-admin.audit-logs',
                'activePattern' => 'portal.super-admin.audit-logs*',
                'icon' => 'bi-journal-text',
                'badge' => null,
            ],
            [
                'label' => 'Backup Management',
                'route' => 'portal.super-admin.backups',
                'icon' => 'bi-database-check',
                'badge' => 'Planned',
            ],
        ];

        $accountItems = [
            [
                'label' => 'My Profile',
                'route' => 'portal.super-admin.profile',
                'icon' => 'bi-person-vcard',
            ],
            [
                'label' => 'Change Password',
                'route' => 'password.change',
                'icon' => 'bi-key',
            ],
        ];
    @endphp

    <div class="shms-admin-frame">
        {{-- Desktop Sidebar --}}
        <aside class="shms-admin-sidebar d-none d-lg-flex" aria-label="Super Admin Navigation">
            <div class="shms-admin-brand">
                <a href="{{ route('portal.super-admin.dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none">
                    <span class="shms-admin-crest" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 28 28" fill="none">
                            <path d="M5 23.5H23" stroke="#D9B477" stroke-width="1.6" stroke-linecap="round"/>
                            <path d="M7 23.5V12.5C7 8.634 10.134 5.5 14 5.5C17.866 5.5 21 8.634 21 12.5V23.5" stroke="#FFFFFF" stroke-width="1.6"/>
                            <path d="M11 23.5V14C11 12.343 12.343 11 14 11C15.657 11 17 12.343 17 14V23.5" stroke="#D9B477" stroke-width="1.5"/>
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="d-block font-editorial fw-bold text-truncate" style="font-size: 1.18rem; line-height: 1.05; color: var(--shms-heading);">{{ config('hostel.name') }}</span>
                        <span class="d-block font-mono-tabular" style="font-size: 0.64rem; letter-spacing: 0.08em; text-transform: uppercase; color: var(--shms-primary);">Super Admin Portal</span>
                    </span>
                </a>
            </div>

            <nav class="shms-admin-nav-group" aria-label="Administration Sections">
                <div class="shms-admin-nav-heading">Administration</div>
                @foreach($navItems as $item)
                    @php $active = request()->routeIs($item['activePattern'] ?? $item['route']); @endphp
                    <a
                        href="{{ route($item['route']) }}"
                        class="shms-admin-nav-link {{ $active ? 'is-active' : '' }}"
                        @if($active) aria-current="page" @endif>
                        <span class="d-inline-flex align-items-center gap-2 min-w-0">
                            <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                            <span class="text-truncate">{{ $item['label'] }}</span>
                        </span>
                        @if($item['badge'])
                            <span class="shms-admin-nav-pill">{{ $item['badge'] }}</span>
                        @endif
                    </a>
                @endforeach

                <div class="shms-admin-nav-heading mt-3">Account</div>
                @foreach($accountItems as $item)
                    @php $active = request()->routeIs($item['route']); @endphp
                    <a
                        href="{{ route($item['route']) }}"
                        class="shms-admin-nav-link {{ $active ? 'is-active' : '' }}"
                        @if($active) aria-current="page" @endif>
                        <span class="d-inline-flex align-items-center gap-2 min-w-0">
                            <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                            <span class="text-truncate">{{ $item['label'] }}</span>
                        </span>
                    </a>
                @endforeach

                <form action="{{ route('logout') }}" method="POST" class="mt-2">
                    @csrf
                    <button type="submit" class="shms-admin-nav-link">
                        <span class="d-inline-flex align-items-center gap-2">
                            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                            <span>Logout</span>
                        </span>
                    </button>
                </form>
            </nav>

            <div class="shms-admin-sidebar-footer">
                <div class="small fw-bold" style="color: var(--shms-heading);">Single-Hostel Mode</div>
                <div class="small" style="font-size: 0.75rem; color: var(--shms-muted);">
                    Exclusively configured for {{ config('hostel.name') }}.
                </div>
            </div>
        </aside>

        {{-- Mobile/Tablet Offcanvas Sidebar --}}
        <div class="offcanvas offcanvas-start shms-mobile-sidebar d-lg-none" tabindex="-1" id="shmsSuperAdminMobileNav" aria-labelledby="shmsSuperAdminMobileNavLabel">
            <div class="offcanvas-header" style="background-color: var(--shms-blush); border-bottom: 1px solid var(--shms-border);">
                <div>
                    <div class="font-editorial fs-4 fw-bold" id="shmsSuperAdminMobileNavLabel" style="color: var(--shms-heading);">{{ config('hostel.name') }}</div>
                    <div class="small font-mono-tabular" style="font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--shms-primary);">Super Admin Portal</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close navigation menu"></button>
            </div>
            <div class="offcanvas-body d-flex flex-column justify-content-between p-3">
                <nav aria-label="Mobile Administration Navigation">
                    <div class="shms-admin-nav-heading">Administration</div>
                    @foreach($navItems as $item)
                        @php $active = request()->routeIs($item['activePattern'] ?? $item['route']); @endphp
                        <a
                            href="{{ route($item['route']) }}"
                            class="shms-admin-nav-link {{ $active ? 'is-active' : '' }}"
                            @if($active) aria-current="page" @endif>
                            <span class="d-inline-flex align-items-center gap-2 min-w-0">
                                <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                                <span class="text-truncate">{{ $item['label'] }}</span>
                            </span>
                            @if($item['badge'])
                                <span class="shms-admin-nav-pill">{{ $item['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach

                    <div class="shms-admin-nav-heading mt-3">Account</div>
                    @foreach($accountItems as $item)
                        @php $active = request()->routeIs($item['route']); @endphp
                        <a
                            href="{{ route($item['route']) }}"
                            class="shms-admin-nav-link {{ $active ? 'is-active' : '' }}"
                            @if($active) aria-current="page" @endif>
                            <span class="d-inline-flex align-items-center gap-2">
                                <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                                <span>{{ $item['label'] }}</span>
                            </span>
                        </a>
                    @endforeach

                    <form action="{{ route('logout') }}" method="POST" class="mt-2">
                        @csrf
                        <button type="submit" class="shms-admin-nav-link">
                            <span class="d-inline-flex align-items-center gap-2">
                                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                                <span>Logout</span>
                            </span>
                        </button>
                    </form>
                </nav>
            </div>
        </div>

        {{-- Main Workspace --}}
        <div class="shms-admin-content-wrap">
            <header class="shms-admin-topbar">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        <button
                            type="button"
                            class="btn btn-shms-outline btn-sm d-lg-none"
                            data-bs-toggle="offcanvas"
                            data-bs-target="#shmsSuperAdminMobileNav"
                            aria-controls="shmsSuperAdminMobileNav"
                            aria-label="Open navigation menu">
                            <i class="bi bi-list fs-5"></i>
                        </button>

                        <div class="min-w-0">
                            <nav aria-label="Breadcrumb">
                                <ol class="breadcrumb mb-0" style="font-size: 0.74rem;">
                                    <li class="breadcrumb-item"><a href="{{ route('home') }}" style="color: var(--shms-primary);">{{ config('hostel.name') }}</a></li>
                                    <li class="breadcrumb-item"><a href="{{ route('portal.super-admin.dashboard') }}" style="color: var(--shms-muted);">Super Admin</a></li>
                                    <li class="breadcrumb-item active" aria-current="page" style="color: var(--shms-heading); font-weight: 600;">@yield('breadcrumb', 'Dashboard')</li>
                                </ol>
                            </nav>
                            <h1 class="font-editorial fs-3 mb-0 text-truncate" style="color: var(--shms-heading);">
                                @yield('page_title', 'Super Admin Dashboard')
                            </h1>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        {{-- Notifications Placeholder (Explicitly Labelled Not Yet Implemented; visibility governed by Application Settings) --}}
                        @if(app(\App\Services\ApplicationSettingsService::class)->isPortalBellEnabled())
                            <div class="dropdown">
                                <button
                                    type="button"
                                    class="btn btn-shms-outline btn-sm position-relative"
                                    id="shmsNotificationsBtn"
                                    data-bs-toggle="dropdown"
                                    aria-expanded="false"
                                    aria-label="Notifications (Not yet implemented)">
                                    <i class="bi bi-bell"></i>
                                    <span class="d-none d-sm-inline ms-1">Notifications</span>
                                </button>
                                <div class="dropdown-menu dropdown-menu-end p-3 shadow-sm" aria-labelledby="shmsNotificationsBtn" style="min-width: 270px; border-color: var(--shms-border);">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="small fw-bold" style="color: var(--shms-heading);">Notifications</span>
                                        <span class="shms-status-badge shms-status-badge--planned">Not Implemented</span>
                                    </div>
                                    <p class="small mb-0" style="color: var(--shms-muted); font-size: 0.78rem;">
                                        System notifications are not yet implemented. Administrative alerts will appear here in a later phase.
                                    </p>
                                </div>
                            </div>
                        @endif

                        {{-- Super Admin Identity & Profile Dropdown --}}
                        <div class="dropdown">
                            <button
                                type="button"
                                class="btn btn-shms-outline btn-sm dropdown-toggle d-inline-flex align-items-center gap-2"
                                id="shmsProfileMenuBtn"
                                data-bs-toggle="dropdown"
                                aria-expanded="false">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 24px; height: 24px; background-color: var(--shms-primary); color: var(--shms-white); font-size: 0.72rem; font-weight: 700;">
                                    {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                                </span>
                                <span class="d-none d-md-inline text-truncate" style="max-width: 150px;">{{ $user->name }}</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="shmsProfileMenuBtn" style="min-width: 240px; border-color: var(--shms-border);">
                                <li class="px-3 py-2" style="background-color: var(--shms-blush); border-bottom: 1px solid var(--shms-border);">
                                    <div class="small fw-bold text-truncate" style="color: var(--shms-heading);">{{ $user->name }}</div>
                                    <div class="small font-mono-tabular text-truncate" style="font-size: 0.74rem; color: var(--shms-primary);">{{ $user->email }}</div>
                                    <span class="shms-status-badge shms-status-badge--active mt-1">Super Admin</span>
                                </li>
                                <li>
                                    <a class="dropdown-item small py-2" href="{{ route('portal.super-admin.profile') }}">
                                        <i class="bi bi-person-vcard me-2" style="color: var(--shms-primary);"></i>My Profile
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item small py-2" href="{{ route('password.change') }}">
                                        <i class="bi bi-key me-2" style="color: var(--shms-primary);"></i>Change Password
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider my-1" style="border-color: var(--shms-border);"></li>
                                <li>
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="dropdown-item small py-2 fw-semibold" style="color: var(--shms-primary);">
                                            <i class="bi bi-box-arrow-right me-2"></i>Logout
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </header>

            <main id="shmsAdminMain" class="shms-admin-main">
                @if(session('auth_status.message'))
                    <div class="alert alert-success small mb-4" role="status">
                        <i class="bi bi-shield-check me-1"></i>
                        {{ session('auth_status.message') }}
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="shms-admin-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span>&copy; {{ date('Y') }} {{ config('hostel.name') }} &middot; Single Hostel Management System (SHMS)</span>
                <span class="font-mono-tabular" style="font-size: 0.74rem; color: var(--shms-subtle);">Phase 2A &middot; Super Admin Foundation</span>
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
