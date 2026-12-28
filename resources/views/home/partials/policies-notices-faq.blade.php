{{-- =====================================================================
     SECTION 11: ADMISSION POLICIES, TIMINGS & HOSTEL RULES (STRUCTURED)
===================================================================== --}}
<section id="policies" class="shms-sec shms-sec--ivory" aria-labelledby="policiesHeading">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4" data-shms-reveal>
            <div>
                <div class="shms-kicker">Residence Guidelines</div>
                <h2 id="policiesHeading" class="shms-heading-lg mb-2">Timings, Documents &amp; Hostel Rules</h2>
                <p class="shms-lead shms-justify mb-0">
                    Clear, structured resident policies covering daily gate &amp; dining timings, admission checklist, fee structure, and code of conduct.
                </p>
            </div>
            <button
                type="button"
                class="btn btn-shms-outline btn-sm align-self-start align-self-lg-end"
                data-bs-toggle="modal"
                data-bs-target="#allHostelRulesModal">
                <i class="bi bi-file-earmark-text"></i>
                <span>View Complete Charter</span>
            </button>
        </div>

        <div class="row g-4 align-items-start">
            {{-- Left: Daily Timings + Live Gate Status --}}
            <div class="col-lg-5" data-shms-reveal x-data="shmsTimingsStatus()">
                <div class="shms-timings-panel">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-3" style="border-bottom: 1px solid var(--shms-border);">
                        <div>
                            <div class="font-mono-tabular text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.1em; color: var(--shms-primary);">
                                Daily Schedule (Illustrative)
                            </div>
                            <h3 class="font-editorial h3 mb-0" style="color: var(--shms-heading);">Hostel Timings</h3>
                        </div>
                        <span
                            class="badge font-mono-tabular px-2.5 py-1.5"
                            :style="gateOpen ? 'background: var(--shms-secondary); color: var(--shms-heading); border: 1px solid var(--shms-champagne);' : 'background: var(--shms-primary); color: #FFFFFF;'"
                            x-text="gateOpen ? 'GATE OPEN' : 'CURFEW HOURS'">
                        </span>
                    </div>

                    <div class="p-3 rounded-2 mb-3" style="background-color: var(--shms-bg); border: 1px solid var(--shms-border);">
                        <div class="font-editorial fs-5 fw-bold mb-1" style="color: var(--shms-heading);" x-text="nextEventText">Checking schedule...</div>
                        <div class="font-mono-tabular small" style="color: var(--shms-primary);" x-text="'Local Time · ' + currentTimeText"></div>
                    </div>

                    <div class="table-responsive rounded-2" style="border: 1px solid var(--shms-border);">
                        <table class="shms-timings-table mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Timing</th>
                                    <th scope="col">From</th>
                                    <th scope="col">To</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($timings as $timing)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <i class="bi {{ $timing['icon'] }}" style="color: var(--shms-primary);" aria-hidden="true"></i>
                                                <div>
                                                    <div class="fw-semibold" style="color: var(--shms-heading); font-size: 0.85rem;">{{ $timing['activity'] }}</div>
                                                    <div style="font-size: 0.7rem; color: var(--shms-subtle);">{{ $timing['category'] }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="font-mono-tabular fw-bold" style="color: var(--shms-primary); font-size: 0.83rem; white-space: nowrap;">
                                            {{ $timing['from'] }}
                                        </td>
                                        <td class="font-mono-tabular" style="font-size: 0.83rem; white-space: nowrap;">
                                            @if(!empty($timing['to']))
                                                <span class="fw-bold" style="color: var(--shms-heading);">{{ $timing['to'] }}</span>
                                            @else
                                                <span class="badge" style="background: var(--shms-champagne-soft); color: var(--shms-heading); border: 1px solid var(--shms-champagne); font-weight: 600;">
                                                    Tentative Time
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="small mb-0 mt-2" style="font-size: 0.74rem; color: var(--shms-subtle);">
                        Configured start times are shown as verified; meal closing (&ldquo;To&rdquo;) times are tentative.
                    </p>
                </div>
            </div>

            {{-- Right: Structured Accordion for Admission Steps, Fees, Documents & Rules --}}
            <div class="col-lg-7" data-shms-reveal>
                <div class="shms-faq-stack" x-data="{ openPolicy: 'rules' }">
                    {{-- 1. Hostel Rules & Visitor Guidelines --}}
                    <div class="shms-faq-row">
                        <h3 class="mb-0">
                            <button
                                type="button"
                                class="shms-faq-btn"
                                :aria-expanded="openPolicy === 'rules'"
                                @click="openPolicy = openPolicy === 'rules' ? null : 'rules'">
                                <span class="d-flex align-items-center gap-3">
                                    <span class="font-mono-tabular" style="font-size: 0.78rem; color: var(--shms-primary);">01</span>
                                    <span class="shms-faq-q">Hostel Rules &amp; Visitor Guidelines</span>
                                </span>
                                <span class="shms-faq-toggle" aria-hidden="true"><i class="bi bi-plus-lg"></i></span>
                            </button>
                        </h3>
                        <div class="shms-faq-answer" x-show="openPolicy === 'rules'" x-transition x-cloak>
                            <ul class="shms-rules-compact-list list-unstyled mb-0 pt-1">
                                @foreach($rules as $rule)
                                    <li class="shms-rule-item" title="{{ $rule['detail'] }}">
                                        <span class="shms-rule-main">
                                            <span class="shms-rule-num font-mono-tabular">{{ $rule['number'] }}</span>
                                            <span class="shms-rule-text">{{ $rule['title'] }}</span>
                                        </span>
                                        <span class="shms-rule-cat font-mono-tabular">{{ $rule['category'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>

                    {{-- 2. Required Documents --}}
                    <div class="shms-faq-row">
                        <h3 class="mb-0">
                            <button
                                type="button"
                                class="shms-faq-btn"
                                :aria-expanded="openPolicy === 'documents'"
                                @click="openPolicy = openPolicy === 'documents' ? null : 'documents'">
                                <span class="d-flex align-items-center gap-3">
                                    <span class="font-mono-tabular" style="font-size: 0.78rem; color: var(--shms-primary);">02</span>
                                    <span class="shms-faq-q">Required Identification Documents</span>
                                </span>
                                <span class="shms-faq-toggle" aria-hidden="true"><i class="bi bi-plus-lg"></i></span>
                            </button>
                        </h3>
                        <div class="shms-faq-answer" x-show="openPolicy === 'documents'" x-transition x-cloak>
                            <ul class="list-unstyled d-grid gap-2 mb-0">
                                @foreach($requiredDocuments as $doc)
                                    <li class="d-flex align-items-start gap-2">
                                        <i class="bi bi-file-earmark-check mt-1" style="color: var(--shms-primary);"></i>
                                        <span>{{ $doc }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>

                    {{-- 3. Fee Structure & Payment Modes --}}
                    <div class="shms-faq-row">
                        <h3 class="mb-0">
                            <button
                                type="button"
                                class="shms-faq-btn"
                                :aria-expanded="openPolicy === 'fees'"
                                @click="openPolicy = openPolicy === 'fees' ? null : 'fees'">
                                <span class="d-flex align-items-center gap-3">
                                    <span class="font-mono-tabular" style="font-size: 0.78rem; color: var(--shms-primary);">03</span>
                                    <span class="shms-faq-q">Fee Structure &amp; Payment Modes</span>
                                </span>
                                <span class="shms-faq-toggle" aria-hidden="true"><i class="bi bi-plus-lg"></i></span>
                            </button>
                        </h3>
                        <div class="shms-faq-answer" x-show="openPolicy === 'fees'" x-transition x-cloak>
                            <div class="d-grid gap-2 mb-3">
                                @foreach($feeComponents as $component)
                                    <div class="d-flex justify-content-between align-items-start gap-2 p-2.5 px-3 py-2 rounded-2" style="background: var(--shms-bg); border: 1px solid var(--shms-border);">
                                        <div>
                                            <div class="fw-bold small" style="color: var(--shms-heading);">{{ $component['name'] }}</div>
                                            <div class="small" style="color: var(--shms-muted);">{{ $component['note'] }}</div>
                                        </div>
                                        <span class="badge font-mono-tabular" style="background: var(--shms-champagne-soft); color: var(--shms-heading);">{{ $component['frequency'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <div class="small" style="color: var(--shms-muted);">
                                <strong style="color: var(--shms-heading);">Accepted Modes:</strong> Cash, UPI, Bank Transfer &amp; Card against official receipts.
                            </div>
                        </div>
                    </div>

                    {{-- 4. Admission Process --}}
                    <div class="shms-faq-row">
                        <h3 class="mb-0">
                            <button
                                type="button"
                                class="shms-faq-btn"
                                :aria-expanded="openPolicy === 'process'"
                                @click="openPolicy = openPolicy === 'process' ? null : 'process'">
                                <span class="d-flex align-items-center gap-3">
                                    <span class="font-mono-tabular" style="font-size: 0.78rem; color: var(--shms-primary);">04</span>
                                    <span class="shms-faq-q">Six-Step Admission Procedure</span>
                                </span>
                                <span class="shms-faq-toggle" aria-hidden="true"><i class="bi bi-plus-lg"></i></span>
                            </button>
                        </h3>
                        <div class="shms-faq-answer" x-show="openPolicy === 'process'" x-transition x-cloak>
                            <ol class="ps-3 d-grid gap-2 mb-0">
                                @foreach($admissionSteps as $step)
                                    <li>
                                        <strong style="color: var(--shms-heading);">{{ $step['title'] }}:</strong>
                                        <span>{{ $step['description'] }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@php
    $partialAppSettings = isset($appSettings) && is_array($appSettings)
        ? $appSettings
        : app(\App\Services\ApplicationSettingsService::class)->all();
    $noticesEnabled = (bool) ($partialAppSettings['public_announcements_enabled'] ?? true);
    $noticesAutoscroll = (bool) ($partialAppSettings['public_announcements_autoscroll'] ?? true);
    $faqEnabled = (bool) ($partialAppSettings['public_faq_enabled'] ?? true);
@endphp

{{-- =====================================================================
     SECTION 12: ANNOUNCEMENTS & NOTICES (HORIZONTAL TICKER + STATIC FALLBACK)
===================================================================== --}}
@if($noticesEnabled)
<section
    id="announcements"
    class="shms-sec shms-sec--blush"
    aria-labelledby="announcementsHeading"
    x-data="{ paused: {{ $noticesAutoscroll ? 'false' : 'true' }} }">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4" data-shms-reveal>
            <div>
                <div class="shms-kicker">Official Bulletin</div>
                <h2 id="announcementsHeading" class="shms-heading-lg mb-2">Announcements &amp; Notices</h2>
                <p class="shms-lead shms-justify mb-0">
                    Horizontal noticeboard highlighting sample intake circulars, dining schedules, and study hall hours. Hover or focus to pause.
                </p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge font-mono-tabular px-3 py-2" style="background: var(--shms-white); border: 1px solid var(--shms-border); color: var(--shms-primary);">
                    Sample Notices &middot; Demo Data
                </span>
                <button
                    type="button"
                    class="btn btn-shms-outline btn-sm"
                    :aria-pressed="paused"
                    @click="paused = !paused">
                    <i class="bi" :class="paused ? 'bi-play-fill' : 'bi-pause-fill'"></i>
                    <span x-text="paused ? 'Resume' : 'Pause'"></span>
                </button>
            </div>
        </div>

        <div class="shms-ticker-shell" data-shms-reveal>
            <div class="shms-ticker-viewport" aria-label="Horizontal hostel announcements">
                <div class="shms-ticker-track" :class="{ 'is-paused': paused }">
                    @foreach($announcements as $notice)
                        <article class="shms-ticker-card">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <span class="badge" style="background: var(--shms-blush); color: var(--shms-primary); border: 1px solid var(--shms-border);">
                                    {{ $notice['status'] ?? 'Active' }}
                                </span>
                                <span class="font-mono-tabular small" style="color: var(--shms-subtle); font-size: 0.72rem;">
                                    {{ $notice['date'] }}
                                </span>
                            </div>
                            <h3 class="h6 fw-bold mb-2" style="color: var(--shms-heading);">{{ $notice['title'] }}</h3>
                            <p class="small mb-3" style="color: var(--shms-muted);">{{ $notice['summary'] }}</p>
                            <a href="{{ $notice['action_href'] }}" class="small fw-bold" style="color: var(--shms-primary);">
                                {{ $notice['action_label'] }} <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </article>
                    @endforeach

                    {{-- Seamless Loop Clone (Hidden from Screen Readers & Reduced Motion) --}}
                    @foreach($announcements as $notice)
                        <div class="shms-ticker-card shms-ticker-clone" aria-hidden="true">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <span class="badge" style="background: var(--shms-blush); color: var(--shms-primary); border: 1px solid var(--shms-border);">
                                    {{ $notice['status'] ?? 'Active' }}
                                </span>
                                <span class="font-mono-tabular small" style="color: var(--shms-subtle); font-size: 0.72rem;">
                                    {{ $notice['date'] }}
                                </span>
                            </div>
                            <div class="h6 fw-bold mb-2" style="color: var(--shms-heading);">{{ $notice['title'] }}</div>
                            <p class="small mb-3" style="color: var(--shms-muted);">{{ $notice['summary'] }}</p>
                            <a href="{{ $notice['action_href'] }}" class="small fw-bold" style="color: var(--shms-primary);" tabindex="-1">
                                {{ $notice['action_label'] }} <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
@endif

{{-- =====================================================================
     SECTION 13A: HOSTEL LEADERSHIP (MANAGEMENT & SUPERVISION)
===================================================================== --}}
<section id="leadership" class="shms-sec shms-sec--ivory {{ $faqEnabled ? 'pb-0' : '' }}" aria-labelledby="leadershipHeading">
    <div class="container">
        <div class="{{ $faqEnabled ? 'mb-4' : '' }}" data-shms-reveal>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-2 mb-4">
                <div>
                    <div class="shms-kicker">Management &amp; Supervision</div>
                    <h2 id="leadershipHeading" class="shms-heading-lg mb-1">Hostel Leadership</h2>
                </div>
                <span class="small" style="color: var(--shms-muted);">Approved public designations &amp; sample desk contacts</span>
            </div>

            <div class="shms-staff-grid" data-shms-stagger-group>
                @foreach($staffMembers as $staff)
                    <article class="shms-staff-card" data-shms-stagger-item>
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <span class="shms-staff-monogram" aria-hidden="true">{{ $staff['initials'] ?? 'SH' }}</span>
                                <span class="badge px-2.5 py-1.5" style="font-size: 0.74rem; background: var(--shms-blush); color: var(--shms-primary); border: 1px solid var(--shms-border);">
                                    {{ $staff['designation'] }}
                                </span>
                            </div>
                            <h3 class="h5 fw-bold mb-2" style="color: var(--shms-heading);">{{ $staff['name'] }}</h3>
                            <p class="small shms-justify mb-3" style="color: var(--shms-muted);">{{ $staff['responsibility'] }}</p>
                        </div>
                        <div class="pt-3 font-mono-tabular small" style="border-top: 1px solid var(--shms-border); color: var(--shms-primary); font-size: 0.78rem;">
                            <i class="bi bi-person-lines-fill me-1"></i>{{ $staff['contact'] }}
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- =====================================================================
     SECTION 13B: FREQUENTLY ASKED QUESTIONS
===================================================================== --}}
@if($faqEnabled)
<section id="faq" class="shms-sec shms-sec--ivory pt-4" aria-labelledby="faqHeading">
    <div class="container">
        <div class="row g-4 g-lg-5 pt-2">
            <div class="col-lg-4" data-shms-reveal>
                <div class="shms-kicker">Resident Guidance</div>
                <h2 id="faqHeading" class="shms-heading-lg mb-3">Frequently Asked Questions</h2>
                <p class="small shms-justify mb-4" style="color: var(--shms-muted);">
                    Clear answers to common questions from students and parents regarding admission enquiries, documents, dining schedules, fee payment modes, and leave permissions.
                </p>

                <div class="p-4 rounded-3" style="background: var(--shms-white); border: 1px solid var(--shms-border); border-top: 3px solid var(--shms-champagne);">
                    <div class="font-editorial h5 fw-bold mb-1" style="color: var(--shms-heading);">Need Personal Assistance?</div>
                    <p class="small shms-justify mb-3" style="color: var(--shms-muted);">Our admission desk is available Monday through Saturday to answer parent and student enquiries.</p>
                    <a href="#contact" class="btn btn-shms-burgundy btn-sm">
                        <span>Ask the Hostel Desk</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

            <div class="col-lg-8" data-shms-reveal>
                <div class="shms-faq-stack" x-data="{ openIndex: 0 }">
                    @foreach($faqs as $index => $faq)
                        <div class="shms-faq-row">
                            <h3 class="mb-0">
                                <button
                                    type="button"
                                    class="shms-faq-btn"
                                    :aria-expanded="openIndex === {{ $index }}"
                                    aria-controls="faq-panel-{{ $index }}"
                                    @click="openIndex = openIndex === {{ $index }} ? null : {{ $index }}">
                                    <span class="d-flex align-items-center gap-3">
                                        <span class="font-mono-tabular" style="font-size: 0.78rem; color: var(--shms-primary);">0{{ $index + 1 }}</span>
                                        <span class="shms-faq-q">{{ $faq['question'] }}</span>
                                    </span>
                                    <span class="shms-faq-toggle" aria-hidden="true">
                                        <i class="bi bi-plus-lg"></i>
                                    </span>
                                </button>
                            </h3>
                            <div
                                id="faq-panel-{{ $index }}"
                                class="shms-faq-answer shms-justify"
                                x-show="openIndex === {{ $index }}"
                                x-transition
                                x-cloak>
                                {{ $faq['answer'] }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
@endif
