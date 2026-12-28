@extends('layouts.super-admin')

@section('title', 'Edit Hostel Admin | SHMS Super Admin')
@section('page_title', 'Edit Hostel Admin')
@section('breadcrumb', 'Edit Hostel Admin')

@section('content')
    @if(session('status'))
        <div class="alert alert-success small mb-4" role="status">
            <i class="bi bi-check-circle-fill me-1"></i>
            {{ session('status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger small mb-4" role="alert">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="shms-admin-card" x-data="{ submitting: false }" aria-label="Edit Hostel Admin Profile">
                <div class="shms-admin-card-head d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h2 class="font-editorial fs-4 mb-0" style="color: var(--shms-heading);">Profile Details</h2>
                        <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">
                            Update permitted identity fields for {{ $hostelAdmin->name }}
                        </div>
                    </div>
                    @if($hostelAdmin->is_active)
                        <span class="shms-status-badge shms-status-badge--active">Active</span>
                    @else
                        <span class="shms-status-badge shms-status-badge--planned">Inactive</span>
                    @endif
                </div>

                <div class="shms-admin-card-body">
                    <form action="{{ route('portal.super-admin.hostel-admins.update', $hostelAdmin) }}" method="POST" @submit="submitting = true" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="ha_edit_name" class="form-label small fw-bold" style="color: var(--shms-heading);">Full Name</label>
                            <input
                                id="ha_edit_name"
                                type="text"
                                name="name"
                                class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name', $hostelAdmin->name) }}"
                                minlength="2"
                                maxlength="120"
                                required
                                autocomplete="name">
                            @error('name')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="ha_edit_email" class="form-label small fw-bold" style="color: var(--shms-heading);">Email Address</label>
                            <input
                                id="ha_edit_email"
                                type="email"
                                name="email"
                                class="form-control @error('email') is-invalid @enderror"
                                value="{{ old('email', $hostelAdmin->email) }}"
                                maxlength="120"
                                required
                                autocomplete="email">
                            @error('email')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-shms-burgundy" :disabled="submitting">
                                <span x-show="!submitting"><i class="bi bi-save me-1"></i>Save Changes</span>
                                <span x-show="submitting" x-cloak>
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                    Saving...
                                </span>
                            </button>
                            <a href="{{ route('portal.super-admin.hostel-admins') }}" class="btn btn-shms-outline">
                                Back to Hostel Admins
                            </a>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <aside class="shms-admin-card mb-4" aria-label="Account Governance Summary">
                <div class="shms-admin-card-head">
                    <h3 class="font-editorial fs-5 mb-0" style="color: var(--shms-heading);">Account Status &amp; Role</h3>
                </div>
                <div class="shms-admin-card-body small" style="color: var(--shms-muted);">
                    <div class="mb-2">
                        <strong style="color: var(--shms-heading);">Assigned Role:</strong>
                        <code>{{ $hostelAdmin->role }}</code> (Immutable)
                    </div>
                    <div class="mb-2">
                        <strong style="color: var(--shms-heading);">Created:</strong>
                        <span class="font-mono-tabular">{{ $hostelAdmin->created_at ? $hostelAdmin->created_at->format('d M Y, h:i A') : '—' }}</span>
                    </div>
                    <p class="mb-3">
                        Deactivating this account preserves all historical records while immediately revoking active sessions and blocking sign-in.
                    </p>

                    <button
                        type="button"
                        class="btn btn-sm w-100 {{ $hostelAdmin->is_active ? 'btn-shms-peach' : 'btn-shms-burgundy' }}"
                        data-bs-toggle="modal"
                        data-bs-target="#shmsEditStatusConfirmModal">
                        <i class="bi {{ $hostelAdmin->is_active ? 'bi-person-slash' : 'bi-person-check' }}"></i>
                        <span>{{ $hostelAdmin->is_active ? 'Deactivate Account' : 'Activate Account' }}</span>
                    </button>
                </div>
            </aside>

            <aside class="shms-admin-card" aria-label="Password Policy">
                <div class="shms-admin-card-head">
                    <h3 class="font-editorial fs-5 mb-0" style="color: var(--shms-heading);">Credentials</h3>
                </div>
                <div class="shms-admin-card-body small" style="color: var(--shms-muted);">
                    Password hashes are never displayed or edited here. Hostel Admins update their own passwords via <strong>Change Password</strong> or recover access via <strong>Forgot Password</strong>.
                </div>
            </aside>
        </div>
    </div>

    {{-- Activation / Deactivation Confirmation Modal --}}
    <div class="modal fade shms-modal" id="shmsEditStatusConfirmModal" tabindex="-1" aria-labelledby="shmsEditStatusConfirmTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title font-editorial fs-3 mb-0" id="shmsEditStatusConfirmTitle" style="color: var(--shms-heading);">
                        {{ $hostelAdmin->is_active ? 'Deactivate Hostel Admin' : 'Activate Hostel Admin' }}
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('portal.super-admin.hostel-admins.toggle-status', $hostelAdmin) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="redirect_to" value="edit">

                    <div class="modal-body small" style="color: var(--shms-muted);">
                        <p class="mb-2" style="color: var(--shms-heading);">
                            Are you sure you want to {{ $hostelAdmin->is_active ? 'deactivate' : 'activate' }} <strong>{{ $hostelAdmin->name }}</strong> ({{ $hostelAdmin->email }})?
                        </p>
                        <p class="mb-0">
                            @if($hostelAdmin->is_active)
                                Active sessions for this account will be revoked immediately and sign-in will be blocked until reactivated.
                            @else
                                This account will regain sign-in access to the Hostel Admin portal.
                            @endif
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-shms-outline btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm {{ $hostelAdmin->is_active ? 'btn-shms-peach' : 'btn-shms-burgundy' }}">
                            {{ $hostelAdmin->is_active ? 'Deactivate Account' : 'Activate Account' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
