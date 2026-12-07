@extends('landlord.layouts.app')

@section('title', 'My Properties | Rentsifer')
@section('page-label', 'My Properties')

@section('content')
<section class="lp-page-heading">
    <div>
        <span class="landlord-eyebrow">PROPERTY PORTFOLIO</span>
        <h1>My properties</h1>
        <p>Manage your listings and keep track of their performance.</p>
    </div>
    <div class="lp-heading-actions">
        <a href="{{ route('landlord.properties.create') }}" class="la-add-property-link">
            <span aria-hidden="true">＋</span> Add property
        </a>
        <div class="lp-heading-meta">
            <span class="lp-total-label">YOUR LISTINGS</span>
            <strong>{{ number_format($properties->total()) }}</strong>
        </div>
    </div>
</section>

<section class="lp-toolbar landlord-panel">
    <form method="GET" action="{{ route('landlord.properties.index') }}" class="lp-filter-form">
        <label class="lp-search-box">
            <span aria-hidden="true">⌕</span>
            <input
                type="search"
                name="search"
                value="{{ $search }}"
                placeholder="Search by property or location..."
                aria-label="Search properties"
            >
        </label>

        <label class="lp-status-select">
            <span class="lp-filter-caption">STATUS</span>
            <select name="status" aria-label="Filter by status">
                <option value="">All statuses</option>
                @foreach(['pending', 'active', 'rejected', 'rented', 'paused', 'archived'] as $statusOption)
                    <option value="{{ $statusOption }}" @selected($selectedStatus === $statusOption)>
                        {{ ucfirst($statusOption) }}
                    </option>
                @endforeach
            </select>
        </label>

        <button type="submit" class="lp-filter-button">Apply filters</button>

        @if($search !== '' || $selectedStatus !== '')
            <a href="{{ route('landlord.properties.index') }}" class="lp-reset-button">Clear</a>
        @endif
    </form>
</section>

<section class="lp-results-heading">
    <div>
        <h2>All listings</h2>
        <p>
            Showing {{ $properties->firstItem() ?? 0 }}–{{ $properties->lastItem() ?? 0 }}
            of {{ number_format($properties->total()) }} properties
        </p>
    </div>
    <span class="lp-results-note">Updated listing information</span>
</section>

@if($properties->count())
    <section class="lp-property-list" aria-label="Your properties">
        @foreach($properties as $property)
            @php
                $coverImage = $property->images->first();
                $locationParts = array_filter([
                    $property->area?->area_name,
                    $property->city?->city_name,
                ]);
                $location = implode(', ', $locationParts);
                $statusClass = 'lp-status-' . $property->status;
            @endphp

            <article class="lp-property-card">
                <div class="lp-property-main">
                    <div class="lp-property-image">
                        @if($coverImage)
                            <img
                                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($coverImage->image_path) }}"
                                alt="{{ $coverImage->alt_text ?: $property->title }}"
                                loading="lazy"
                            >
                        @else
                            <div class="lp-image-placeholder">
                                <span>⌂</span>
                                <small>PROPERTY</small>
                            </div>
                        @endif
                    </div>

                    <div class="lp-property-info">
                        <div class="lp-property-type">{{ $property->propertyType?->name ?? 'Property' }}</div>
                        <h3>{{ $property->title }}</h3>
                        <p class="lp-property-location">
                            <span aria-hidden="true">⌖</span>
                            {{ $location !== '' ? $location : 'Location not specified' }}
                        </p>
                        <div class="lp-property-features">
                            <span>{{ $property->bedrooms }} beds</span>
                            <span>{{ $property->bathrooms }} baths</span>
                            @if($property->size)
                                <span>{{ number_format((float) $property->size) }} {{ $property->size_unit }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="lp-property-metric lp-rent-metric">
                    <span class="lp-metric-label">RENT</span>
                    <strong>{{ $property->currency }} {{ number_format((float) $property->rent, 2) }}</strong>
                    <small>per {{ $property->rent_period }}</small>
                </div>

                <div class="lp-property-metric">
                    <span class="lp-metric-label">STATUS</span>
                    <span class="lp-status-pill {{ $statusClass }}">
                        <i></i>{{ ucfirst($property->status) }}
                    </span>
                </div>

                <div class="lp-property-metric">
                    <span class="lp-metric-label">VIEWS</span>
                    <strong class="lp-metric-number">—</strong>
                    <small>Not tracked yet</small>
                </div>

                <div class="lp-property-metric">
                    <span class="lp-metric-label">ENQUIRIES</span>
                    <strong class="lp-metric-number">{{ number_format($property->enquiries_count) }}</strong>
                    <small>{{ $property->enquiries_count === 1 ? 'Enquiry received' : 'Enquiries received' }}</small>
                </div>

                <div class="lp-property-metric">
                    <span class="lp-metric-label">CREATED</span>
                    <strong class="lp-created-date">{{ $property->created_at?->format('d M Y') ?? '—' }}</strong>
                    <small>{{ $property->created_at?->diffForHumans() ?? '' }}</small>
                </div>

                <div class="lp-property-actions">
                    <a class="lp-action-button lp-edit-action" href="{{ route('landlord.properties.edit', $property) }}">Edit</a>
                    <a
                        class="lp-action-button lp-view-action"
                        href="{{ url('/properties/' . $property->id) }}"
                        target="_blank"
                        rel="noopener"
                    >View listing</a>

                    @if($property->status === 'active')
                        <button
                            type="button"
                            class="lp-action-button lp-pause-action"
                            data-property-action="pause"
                            data-property-id="{{ $property->id }}"
                            data-property-title="{{ $property->title }}"
                        >Pause</button>
                    @endif

                    @if($property->status !== 'archived')
                        <button
                            type="button"
                            class="lp-action-button lp-archive-action"
                            data-property-action="archive"
                            data-property-id="{{ $property->id }}"
                            data-property-title="{{ $property->title }}"
                        >Archive</button>
                    @endif
                </div>
            </article>
        @endforeach
    </section>

    <nav class="lp-pagination" aria-label="Property pagination">
        {{ $properties->links() }}
    </nav>
@else
    <section class="lp-empty-state landlord-panel">
        <div class="lp-empty-icon">⌂</div>
        <span class="landlord-eyebrow">NO MATCHING LISTINGS</span>
        <h2>{{ $search !== '' || $selectedStatus !== '' ? 'No properties found' : 'Your portfolio is waiting' }}</h2>
        <p>
            {{ $search !== '' || $selectedStatus !== ''
                ? 'Try changing your search term or clearing the selected filters.'
                : 'Your property listings will appear here when they are available.' }}
        </p>
        @if($search !== '' || $selectedStatus !== '')
            <a href="{{ route('landlord.properties.index') }}" class="lp-filter-button">Clear filters</a>
        @endif
    </section>
@endif

<div class="lp-toast" id="lp-toast" role="status" aria-live="polite"></div>
@endsection