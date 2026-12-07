@extends('tenant.layouts.app')

@section('title', 'My Profile | Rentsifer')
@section('page-label', 'My Profile')

@section('content')
    <section class="tenant-profile-heading">
        <div>
            <span class="tenant-eyebrow">YOUR ACCOUNT</span>
            <h1>My Profile</h1>
            <p>Manage your personal details and rental communication preferences.</p>
        </div>
        <a href="{{ route('tenant.dashboard') }}" class="tenant-profile-back">
            <span aria-hidden="true">&larr;</span>
            Back to dashboard
        </a>
    </section>

    <div id="tenant-profile-alert" class="tenant-profile-alert" role="status" aria-live="polite" hidden></div>

    <div class="tenant-profile-loading" id="tenant-profile-loading">
        <span class="tenant-spinner" aria-hidden="true"></span>
        Loading your profile...
    </div>

    <form id="tenant-profile-form" class="tenant-profile-layout" enctype="multipart/form-data" hidden>
        @csrf

        <section class="tenant-profile-card tenant-profile-identity">
            <div class="tenant-profile-card-heading">
                <div>
                    <span class="tenant-eyebrow">PROFILE OVERVIEW</span>
                    <h2>Your identity</h2>
                    <p>Your account information and verification status.</p>
                </div>
            </div>

            <div class="tenant-profile-avatar-area">
                <div class="tenant-profile-avatar" id="tenant-profile-avatar">
                    <span id="tenant-profile-initial">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    <img id="tenant-profile-photo-preview" alt="Profile photo preview" hidden>
                </div>

                <div class="tenant-profile-photo-copy">
                    <strong id="tenant-profile-display-name">{{ $user->name }}</strong>
                    <span>Tenant account</span>
                    <label for="tenant-profile-photo" class="tenant-profile-upload-button">
                        Upload photo
                    </label>
                    <input
                        type="file"
                        id="tenant-profile-photo"
                        name="photo"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        hidden
                    >
                    <small>JPG, PNG or WebP. Maximum 2 MB.</small>
                </div>
            </div>

            <div class="tenant-profile-verification">
                <div>
                    <strong>Email verification</strong>
                    <p id="tenant-profile-verification-description">Checking your verification status...</p>
                </div>
                <span id="tenant-profile-verification-badge" class="tenant-profile-badge">Checking</span>
            </div>
        </section>

        <section class="tenant-profile-card">
            <div class="tenant-profile-card-heading">
                <div>
                    <span class="tenant-eyebrow">PERSONAL INFORMATION</span>
                    <h2>Contact details</h2>
                    <p>Keep your account information accurate and up to date.</p>
                </div>
            </div>

            <div class="tenant-profile-fields">
                <div class="tenant-profile-field">
                    <label for="tenant-profile-name">Full name</label>
                    <input id="tenant-profile-name" name="name" type="text" maxlength="150" autocomplete="name" required>
                </div>

                <div class="tenant-profile-field">
                    <label for="tenant-profile-email">Email address</label>
                    <input id="tenant-profile-email" name="email" type="email" maxlength="255" autocomplete="email" required>
                    <small>Changing your email address requires verification again.</small>
                </div>

                <div class="tenant-profile-field">
                    <label for="tenant-profile-phone">Phone number</label>
                    <input id="tenant-profile-phone" name="phone" type="tel" maxlength="20" autocomplete="tel" required>
                </div>

                <div class="tenant-profile-field">
                    <label for="tenant-profile-city">Preferred city</label>
                    <select id="tenant-profile-city" name="preferred_city_id">
                        <option value="">Choose your preferred city</option>
                    </select>
                    <small>Used to understand your preferred rental location.</small>
                </div>
            </div>
        </section>

        <section class="tenant-profile-card tenant-profile-preferences">
            <div class="tenant-profile-card-heading">
                <div>
                    <span class="tenant-eyebrow">STAY CONNECTED</span>
                    <h2>Communication preferences</h2>
                    <p>Choose how you prefer to receive account updates.</p>
                </div>
            </div>

            <div class="tenant-profile-preference-list">
                <label class="tenant-profile-preference">
                    <span>
                        <strong>Email updates</strong>
                        <small>Receive relevant account updates by email.</small>
                    </span>
                    <input type="checkbox" name="contact_preferences[email]" id="tenant-pref-email">
                    <span class="tenant-profile-switch" aria-hidden="true"></span>
                </label>

                <label class="tenant-profile-preference">
                    <span>
                        <strong>SMS updates</strong>
                        <small>Receive relevant updates by text message.</small>
                    </span>
                    <input type="checkbox" name="contact_preferences[sms]" id="tenant-pref-sms">
                    <span class="tenant-profile-switch" aria-hidden="true"></span>
                </label>

                <label class="tenant-profile-preference">
                    <span>
                        <strong>In-app notifications</strong>
                        <small>See updates inside your Rentsifer account.</small>
                    </span>
                    <input type="checkbox" name="contact_preferences[in_app]" id="tenant-pref-in-app">
                    <span class="tenant-profile-switch" aria-hidden="true"></span>
                </label>
            </div>
        </section>

        <div class="tenant-profile-actions">
            <span id="tenant-profile-save-note">Your changes are saved only when you select Save changes.</span>
            <button type="submit" id="tenant-profile-save" class="tenant-profile-save-button">
                Save changes
            </button>
        </div>
    </form>
@endsection

@push('scripts')
    @vite('resources/js/tenant-profile.js')
@endpush