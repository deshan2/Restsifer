@extends('public.layouts.app')

@section('title', 'Find Properties | Rentsifer')

@section('content')
<section class="listing-page">
    <div class="listing-page-heading">
        <div class="eyebrow"><span class="eyebrow-dot"></span> FIND YOUR NEXT PLACE</div>
        <h1>Find a place that feels <em>right.</em></h1>
        <p>Explore available rental properties and narrow your search to what matters most.</p>
    </div>

    <div class="listing-layout">
        <aside class="listing-filters">
            <div class="filter-heading">
                <div>
                    <span class="filter-kicker">REFINE YOUR SEARCH</span>
                    <h2>Filters</h2>
                </div>
                <a href="{{ route('properties.index') }}" class="filter-reset">Reset</a>
            </div>

            <form action="{{ route('properties.index') }}" method="GET" id="property-filter-form">
                <div class="filter-group">
                    <label for="listing-q">Search</label>
                    <input id="listing-q" type="search" name="q"
                           value="{{ $filters['q'] ?? '' }}"
                           placeholder="Property, city or area">
                </div>

                <div class="filter-group">
                    <label for="listing-city">City</label>
                    <select id="listing-city" name="city_id">
                        <option value="">All cities</option>
                        @foreach($cities as $city)
                            <option value="{{ $city->id }}"
                                @selected(($filters['city_id'] ?? '') == $city->id)>
                                {{ $city->city_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-group">
                    <label for="listing-area">Area</label>
                    <select id="listing-area" name="area_id">
                        <option value="">All areas</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->area_id }}"
                                @selected(($filters['area_id'] ?? '') == $area->area_id)>
                                {{ $area->area_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-divider"></div>

                <div class="filter-group">
                    <label for="listing-currency">Currency</label>
                    <select id="listing-currency" name="currency">
                        <option value="LKR" @selected($currency === 'LKR')>LKR – Sri Lankan Rupee</option>
                        <option value="USD" @selected($currency === 'USD')>USD – US Dollar</option>
                    </select>
                    <small class="filter-hint">Rent values and sorting use the selected currency.</small>
                </div>

                <div class="filter-two-column">
                    <div class="filter-group">
                        <label for="listing-min-rent">Minimum rent</label>
                        <input id="listing-min-rent" type="number" name="min_rent"
                               min="0" step="any"
                               value="{{ $filters['min_rent'] ?? '' }}"
                               placeholder="No minimum">
                    </div>
                    <div class="filter-group">
                        <label for="listing-max-rent">Maximum rent</label>
                        <input id="listing-max-rent" type="number" name="max_rent"
                               min="0" step="any"
                               value="{{ $filters['max_rent'] ?? '' }}"
                               placeholder="No limit">
                    </div>
                </div>

                <div class="filter-divider"></div>

                <div class="filter-group">
                    <label for="listing-type">Property type</label>
                    <select id="listing-type" name="property_type_id">
                        <option value="">Any property type</option>
                        @foreach($propertyTypes as $type)
                            <option value="{{ $type->id }}"
                                @selected(($filters['property_type_id'] ?? '') == $type->id)>
                                {{ $type->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-two-column">
                    <div class="filter-group">
                        <label for="listing-bedrooms">Bedrooms</label>
                        <select id="listing-bedrooms" name="bedrooms">
                            <option value="">Any</option>
                            @foreach([1, 2, 3, 4, 5] as $count)
                                <option value="{{ $count }}"
                                    @selected(($filters['bedrooms'] ?? '') == $count)>
                                    {{ $count }}+
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="listing-bathrooms">Bathrooms</label>
                        <select id="listing-bathrooms" name="bathrooms">
                            <option value="">Any</option>
                            @foreach([1, 2, 3, 4, 5] as $count)
                                <option value="{{ $count }}"
                                    @selected(($filters['bathrooms'] ?? '') == $count)>
                                    {{ $count }}+
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="filter-group">
                    <label for="listing-furnished">Furnished status</label>
                    <select id="listing-furnished" name="furnished">
                        <option value="">Any status</option>
                        <option value="furnished" @selected(($filters['furnished'] ?? '') === 'furnished')>Furnished</option>
                        <option value="unfurnished" @selected(($filters['furnished'] ?? '') === 'unfurnished')>Unfurnished</option>
                    </select>
                </div>

                @if($amenities->isNotEmpty())
                    <div class="filter-divider"></div>
                    <div class="filter-group">
                        <span class="filter-label">Amenities</span>
                        <div class="amenity-options">
                            @foreach($amenities as $amenity)
                                <label class="amenity-option">
                                    <input type="checkbox" name="amenities[]"
                                           value="{{ $amenity->id }}"
                                           @checked(in_array($amenity->id, array_map('intval', $filters['amenities'] ?? [])))>
                                    <span>{{ $amenity->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'newest' }}">

                <button type="submit" class="listing-apply-button">
                    Apply filters <span>↗</span>
                </button>
                <a href="{{ route('properties.index') }}" class="listing-clear-link">Clear all filters</a>
            </form>
        </aside>

        <div class="listing-results">
            <div class="results-toolbar">
                <div>
                    <span class="results-kicker">YOUR SEARCH RESULTS</span>
                    <h2>Available properties</h2>
                    <p>{{ $properties->total() }} {{ $properties->total() === 1 ? 'property' : 'properties' }} found</p>
                </div>

                <form action="{{ route('properties.index') }}" method="GET" class="sort-form">
                    @foreach(request()->except(['sort', 'page']) as $key => $value)
                        @if(is_array($value))
                            @foreach($value as $item)
                                <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
                            @endforeach
                        @else
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <label for="listing-sort">Sort by</label>
                    <select id="listing-sort" name="sort" onchange="this.form.submit()">
                        <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>Newest first</option>
                        <option value="rent_asc" @selected(($filters['sort'] ?? '') === 'rent_asc')>Rent: low to high</option>
                        <option value="rent_desc" @selected(($filters['sort'] ?? '') === 'rent_desc')>Rent: high to low</option>
                    </select>
                </form>
            </div>

            @if($properties->isNotEmpty())
                <div class="listing-property-grid">
                    @foreach($properties as $property)
                        <article class="listing-property-card">
                            <div class="listing-card-image">
                                @if($property->images->isNotEmpty())
                                    <img
                                        src="{{ asset('storage/' . $property->images->first()->image_path) }}"
                                        alt="{{ $property->images->first()->alt_text ?: $property->title }}"
                                        loading="lazy">
                                @else
                                    <div class="listing-image-placeholder">
                                        <span>⌂</span>
                                        <small>Property image unavailable</small>
                                    </div>
                                @endif
                                <span class="listing-type-pill">{{ $property->propertyType?->name ?? 'Property' }}</span>
                            </div>

                            <div class="listing-card-content">
                                <div class="listing-card-price">
                                    <strong>{{ $property->currency }} {{ number_format((float) $property->rent, 2) }}</strong>
                                    <span>/ {{ $property->rent_period }}</span>
                                </div>

                                <h3>{{ $property->title }}</h3>
                                <p class="listing-card-location">
                                    <span>⌖</span>
                                    {{ $property->area?->area_name ? $property->area->area_name . ', ' : '' }}{{ $property->city?->city_name }}
                                </p>

                                <div class="listing-card-meta">
                                    <span>{{ $property->bedrooms }} beds</span>
                                    <span>{{ $property->bathrooms }} baths</span>
                                    @if($property->size)
                                        <span>{{ number_format((float) $property->size) }} {{ $property->size_unit }}</span>
                                    @endif
                                </div>

                                <div class="listing-card-bottom">
                                    <span>{{ $property->is_furnished ? 'Furnished' : 'Unfurnished' }}</span>
                                    <span>Listed {{ $property->created_at?->diffForHumans() }}</span>
                                </div>
                                <a href="{{ route('properties.show', $property->id) }}" class="listing-card-details-link">
                                    View property details <span>→</span>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="listing-pagination">
                    {{ $properties->links() }}
                </div>
            @else
                <div class="listing-empty-state">
                    <div class="listing-empty-icon">⌂</div>
                    <span class="results-kicker">A LITTLE MORE ROOM TO EXPLORE</span>
                    <h3>No matching properties <em>just yet.</em></h3>
                    <p>
                        We couldn't find active properties matching these filters.
                        Try another location, adjust your budget or clear some filters.
                    </p>
                    <a href="{{ route('properties.index') }}" class="listing-empty-button">
                        Clear filters <span>↗</span>
                    </a>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection