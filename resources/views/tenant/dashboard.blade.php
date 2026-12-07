@extends('tenant.layouts.app')

@section('title', 'Dashboard | Rentsifer')
@section('page-label', 'Dashboard')

@section('content')
    <section class="tenant-welcome">
        <div>
            <span class="tenant-eyebrow">YOUR RENTAL SPACE</span>
            <h1 class="tenant-welcome-title">
                <span class="tenant-welcome-avatar">
                    @if($user->profile?->photo_path)
                        <img src="{{ asset('storage/' . $user->profile->photo_path) }}" alt="{{ $user->name }} profile photo">
                    @else
                        {{ strtoupper(substr($user->name ?? 'T', 0, 1)) }}
                    @endif
                </span>
                <span>Welcome back, {{ $user->name }}</span>
            </h1>
            <p>Here is what is happening with your rental journey.</p>
        </div>

        <a href="{{ url('/properties') }}" class="tenant-primary-button">
            <span aria-hidden="true">＋</span>
            Explore properties
        </a>
    </section>

    <div class="tenant-dashboard-alert" id="tenant-dashboard-alert" role="status" hidden></div>

    <section class="tenant-stat-grid" aria-label="Account overview">
        <article class="tenant-stat-card">
            <div class="tenant-stat-top">
                <span class="tenant-stat-icon saved">♡</span>
                <span class="tenant-stat-caption">YOUR COLLECTION</span>
            </div>
            <strong class="tenant-stat-value" id="tenant-saved-count">—</strong>
            <span class="tenant-stat-label">Saved properties</span>
            <a href="{{ url('/properties') }}" class="tenant-stat-link">Explore homes <span>→</span></a>
        </article>

        <article class="tenant-stat-card">
            <div class="tenant-stat-top">
                <span class="tenant-stat-icon enquiries">▤</span>
                <span class="tenant-stat-caption">CONVERSATIONS</span>
            </div>
            <strong class="tenant-stat-value" id="tenant-enquiry-count">—</strong>
            <span class="tenant-stat-label">Open enquiries</span>
            <span class="tenant-stat-footnote">Awaiting or continuing a response</span>
        </article>

        <article class="tenant-stat-card">
            <div class="tenant-stat-top">
                <span class="tenant-stat-icon viewings">◷</span>
                <span class="tenant-stat-caption">YOUR SCHEDULE</span>
            </div>
            <strong class="tenant-stat-value" id="tenant-viewing-count">—</strong>
            <span class="tenant-stat-label">Upcoming viewings</span>
            <span class="tenant-stat-footnote">Pending or confirmed appointments</span>
        </article>

        <article class="tenant-stat-card">
            <div class="tenant-stat-top">
                <span class="tenant-stat-icon notifications">♧</span>
                <span class="tenant-stat-caption">UPDATES</span>
            </div>
            <strong class="tenant-stat-value" id="tenant-notification-count">—</strong>
            <span class="tenant-stat-label">Unread notifications</span>
            <span class="tenant-stat-footnote">Updates about your account</span>
        </article>
    </section>

    <section class="tenant-dashboard-grid">
        <article class="tenant-panel tenant-panel-main">
            <div class="tenant-panel-heading">
                <div>
                    <span class="tenant-eyebrow">KEEP TRACK</span>
                    <h2>Recent enquiries</h2>
                    <p>Your latest conversations with property owners and agents.</p>
                </div>
                <span class="tenant-panel-symbol">▤</span>
            </div>
            <div id="tenant-recent-enquiries" class="tenant-activity-list" aria-live="polite">
                <div class="tenant-loading"><span class="tenant-spinner"></span> Loading enquiries...</div>
            </div>
        </article>

        <article class="tenant-panel tenant-panel-side">
            <div class="tenant-panel-heading">
                <div>
                    <span class="tenant-eyebrow">WHAT'S NEXT</span>
                    <h2>Upcoming viewings</h2>
                    <p>Your scheduled property visits.</p>
                </div>
                <span class="tenant-panel-symbol">◷</span>
            </div>
            <div id="tenant-upcoming-viewings" class="tenant-viewing-list" aria-live="polite">
                <div class="tenant-loading"><span class="tenant-spinner"></span> Loading viewings...</div>
            </div>
        </article>
    </section>

    <section class="tenant-bottom-grid">
        <article class="tenant-panel tenant-quick-panel">
            <div class="tenant-panel-heading">
                <div>
                    <span class="tenant-eyebrow">GET STARTED</span>
                    <h2>Find your next home</h2>
                    <p>Explore available places and save the ones you love.</p>
                </div>
            </div>
            <a href="{{ url('/properties') }}" class="tenant-discovery-link">
                <span class="tenant-discovery-icon">⌕</span>
                <span>
                    <strong>Browse available properties</strong>
                    <small>Discover places that match your needs</small>
                </span>
                <span class="tenant-discovery-arrow">→</span>
            </a>
            <div class="tenant-discovery-note">
                <span>✦</span>
                Your saved properties and conversations will appear here as you use Rentsifer.
            </div>
        </article>

        <article class="tenant-panel tenant-notification-panel">
            <div class="tenant-panel-heading">
                <div>
                    <span class="tenant-eyebrow">STAY INFORMED</span>
                    <h2>Latest updates</h2>
                    <p>Recent notifications from your account.</p>
                </div>
            </div>
            <div id="tenant-recent-notifications" class="tenant-notification-list" aria-live="polite">
                <div class="tenant-loading"><span class="tenant-spinner"></span> Loading updates...</div>
            </div>
        </article>
    </section>
@endsection