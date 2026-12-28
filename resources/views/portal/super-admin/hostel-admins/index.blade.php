@extends('layouts.super-admin')

@section('title', 'Hostel Admin Management | SHMS Super Admin')
@section('page_title', 'Hostel Admin Management')
@section('breadcrumb', 'Hostel Admin Management')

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

    {{-- Header Summary & Create Action --}}
    <section class="shms-admin-card mb-4" aria-label="Hostel Admin Summary">
        <div class="shms-admin-card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="shms-kicker mb-1">Role Governance</div>
                <h2 class="font-editorial fs-3 mb-1" style="color: var(--shms-heading);">
                    Hostel Admin Accounts
                </h2>
                <p class="small mb-2" style="color: var(--shms-muted); max-width: 68ch;">
                    Manage authorized Hostel Admin accounts for <strong>{{ config('hostel.name') }}</strong>. Accounts created here are strictly assigned the <code>hostel_admin</code> role; use activation status rather than deletion to preserve historical records.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <span class="shms-status-badge">
                        <i class="bi bi-people" aria-hidden="true"></i>
                        <span>Total: <strong class="font-mono-tabular">{{ number_format($summary['total']) }}</strong></span>
                    </span>
                    <span class="shms-status-badge shms-status-badge--active">
                        <i class="bi bi-check-circle" aria-hidden="true"></i>
                        <span>Active: <strong class="font-mono-tabular">{{ number_format($summary['active']) }}</strong></span>
                    </span>
                    <span class="shms-status-badge shms-status-badge--planned">
                        <i class="bi bi-slash-circle" aria-hidden="true"></i>
                        <span>Inactive: <strong class="font-mono-tabular">{{ number_format($summary['inactive']) }}</strong></span>
                    </span>
                </div>
            </div>

            <div>
                <a href="{{ route('portal.super-admin.hostel-admins.create') }}" class="btn btn-shms-burgundy">
                    <i class="bi bi-person-plus"></i>
                    <span>Create Hostel Admin</span>
                </a>
            </div>
        </div>
    </section>

    {{-- Search & Filter Controls --}}
    <section class="shms-admin-card mb-4" aria-label="Filter Hostel Admins">
        <div class="shms-admin-card-body">
            <form action="{{ route('portal.super-admin.hostel-admins') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-12 col-md-6 col-lg-5">
                    <label for="ha_search" class="form-label small fw-bold" style="color: var(--shms-heading);">
                        Search by Name or Email
                    </label>
                    <input
                        id="ha_search"
                        type="text"
                        name="search"
                        class="form-control"
                        value="{{ $search }}"
                        maxlength="100"
                        placeholder="Search name or email address...">
                </div>

                <div class="col-12 col-sm-6 col-md-3 col-lg-3">
                    <label for="ha_status" class="form-label small fw-bold" style="color: var(--shms-heading);">
                        Account Status
                    </label>
                    <select id="ha_status" name="status" class="form-select">
                        <option value="all" @selected($status === 'all')>All Accounts</option>
                        <option value="active" @selected($status === 'active')>Active Only</option>
                        <option value="inactive" @selected($status === 'inactive')>Inactive Only</option>
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-md-3 col-lg-4 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-shms-burgundy btn-sm">
                        <i class="bi bi-search"></i>
                        <span>Apply Filters</span>
                    </button>
                    @if($search !== '' || $status !== 'all')
                        <a href="{{ route('portal.super-admin.hostel-admins') }}" class="btn btn-shms-outline btn-sm">
                            <i class="bi bi-arrow-counterclockwise"></i>
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </section>

    {{-- Hostel Admin Directory Table --}}
    <section class="shms-admin-card" aria-label="Hostel Admin Directory">
        <div class="shms-admin-card-head d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h3 class="font-editorial fs-4 mb-0" style="color: var(--shms-heading);">Registered Hostel Admins</h3>
                <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">
                    Showing {{ number_format($hostelAdmins->count()) }} of {{ number_format($hostelAdmins->total()) }} matching account(s)
                </div>
            </div>
        </div>

        <div class="shms-admin-card-body">
            @if($hostelAdmins->isEmpty())
                <div class="shms-empty-state">
                    <i class="bi bi-building-gear fs-2 d-block mb-2" style="color: var(--shms-primary);"></i>
                    @if($search !== '' || $status !== 'all')
                        <div class="fw-bold small mb-1" style="color: var(--shms-heading);">No Matching Hostel Admins Found</div>
                        <p class="small mb-3" style="color: var(--shms-muted);">
                            No Hostel Admin accounts matched your current search or status filter.
                        </p>
                        <a href="{{ route('portal.super-admin.hostel-admins') }}" class="btn btn-shms-outline btn-sm">
                            Clear Filters
                        </a>
                    @else
                        <div class="fw-bold small mb-1" style="color: var(--shms-heading);">No Hostel Admin Accounts Created Yet</div>
                        <p class="small mb-3" style="color: var(--shms-muted);">
                            Create the first Hostel Admin account for {{ config('hostel.name') }} to enable hostel administration onboarding.
                        </p>
                        <a href="{{ route('portal.super-admin.hostel-admins.create') }}" class="btn btn-shms-burgundy btn-sm">
                            <i class="bi bi-person-plus"></i>
                            <span>Create Hostel Admin</span>
                        </a>
                    @endif
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr style="border-bottom: 2px solid var(--shms-border);">
                                <th scope="col" class="small text-uppercase" style="font-size: 0.72rem; color: var(--shms-muted);">Name</th>
                                <th scope="col" class="small text-uppercase" style="font-size: 0.72rem; color: var(--shms-muted);">Email</th>
                                <th scope="col" class="small text-uppercase" style="font-size: 0.72rem; color: var(--shms-muted);">Status</th>
                                <th scope="col" class="small text-uppercase" style="font-size: 0.72rem; color: var(--shms-muted);">Created</th>
                                <th scope="col" class="small text-uppercase text-end" style="font-size: 0.72rem; color: var(--shms-muted);">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($hostelAdmins as $admin)
                                <tr style="border-color: var(--shms-border);">
                                    <td class="py-3 fw-bold small" style="color: var(--shms-heading);">
                                        {{ $admin->name }}
                                    </td>
                                    <td class="py-3 small font-mono-tabular" style="color: var(--shms-primary);">
                                        {{ $admin->email }}
                                    </td>
                                    <td class="py-3">
                                        @if($admin->is_active)
                                            <span class="shms-status-badge shms-status-badge--active">
                                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                                <span>Active</span>
                                            </span>
                                        @else
                                            <span class="shms-status-badge shms-status-badge--planned">
                                                <i class="bi bi-slash-circle" aria-hidden="true"></i>
                                                <span>Inactive</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 small font-mono-tabular" style="color: var(--shms-muted);">
                                        {{ $admin->created_at ? $admin->created_at->format('d M Y, h:i A') : '—' }}
                                    </td>
                                    <td class="py-3 text-end">
                                        <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                            <a href="{{ route('portal.super-admin.hostel-admins.edit', $admin) }}" class="btn btn-shms-outline btn-sm">
                                                <i class="bi bi-pencil"></i>
                                                <span>Edit</span>
                                            </a>

                                            <button
                                                type="button"
                                                class="btn btn-sm {{ $admin->is_active ? 'btn-shms-peach' : 'btn-shms-burgundy' }}"
                                                data-bs-toggle="modal"
                                                data-bs-target="#shmsStatusConfirmModal"
                                                data-action-url="{{ route('portal.super-admin.hostel-admins.toggle-status', $admin) }}"
                                                data-admin-name="{{ $admin->name }}"
                                                data-admin-email="{{ $admin->email }}"
                                                data-target-action="{{ $admin->is_active ? 'deactivate' : 'activate' }}">
                                                <i class="bi {{ $admin->is_active ? 'bi-person-slash' : 'bi-person-check' }}"></i>
                                                <span>{{ $admin->is_active ? 'Deactivate' : 'Activate' }}</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($hostelAdmins->hasPages())
                    <div class="mt-4 d-flex justify-content-end">
                        {{ $hostelAdmins->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            @endif
        </div>
    </section>

    {{-- Activation / Deactivation Confirmation Dialog --}}
    <div class="modal fade shms-modal" id="shmsStatusConfirmModal" tabindex="-1" aria-labelledby="shmsStatusConfirmTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title font-editorial fs-3 mb-0" id="shmsStatusConfirmTitle" style="color: var(--shms-heading);">
                        Confirm Account Status Change
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="shmsStatusConfirmForm" method="POST" action="">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="search" value="{{ $search }}">
                    <input type="hidden" name="status" value="{{ $status }}">
                    <input type="hidden" name="page" value="{{ $hostelAdmins->currentPage() }}">

                    <div class="modal-body small" style="color: var(--shms-muted);">
                        <p class="mb-2" id="shmsStatusConfirmText" style="color: var(--shms-heading);"></p>
                        <p class="mb-0" id="shmsStatusConfirmNote"></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-shms-outline btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="shmsStatusConfirmSubmit" class="btn btn-shms-burgundy btn-sm">Confirm</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('shmsStatusConfirmModal');
        if (!modal) return;

        modal.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const actionUrl = trigger.getAttribute('data-action-url') || '';
            const adminName = trigger.getAttribute('data-admin-name') || '';
            const adminEmail = trigger.getAttribute('data-admin-email') || '';
            const targetAction = trigger.getAttribute('data-target-action') || 'deactivate';

            const form = document.getElementById('shmsStatusConfirmForm');
            const titleEl = document.getElementById('shmsStatusConfirmTitle');
            const textEl = document.getElementById('shmsStatusConfirmText');
            const noteEl = document.getElementById('shmsStatusConfirmNote');
            const submitBtn = document.getElementById('shmsStatusConfirmSubmit');

            if (form) form.setAttribute('action', actionUrl);

            if (targetAction === 'deactivate') {
                if (titleEl) titleEl.textContent = 'Deactivate Hostel Admin';
                if (textEl) textEl.textContent = `Are you sure you want to deactivate ${adminName} (${adminEmail})?`;
                if (noteEl) noteEl.textContent = 'Active sessions for this account will be revoked immediately, and the user will be blocked from signing in until reactivated.';
                if (submitBtn) {
                    submitBtn.textContent = 'Deactivate Account';
                    submitBtn.className = 'btn btn-shms-peach btn-sm';
                }
            } else {
                if (titleEl) titleEl.textContent = 'Activate Hostel Admin';
                if (textEl) textEl.textContent = `Are you sure you want to activate ${adminName} (${adminEmail})?`;
                if (noteEl) noteEl.textContent = 'This account will regain sign-in access to the Hostel Admin portal.';
                if (submitBtn) {
                    submitBtn.textContent = 'Activate Account';
                    submitBtn.className = 'btn btn-shms-burgundy btn-sm';
                }
            }
        });
    });
</script>
@endpush
