@extends('landlord.layouts.app')

@section('title', 'Edit Property | Rentsifer')
@section('page-label', 'Edit Property')

@section('content')
<section class="le-page-heading">
    <div>
        <span class="landlord-eyebrow">PROPERTY MANAGEMENT</span>
        <h1>Edit property</h1>
        <p>Update the details of your listing. Changes will be submitted for moderation.</p>
    </div>
    <a class="le-back-link" href="{{ route('landlord.properties.index') }}">← Back to my properties</a>
</section>

<form id="landlord-property-edit-form" class="le-form" data-property-id="{{ $property->id }}" data-redirect-url="{{ route('landlord.properties.index') }}">
    @csrf

    <section class="landlord-panel le-section">
        <div class="le-section-heading">
            <span class="landlord-eyebrow">01 / BASIC INFORMATION</span>
            <h2>Property details</h2>
            <p>Give your listing a clear title and accurate description.</p>
        </div>

        <div class="le-grid">
            <label class="le-field le-span-2">
                <span>Property title <b>*</b></span>
                <input name="title" maxlength="200" required value="{{ $property->title }}">
                <small data-error-for="title"></small>
            </label>

            <label class="le-field">
                <span>Property type <b>*</b></span>
                <select name="property_type_id" required>
                    @foreach($propertyTypes as $type)
                        <option value="{{ $type->id }}" @selected((int) $property->property_type_id === (int) $type->id)>{{ $type->name }}</option>
                    @endforeach
                </select>
                <small data-error-for="property_type_id"></small>
            </label>

            <label class="le-field le-span-2">
                <span>Description</span>
                <textarea name="description" rows="5" maxlength="10000">{{ $property->description }}</textarea>
                <small data-error-for="description"></small>
            </label>

            <label class="le-field le-span-2">
                <span>Property rules</span>
                <textarea name="rules" rows="4" maxlength="10000">{{ $property->rules }}</textarea>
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
                <span>Monthly / rental amount <b>*</b></span>
                <input type="number" name="rent" min="0.01" step="0.01" required value="{{ $property->rent }}">
                <small data-error-for="rent"></small>
            </label>

            <label class="le-field">
                <span>Security deposit</span>
                <input type="number" name="deposit" min="0" step="0.01" value="{{ $property->deposit }}">
                <small data-error-for="deposit"></small>
            </label>

            <label class="le-field">
                <span>Currency</span>
                <input name="currency" maxlength="3" pattern="[A-Za-z]{3}" value="{{ $property->currency }}">
                <small data-error-for="currency"></small>
            </label>

            <label class="le-field">
                <span>Rent period</span>
                <select name="rent_period">
                    @foreach(['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly'] as $key => $label)
                        <option value="{{ $key }}" @selected($property->rent_period === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <small data-error-for="rent_period"></small>
            </label>

            <label class="le-field">
                <span>Available from</span>
                <input type="date" name="available_from" value="{{ $property->available_from?->format('Y-m-d') }}">
                <small data-error-for="available_from"></small>
            </label>
        </div>
    </section>

    <section class="landlord-panel le-section">
        <div class="le-section-heading">
            <span class="landlord-eyebrow">03 / LOCATION</span>
            <h2>Where is your property?</h2>
        </div>

        <div class="le-grid">
            <label class="le-field">
                <span>City <b>*</b></span>
                <select name="city_id" id="le-city" required>
                    @foreach($cities as $city)
                        <option value="{{ $city->id }}" @selected((int) $property->city_id === (int) $city->id)>{{ $city->city_name }}</option>
                    @endforeach
                </select>
                <small data-error-for="city_id"></small>
            </label>

            <label class="le-field">
                <span>Area <b>*</b></span>
                <select name="area_id" id="le-area" required>
                    @foreach($areas as $area)
                        <option value="{{ $area->area_id }}" data-city-id="{{ $area->city_id }}" @selected((int) $property->area_id === (int) $area->area_id)>{{ $area->area_name }}</option>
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
                <input type="number" name="bedrooms" min="0" max="255" value="{{ $property->bedrooms }}">
                <small data-error-for="bedrooms"></small>
            </label>

            <label class="le-field">
                <span>Bathrooms</span>
                <input type="number" name="bathrooms" min="0" max="255" value="{{ $property->bathrooms }}">
                <small data-error-for="bathrooms"></small>
            </label>

            <label class="le-field">
                <span>Property size</span>
                <input type="number" name="size" min="0.01" step="0.01" value="{{ $property->size }}">
                <small data-error-for="size"></small>
            </label>

            <label class="le-field">
                <span>Size unit</span>
                <select name="size_unit">
                    <option value="sqft" @selected($property->size_unit === 'sqft')>Square feet (sqft)</option>
                    <option value="sqm" @selected($property->size_unit === 'sqm')>Square metres (sqm)</option>
                </select>
                <small data-error-for="size_unit"></small>
            </label>
        </div>

        <label class="le-check-field">
            <input type="checkbox" name="is_furnished" value="1" @checked($property->is_furnished)>
            <span><strong>Furnished property</strong><small>Enable if the property is furnished.</small></span>
        </label>

        <div class="le-amenities">
            <h3>Amenities</h3>
            <div class="le-amenity-grid">
                @foreach($amenities as $amenity)
                    <label class="le-amenity-option">
                        <input type="checkbox" name="amenities[]" value="{{ $amenity->id }}" @checked($property->amenities->contains('id', $amenity->id))>
                        <span>{{ $amenity->name }}</span>
                    </label>
                @endforeach
            </div>
            <small data-error-for="amenities"></small>
            <small data-error-for="amenities.0"></small>
        </div>
    </section>

    {{-- LANDLORD EDIT PROPERTY PHOTO MANAGER V1 --}}
    <section class="landlord-panel le-section" id="le-photo-manager"
             data-property-id="{{ $property->id }}">
        <div class="le-section-heading">
            <span class="landlord-eyebrow">05 / PROPERTY PHOTOS</span>
            <h2>Manage property photos</h2>
            <p>Upload new photos, remove unwanted photos, change their order and edit accessibility descriptions.</p>
        </div>

        <div class="le-photo-upload">
            <label class="le-photo-upload-label" for="le-new-photos">
                <span class="le-photo-upload-icon">＋</span>
                <strong>Add new photos</strong>
                <span>JPG, PNG or WebP · Maximum 2 MB per photo</span>
            </label>
            <input type="file" id="le-new-photos"
                   accept="image/jpeg,image/png,image/webp" multiple hidden>
            <div id="le-photo-upload-error" class="la-upload-error" hidden></div>
            <button type="button" id="le-upload-photos" class="le-save-button" disabled>
                Upload selected photos
            </button>
        </div>

        <div class="le-photo-gallery" id="le-photo-gallery">
            @forelse($property->images->sortBy('sort_order') as $image)
                <article class="le-photo-card" data-image-id="{{ $image->id }}">
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}"
                         alt="{{ $image->alt_text ?: 'Property photo' }}"
                         loading="lazy">
                    <div class="le-photo-card-content">
                        <label>
                            <span>Photo description (alt text)</span>
                            <input type="text" class="le-photo-alt"
                                   maxlength="255"
                                   value="{{ $image->alt_text }}"
                                   placeholder="Describe this photo">
                        </label>
                        <div class="le-photo-actions">
                            <button type="button" class="le-photo-up" aria-label="Move photo up">↑</button>
                            <button type="button" class="le-photo-down" aria-label="Move photo down">↓</button>
                            <button type="button" class="le-photo-delete">Delete photo</button>
                        </div>
                    </div>
                </article>
            @empty
                <p class="le-photo-empty">No property photos have been uploaded yet.</p>
            @endforelse
        </div>

        <div class="le-photo-manager-feedback" id="le-photo-feedback"
             role="status" aria-live="polite" hidden></div>
    </section>
    <div class="le-form-footer">
        <p>When you save changes, this listing will return to <strong>Pending</strong> status for moderation.</p>
        <div>
            <a class="le-cancel-button" href="{{ route('landlord.properties.index') }}">Cancel</a>
            <button class="le-save-button" id="le-save-button" type="submit">Save changes</button>
        </div>
    </div>

    <div class="le-feedback" id="le-feedback" role="status" aria-live="polite" hidden></div>
</form>
@endsection