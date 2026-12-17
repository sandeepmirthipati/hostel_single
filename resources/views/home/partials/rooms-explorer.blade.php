{{-- =====================================================================
     SECTION 6: ROOM DISCOVERY EXPERIENCE & COMPARISON
===================================================================== --}}
<section
    id="rooms"
    class="shms-sec shms-sec--blush"
    aria-labelledby="roomsHeading"
    x-data="shmsRoomExplorer(@js($rooms))">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4" data-shms-reveal>
            <div>
                <div class="shms-kicker">Suites &amp; Shared Living</div>
                <h2 id="roomsHeading" class="shms-heading-lg mb-2">Accommodation &amp; Room Discovery</h2>
                <p class="shms-lead shms-justify mb-0">
                    Compare our four residence room configurations—each furnished with individual beds, personal storage lockers, daylight study desks, and cross-ventilated windows.
                </p>
            </div>
            <button
                type="button"
                class="btn btn-sm align-self-start align-self-lg-end"
                :class="showCompare ? 'btn-shms-burgundy' : 'btn-shms-outline'"
                @click="showCompare = !showCompare">
                <i class="bi bi-layout-split"></i>
                <span x-text="showCompare ? 'Close Comparison' : 'Compare Rooms Side-by-Side'"></span>
            </button>
        </div>

        {{-- Room Category Selector (Scrollable on Mobile, 4-Column Grid on Desktop) --}}
        <div class="shms-room-tabs mb-4" role="tablist" aria-label="Select Room Category">
            @foreach($rooms as $room)
                <button
                    type="button"
                    role="tab"
                    class="shms-room-tab"
                    :class="{ 'is-active': activeKey === '{{ $room['key'] }}' }"
                    :aria-selected="activeKey === '{{ $room['key'] }}'"
                    @click="selectRoom('{{ $room['key'] }}')">
                    <span class="d-flex flex-column text-start">
                        <span class="fw-bold">{{ $room['type'] }}</span>
                        <span class="small" style="font-size: 0.73rem; opacity: 0.82;">{{ $room['capacity'] }} {{ $room['capacity'] === 1 ? 'Resident' : 'Residents' }} &middot; {{ $room['tag'] }}</span>
                    </span>
                    <span class="shms-room-tab-price">{{ $room['monthly_fee'] }}</span>
                </button>
            @endforeach
        </div>

        {{-- Interactive Room Discovery Split Stage (Explicit CSS Grid — Zero Overlap) --}}
        <div class="shms-room-explorer-shell mb-4" data-shms-reveal>
            <div class="shms-explorer-grid">
                {{-- Left: Contained Room Photograph with Smooth Crossfade --}}
                <div class="shms-explorer-media shms-room-photo-stage">
                    @foreach($rooms as $room)
                        <figure
                            class="shms-room-photo-slide mb-0"
                            :class="{ 'is-active': activeKey === '{{ $room['key'] }}' }"
                            :aria-hidden="activeKey !== '{{ $room['key'] }}'">
                            <img
                                src="{{ $room['image'] }}"
                                alt="{{ $room['image_alt'] }}"
                                loading="lazy"
                                decoding="async"
                                class="shms-room-photo-img">
                        </figure>
                    @endforeach

                    <div class="shms-facility-top-overlay">
                        <span class="shms-pill-light">
                            <i class="bi bi-building me-1" style="color: var(--shms-primary);"></i>
                            <span x-text="currentRoom.floors"></span>
                        </span>
                        <button
                            type="button"
                            class="shms-zoom-pill"
                            @click="openFullscreen(currentRoom.image, currentRoom.type, currentRoom.description)"
                            aria-label="View room photograph full screen">
                            <i class="bi bi-arrows-fullscreen"></i>
                            <span>Zoom</span>
                        </button>
                    </div>

                    <div class="shms-facility-caption-bar">
                        <span class="small fw-semibold text-truncate" style="color: var(--shms-heading);" x-text="currentRoom.type + ' · ' + currentRoom.area"></span>
                        <span class="badge flex-shrink-0" style="background-color: var(--shms-champagne-soft); color: var(--shms-heading); border: 1px solid var(--shms-champagne);">Illustrative Visual</span>
                    </div>
                </div>

                {{-- Right: Room Details, Amenities & Actions --}}
                <div class="shms-explorer-details p-4 p-xl-5 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2 gap-2 flex-wrap">
                            <span class="badge px-2.5 py-1.5" style="background-color: var(--shms-blush); color: var(--shms-primary); border: 1px solid var(--shms-border);" x-text="currentRoom.tag"></span>
                            <span class="font-mono-tabular small" style="color: var(--shms-muted);" x-text="currentRoom.availability_status"></span>
                        </div>

                        <h3 class="font-editorial h2 mb-2" style="color: var(--shms-heading);" x-text="currentRoom.type"></h3>

                        <div class="pb-3 mb-3 d-flex align-items-baseline justify-content-between flex-wrap gap-2" style="border-bottom: 1px solid var(--shms-border);">
                            <div>
                                <span class="font-editorial fw-bold" style="font-size: 2.3rem; color: var(--shms-primary); line-height: 1;" x-text="currentRoom.monthly_fee"></span>
                                <span class="small ms-1" style="color: var(--shms-muted);">/ month (illustrative)</span>
                            </div>
                            <span class="badge px-2.5 py-1.5" style="background-color: var(--shms-bg); border: 1px solid var(--shms-border); color: var(--shms-heading);">
                                <i class="bi bi-people-fill me-1" style="color: var(--shms-primary);"></i>
                                <span x-text="currentRoom.capacity + (currentRoom.capacity === 1 ? ' Bed' : ' Beds')"></span>
                            </span>
                        </div>

                        <p class="small shms-justify mb-3" style="color: var(--shms-muted);" x-text="currentRoom.description"></p>

                        <div class="mb-3">
                            <div class="font-mono-tabular text-uppercase mb-2" style="font-size: 0.7rem; letter-spacing: 0.1em; color: var(--shms-primary);">
                                Room Furnishings &amp; Setup
                            </div>
                            <ul class="list-unstyled mb-0 small d-grid gap-2">
                                <template x-for="inc in currentRoom.inclusions" :key="inc">
                                    <li class="d-flex align-items-center gap-2">
                                        <i class="bi bi-check2-circle" style="color: var(--shms-primary); font-size: 0.95rem;"></i>
                                        <span style="color: var(--shms-heading);" x-text="inc"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>

                    <div class="d-grid gap-2 pt-3" style="border-top: 1px solid var(--shms-border);">
                        <button
                            type="button"
                            class="btn btn-shms-burgundy"
                            @click="enquireCurrentRoom()">
                            <span>Enquire for <span x-text="currentRoom.type"></span></span>
                            <i class="bi bi-arrow-up-right"></i>
                        </button>
                        <button
                            type="button"
                            class="btn btn-shms-peach btn-sm"
                            @click="toggleCompareKey(currentRoom.key); showCompare = true;">
                            <i class="bi" :class="isCompared(currentRoom.key) ? 'bi-check-square-fill' : 'bi-plus-square'"></i>
                            <span x-text="isCompared(currentRoom.key) ? 'In Comparison (' + compareKeys.length + ' selected)' : 'Add to Side-by-Side Comparison'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Interactive Side-by-Side Comparison Panel --}}
        <div class="shms-compare-panel mb-4" x-show="showCompare" x-transition x-cloak>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                <div>
                    <h3 class="font-editorial h4 mb-1" style="color: var(--shms-heading);">Room Category Comparison</h3>
                    <p class="small mb-0" style="color: var(--shms-muted);">Select 2 to 4 room categories to compare capacity, floor wing, study desks, and illustrative sample tariff.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @foreach($rooms as $room)
                        <button
                            type="button"
                            class="shms-filter-pill"
                            :class="{ 'is-active': isCompared('{{ $room['key'] }}') }"
                            @click="toggleCompareKey('{{ $room['key'] }}')">
                            <i class="bi" :class="isCompared('{{ $room['key'] }}') ? 'bi-check-circle-fill' : 'bi-circle'"></i>
                            <span>{{ $room['type'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="table-responsive">
                <table class="shms-compare-table" aria-label="Interactive Room Comparison">
                    <thead>
                        <tr>
                            <th scope="col" style="min-width: 145px;">Feature</th>
                            <template x-for="room in comparedRooms" :key="room.key">
                                <th scope="col" style="min-width: 185px;">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div>
                                            <div class="fw-bold" style="color: var(--shms-heading);" x-text="room.type"></div>
                                            <div class="small" style="color: var(--shms-primary); font-weight: 700;" x-text="room.monthly_fee + ' / mo (illustrative)'"></div>
                                        </div>
                                        <button
                                            type="button"
                                            class="btn btn-sm p-0 px-1 border-0"
                                            style="color: var(--shms-muted);"
                                            x-show="compareKeys.length > 2"
                                            @click="toggleCompareKey(room.key)"
                                            :aria-label="'Remove ' + room.type + ' from comparison'"
                                            title="Remove from comparison">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </div>
                                </th>
                            </template>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <th scope="row">Occupancy</th>
                            <template x-for="room in comparedRooms" :key="room.key + '-cap'">
                                <td x-text="room.capacity + (room.capacity === 1 ? ' Resident (Private)' : ' Residents (Shared)')"></td>
                            </template>
                        </tr>
                        <tr>
                            <th scope="row">Floor Wing</th>
                            <template x-for="room in comparedRooms" :key="room.key + '-flr'">
                                <td x-text="room.floors"></td>
                            </template>
                        </tr>
                        <tr>
                            <th scope="row">Study Setup</th>
                            <template x-for="room in comparedRooms" :key="room.key + '-study'">
                                <td x-text="room.study_setup"></td>
                            </template>
                        </tr>
                        <tr>
                            <th scope="row">Storage</th>
                            <template x-for="room in comparedRooms" :key="room.key + '-store'">
                                <td x-text="room.storage"></td>
                            </template>
                        </tr>
                        <tr>
                            <th scope="row">Ventilation</th>
                            <template x-for="room in comparedRooms" :key="room.key + '-vent'">
                                <td x-text="room.ventilation"></td>
                            </template>
                        </tr>
                        <tr>
                            <th scope="row">Action</th>
                            <template x-for="room in comparedRooms" :key="room.key + '-act'">
                                <td>
                                    <button type="button" class="btn btn-shms-burgundy btn-sm" @click="selectRoom(room.key); enquireCurrentRoom();">
                                        Select &amp; Enquire
                                    </button>
                                </td>
                            </template>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="shms-disclosure">
            <i class="bi bi-info-circle"></i>
            <span><strong>Illustrative Tariffs &amp; Availability:</strong> Room visuals, floor placements, and monthly sample fees shown above are illustrative placeholders. Verified pricing and real-time vacant-bed counts connect directly from hostel administration records.</span>
        </div>
    </div>
</section>
