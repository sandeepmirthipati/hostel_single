@extends('layouts.auth')

@section('title', 'Sign In | SHMS Portal')

@section('content')
    <div class="shms-auth-card" x-data="{ showPassword: false }">
        <div class="shms-auth-card-head">
            <div class="font-mono-tabular text-uppercase mb-1" style="font-size: 0.7rem; letter-spacing: 0.12em; color: var(--shms-primary);">
                SHMS Secure Access
            </div>
            <h1 class="font-editorial fs-2 mb-1" style="color: var(--shms-heading);">Sign In to Your Portal</h1>
            <p class="small mb-0" style="color: var(--shms-muted);">
                Enter your registered email address and password to continue.
            </p>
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
                    <i class="bi bi-exclamation-circle-fill me-1"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login.attempt') }}" method="POST" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="login_selected_role" class="form-label small fw-bold" style="color: var(--shms-heading);">
                        Portal Role <span class="fw-normal" style="color: var(--shms-subtle);">(Optional)</span>
                    </label>
                    <select id="login_selected_role" name="selected_role" class="form-select">
                        <option value="">Detect my assigned role automatically</option>
                        <option value="super_admin" @selected(($selectedRole ?? '') === 'super_admin')>Super Admin</option>
                        <option value="hostel_admin" @selected(($selectedRole ?? '') === 'hostel_admin')>Hostel Admin</option>
                        <option value="hostel_warden" @selected(($selectedRole ?? '') === 'hostel_warden')>Hostel Warden</option>
                        <option value="hostel_student" @selected(($selectedRole ?? '') === 'hostel_student')>Hostel Student</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="login_email" class="form-label small fw-bold" style="color: var(--shms-heading);">Email Address</label>
                    <input
                        id="login_email"
                        type="email"
                        name="email"
                        class="form-control @error('email') is-invalid @enderror"
                        value="{{ old('email') }}"
                        placeholder="name@abchostel.example"
                        required
                        autocomplete="username">
                </div>

                <div class="mb-3">
                    <label for="login_password" class="form-label small fw-bold" style="color: var(--shms-heading);">Password</label>
                    <div class="input-group">
                        <input
                            id="login_password"
                            :type="showPassword ? 'text' : 'password'"
                            name="password"
                            class="form-control @error('password') is-invalid @enderror"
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
                        <input class="form-check-input" type="checkbox" id="login_remember" name="remember" value="1" @checked(old('remember'))>
                        <label class="form-check-label small" for="login_remember" style="color: var(--shms-heading);">Remember me</label>
                    </div>
                    <a href="{{ route('password.request') }}" class="small fw-semibold" style="color: var(--shms-primary); text-decoration: underline;">
                        Forgot password?
                    </a>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-shms-burgundy">Sign In</button>
                </div>
            </form>
        </div>
    </div>
@endsection
