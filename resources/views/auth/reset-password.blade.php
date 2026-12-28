@extends('layouts.auth')

@section('title', 'Reset Password | SHMS Portal')

@section('content')
    <div class="shms-auth-card" x-data="{ showPassword: false, showConfirm: false }">
        <div class="shms-auth-card-head">
            <div class="font-mono-tabular text-uppercase mb-1" style="font-size: 0.7rem; letter-spacing: 0.12em; color: var(--shms-primary);">
                Password Recovery
            </div>
            <h1 class="font-editorial fs-2 mb-1" style="color: var(--shms-heading);">Create a New Password</h1>
            <p class="small mb-0" style="color: var(--shms-muted);">
                Set a strong password. {{ app(\App\Services\SystemConfigurationService::class)->passwordPolicyHint() }}
            </p>
        </div>

        <div class="shms-auth-card-body">
            @if($errors->any())
                <div class="alert alert-danger small mb-3" role="alert">
                    <i class="bi bi-exclamation-circle-fill me-1"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('password.update') }}" method="POST" novalidate>
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="mb-3">
                    <label for="reset_email" class="form-label small fw-bold" style="color: var(--shms-heading);">Email Address</label>
                    <input
                        id="reset_email"
                        type="email"
                        name="email"
                        class="form-control @error('email') is-invalid @enderror"
                        value="{{ old('email', $email) }}"
                        required
                        autocomplete="email">
                </div>

                <div class="mb-3">
                    <label for="reset_password" class="form-label small fw-bold" style="color: var(--shms-heading);">New Password</label>
                    <div class="input-group">
                        <input
                            id="reset_password"
                            :type="showPassword ? 'text' : 'password'"
                            name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            minlength="{{ app(\App\Services\SystemConfigurationService::class)->passwordMinLength() }}"
                            required
                            autocomplete="new-password">
                        <button
                            type="button"
                            class="btn btn-shms-outline"
                            :aria-label="showPassword ? 'Hide password' : 'Show password'"
                            @click="showPassword = !showPassword">
                            <i class="bi" :class="showPassword ? 'bi-eye-slash' : 'bi-eye'"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="reset_password_confirmation" class="form-label small fw-bold" style="color: var(--shms-heading);">Confirm New Password</label>
                    <div class="input-group">
                        <input
                            id="reset_password_confirmation"
                            :type="showConfirm ? 'text' : 'password'"
                            name="password_confirmation"
                            class="form-control"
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
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-shms-burgundy">Reset Password</button>
                    <a href="{{ route('login') }}" class="btn btn-shms-outline btn-sm text-center">Back to Sign In</a>
                </div>
            </form>
        </div>
    </div>
@endsection
