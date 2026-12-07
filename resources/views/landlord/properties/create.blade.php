@extends('landlord.layouts.app')

@section('title', 'Add Property | Rentsifer')
@section('page-label', 'Add Property')

@section('content')
<section class="le-page-heading">
    <div>
        <span class="landlord-eyebrow">PROPERTY MANAGEMENT / NEW LISTING</span>
        <h1>Add a property</h1>
        <p>Provide accurate details to create your new property listing.</p>
    </div>
    <a class="le-back-link" href="{{ route('landlord.properties.index') }}">← Back to my properties</a>
</section>

<form id="landlord-property-create-form" class="le-form"
      data-redirect-url="{{ route('landlord.properties.index') }}"
      data-create-url="{{ url('/api/properties') }}">

    @csrf

    <section class="landlord-panel le-section">
        <div class="le-section-heading">
            <span class="landlord-eyebrow">01 / BASIC INFORMATION</span>
            <h2>Tell us about your property</h2>
            <p>Start with a clear title, property category and description.</p>
        </div>

        <div class="le-grid">
            <label class="le-field le-span-2">
                <span>Property title <b>*</b></span>
                <input name="title" maxlength="200" required
                       placeholder="e.g. Modern apartment in Colombo">
                <small data-error-for="title"></small>
            </label>

            <label class="le-field">
                <span>Property type <b>*</b></span>
                <select name="property_type_id" required>
                    <option value="">Select property type</option>
                    @foreach($propertyTypes as $type)
                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                    @endforeach
                </select>
                <small data-error-for="property_type_id"></small>
            </label>

            <label class="le-field le-span-2">
                <span>Description</span>
                <textarea name="description" rows="5" maxlength="10000"
                          placeholder="Describe the property, its condition and highlights..."></textarea>
                <small data-error-for="description"></small>
            </label>

            <label class="le-field le-span-2">
                <span>Property rules</span>
                <textarea name="rules" rows="4" maxlength="10000"
                          placeholder="Mention any important rules for tenants..."></textarea>
                <small data-error-for="rules"></small>
            </label>
        </div>
    </section>

    <section class="landlord-panel le-section">
        <div class="le-section-heading">
            <span class="landlord-eyebrow">02 / RENTAL INFORMATION</span>
            <h2>Pricing and availability</h2>
        </div>

        <div class="le-grid">
            <label class="le-field">
                <span>Rental amount <b>*</b></span>
                <input type="number" name="rent" min="0.01" step="0.01"
                       required placeholder="0.00">
                <small data-error-for="rent"></small>
            </label>

            <label class="le-field">
                <span>Security deposit</span>
                <input type="number" name="deposit" min="0" step="0.01"
                       placeholder="0.00">
                <small data-error-for="deposit"></small>
            </label>

            <label class="le-field">
                <span>Currency</span>
                <input name="currency" maxlength="3" value="LKR"
                       pattern="[A-Za-z]{3}" required>
                <small data-error-for="currency"></small>
            </label>

            <label class="le-field">
                <span>Rent period <b>*</b></span>
                <select name="rent_period" required>
                    <option value="monthly" selected>Monthly</option>
                    <option value="weekly">Weekly</option>
                    <option value="daily">Daily</option>
                </select>
                <small data-error-for="rent_period"></small>
            </label>

            <label class="le-field">
                <span>Available from</span>
                <input type="date" name="available_from">
                <small data-error-for="available_from"></small>
            </label>
        </div>
    </section>

    <section class="landlord-panel le-section">
        <div class="le-section-heading">
            <span class="landlord-eyebrow">03 / LOCATION</span>
            <h2>Where is your property?</h2>
            <p>Select a city first, then choose an area within that city.</p>
        </div>

        <div class="le-grid">
            <label class="le-field">
                <span>City <b>*</b></span>
                <select name="city_id" id="le-city" required>
                    <option value="">Select city</option>
                    @foreach($cities as $city)
                        <option value="{{ $city->id }}">{{ $city->city_name }}</option>
                    @endforeach
                </select>
                <small data-error-for="city_id"></small>
            </label>

            <label class="le-field">
                <span>Area <b>*</b></span>
                <select name="area_id" id="le-area" required disabled>
                    <option value="">Select city first</option>
                    @foreach($areas as $area)
                        <option value="{{ $area->area_id }}"
                                data-city-id="{{ $area->city_id }}">
                            {{ $area->area_name }}
                        </option>
                    @endforeach
                </select>
                <small data-error-for="area_id"></small>
            </label>
        </div>
    </section>

    <section class="landlord-panel le-section">
        <div class="le-section-heading">
            <span class="landlord-eyebrow">04 / PROPERTY FEATURES</span>
            <h2>Rooms and amenities</h2>
        </div>

        <div class="le-grid">
            <label class="le-field">
                <span>Bedrooms</span>
                <input type="number" name="bedrooms" min="0" max="255" value="0">
                <small data-error-for="bedrooms"></small>
            </label>

            <label class="le-field">
                <span>Bathrooms</span>
                <input type="number" name="bathrooms" min="0" max="255" value="0">
                <small data-error-for="bathrooms"></small>
            </label>

            <label class="le-field">
                <span>Property size</span>
                <input type="number" name="size" min="0.01" step="0.01"
                       placeholder="Enter property size">
                <small data-error-for="size"></small>
            </label>

            <label class="le-field">
                <span>Size unit</span>
                <select name="size_unit">
                    <option value="sqft">Square feet (sqft)</option>
                    <option value="sqm">Square metres (sqm)</option>
                </select>
                <small data-error-for="size_unit"></small>
            </label>
        </div>

        <label class="le-check-field">
            <input type="checkbox" name="is_furnished" value="1">
            <span>
                <strong>Furnished property</strong>
                <small>Enable if the property is furnished.</small>
            </span>
        </label>

        <div class="le-amenities">
            <h3>Amenities</h3>
            <div class="le-amenity-grid">
                @foreach($amenities as $amenity)
                    <label class="le-amenity-option">
                        <input type="checkbox" name="amenities[]" value="{{ $amenity->id }}">
                        <span>{{ $amenity->name }}</span>
                    </label>
                @endforeach
            </div>
            <small data-error-for="amenities"></small>
        </div>
    </section>

    <section class="landlord-panel le-section">
        <div class="le-section-heading">
            <span class="landlord-eyebrow">05 / PROPERTY PHOTOS</span>
            <h2>Showcase your property</h2>
            <p>Choose clear JPG, PNG or WebP photos. Maximum 10 images, 2 MB each.</p>
        </div>

        <label class="la-upload-zone" id="la-upload-zone">
            <input type="file" id="la-property-images" accept="image/jpeg,image/png,image/webp"
                   multiple hidden>
            <span class="la-upload-icon" aria-hidden="true">＋</span>
            <strong>Choose property photos</strong>
            <span>Click here to browse your device</span>
            <small>JPG, PNG or WebP · Up to 10 photos · 2 MB each</small>
        </label>

        <div class="la-upload-error" id="la-upload-error" role="alert" hidden></div>
        <div class="la-image-preview-grid" id="la-image-preview-grid"></div>
    </section>

    <div class="le-form-footer">
        <p>Your new listing will be submitted as <strong>Pending</strong> for administrator moderation.</p>
        <div>
            <a class="le-cancel-button" href="{{ route('landlord.properties.index') }}">Cancel</a>
            <button class="le-save-button" id="la-create-button" type="submit">
                Create property
            </button>
        </div>
    </div>

    <div class="le-feedback" id="la-create-feedback" role="status"
         aria-live="polite" hidden></div>

    <div class="la-retry-panel" id="la-retry-panel" hidden>
        <p>The property was created, but photo uploading was unsuccessful.</p>
        <button type="button" class="le-save-button" id="la-retry-upload">
            Retry photo upload
        </button>
    </div>
</form>
@endsection