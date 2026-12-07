@extends('public.layouts.app')

@section('title', $property->title . ' | Rentsifer')

@section('content')
<section class="property-details-page">

    <div class="pd-breadcrumb">
        <a href="{{ route('properties.index') }}">Properties</a>
        <span>/</span>
        <span>{{ $property->title }}</span>
    </div>

    <div class="pd-heading">
        <div>
            <span class="pd-eyebrow">{{ $property->propertyType?->name ?? 'Rental property' }}</span>
            <h1>{{ $property->title }}</h1>
            <p class="pd-location">
                {{ $property->area?->area_name ? $property->area->area_name . ', ' : '' }}{{ $property->city?->city_name }}
            </p>
        </div>

        <div class="pd-price">
            <strong>{{ $property->currency }} {{ number_format((float) $property->rent, 2) }}</strong>
            <span>per {{ $property->rent_period }}</span>
        </div>
    </div>

    {{-- Photo gallery --}}
    <div class="pd-gallery">
        @if($property->images->isNotEmpty())
            <div class="pd-gallery-main">
                <img
                    src="{{ asset('storage/' . $property->images->first()->image_path) }}"
                    alt="{{ $property->images->first()->alt_text ?: $property->title }}">
            </div>

            @if($property->images->count() > 1)
                <div class="pd-gallery-thumbnails">
                    @foreach($property->images->skip(1)->take(4) as $image)
                        <div class="pd-gallery-thumbnail">
                            <img
                                src="{{ asset('storage/' . $image->image_path) }}"
                                alt="{{ $image->alt_text ?: $property->title }}"
                                loading="lazy">
                        </div>
                    @endforeach
                </div>
            @endif
        @else
            <div class="pd-gallery-empty">
                <span>PROPERTY GALLERY</span>
                <p>No property photos are available yet.</p>
            </div>
        @endif
    </div>

    <div class="pd-content-grid">

        <main class="pd-main-content">

            {{-- Property overview --}}
            <section class="pd-section">
                <div class="pd-section-heading">
                    <span class="pd-eyebrow">PROPERTY OVERVIEW</span>
                    <h2>About this place</h2>
                </div>

                <div class="pd-facts">
                    <div class="pd-fact">
                        <strong>{{ $property->bedrooms ?? '—' }}</strong>
                        <span>Bedrooms</span>
                    </div>
                    <div class="pd-fact">
                        <strong>{{ $property->bathrooms ?? '—' }}</strong>
                        <span>Bathrooms</span>
                    </div>
                    <div class="pd-fact">
                        <strong>
                            {{ $property->size ? number_format((float) $property->size) : '—' }}
                        </strong>
                        <span>{{ $property->size ? ($property->size_unit ?? 'Size') : 'Property size' }}</span>
                    </div>
                    <div class="pd-fact">
                        <strong>{{ $property->is_furnished ? 'Yes' : 'No' }}</strong>
                        <span>Furnished</span>
                    </div>
                </div>

                <div class="pd-description">
                    <h3>Description</h3>
                    <p>{{ $property->description ?: 'No description has been provided for this property.' }}</p>
                </div>
            </section>

            {{-- Amenities --}}
            <section class="pd-section">
                <div class="pd-section-heading">
                    <span class="pd-eyebrow">COMFORT & CONVENIENCE</span>
                    <h2>Features and amenities</h2>
                </div>

                @if($property->amenities->isNotEmpty())
                    <div class="pd-amenities">
                        @foreach($property->amenities as $amenity)
                            <span class="pd-amenity">{{ $amenity->name }}</span>
                        @endforeach
                    </div>
                @else
                    <p class="pd-muted">No additional amenities have been listed.</p>
                @endif
            </section>

            {{-- Property rules --}}
            <section class="pd-section">
                <div class="pd-section-heading">
                    <span class="pd-eyebrow">GOOD TO KNOW</span>
                    <h2>Property rules</h2>
                </div>

                @if($property->rules)
                    <div class="pd-rules">{!! nl2br(e($property->rules)) !!}</div>
                @else
                    <p class="pd-muted">No specific property rules have been provided.</p>
                @endif
            </section>

            {{-- Availability and payment --}}
            <section class="pd-section">
                <div class="pd-section-heading">
                    <span class="pd-eyebrow">RENTAL INFORMATION</span>
                    <h2>Availability and costs</h2>
                </div>

                <div class="pd-information-list">
                    <div>
                        <span>Monthly / rental amount</span>
                        <strong>{{ $property->currency }} {{ number_format((float) $property->rent, 2) }} / {{ $property->rent_period }}</strong>
                    </div>
                    <div>
                        <span>Security deposit</span>
                        <strong>
                            {{ $property->deposit !== null
                                ? $property->currency . ' ' . number_format((float) $property->deposit, 2)
                                : 'Not specified' }}
                        </strong>
                    </div>
                    <div>
                        <span>Available from</span>
                        <strong>{{ $property->available_from?->format('d M Y') ?? 'Contact the owner' }}</strong>
                    </div>
                </div>
            </section>

            {{-- Enquiry --}}
            <section class="pd-section pd-action-section" id="property-enquiry">
                <div class="pd-section-heading">
                    <span class="pd-eyebrow">GET IN TOUCH</span>
                    <h2>Send an enquiry</h2>
                    <p>Have a question about this property? Contact the listing owner through Rentsifer.</p>
                </div>

                @auth
                    <form class="pd-action-form" data-property-action="enquiry"
                          method="POST"
                          action="{{ url('/api/properties/' . $property->id . '/enquiries') }}">
                        @csrf
                        <label for="pd-enquiry-message">Your message</label>
                        <textarea id="pd-enquiry-message" name="message" rows="5"
                                  minlength="10" maxlength="5000" required
                                  placeholder="Tell the owner what you would like to know..."></textarea>
                        <button type="submit" class="pd-primary-button">Send enquiry</button>
                        <p class="pd-form-feedback" aria-live="polite"></p>
                    </form>
                @else
                    <p class="pd-login-notice">
                        Please <a href="{{ route('login') }}">sign in</a> to send an enquiry.
                    </p>
                @endauth
            </section>

            {{-- Viewing request --}}
            <section class="pd-section pd-action-section" id="property-viewing">
                <div class="pd-section-heading">
                    <span class="pd-eyebrow">SEE IT IN PERSON</span>
                    <h2>Request a viewing</h2>
                    <p>Choose a suitable date and time to request a property viewing.</p>
                </div>

                @auth
                    <form class="pd-action-form" data-property-action="viewing"
                          method="POST"
                          action="{{ url('/api/properties/' . $property->id . '/viewing-requests') }}">
                        @csrf
                        <label for="pd-viewing-date">Preferred date and time</label>
                        <input id="pd-viewing-date" type="datetime-local"
                               name="requested_at" required>

                        <label for="pd-viewing-notes">Additional notes (optional)</label>
                        <textarea id="pd-viewing-notes" name="notes" rows="3"
                                  maxlength="2000"
                                  placeholder="Any preferred arrangements?"></textarea>

                        <button type="submit" class="pd-primary-button">Request viewing</button>
                        <p class="pd-form-feedback" aria-live="polite"></p>
                    </form>
                @else
                    <p class="pd-login-notice">
                        Please <a href="{{ route('login') }}">sign in</a> to request a viewing.
                    </p>
                @endauth
            </section>

            {{-- Report listing --}}
            <section class="pd-section pd-report-section">
                <div>
                    <span class="pd-eyebrow">COMMUNITY SAFETY</span>
                    <h2>Something not right?</h2>
                    <p>Report this listing if you believe it contains misleading or inappropriate information.</p>
                </div>

                @auth
                    <form class="pd-action-form" data-property-action="report"
                          method="POST" action="{{ url('/api/reports') }}">
                        @csrf
                        <input type="hidden" name="property_id" value="{{ $property->id }}">

                        <label for="pd-report-category">Reason</label>
                        <select id="pd-report-category" name="category" required>
                            <option value="">Select a reason</option>
                            <option value="fraud">Fraud</option>
                            <option value="scam">Scam</option>
                            <option value="misleading_information">Misleading information</option>
                            <option value="inappropriate_content">Inappropriate content</option>
                            <option value="harassment">Harassment</option>
                            <option value="duplicate_listing">Duplicate listing</option>
                            <option value="suspicious_activity">Suspicious activity</option>
                            <option value="other">Other</option>
                        </select>

                        <label for="pd-report-reason">Details</label>
                        <textarea id="pd-report-reason" name="reason" rows="3"
                                  minlength="10" maxlength="255" required
                                  placeholder="Explain why you are reporting this listing..."></textarea>

                        <button type="submit" class="pd-report-button">Submit report</button>
                        <p class="pd-form-feedback" aria-live="polite"></p>
                    </form>
                @else
                    <p class="pd-login-notice">
                        Please <a href="{{ route('login') }}">sign in</a> to report this listing.
                    </p>
                @endauth
            </section>
        </main>

        {{-- Owner and agent --}}
        <aside class="pd-sidebar">
            <div class="pd-contact-card">
                <span class="pd-eyebrow">LISTING CONTACT</span>
                <h2>Managed by</h2>

                @if($property->agent)
                    <div class="pd-contact-person">
                        <div class="pd-avatar">{{ strtoupper(substr($property->agent->name, 0, 1)) }}</div>
                        <div>
                            <strong>{{ $property->agent->name }}</strong>
                            <span>Assigned agent</span>
                        </div>
                    </div>
                @endif

                @if($property->owner)
                    <div class="pd-contact-person">
                        <div class="pd-avatar">{{ strtoupper(substr($property->owner->name, 0, 1)) }}</div>
                        <div>
                            <strong>{{ $property->owner->name }}</strong>
                            <span>Property owner</span>
                        </div>
                    </div>
                @endif

                <p class="pd-muted">Contact details are protected. Send an enquiry or request a viewing through Rentsifer.</p>

                <a href="#property-enquiry" class="pd-primary-button pd-sidebar-button">Contact listing owner</a>
                <a href="#property-viewing" class="pd-secondary-button">Request a viewing</a>
            </div>

            <div class="pd-safety-note">
                <strong>Stay safe when renting</strong>
                <p>Verify property details and arrangements before making payments or sharing sensitive information.</p>
            </div>
        </aside>

    </div>

    <div class="pd-back-link">
        <a href="{{ route('properties.index') }}">← Back to all properties</a>
    </div>

</section>
@endsection