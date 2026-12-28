@extends('layouts.super-admin')

@section('title', 'User Details | SHMS Super Admin')
@section('page_title', 'User Details')
@section('breadcrumb', 'User Details')

@push('styles')
<style>
    .shms-role-badge {
        display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.24rem 0.65rem; border-radius: 999px;
        font-size: 0.72rem; font-weight: 700; border: 1px solid var(--shms-border); background-color: var(--shms-bg); color: var(--shms-heading);
    }
    .shms-role-badge--super_admin { background-color: var(--shms-blush); border-color: var(--shms-champagne); color: var(--shms-primary); }
    .shms-role-badge--hostel_admin { background-color: var(--shms-white); border-color: var(--shms-border-strong); color: var(--shms-primary); }
    .shms-role-badge--hostel_warden { background-color: rgba(243, 198, 181, 0.35); border-color: var(--shms-secondary); }
</style>
@endpush

@section('content')
    @php
        $roleLabels = [
            'super_admin' => 'Super Admin',
            'hostel_admin' => 'Hostel Admin',
            'hostel_warden' => 'Hostel Warden',
            'hostel_student' => 'Hostel Student',
        ];
        $roleLabel = $roleLabels[$target->role] ?? $target->role;
    @endphp

    @if(session('status'))
        <div class="alert alert-success small mb-4" role="status">
            <i class="bi bi-check-circle-fill me-1"></i>{{ session('status') }}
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
            <section class="shms-admin-card" aria-label="Account Details">
                <div class="shms-admin-card-head d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h2 class="font-editorial fs-4 mb-0" style="color: var(--shms-heading);">{{ $target->name }}</h2>
                        <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">Read-only account information</div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="shms-role-badge shms-role-badge--{{ $target->role }}">{{ $roleLabel }}</span>
                        @if($target->is_active)
                            <span class="shms-status-badge shms-status-badge--active">Active</span>
                        @else
                            <span class="shms-status-badge shms-status-badge--planned">Inactive</span>
                        @endif
                    </div>
                </div>
                <div class="shms-admin-card-body">
                    <div class="table-responsive mb-4">
                        <table class="table table-sm align-middle mb-0">
                            <tbody>
                                <tr style="border-color: var(--shms-border);">
                                    <th scope="row" class="small fw-semibold py-2" style="width: 36%; color: var(--shms-muted);">Full Name</th>
                                    <td class="small fw-bold py-2" style="color: var(--shms-heading);">{{ $target->name }}</td>
                                </tr>
                                <tr style="border-color: var(--shms-border);">
                                    <th scope="row" class="small fw-semibold py-2" style="color: var(--shms-muted);">Email Address</th>
                                    <td class="small font-mono-tabular py-2" style="color: var(--shms-primary);">{{ $target->email }}</td>
                                </tr>
                                <tr style="border-color: var(--shms-border);">
                                    <th scope="row" class="small fw-semibold py-2" style="color: var(--shms-muted);">Role</th>
                                    <td class="small py-2" style="color: var(--shms-heading);">{{ $roleLabel }}</td>
                                </tr>
                                <tr style="border-color: var(--shms-border);">
                                    <th scope="row" class="small fw-semibold py-2" style="color: var(--shms-muted);">Account Status</th>
                                    <td class="small py-2" style="color: var(--shms-heading);">{{ $target->is_active ? 'Active' : 'Inactive' }}</td>
                                </tr>
                                <tr style="border-color: var(--shms-border);">
                                    <th scope="row" class="small fw-semibold py-2" style="color: var(--shms-muted);">Email Verification</th>
                                    <td class="small py-2" style="color: var(--shms-heading);">
                                        @if($target->email_verified_at)
                                            Verified on {{ $target->email_verified_at->format('d M Y, h:i A') }}
                                        @else
                                            Not verified
                                        @endif
                                    </td>
                                </tr>
                                <tr style="border-color: var(--shms-border);">
                                    <th scope="row" class="small fw-semibold py-2" style="color: var(--shms-muted);">Registered</th>
                                    <td class="small font-mono-tabular py-2" style="color: var(--shms-heading);">{{ $target->created_at ? $target->created_at->format('d M Y, h:i A') : '—' }}</td>
                                </tr>
                                <tr style="border-color: var(--shms-border);">
                                    <th scope="row" class="small fw-semibold py-2" style="color: var(--shms-muted);">Last Updated</th>
                                    <td class="small font-mono-tabular py-2" style="color: var(--shms-heading);">{{ $target->updated_at ? $target->updated_at->format('d M Y, h:i A') : '—' }}</td>
                                </tr>
                                <tr style="border-color: var(--shms-border);">
                                    <th scope="row" class="small fw-semibold py-2" style="color: var(--shms-muted);">Active Sessions</th>
                                    <td class="small font-mono-tabular py-2" style="color: var(--shms-heading);">
                                        {{ $sessionCount === null ? 'Not available (session driver is not database)' : number_format($sessionCount) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('portal.super-admin.users') }}" class="btn btn-shms-outline btn-sm">
                            <i class="bi bi-arrow-left"></i><span>Back to User Directory</span>
                        </a>
                        @if($target->role === \App\Models\User::ROLE_HOSTEL_ADMIN)
                            <a href="{{ route('portal.super-admin.hostel-admins.edit', $target) }}" class="btn btn-shms-burgundy btn-sm">
                                <i class="bi bi-pencil"></i><span>Edit in Hostel Admin Management</span>
                            </a>
                        @endif
                    </div>
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <aside class="shms-admin-card" aria-label="Account Actions">
                <div class="shms-admin-card-head">
                    <h3 class="font-editorial fs-5 mb-0" style="color: var(--shms-heading);">Account Status</h3>
                </div>
                <div class="shms-admin-card-body small" style="color: var(--shms-muted);">
                    @if($target->role === \App\Models\User::ROLE_SUPER_ADMIN)
                        <div class="shms-disclosure">
                            <i class="bi bi-lock" aria-hidden="true"></i>
                            <div>Super Admin accounts are protected and read-only. They cannot be edited or deactivated here.</div>
                        </div>
                    @elseif($canManageStatus)
                        <p class="mb-3">
                            Accounts are never deleted. Deactivation preserves all historical records, revokes active sessions and blocks sign-in until reactivated.
                        </p>
                        <button
                            type="button"
                            class="btn btn-sm w-100 {{ $target->is_active ? 'btn-shms-peach' : 'btn-shms-burgundy' }}"
                            data-bs-toggle="modal"
                            data-bs-target="#shmsShowStatusModal">
                            <i class="bi {{ $target->is_active ? 'bi-person-slash' : 'bi-person-check' }}"></i>
                            <span>{{ $target->is_active ? 'Deactivate Account' : 'Activate Account' }}</span>
                        </button>
                    @else
                        <p class="mb-0">Status changes are not available for this account.</p>
                    @endif
                </div>
            </aside>
        </div>
    </div>

    @if($canManageStatus)
        <div class="modal fade shms-modal" id="shmsShowStatusModal" tabindex="-1" aria-labelledby="shmsShowStatusTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title font-editorial fs-3 mb-0" id="shmsShowStatusTitle" style="color: var(--shms-heading);">
                            {{ $target->is_active ? 'Deactivate Account' : 'Activate Account' }}
                        </h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="{{ route('portal.super-admin.users.toggle-status', $target) }}" method="POST" x-data="{ submitting: false }" @submit="submitting = true">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="redirect_to" value="show">
                        <div class="modal-body small" style="color: var(--shms-muted);">
                            <p class="mb-2" style="color: var(--shms-heading);">
                                {{ $target->is_active ? 'Deactivate' : 'Activate' }} {{ $roleLabel }} <strong>{{ $target->name }}</strong> ({{ $target->email }})?
                            </p>
                            <p class="mb-0">
                                {{ $target->is_active
                                    ? 'Active sessions will be revoked immediately and sign-in will be blocked until reactivated.'
                                    : 'This account will regain sign-in access.' }}
                            </p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-shms-outline btn-sm" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-sm {{ $target->is_active ? 'btn-shms-peach' : 'btn-shms-burgundy' }}" :disabled="submitting">
                                <span x-show="!submitting">{{ $target->is_active ? 'Deactivate Account' : 'Activate Account' }}</span>
                                <span x-show="submitting" x-cloak><span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Working...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection
