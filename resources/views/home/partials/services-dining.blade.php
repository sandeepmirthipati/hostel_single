{{-- =====================================================================
     SECTION 7: SERVICES — COMPACT 3×3 LUXURY ICON GRID (9 SERVICES)
===================================================================== --}}
@php
    $residenceServices = [
        ['title' => '24/7 Security', 'icon' => 'bi-shield-check'],
        ['title' => 'High-Speed Wi-Fi', 'icon' => 'bi-wifi'],
        ['title' => 'Daily Dining', 'icon' => 'bi-fork-knife'],
        ['title' => 'Purified RO Drinking Water', 'icon' => 'bi-droplet'],
        ['title' => 'Uninterrupted Power Backup', 'icon' => 'bi-lightning-charge'],
        ['title' => 'Housekeeping', 'icon' => 'bi-stars'],
        ['title' => 'First Aid', 'icon' => 'bi-heart-pulse'],
        ['title' => 'Study Lounge', 'icon' => 'bi-book'],
        ['title' => 'Parking Facility', 'icon' => 'bi-car-front'],
    ];
@endphp

<section id="services" class="shms-sec shms-sec--ivory" aria-labelledby="servicesHeading">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4" data-shms-reveal>
            <div>
                <div class="shms-kicker">Everyday Care</div>
                <h2 id="servicesHeading" class="shms-heading-lg mb-2">Residence Services</h2>
                <p class="shms-lead shms-justify mb-0">
                    Purpose-managed residential services ensuring safety, hygiene, continuous utilities, and supervised care across the residence.
                </p>
            </div>
            <a href="#admission" class="btn btn-shms-outline btn-sm align-self-start align-self-lg-end">
                <span>Enquire About Living Here</span>
                <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="shms-services-icon-grid" data-shms-stagger-group>
            @foreach($residenceServices as $svc)
                <article class="shms-service-tile" data-shms-stagger-item>
                    <span class="shms-service-badge" aria-hidden="true">
                        <i class="bi {{ $svc['icon'] }}"></i>
                    </span>
                    <h3 class="shms-service-heading">{{ $svc['title'] }}</h3>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- =====================================================================
     SECTION 8: DINING & MONDAY-TO-SUNDAY AUTOMATIC FOOD MENU CAROUSEL
