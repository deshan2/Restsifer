@extends('tenant.layouts.app')

@section('title', 'Viewing Requests | Rentsifer')
@section('page-label', 'Viewing Requests')

@section('content')
    <section class="tenant-welcome tenant-viewings-welcome">
        <div>
            <span class="tenant-eyebrow">YOUR PROPERTY VISITS</span>
            <h1 class="tenant-page-title">Viewing requests</h1>
            <p>Manage your property visits, check appointment updates and keep track of upcoming viewings.</p>
        </div>

        <a href="{{ url('/properties') }}" class="tenant-primary-button">
            <span aria-hidden="true">+</span>
            Explore properties
        </a>
    </section>

    <section class="tenant-viewings-summary" aria-label="Viewing request summary">
        <article class="tenant-viewing-stat">
            <span class="tenant-viewing-stat-icon">T</span>
            <div><strong id="tenant-viewings-total">—</strong><span>Total requests</span></div>
        </article>
        <article class="tenant-viewing-stat">
            <span class="tenant-viewing-stat-icon is-pending">P</span>
            <div><strong id="tenant-viewings-pending">—</strong><span>Pending</span></div>
        </article>
        <article class="tenant-viewing-stat">
            <span class="tenant-viewing-stat-icon is-confirmed">C</span>
            <div><strong id="tenant-viewings-confirmed">—</strong><span>Confirmed</span></div>
        </article>
        <article class="tenant-viewing-stat">
            <span class="tenant-viewing-stat-icon is-completed">D</span>
            <div><strong id="tenant-viewings-completed">—</strong><span>Completed</span></div>
        </article>
    </section>

    <div id="tenant-viewings-alert" class="tenant-viewings-alert" role="status" aria-live="polite" hidden></div>

    <section class="tenant-viewings-section" aria-labelledby="tenant-viewings-heading">
        <div class="tenant-viewings-heading">
            <div>
                <span class="tenant-eyebrow">APPOINTMENT MANAGEMENT</span>
                <h2 id="tenant-viewings-heading">Your viewing schedule</h2>
                <p>Review the date, time and latest status of each property viewing request.</p>
            </div>

            <label class="tenant-viewings-filter-label" for="tenant-viewings-filter">
                Filter requests
                <select id="tenant-viewings-filter">
                    <option value="all">All requests</option>
                    <option value="pending">Pending</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="declined">Declined</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </label>
        </div>

        <div id="tenant-viewings-loading" class="tenant-saved-loading" role="status">
            <span class="tenant-spinner"></span>
            Loading your viewing requests...
        </div>

        <div id="tenant-viewings-list" class="tenant-viewings-list" aria-live="polite" hidden></div>

        <div id="tenant-viewings-empty" class="tenant-empty-state tenant-viewings-empty" hidden>
            <span class="tenant-viewings-empty-icon" aria-hidden="true">V</span>
            <strong id="tenant-viewings-empty-title">No viewing requests yet</strong>
            <span id="tenant-viewings-empty-message">When you request a property visit, your appointment details and updates will appear here.</span>
            <a href="{{ url('/properties') }}" class="tenant-primary-button">Explore properties</a>
        </div>

        <div id="tenant-viewings-error" class="tenant-error-state" hidden>
            Unable to load your viewing requests.
            <button type="button" id="tenant-viewings-retry" class="tenant-secondary-button">Try again</button>
        </div>

        <nav id="tenant-viewings-pagination" class="tenant-saved-pagination" aria-label="Viewing request pages" hidden>
            <button type="button" id="tenant-viewings-previous" class="tenant-secondary-button">Previous</button>
            <span id="tenant-viewings-pagination-info"></span>
            <button type="button" id="tenant-viewings-next" class="tenant-secondary-button">Next</button>
        </nav>
    </section>

    <dialog id="tenant-viewings-reschedule-dialog" class="tenant-viewings-dialog">
        <form id="tenant-viewings-reschedule-form" class="tenant-viewings-dialog-card">
            <div class="tenant-viewings-dialog-heading">
                <div>
                    <span class="tenant-eyebrow">CHANGE APPOINTMENT</span>
                    <h2>Reschedule viewing</h2>
                </div>
                <button type="button" class="tenant-viewings-dialog-close" data-close-reschedule aria-label="Close dialog">&times;</button>
            </div>
            <p>Choose a new future date and time. Your request will return to pending until the property team reviews it.</p>
            <label for="tenant-viewings-new-date">New date and time</label>
            <input type="datetime-local" id="tenant-viewings-new-date" required>
            <div id="tenant-viewings-reschedule-error" class="tenant-viewings-form-error" role="alert" hidden></div>
            <div class="tenant-viewings-dialog-actions">
                <button type="button" class="tenant-button tenant-button-secondary" data-close-reschedule>Keep current time</button>
                <button type="submit" id="tenant-viewings-reschedule-submit" class="tenant-button tenant-button-primary">Save new time</button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
    @vite('resources/js/tenant-viewing-requests.js')
@endpush