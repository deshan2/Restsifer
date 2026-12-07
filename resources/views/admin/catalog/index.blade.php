@extends('admin.layouts.app')

@section('title', 'Categories & Locations')
@section('breadcrumb', 'Categories & Locations')

@section('content')
<section class="page-intro catalog-intro" id="adminCatalogPage">
    <div>
        <span class="eyebrow">MANAGEMENT / PROPERTY DATA</span>
        <h1>Categories & Locations<span class="heading-dot">.</span></h1>
        <p>Organise property types, cities, areas and amenities used across the platform.</p>
    </div>
    <div class="intro-meta">
        <span class="live-pulse"></span>
        <span>Live database records</span>
    </div>
</section>

<section class="catalog-overview" aria-label="Catalog summary">
    <article class="catalog-summary-card">
        <span class="catalog-summary-icon"><i class="bi bi-tags"></i></span>
        <div><small>PROPERTY TYPES</small><strong id="catalogTypeCount">—</strong></div>
    </article>
    <article class="catalog-summary-card">
        <span class="catalog-summary-icon"><i class="bi bi-geo-alt"></i></span>
        <div><small>CITIES & AREAS</small><strong id="catalogLocationCount">—</strong></div>
    </article>
    <article class="catalog-summary-card">
        <span class="catalog-summary-icon"><i class="bi bi-stars"></i></span>
        <div><small>AMENITIES</small><strong id="catalogAmenityCount">—</strong></div>
    </article>
</section>

<div class="catalog-toolbar">
    <div>
        <span class="toolbar-mark"></span>
        <strong>Property catalog</strong>
        <span class="toolbar-muted" id="catalogLastUpdated">Loading catalog...</span>
    </div>
    <button type="button" class="btn btn-refresh" id="catalogRefresh">
        <i class="bi bi-arrow-clockwise"></i> Refresh
    </button>
</div>

<div class="catalog-error" id="catalogError" role="alert" hidden>
    <i class="bi bi-exclamation-triangle"></i>
    <span id="catalogErrorText"></span>
    <button type="button" id="catalogErrorClose" aria-label="Dismiss error"><i class="bi bi-x-lg"></i></button>
</div>

<nav class="catalog-tabs" aria-label="Catalog sections" role="tablist">
    <button type="button" class="catalog-tab active" role="tab" aria-selected="true" data-catalog-tab="types">
        <i class="bi bi-house-gear"></i><span>Property Types</span><span class="catalog-tab-count" id="catalogTabTypes">0</span>
    </button>
    <button type="button" class="catalog-tab" role="tab" aria-selected="false" data-catalog-tab="locations">
        <i class="bi bi-map"></i><span>Locations</span><span class="catalog-tab-count" id="catalogTabLocations">0</span>
    </button>
    <button type="button" class="catalog-tab" role="tab" aria-selected="false" data-catalog-tab="amenities">
        <i class="bi bi-stars"></i><span>Amenities</span><span class="catalog-tab-count" id="catalogTabAmenities">0</span>
    </button>
</nav>

