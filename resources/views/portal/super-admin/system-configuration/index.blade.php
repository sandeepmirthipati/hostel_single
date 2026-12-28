@extends('layouts.super-admin')

@section('title', 'System Configuration | SHMS Super Admin')
@section('page_title', 'System Configuration')
@section('breadcrumb', 'System Configuration')

@push('styles')
<style>
    .shms-config-section-tag {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.22rem 0.62rem;
        border-radius: 999px;
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        background-color: var(--shms-blush);
        border: 1px solid var(--shms-champagne);
        color: var(--shms-primary);
    }
    .shms-config-readonly-field {
        background-color: var(--shms-bg);
        border: 1px solid var(--shms-border);
        border-radius: var(--shms-radius-sm);
        padding: 0.56rem 0.78rem;
        font-size: 0.875rem;
        color: var(--shms-heading);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }
    .shms-policy-toggle-row {
        background-color: var(--shms-bg);
        border: 1px solid var(--shms-border);
        border-radius: var(--shms-radius-sm);
        padding: 0.8rem 0.95rem;
    }
    .shms-unsaved-banner {
        background-color: var(--shms-blush);
        border: 1px solid var(--shms-champagne);
        border-left: 4px solid var(--shms-primary);
        border-radius: var(--shms-radius-sm);
        padding: 0.75rem 1rem;
        color: var(--shms-heading);
    }
    .shms-diag-item {
        padding: 0.72rem 0;
        border-bottom: 1px solid var(--shms-border);
    }
    .shms-diag-item:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }
</style>
@endpush

