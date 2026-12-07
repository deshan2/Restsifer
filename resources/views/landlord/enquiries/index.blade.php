@extends('landlord.layouts.app')

@section('content')
@php
    $groupedEnquiries = $enquiries->getCollection()->groupBy(
        fn ($enquiry) => $enquiry->property?->id ?? 0
    );
@endphp

<div class="lenq-page">
    <header class="lenq-header">
        <div>
            <span class="lenq-eyebrow">RENTER COMMUNICATION</span>
            <h1>Listing enquiries</h1>
            <p>Manage and keep track of people interested in your properties.</p>
        </div>
        <div class="lenq-header-meta">
            <span class="lenq-live-dot"></span>
            <span>24-hour response window</span>
        </div>
    </header>

    <section class="lenq-stats" aria-label="Enquiry summary">
        <article class="lenq-stat lenq-stat-total">
            <span class="lenq-stat-label">All enquiries</span>
            <strong>{{ number_format($counts['total']) }}</strong>
            <small>Across your listings</small>
        </article>
        <article class="lenq-stat">
            <span class="lenq-stat-label">Awaiting reply</span>
            <strong>{{ number_format($counts['pending']) }}</strong>
            <small>Need your attention</small>
        </article>
        <article class="lenq-stat">
            <span class="lenq-stat-label">Responded</span>
            <strong>{{ number_format($counts['responded']) }}</strong>
            <small>Conversation started</small>
        </article>
        <article class="lenq-stat">
            <span class="lenq-stat-label">Closed</span>
            <strong>{{ number_format($counts['closed']) }}</strong>
            <small>Completed conversations</small>
        </article>
    </section>

    <section class="lenq-toolbar">
        <form method="GET" action="{{ route('landlord.enquiries.index') }}" class="lenq-filter-form">
            <label class="lenq-search">
                <span aria-hidden="true">⌕</span>
                <input
                    type="search"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Search renter, listing or message..."
                    aria-label="Search enquiries"
                >
            </label>

            <label class="lenq-filter-field">
                <span>Status</span>
                <select name="status">
                    <option value="">All statuses</option>
                    <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>Awaiting reply</option>
                    <option value="responded" @selected(($filters['status'] ?? '') === 'responded')>Responded</option>
                    <option value="closed" @selected(($filters['status'] ?? '') === 'closed')>Closed</option>
                </select>
            </label>

            <label class="lenq-filter-field">
                <span>Property</span>
                <select name="property_id">
                    <option value="">All listings</option>
                    @foreach($properties as $property)
                        <option value="{{ $property->id }}" @selected((string)($filters['property_id'] ?? '') === (string)$property->id)>
                            {{ $property->title }}
                        </option>
                    @endforeach
                </select>
            </label>

            <button type="submit" class="lenq-filter-button">Apply filters</button>
            @if(!empty($filters['search']) || !empty($filters['status']) || !empty($filters['property_id']))
                <a href="{{ route('landlord.enquiries.index') }}" class="lenq-reset-button">Reset</a>
            @endif
        </form>
        <div class="lenq-result-count">
            Showing <strong>{{ $enquiries->firstItem() ?? 0 }}–{{ $enquiries->lastItem() ?? 0 }}</strong>
            of <strong>{{ number_format($enquiries->total()) }}</strong> enquiries
        </div>
    </section>

    <section class="lenq-results">
        @forelse($groupedEnquiries as $propertyId => $propertyEnquiries)
            @php
                $listing = $propertyEnquiries->first()->property;
                $pendingCount = $propertyEnquiries->where('status', 'pending')->count();
            @endphp

            <article class="lenq-listing-group">
                <header class="lenq-listing-heading">
                    <div class="lenq-listing-icon" aria-hidden="true">⌂</div>
                    <div class="lenq-listing-title">
                        <span>PROPERTY LISTING</span>
                        <h2>{{ $listing?->title ?? 'Property listing unavailable' }}</h2>
                        <small>{{ $propertyEnquiries->count() }} {{ \Illuminate\Support\Str::plural('enquiry', $propertyEnquiries->count()) }}</small>
                    </div>
                    @if($pendingCount > 0)
                        <span class="lenq-group-pending">{{ $pendingCount }} awaiting reply</span>
                    @endif
                </header>

                <div class="lenq-table-wrap">
                    <table class="lenq-table">
                        <thead>
                            <tr>
                                <th>Renter</th>
                                <th>Enquiry date</th>
                                <th>Status</th>
                                <th>Response deadline</th>
                                <th>Last activity</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($propertyEnquiries as $enquiry)
                                @php
                                    $deadline = $enquiry->created_at?->copy()->addHours(24);
                                    $lastActivity = $enquiry->messages_max_sent_at
                                        ? \Illuminate\Support\Carbon::parse($enquiry->messages_max_sent_at)
                                        : $enquiry->created_at;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="lenq-renter">
                                            <span class="lenq-avatar">{{ strtoupper(substr($enquiry->tenant?->name ?? 'R', 0, 1)) }}</span>
                                            <div>
                                                <strong>{{ $enquiry->tenant?->name ?? 'Renter' }}</strong>
                                                <small>Enquiry #{{ $enquiry->id }}</small>
                                                <a href="{{ route('landlord.enquiries.show', $enquiry) }}" class="lenq-detail-link">View enquiry details <span aria-hidden="true">→</span></a>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="lenq-date">{{ $enquiry->created_at?->format('d M Y') ?? '—' }}</span>
                                        <small class="lenq-subdate">{{ $enquiry->created_at?->format('h:i A') ?? '' }}</small>
                                    </td>
                                    <td>
                                        <span class="lenq-status lenq-status-{{ $enquiry->status }}">
                                            <i></i>
                                            @if($enquiry->status === 'pending')
                                                Awaiting reply
                                            @elseif($enquiry->status === 'responded')
                                                Responded
                                            @else
                                                Closed
                                            @endif
                                        </span>
                                    </td>
                                    <td>
                                        @if($enquiry->status === 'pending' && $deadline)
                                            @if($deadline->isPast())
                                                <span class="lenq-deadline lenq-overdue">Overdue</span>
                                                <small class="lenq-subdate">{{ $deadline->diffForHumans() }}</small>
                                            @else
                                                <span class="lenq-deadline lenq-ontrack">Due {{ $deadline->diffForHumans() }}</span>
                                                <small class="lenq-subdate">{{ $deadline->format('d M, h:i A') }}</small>
                                            @endif
                                        @elseif($enquiry->status === 'responded')
                                            <span class="lenq-deadline lenq-complete">Response sent</span>
                                            <small class="lenq-subdate">
                                                @if($lastActivity && $deadline)
                                                    {{ $lastActivity->lte($deadline) ? 'Within 24 hours' : 'After 24 hours' }}
                                                @else
                                                    —
                                                @endif
                                            </small>
                                        @else
                                            <span class="lenq-deadline lenq-neutral">No response due</span>
                                            <small class="lenq-subdate">Enquiry closed</small>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="lenq-date">{{ $lastActivity?->diffForHumans() ?? '—' }}</span>
                                        <small class="lenq-subdate">{{ $lastActivity?->format('d M Y, h:i A') ?? '' }}</small>
                                    </td>
                                </tr>
                                <tr class="lenq-message-row">
                                    <td colspan="5">
                                        <p>{{ \Illuminate\Support\Str::limit($enquiry->message, 220) }}</p>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </article>
        @empty
            <div class="lenq-empty">
                <span class="lenq-empty-icon">✉</span>
                <h2>No enquiries found</h2>
                @if(!empty($filters['search']) || !empty($filters['status']) || !empty($filters['property_id']))
                    <p>Try changing your search or filters to find other enquiries.</p>
                    <a href="{{ route('landlord.enquiries.index') }}">Clear all filters</a>
                @else
                    <p>When renters enquire about your properties, their messages will appear here.</p>
                @endif
            </div>
        @endforelse
    </section>

    @if($enquiries->hasPages())
        <nav class="lenq-pagination" aria-label="Enquiry pages">
            {{ $enquiries->links() }}
        </nav>
    @endif
</div>
@endsection