<section class="catalog-panel active" data-catalog-panel="types" role="tabpanel">
    <div class="catalog-section-heading">
        <div>
            <span class="eyebrow">PROPERTY CLASSIFICATION</span>
            <h2>Property types</h2>
            <p>Manage the property categories available when owners create a listing.</p>
        </div>
        <span class="catalog-section-icon"><i class="bi bi-houses"></i></span>
    </div>

    <div class="catalog-workspace">
        <form class="catalog-form-card" id="propertyTypeForm">
            <div class="catalog-form-heading">
                <span class="catalog-form-icon"><i class="bi bi-plus-lg"></i></span>
                <div><h3 id="propertyTypeFormTitle">Add property type</h3><p>Create or update a category</p></div>
            </div>
            <input type="hidden" id="propertyTypeId">
            <label for="propertyTypeName">Property type name</label>
            <input type="text" id="propertyTypeName" maxlength="100" placeholder="e.g. Apartment" required>
            <label class="catalog-switch-row" for="propertyTypeActive">
                <span><strong>Available for listings</strong><small>Inactive types cannot be selected for new listings.</small></span>
                <input type="checkbox" id="propertyTypeActive" checked>
            </label>
            <div class="catalog-form-feedback" id="propertyTypeFeedback" aria-live="polite"></div>
            <div class="catalog-form-actions">
                <button type="submit" class="catalog-submit" id="propertyTypeSubmit"><i class="bi bi-plus-lg"></i> Add type</button>
                <button type="button" class="catalog-cancel" id="propertyTypeCancel" hidden>Cancel edit</button>
            </div>
        </form>

        <div class="catalog-table-card">
            <div class="catalog-table-heading">
                <div><h3>Available property types</h3><p id="propertyTypeTableCaption">Categories configured in the platform</p></div>
                <span class="catalog-table-count" id="propertyTypeTableCount">0 ITEMS</span>
            </div>
            <div class="catalog-table-scroll">
                <table class="catalog-table">
                    <thead><tr><th>PROPERTY TYPE</th><th>STATUS</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
                    <tbody id="propertyTypeTableBody"><tr><td colspan="3"><div class="catalog-loading"><span class="catalog-spinner"></span>Loading property types...</div></td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<section class="catalog-panel" data-catalog-panel="locations" role="tabpanel" hidden>
    <div class="catalog-section-heading">
        <div>
            <span class="eyebrow">GEOGRAPHIC DIRECTORY</span>
            <h2>Cities & areas</h2>
            <p>Organise cities and their areas. Every area belongs to one city.</p>
        </div>
        <span class="catalog-section-icon"><i class="bi bi-geo"></i></span>
    </div>

    <div class="catalog-location-grid">
        <form class="catalog-form-card" id="cityForm">
            <div class="catalog-form-heading">
                <span class="catalog-form-icon"><i class="bi bi-buildings"></i></span>
                <div><h3 id="cityFormTitle">Add a city</h3><p>Manage the city directory</p></div>
            </div>
            <input type="hidden" id="cityId">
            <label for="cityName">City name</label>
            <input type="text" id="cityName" maxlength="100" placeholder="e.g. Colombo" required>
            <div class="catalog-form-feedback" id="cityFeedback" aria-live="polite"></div>
            <div class="catalog-form-actions">
                <button type="submit" class="catalog-submit" id="citySubmit"><i class="bi bi-plus-lg"></i> Add city</button>
                <button type="button" class="catalog-cancel" id="cityCancel" hidden>Cancel edit</button>
            </div>
        </form>

        <form class="catalog-form-card" id="areaForm">
            <div class="catalog-form-heading">
                <span class="catalog-form-icon"><i class="bi bi-pin-map"></i></span>
                <div><h3 id="areaFormTitle">Add an area</h3><p>Assign an area to a city</p></div>
            </div>
            <input type="hidden" id="areaId">
            <label for="areaCity">Parent city</label>
            <select id="areaCity" required><option value="">Select a city</option></select>
            <label for="areaName">Area name</label>
            <input type="text" id="areaName" maxlength="100" placeholder="e.g. Wellawatte" required>
            <div class="catalog-form-feedback" id="areaFeedback" aria-live="polite"></div>
            <div class="catalog-form-actions">
                <button type="submit" class="catalog-submit" id="areaSubmit"><i class="bi bi-plus-lg"></i> Add area</button>
                <button type="button" class="catalog-cancel" id="areaCancel" hidden>Cancel edit</button>
            </div>
        </form>
    </div>

    <div class="catalog-table-card catalog-location-table-card">
        <div class="catalog-table-heading">
            <div><h3>City directory</h3><p>Cities and the number of areas assigned to each</p></div>
            <span class="catalog-table-count" id="cityTableCount">0 CITIES</span>
        </div>
        <div class="catalog-table-scroll">
            <table class="catalog-table">
                <thead><tr><th>CITY</th><th>AREAS</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody id="cityTableBody"><tr><td colspan="3"><div class="catalog-loading"><span class="catalog-spinner"></span>Loading cities...</div></td></tr></tbody>
            </table>
        </div>
    </div>

    <div class="catalog-table-card catalog-location-table-card">
        <div class="catalog-table-heading">
            <div><h3>Area directory</h3><p>Areas grouped by their parent city</p></div>
            <span class="catalog-table-count" id="areaTableCount">0 AREAS</span>
        </div>
        <div class="catalog-table-scroll">
            <table class="catalog-table">
                <thead><tr><th>AREA</th><th>PARENT CITY</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody id="areaTableBody"><tr><td colspan="3"><div class="catalog-loading"><span class="catalog-spinner"></span>Loading areas...</div></td></tr></tbody>
            </table>
        </div>
    </div>
</section>

<section class="catalog-panel" data-catalog-panel="amenities" role="tabpanel" hidden>
    <div class="catalog-section-heading">
        <div>
            <span class="eyebrow">PROPERTY FEATURES</span>
            <h2>Amenities</h2>
            <p>Maintain the facilities and features owners can associate with properties.</p>
        </div>
        <span class="catalog-section-icon"><i class="bi bi-stars"></i></span>
    </div>

    <div class="catalog-workspace">
        <form class="catalog-form-card" id="amenityForm">
            <div class="catalog-form-heading">
                <span class="catalog-form-icon"><i class="bi bi-plus-lg"></i></span>
                <div><h3 id="amenityFormTitle">Add amenity</h3><p>Create or update a property feature</p></div>
            </div>
            <input type="hidden" id="amenityId">
            <label for="amenityName">Amenity name</label>
            <input type="text" id="amenityName" maxlength="100" placeholder="e.g. Swimming pool" required>
            <div class="catalog-form-feedback" id="amenityFeedback" aria-live="polite"></div>
            <div class="catalog-form-actions">
                <button type="submit" class="catalog-submit" id="amenitySubmit"><i class="bi bi-plus-lg"></i> Add amenity</button>
                <button type="button" class="catalog-cancel" id="amenityCancel" hidden>Cancel edit</button>
            </div>
        </form>

        <div class="catalog-table-card">
            <div class="catalog-table-heading">
                <div><h3>Platform amenities</h3><p>Features available for property listings</p></div>
                <span class="catalog-table-count" id="amenityTableCount">0 ITEMS</span>
            </div>
            <div class="catalog-table-scroll">
                <table class="catalog-table">
                    <thead><tr><th>AMENITY</th><th>LINKED PROPERTIES</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
                    <tbody id="amenityTableBody"><tr><td colspan="3"><div class="catalog-loading"><span class="catalog-spinner"></span>Loading amenities...</div></td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<div class="catalog-footnote">
    <i class="bi bi-shield-check"></i>
    <span>Catalog changes affect property listing options. Records linked to existing properties are protected from deletion.</span>
</div>
@endsection