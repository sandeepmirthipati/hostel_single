@extends('layouts.auth')

@section('title', 'Forgot Password | SHMS Portal')

@section('content')
    <div class="shms-auth-card">
        <div class="shms-auth-card-head">
            <div class="font-mono-tabular text-uppercase mb-1" style="font-size: 0.7rem; letter-spacing: 0.12em; color: var(--shms-primary);">
                Account Recovery
            </div>
            <h1 class="font-editorial fs-2 mb-1" style="color: var(--shms-heading);">Forgot Your Password?</h1>
            <p class="small mb-0" style="color: var(--shms-muted);">
                Enter your registered email address and we will issue a time-limited password reset link.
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

            @if(!$smtpConfigured)
                <div class="alert alert-warning small mb-3" role="note">
                    <div class="fw-bold mb-1">SMTP Delivery Notice</div>
                    <div>
                        Active mail driver is <code>{{ $mailDriver }}</code>. Configure <code>MAIL_MAILER=smtp</code>, <code>MAIL_HOST</code>, <code>MAIL_PORT</code>, <code>MAIL_USERNAME</code>, and <code>MAIL_PASSWORD</code> in environment settings for outbound email delivery.
                    </div>
                </div>
            @endif

            <form action="{{ route('password.email') }}" method="POST" novalidate>
                @csrf

                <div class="mb-4">
                    <label for="forgot_email" class="form-label small fw-bold" style="color: var(--shms-heading);">Registered Email Address</label>
                    <input
                        id="forgot_email"
                        type="email"
                        name="email"
                        class="form-control @error('email') is-invalid @enderror"
                        value="{{ old('email') }}"
                        placeholder="name@abchostel.example"
                        required
                        autocomplete="email">
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-shms-burgundy">Send Password Reset Link</button>
                    <a href="{{ route('login') }}" class="btn btn-shms-outline btn-sm text-center">Return to Sign In</a>
                </div>
            </form>
        </div>
    </div>
@endsection
