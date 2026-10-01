@extends('layouts.app')

@section('body_class', 'page-finder')

@section('content')
<main class="finder">
    <section class="panel" aria-label="Search and results">
        <div class="filters">
            <label class="search">
                <span class="sr">Search by name, street, or barangay</span>
                <input id="q" type="search" placeholder="Search name, street, or barangay">
            </label>

            <div class="row2">
                <label>Near a school
                    <select id="school"><option value="">Anywhere in Davao</option></select>
                </label>
                <label>Within
                    <select id="radius">
                        <option value="1">1 km</option><option value="2">2 km</option>
                        <option value="3" selected>3 km</option><option value="5">5 km</option><option value="10">10 km</option>
                    </select>
                </label>
            </div>
            <button type="button" class="btn btn-ghost" id="nearMe">Use my location</button>
            <p id="nearChip" class="chip-note" hidden></p>

            <div class="seg" id="typeSeg" role="group" aria-label="Type of place">
                <button type="button" data-type="" class="on">All</button>
                @foreach (\App\Models\Listing::TYPES as $k => $label)
                    <button type="button" data-type="{{ $k }}">{{ $label }}</button>
                @endforeach
            </div>

            <div class="row3">
                <label>Min ₱ <input id="minPrice" type="number" min="0" step="100" inputmode="numeric" placeholder="0"></label>
                <label>Max ₱ <input id="maxPrice" type="number" min="0" step="100" inputmode="numeric" placeholder="any"></label>
                <label>Stay for
                    <select id="gender">
                        <option value="">Anyone</option><option value="female">Women</option><option value="male">Men</option>
                    </select>
                </label>
            </div>

            <details class="amen">
                <summary>Amenities <span id="amenCount"></span></summary>
                <div id="amenList" class="amen-list"></div>
            </details>

            <div class="row2 tight">
                <label class="check"><input id="available" type="checkbox"> Rooms available now</label>
                <label class="check"><input id="savedOnly" type="checkbox"> Saved only</label>
            </div>
            <label>Sort by
                <select id="sort">
                    <option value="newest">Newest</option>
                    <option value="price_asc">Price, low to high</option>
                    <option value="price_desc">Price, high to low</option>
                    <option value="rating">Best rated</option>
                    <option value="nearest" disabled>Nearest</option>
                </select>
            </label>
        </div>

        <div class="results-head"><h1 id="count">Loading places…</h1></div>
        <div id="list" class="list" aria-live="polite"></div>
    </section>

    <section class="map-wrap" aria-label="Map">
        <div id="map"></div>
        <button type="button" id="areaBtn" class="btn area-btn" hidden>Search this area</button>
    </section>
</main>

<dialog id="detail" class="dialog dialog-wide">
    <form method="dialog" class="dialog-close"><button aria-label="Close">×</button></form>
    <div id="detailBody"></div>
</dialog>
@endsection

@push('scripts')
<script src="{{ asset('js/finder.js') }}"></script>
@endpush
