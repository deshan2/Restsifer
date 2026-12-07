@extends('landlord.layouts.app')

@section('title', 'Owner Dashboard | Rentsifer')
@section('page-label', 'Overview')

@section('content')
<section class="landlord-welcome">
    <div>
        <span class="landlord-eyebrow">OWNER OVERVIEW</span>
        <h1>Good day, {{ $user->name }} <span>✦</span></h1>
        <p>Here is the latest overview of your property business.</p>
    </div>
    <div class="landlord-welcome-date">
        <span class="landlord-date-icon">▦</span>
        <span><small>TODAY</small><strong>{{ now()->format('D, d M Y') }}</strong></span>
    </div>
</section>

<section class="landlord-stat-grid" aria-label="Property overview">
    <article class="landlord-stat-card stat-total">
        <div class="landlord-stat-top"><span class="landlord-stat-icon">▤</span><span class="landlord-stat-kicker">PORTFOLIO</span></div>
        <strong>{{ number_format($propertyStats['total']) }}</strong>
        <span class="landlord-stat-label">Total listings</span>
        <small>Across all listing statuses</small>
    </article>
    <article class="landlord-stat-card stat-active">
        <div class="landlord-stat-top"><span class="landlord-stat-icon">✓</span><span class="landlord-stat-kicker">LIVE ON RENTSIFER</span></div>
        <strong>{{ number_format($propertyStats['active']) }}</strong>
        <span class="landlord-stat-label">Active listings</span>
        <small>Currently published</small>
    </article>
    <article class="landlord-stat-card stat-pending">
        <div class="landlord-stat-top"><span class="landlord-stat-icon">◷</span><span class="landlord-stat-kicker">NEEDS REVIEW</span></div>
        <strong>{{ number_format($propertyStats['pending']) }}</strong>
        <span class="landlord-stat-label">Pending review</span>
        <small>Awaiting moderation</small>
    </article>
    <article class="landlord-stat-card stat-rejected">
        <div class="landlord-stat-top"><span class="landlord-stat-icon">!</span><span class="landlord-stat-kicker">ATTENTION</span></div>
        <strong>{{ number_format($propertyStats['rejected']) }}</strong>
        <span class="landlord-stat-label">Rejected listings</span>
        <small>Review required</small>
    </article>
</section>

<section class="landlord-secondary-stats">
    <div><span>Rented</span><strong>{{ number_format($propertyStats['rented']) }}</strong></div>
    <div><span>Paused</span><strong>{{ number_format($propertyStats['paused']) }}</strong></div>
    <div><span>Archived</span><strong>{{ number_format($propertyStats['archived']) }}</strong></div>
    <div><span>Open enquiries</span><strong>{{ number_format($enquiryStats['open']) }}</strong></div>
</section>

<section class="landlord-content-grid">
    <article class="landlord-panel" id="recent-enquiries">
        <div class="landlord-panel-heading">
            <div><span class="landlord-eyebrow">RENTER INTEREST</span><h2>Recent enquiries</h2><p>Latest messages from people interested in your properties.</p></div>
            <span class="landlord-panel-count">{{ number_format($enquiryStats['new']) }} new</span>
        </div>
        @forelse($recentEnquiries as $enquiry)
            <div class="landlord-activity-row">
                <span class="landlord-activity-avatar">{{ strtoupper(substr($enquiry->tenant?->name ?? 'R', 0, 1)) }}</span>
                <div class="landlord-activity-copy">
                    <strong>{{ $enquiry->tenant?->name ?? 'Renter' }}</strong>
                    <span>{{ $enquiry->property?->title ?? 'Property listing' }}</span>
                    <small>{{ $enquiry->created_at?->format('d M Y') ?? 'Date unavailable' }}</small>
                </div>
                <span class="landlord-status status-{{ $enquiry->status }}">{{ ucfirst(str_replace('_', ' ', $enquiry->status)) }}</span>
            </div>
        @empty
            <div class="landlord-empty"><span>✉</span><strong>No enquiries yet</strong><p>New renter enquiries will appear here.</p></div>
        @endforelse
    </article>

    <article class="landlord-panel" id="upcoming-viewings">
        <div class="landlord-panel-heading">
            <div><span class="landlord-eyebrow">YOUR SCHEDULE</span><h2>Upcoming viewings</h2><p>Pending and confirmed property visits.</p></div>
            <span class="landlord-panel-count">{{ number_format($upcomingViewingCount) }} upcoming</span>
        </div>
        @forelse($upcomingViewings as $viewing)
            <div class="landlord-viewing-row">
                <div class="landlord-viewing-date">
                    <strong>{{ $viewing->requested_at?->format('d') }}</strong>
                    <small>{{ $viewing->requested_at?->format('M') }}</small>
                </div>
                <div class="landlord-activity-copy">
                    <strong>{{ $viewing->property?->title ?? 'Property listing' }}</strong>
                    <span>{{ $viewing->tenant?->name ?? 'Renter' }}</span>
                    <small>{{ $viewing->requested_at?->format('h:i A') }}</small>
                </div>
                <span class="landlord-status status-{{ $viewing->status }}">{{ ucfirst($viewing->status) }}</span>
            </div>
        @empty
            <div class="landlord-empty"><span>◷</span><strong>Your schedule is clear</strong><p>Upcoming viewing requests will appear here.</p></div>
        @endforelse
    </article>
</section>

<section class="landlord-panel landlord-listings-panel" id="recent-listings">
    <div class="landlord-panel-heading">
        <div><span class="landlord-eyebrow">YOUR PORTFOLIO</span><h2>Recent listings</h2><p>A quick look at your latest property submissions.</p></div>
        <span class="landlord-panel-count">{{ number_format($propertyStats['total']) }} total</span>
    </div>
    @forelse($recentProperties as $property)
        <div class="landlord-listing-row">
            <div class="landlord-listing-mark">⌂</div>
            <div class="landlord-listing-copy">
                <strong>{{ $property->title }}</strong>
                <span>{{ $property->city?->name ?? 'Location not set' }} · {{ $property->propertyType?->name ?? 'Property' }}</span>
            </div>
            <div class="landlord-listing-price">
                <strong>{{ $property->currency ?? 'LKR' }} {{ number_format((float) $property->rent, 2) }}</strong>
                <small>{{ ucfirst($property->rent_period ?? 'monthly') }}</small>
            </div>
            <span class="landlord-status status-{{ $property->status }}">{{ ucfirst($property->status) }}</span>
        </div>
    @empty
        <div class="landlord-empty"><span>⌂</span><strong>Your portfolio starts here</strong><p>When you add a property, it will appear in this list.</p><a href="{{ url('/properties') }}">Explore the public website ↗</a></div>
    @endforelse
</section>

<section class="landlord-quick-actions">
    <div><span class="landlord-eyebrow">WORKSPACE SHORTCUTS</span><h2>Keep your property business moving</h2><p>Jump directly to the information you need.</p></div>
    <div class="landlord-action-links">
        <a href="#recent-listings"><span>▤</span><strong>Review listings</strong><small>Check listing statuses</small></a>
        <a href="#recent-enquiries"><span>✉</span><strong>Check enquiries</strong><small>{{ number_format($enquiryStats['new']) }} new enquiries</small></a>
        <a href="#upcoming-viewings"><span>◷</span><strong>View schedule</strong><small>{{ number_format($upcomingViewingCount) }} upcoming visits</small></a>
    </div>
</section>
@endsection