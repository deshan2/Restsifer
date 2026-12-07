@extends('landlord.layouts.app')

@section('title', 'Profile & Security | Rentsifer')
@section('page-label', 'Profile & Security')

@section('content')
@php
    $photoUrl = $profile?->photo_path
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($profile->photo_path)
        : null;
@endphp

<div class="lprof-page">
    <header class="lprof-header">
        <div>
            <span class="landlord-eyebrow">ACCOUNT MANAGEMENT</span>
            <h1>Profile &amp; security</h1>
            <p>Manage your owner identity, business information, contact preferences and account protection.</p>
        </div>
        <div class="lprof-account-status">
            <span class="lprof-status-dot"></span>
            <span>Owner account</span>
        </div>
    </header>

    @if(session('success'))
        <div class="lprof-feedback is-success" role="status">
            <span aria-hidden="true">✓</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="lprof-feedback is-error" role="alert">
            <strong>Please review the highlighted information.</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="lprof-identity-card">
        <div class="lprof-avatar">
            @if($photoUrl)
                <img src="{{ $photoUrl }}" alt="Your profile photo">
            @else
                <span>{{ strtoupper(substr($user->name ?: 'L', 0, 1)) }}</span>
            @endif
        </div>
        <div class="lprof-identity-copy">
            <span class="lprof-card-kicker">YOUR ACCOUNT</span>
            <h2>{{ $user->name }}</h2>
            <p>{{ $user->email }}</p>
            <div class="lprof-identity-meta">
                <span>Landlord</span>
                <span>Account ID #{{ $user->id }}</span>
            </div>
        </div>
        <div class="lprof-identity-badge">
            <span></span> Active account
        </div>
    </section>

    <div class="lprof-grid">
        <div class="lprof-main-column">
            <section class="lprof-panel">
                <div class="lprof-panel-heading">
                    <div>
                        <span class="lprof-card-kicker">PERSONAL INFORMATION</span>
                        <h2>Owner profile</h2>
                        <p>Keep your personal and business contact details up to date.</p>
                    </div>
                    <span class="lprof-heading-icon" aria-hidden="true">◎</span>
                </div>

                <form method="POST"
                      action="{{ route('landlord.profile.update') }}"
                      enctype="multipart/form-data"
                      class="lprof-form">
                    @csrf
                    @method('PATCH')

                    <div class="lprof-photo-field">
                        <div class="lprof-photo-preview">
                            @if($photoUrl)
                                <img src="{{ $photoUrl }}" alt="Current profile photo">
                            @else
                                <span>{{ strtoupper(substr($user->name ?: 'L', 0, 1)) }}</span>
                            @endif
                        </div>
                        <div class="lprof-photo-copy">
                            <strong>Profile photo</strong>
                            <p>JPG, PNG or WebP. Maximum file size 2 MB.</p>
                            <label class="lprof-upload-button" for="lprof-photo">Choose photo</label>
                            <input id="lprof-photo" type="file" name="photo"
                                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                            @error('photo') <small class="lprof-field-error">{{ $message }}</small> @enderror
                            <small id="lprof-photo-name" class="lprof-file-name">No new photo selected</small>
                        </div>
                    </div>

                    <div class="lprof-divider"></div>

                    <div class="lprof-form-grid">
                        <label class="lprof-field">
                            <span>Full name <b>*</b></span>
                            <input type="text" name="name" maxlength="150" required
                                   value="{{ old('name', $user->name) }}"
                                   autocomplete="name">
                            @error('name') <small class="lprof-field-error">{{ $message }}</small> @enderror
                        </label>

                        <label class="lprof-field">
                            <span>Phone number <b>*</b></span>
                            <input type="tel" name="phone" maxlength="20" required
                                   value="{{ old('phone', $user->phone) }}"
                                   autocomplete="tel">
                            @error('phone') <small class="lprof-field-error">{{ $message }}</small> @enderror
                        </label>

                        <label class="lprof-field lprof-field-wide">
                            <span>Email address</span>
                            <input type="email" value="{{ $user->email }}" readonly disabled>
                            <small>Email changes are managed separately to protect account access.</small>
                        </label>
                    </div>

                    <div class="lprof-divider"></div>

                    <div class="lprof-panel-heading lprof-subheading">
                        <div>
                            <span class="lprof-card-kicker">BUSINESS INFORMATION</span>
                            <h2>Owner or agency details</h2>
                            <p>Choose how your property business is represented.</p>
                        </div>
                    </div>

                    <div class="lprof-type-options">
                        <label class="lprof-type-option">
                            <input type="radio" name="profile_type" value="individual"
                                   @checked(old('profile_type', $landlordProfile->profile_type ?? 'individual') === 'individual')>
                            <span class="lprof-type-card">
                                <strong>Individual owner</strong>
                                <small>I manage properties in my own name.</small>
                            </span>
                        </label>
                        <label class="lprof-type-option">
                            <input type="radio" name="profile_type" value="agency"
                                   @checked(old('profile_type', $landlordProfile->profile_type ?? 'individual') === 'agency')>
                            <span class="lprof-type-card">
                                <strong>Agency / Business</strong>
                                <small>I represent a registered or independent agency.</small>
                            </span>
                        </label>
                    </div>

                    <div class="lprof-form-grid">
                        <label class="lprof-field lprof-agency-field">
                            <span>Business / agency name</span>
                            <input type="text" name="business_name" maxlength="180"
                                   value="{{ old('business_name', $landlordProfile->business_name) }}"
                                   placeholder="Enter your business name">
                            @error('business_name') <small class="lprof-field-error">{{ $message }}</small> @enderror
                        </label>

                        <label class="lprof-field lprof-agency-field">
                            <span>Registration number</span>
                            <input type="text" name="registration_number" maxlength="100"
                                   value="{{ old('registration_number', $landlordProfile->registration_number) }}"
                                   placeholder="Business registration number">
                        </label>

                        <label class="lprof-field lprof-field-wide">
                            <span>Business address</span>
                            <textarea name="business_address" rows="3" maxlength="5000"
                                      placeholder="Your business or correspondence address">{{ old('business_address', $landlordProfile->business_address) }}</textarea>
                        </label>

                        <label class="lprof-field lprof-field-wide">
                            <span>Website</span>
                            <input type="url" name="website_url" maxlength="255"
                                   value="{{ old('website_url', $landlordProfile->website_url) }}"
                                   placeholder="https://example.com">
                            @error('website_url') <small class="lprof-field-error">{{ $message }}</small> @enderror
                        </label>

                        <label class="lprof-field lprof-field-wide">
                            <span>Business description</span>
                            <textarea name="business_description" rows="4" maxlength="5000"
                                      placeholder="Tell renters about your property business">{{ old('business_description', $landlordProfile->business_description) }}</textarea>
                        </label>
                    </div>

                    <div class="lprof-divider"></div>

                    <div class="lprof-panel-heading lprof-subheading">
                        <div>
                            <span class="lprof-card-kicker">COMMUNICATION</span>
                            <h2>Contact preferences</h2>
                            <p>Choose the channels you prefer for account and enquiry notifications.</p>
                        </div>
                    </div>

                    <div class="lprof-preferences">
                        <label>
                            <span><strong>Email notifications</strong><small>Receive updates by email.</small></span>
                            <input type="checkbox" name="contact_preferences[email]" value="1"
                                   @checked((bool) old('contact_preferences.email', $contactPreferences['email'] ?? true))>
                        </label>
                        <label>
                            <span><strong>SMS notifications</strong><small>Receive updates by text message.</small></span>
                            <input type="checkbox" name="contact_preferences[sms]" value="1"
                                   @checked((bool) old('contact_preferences.sms', $contactPreferences['sms'] ?? false))>
                        </label>
                        <label>
                            <span><strong>In-app notifications</strong><small>Receive updates inside Rentsifer.</small></span>
                            <input type="checkbox" name="contact_preferences[in_app]" value="1"
                                   @checked((bool) old('contact_preferences.in_app', $contactPreferences['in_app'] ?? true))>
                        </label>
                    </div>

                    <div class="lprof-form-footer">
                        <span>Your email address and account role cannot be changed here.</span>
                        <button type="submit" class="lprof-primary-button">Save profile changes <span>→</span></button>
                    </div>
                </form>
            </section>

            <section class="lprof-panel" id="verification-documents">
                <div class="lprof-panel-heading">
                    <div>
                        <span class="lprof-card-kicker">ACCOUNT VERIFICATION</span>
                        <h2>Verification documents</h2>
                        <p>Securely provide optional documents that help verify your identity or business.</p>
                    </div>
                    <span class="lprof-heading-icon" aria-hidden="true">▤</span>
                </div>

                <div class="lprof-private-notice">
                    <span aria-hidden="true">⌑</span>
                    <div>
                        <strong>Private and protected storage</strong>
                        <p>Only you and authorised reviewers can access these documents. They are not published on your property listings.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('landlord.profile.documents.upload') }}"
                      enctype="multipart/form-data" class="lprof-document-form">
                    @csrf
                    <label class="lprof-field">
                        <span>Document type <b>*</b></span>
                        <select name="document_type" required>
                            <option value="">Choose document type</option>
                            <option value="identity">Identity document</option>
                            <option value="business_registration">Business registration</option>
                            <option value="ownership_proof">Proof of ownership</option>
                            <option value="address_proof">Proof of address</option>
                            <option value="other">Other supporting document</option>
                        </select>
                    </label>
                    <label class="lprof-field">
                        <span>Select document <b>*</b></span>
                        <input type="file" name="document" required accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                        <small>PDF, JPG or PNG. Maximum file size 5 MB. Up to 10 documents.</small>
                        @error('document') <small class="lprof-field-error">{{ $message }}</small> @enderror
                    </label>
                    <button type="submit" class="lprof-secondary-button">Upload securely <span>↑</span></button>
                </form>

                <div class="lprof-document-list">
                    <div class="lprof-list-heading">
                        <strong>Your documents</strong>
                        <span>{{ $documents->count() }} / 10</span>
                    </div>

                    @forelse($documents as $document)
                        <article class="lprof-document-row">
                            <span class="lprof-document-icon">
                                {{ $document->mime_type === 'application/pdf' ? 'PDF' : 'IMG' }}
                            </span>
                            <div class="lprof-document-info">
                                <strong>{{ $document->original_filename }}</strong>
                                <small>
                                    {{ ucwords(str_replace('_', ' ', $document->document_type)) }}
                                    · {{ number_format($document->file_size / 1024, 0) }} KB
                                    · {{ $document->created_at?->format('d M Y') }}
                                </small>
                                @if($document->review_note)
                                    <small class="lprof-review-note">{{ $document->review_note }}</small>
                                @endif
                            </div>
                            <span class="lprof-document-status status-{{ $document->status }}">
                                {{ ucfirst($document->status) }}
                            </span>
                            <div class="lprof-document-actions">
                                <a href="{{ route('landlord.profile.documents.download', $document->id) }}">Download</a>
                                @if($document->status !== 'approved')
                                    <form method="POST"
                                          action="{{ route('landlord.profile.documents.delete', $document->id) }}"
                                          onsubmit="return confirm('Delete this verification document? This cannot be undone.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit">Remove</button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @empty
                        <div class="lprof-empty-documents">
                            <span aria-hidden="true">▤</span>
                            <strong>No documents uploaded</strong>
                            <p>Any optional verification documents you upload will appear here.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        <aside class="lprof-side-column">
            <section class="lprof-panel lprof-security-panel">
                <div class="lprof-panel-heading">
                    <div>
                        <span class="lprof-card-kicker">ACCOUNT PROTECTION</span>
                        <h2>Security</h2>
                        <p>Keep your account access secure.</p>
                    </div>
                    <span class="lprof-heading-icon" aria-hidden="true">⌑</span>
                </div>

                <div class="lprof-security-item">
                    <span class="lprof-security-mark">✓</span>
                    <div><strong>Account status</strong><small>Your landlord account is active.</small></div>
                    <span class="lprof-security-state">Active</span>
                </div>
                <div class="lprof-security-item">
                    <span class="lprof-security-mark">✉</span>
                    <div><strong>Login email</strong><small>{{ $user->email }}</small></div>
                </div>

                <div class="lprof-divider"></div>

                <form method="POST" action="{{ route('landlord.profile.password') }}" class="lprof-form lprof-password-form">
                    @csrf
                    @method('PATCH')

                    <div class="lprof-password-heading">
                        <strong>Change password</strong>
                        <small>Use a strong password you do not use elsewhere.</small>
                    </div>

                    <label class="lprof-field">
                        <span>Current password <b>*</b></span>
                        <input type="password" name="current_password" required autocomplete="current-password">
                        @error('current_password') <small class="lprof-field-error">{{ $message }}</small> @enderror
                    </label>

                    <label class="lprof-field">
                        <span>New password <b>*</b></span>
                        <input type="password" name="password" required minlength="8" autocomplete="new-password">
                        @error('password') <small class="lprof-field-error">{{ $message }}</small> @enderror
                    </label>

                    <label class="lprof-field">
                        <span>Confirm new password <b>*</b></span>
                        <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
                    </label>

                    <button type="submit" class="lprof-primary-button lprof-full-button">Update password <span>→</span></button>
                </form>
            </section>

            <section class="lprof-help-card">
                <span class="lprof-help-icon">i</span>
                <strong>Need to update your account email?</strong>
                <p>Email changes require a separate verification process. Contact support to protect your account access.</p>
                <a href="{{ url('/contact') }}">Visit support <span>↗</span></a>
            </section>
        </aside>
    </div>
</div>
@endsection