@extends('tenant.layouts.app')

@section('title', 'My Enquiries | Rentsifer')
@section('page-label', 'My Enquiries')

@section('content')
    <section class="tenant-welcome tenant-enquiries-welcome">
        <div>
            <span class="tenant-eyebrow">YOUR CONVERSATIONS</span>
            <h1 class="tenant-page-title">My enquiries</h1>
            <p>Keep track of your property enquiries and stay connected with property owners and agents.</p>
        </div>

        <a href="{{ url('/properties') }}" class="tenant-primary-button">
            <span aria-hidden="true">+</span>
            Explore properties
        </a>
    </section>

    <section class="tenant-enquiries-summary" aria-label="Enquiry summary">
        <article class="tenant-enquiry-stat">
            <span class="tenant-enquiry-stat-icon">E</span>
            <div>
                <strong id="tenant-enquiries-total">—</strong>
                <span>Total enquiries</span>
            </div>
        </article>

        <article class="tenant-enquiry-stat">
            <span class="tenant-enquiry-stat-icon is-new">N</span>
            <div>
                <strong id="tenant-enquiries-open">—</strong>
                <span>Awaiting replies</span>
            </div>
        </article>

        <article class="tenant-enquiry-stat">
            <span class="tenant-enquiry-stat-icon is-replied">R</span>
            <div>
                <strong id="tenant-enquiries-replied">—</strong>
                <span>Replied</span>
            </div>
        </article>

        <article class="tenant-enquiry-stat">
            <span class="tenant-enquiry-stat-icon is-closed">C</span>
            <div>
                <strong id="tenant-enquiries-closed">—</strong>
                <span>Closed</span>
            </div>
        </article>
    </section>

    <div id="tenant-enquiries-alert" class="tenant-enquiries-alert" role="status" aria-live="polite" hidden></div>

    <section class="tenant-enquiries-section" aria-labelledby="tenant-enquiries-heading">
        <div class="tenant-enquiries-section-heading">
            <div>
                <span class="tenant-eyebrow">PROPERTY COMMUNICATION</span>
                <h2 id="tenant-enquiries-heading">Your enquiry history</h2>
                <p>View the properties you have contacted and their latest activity.</p>
            </div>

            <label class="tenant-enquiries-filter-label" for="tenant-enquiries-filter">
                Filter enquiries
                <select id="tenant-enquiries-filter">
                    <option value="all">All enquiries</option>
                    <option value="pending">New</option>
                    <option value="responded">Replied</option>
                    <option value="closed">Closed</option>
                    <option value="viewing_requested">Viewing requested</option>
                </select>
            </label>
        </div>

        <div id="tenant-enquiries-loading" class="tenant-saved-loading" role="status">
            <span class="tenant-spinner"></span>
            Loading your enquiries...
        </div>

        <div id="tenant-enquiries-list" class="tenant-enquiries-list" aria-live="polite" hidden></div>

        <div id="tenant-enquiries-empty" class="tenant-empty-state tenant-enquiries-empty" hidden>
            <span class="tenant-enquiries-empty-icon" aria-hidden="true">E</span>
            <strong id="tenant-enquiries-empty-title">No enquiries yet</strong>
            <span id="tenant-enquiries-empty-message">When you contact an owner or agent about a property, your conversations will appear here.</span>
            <a href="{{ url('/properties') }}" class="tenant-primary-button">Explore properties</a>
        </div>

        <div id="tenant-enquiries-error" class="tenant-error-state tenant-enquiries-error" hidden>
            Unable to load your enquiries. Please try again.
            <button type="button" id="tenant-enquiries-retry" class="tenant-secondary-button">Try again</button>
        </div>

        <nav id="tenant-enquiries-pagination" class="tenant-saved-pagination" aria-label="Enquiry pages" hidden>
            <button type="button" id="tenant-enquiries-previous" class="tenant-secondary-button">Previous</button>
            <span id="tenant-enquiries-pagination-info"></span>
            <button type="button" id="tenant-enquiries-next" class="tenant-secondary-button">Next</button>
        </nav>
    </section>
@endsection

@push('scripts')
    @vite('resources/js/tenant-enquiries.js')
@endpush