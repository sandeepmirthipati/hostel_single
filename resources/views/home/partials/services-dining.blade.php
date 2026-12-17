{{-- =====================================================================
     SECTION 7: SERVICES — MIXED EDITORIAL COMPOSITION (NO IDENTICAL CARDS)
===================================================================== --}}
<section id="services" class="shms-sec shms-sec--ivory" aria-labelledby="servicesHeading">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4" data-shms-reveal>
            <div>
                <div class="shms-kicker">Everyday Care</div>
                <h2 id="servicesHeading" class="shms-heading-lg mb-2">Residence Services</h2>
                <p class="shms-lead shms-justify mb-0">
                    Purpose-managed residential services ensuring comfort, hygiene, continuous utilities, and round-the-clock supervision throughout the academic year.
                </p>
            </div>
        </div>

        <div class="row g-4 align-items-stretch" data-shms-stagger-group>
            {{-- Prominent Featured Service Feature --}}
            @foreach($services as $svc)
                @if(!empty($svc['featured']))
                    <div class="col-lg-5" data-shms-stagger-item>
                        <article class="shms-service-featured h-100">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <span class="shms-service-icon shms-service-icon--lg" aria-hidden="true">
                                        <i class="bi {{ $svc['icon'] }}"></i>
                                    </span>
                                    <span class="badge px-3 py-2" style="background-color: var(--shms-champagne-soft); color: var(--shms-heading); border: 1px solid var(--shms-champagne);">
                                        {{ $svc['tag'] }}
                                    </span>
                                </div>
                                <h3 class="font-editorial h2 mb-3" style="color: var(--shms-heading);">{{ $svc['title'] }}</h3>
                                <p class="shms-justify mb-4" style="color: var(--shms-muted);">{{ $svc['description'] }}</p>
                            </div>

                            <div class="pt-3" style="border-top: 1px solid var(--shms-border);">
                                <ul class="list-unstyled d-grid gap-2 mb-4 small">
                                    @foreach($svc['highlights'] as $hl)
                                        <li class="d-flex align-items-center gap-2">
                                            <i class="bi bi-check-circle-fill" style="color: var(--shms-primary);"></i>
                                            <span style="color: var(--shms-heading); font-weight: 600;">{{ $hl }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                                <a href="#admission" class="btn btn-shms-burgundy btn-sm">
                                    <span>Enquire About Living Here</span>
                                    <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </article>
                    </div>
                @endif
            @endforeach

            {{-- Asymmetric Supporting Service Panels --}}
            <div class="col-lg-7">
                <div class="shms-services-mosaic">
                    @foreach($services as $svc)
                        @if(empty($svc['featured']))
                            <article class="shms-service-panel" data-shms-stagger-item>
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="shms-service-icon" aria-hidden="true">
                                        <i class="bi {{ $svc['icon'] }}"></i>
                                    </span>
                                    <span class="font-mono-tabular text-uppercase" style="font-size: 0.68rem; letter-spacing: 0.08em; color: var(--shms-primary);">
                                        {{ $svc['tag'] }}
                                    </span>
                                </div>
                                <h3 class="h6 fw-bold mb-1" style="color: var(--shms-heading);">{{ $svc['title'] }}</h3>
                                <p class="small shms-justify mb-0" style="color: var(--shms-muted);">{{ $svc['description'] }}</p>
                            </article>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

{{-- =====================================================================
     SECTION 8: DINING & WEEKLY FOOD MENU (VEG & NON-VEG)
===================================================================== --}}
<section
    id="dining"
    class="shms-sec shms-sec--blush"
    aria-labelledby="diningHeading"
    x-data="shmsFoodMenu(@js($weeklyMenuVeg), @js($weeklyMenuNonVeg))">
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
                            @click="diet = 'veg'">
                            <span class="shms-diet-dot shms-diet-dot--veg" aria-hidden="true"></span>
                            <span>Vegetarian Menu</span>
                        </button>
                        <button
                            type="button"
                            role="tab"
                            class="shms-diet-btn"
                            :class="{ 'is-active is-nonveg': diet === 'nonveg' }"
                            :aria-selected="diet === 'nonveg'"
                            @click="diet = 'nonveg'">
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

        {{-- Interactive Monday-to-Sunday Selector + Dynamic 4-Meal Panel --}}
        <div class="shms-menu-stage" data-shms-reveal>
            <div class="shms-day-rail mb-4" role="tablist" aria-label="Select day of the week">
                <template x-for="(item, idx) in activeMenu" :key="diet + '-' + item.day">
                    <button
                        type="button"
                        class="shms-day-tab"
                        :class="{ 'is-active': selectedIndex === idx }"
                        @click="selectedIndex = idx">
                        <span x-text="item.day"></span>
                        <span class="ms-1" style="color: var(--shms-champagne);" x-show="item.day === todayName" x-cloak>&bull;</span>
                    </button>
                </template>
            </div>

            <div class="shms-meal-grid" x-show="activeMenu[selectedIndex]">
                <div class="shms-meal-card">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="font-mono-tabular text-uppercase" style="font-size: 0.7rem; color: var(--shms-primary); letter-spacing: 0.08em;">07:30 AM &middot; Breakfast</span>
                        <i class="bi bi-cup-hot" style="color: var(--shms-champagne);" aria-hidden="true"></i>
                    </div>
                    <div class="font-editorial fs-4 fw-bold" style="color: var(--shms-heading);" x-text="activeMenu[selectedIndex].breakfast"></div>
                </div>
                <div class="shms-meal-card">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="font-mono-tabular text-uppercase" style="font-size: 0.7rem; color: var(--shms-primary); letter-spacing: 0.08em;">12:30 PM &middot; Lunch</span>
                        <i class="bi bi-brightness-high" style="color: var(--shms-champagne);" aria-hidden="true"></i>
                    </div>
                    <div class="font-editorial fs-4 fw-bold" style="color: var(--shms-heading);" x-text="activeMenu[selectedIndex].lunch"></div>
                </div>
                <div class="shms-meal-card">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="font-mono-tabular text-uppercase" style="font-size: 0.7rem; color: var(--shms-primary); letter-spacing: 0.08em;">05:00 PM &middot; Snacks</span>
                        <i class="bi bi-cup-straw" style="color: var(--shms-champagne);" aria-hidden="true"></i>
                    </div>
                    <div class="font-editorial fs-4 fw-bold" style="color: var(--shms-heading);" x-text="activeMenu[selectedIndex].snacks"></div>
                </div>
                <div class="shms-meal-card">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="font-mono-tabular text-uppercase" style="font-size: 0.7rem; color: var(--shms-primary); letter-spacing: 0.08em;">08:00 PM &middot; Dinner</span>
                        <i class="bi bi-moon-stars" style="color: var(--shms-champagne);" aria-hidden="true"></i>
                    </div>
                    <div class="font-editorial fs-4 fw-bold" style="color: var(--shms-heading);" x-text="activeMenu[selectedIndex].dinner"></div>
                </div>
            </div>

            <div class="mt-3 pt-3 d-flex flex-wrap justify-content-between align-items-center gap-2 small" style="border-top: 1px solid var(--shms-border); color: var(--shms-muted);">
                <span x-text="activeMenu[selectedIndex]?.full_note || ''"></span>
                <span class="badge" style="background: var(--shms-blush); color: var(--shms-primary); border: 1px solid var(--shms-border);" x-text="diet === 'veg' ? 'Vegetarian Schedule (Illustrative)' : 'Non-Vegetarian Schedule (Illustrative)'"></span>
            </div>
        </div>

        <div class="mt-3">
            <div class="shms-disclosure">
                <i class="bi bi-info-circle"></i>
                <span><strong>Illustrative Sample Menu:</strong> Vegetarian and Non-Vegetarian weekly menus displayed above are illustrative sample schedules pending live dining module data.</span>
            </div>
        </div>
    </div>
</section>
