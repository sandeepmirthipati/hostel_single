@extends('layouts.auth', ['cardMaxWidth' => '540px'])

@section('title', 'Change Password | SHMS Portal')

@php
    $dashboardUrl = match ($user->role) {
        \App\Models\User::ROLE_SUPER_ADMIN => route('portal.super-admin.dashboard'),
        \App\Models\User::ROLE_HOSTEL_ADMIN => route('portal.hostel-admin.dashboard'),
        \App\Models\User::ROLE_HOSTEL_WARDEN => route('portal.warden.dashboard'),
        default => route('portal.student.dashboard'),
    };
@endphp

@section('content')
    <div class="shms-auth-card" x-data="{ showCurrent: false, showNew: false, showConfirm: false }">
        <div class="shms-auth-card-head d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <div class="font-mono-tabular text-uppercase mb-1" style="font-size: 0.7rem; letter-spacing: 0.12em; color: var(--shms-primary);">
                    Account Security
                </div>
                <h1 class="font-editorial fs-2 mb-0" style="color: var(--shms-heading);">Change Password</h1>
            </div>
            <span class="shms-auth-role-chip">{{ $roleLabel }}</span>
        </div>

        <div class="shms-auth-card-body">
            @if(session('status'))
                <div class="alert alert-success small mb-3" role="status">
                    <i class="bi bi-check-circle-fill me-1"></i>
                    {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger small mb-3" role="alert">
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('password.change.update') }}" method="POST" novalidate>
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="current_password" class="form-label small fw-bold" style="color: var(--shms-heading);">Current Password</label>
                    <div class="input-group">
                        <input
                            id="current_password"
                            :type="showCurrent ? 'text' : 'password'"
                            name="current_password"
                            class="form-control @error('current_password') is-invalid @enderror"
                            required
                            autocomplete="current-password">
                        <button
                            type="button"
                            class="btn btn-shms-outline"
                            :aria-label="showCurrent ? 'Hide current password' : 'Show current password'"
                            @click="showCurrent = !showCurrent">
                            <i class="bi" :class="showCurrent ? 'bi-eye-slash' : 'bi-eye'"></i>
                        </button>
                    </div>
                    @error('current_password')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="new_password" class="form-label small fw-bold" style="color: var(--shms-heading);">New Password</label>
                    <div class="input-group">
                        <input
                            id="new_password"
                            :type="showNew ? 'text' : 'password'"
                            name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            minlength="{{ app(\App\Services\SystemConfigurationService::class)->passwordMinLength() }}"
                            required
                            autocomplete="new-password">
                        <button
                            type="button"
                            class="btn btn-shms-outline"
                            :aria-label="showNew ? 'Hide new password' : 'Show new password'"
                            @click="showNew = !showNew">
                            <i class="bi" :class="showNew ? 'bi-eye-slash' : 'bi-eye'"></i>
                        </button>
                    </div>
                    @error('password')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                    <div class="form-text small" style="color: var(--shms-subtle);">
                        {{ app(\App\Services\SystemConfigurationService::class)->passwordPolicyHint() }} Must differ from your current password.
                    </div>
                </div>

                <div class="mb-4">
                    <label for="new_password_confirmation" class="form-label small fw-bold" style="color: var(--shms-heading);">Confirm New Password</label>
                    @php
                        $confirmInvalid = $errors->has('password_confirmation')
                            || ($errors->has('password') && str_contains(strtolower($errors->first('password')), 'confirmation'));
                    @endphp
                    <div class="input-group">
                        <input
                            id="new_password_confirmation"
                            :type="showConfirm ? 'text' : 'password'"
                            name="password_confirmation"
                            class="form-control {{ $confirmInvalid ? 'is-invalid' : '' }}"
                            minlength="{{ app(\App\Services\SystemConfigurationService::class)->passwordMinLength() }}"
                            required
                            autocomplete="new-password">
                        <button
                            type="button"
                            class="btn btn-shms-outline"
                            :aria-label="showConfirm ? 'Hide confirmation password' : 'Show confirmation password'"
                            @click="showConfirm = !showConfirm">
                            <i class="bi" :class="showConfirm ? 'bi-eye-slash' : 'bi-eye'"></i>
                        </button>
                    </div>
                    @error('password_confirmation')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-shms-burgundy">Update Password</button>
                    <a href="{{ $dashboardUrl }}" class="btn btn-shms-outline btn-sm text-center">Back to Role Portal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