@section('content')
    @php
        $mixedCaseChecked = filter_var(old('password_require_mixed_case', $values['password_require_mixed_case']), FILTER_VALIDATE_BOOLEAN);
        $symbolsChecked = filter_var(old('password_require_symbols', $values['password_require_symbols']), FILTER_VALIDATE_BOOLEAN);
    @endphp

    @if(session('status'))
        <div class="alert alert-success small mb-4" role="status">
            <i class="bi bi-check-circle-fill me-1"></i>{{ session('status') }}
        </div>
    @endif

    @if(!$storageAvailable)
        <div class="alert alert-warning small mb-4" role="status">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            <strong>Database Storage Pending Migration:</strong>
            Canonical application defaults are active. Saving or resetting custom overrides requires the <code>system_settings</code> table migration to be applied.
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger small mb-4" role="alert">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-1"></i>Please correct the following configuration errors:</div>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Governance Summary Header --}}
    <section class="shms-admin-card mb-4" aria-label="System Configuration Overview">
        <div class="shms-admin-card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="shms-config-section-tag">
                        <i class="bi bi-shield-lock" aria-hidden="true"></i>Single-Hostel Governance
                    </span>
                    @if($hasOverrides)
                        <span class="shms-status-badge shms-status-badge--active">Custom Overrides Active</span>
                    @else
                        <span class="shms-status-badge">Canonical Defaults Active</span>
                    @endif
                </div>
                <p class="small mb-1" style="color: var(--shms-muted);">
                    Manage operational defaults and runtime security policies for <strong>{{ config('hostel.name') }}</strong>. All changes are validated server-side and recorded in the audit log.
                </p>
                <div class="small font-mono-tabular" style="font-size: 0.75rem; color: var(--shms-subtle);">
                    @if($lastUpdated && $lastUpdated['at'])
                        Last updated {{ $lastUpdated['at']->format('d M Y, h:i A') }}
                        @if($lastUpdated['by'])
                            by {{ $lastUpdated['by'] }}
                        @endif
                    @else
                        No custom database overrides saved yet &mdash; canonical Phase 1 defaults are in effect.
                    @endif
                </div>
            </div>

            <div>
                <button
                    type="button"
                    class="btn btn-shms-outline btn-sm"
                    data-bs-toggle="modal"
                    data-bs-target="#shmsResetSystemConfigModal"
                    @if(!$storageAvailable) disabled @endif>
                    <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset to Defaults
                </button>
            </div>
        </div>
    </section>

    <div
        class="row g-4"
        x-data="{
            dirty: false,
            submitting: false,
            init() {
                window.addEventListener('beforeunload', (event) => {
                    if (this.dirty && !this.submitting) {
                        event.preventDefault();
                        event.returnValue = '';
                    }
                });
            }
        }">
        {{-- Editable Configuration Form --}}
        <div class="col-lg-8">
            <div x-show.important="dirty && !submitting" x-cloak class="shms-unsaved-banner small mb-3" role="status">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <span>
                        <i class="bi bi-pencil-square me-1" style="color: var(--shms-primary);" aria-hidden="true"></i>
                        <strong>Unsaved configuration changes.</strong> Select <em>Save Changes</em> below to apply and audit your updates.
                    </span>
                </div>
            </div>

            <form
                action="{{ route('portal.super-admin.system-configuration.update') }}"
                method="POST"
                @input="dirty = true"
                @change="dirty = true"
                @submit="submitting = true; dirty = false"
                novalidate>
                @csrf
                @method('PUT')

                {{-- Section A: Operational & Regional Defaults --}}
                <section class="shms-admin-card mb-4" aria-labelledby="shmsOperationalHeading">
                    <div class="shms-admin-card-head d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <h2 id="shmsOperationalHeading" class="font-editorial fs-4 mb-0" style="color: var(--shms-heading);">
                                Operational &amp; Regional Defaults
                            </h2>
                            <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">
                                Institution-wide session, formatting, and directory pagination defaults
                            </div>
                        </div>
                        <span class="shms-config-section-tag"><i class="bi bi-calendar3" aria-hidden="true"></i>Operational</span>
                    </div>

                    <div class="shms-admin-card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="cfg_academic_session" class="form-label small fw-bold" style="color: var(--shms-heading);">
                                    Academic Session
                                </label>
                                <input
                                    id="cfg_academic_session"
                                    type="text"
                                    name="academic_session"
                                    class="form-control font-mono-tabular @error('academic_session') is-invalid @enderror"
                                    value="{{ old('academic_session', $values['academic_session']) }}"
                                    pattern="\d{4}-\d{4}"
                                    maxlength="9"
                                    required
                                    placeholder="2026-2027">
                                @error('academic_session')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <div class="form-text small" style="color: var(--shms-subtle);">
                                    Consecutive four-digit academic years (default: <code>{{ $defaults['academic_session'] }}</code>).
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="cfg_timezone_display" class="form-label small fw-bold" style="color: var(--shms-heading);">
                                    Display Timezone
                                </label>
                                <select
                                    id="cfg_timezone_display"
                                    name="timezone_display"
                                    class="form-select @error('timezone_display') is-invalid @enderror"
                                    required>
                                    @foreach($timezones as $tz)
                                        <option value="{{ $tz }}" @selected(old('timezone_display', $values['timezone_display']) === $tz)>
                                            {{ $tz }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('timezone_display')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <div class="form-text small" style="color: var(--shms-subtle);">
                                    Standard IANA timezone identifier (default: <code>{{ $defaults['timezone_display'] }}</code>).
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="cfg_date_format" class="form-label small fw-bold" style="color: var(--shms-heading);">
                                    Date Display Format
                                </label>
                                <select
                                    id="cfg_date_format"
                                    name="date_format"
                                    class="form-select @error('date_format') is-invalid @enderror"
                                    required>
                                    @foreach($dateFormats as $format => $example)
                                        <option value="{{ $format }}" @selected(old('date_format', $values['date_format']) === $format)>
                                            {{ $example }} ({{ $format }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('date_format')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="cfg_time_format" class="form-label small fw-bold" style="color: var(--shms-heading);">
                                    Time Display Format
                                </label>
                                <select
                                    id="cfg_time_format"
                                    name="time_format"
                                    class="form-select @error('time_format') is-invalid @enderror"
                                    required>
                                    @foreach($timeFormats as $format => $example)
                                        <option value="{{ $format }}" @selected(old('time_format', $values['time_format']) === $format)>
                                            {{ $example }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('time_format')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="cfg_admin_per_page" class="form-label small fw-bold" style="color: var(--shms-heading);">
                                    Admin Directory Pagination
                                </label>
                                <select
                                    id="cfg_admin_per_page"
                                    name="admin_per_page"
                                    class="form-select @error('admin_per_page') is-invalid @enderror"
                                    required>
                                    @foreach($perPageOptions as $option)
                                        <option value="{{ $option }}" @selected((int) old('admin_per_page', $values['admin_per_page']) === $option)>
                                            {{ $option }} records per page
                                        </option>
                                    @endforeach
                                </select>
                                @error('admin_per_page')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <div class="form-text small" style="color: var(--shms-subtle);">
                                    Governs page size in Hostel Admin Management and User Management directories.
                                </div>
                            </div>

                            <div class="col-md-6">
                                <span class="form-label small fw-bold d-block" style="color: var(--shms-heading);">
                                    Institutional Currency
                                </span>
                                <div class="shms-config-readonly-field" aria-readonly="true">
                                    <span class="fw-semibold font-mono-tabular">INR (&#8377;)</span>
                                    <span class="shms-status-badge">Fixed &middot; Read-Only</span>
                                </div>
                                <div class="form-text small" style="color: var(--shms-subtle);">
                                    Single-hostel Indian Rupee standard; locked against modification.
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Section B: Security & Access Policies --}}
                <section class="shms-admin-card mb-4" aria-labelledby="shmsSecurityHeading">
                    <div class="shms-admin-card-head d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <h2 id="shmsSecurityHeading" class="font-editorial fs-4 mb-0" style="color: var(--shms-heading);">
                                Security &amp; Access Policies
                            </h2>
                            <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">
                                Live runtime controls for password creation, login throttling, and password-reset expiry
                            </div>
                        </div>
                        <span class="shms-config-section-tag"><i class="bi bi-lock" aria-hidden="true"></i>Security</span>
                    </div>

                    <div class="shms-admin-card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="cfg_password_min_length" class="form-label small fw-bold" style="color: var(--shms-heading);">
                                    Minimum Password Length
                                </label>
                                <input
                                    id="cfg_password_min_length"
                                    type="number"
                                    name="password_min_length"
                                    class="form-control font-mono-tabular @error('password_min_length') is-invalid @enderror"
                                    value="{{ old('password_min_length', $values['password_min_length']) }}"
                                    min="8"
                                    max="32"
                                    step="1"
                                    required>
                                @error('password_min_length')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <div class="form-text small" style="color: var(--shms-subtle);">
                                    Allowed range: 8&ndash;32 characters (security baseline floor: 8).
                                </div>
                            </div>

                            <div class="col-md-6">
                                <span class="form-label small fw-bold d-block" style="color: var(--shms-heading);">
                                    Mandatory Password Baseline
                                </span>
                                <div class="shms-config-readonly-field" aria-readonly="true">
                                    <span>Letters &amp; Numbers Required</span>
                                    <span class="shms-status-badge shms-status-badge--active">Always Enforced</span>
                                </div>
                                <div class="form-text small" style="color: var(--shms-subtle);">
                                    Applied across account provisioning, password change, and password reset.
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <div class="shms-policy-toggle-row h-100">
                                    <input type="hidden" name="password_require_mixed_case" value="0">
                                    <div class="form-check form-switch mb-1">
                                        <input
                                            id="cfg_password_require_mixed_case"
                                            type="checkbox"
                                            name="password_require_mixed_case"
                                            value="1"
                                            class="form-check-input @error('password_require_mixed_case') is-invalid @enderror"
                                            @checked($mixedCaseChecked)>
                                        <label for="cfg_password_require_mixed_case" class="form-check-label small fw-bold" style="color: var(--shms-heading);">
                                            Require Mixed-Case Letters
                                        </label>
                                    </div>
                                    <div class="small" style="font-size: 0.77rem; color: var(--shms-muted);">
                                        Require both uppercase and lowercase letters in newly created or updated passwords.
                                    </div>
                                    @error('password_require_mixed_case')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="shms-policy-toggle-row h-100">
                                    <input type="hidden" name="password_require_symbols" value="0">
                                    <div class="form-check form-switch mb-1">
                                        <input
                                            id="cfg_password_require_symbols"
                                            type="checkbox"
                                            name="password_require_symbols"
                                            value="1"
                                            class="form-check-input @error('password_require_symbols') is-invalid @enderror"
                                            @checked($symbolsChecked)>
                                        <label for="cfg_password_require_symbols" class="form-check-label small fw-bold" style="color: var(--shms-heading);">
                                            Require Symbol Character
                                        </label>
                                    </div>
                                    <div class="small" style="font-size: 0.77rem; color: var(--shms-muted);">
                                        Require at least one special character (such as <code>! @ # $ %</code>) in new passwords.
                                    </div>
                                    @error('password_require_symbols')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="cfg_login_max_attempts" class="form-label small fw-bold" style="color: var(--shms-heading);">
                                    Max Login Attempts
                                </label>
                                <input
                                    id="cfg_login_max_attempts"
                                    type="number"
                                    name="login_max_attempts"
                                    class="form-control font-mono-tabular @error('login_max_attempts') is-invalid @enderror"
                                    value="{{ old('login_max_attempts', $values['login_max_attempts']) }}"
                                    min="3"
                                    max="10"
                                    step="1"
                                    required>
                                @error('login_max_attempts')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <div class="form-text small" style="color: var(--shms-subtle);">
                                    3&ndash;10 failed attempts (default: {{ $defaults['login_max_attempts'] }}).
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label for="cfg_login_lockout_seconds" class="form-label small fw-bold" style="color: var(--shms-heading);">
                                    Lockout Duration (Seconds)
                                </label>
                                <input
                                    id="cfg_login_lockout_seconds"
                                    type="number"
                                    name="login_lockout_seconds"
                                    class="form-control font-mono-tabular @error('login_lockout_seconds') is-invalid @enderror"
                                    value="{{ old('login_lockout_seconds', $values['login_lockout_seconds']) }}"
                                    min="30"
                                    max="900"
                                    step="1"
                                    required>
                                @error('login_lockout_seconds')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <div class="form-text small" style="color: var(--shms-subtle);">
                                    30&ndash;900 seconds (default: {{ $defaults['login_lockout_seconds'] }}s).
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label for="cfg_password_reset_expire_minutes" class="form-label small fw-bold" style="color: var(--shms-heading);">
                                    Reset Link Expiry (Minutes)
                                </label>
                                <input
                                    id="cfg_password_reset_expire_minutes"
                                    type="number"
                                    name="password_reset_expire_minutes"
                                    class="form-control font-mono-tabular @error('password_reset_expire_minutes') is-invalid @enderror"
                                    value="{{ old('password_reset_expire_minutes', $values['password_reset_expire_minutes']) }}"
                                    min="15"
                                    max="120"
                                    step="1"
                                    required>
                                @error('password_reset_expire_minutes')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <div class="form-text small" style="color: var(--shms-subtle);">
                                    15&ndash;120 minutes (default: {{ $defaults['password_reset_expire_minutes'] }}m).
                                </div>
                            </div>
                        </div>

                        <hr class="my-4" style="border-color: var(--shms-border);">

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">
                                Existing account passwords remain untouched; updated password rules apply to subsequent creations and password changes.
                            </div>
                            <button
                                type="submit"
                                class="btn btn-shms-burgundy"
                                :disabled="submitting"
                                @if(!$storageAvailable) disabled @endif>
                                <span x-show="!submitting">
                                    <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Save Changes
                                </span>
                                <span x-show="submitting" x-cloak>
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Saving...
                                </span>
                            </button>
                        </div>
                    </div>
                </section>
            </form>
        </div>

        {{-- Right Column: Read-Only Infrastructure Diagnostics & Module Boundaries --}}
        <div class="col-lg-4">
            <aside class="shms-admin-card mb-4" aria-labelledby="shmsDiagnosticsHeading">
                <div class="shms-admin-card-head d-flex align-items-center justify-content-between gap-2">
                    <h3 id="shmsDiagnosticsHeading" class="font-editorial fs-5 mb-0" style="color: var(--shms-heading);">
                        Infrastructure Diagnostics
                    </h3>
                    <span class="shms-status-badge">Read-Only</span>
                </div>

                <div class="shms-admin-card-body small">
                    <div class="shms-diag-item">
                        <div class="fw-semibold" style="color: var(--shms-muted);">Architecture</div>
                        <div class="fw-bold mt-1" style="color: var(--shms-heading);">{{ $diagnostics['architecture'] }}</div>
                    </div>

                    <div class="shms-diag-item d-flex align-items-center justify-content-between gap-2">
                        <span class="fw-semibold" style="color: var(--shms-muted);">Database Driver</span>
                        <span class="font-mono-tabular fw-bold" style="color: var(--shms-heading);">{{ $diagnostics['database_driver'] }}</span>
                    </div>

                    <div class="shms-diag-item d-flex align-items-center justify-content-between gap-2">
                        <span class="fw-semibold" style="color: var(--shms-muted);">Session Driver &amp; Lifetime</span>
                        <span class="font-mono-tabular fw-bold" style="color: var(--shms-heading);">
                            {{ $diagnostics['session_driver'] }} ({{ $diagnostics['session_lifetime'] }} min)
                        </span>
                    </div>

                    <div class="shms-diag-item d-flex align-items-center justify-content-between gap-2">
                        <span class="fw-semibold" style="color: var(--shms-muted);">Cache Driver</span>
                        <span class="font-mono-tabular fw-bold" style="color: var(--shms-heading);">{{ $diagnostics['cache_driver'] }}</span>
                    </div>

                    <div class="shms-diag-item">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                            <span class="fw-semibold" style="color: var(--shms-muted);">Mail Driver</span>
                            <span class="font-mono-tabular fw-bold" style="color: var(--shms-heading);">{{ $diagnostics['mail_driver'] }}</span>
                        </div>
                        <span class="shms-status-badge shms-status-badge--planned">
                            {{ $diagnostics['mail_status'] }}
                        </span>
                    </div>

                    <p class="mb-0 mt-3" style="font-size: 0.76rem; color: var(--shms-subtle);">
                        Environment credentials, encryption keys, and connection secrets are never exposed or editable through the web portal.
                    </p>
                </div>
            </aside>

            <aside class="shms-admin-card" aria-labelledby="shmsBoundariesHeading">
                <div class="shms-admin-card-head">
                    <h3 id="shmsBoundariesHeading" class="font-editorial fs-5 mb-0" style="color: var(--shms-heading);">
                        Module Boundaries
                    </h3>
                </div>
                <div class="shms-admin-card-body small" style="color: var(--shms-muted);">
                    <ul class="ps-3 mb-0" style="line-height: 1.65;">
                        <li class="mb-2">
                            <strong style="color: var(--shms-heading);">Application Settings (Planned):</strong>
                            Public homepage notices, admission enquiry intake toggles, and notification preferences.
                        </li>
                        <li>
                            <strong style="color: var(--shms-heading);">Hostel Profile M1 (Future Hostel Admin):</strong>
                            Official residence identity, postal address, contact numbers, facilities, photos, and compliance records.
                        </li>
                    </ul>
                </div>
            </aside>
        </div>
    </div>

    {{-- Reset-to-Default Confirmation Modal --}}
    <div class="modal fade shms-modal" id="shmsResetSystemConfigModal" tabindex="-1" aria-labelledby="shmsResetSystemConfigTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title font-editorial fs-3 mb-0" id="shmsResetSystemConfigTitle" style="color: var(--shms-heading);">
                        Reset to Canonical Defaults
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form
                    action="{{ route('portal.super-admin.system-configuration.reset') }}"
                    method="POST"
                    x-data="{ resetting: false }"
                    @submit="resetting = true">
                    @csrf
                    <div class="modal-body small" style="color: var(--shms-muted);">
                        <p class="mb-2" style="color: var(--shms-heading);">
                            Restore all System Configuration options to their canonical defaults?
                        </p>
                        <ul class="ps-3 mb-2">
                            <li>Timezone: <code>{{ $defaults['timezone_display'] }}</code>, Pagination: <code>{{ $defaults['admin_per_page'] }}</code> per page</li>
                            <li>Password minimum length: <code>{{ $defaults['password_min_length'] }}</code> (letters &amp; numbers mandatory)</li>
                            <li>Login throttling: <code>{{ $defaults['login_max_attempts'] }}</code> attempts / <code>{{ $defaults['login_lockout_seconds'] }}s</code> lockout</li>
                            <li>Password-reset link expiry: <code>{{ $defaults['password_reset_expire_minutes'] }}</code> minutes</li>
                        </ul>
                        <p class="mb-0">
                            All custom overrides will be removed and a <code>system_configuration.reset</code> event will be recorded in the audit log.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-shms-outline btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-shms-burgundy btn-sm" :disabled="resetting">
                            <span x-show="!resetting">Confirm Reset</span>
                            <span x-show="resetting" x-cloak>
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Resetting...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
