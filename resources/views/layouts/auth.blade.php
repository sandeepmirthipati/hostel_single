<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SHMS Portal | ABC Student Hostel')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .shms-auth-shell {
            min-height: 100vh;
            background:
                radial-gradient(circle at top right, rgba(252, 235, 231, 0.9), transparent 48%),
                linear-gradient(180deg, var(--shms-bg) 0%, #FDF3EE 100%);
            display: flex;
            flex-direction: column;
        }
        .shms-auth-topbar {
            background-color: var(--shms-white);
            border-bottom: 1px solid var(--shms-border);
        }
        .shms-auth-main {
            flex: 1 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2.5rem 1rem 3rem;
        }
        .shms-auth-card {
            width: 100%;
            max-width: {{ $cardMaxWidth ?? '500px' }};
            background-color: var(--shms-white);
            border: 1px solid var(--shms-border);
            border-top: 4px solid var(--shms-primary);
            border-radius: var(--shms-radius-lg);
            box-shadow: var(--shms-shadow-md);
            overflow: hidden;
        }
        .shms-auth-card-head {
            background-color: var(--shms-blush);
            border-bottom: 1px solid var(--shms-border);
            padding: 1.5rem 1.75rem;
        }
        .shms-auth-card-body {
            padding: 1.75rem;
        }
        .shms-auth-role-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.3rem 0.75rem;
            border-radius: 999px;
            background-color: var(--shms-white);
            border: 1px solid var(--shms-champagne);
            color: var(--shms-heading);
            font-size: 0.74rem;
            font-weight: 700;
        }
    </style>
    @stack('styles')
</head>
<body class="shms-auth-shell">
    <header class="shms-auth-topbar py-3">
        <div class="container d-flex flex-wrap align-items-center justify-content-between gap-2">
            <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-2 text-decoration-none">
                <span class="d-inline-flex align-items-center justify-content-center rounded-2" style="width: 38px; height: 38px; background: var(--shms-primary); border: 1.5px solid var(--shms-champagne);">
                    <svg width="20" height="20" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                        <path d="M5 23.5H23" stroke="#D9B477" stroke-width="1.6" stroke-linecap="round"/>
                        <path d="M7 23.5V12.5C7 8.634 10.134 5.5 14 5.5C17.866 5.5 21 8.634 21 12.5V23.5" stroke="#FFFFFF" stroke-width="1.6"/>
                        <path d="M11 23.5V14C11 12.343 12.343 11 14 11C15.657 11 17 12.343 17 14V23.5" stroke="#D9B477" stroke-width="1.5"/>
                    </svg>
                </span>
                <span>
                    <span class="d-block font-editorial fw-bold" style="font-size: 1.25rem; line-height: 1.05; color: var(--shms-heading);">{{ config('hostel.name') }}</span>
                    <span class="d-block font-mono-tabular" style="font-size: 0.65rem; letter-spacing: 0.08em; text-transform: uppercase; color: var(--shms-primary);">SHMS Account Portal</span>
                </span>
            </a>

            <div class="d-flex align-items-center gap-2">
                @auth
                    <a href="{{ route('password.change') }}" class="btn btn-shms-outline btn-sm">
                        <i class="bi bi-key"></i>
                        <span>Change Password</span>
                    </a>
                    <form action="{{ route('logout') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-shms-burgundy btn-sm">Sign Out</button>
                    </form>
                @else
                    <a href="{{ route('home') }}" class="btn btn-shms-outline btn-sm">
                        <i class="bi bi-arrow-left"></i>
                        <span>Back to Residence</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="shms-auth-main">
        @yield('content')
    </main>

    <footer class="py-3 text-center small" style="color: var(--shms-muted); border-top: 1px solid var(--shms-border); background-color: var(--shms-white);">
        &copy; {{ date('Y') }} {{ config('hostel.name') }} &middot; Single Hostel Management System (SHMS)
    </footer>

    @stack('scripts')
</body>
</html>
