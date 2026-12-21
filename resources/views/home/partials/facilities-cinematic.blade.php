{{-- =====================================================================
     SECTION 5: INTERACTIVE VISUAL FACILITIES EXPLORER (ZERO 3D / NO HOTSPOTS)
===================================================================== --}}
<section
    id="facilities"
    class="shms-sec shms-sec--ivory"
    aria-labelledby="facilitiesHeading"
    x-data="shmsFacilitiesExplorer(@js($facilityScenes))"
    @mouseenter="pauseAuto()"
    @mouseleave="resumeAuto()"
    @focusin="pauseAuto()"
    @focusout="onFocusOut($event)"
    @keydown.arrow-right.prevent="nextScene(true)"
    @keydown.arrow-left.prevent="prevScene(true)">

    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4" data-shms-reveal>
            <div>
                <div class="shms-kicker">Residence Facilities</div>
                <h2 id="facilitiesHeading" class="shms-heading-lg mb-2">Discover Our Facilities</h2>
                <p class="shms-lead shms-justify mb-0">
                    Select any residence facility to explore its interior environment, daily operating rhythm, and included amenities across Blocks A and B.
                </p>
            </div>
            <span class="badge font-mono-tabular px-3 py-2 align-self-start align-self-lg-end" style="background-color: var(--shms-blush); border: 1px solid var(--shms-border); color: var(--shms-heading);">
                <i class="bi bi-images me-1" style="color: var(--shms-primary);"></i>
                Illustrative Architectural Visuals
            </span>
        </div>

        {{-- Mobile Horizontal Scrollable Facility Thumbnails --}}
        <div class="shms-facility-mobile-strip d-flex d-lg-none gap-2 mb-3" role="tablist" aria-label="Select facility">
            @foreach($facilityScenes as $idx => $scene)
                <button
                    type="button"
                    role="tab"
                    class="shms-facility-chip"
                    :class="{ 'is-active': activeIndex === {{ $idx }} }"
                    :aria-selected="activeIndex === {{ $idx }}"
                    @click="selectScene({{ $idx }}, true)">
                    <img src="{{ $scene['image'] }}" alt="" class="shms-facility-chip-thumb" loading="lazy">
                    <span>{{ $scene['short'] }}</span>
                </button>
            @endforeach
        </div>

        <div class="shms-facility-explorer" data-shms-reveal>
            <div class="shms-explorer-grid">
                {{-- Left: Contained Facility Photograph with Crossfade & Subtle Zoom --}}
                <div
                    class="shms-explorer-media shms-facility-stage"
                    role="region"
                    aria-label="Selected facility visual"
                    @touchstart.passive="onTouchStart($event)"
                    @touchend.passive="onTouchEnd($event)">
                    @foreach($facilityScenes as $idx => $scene)
                        <figure
                            class="shms-facility-slide mb-0"
                            :class="{ 'is-active': activeIndex === {{ $idx }} }"
                            :aria-hidden="activeIndex !== {{ $idx }}">
                            <img
                                src="{{ $scene['image'] }}"
                                alt="{{ $scene['image_alt'] }}"
                                loading="{{ $idx === 0 ? 'eager' : 'lazy' }}"
                                decoding="async"
                                class="shms-facility-img">
                        </figure>
                    @endforeach

                    <div class="shms-facility-top-overlay">
                        <span class="shms-pill-light">
                            <span class="font-mono-tabular" style="color: var(--shms-primary);" x-text="currentScene.code"></span>
                            <span>/ 0{{ count($facilityScenes) }}</span>
                            <span class="mx-1" aria-hidden="true">&middot;</span>
                            <span x-text="currentScene.floor_location"></span>
                        </span>
                        <button
                            type="button"
                            class="shms-zoom-pill"
                            @click="openFullscreen(currentScene.image, currentScene.title, currentScene.description)"
                            aria-label="View facility photograph full screen">
                            <i class="bi bi-arrows-fullscreen"></i>
                            <span class="d-none d-sm-inline">Expand</span>
                        </button>
                    </div>

                    <div class="shms-facility-caption-bar">
                        <div class="min-w-0">
                            <div class="font-mono-tabular small" style="color: var(--shms-primary);" x-text="currentScene.timing"></div>
                            <div class="font-editorial fs-5 fw-bold text-truncate" style="color: var(--shms-heading);" x-text="currentScene.title"></div>
                        </div>
                        <div class="d-flex gap-2 flex-shrink-0">
                            <button
                                type="button"
                                class="shms-circle-step"
                                @click="toggleUserPause()"
                                :aria-pressed="userPaused"
                                :aria-label="userPaused ? 'Resume facility auto-scroll' : 'Pause facility auto-scroll'"
                                :title="userPaused ? 'Resume auto-scroll' : 'Pause auto-scroll'">
                                <i class="bi" :class="userPaused ? 'bi-play-fill' : 'bi-pause-fill'"></i>
                            </button>
                            <button type="button" class="shms-circle-step" @click="prevScene(true)" aria-label="Previous facility">
                                <i class="bi bi-arrow-left"></i>
                            </button>
                            <button type="button" class="shms-circle-step" @click="nextScene(true)" aria-label="Next facility">
                                <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Right: Interactive Facility Selector + Active Story & Feature List --}}
                <div class="shms-explorer-details d-flex flex-column justify-content-between p-4 p-xl-5">
                    <div>
                        <div class="d-none d-lg-grid gap-2 mb-4" role="tablist" aria-label="Residence facility selector">
                            @foreach($facilityScenes as $idx => $scene)
                                <button
                                    type="button"
                                    role="tab"
                                    class="shms-facility-selector"
                                    :class="{ 'is-active': activeIndex === {{ $idx }} }"
                                    :aria-selected="activeIndex === {{ $idx }}"
                                    @click="selectScene({{ $idx }}, true)">
                                    <span class="shms-facility-code">{{ $scene['code'] }}</span>
                                    <span class="fw-semibold">{{ $scene['short'] }}</span>
                                    <span class="ms-auto small" style="opacity: 0.72;" x-text="activeIndex === {{ $idx }} ? 'Active' : ''"></span>
                                    <i class="bi bi-chevron-right ms-1 small"></i>
                                </button>
                            @endforeach
                        </div>

                        <div aria-live="polite">
                            <h3 class="font-editorial h3 mb-2" style="color: var(--shms-heading);" x-text="currentScene.title"></h3>
                            <p class="small shms-justify mb-3" style="color: var(--shms-muted);" x-text="currentScene.description"></p>

                            <ul class="list-unstyled d-grid gap-2 mb-0 small">
                                <template x-for="feat in currentScene.features" :key="feat">
                                    <li class="d-flex align-items-start gap-2">
                                        <i class="bi bi-check2-circle mt-1" style="color: var(--shms-primary);"></i>
                                        <span style="color: var(--shms-heading);" x-text="feat"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>

                    <div class="pt-3 mt-4 d-flex flex-wrap align-items-center justify-content-between gap-2" style="border-top: 1px solid var(--shms-border);">
                        <span class="small" style="color: var(--shms-subtle);">Illustrative visual guide</span>
                        <a href="#admission" class="btn btn-shms-burgundy btn-sm">
                            <span>Schedule a Visit</span>
                            <i class="bi bi-arrow-up-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
