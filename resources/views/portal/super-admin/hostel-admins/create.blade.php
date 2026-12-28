@extends('layouts.super-admin')

@section('title', 'Create Hostel Admin | SHMS Super Admin')
@section('page_title', 'Create Hostel Admin')
@section('breadcrumb', 'Create Hostel Admin')

@section('content')
    <div class="row g-4">
        <div class="col-lg-8">
            <section class="shms-admin-card" x-data="{ showPassword: false, showConfirm: false, submitting: false }" aria-label="Create Hostel Admin Form">
                <div class="shms-admin-card-head d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h2 class="font-editorial fs-4 mb-0" style="color: var(--shms-heading);">New Hostel Admin Account</h2>
                        <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">
                            Provision an administrator for {{ config('hostel.name') }}
                        </div>
                    </div>
                    <span class="shms-status-badge shms-status-badge--active">Role: hostel_admin</span>
                </div>

                <div class="shms-admin-card-body">
                    @if($errors->any())
                        <div class="alert alert-danger small mb-4" role="alert">
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('portal.super-admin.hostel-admins.store') }}" method="POST" @submit="submitting = true" novalidate>
                        @csrf

                        <div class="mb-3">
                            <label for="ha_name" class="form-label small fw-bold" style="color: var(--shms-heading);">Full Name</label>
                            <input
                                id="ha_name"
                                type="text"
                                name="name"
                                class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name') }}"
                                minlength="2"
                                maxlength="120"
                                required
                                autocomplete="name"
                                placeholder="e.g., Priya Nair">
                            @error('name')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="ha_email" class="form-label small fw-bold" style="color: var(--shms-heading);">Email Address</label>
                            <input
                                id="ha_email"
                                type="email"
                                name="email"
                                class="form-control @error('email') is-invalid @enderror"
                                value="{{ old('email') }}"
                                maxlength="120"
                                required
                                autocomplete="email"
                                placeholder="hosteladmin@abchostel.example">
                            @error('email')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="ha_password" class="form-label small fw-bold" style="color: var(--shms-heading);">Initial Password</label>
                            <div class="input-group">
                                <input
                                    id="ha_password"
                                    :type="showPassword ? 'text' : 'password'"
                                    name="password"
                                    class="form-control @error('password') is-invalid @enderror"
                                    minlength="{{ app(\App\Services\SystemConfigurationService::class)->passwordMinLength() }}"
                                    required
                                    autocomplete="new-password">
                                <button
                                    type="button"
                                    class="btn btn-shms-outline"
                                    :aria-label="showPassword ? 'Hide initial password' : 'Show initial password'"
                                    @click="showPassword = !showPassword">
                                    <i class="bi" :class="showPassword ? 'bi-eye-slash' : 'bi-eye'"></i>
                                </button>
                            </div>
                            @error('password')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                            <div class="form-text small" style="color: var(--shms-subtle);">
                                {{ app(\App\Services\SystemConfigurationService::class)->passwordPolicyHint() }} Stored securely using Laravel password hashing.
                            </div>
                        </div>

                        @php
                            $confirmInvalid = $errors->has('password_confirmation')
                                || ($errors->has('password') && str_contains(strtolower($errors->first('password')), 'confirmation'));
                        @endphp
                        <div class="mb-4">
                            <label for="ha_password_confirmation" class="form-label small fw-bold" style="color: var(--shms-heading);">Confirm Initial Password</label>
                            <div class="input-group">
                                <input
                                    id="ha_password_confirmation"
                                    :type="showConfirm ? 'text' : 'password'"
                                    name="password_confirmation"
                                    class="form-control {{ $confirmInvalid ? 'is-invalid' : '' }}"
                                    minlength="{{ app(\App\Services\SystemConfigurationService::class)->passwordMinLength() }}"
                                    required
                                    autocomplete="new-password">
                                <button
                                    type="button"
                                    class="btn btn-shms-outline"
                                    :aria-label="showConfirm ? 'Hide password confirmation' : 'Show password confirmation'"
                                    @click="showConfirm = !showConfirm">
                                    <i class="bi" :class="showConfirm ? 'bi-eye-slash' : 'bi-eye'"></i>
                                </button>
                            </div>
                            @error('password_confirmation')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-shms-burgundy" :disabled="submitting">
                                <span x-show="!submitting"><i class="bi bi-check2-circle me-1"></i>Create Hostel Admin</span>
                                <span x-show="submitting" x-cloak>
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                    Creating...
                                </span>
                            </button>
                            <a href="{{ route('portal.super-admin.hostel-admins') }}" class="btn btn-shms-outline">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <aside class="shms-admin-card" aria-label="Provisioning Guidelines">
                <div class="shms-admin-card-head">
                    <h3 class="font-editorial fs-5 mb-0" style="color: var(--shms-heading);">Security Guidelines</h3>
                </div>
                <div class="shms-admin-card-body small" style="color: var(--shms-muted);">
                    <ul class="ps-3 mb-0" style="line-height: 1.7;">
                        <li>Assigned role is locked server-side to <strong>Hostel Admin</strong> (<code>hostel_admin</code>).</li>
                        <li>Initial credentials are never logged or shown after creation.</li>
                        <li>Advise the Hostel Admin to update their initial password via <strong>Account &rarr; Change Password</strong> after signing in.</li>
                    </ul>
                </div>
            </aside>
        </div>
    </div>
@endsection
