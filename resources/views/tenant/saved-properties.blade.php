@extends('tenant.layouts.app')

@section('title', 'Saved Properties | Rentsifer')
@section('page-label', 'Saved Properties')

@section('content')
    <section class="tenant-welcome tenant-saved-welcome">
        <div>
            <span class="tenant-eyebrow">YOUR PROPERTY COLLECTION</span>
            <h1 class="tenant-page-title">Saved properties</h1>
            <p>Keep track of the homes you are interested in and revisit them whenever you need.</p>
        </div>

        <a href="{{ url('/properties') }}" class="tenant-primary-button">
            <span aria-hidden="true">+</span>
            Explore properties
        </a>
    </section>

    <section class="tenant-saved-summary" aria-label="Saved property summary">
        <div class="tenant-saved-summary-icon" aria-hidden="true">♡</div>
        <div>
            <strong id="tenant-saved-total">—</strong>
            <span>Properties in your collection</span>
        </div>
    </section>

    <div id="tenant-saved-alert" class="tenant-saved-alert" role="status" aria-live="polite" hidden></div>

    <section class="tenant-saved-section" aria-labelledby="tenant-saved-heading">
        <div class="tenant-saved-section-heading">
            <div>
                <span class="tenant-eyebrow">YOUR SHORTLIST</span>
                <h2 id="tenant-saved-heading">Homes you have saved</h2>
            </div>
            <span id="tenant-saved-page-label" class="tenant-saved-page-label"></span>
        </div>

        <div id="tenant-saved-loading" class="tenant-saved-loading" role="status">
            <span class="tenant-spinner"></span>
            Loading your saved properties...
        </div>

        <div id="tenant-saved-grid" class="tenant-saved-grid" aria-live="polite" hidden></div>

        <div id="tenant-saved-empty" class="tenant-empty-state tenant-saved-empty" hidden>
            <span class="tenant-saved-empty-icon" aria-hidden="true">♡</span>
            <strong>Your collection is waiting</strong>
            <span>You have not saved any properties yet. Explore available homes and save the ones you like.</span>
            <a href="{{ url('/properties') }}" class="tenant-primary-button">Explore properties</a>
        </div>

        <div id="tenant-saved-error" class="tenant-error-state tenant-saved-error" hidden>
            Unable to load your saved properties. Please try again.
            <button type="button" id="tenant-saved-retry" class="tenant-secondary-button">Try again</button>
        </div>

        <nav id="tenant-saved-pagination" class="tenant-saved-pagination" aria-label="Saved properties pages" hidden>
            <button type="button" id="tenant-saved-previous" class="tenant-secondary-button">Previous</button>
            <span id="tenant-saved-pagination-info"></span>
            <button type="button" id="tenant-saved-next" class="tenant-secondary-button">Next</button>
        </nav>
    </section>
@endsection

@push('scripts')
    @vite('resources/js/tenant-saved-properties.js')
@endpush