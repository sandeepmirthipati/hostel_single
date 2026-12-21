@extends('layouts.auth', ['cardMaxWidth' => '640px'])

@section('title', $roleMeta['title'] . ' | SHMS')

@section('content')
    <div class="shms-auth-card">
        <div class="shms-auth-card-head d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="font-mono-tabular text-uppercase mb-1" style="font-size: 0.7rem; letter-spacing: 0.12em; color: var(--shms-primary);">
                    Authenticated Role Destination
                </div>
                <h1 class="font-editorial fs-2 mb-0" style="color: var(--shms-heading);">{{ $roleMeta['title'] }}</h1>
            </div>
            <span class="shms-auth-role-chip">
                <i class="bi {{ $roleMeta['icon'] }}" style="color: var(--shms-primary);"></i>
                <span>{{ $roleMeta['badge'] }}</span>
            </span>
        </div>

        <div class="shms-auth-card-body">
            @if(session('auth_status.message'))
                <div class="alert alert-success small mb-3" role="status">
                    <i class="bi bi-shield-check me-1"></i>
                    {{ session('auth_status.message') }}
                </div>
            @endif

            <div class="p-3 rounded-2 mb-4" style="background-color: var(--shms-bg); border: 1px solid var(--shms-border);">
                <div class="small fw-bold mb-1" style="color: var(--shms-heading);">
                    Welcome, {{ $user->name }}
                </div>
                <div class="small font-mono-tabular mb-2" style="color: var(--shms-primary); font-size: 0.78rem;">
                    {{ $user->email }}
                </div>
                <p class="small mb-0" style="color: var(--shms-muted);">
                    {{ $roleMeta['summary'] }}
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('password.change') }}" class="btn btn-shms-burgundy btn-sm">
                        <i class="bi bi-key me-1"></i>
                        <span>Change Password</span>
                    </a>
                    <a href="{{ route('home') }}" class="btn btn-shms-outline btn-sm">
                        <i class="bi bi-house-door me-1"></i>
                        <span>Public Homepage</span>
                    </a>
                </div>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-shms-peach btn-sm">
                        <i class="bi bi-box-arrow-right me-1"></i>
                        <span>Sign Out</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
