@extends('layouts.super-admin')

@section('title', 'Audit Logs | SHMS Super Admin')
@section('page_title', 'Audit Logs')
@section('breadcrumb', 'Audit Logs')

@push('styles')
<style>
    .shms-audit-cat-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.2rem 0.58rem;
        border-radius: 999px;
        font-size: 0.69rem;
        font-weight: 700;
        border: 1px solid var(--shms-border);
        background-color: var(--shms-bg);
        color: var(--shms-heading);
        white-space: nowrap;
    }
    .shms-audit-tone-active {
        background-color: #F3FAF7;
        border-color: rgba(46, 111, 94, 0.28);
        color: #26594B;
    }
    .shms-audit-tone-planned {
        background-color: var(--shms-blush);
        border-color: var(--shms-champagne);
        color: var(--shms-primary);
    }
    .shms-audit-tone-neutral {
        background-color: var(--shms-white);
        border-color: var(--shms-border-strong);
        color: var(--shms-heading);
    }
</style>
@endpush

@section('content')
    @if($errors->any())
        <div class="alert alert-danger small mb-4" role="alert">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-1"></i>Please review the filter parameters:</div>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Immutable Governance Header & Live Aggregate Summary --}}
    <section class="shms-admin-card mb-4" aria-label="Audit Logs Summary">
        <div class="shms-admin-card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="shms-kicker mb-0">Governance &amp; Oversight</span>
                    <span class="shms-status-badge shms-status-badge--active">
                        <i class="bi bi-lock" aria-hidden="true"></i>Read-Only &middot; Immutable Trail
                    </span>
                </div>
                <h2 class="font-editorial fs-3 mb-1" style="color: var(--shms-heading);">Administrative Audit Logs</h2>
                <p class="small mb-2" style="color: var(--shms-muted); max-width: 72ch;">
                    Recorded administrative actions for <strong>{{ config('hostel.name') }}</strong>, sorted newest first in <code>{{ $displayTimezone }}</code>. Currently covers Hostel Admin Management, User Management, System Configuration, and Application Settings.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <span class="shms-status-badge">
                        <i class="bi bi-journal-text" aria-hidden="true"></i>
                        <span>Total Events: <strong class="font-mono-tabular">{{ number_format($summary['total']) }}</strong></span>
                    </span>
                    <span class="shms-status-badge shms-status-badge--active">
                        <i class="bi bi-clock-history" aria-hidden="true"></i>
                        <span>Last 7 Days: <strong class="font-mono-tabular">{{ number_format($summary['last_7_days']) }}</strong></span>
                    </span>
                    <span class="shms-status-badge">
                        <i class="bi bi-people" aria-hidden="true"></i>
                        <span>Distinct Actors: <strong class="font-mono-tabular">{{ number_format($summary['distinct_actors']) }}</strong></span>
                    </span>
                </div>
            </div>
        </div>
    </section>

    {{-- Search & Multi-Facet Filter Form (GET Only) --}}
    <section class="shms-admin-card mb-4" aria-label="Filter Audit Logs">
        <div class="shms-admin-card-body">
            <form action="{{ route('portal.super-admin.audit-logs') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-12 col-md-6 col-lg-4">
                    <label for="audit_search" class="form-label small fw-bold" style="color: var(--shms-heading);">Search</label>
                    <input
                        id="audit_search"
                        type="text"
                        name="search"
                        class="form-control @error('search') is-invalid @enderror"
                        value="{{ $filters['search'] }}"
                        maxlength="100"
                        placeholder="Action, summary, #ID, or actor name/email...">
                    @error('search')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label for="audit_category" class="form-label small fw-bold" style="color: var(--shms-heading);">Category</label>
                    <select id="audit_category" name="category" class="form-select @error('category') is-invalid @enderror">
                        <option value="all" @selected($filters['category'] === 'all')>All Categories</option>
                        @foreach($categories as $catKey => $cat)
                            <option value="{{ $catKey }}" @selected($filters['category'] === $catKey)>{{ $cat['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-3">
                    <label for="audit_action" class="form-label small fw-bold" style="color: var(--shms-heading);">Event Action</label>
                    <select id="audit_action" name="action" class="form-select @error('action') is-invalid @enderror">
                        <option value="all" @selected($filters['action'] === 'all')>All Actions</option>
                        @foreach($actionMeta as $actionKey => $meta)
                            <option value="{{ $actionKey }}" @selected($filters['action'] === $actionKey)>{{ $meta['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-4 col-lg-3">
                    <label for="audit_actor" class="form-label small fw-bold" style="color: var(--shms-heading);">Actor</label>
                    <select id="audit_actor" name="actor_id" class="form-select @error('actor_id') is-invalid @enderror">
                        <option value="all" @selected($filters['actor_id'] === 'all')>All Actors</option>
                        @foreach($actors as $actor)
                            <option value="{{ $actor->id }}" @selected($filters['actor_id'] === (string) $actor->id)>
                                {{ $actor->name }} ({{ $actor->email }})
                            </option>
                        @endforeach
                        @if($hasSystemActors || $filters['actor_id'] === 'system')
                            <option value="system" @selected($filters['actor_id'] === 'system')>System / Unknown Actor</option>
                        @endif
                    </select>
                </div>

                <div class="col-6 col-md-4 col-lg-3">
                    <label for="audit_date_from" class="form-label small fw-bold" style="color: var(--shms-heading);">From Date</label>
                    <input
                        id="audit_date_from"
                        type="date"
                        name="date_from"
                        class="form-control font-mono-tabular @error('date_from') is-invalid @enderror"
                        value="{{ $filters['date_from'] }}">
                    @error('date_from')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-6 col-md-4 col-lg-3">
                    <label for="audit_date_to" class="form-label small fw-bold" style="color: var(--shms-heading);">To Date</label>
                    <input
                        id="audit_date_to"
                        type="date"
                        name="date_to"
                        class="form-control font-mono-tabular @error('date_to') is-invalid @enderror"
                        value="{{ $filters['date_to'] }}">
                    @error('date_to')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-lg-6 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-shms-burgundy btn-sm">
                        <i class="bi bi-funnel" aria-hidden="true"></i>
                        <span>Apply Filters</span>
                    </button>
                    @if($filtersActive)
                        <a href="{{ route('portal.super-admin.audit-logs') }}" class="btn btn-shms-outline btn-sm">
                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </section>

    {{-- Paginated Audit Events Table --}}
    <section class="shms-admin-card" aria-label="Audit Events">
        <div class="shms-admin-card-head d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h3 class="font-editorial fs-4 mb-0" style="color: var(--shms-heading);">Recorded Events</h3>
                <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">
                    Showing {{ number_format($logs->count()) }} of {{ number_format($logs->total()) }} matching event(s) &middot; {{ $logs->perPage() }} per page
                </div>
            </div>
        </div>

        <div class="shms-admin-card-body">
            @if($logs->isEmpty())
                <div class="shms-empty-state">
                    <i class="bi bi-journal-text fs-2 d-block mb-2" style="color: var(--shms-primary);"></i>
                    @if($filtersActive)
                        <div class="fw-bold small mb-1" style="color: var(--shms-heading);">No Matching Audit Events Found</div>
                        <p class="small mb-3" style="color: var(--shms-muted);">No recorded audit entries matched your current search or filters.</p>
                        <a href="{{ route('portal.super-admin.audit-logs') }}" class="btn btn-shms-outline btn-sm">Clear Filters</a>
                    @else
                        <div class="fw-bold small mb-1" style="color: var(--shms-heading);">No Audit Events Recorded Yet</div>
                        <p class="small mb-0" style="color: var(--shms-muted);">Administrative actions will appear here automatically as they occur.</p>
                    @endif
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr style="border-bottom: 2px solid var(--shms-border);">
                                <th scope="col" class="small text-uppercase" style="font-size: 0.72rem; color: var(--shms-muted);">Ref &amp; Timestamp</th>
                                <th scope="col" class="small text-uppercase" style="font-size: 0.72rem; color: var(--shms-muted);">Event</th>
                                <th scope="col" class="small text-uppercase" style="font-size: 0.72rem; color: var(--shms-muted);">Summary</th>
                                <th scope="col" class="small text-uppercase" style="font-size: 0.72rem; color: var(--shms-muted);">Actor</th>
                                <th scope="col" class="small text-uppercase" style="font-size: 0.72rem; color: var(--shms-muted);">IP</th>
                                <th scope="col" class="small text-uppercase text-end" style="font-size: 0.72rem; color: var(--shms-muted);">Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($logs as $log)
                                @php
                                    $meta = \App\Services\AuditLogQueryService::describeAction($log->action);
                                    $time = $queryService->formatTimestamp($log->created_at);
                                    $toneClass = match ($meta['tone']) {
                                        'active' => 'shms-audit-tone-active',
                                        'planned' => 'shms-audit-tone-planned',
                                        default => 'shms-audit-tone-neutral',
                                    };
                                    $detailQuery = array_filter([
                                        'search' => $filters['search'],
                                        'category' => $filters['category'] !== 'all' ? $filters['category'] : null,
                                        'action' => $filters['action'] !== 'all' ? $filters['action'] : null,
                                        'actor_id' => $filters['actor_id'] !== 'all' ? $filters['actor_id'] : null,
                                        'date_from' => $filters['date_from'],
                                        'date_to' => $filters['date_to'],
                                        'page' => $logs->currentPage() > 1 ? $logs->currentPage() : null,
                                    ], fn ($v) => $v !== null && $v !== '');
                                @endphp
                                <tr style="border-color: var(--shms-border);">
                                    <td class="py-3 small font-mono-tabular" style="white-space: nowrap;">
                                        <div class="fw-bold" style="color: var(--shms-primary);">#{{ $log->id }}</div>
                                        <div style="font-size: 0.75rem; color: var(--shms-muted);">{{ $time['formatted'] }}</div>
                                    </td>
                                    <td class="py-3">
                                        <span class="shms-audit-cat-pill {{ $toneClass }} mb-1">
                                            <i class="bi {{ $meta['icon'] }}" aria-hidden="true"></i>
                                            <span>{{ $meta['label'] }}</span>
                                        </span>
                                        <div class="font-mono-tabular" style="font-size: 0.7rem; color: var(--shms-subtle);">
                                            {{ $meta['category_label'] }} &middot; <code>{{ $log->action }}</code>
                                        </div>
                                    </td>
                                    <td class="py-3 small" style="color: var(--shms-heading); max-width: 300px;">
                                        {{ $log->summary }}
                                    </td>
                                    <td class="py-3 small">
                                        @if($log->actor)
                                            <div class="fw-bold" style="color: var(--shms-heading);">{{ $log->actor->name }}</div>
                                            <div class="font-mono-tabular" style="font-size: 0.72rem; color: var(--shms-subtle);">
                                                {{ \App\Services\AuditLogQueryService::roleLabel($log->actor->role) }}
                                            </div>
                                        @else
                                            <span class="fw-semibold" style="color: var(--shms-muted);">System / Unknown Actor</span>
                                        @endif
                                    </td>
                                    <td class="py-3 small font-mono-tabular" style="color: var(--shms-muted); white-space: nowrap;">
                                        {{ $log->ip_address ?: '—' }}
                                    </td>
                                    <td class="py-3 text-end" style="white-space: nowrap;">
                                        <a href="{{ route('portal.super-admin.audit-logs.show', array_merge(['auditLog' => $log->id], $detailQuery)) }}" class="btn btn-shms-outline btn-sm">
                                            <i class="bi bi-eye" aria-hidden="true"></i><span>Inspect</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($logs->hasPages())
                    <div class="mt-4 d-flex justify-content-end">
                        {{ $logs->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection
