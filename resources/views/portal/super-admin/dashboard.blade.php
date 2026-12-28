@extends('layouts.super-admin')

@section('title', 'Super Admin Dashboard | SHMS')
@section('page_title', 'Super Admin Overview')
@section('breadcrumb', 'Dashboard')

@section('content')
    {{-- Welcome & Architectural Scope Banner --}}
    <section class="shms-admin-card mb-4" aria-label="Super Admin Session Summary">
        <div class="shms-admin-card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="shms-kicker mb-1">Single Hostel Administration</div>
                <h2 class="font-editorial fs-3 mb-1" style="color: var(--shms-heading);">
                    Welcome, {{ $user->name }}
                </h2>
                <p class="small mb-0" style="color: var(--shms-muted); max-width: 68ch;">
                    Live database metrics for <strong>{{ config('hostel.name') }}</strong>. User provisioning and role management workflows beyond initial Super Admin setup are scheduled for Phase 2B.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('portal.super-admin.profile') }}" class="btn btn-shms-outline btn-sm">
                    <i class="bi bi-person-vcard"></i>
                    <span>My Profile</span>
                </a>
                <a href="{{ route('password.change') }}" class="btn btn-shms-burgundy btn-sm">
                    <i class="bi bi-key"></i>
                    <span>Change Password</span>
                </a>
            </div>
        </div>
    </section>

    {{-- Real Database User Metrics --}}
    @php
        $summaryCards = [
            [
                'label' => 'Total Users',
                'value' => $metrics['total_users'],
                'note' => $metrics['total_users'] === 0 ? 'No user accounts in database' : 'All registered SHMS accounts',
                'icon' => 'bi-people',
            ],
            [
                'label' => 'Active Users',
                'value' => $metrics['active_users'],
                'note' => $metrics['active_users'] === 0 ? 'No active accounts' : 'Enabled for portal sign-in',
                'icon' => 'bi-person-check',
            ],
            [
                'label' => 'Inactive Users',
                'value' => $metrics['inactive_users'],
                'note' => $metrics['inactive_users'] === 0 ? 'No suspended or inactive accounts' : 'Blocked from portal sign-in',
                'icon' => 'bi-person-slash',
            ],
            [
                'label' => 'Hostel Admins',
                'value' => $metrics['hostel_admins'],
                'note' => $metrics['hostel_admins'] === 0 ? 'No Hostel Admins provisioned yet' : 'Operations & admissions leads',
                'icon' => 'bi-building-gear',
            ],
            [
                'label' => 'Wardens',
                'value' => $metrics['wardens'],
                'note' => $metrics['wardens'] === 0 ? 'No Wardens provisioned yet' : 'Attendance & discipline staff',
                'icon' => 'bi-person-badge',
            ],
            [
                'label' => 'Students',
                'value' => $metrics['students'],
                'note' => $metrics['students'] === 0 ? 'No Student accounts provisioned yet' : 'Registered hostel residents',
                'icon' => 'bi-mortarboard',
            ],
        ];
    @endphp

    <section class="mb-4" aria-label="Database User Metrics">
        <div class="row g-3">
            @foreach($summaryCards as $card)
                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="shms-stat-card d-flex align-items-start justify-content-between gap-3">
                        <div class="min-w-0">
                            <div class="small fw-bold text-uppercase mb-1" style="font-size: 0.72rem; letter-spacing: 0.08em; color: var(--shms-muted);">
                                {{ $card['label'] }}
                            </div>
                            <div class="font-editorial font-mono-tabular fw-bold" style="font-size: 2.15rem; line-height: 1.05; color: var(--shms-heading);">
                                {{ number_format($card['value']) }}
                            </div>
                            <div class="small mt-1" style="font-size: 0.78rem; color: var(--shms-subtle);">
                                {{ $card['note'] }}
                            </div>
                        </div>
                        <span class="shms-stat-icon" aria-hidden="true">
                            <i class="bi {{ $card['icon'] }}"></i>
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <div class="row g-4">
        {{-- Role Breakdown & Empty State --}}
        <div class="col-lg-7">
            <section class="shms-admin-card h-100" aria-label="Role Distribution">
                <div class="shms-admin-card-head d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h2 class="font-editorial fs-4 mb-0" style="color: var(--shms-heading);">Account Distribution by Role</h2>
                        <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">Live counts queried from the <code>users</code> table</div>
                    </div>
                    <span class="shms-status-badge shms-status-badge--active">Live MySQL Metrics</span>
                </div>

                <div class="shms-admin-card-body">
                    @if($metrics['total_users'] === 0)
                        <div class="shms-empty-state">
                            <i class="bi bi-database fs-3 d-block mb-2" style="color: var(--shms-primary);"></i>
                            <div class="fw-bold small mb-1" style="color: var(--shms-heading);">No User Records Found</div>
                            <p class="small mb-0" style="color: var(--shms-muted);">
                                No user accounts currently exist in the database.
                            </p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr style="border-bottom: 2px solid var(--shms-border);">
                                        <th scope="col" class="small text-uppercase" style="font-size: 0.72rem; color: var(--shms-muted);">Role</th>
                                        <th scope="col" class="small text-uppercase text-end" style="font-size: 0.72rem; color: var(--shms-muted);">Total</th>
                                        <th scope="col" class="small text-uppercase text-end" style="font-size: 0.72rem; color: var(--shms-muted);">Active</th>
                                        <th scope="col" class="small text-uppercase text-end" style="font-size: 0.72rem; color: var(--shms-muted);">Inactive</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($metrics['role_breakdown'] as $roleRow)
                                        <tr style="border-color: var(--shms-border);">
                                            <td class="py-2">
                                                <span class="d-inline-flex align-items-center gap-2 fw-semibold small" style="color: var(--shms-heading);">
                                                    <i class="bi {{ $roleRow['icon'] }}" style="color: var(--shms-primary);" aria-hidden="true"></i>
                                                    <span>{{ $roleRow['label'] }}</span>
                                                </span>
                                            </td>
                                            <td class="text-end font-mono-tabular fw-bold small">{{ number_format($roleRow['total']) }}</td>
                                            <td class="text-end font-mono-tabular small" style="color: #26594B;">{{ number_format($roleRow['active']) }}</td>
                                            <td class="text-end font-mono-tabular small" style="color: var(--shms-muted);">{{ number_format($roleRow['inactive']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if($metrics['operational_users'] === 0)
                            <div class="shms-disclosure mt-3">
                                <i class="bi bi-info-circle" aria-hidden="true"></i>
                                <div>
                                    <strong>No Hostel Admin, Warden, or Student accounts exist yet.</strong>
                                    Only the Super Admin account is currently registered. Staff and resident provisioning will be enabled in Phase 2B.
                                </div>
                            </div>
                        @endif
                    @endif
                </div>
            </section>
        </div>

        {{-- Recent Administrative Activity (Real Database Audit Records) --}}
        <div class="col-lg-5">
            <section class="shms-admin-card h-100" aria-label="Recent Administrative Activity">
                <div class="shms-admin-card-head d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h2 class="font-editorial fs-4 mb-0" style="color: var(--shms-heading);">Recent Activity</h2>
                        <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">Latest 5 recorded audit events</div>
                    </div>
                    @if(empty($recentActivities))
                        <span class="shms-status-badge shms-status-badge--planned">Empty</span>
                    @else
                        <span class="shms-status-badge shms-status-badge--active">Live Audit Stream</span>
                    @endif
                </div>

                <div class="shms-admin-card-body">
                    @if(empty($recentActivities))
                        <div class="shms-empty-state">
                            <i class="bi bi-journal-text fs-3 d-block mb-2" style="color: var(--shms-primary);"></i>
                            <div class="fw-bold small mb-1" style="color: var(--shms-heading);">No Administrative Activity Recorded Yet</div>
                            <p class="small mb-3" style="color: var(--shms-muted);">
                                No audit log entries exist yet. Recorded account governance, configuration, and settings changes will appear here automatically.
                            </p>
                            <a href="{{ route('portal.super-admin.audit-logs') }}" class="btn btn-shms-outline btn-sm">
                                Open Audit Logs
                            </a>
                        </div>
                    @else
                        <div class="d-flex flex-column gap-2 mb-3">
                            @foreach($recentActivities as $activity)
                                <a href="{{ $activity['url'] }}" class="d-block p-2 rounded-2 text-decoration-none" style="background-color: var(--shms-bg); border: 1px solid var(--shms-border);">
                                    <div class="d-flex align-items-start justify-content-between gap-2 mb-1">
                                        <span class="small fw-bold" style="color: var(--shms-heading);">
                                            <i class="bi {{ $activity['icon'] }} me-1" style="color: var(--shms-primary);" aria-hidden="true"></i>
                                            {{ $activity['label'] }}
                                        </span>
                                        <span class="font-mono-tabular flex-shrink-0" style="font-size: 0.7rem; color: var(--shms-subtle);">#{{ $activity['id'] }}</span>
                                    </div>
                                    <div class="small text-truncate mb-1" style="font-size: 0.78rem; color: var(--shms-muted);">{{ $activity['summary'] }}</div>
                                    <div class="d-flex flex-wrap justify-content-between gap-1 font-mono-tabular" style="font-size: 0.7rem; color: var(--shms-subtle);">
                                        <span>By {{ $activity['actor_name'] }}</span>
                                        <span>{{ $activity['timestamp'] }}</span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                        <a href="{{ route('portal.super-admin.audit-logs') }}" class="btn btn-shms-outline btn-sm w-100">
                            <i class="bi bi-journal-text me-1" aria-hidden="true"></i>View All Audit Logs
                        </a>
                    @endif
                </div>
            </section>
        </div>
    </div>

    {{-- Quick Actions --}}
    <section class="shms-admin-card mt-4" aria-label="Quick Actions">
        <div class="shms-admin-card-head d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="font-editorial fs-4 mb-0" style="color: var(--shms-heading);">Quick Actions</h2>
                <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">Shortcuts to available account tools and planned Super Admin modules</div>
            </div>
        </div>

        <div class="shms-admin-card-body">
            <div class="row g-3">
                @foreach($quickActions as $action)
                    <div class="col-12 col-md-6 col-xl-4">
                        <a href="{{ $action['route'] }}" class="d-block p-3 rounded-2 text-decoration-none h-100" style="background-color: var(--shms-bg); border: 1px solid var(--shms-border);">
                            <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                                <span class="shms-stat-icon" aria-hidden="true">
                                    <i class="bi {{ $action['icon'] }}"></i>
                                </span>
                                <span class="shms-status-badge {{ $action['available'] ? 'shms-status-badge--active' : 'shms-status-badge--planned' }}">
                                    {{ $action['status'] }}
                                </span>
                            </div>
                            <div class="fw-bold small mb-1" style="color: var(--shms-heading);">{{ $action['title'] }}</div>
                            <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">{{ $action['description'] }}</div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
