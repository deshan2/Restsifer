@extends('tenant.layouts.app')

@section('title', 'Notifications | Rentsifer')
@section('page-label', 'Notifications')

@section('content')
    <section class="tenant-welcome tn-welcome">
        <div>
            <span class="tenant-eyebrow">YOUR PERSONAL INBOX</span>
            <h1 class="tenant-page-title">Notifications</h1>
            <p>Stay up to date with your property activity, conversations and account updates.</p>
        </div>

        <div class="tn-header-actions">
            <span class="tn-live-indicator"><i></i> Live updates</span>
            <button type="button" class="tn-mark-all" id="tn-mark-all" disabled>
                <span aria-hidden="true">✓</span> Mark all as read
            </button>
        </div>
    </section>

    <section class="tn-overview" aria-label="Notification overview">
        <article class="tn-overview-card tn-overview-total">
            <span class="tn-overview-icon" aria-hidden="true">▤</span>
            <div><strong id="tn-total">—</strong><span>Total notifications</span></div>
        </article>
        <article class="tn-overview-card tn-overview-unread">
            <span class="tn-overview-icon" aria-hidden="true">●</span>
            <div><strong id="tn-unread">—</strong><span>Unread updates</span></div>
        </article>
        <article class="tn-overview-card tn-overview-read">
            <span class="tn-overview-icon" aria-hidden="true">✓</span>
            <div><strong id="tn-read">—</strong><span>Already read</span></div>
        </article>
    </section>

    <div id="tn-alert" class="tn-alert" role="status" aria-live="polite" hidden></div>

    <section class="tn-inbox" aria-labelledby="tn-inbox-title">
        <header class="tn-inbox-header">
            <div>
                <span class="tenant-eyebrow">ACTIVITY CENTRE</span>
                <h2 id="tn-inbox-title">Your updates</h2>
                <p>Important messages and activity from your Rentsifer account.</p>
            </div>
            <span class="tn-inbox-count" id="tn-inbox-count">0 updates</span>
        </header>

        <div class="tn-toolbar">
            <div class="tn-filters" role="group" aria-label="Filter notifications">
                <button type="button" class="tn-filter is-active" data-filter="all" aria-pressed="true">All <span id="tn-filter-all">0</span></button>
                <button type="button" class="tn-filter" data-filter="unread" aria-pressed="false">Unread <span id="tn-filter-unread">0</span></button>
                <button type="button" class="tn-filter" data-filter="read" aria-pressed="false">Read <span id="tn-filter-read">0</span></button>
            </div>
            <span class="tn-sort-label">Newest first</span>
        </div>

        <div id="tn-loading" class="tn-loading" role="status">
            <span class="tenant-spinner"></span>
            <span>Loading your notifications...</span>
        </div>

        <div id="tn-list" class="tn-list" aria-live="polite" hidden></div>

        <div id="tn-empty" class="tn-empty" hidden>
            <span class="tn-empty-icon" aria-hidden="true">✧</span>
            <h3 id="tn-empty-title">You're all caught up</h3>
            <p id="tn-empty-copy">There are no notifications to show right now. New updates will appear here.</p>
        </div>

        <div id="tn-error" class="tn-error" role="alert" hidden>
            <strong>We couldn't load your notifications.</strong>
            <p>Please check your connection and try again.</p>
            <button type="button" id="tn-retry">Try again</button>
        </div>

        <footer id="tn-pagination" class="tn-pagination" hidden>
            <span id="tn-page-info">Page 1</span>
            <div>
                <button type="button" id="tn-prev" disabled>Previous</button>
                <button type="button" id="tn-next" disabled>Next</button>
            </div>
        </footer>
    </section>
@endsection

@push('scripts')
    @vite('resources/js/tenant-notifications.js')
@endpush