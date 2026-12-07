@extends('landlord.layouts.app')

@section('title', 'Enquiry Details | Rentsifer')
@section('page-label', 'Enquiry Details')

@section('content')
@php
    $preferences = $contactPreferences ?? [];
    $isBlocked = $userBlock !== null;
@endphp

<div
    class="led-page"
    id="landlord-enquiry-details"
    data-enquiry-id="{{ $enquiry->id }}" data-current-user="{{ $user->name }}"
    data-message-url="{{ url('/api/enquiries/' . $enquiry->id . '/messages') }}"
    data-close-url="{{ url('/api/enquiries/' . $enquiry->id . '/close') }}"
    data-report-url="{{ url('/api/reports') }}"
    data-block-url="{{ route('landlord.enquiries.block', $enquiry) }}"
    data-unblock-url="{{ route('landlord.enquiries.unblock', $enquiry) }}"
    data-invitation-url="{{ route('landlord.enquiries.viewing-invitation', $enquiry) }}"
    data-csrf="{{ csrf_token() }}"
>
    <header class="led-header">
        <div>
            <a href="{{ route('landlord.enquiries.index') }}" class="led-back-link">
                <span aria-hidden="true">←</span> Back to listing enquiries
            </a>
            <span class="landlord-eyebrow">RENTER COMMUNICATION / ENQUIRY #{{ $enquiry->id }}</span>
            <h1>Enquiry details</h1>
            <p>Review the renter's message, manage the conversation and coordinate the next steps.</p>
        </div>

        <div class="led-header-actions">
            <span class="led-status led-status-{{ $enquiry->status }}">
                {{ ucfirst($enquiry->status) }}
            </span>
            @if($enquiry->status !== 'closed')
                <button type="button" class="led-button led-button-danger" id="led-close-enquiry">
                    Close enquiry
                </button>
            @endif
        </div>
    </header>

    <div class="led-feedback" id="led-feedback" role="status" aria-live="polite" hidden></div>

    <div class="led-main-grid">
        <main class="led-primary">
            <section class="landlord-panel led-panel">
                <div class="led-section-heading">
                    <div>
                        <span class="landlord-eyebrow">PROPERTY INTEREST</span>
                        <h2>Listing information</h2>
                    </div>
                    <span class="led-reference">#{{ $enquiry->id }}</span>
                </div>

                <div class="led-property-card">
                    <div class="led-property-icon" aria-hidden="true">⌂</div>
                    <div>
                        <span class="led-muted-label">Enquiry about</span>
                        <h3>{{ $enquiry->property?->title ?? 'Property listing' }}</h3>
                        <p>Received {{ $enquiry->created_at?->format('d M Y, h:i A') ?? 'Date unavailable' }}</p>
                    </div>
                </div>

                <div class="led-original-message">
                    <div class="led-message-heading">
                        <div class="led-renter-avatar">
                            {{ strtoupper(substr($enquiry->tenant?->name ?? 'R', 0, 1)) }}
                        </div>
                        <div>
                            <strong>{{ $enquiry->tenant?->name ?? 'Renter' }}</strong>
                            <small>Original enquiry</small>
                        </div>
                    </div>
                    <p>{{ $enquiry->message }}</p>
                </div>
            </section>

            <section class="landlord-panel led-panel" id="led-conversation">
                <div class="led-section-heading">
                    <div>
                        <span class="landlord-eyebrow">DIRECT COMMUNICATION</span>
                        <h2>Conversation</h2>
                        <p>Messages exchanged about this property enquiry.</p>
                    </div>
                    <span class="led-count">{{ $enquiry->messages->count() }} replies</span>
                </div>

                <div class="led-message-list" id="led-message-list">
                    <article class="led-message led-message-renter">
                        <div class="led-message-meta">
                            <strong>{{ $enquiry->tenant?->name ?? 'Renter' }}</strong>
                            <time>{{ $enquiry->created_at?->format('d M Y, h:i A') }}</time>
                        </div>
                        <p>{{ $enquiry->message }}</p>
                        <span class="led-message-origin">Original enquiry</span>
                    </article>

                    @foreach($enquiry->messages as $message)
                        <article class="led-message {{ (int) $message->sender_id === (int) $user->id ? 'led-message-owner' : 'led-message-renter' }}">
                            <div class="led-message-meta">
                                <strong>{{ $message->sender?->name ?? 'Participant' }}</strong>
                                <time>{{ $message->sent_at?->format('d M Y, h:i A') }}</time>
                            </div>
                            <p>{{ $message->message_text }}</p>
                        </article>
                    @endforeach
                </div>

                @if($enquiry->status !== 'closed' && !$isBlocked)
                    <form id="led-reply-form" class="led-reply-form">
                        @csrf
                        <label for="led-reply-message">Your reply</label>
                        <textarea
                            id="led-reply-message"
                            name="message_text"
                            rows="4"
                            maxlength="5000"
                            placeholder="Write a helpful response to the renter..."
                            required
                        ></textarea>
                        <div class="led-form-footer">
                            <small>Maximum 5,000 characters</small>
                            <button type="submit" class="led-button led-button-primary">Send reply</button>
                        </div>
                    </form>
                @elseif($isBlocked)
                    <div class="led-notice led-notice-warning">
                        Messaging is disabled because this renter is blocked. Unblock the renter to resume communication.
                    </div>
                @else
                    <div class="led-notice">This enquiry is closed. No further replies can be sent.</div>
                @endif
            </section>

            <section class="landlord-panel led-panel">
                <div class="led-section-heading">
                    <div>
                        <span class="landlord-eyebrow">PROPERTY VISIT</span>
                        <h2>Viewing invitations</h2>
                        <p>Invite this renter to visit your property.</p>
                    </div>
                </div>

                @if($enquiry->status !== 'closed' && !$isBlocked)
                    <form id="led-viewing-form" class="led-action-form">
                        @csrf
                        <div class="led-form-grid">
                            <label class="led-field">
                                <span>Proposed date and time</span>
                                <input type="datetime-local" name="requested_at" required>
                            </label>
                            <label class="led-field led-field-wide">
                                <span>Additional instructions</span>
                                <textarea name="notes" rows="3" maxlength="2000" placeholder="Meeting point, directions or other details..."></textarea>
                            </label>
                        </div>
                        <div class="led-form-footer">
                            <span class="led-helper">The renter will receive an invitation to accept or decline.</span>
                            <button type="submit" class="led-button led-button-primary">Send viewing invitation</button>
                        </div>
                    </form>
                @else
                    <div class="led-notice">
                        Viewing invitations are unavailable for this enquiry.
                    </div>
                @endif

                <div class="led-viewing-history">
                    <h3>Invitation history</h3>
                    @forelse($viewings as $viewing)
                        <article class="led-viewing-item">
                            <div>
                                <strong>{{ $viewing->requested_at?->format('d M Y, h:i A') ?? 'Date unavailable' }}</strong>
                                <small>
                                    {{ $viewing->initiated_by === 'landlord' ? 'Landlord invitation' : 'Renter request' }}
                                </small>
                                @if($viewing->notes)
                                    <p>{{ $viewing->notes }}</p>
                                @endif
                            </div>
                            <span class="led-viewing-status led-viewing-{{ $viewing->status }}">
                                {{ ucfirst($viewing->status) }}
                            </span>
                        </article>
                    @empty
                        <p class="led-empty-text">No viewing requests or invitations yet.</p>
                    @endforelse
                </div>
            </section>
        </main>

        <aside class="led-sidebar">
            <section class="landlord-panel led-panel">
                <span class="landlord-eyebrow">RENTER PROFILE</span>
                <div class="led-profile">
                    <div class="led-profile-avatar">
                        {{ strtoupper(substr($enquiry->tenant?->name ?? 'R', 0, 1)) }}
                    </div>
                    <h2>{{ $enquiry->tenant?->name ?? 'Renter' }}</h2>
                    <p>Enquiry participant</p>
                </div>

                <div class="led-divider"></div>

                <h3 class="led-subheading">Contact preferences</h3>
                <p class="led-muted-copy">Preferred communication methods selected by the renter.</p>

                <div class="led-preference-list">
                    <div>
                        <span>Email</span>
                        <strong class="{{ ($preferences['email'] ?? false) ? 'led-preference-enabled' : 'led-preference-disabled' }}">
                            {{ ($preferences['email'] ?? false) ? 'Preferred' : 'Not selected' }}
                        </strong>
                    </div>
                    <div>
                        <span>SMS</span>
                        <strong class="{{ ($preferences['sms'] ?? false) ? 'led-preference-enabled' : 'led-preference-disabled' }}">
                            {{ ($preferences['sms'] ?? false) ? 'Preferred' : 'Not selected' }}
                        </strong>
                    </div>
                    <div>
                        <span>In-app</span>
                        <strong class="{{ ($preferences['in_app'] ?? false) ? 'led-preference-enabled' : 'led-preference-disabled' }}">
                            {{ ($preferences['in_app'] ?? false) ? 'Preferred' : 'Not selected' }}
                        </strong>
                    </div>
                </div>
            </section>

            <section class="landlord-panel led-panel">
                <span class="landlord-eyebrow">SAFETY & MODERATION</span>
                <h2>Renter controls</h2>
                <p class="led-muted-copy">Report suspicious activity or block this renter if necessary.</p>

                @if($isBlocked)
                    <div class="led-notice led-notice-warning">
                        This renter is currently blocked. New messages and viewing invitations are disabled.
                    </div>
                    <button type="button" class="led-button led-button-secondary led-full-button" id="led-unblock">
                        Unblock renter
                    </button>
                @else
                    <button type="button" class="led-button led-button-danger led-full-button" id="led-block">
                        Block renter
                    </button>
                @endif

                <div class="led-divider"></div>

                <button type="button" class="led-report-toggle" id="led-report-toggle" aria-expanded="false">
                    Report this enquiry <span aria-hidden="true">＋</span>
                </button>

                <form id="led-report-form" class="led-report-form" hidden>
                    @csrf
                    <label class="led-field">
                        <span>Report category</span>
                        <select name="category" required>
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
                    </label>
                    <label class="led-field">
                        <span>Additional details</span>
                        <textarea name="reason" rows="4" minlength="10" maxlength="255" placeholder="Explain the concern (10–255 characters)..." required></textarea>
                    </label>
                    <button type="submit" class="led-button led-button-danger led-full-button">Submit report</button>
                </form>
            </section>

            <section class="led-response-note">
                <span aria-hidden="true">◷</span>
                <div>
                    <strong>Response reminder</strong>
                    <p>Landlord response target is within 24 hours of receiving an enquiry.</p>
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection