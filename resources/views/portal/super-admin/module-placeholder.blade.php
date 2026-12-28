@extends('layouts.super-admin')

@section('title', $pageTitle . ' | SHMS Super Admin')
@section('page_title', $pageTitle)
@section('breadcrumb', $breadcrumb)

@section('content')
    <div class="row g-4">
        <div class="col-lg-8">
            <section class="shms-admin-card" aria-label="{{ $pageTitle }}">
                <div class="shms-admin-card-head d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="shms-stat-icon" aria-hidden="true">
                            <i class="bi {{ $icon }}"></i>
                        </span>
                        <div>
                            <h2 class="font-editorial fs-4 mb-0" style="color: var(--shms-heading);">{{ $pageTitle }}</h2>
                            <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">Super Admin Module Foundation</div>
                        </div>
                    </div>
                    <span class="shms-status-badge shms-status-badge--planned">{{ $statusBadge }}</span>
                </div>

                <div class="shms-admin-card-body">
                    <div class="shms-disclosure mb-4">
                        <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                        <div>
                            <strong>Module Pending Implementation:</strong> {{ $summary }}
                        </div>
                    </div>

                    @if(isset($currentRecordCount) && $currentRecordCount !== null)
                        <div class="p-3 rounded-2 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background-color: var(--shms-bg); border: 1px solid var(--shms-border);">
                            <span class="small fw-semibold" style="color: var(--shms-heading);">{{ $currentRecordLabel }}</span>
                            <span class="font-editorial font-mono-tabular fw-bold fs-4" style="color: var(--shms-primary);">{{ number_format($currentRecordCount) }}</span>
                        </div>
                    @endif

                    @if(!empty($readonlyContext ?? []))
                        <h3 class="small fw-bold text-uppercase mb-2" style="letter-spacing: 0.08em; color: var(--shms-primary);">Current Read-Only Environment Summary</h3>
                        <div class="table-responsive mb-4">
                            <table class="table table-sm align-middle mb-0">
                                <tbody>
                                    @foreach($readonlyContext as $label => $value)
                                        <tr style="border-color: var(--shms-border);">
                                            <th scope="row" class="small fw-semibold py-2" style="width: 38%; color: var(--shms-muted);">{{ $label }}</th>
                                            <td class="small font-mono-tabular py-2" style="color: var(--shms-heading);">{{ $value }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <h3 class="small fw-bold text-uppercase mb-2" style="letter-spacing: 0.08em; color: var(--shms-primary);">Planned Capabilities</h3>
                    <ul class="small mb-4 ps-3" style="color: var(--shms-muted); line-height: 1.7;">
                        @foreach($plannedCapabilities as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>

                    <a href="{{ route('portal.super-admin.dashboard') }}" class="btn btn-shms-outline btn-sm">
                        <i class="bi bi-arrow-left"></i>
                        <span>Return to Dashboard Overview</span>
                    </a>
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <aside class="shms-admin-card" aria-label="Phase Scope Notice">
                <div class="shms-admin-card-head">
                    <h2 class="font-editorial fs-5 mb-0" style="color: var(--shms-heading);">Phase 2A Scope</h2>
                </div>
                <div class="shms-admin-card-body small" style="color: var(--shms-muted);">
                    <p class="mb-2">
                        This section is intentionally read-only in Phase 2A so the Super Admin foundation remains clean, secure, and free of premature workflows.
                    </p>
                    <p class="mb-0">
                        Available now: live database user metrics on the dashboard, your Super Admin profile view, and secure password updates.
                    </p>
                </div>
            </aside>
        </div>
    </div>
@endsection
