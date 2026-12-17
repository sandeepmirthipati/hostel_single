{{-- =====================================================================
     SECTION 10: CINEMATIC EDITORIAL GALLERY + BRIGHT LUXURY LIGHTBOX
===================================================================== --}}
<section
    id="gallery"
    class="shms-sec shms-sec--blush"
    aria-labelledby="galleryHeading"
    x-data="shmsEditorialGallery(@js($galleryItems))"
    @keydown.escape.window="closeLightbox()"
    @keydown.arrow-right.window="if (lightboxOpen) nextImage()"
    @keydown.arrow-left.window="if (lightboxOpen) prevImage()">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4" data-shms-reveal>
            <div>
                <div class="shms-kicker">Visual Showcase</div>
                <h2 id="galleryHeading" class="shms-heading-lg mb-2">Residence Photography Wall</h2>
                <p class="shms-lead shms-justify mb-0">
                    Explore our sunlit living spaces, furnished rooms, study halls, and dining wing in an asymmetric editorial gallery. Select any visual to inspect it in full-screen lightbox view.
                </p>
            </div>

            {{-- Category Filter Pills --}}
            <div class="d-flex flex-wrap gap-2" role="tablist" aria-label="Filter gallery by category">
                @foreach(['All', 'Residence', 'Rooms', 'Facilities', 'Dining'] as $gCat)
                    <button
                        type="button"
                        class="shms-filter-pill"
                        :class="{ 'is-active': filter === '{{ $gCat }}' }"
                        @click="setFilter('{{ $gCat }}')">
                        {{ $gCat }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Asymmetric Editorial Masonry Grid (Mixed 16:9, 4:5, 1:1 Ratios) --}}
        <div class="shms-masonry-grid" data-shms-reveal>
            <template x-for="(item, idx) in filteredItems" :key="item.src + '-' + idx">
                <figure
                    class="shms-masonry-item mb-0"
                    :class="'shms-masonry-item--' + item.layout">
                    <button
                        type="button"
                        class="shms-masonry-trigger"
                        @click="openLightbox(idx)"
                        :aria-label="'Open ' + item.title + ' in full-screen lightbox'">
                        <img
                            :src="item.src"
                            :alt="item.title + ' — ' + item.caption"
                            loading="lazy"
                            decoding="async"
                            class="shms-masonry-img">
                        <figcaption class="shms-masonry-overlay">
                            <span class="shms-masonry-cat" x-text="item.category"></span>
                            <span class="shms-masonry-title" x-text="item.title"></span>
                            <span class="shms-masonry-caption" x-text="item.caption"></span>
                        </figcaption>
                    </button>
                </figure>
            </template>
        </div>

        <div class="mt-4">
            <div class="shms-disclosure">
                <i class="bi bi-camera"></i>
                <span><strong>Visual Disclosure:</strong> Displayed architectural and interior images are illustrative sample visuals representing residence environments until official hostel photographs are uploaded.</span>
            </div>
        </div>
    </div>

    {{-- Bright Luxury Full-Screen Lightbox (Deep Wine Translucent Backdrop, Zero Black) --}}
    <div
        class="shms-lightbox"
        x-show="lightboxOpen"
        x-transition.opacity
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-label="Full-screen image viewer"
        @click.self="closeLightbox()"
        @touchstart.passive="onTouchStart($event)"
        @touchend.passive="onTouchEnd($event)">
        <div class="shms-lightbox-bar">
            <span class="font-mono-tabular small px-3 py-1 rounded-pill" style="background: var(--shms-white); color: var(--shms-heading); border: 1px solid var(--shms-champagne);" x-text="(lightboxIndex + 1) + ' / ' + activeList.length"></span>
            <button type="button" class="shms-lightbox-close" @click="closeLightbox()" aria-label="Close full-screen viewer">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <button
            type="button"
            class="shms-lightbox-nav shms-lightbox-nav--prev"
            x-show="activeList.length > 1"
            @click="prevImage()"
            aria-label="Previous image">
            <i class="bi bi-chevron-left"></i>
        </button>

        <div class="shms-lightbox-stage">
            <img
                :src="currentLightbox.src"
                :alt="currentLightbox.title"
                class="shms-lightbox-img">
            <div class="shms-lightbox-meta">
                <span class="badge me-2" style="background-color: var(--shms-secondary); color: var(--shms-heading);" x-text="currentLightbox.category || 'Hostel'"></span>
                <strong style="color: var(--shms-heading);" x-text="currentLightbox.title"></strong>
                <p class="small mb-0 mt-1" style="color: var(--shms-muted);" x-text="currentLightbox.caption"></p>
            </div>
        </div>

        <button
            type="button"
            class="shms-lightbox-nav shms-lightbox-nav--next"
            x-show="activeList.length > 1"
            @click="nextImage()"
            aria-label="Next image">
            <i class="bi bi-chevron-right"></i>
        </button>
    </div>
</section>