===================================================================== --}}
<section
    id="dining"
    class="shms-sec shms-sec--blush"
    aria-labelledby="diningHeading"
    x-data="shmsFoodMenu(@js($weeklyMenuVeg), @js($weeklyMenuNonVeg))"
    @mouseenter="pauseAuto()"
    @mouseleave="resumeAuto()"
    @focusin="pauseAuto()"
    @focusout="onFocusOut($event)">
    <div class="container">
        {{-- Dining Introduction Split Composition --}}
        <div class="row g-4 g-lg-5 align-items-center mb-5">
            <div class="col-lg-6" data-shms-reveal>
                <figure class="shms-editorial-photo mb-0" data-shms-image-reveal>
                    <img
                        src="/assets/images/hostel/dining/dining-hall.jpg"
                        alt="Illustrative sunlit architectural photograph of the ABC Student Hostel dining hall with oak tables and serving counter"
                        loading="lazy"
                        decoding="async">
                    <figcaption class="shms-photo-caption-pill">
                        <span>In-House Refectory &middot; 4 Daily Meals</span>
                        <span class="badge" style="background: var(--shms-champagne-soft); color: var(--shms-heading); border: 1px solid var(--shms-champagne);">Illustrative</span>
                    </figcaption>
                </figure>
            </div>

            <div class="col-lg-6" data-shms-reveal>
                <div class="shms-kicker">In-House Dining Hall</div>
                <h2 id="diningHeading" class="shms-heading-lg mb-3">Dining &amp; Weekly Food Menu</h2>
                <p class="shms-lead shms-justify mb-4">
                    Four freshly prepared meals served daily—Breakfast (7:30 AM), Lunch (12:30 PM), Evening Snacks (5:00 PM), and Dinner (8:00 PM)—across clearly separated Vegetarian and Non-Vegetarian schedules with purified RO drinking water.
                </p>

                <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                    {{-- Veg / Non-Veg Segmented Control --}}
                    <div class="shms-diet-switch" role="tablist" aria-label="Select dietary menu">
                        <button
                            type="button"
                            role="tab"
                            class="shms-diet-btn"
                            :class="{ 'is-active is-veg': diet === 'veg' }"
                            :aria-selected="diet === 'veg'"
                            @click="setDiet('veg')">
                            <span class="shms-diet-dot shms-diet-dot--veg" aria-hidden="true"></span>
                            <span>Vegetarian Menu</span>
                        </button>
                        <button
                            type="button"
                            role="tab"
                            class="shms-diet-btn"
                            :class="{ 'is-active is-nonveg': diet === 'nonveg' }"
                            :aria-selected="diet === 'nonveg'"
                            @click="setDiet('nonveg')">
                            <span class="shms-diet-dot shms-diet-dot--nonveg" aria-hidden="true"></span>
                            <span>Non-Vegetarian Menu</span>
                        </button>
                    </div>

                    <button
                        type="button"
                        class="btn btn-shms-outline btn-sm"
                        data-bs-toggle="modal"
                        data-bs-target="#completeFoodMenuModal">
                        <i class="bi bi-journal-text"></i>
                        <span>Full 7-Day View</span>
                    </button>
                </div>

                <div class="small fw-semibold" style="color: var(--shms-primary);" x-show="todayName" x-cloak>
                    <i class="bi bi-calendar-check me-1"></i>
                    Today&rsquo;s Highlighted Schedule: <span x-text="todayName"></span>
                </div>
            </div>
        </div>

        {{-- Interactive Monday-to-Sunday Smooth Horizontal 7-Day Carousel --}}
        <div class="shms-menu-stage" data-shms-reveal>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3 pb-3" style="border-bottom: 1px solid var(--shms-border);">
                <div class="shms-day-rail" role="tablist" aria-label="Select day of the week">
                    <template x-for="(item, idx) in activeMenu" :key="'tab-' + diet + '-' + item.day">
                        <button
                            type="button"
                            role="tab"
                            class="shms-day-tab"
                            :class="{ 'is-active': selectedIndex === idx }"
                            :aria-selected="selectedIndex === idx"
                            @click="selectDay(idx, true)">
                            <span x-text="item.day"></span>
                            <span class="ms-1" style="color: var(--shms-champagne);" x-show="item.day === todayName" x-cloak>&bull;</span>
                        </button>
                    </template>
                </div>

                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <button
                        type="button"
                        class="shms-circle-step"
                        @click="toggleUserPause()"
                        :aria-pressed="userPaused"
                        :aria-label="userPaused ? 'Resume weekly menu scrolling' : 'Pause weekly menu scrolling'"
                        :title="userPaused ? 'Resume auto-scroll' : 'Pause auto-scroll'">
                        <i class="bi" :class="userPaused ? 'bi-play-fill' : 'bi-pause-fill'"></i>
                    </button>
                    <button type="button" class="shms-circle-step" @click="prevDay(true)" aria-label="Previous day menu">
                        <i class="bi bi-arrow-left"></i>
                    </button>
                    <button type="button" class="shms-circle-step" @click="nextDay(true)" aria-label="Next day menu">
                        <i class="bi bi-arrow-right"></i>
                    </button>
                </div>
            </div>

            <div
                class="shms-menu-viewport"
                x-ref="menuViewport"
                role="region"
                aria-label="Monday to Sunday weekly food menu cards"
                @scroll.passive="syncFromScroll()"
                @touchstart.passive="interactPause()"
                @pointerdown.passive="interactPause()">
                <div class="shms-menu-track">
                    <template x-for="(item, idx) in activeMenu" :key="diet + '-' + item.day">
                        <article
                            class="shms-menu-day-card"
                            :class="{ 'is-active': selectedIndex === idx }"
                            :data-day-index="idx">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2" style="border-bottom: 1px solid var(--shms-border);">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge font-mono-tabular px-2 py-1" style="background: var(--shms-primary); color: #FFFFFF;" x-text="'0' + (idx + 1)"></span>
                                    <h3 class="font-editorial fs-3 mb-0" style="color: var(--shms-heading);" x-text="item.day"></h3>
                                    <span class="badge font-mono-tabular" style="background: var(--shms-champagne-soft); color: var(--shms-heading); border: 1px solid var(--shms-champagne);" x-show="item.day === todayName" x-cloak>
                                        Today
                                    </span>
                                </div>
                                <span
                                    class="badge"
                                    style="background: var(--shms-white); color: var(--shms-primary); border: 1px solid var(--shms-border);"
                                    x-text="diet === 'veg' ? 'Vegetarian (Illustrative)' : 'Non-Vegetarian (Illustrative)'">
                                </span>
                            </div>

                            <div class="shms-day-meals-grid">
                                <div class="shms-meal-card">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="font-mono-tabular text-uppercase" style="font-size: 0.68rem; color: var(--shms-primary); letter-spacing: 0.08em;">07:30 AM &middot; Breakfast</span>
                                        <i class="bi bi-cup-hot" style="color: var(--shms-champagne);" aria-hidden="true"></i>
                                    </div>
                                    <div class="font-editorial fs-5 fw-bold" style="color: var(--shms-heading);" x-text="item.breakfast"></div>
                                </div>

                                <div class="shms-meal-card">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="font-mono-tabular text-uppercase" style="font-size: 0.68rem; color: var(--shms-primary); letter-spacing: 0.08em;">12:30 PM &middot; Lunch</span>
                                        <i class="bi bi-brightness-high" style="color: var(--shms-champagne);" aria-hidden="true"></i>
                                    </div>
                                    <div class="font-editorial fs-5 fw-bold" style="color: var(--shms-heading);" x-text="item.lunch"></div>
                                </div>

                                <div class="shms-meal-card">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="font-mono-tabular text-uppercase" style="font-size: 0.68rem; color: var(--shms-primary); letter-spacing: 0.08em;">05:00 PM &middot; Snacks</span>
                                        <i class="bi bi-cup-straw" style="color: var(--shms-champagne);" aria-hidden="true"></i>
                                    </div>
                                    <div class="font-editorial fs-5 fw-bold" style="color: var(--shms-heading);" x-text="item.snacks"></div>
                                </div>

                                <div class="shms-meal-card">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="font-mono-tabular text-uppercase" style="font-size: 0.68rem; color: var(--shms-primary); letter-spacing: 0.08em;">08:00 PM &middot; Dinner</span>
                                        <i class="bi bi-moon-stars" style="color: var(--shms-champagne);" aria-hidden="true"></i>
                                    </div>
                                    <div class="font-editorial fs-5 fw-bold" style="color: var(--shms-heading);" x-text="item.dinner"></div>
                                </div>
                            </div>

                            <div class="mt-3 pt-2 small" style="border-top: 1px solid var(--shms-border); color: var(--shms-muted);" x-text="item.full_note"></div>
                        </article>
                    </template>
                </div>
            </div>
        </div>

        <div class="mt-3">
            <div class="shms-disclosure">
                <i class="bi bi-info-circle"></i>
                <span><strong>Illustrative Sample Menu:</strong> Vegetarian and Non-Vegetarian weekly menus displayed above are illustrative sample schedules pending live dining module data. Hover or swipe to pause.</span>
            </div>
        </div>
    </div>
</section>
