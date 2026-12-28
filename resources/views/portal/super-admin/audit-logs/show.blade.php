@extends('layouts.super-admin')

@section('title', 'Audit Event #' . $log->id . ' | SHMS Super Admin')
@section('page_title', 'Audit Event #' . $log->id)
@section('breadcrumb', 'Audit Event Detail')

@section('content')
    @php
        $cleanBackQuery = array_filter($backQuery, fn ($v) => $v !== null && $v !== '' && $v !== 'all');
        $backUrl = route('portal.super-admin.audit-logs', $cleanBackQuery);
    @endphp

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="shms-admin-card mb-4" aria-label="Audit Event Summary">
                <div class="shms-admin-card-head d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h2 class="font-editorial fs-4 mb-0" style="color: var(--shms-heading);">{{ $meta['label'] }}</h2>
                        <div class="small font-mono-tabular" style="font-size: 0.76rem; color: var(--shms-muted);">
                            {{ $meta['category_label'] }} &middot; <code>{{ $log->action }}</code>
                        </div>
                    </div>
                    <span class="shms-status-badge shms-status-badge--active">
                        <i class="bi bi-lock" aria-hidden="true"></i>Read-Only
                    </span>
                </div>

                <div class="shms-admin-card-body">
                    <div class="p-3 rounded-2 mb-4 small" style="background-color: var(--shms-bg); border: 1px solid var(--shms-border); border-left: 3px solid var(--shms-primary); color: var(--shms-heading);">
                        {{ $log->summary }}
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <tbody>
                                <tr style="border-color: var(--shms-border);">
                                    <th scope="row" class="small fw-semibold py-2" style="width: 34%; color: var(--shms-muted);">Event Reference</th>
                                    <td class="small font-mono-tabular fw-bold py-2" style="color: var(--shms-primary);">#{{ $log->id }}</td>
                                </tr>
                                <tr style="border-color: var(--shms-border);">
                                    <th scope="row" class="small fw-semibold py-2" style="color: var(--shms-muted);">Action Key</th>
                                    <td class="small font-mono-tabular py-2" style="color: var(--shms-heading);"><code>{{ $log->action }}</code></td>
                                </tr>
                                <tr style="border-color: var(--shms-border);">
                                    <th scope="row" class="small fw-semibold py-2" style="color: var(--shms-muted);">Category</th>
                                    <td class="small py-2" style="color: var(--shms-heading);">{{ $meta['category_label'] }}</td>
                                </tr>
                                <tr style="border-color: var(--shms-border);">
                                    <th scope="row" class="small fw-semibold py-2" style="color: var(--shms-muted);">Recorded Timestamp</th>
                                    <td class="small font-mono-tabular py-2" style="color: var(--shms-heading);">
                                        {{ $timestamp['formatted'] }} ({{ $timestamp['timezone'] }})
                                        <div style="font-size: 0.72rem; color: var(--shms-subtle);">{{ $timestamp['utc_iso'] }}</div>
                                    </td>
                                </tr>
                                <tr style="border-color: var(--shms-border);">
                                    <th scope="row" class="small fw-semibold py-2" style="color: var(--shms-muted);">Target Entity</th>
                                    <td class="small py-2" style="color: var(--shms-heading);">
                                        <span class="font-mono-tabular"><code>{{ $log->entity_type }}</code></span>
                                        @if($log->entity_id !== null)
                                            <span class="font-mono-tabular ms-1" style="color: var(--shms-muted);">#{{ $log->entity_id }}</span>
                                        @endif
                                        @if($targetUser)
                                            <div class="mt-1 d-flex flex-wrap align-items-center gap-2">
                                                <span style="color: var(--shms-muted);">{{ $targetUser->name }} ({{ $targetUser->email }})</span>
                                                <a href="{{ route('portal.super-admin.users.show', $targetUser) }}" class="btn btn-shms-outline btn-sm py-0 px-2" style="font-size: 0.72rem;">
                                                    View Account
                                                </a>
                                            </div>
                                        @elseif($log->entity_type === 'user' && $log->entity_id !== null)
                                            <div class="mt-1" style="font-size: 0.75rem; color: var(--shms-subtle);">
                                                Target user record is no longer present in the database.
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                                <tr style="border-color: var(--shms-border);">
                                    <th scope="row" class="small fw-semibold py-2" style="color: var(--shms-muted);">Recorded IP Address</th>
                                    <td class="small font-mono-tabular py-2" style="color: var(--shms-heading);">{{ $log->ip_address ?: '—' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            {{-- Safe Structured Metadata & Before/After Changes --}}
            <section class="shms-admin-card mb-4" aria-label="Sanitized Event Metadata">
                <div class="shms-admin-card-head d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h3 class="font-editorial fs-5 mb-0" style="color: var(--shms-heading);">Safe Event Metadata</h3>
                    <span class="shms-status-badge">Sensitive Keys Redacted</span>
                </div>

                <div class="shms-admin-card-body">
                    @if(!$metadataView['has_metadata'])
                        <div class="shms-empty-state">
                            <p class="small mb-0" style="color: var(--shms-muted);">No additional displayable metadata was recorded for this event.</p>
                        </div>
                    @else
                        @if(!empty($metadataView['changes']))
                            <h4 class="small fw-bold text-uppercase mb-2" style="font-size: 0.72rem; letter-spacing: 0.08em; color: var(--shms-primary);">
                                Recorded Changes
                            </h4>
                            <div class="table-responsive mb-4">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr style="border-bottom: 2px solid var(--shms-border);">
                                            <th scope="col" class="small text-uppercase" style="font-size: 0.7rem; color: var(--shms-muted);">Field / Setting</th>
                                            <th scope="col" class="small text-uppercase" style="font-size: 0.7rem; color: var(--shms-muted);">Previous Value</th>
                                            <th scope="col" class="small text-uppercase" style="font-size: 0.7rem; color: var(--shms-muted);">New Value</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($metadataView['changes'] as $change)
                                            <tr style="border-color: var(--shms-border);">
                                                <td class="small py-2">
                                                    <div class="fw-bold" style="color: var(--shms-heading);">{{ $change['label'] }}</div>
                                                    <code style="font-size: 0.72rem; color: var(--shms-subtle);">{{ $change['field'] }}</code>
                                                </td>
                                                <td class="small font-mono-tabular py-2" style="color: var(--shms-muted);">{{ $change['from'] }}</td>
                                                <td class="small font-mono-tabular fw-bold py-2" style="color: var(--shms-primary);">{{ $change['to'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        @if(!empty($metadataView['attributes']))
                            <h4 class="small fw-bold text-uppercase mb-2" style="font-size: 0.72rem; letter-spacing: 0.08em; color: var(--shms-primary);">
                                Event Context
                            </h4>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <tbody>
                                        @foreach($metadataView['attributes'] as $attr)
                                            <tr style="border-color: var(--shms-border);">
                                                <th scope="row" class="small fw-semibold py-2" style="width: 34%; color: var(--shms-muted);">{{ $attr['label'] }}</th>
                                                <td class="small font-mono-tabular py-2" style="color: var(--shms-heading);">{{ $attr['value'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    @endif
                </div>
            </section>

            <a href="{{ $backUrl }}" class="btn btn-shms-outline btn-sm">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Back to Audit Logs</span>
            </a>
        </div>

        <div class="col-lg-4">
            <aside class="shms-admin-card mb-4" aria-label="Actor Information">
                <div class="shms-admin-card-head">
                    <h3 class="font-editorial fs-5 mb-0" style="color: var(--shms-heading);">Acting Administrator</h3>
                </div>
                <div class="shms-admin-card-body small">
                    @if($log->actor)
                        <div class="fw-bold fs-6 mb-1" style="color: var(--shms-heading);">{{ $log->actor->name }}</div>
                        <div class="font-mono-tabular mb-2" style="color: var(--shms-primary);">{{ $log->actor->email }}</div>
                        <span class="shms-status-badge shms-status-badge--active">
                            {{ \App\Services\AuditLogQueryService::roleLabel($log->actor->role) }}
                        </span>
                    @else
                        <div class="fw-bold mb-1" style="color: var(--shms-heading);">System / Unknown Actor</div>
                        <p class="mb-0" style="color: var(--shms-muted);">
                            No linked actor account is currently associated with this entry.
                        </p>
                    @endif
                </div>
            </aside>

            <aside class="shms-admin-card" aria-label="Immutability Notice">
                <div class="shms-admin-card-head">
                    <h3 class="font-editorial fs-5 mb-0" style="color: var(--shms-heading);">Governance Notice</h3>
                </div>
                <div class="shms-admin-card-body small" style="color: var(--shms-muted);">
                    <p class="mb-0">
                        Audit log records are strictly append-only and cannot be edited, cleared, or deleted through the web portal. Passwords, hashes, tokens, session IDs, and credentials are never recorded or displayed.
                    </p>
                </div>
            </aside>
        </div>
    </div>
@endsection
