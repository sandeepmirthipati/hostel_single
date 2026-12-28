@extends('layouts.super-admin')

@section('title', 'Application Settings | SHMS Super Admin')
@section('page_title', 'Application Settings')
@section('breadcrumb', 'Application Settings')

@push('styles')
<style>
    .shms-appsettings-tag {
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
    .shms-toggle-tile {
        background-color: var(--shms-bg);
        border: 1px solid var(--shms-border);
        border-radius: var(--shms-radius-sm);
        padding: 0.8rem 0.95rem;
        height: 100%;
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
        $boolVal = fn (string $key): bool => filter_var(old($key, $values[$key]), FILTER_VALIDATE_BOOLEAN);
    @endphp

    @if(session('status'))
        <div class="alert alert-success small mb-4" role="status">
            <i class="bi bi-check-circle-fill me-1"></i>{{ session('status') }}
        </div>
    @endif

    @if(!$storageAvailable)
        <div class="alert alert-warning small mb-4" role="status">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            <strong>Database Storage Unavailable:</strong>
            Canonical application defaults are active. Saving or resetting custom overrides requires the <code>system_settings</code> table.
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger small mb-4" role="alert">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-1"></i>Please correct the following Application Settings errors:</div>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Governance Summary Header --}}
    <section class="shms-admin-card mb-4" aria-label="Application Settings Overview">
        <div class="shms-admin-card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="shms-appsettings-tag">
                        <i class="bi bi-globe2" aria-hidden="true"></i>Public Portal &amp; Communication
                    </span>
                    @if($hasOverrides)
                        <span class="shms-status-badge shms-status-badge--active">Custom Overrides Active</span>
                    @else
                        <span class="shms-status-badge">Canonical Defaults Active</span>
                    @endif
                </div>
                <p class="small mb-1" style="color: var(--shms-muted);">
                    Control public homepage section visibility, admission enquiry intake, site-wide notices, and notification preferences for <strong>{{ config('hostel.name') }}</strong>. All changes are validated and recorded in the audit log independently of System Configuration.
                </p>
                <div class="small font-mono-tabular" style="font-size: 0.75rem; color: var(--shms-subtle);">
                    @if($lastUpdated && $lastUpdated['at'])
                        Last updated {{ $lastUpdated['at']->format('d M Y, h:i A') }}
                        @if($lastUpdated['by'])
                            by {{ $lastUpdated['by'] }}
                        @endif
                    @else
                        No custom Application Settings overrides saved yet &mdash; canonical Phase 1 defaults are in effect.
                    @endif
                </div>
            </div>

            <div>
                <button
                    type="button"
                    class="btn btn-shms-outline btn-sm"
                    data-bs-toggle="modal"
                    data-bs-target="#shmsResetAppSettingsModal"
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
            bannerEnabled: {{ $boolVal('public_banner_enabled') ? 'true' : 'false' }},
            init() {
                window.addEventListener('beforeunload', (event) => {
                    if (this.dirty && !this.submitting) {
                        event.preventDefault();
                        event.returnValue = '';
                    }
                });
            }
        }">
        {{-- Left Column: Editable Application Settings Form --}}
        <div class="col-lg-8">
            <div x-show.important="dirty && !submitting" x-cloak class="shms-unsaved-banner small mb-3" role="status">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <span>
                        <i class="bi bi-pencil-square me-1" style="color: var(--shms-primary);" aria-hidden="true"></i>
                        <strong>Unsaved application settings changes.</strong> Select <em>Save Changes</em> below to apply and audit your updates.
                    </span>
                </div>
            </div>

            <form
                action="{{ route('portal.super-admin.application-settings.update') }}"
                method="POST"
                @input="dirty = true"
                @change="dirty = true"
                @submit="submitting = true; dirty = false"
                novalidate>
                @csrf
                @method('PUT')

                {{-- Category 1: Public Homepage Content & Presentation (7 settings) --}}
                <section class="shms-admin-card mb-4" aria-labelledby="shmsPublicPortalHeading">
                    <div class="shms-admin-card-head d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <h2 id="shmsPublicPortalHeading" class="font-editorial fs-4 mb-0" style="color: var(--shms-heading);">
                                Public Homepage Content &amp; Presentation
                            </h2>
                            <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">
                                Visibility controls for optional public homepage sections, header utility ribbon, and visitor counter
                            </div>
                        </div>
                        <span class="shms-appsettings-tag"><i class="bi bi-window" aria-hidden="true"></i>Homepage</span>
                    </div>

                    <div class="shms-admin-card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <div class="shms-toggle-tile">
                                    <input type="hidden" name="public_top_ribbon_enabled" value="0">
                                    <div class="form-check form-switch mb-1">
                                        <input
                                            id="app_public_top_ribbon_enabled"
                                            type="checkbox"
                                            name="public_top_ribbon_enabled"
                                            value="1"
                                            class="form-check-input @error('public_top_ribbon_enabled') is-invalid @enderror"
                                            @checked($boolVal('public_top_ribbon_enabled'))>
                                        <label for="app_public_top_ribbon_enabled" class="form-check-label small fw-bold" style="color: var(--shms-heading);">
                                            Show Header Utility Ribbon
                                        </label>
                                    </div>
                                    <div class="small" style="font-size: 0.77rem; color: var(--shms-muted);">
                                        Displays the top desktop status bar above the main navigation header.
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="app_public_top_ribbon_text" class="form-label small fw-bold" style="color: var(--shms-heading);">
                                    Header Utility Ribbon Subtitle
                                </label>
                                <input
                                    id="app_public_top_ribbon_text"
                                    type="text"
                                    name="public_top_ribbon_text"
                                    class="form-control @error('public_top_ribbon_text') is-invalid @enderror"
                                    value="{{ old('public_top_ribbon_text', $values['public_top_ribbon_text']) }}"
                                    minlength="3"
                                    maxlength="120"
                                    required>
                                @error('public_top_ribbon_text')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <div class="form-text small" style="color: var(--shms-subtle);">
                                    Plain text (3&ndash;120 chars) shown beside the live Admissions Open/Closed indicator.
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="shms-toggle-tile">
                                    <input type="hidden" name="public_statistics_enabled" value="0">
                                    <div class="form-check form-switch mb-1">
                                        <input
                                            id="app_public_statistics_enabled"
                                            type="checkbox"
                                            name="public_statistics_enabled"
                                            value="1"
                                            class="form-check-input @error('public_statistics_enabled') is-invalid @enderror"
                                            @checked($boolVal('public_statistics_enabled'))>
                                        <label for="app_public_statistics_enabled" class="form-check-label small fw-bold" style="color: var(--shms-heading);">
                                            Show Residence Scale Statistics
                                        </label>
                                    </div>
                                    <div class="small" style="font-size: 0.77rem; color: var(--shms-muted);">
                                        Controls Section 4 (<em>At a Glance</em> capacity metrics) on the public homepage.
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="shms-toggle-tile">
                                    <input type="hidden" name="public_gallery_enabled" value="0">
                                    <div class="form-check form-switch mb-1">
                                        <input
                                            id="app_public_gallery_enabled"
                                            type="checkbox"
                                            name="public_gallery_enabled"
                                            value="1"
                                            class="form-check-input @error('public_gallery_enabled') is-invalid @enderror"
                                            @checked($boolVal('public_gallery_enabled'))>
                                        <label for="app_public_gallery_enabled" class="form-check-label small fw-bold" style="color: var(--shms-heading);">
                                            Show Residence Photography Gallery
                                        </label>
                                    </div>
                                    <div class="small" style="font-size: 0.77rem; color: var(--shms-muted);">
                                        Controls Section 10 (<em>Gallery</em>) and synchronizes navigation, footer, and search links.
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="shms-toggle-tile">
                                    <input type="hidden" name="public_faq_enabled" value="0">
                                    <div class="form-check form-switch mb-1">
                                        <input
                                            id="app_public_faq_enabled"
                                            type="checkbox"
                                            name="public_faq_enabled"
                                            value="1"
                                            class="form-check-input @error('public_faq_enabled') is-invalid @enderror"
                                            @checked($boolVal('public_faq_enabled'))>
                                        <label for="app_public_faq_enabled" class="form-check-label small fw-bold" style="color: var(--shms-heading);">
                                            Show Frequently Asked Questions
                                        </label>
                                    </div>
                                    <div class="small" style="font-size: 0.77rem; color: var(--shms-muted);">
                                        Controls the Resident FAQ accordion and corresponding footer/quick-search anchors.
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="shms-toggle-tile">
                                    <input type="hidden" name="public_visitor_counter_enabled" value="0">
                                    <div class="form-check form-switch mb-1">
                                        <input
                                            id="app_public_visitor_counter_enabled"
                                            type="checkbox"
                                            name="public_visitor_counter_enabled"
                                            value="1"
                                            class="form-check-input @error('public_visitor_counter_enabled') is-invalid @enderror"
                                            @checked($boolVal('public_visitor_counter_enabled'))>
                                        <label for="app_public_visitor_counter_enabled" class="form-check-label small fw-bold" style="color: var(--shms-heading);">
                                            Display Footer Visitor Counter Badge
                                        </label>
                                    </div>
                                    <div class="small" style="font-size: 0.77rem; color: var(--shms-muted);">
                                        Shows or hides the <em>Recorded Visits</em> badge in the public website footer.
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="shms-toggle-tile">
                                    <input type="hidden" name="public_visitor_tracking_enabled" value="0">
                                    <div class="form-check form-switch mb-1">
                                        <input
                                            id="app_public_visitor_tracking_enabled"
                                            type="checkbox"
                                            name="public_visitor_tracking_enabled"
                                            value="1"
                                            class="form-check-input @error('public_visitor_tracking_enabled') is-invalid @enderror"
                                            @checked($boolVal('public_visitor_tracking_enabled'))>
                                        <label for="app_public_visitor_tracking_enabled" class="form-check-label small fw-bold" style="color: var(--shms-heading);">
                                            Record Anonymous Public Homepage Visits
                                        </label>
                                    </div>
                                    <div class="small" style="font-size: 0.77rem; color: var(--shms-muted);">
                                        When disabled, new daily visits are not recorded while all existing historical visitor counts are preserved intact.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Category 2: Admission & Public Enquiry Intake (3 settings) --}}
                <section class="shms-admin-card mb-4" aria-labelledby="shmsIntakeHeading">
                    <div class="shms-admin-card-head d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <h2 id="shmsIntakeHeading" class="font-editorial fs-4 mb-0" style="color: var(--shms-heading);">
                                Admission &amp; Public Enquiry Intake
                            </h2>
                            <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">
                                Server-enforced controls for online admission enquiries and general contact submissions
                            </div>
                        </div>
                        <span class="shms-appsettings-tag"><i class="bi bi-clipboard-check" aria-hidden="true"></i>Intake</span>
                    </div>

                    <div class="shms-admin-card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <div class="shms-toggle-tile">
                                    <input type="hidden" name="admission_enquiry_enabled" value="0">
                                    <div class="form-check form-switch mb-1">
                                        <input
                                            id="app_admission_enquiry_enabled"
                                            type="checkbox"
                                            name="admission_enquiry_enabled"
                                            value="1"
                                            class="form-check-input @error('admission_enquiry_enabled') is-invalid @enderror"
                                            @checked($boolVal('admission_enquiry_enabled'))>
                                        <label for="app_admission_enquiry_enabled" class="form-check-label small fw-bold" style="color: var(--shms-heading);">
                                            Accept Online Admission Enquiries
                                        </label>
                                    </div>
                                    <div class="small" style="font-size: 0.77rem; color: var(--shms-muted);">
                                        When paused, the homepage form is replaced by the notice below and direct <code>POST /admission-enquiry</code> submissions are blocked server-side.
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="shms-toggle-tile">
                                    <input type="hidden" name="contact_enquiry_enabled" value="0">
                                    <div class="form-check form-switch mb-1">
                                        <input
                                            id="app_contact_enquiry_enabled"
                                            type="checkbox"
                                            name="contact_enquiry_enabled"
                                            value="1"
                                            class="form-check-input @error('contact_enquiry_enabled') is-invalid @enderror"
                                            @checked($boolVal('contact_enquiry_enabled'))>
                                        <label for="app_contact_enquiry_enabled" class="form-check-label small fw-bold" style="color: var(--shms-heading);">
                                            Accept General Contact Submissions
                                        </label>
                                    </div>
                                    <div class="small" style="font-size: 0.77rem; color: var(--shms-muted);">
                                        Enforces server-side intake availability on <code>POST /contact-enquiry</code> while keeping desk phone/email/map visible.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="app_admission_closed_message" class="form-label small fw-bold" style="color: var(--shms-heading);">
                                Paused Admission Enquiry Notice
                            </label>
                            <textarea
                                id="app_admission_closed_message"
                                name="admission_closed_message"
                                rows="3"
                                minlength="10"
                                maxlength="300"
                                required
                                class="form-control @error('admission_closed_message') is-invalid @enderror">{{ old('admission_closed_message', $values['admission_closed_message']) }}</textarea>
                            @error('admission_closed_message')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                            <div class="form-text small" style="color: var(--shms-subtle);">
                                Plain text only (10&ndash;300 chars). Displayed in the Admission &amp; Enquiry section whenever online intake is paused.
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Category 3: Public Announcements & Portal Notice Banner (6 settings) --}}
                <section class="shms-admin-card mb-4" aria-labelledby="shmsNoticesHeading">
                    <div class="shms-admin-card-head d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <h2 id="shmsNoticesHeading" class="font-editorial fs-4 mb-0" style="color: var(--shms-heading);">
                                Public Announcements &amp; Portal Notice Banner
                            </h2>
                            <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">
                                Bulletin board display settings and optional Super Admin site-wide public announcement bar
                            </div>
                        </div>
                        <span class="shms-appsettings-tag"><i class="bi bi-megaphone" aria-hidden="true"></i>Notices</span>
                    </div>

                    <div class="shms-admin-card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <div class="shms-toggle-tile">
                                    <input type="hidden" name="public_announcements_enabled" value="0">
                                    <div class="form-check form-switch mb-1">
                                        <input
                                            id="app_public_announcements_enabled"
                                            type="checkbox"
                                            name="public_announcements_enabled"
                                            value="1"
                                            class="form-check-input @error('public_announcements_enabled') is-invalid @enderror"
                                            @checked($boolVal('public_announcements_enabled'))>
                                        <label for="app_public_announcements_enabled" class="form-check-label small fw-bold" style="color: var(--shms-heading);">
                                            Show Announcements &amp; Notices Section
                                        </label>
                                    </div>
                                    <div class="small" style="font-size: 0.77rem; color: var(--shms-muted);">
                                        Controls Section 12 (<em>Official Bulletin</em>) on the public homepage.
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="shms-toggle-tile">
                                    <input type="hidden" name="public_announcements_autoscroll" value="0">
                                    <div class="form-check form-switch mb-1">
                                        <input
                                            id="app_public_announcements_autoscroll"
                                            type="checkbox"
                                            name="public_announcements_autoscroll"
                                            value="1"
                                            class="form-check-input @error('public_announcements_autoscroll') is-invalid @enderror"
                                            @checked($boolVal('public_announcements_autoscroll'))>
                                        <label for="app_public_announcements_autoscroll" class="form-check-label small fw-bold" style="color: var(--shms-heading);">
                                            Auto-Scroll Announcements Ticker
                                        </label>
                                    </div>
                                    <div class="small" style="font-size: 0.77rem; color: var(--shms-muted);">
                                        When disabled, the horizontal announcements ticker starts paused until resumed by the visitor.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="shms-toggle-tile mb-3">
                            <input type="hidden" name="public_banner_enabled" value="0">
                            <div class="form-check form-switch mb-1">
                                <input
                                    id="app_public_banner_enabled"
                                    type="checkbox"
                                    name="public_banner_enabled"
                                    value="1"
                                    x-model="bannerEnabled"
                                    class="form-check-input @error('public_banner_enabled') is-invalid @enderror"
                                    @checked($boolVal('public_banner_enabled'))>
                                <label for="app_public_banner_enabled" class="form-check-label small fw-bold" style="color: var(--shms-heading);">
                                    Enable Site-Wide Public Notice Banner
                                </label>
                            </div>
                            <div class="small" style="font-size: 0.77rem; color: var(--shms-muted);">
                                Displays an institution-wide notice banner below the public header (for example, scheduled maintenance or new academic intake announcements). Individual resident notices remain part of Hostel Admin Module M12.
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-5">
                                <label for="app_public_banner_style" class="form-label small fw-bold" style="color: var(--shms-heading);">
                                    Banner Tone
                                </label>
                                <select
                                    id="app_public_banner_style"
                                    name="public_banner_style"
                                    class="form-select @error('public_banner_style') is-invalid @enderror"
                                    required>
                                    @foreach($bannerStyles as $styleKey => $styleLabel)
                                        <option value="{{ $styleKey }}" @selected(old('public_banner_style', $values['public_banner_style']) === $styleKey)>
                                            {{ $styleLabel }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('public_banner_style')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-7">
                                <label for="app_public_banner_title" class="form-label small fw-bold" style="color: var(--shms-heading);">
                                    Banner Heading <span x-show="bannerEnabled" x-cloak class="text-danger">*</span>
                                </label>
                                <input
                                    id="app_public_banner_title"
                                    type="text"
                                    name="public_banner_title"
                                    class="form-control @error('public_banner_title') is-invalid @enderror"
                                    value="{{ old('public_banner_title', $values['public_banner_title']) }}"
                                    maxlength="80"
                                    placeholder="e.g., 2026–2027 Academic Session Admissions">
                                @error('public_banner_title')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <div class="form-text small" style="color: var(--shms-subtle);">
                                    Plain text up to 80 characters (required when banner is enabled).
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="app_public_banner_message" class="form-label small fw-bold" style="color: var(--shms-heading);">
                                    Banner Message <span x-show="bannerEnabled" x-cloak class="text-danger">*</span>
                                </label>
                                <textarea
                                    id="app_public_banner_message"
                                    name="public_banner_message"
                                    rows="2"
                                    maxlength="280"
                                    class="form-control @error('public_banner_message') is-invalid @enderror"
                                    placeholder="Enter the plain-text public announcement shown at the top of the homepage...">{{ old('public_banner_message', $values['public_banner_message']) }}</textarea>
                                @error('public_banner_message')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <div class="form-text small" style="color: var(--shms-subtle);">
                                    Plain text up to 280 characters; HTML tags are rejected and output is escaped automatically.
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Category 4: Application Notification Preferences (4 settings) --}}
                <section class="shms-admin-card mb-4" aria-labelledby="shmsNotificationsHeading">
                    <div class="shms-admin-card-head d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <h2 id="shmsNotificationsHeading" class="font-editorial fs-4 mb-0" style="color: var(--shms-heading);">
                                Application Notification Preferences
                            </h2>
                            <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">
                                Non-secret operational alert preferences and portal notification UI visibility
                            </div>
                        </div>
                        <span class="shms-appsettings-tag"><i class="bi bi-bell" aria-hidden="true"></i>Notifications</span>
                    </div>

                    <div class="shms-admin-card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <div class="shms-toggle-tile">
                                    <input type="hidden" name="notifications_email_enabled" value="0">
                                    <div class="form-check form-switch mb-1">
                                        <input
                                            id="app_notifications_email_enabled"
                                            type="checkbox"
                                            name="notifications_email_enabled"
                                            value="1"
                                            class="form-check-input @error('notifications_email_enabled') is-invalid @enderror"
                                            @checked($boolVal('notifications_email_enabled'))>
                                        <label for="app_notifications_email_enabled" class="form-check-label small fw-bold" style="color: var(--shms-heading);">
                                            Enable Operational Email Alerts (Preference)
                                        </label>
                                    </div>
                                    <div class="small" style="font-size: 0.77rem; color: var(--shms-muted);">
                                        Stored preference for upcoming operational modules. Operational email mailables are not yet implemented; password-reset emails remain independent.
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="shms-toggle-tile">
                                    <input type="hidden" name="notifications_enquiry_alert_enabled" value="0">
                                    <div class="form-check form-switch mb-1">
                                        <input
                                            id="app_notifications_enquiry_alert_enabled"
                                            type="checkbox"
                                            name="notifications_enquiry_alert_enabled"
                                            value="1"
                                            class="form-check-input @error('notifications_enquiry_alert_enabled') is-invalid @enderror"
                                            @checked($boolVal('notifications_enquiry_alert_enabled'))>
                                        <label for="app_notifications_enquiry_alert_enabled" class="form-check-label small fw-bold" style="color: var(--shms-heading);">
                                            Record Enquiry Intake Log Alerts
                                        </label>
                                    </div>
                                    <div class="small" style="font-size: 0.77rem; color: var(--shms-muted);">
                                        Records privacy-safe reference ID alerts in the application log when admission or contact enquiries are submitted (no personal contact data logged).
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="app_notifications_enquiry_recipient_email" class="form-label small fw-bold" style="color: var(--shms-heading);">
                                    Enquiry Alert Recipient Email <span class="fw-normal" style="color: var(--shms-muted);">(Optional)</span>
                                </label>
                                <input
                                    id="app_notifications_enquiry_recipient_email"
                                    type="email"
                                    name="notifications_enquiry_recipient_email"
                                    class="form-control @error('notifications_enquiry_recipient_email') is-invalid @enderror"
                                    value="{{ old('notifications_enquiry_recipient_email', $values['notifications_enquiry_recipient_email']) }}"
                                    maxlength="120"
                                    placeholder="{{ config('hostel.contact.email') }}">
                                @error('notifications_enquiry_recipient_email')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <div class="form-text small" style="color: var(--shms-subtle);">
                                    Defaults to <code>{{ config('hostel.contact.email') }}</code> when left blank. Stored for future mail routing; no emails are sent today.
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="shms-toggle-tile">
                                    <input type="hidden" name="notifications_portal_bell_enabled" value="0">
                                    <div class="form-check form-switch mb-1">
                                        <input
                                            id="app_notifications_portal_bell_enabled"
                                            type="checkbox"
                                            name="notifications_portal_bell_enabled"
                                            value="1"
                                            class="form-check-input @error('notifications_portal_bell_enabled') is-invalid @enderror"
                                            @checked($boolVal('notifications_portal_bell_enabled'))>
                                        <label for="app_notifications_portal_bell_enabled" class="form-check-label small fw-bold" style="color: var(--shms-heading);">
                                            Show Portal Topbar Notification Bell
                                        </label>
                                    </div>
                                    <div class="small" style="font-size: 0.77rem; color: var(--shms-muted);">
                                        Controls topbar bell visibility (remains explicitly marked <em>Not Implemented</em> when visible until the in-app notification stream is built).
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4" style="border-color: var(--shms-border);">

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">
                                Updates invalidate only the Application Settings cache and do not alter System Configuration or <code>.env</code>.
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

        {{-- Right Column: Read-Only Communication Status & Responsibility Boundaries --}}
        <div class="col-lg-4">
            <aside class="shms-admin-card mb-4" aria-labelledby="shmsCommStatusHeading">
                <div class="shms-admin-card-head d-flex align-items-center justify-content-between gap-2">
                    <h3 id="shmsCommStatusHeading" class="font-editorial fs-5 mb-0" style="color: var(--shms-heading);">
                        Portal &amp; Channel Status
                    </h3>
                    <span class="shms-status-badge">Read-Only</span>
                </div>

                <div class="shms-admin-card-body small">
                    <div class="shms-diag-item d-flex align-items-center justify-content-between gap-2">
                        <span class="fw-semibold" style="color: var(--shms-muted);">Admission Enquiry Intake</span>
                        @if($values['admission_enquiry_enabled'])
                            <span class="shms-status-badge shms-status-badge--active">Open</span>
                        @else
                            <span class="shms-status-badge shms-status-badge--planned">Paused</span>
                        @endif
                    </div>

                    <div class="shms-diag-item d-flex align-items-center justify-content-between gap-2">
                        <span class="fw-semibold" style="color: var(--shms-muted);">Site-Wide Public Banner</span>
                        @if($values['public_banner_enabled'])
                            <span class="shms-status-badge shms-status-badge--active">Active</span>
                        @else
                            <span class="shms-status-badge">Inactive</span>
                        @endif
                    </div>

                    <div class="shms-diag-item d-flex align-items-center justify-content-between gap-2">
                        <span class="fw-semibold" style="color: var(--shms-muted);">Public Visitor Tracking</span>
                        @if($values['public_visitor_tracking_enabled'])
                            <span class="shms-status-badge shms-status-badge--active">Recording</span>
                        @else
                            <span class="shms-status-badge shms-status-badge--planned">Paused &middot; History Preserved</span>
                        @endif
                    </div>

                    <div class="shms-diag-item">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                            <span class="fw-semibold" style="color: var(--shms-muted);">Mail Transport ({{ $diagnostics['mail_driver'] }})</span>
                        </div>
                        <span class="shms-status-badge shms-status-badge--planned">{{ $diagnostics['mail_status'] }}</span>
                    </div>

                    <div class="shms-diag-item">
                        <div class="fw-semibold" style="color: var(--shms-muted);">Operational Email Dispatch</div>
                        <div class="mt-1" style="color: var(--shms-heading);">{{ $diagnostics['operational_mail_dispatch'] }}</div>
                    </div>

                    <div class="shms-diag-item">
                        <div class="fw-semibold" style="color: var(--shms-muted);">In-App &amp; SMS / WhatsApp</div>
                        <div class="mt-1" style="color: var(--shms-heading);">
                            In-App: {{ $diagnostics['in_app_notifications'] }}<br>
                            SMS/WhatsApp: {{ $diagnostics['sms_whatsapp'] }}
                        </div>
                    </div>

                    <div class="shms-diag-item">
                        <div class="fw-semibold" style="color: var(--shms-muted);">Password-Reset Emails</div>
                        <div class="mt-1" style="color: var(--shms-heading);">{{ $diagnostics['password_reset_mail'] }}</div>
                    </div>
                </div>
            </aside>

            <aside class="shms-admin-card" aria-labelledby="shmsAppBoundariesHeading">
                <div class="shms-admin-card-head">
                    <h3 id="shmsAppBoundariesHeading" class="font-editorial fs-5 mb-0" style="color: var(--shms-heading);">
                        Module Boundaries
                    </h3>
                </div>
                <div class="shms-admin-card-body small" style="color: var(--shms-muted);">
                    <ul class="ps-3 mb-0" style="line-height: 1.65;">
                        <li class="mb-2">
                            <strong style="color: var(--shms-heading);">System Configuration (Available):</strong>
                            Academic session, display timezone, date/time formats, directory pagination, and password/login security policies.
                        </li>
                        <li class="mb-2">
                            <strong style="color: var(--shms-heading);">Hostel Profile M1 (Future Hostel Admin):</strong>
                            Official hostel name, registration number, address, phone numbers, facilities, photographs, and compliance documents.
                        </li>
                        <li>
                            <strong style="color: var(--shms-heading);">Notices M12 (Future Hostel Admin / Warden):</strong>
                            Creating, scheduling, expiring, and targeting individual hostel announcements and resident circulars.
                        </li>
                    </ul>
                </div>
            </aside>
        </div>
    </div>

    {{-- Reset-to-Default Confirmation Modal --}}
    <div class="modal fade shms-modal" id="shmsResetAppSettingsModal" tabindex="-1" aria-labelledby="shmsResetAppSettingsTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title font-editorial fs-3 mb-0" id="shmsResetAppSettingsTitle" style="color: var(--shms-heading);">
                        Reset Application Settings
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form
                    action="{{ route('portal.super-admin.application-settings.reset') }}"
                    method="POST"
                    x-data="{ resetting: false }"
                    @submit="resetting = true">
                    @csrf
                    <div class="modal-body small" style="color: var(--shms-muted);">
                        <p class="mb-2" style="color: var(--shms-heading);">
                            Restore all 20 Application Settings to their canonical Phase 1 defaults?
                        </p>
                        <ul class="ps-3 mb-2">
                            <li>All public homepage sections, utility ribbon, and visitor counter/tracking enabled</li>
                            <li>Online admission and contact enquiry intake opened</li>
                            <li>Site-wide public notice banner disabled and announcements auto-scroll restored</li>
                            <li>Notification preferences restored to canonical defaults</li>
                        </ul>
                        <p class="mb-0">
                            System Configuration overrides (pagination, security policies, regional defaults) remain untouched, and an <code>application_settings.reset</code> event will be recorded in the audit log.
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
