@extends('layouts.super-admin')

@section('title', 'User Management | SHMS Super Admin')
@section('page_title', 'User Management')
@section('breadcrumb', 'User Management')

@push('styles')
<style>
    .shms-role-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.24rem 0.65rem;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 700;
        border: 1px solid var(--shms-border);
        background-color: var(--shms-bg);
        color: var(--shms-heading);
        white-space: nowrap;
    }
    .shms-role-badge--super_admin { background-color: var(--shms-blush); border-color: var(--shms-champagne); color: var(--shms-primary); }
    .shms-role-badge--hostel_admin { background-color: var(--shms-white); border-color: var(--shms-border-strong); color: var(--shms-primary); }
    .shms-role-badge--hostel_warden { background-color: rgba(243, 198, 181, 0.35); border-color: var(--shms-secondary); color: var(--shms-heading); }
    .shms-role-badge--hostel_student { background-color: var(--shms-bg); border-color: var(--shms-border); color: var(--shms-muted); }
</style>
@endpush

@section('content')
    @php
        $roleLabels = [
            'super_admin' => ['Super Admin', 'bi-shield-lock'],
            'hostel_admin' => ['Hostel Admin', 'bi-building-gear'],
            'hostel_warden' => ['Hostel Warden', 'bi-person-badge'],
            'hostel_student' => ['Hostel Student', 'bi-mortarboard'],
        ];
        $filtersActive = $search !== '' || $role !== 'all' || $status !== 'all';
    @endphp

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

    <section class="shms-admin-card mb-4" aria-label="User Directory Summary">
        <div class="shms-admin-card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="shms-kicker mb-1">Account Governance</div>
                <h2 class="font-editorial fs-3 mb-1" style="color: var(--shms-heading);">User Directory</h2>
                <p class="small mb-2" style="color: var(--shms-muted); max-width: 70ch;">
                    All SHMS accounts for <strong>{{ config('hostel.name') }}</strong>. Accounts are activated or deactivated here, never deleted. Hostel Admin accounts are created and edited in Hostel Admin Management; Warden and Student onboarding belongs to later Hostel Admin workflows.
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
            <a href="{{ route('portal.super-admin.hostel-admins') }}" class="btn btn-shms-outline">
                <i class="bi bi-building-gear"></i>
                <span>Hostel Admin Management</span>
            </a>
        </div>
    </section>

    <section class="shms-admin-card mb-4" aria-label="Filter Users">
        <div class="shms-admin-card-body">
            <form action="{{ route('portal.super-admin.users') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-12 col-lg-4">
                    <label for="um_search" class="form-label small fw-bold" style="color: var(--shms-heading);">Search by Name or Email</label>
                    <input id="um_search" type="text" name="search" class="form-control" value="{{ $search }}" maxlength="100" placeholder="Search name or email address...">
                </div>
                <div class="col-6 col-lg-2">
                    <label for="um_role" class="form-label small fw-bold" style="color: var(--shms-heading);">Role</label>
                    <select id="um_role" name="role" class="form-select">
                        <option value="all" @selected($role === 'all')>All Users</option>
                        @foreach($roleLabels as $key => [$label])
                            <option value="{{ $key }}" @selected($role === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="um_status" class="form-label small fw-bold" style="color: var(--shms-heading);">Status</label>
                    <select id="um_status" name="status" class="form-select">
                        <option value="all" @selected($status === 'all')>All</option>
                        <option value="active" @selected($status === 'active')>Active</option>
                        <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-12 col-lg-4 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-shms-burgundy btn-sm">
                        <i class="bi bi-search"></i>
                        <span>Apply Filters</span>
                    </button>
                    @if($filtersActive)
                        <a href="{{ route('portal.super-admin.users') }}" class="btn btn-shms-outline btn-sm">
                            <i class="bi bi-arrow-counterclockwise"></i>
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </section>

    <section class="shms-admin-card" aria-label="User Directory">
        <div class="shms-admin-card-head">
            <h3 class="font-editorial fs-4 mb-0" style="color: var(--shms-heading);">Accounts</h3>
            <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">
                Showing {{ number_format($users->count()) }} of {{ number_format($users->total()) }} matching account(s)
            </div>
        </div>

        <div class="shms-admin-card-body">
            @if($users->isEmpty())
                <div class="shms-empty-state">
                    <i class="bi bi-people fs-2 d-block mb-2" style="color: var(--shms-primary);"></i>
                    @if($filtersActive)
                        <div class="fw-bold small mb-1" style="color: var(--shms-heading);">No Matching Users Found</div>
                        <p class="small mb-3" style="color: var(--shms-muted);">No accounts matched your search or filters.</p>
                        <a href="{{ route('portal.super-admin.users') }}" class="btn btn-shms-outline btn-sm">Clear Filters</a>
                    @else
                        <div class="fw-bold small mb-1" style="color: var(--shms-heading);">No User Accounts Found</div>
                        <p class="small mb-0" style="color: var(--shms-muted);">No accounts exist in the database yet.</p>
                    @endif
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr style="border-bottom: 2px solid var(--shms-border);">
                                <th scope="col" class="small text-uppercase" style="font-size: 0.72rem; color: var(--shms-muted);">Name</th>
                                <th scope="col" class="small text-uppercase" style="font-size: 0.72rem; color: var(--shms-muted);">Email</th>
                                <th scope="col" class="small text-uppercase" style="font-size: 0.72rem; color: var(--shms-muted);">Role</th>
                                <th scope="col" class="small text-uppercase" style="font-size: 0.72rem; color: var(--shms-muted);">Status</th>
                                <th scope="col" class="small text-uppercase" style="font-size: 0.72rem; color: var(--shms-muted);">Registered</th>
                                <th scope="col" class="small text-uppercase text-end" style="font-size: 0.72rem; color: var(--shms-muted);">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($users as $account)
                                @php
                                    [$roleLabel, $roleIcon] = $roleLabels[$account->role] ?? [$account->role, 'bi-person'];
                                    $manageable = \App\Services\AccountStatusService::isManageable($account) && $account->id !== $user->id;
                                @endphp
                                <tr style="border-color: var(--shms-border);">
                                    <td class="py-3 fw-bold small" style="color: var(--shms-heading);">
                                        {{ $account->name }}
                                        @if($account->id === $user->id)
                                            <span class="small fw-normal" style="color: var(--shms-subtle);">(You)</span>
                                        @endif
                                    </td>
                                    <td class="py-3 small font-mono-tabular" style="color: var(--shms-primary);">{{ $account->email }}</td>
                                    <td class="py-3">
                                        <span class="shms-role-badge shms-role-badge--{{ $account->role }}">
                                            <i class="bi {{ $roleIcon }}" aria-hidden="true"></i>{{ $roleLabel }}
                                        </span>
                                    </td>
                                    <td class="py-3">
                                        @if($account->is_active)
                                            <span class="shms-status-badge shms-status-badge--active"><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Active</span></span>
                                        @else
                                            <span class="shms-status-badge shms-status-badge--planned"><i class="bi bi-slash-circle" aria-hidden="true"></i><span>Inactive</span></span>
                                        @endif
                                    </td>
                                    <td class="py-3 small font-mono-tabular" style="color: var(--shms-muted);">
                                        {{ $account->created_at ? $account->created_at->format('d M Y') : '—' }}
                                    </td>
                                    <td class="py-3 text-end">
                                        <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                            <a href="{{ route('portal.super-admin.users.show', $account) }}" class="btn btn-shms-outline btn-sm">
                                                <i class="bi bi-eye"></i><span>View</span>
                                            </a>
                                            @if($account->role === \App\Models\User::ROLE_HOSTEL_ADMIN)
                                                <a href="{{ route('portal.super-admin.hostel-admins.edit', $account) }}" class="btn btn-shms-outline btn-sm">
                                                    <i class="bi bi-pencil"></i><span>Edit</span>
                                                </a>
                                            @endif
                                            @if($manageable)
                                                <button
                                                    type="button"
                                                    class="btn btn-sm {{ $account->is_active ? 'btn-shms-peach' : 'btn-shms-burgundy' }}"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#shmsUserStatusModal"
                                                    data-action-url="{{ route('portal.super-admin.users.toggle-status', $account) }}"
                                                    data-user-name="{{ $account->name }}"
                                                    data-user-email="{{ $account->email }}"
                                                    data-user-role="{{ $roleLabel }}"
                                                    data-target-action="{{ $account->is_active ? 'deactivate' : 'activate' }}">
                                                    <i class="bi {{ $account->is_active ? 'bi-person-slash' : 'bi-person-check' }}"></i>
                                                    <span>{{ $account->is_active ? 'Deactivate' : 'Activate' }}</span>
                                                </button>
                                            @elseif($account->role === \App\Models\User::ROLE_SUPER_ADMIN)
                                                <span class="shms-status-badge shms-status-badge--planned" title="Super Admin accounts are protected and read-only.">
                                                    <i class="bi bi-lock" aria-hidden="true"></i><span>Protected</span>
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($users->hasPages())
                    <div class="mt-4 d-flex justify-content-end">
                        {{ $users->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            @endif
        </div>
    </section>

    <div class="modal fade shms-modal" id="shmsUserStatusModal" tabindex="-1" aria-labelledby="shmsUserStatusTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title font-editorial fs-3 mb-0" id="shmsUserStatusTitle" style="color: var(--shms-heading);">Confirm Account Status Change</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="shmsUserStatusForm" method="POST" action="" x-data="{ submitting: false }" @submit="submitting = true">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="search" value="{{ $search }}">
                    <input type="hidden" name="role" value="{{ $role }}">
                    <input type="hidden" name="status" value="{{ $status }}">
                    <input type="hidden" name="page" value="{{ $users->currentPage() }}">
                    <div class="modal-body small" style="color: var(--shms-muted);">
                        <p class="mb-2" id="shmsUserStatusText" style="color: var(--shms-heading);"></p>
                        <p class="mb-0" id="shmsUserStatusNote"></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-shms-outline btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="shmsUserStatusSubmit" class="btn btn-shms-burgundy btn-sm" :disabled="submitting">
                            <span x-show="!submitting" id="shmsUserStatusLabel">Confirm</span>
                            <span x-show="submitting" x-cloak><span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Working...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('shmsUserStatusModal');
        if (!modal) return;
        modal.addEventListener('show.bs.modal', function (event) {
            const t = event.relatedTarget;
            if (!t) return;
            const action = t.getAttribute('data-target-action') || 'deactivate';
            const name = t.getAttribute('data-user-name') || '';
            const email = t.getAttribute('data-user-email') || '';
            const role = t.getAttribute('data-user-role') || '';
            document.getElementById('shmsUserStatusForm').setAttribute('action', t.getAttribute('data-action-url') || '');
            const submit = document.getElementById('shmsUserStatusSubmit');
            if (action === 'deactivate') {
                document.getElementById('shmsUserStatusTitle').textContent = 'Deactivate Account';
                document.getElementById('shmsUserStatusText').textContent = `Deactivate ${role} ${name} (${email})?`;
                document.getElementById('shmsUserStatusNote').textContent = 'Active sessions will be revoked immediately and sign-in will be blocked until the account is reactivated. No records are deleted.';
                document.getElementById('shmsUserStatusLabel').textContent = 'Deactivate Account';
                submit.className = 'btn btn-shms-peach btn-sm';
            } else {
                document.getElementById('shmsUserStatusTitle').textContent = 'Activate Account';
                document.getElementById('shmsUserStatusText').textContent = `Activate ${role} ${name} (${email})?`;
                document.getElementById('shmsUserStatusNote').textContent = 'This account will regain sign-in access.';
                document.getElementById('shmsUserStatusLabel').textContent = 'Activate Account';
                submit.className = 'btn btn-shms-burgundy btn-sm';
            }
        });
    });
</script>
@endpush
