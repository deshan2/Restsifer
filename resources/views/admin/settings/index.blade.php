@extends('admin.layouts.app')

@section('title', 'Platform Settings')
@section('breadcrumb', 'Settings')

@section('content')
<div class="settings-page">
    <div class="admin-page-intro settings-intro">
        <div>
            <span class="settings-eyebrow">PLATFORM CONTROL CENTER</span>
            <h1>Settings <span class="heading-dot">.</span></h1>
            <p>Manage the content, communication details and core configuration of Rentsifer.</p>
        </div>
        <div class="settings-intro-meta">
            <i class="bi bi-shield-check"></i>
            <span>Administrator access</span>
        </div>
    </div>

    @if (session('success'))
        <div class="settings-alert settings-alert-success" role="status">
            <i class="bi bi-check-circle-fill"></i>{{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="settings-alert settings-alert-error" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>
                <strong>Please review the form.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="settings-layout">
        <aside class="settings-navigation" aria-label="Settings sections">
            <span class="settings-nav-caption">CONFIGURATION</span>
            <button type="button" class="settings-tab active" data-settings-tab="faqs">
                <i class="bi bi-question-circle"></i><span>FAQ management</span><i class="bi bi-chevron-right"></i>
            </button>
            <button type="button" class="settings-tab" data-settings-tab="banners">
                <i class="bi bi-images"></i><span>Homepage banners</span><i class="bi bi-chevron-right"></i>
            </button>
            <button type="button" class="settings-tab" data-settings-tab="legal">
                <i class="bi bi-file-earmark-text"></i><span>Legal page content</span><i class="bi bi-chevron-right"></i>
            </button>
            <button type="button" class="settings-tab" data-settings-tab="contact">
                <i class="bi bi-headset"></i><span>Contact details</span><i class="bi bi-chevron-right"></i>
            </button>
            <button type="button" class="settings-tab" data-settings-tab="general">
                <i class="bi bi-sliders"></i><span>Platform configuration</span><i class="bi bi-chevron-right"></i>
            </button>
            <div class="settings-nav-note">
                <i class="bi bi-info-circle"></i>
                <p>Changes are stored in the platform database when you submit a form.</p>
            </div>
        </aside>

        <div class="settings-content">
            <section class="settings-panel active" data-settings-panel="faqs">
                <div class="settings-section-heading">
                    <div>
                        <span class="settings-section-kicker">CONTENT MANAGEMENT</span>
                        <h2>Frequently asked questions</h2>
                        <p>Create and maintain answers to common customer questions.</p>
                    </div>
                    <span class="settings-count">{{ $faqs->count() }} entries</span>
                </div>

                <div class="settings-card settings-create-card">
                    <div class="settings-card-heading">
                        <div class="settings-card-icon"><i class="bi bi-plus-lg"></i></div>
                        <div><h3>Add a FAQ</h3><p>Create a new question and answer.</p></div>
                    </div>
                    <form method="POST" action="{{ route('admin.settings.faqs.store') }}" class="settings-form">
                        @csrf
                        <div class="settings-form-grid">
                            <label class="settings-field">
                                <span>Category</span>
                                <input name="category" maxlength="100" placeholder="e.g. Renting, Payments">
                            </label>
                            <label class="settings-field">
                                <span>Display order</span>
                                <input type="number" name="sort_order" min="0" value="0">
                            </label>
                            <label class="settings-field settings-field-full">
                                <span>Question <b>*</b></span>
                                <input name="question" maxlength="255" required placeholder="Enter the customer question">
                            </label>
                            <label class="settings-field settings-field-full">
                                <span>Answer <b>*</b></span>
                                <textarea name="answer" rows="4" maxlength="20000" required placeholder="Write a clear and helpful answer..."></textarea>
                            </label>
                        </div>
                        <div class="settings-form-footer">
                            <label class="settings-check"><input type="checkbox" name="is_active" value="1" checked><span>Publish this FAQ</span></label>
                            <button class="settings-primary-btn" type="submit"><i class="bi bi-plus-lg"></i> Add FAQ</button>
                        </div>
                    </form>
                </div>

                <div class="settings-list-heading"><h3>Existing FAQs</h3><span>{{ $faqs->count() }} total</span></div>
                @forelse ($faqs as $faq)
                    <article class="settings-card settings-record-card">
                        <div class="settings-record-top">
                            <div>
                                <span class="settings-record-label">FAQ #{{ $faq->id }} · {{ $faq->category ?: 'Uncategorised' }}</span>
                                <h3>{{ $faq->question }}</h3>
                            </div>
                            <span class="settings-status {{ $faq->is_active ? 'is-active' : 'is-inactive' }}">{{ $faq->is_active ? 'Published' : 'Draft' }}</span>
                        </div>
                        <form method="POST" action="{{ route('admin.settings.faqs.update', $faq) }}" class="settings-form">
                            @csrf
                            @method('PUT')
                            <div class="settings-form-grid">
                                <label class="settings-field"><span>Category</span><input name="category" maxlength="100" value="{{ $faq->category }}"></label>
                                <label class="settings-field"><span>Display order</span><input type="number" name="sort_order" min="0" value="{{ $faq->sort_order }}"></label>
                                <label class="settings-field settings-field-full"><span>Question</span><input name="question" maxlength="255" required value="{{ $faq->question }}"></label>
                                <label class="settings-field settings-field-full"><span>Answer</span><textarea name="answer" rows="3" maxlength="20000" required>{{ $faq->answer }}</textarea></label>
                            </div>
                            <div class="settings-form-footer">
                                <label class="settings-check"><input type="checkbox" name="is_active" value="1" @checked($faq->is_active)><span>Published</span></label>
                                <div class="settings-actions">
                                    <button class="settings-primary-btn" type="submit"><i class="bi bi-check2"></i> Save changes</button>
                                </div>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('admin.settings.faqs.delete', $faq) }}" class="settings-delete-form" onsubmit="return confirm('Delete this FAQ? This cannot be undone.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="settings-danger-btn"><i class="bi bi-trash3"></i> Delete FAQ</button>
                        </form>
                    </article>
                @empty
                    <div class="settings-empty"><i class="bi bi-chat-square-text"></i><strong>No FAQs yet</strong><span>Create the first FAQ using the form above.</span></div>
                @endforelse
            </section>

            <section class="settings-panel" data-settings-panel="banners" hidden>
                <div class="settings-section-heading">
                    <div><span class="settings-section-kicker">HOMEPAGE CONTENT</span><h2>Homepage banners</h2><p>Manage promotional banners and their display schedule.</p></div>
                    <span class="settings-count">{{ $banners->count() }} banners</span>
                </div>

                <div class="settings-card settings-create-card">
                    <div class="settings-card-heading">
                        <div class="settings-card-icon"><i class="bi bi-image"></i></div>
                        <div><h3>Create a banner</h3><p>Upload an image and configure its placement.</p></div>
                    </div>
                    <form method="POST" action="{{ route('admin.settings.banners.store') }}" enctype="multipart/form-data" class="settings-form">
                        @csrf
                        <div class="settings-form-grid">
                            <label class="settings-field"><span>Banner title <b>*</b></span><input name="title" required maxlength="255"></label>
                            <label class="settings-field"><span>Placement <b>*</b></span><select name="placement" required><option value="home">Homepage</option><option value="search">Search page</option><option value="general">General</option></select></label>
                            <label class="settings-field settings-field-full"><span>Subtitle</span><textarea name="subtitle" rows="2" maxlength="2000"></textarea></label>
                            <label class="settings-field"><span>Banner image</span><input type="file" name="image" accept=".jpg,.jpeg,.png,.webp"></label>
                            <label class="settings-field"><span>Display order</span><input type="number" name="sort_order" min="0" value="0"></label>
                            <label class="settings-field"><span>Button text</span><input name="button_text" maxlength="255" placeholder="Explore properties"></label>
                            <label class="settings-field"><span>Button URL</span><input type="url" name="button_url" maxlength="2048" placeholder="https://..."></label>
                            <label class="settings-field"><span>Starts at</span><input type="datetime-local" name="starts_at"></label>
                            <label class="settings-field"><span>Ends at</span><input type="datetime-local" name="ends_at"></label>
                        </div>
                        <div class="settings-form-footer">
                            <label class="settings-check"><input type="checkbox" name="is_active" value="1" checked><span>Activate banner</span></label>
                            <button class="settings-primary-btn" type="submit"><i class="bi bi-plus-lg"></i> Create banner</button>
                        </div>
                    </form>
                </div>

                <div class="settings-list-heading"><h3>Existing banners</h3><span>{{ $banners->count() }} total</span></div>
                @forelse ($banners as $banner)
                    <article class="settings-card settings-record-card">
                        <div class="settings-record-top">
                            <div><span class="settings-record-label">BANNER #{{ $banner->id }} · {{ $banner->placement }}</span><h3>{{ $banner->title }}</h3></div>
                            <span class="settings-status {{ $banner->is_active ? 'is-active' : 'is-inactive' }}">{{ $banner->is_active ? 'Active' : 'Inactive' }}</span>
                        </div>
                        @if ($banner->image_path)
                            <div class="settings-banner-preview"><img src="{{ asset('storage/' . $banner->image_path) }}" alt="{{ $banner->title }}"></div>
                        @endif
                        <form method="POST" action="{{ route('admin.settings.banners.update', $banner) }}" enctype="multipart/form-data" class="settings-form">
                            @csrf
                            @method('PUT')
                            <div class="settings-form-grid">
                                <label class="settings-field"><span>Title</span><input name="title" required maxlength="255" value="{{ $banner->title }}"></label>
                                <label class="settings-field"><span>Placement</span><select name="placement"><option value="home" @selected($banner->placement === 'home')>Homepage</option><option value="search" @selected($banner->placement === 'search')>Search page</option><option value="general" @selected($banner->placement === 'general')>General</option></select></label>
                                <label class="settings-field settings-field-full"><span>Subtitle</span><textarea name="subtitle" rows="2">{{ $banner->subtitle }}</textarea></label>
                                <label class="settings-field"><span>Replace image</span><input type="file" name="image" accept=".jpg,.jpeg,.png,.webp"></label>
                                <label class="settings-field"><span>Display order</span><input type="number" name="sort_order" min="0" value="{{ $banner->sort_order }}"></label>
                                <label class="settings-field"><span>Button text</span><input name="button_text" value="{{ $banner->button_text }}"></label>
                                <label class="settings-field"><span>Button URL</span><input type="url" name="button_url" value="{{ $banner->button_url }}"></label>
                                <label class="settings-field"><span>Starts at</span><input type="datetime-local" name="starts_at" value="{{ $banner->starts_at?->format('Y-m-d\TH:i') }}"></label>
                                <label class="settings-field"><span>Ends at</span><input type="datetime-local" name="ends_at" value="{{ $banner->ends_at?->format('Y-m-d\TH:i') }}"></label>
                            </div>
                            <div class="settings-form-footer">
                                <label class="settings-check"><input type="checkbox" name="is_active" value="1" @checked($banner->is_active)><span>Active</span></label>
                                <button class="settings-primary-btn" type="submit"><i class="bi bi-check2"></i> Save banner</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('admin.settings.banners.delete', $banner) }}" class="settings-delete-form" onsubmit="return confirm('Delete this banner and its uploaded image?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="settings-danger-btn"><i class="bi bi-trash3"></i> Delete banner</button>
                        </form>
                    </article>
                @empty
                    <div class="settings-empty"><i class="bi bi-images"></i><strong>No banners created</strong><span>Create a homepage banner using the form above.</span></div>
                @endforelse
            </section>

            <section class="settings-panel" data-settings-panel="legal" hidden>
                <div class="settings-section-heading">
                    <div><span class="settings-section-kicker">POLICIES & COMPLIANCE</span><h2>Legal page content</h2><p>Maintain terms, privacy policies and other legal documents.</p></div>
                    <span class="settings-count">{{ $legalPages->count() }} pages</span>
                </div>

                <div class="settings-card settings-create-card">
                    <div class="settings-card-heading"><div class="settings-card-icon"><i class="bi bi-file-earmark-plus"></i></div><div><h3>Create a legal page</h3><p>Use plain text content. It is stored safely and escaped in this editor.</p></div></div>
                    <form method="POST" action="{{ route('admin.settings.legal.store') }}" class="settings-form">
                        @csrf
                        <div class="settings-form-grid">
                            <label class="settings-field"><span>Page title <b>*</b></span><input name="title" required maxlength="255" placeholder="Privacy Policy"></label>
                            <label class="settings-field"><span>URL slug <b>*</b></span><input name="slug" required maxlength="255" pattern="[A-Za-z0-9_-]+" placeholder="privacy-policy"></label>
                            <label class="settings-field"><span>Version</span><input name="version" maxlength="50" placeholder="1.0"></label>
                            <label class="settings-field settings-field-full"><span>Page content <b>*</b></span><textarea name="content" rows="9" required maxlength="50000" placeholder="Enter legal page content..."></textarea></label>
                        </div>
                        <div class="settings-form-footer">
                            <label class="settings-check"><input type="checkbox" name="is_published" value="1"><span>Publish immediately</span></label>
                            <button class="settings-primary-btn" type="submit"><i class="bi bi-plus-lg"></i> Create page</button>
                        </div>
                    </form>
                </div>

                <div class="settings-list-heading"><h3>Legal documents</h3><span>{{ $legalPages->count() }} total</span></div>
                @forelse ($legalPages as $legalPage)
                    <article class="settings-card settings-record-card">
                        <div class="settings-record-top">
                            <div><span class="settings-record-label">/{{ $legalPage->slug }} · {{ $legalPage->version ?: 'No version' }}</span><h3>{{ $legalPage->title }}</h3></div>
                            <span class="settings-status {{ $legalPage->is_published ? 'is-active' : 'is-inactive' }}">{{ $legalPage->is_published ? 'Published' : 'Draft' }}</span>
                        </div>
                        <form method="POST" action="{{ route('admin.settings.legal.update', $legalPage) }}" class="settings-form">
                            @csrf
                            @method('PUT')
                            <div class="settings-form-grid">
                                <label class="settings-field"><span>Page title</span><input name="title" required maxlength="255" value="{{ $legalPage->title }}"></label>
                                <label class="settings-field"><span>URL slug</span><input name="slug" required maxlength="255" pattern="[A-Za-z0-9_-]+" value="{{ $legalPage->slug }}"></label>
                                <label class="settings-field"><span>Version</span><input name="version" maxlength="50" value="{{ $legalPage->version }}"></label>
                                <label class="settings-field settings-field-full"><span>Page content</span><textarea name="content" rows="8" required maxlength="50000">{{ $legalPage->content }}</textarea></label>
                            </div>
                            <div class="settings-form-footer">
                                <label class="settings-check"><input type="checkbox" name="is_published" value="1" @checked($legalPage->is_published)><span>Published</span></label>
                                <button class="settings-primary-btn" type="submit"><i class="bi bi-check2"></i> Save document</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('admin.settings.legal.delete', $legalPage) }}" class="settings-delete-form" onsubmit="return confirm('Delete this legal page?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="settings-danger-btn"><i class="bi bi-trash3"></i> Delete page</button>
                        </form>
                    </article>
                @empty
                    <div class="settings-empty"><i class="bi bi-file-earmark-text"></i><strong>No legal pages yet</strong><span>Create a policy document using the form above.</span></div>
                @endforelse
            </section>

            <section class="settings-panel" data-settings-panel="contact" hidden>
                <div class="settings-section-heading">
                    <div><span class="settings-section-kicker">CUSTOMER COMMUNICATION</span><h2>Contact details</h2><p>Configure the contact information displayed by the platform.</p></div>
                    <span class="settings-count">PUBLIC DETAILS</span>
                </div>
                <div class="settings-card">
                    <div class="settings-card-heading"><div class="settings-card-icon"><i class="bi bi-telephone"></i></div><div><h3>Public contact information</h3><p>These values are marked as public platform settings.</p></div></div>
                    <form method="POST" action="{{ route('admin.settings.platform.update') }}" class="settings-form">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="general[site_name]" value="{{ $generalSettings->get('site_name')?->value ?? 'Rentsifer' }}">
                        <input type="hidden" name="general[currency]" value="{{ $generalSettings->get('currency')?->value ?? 'LKR' }}">
                        <input type="hidden" name="general[timezone]" value="{{ $generalSettings->get('timezone')?->value ?? 'Asia/Colombo' }}">
                        <input type="hidden" name="general[tagline]" value="{{ $generalSettings->get('tagline')?->value ?? '' }}">
                        <input type="hidden" name="general[maintenance_mode]" value="{{ $generalSettings->get('maintenance_mode')?->value ?? '0' }}">
                        <div class="settings-form-grid">
                            <label class="settings-field"><span>Contact email</span><input type="email" name="contact[email]" value="{{ $contactSettings->get('email')?->value ?? '' }}" placeholder="support@example.com"></label>
                            <label class="settings-field"><span>Phone number</span><input name="contact[phone]" value="{{ $contactSettings->get('phone')?->value ?? '' }}" placeholder="+94 ..."></label>
                            <label class="settings-field"><span>WhatsApp number</span><input name="contact[whatsapp]" value="{{ $contactSettings->get('whatsapp')?->value ?? '' }}" placeholder="+94 ..."></label>
                            <label class="settings-field settings-field-full"><span>Business address</span><textarea name="contact[address]" rows="3" maxlength="1000">{{ $contactSettings->get('address')?->value ?? '' }}</textarea></label>
                        </div>
                        <div class="settings-form-footer"><span class="settings-form-hint"><i class="bi bi-globe2"></i> Public-facing contact settings</span><button class="settings-primary-btn" type="submit"><i class="bi bi-check2"></i> Save contact details</button></div>
                    </form>
                </div>
            </section>

            <section class="settings-panel" data-settings-panel="general" hidden>
                <div class="settings-section-heading">
                    <div><span class="settings-section-kicker">CORE PLATFORM</span><h2>Platform configuration</h2><p>Manage the basic identity and regional preferences.</p></div>
                    <span class="settings-count">SYSTEM</span>
                </div>
                <div class="settings-card">
                    <div class="settings-card-heading"><div class="settings-card-icon"><i class="bi bi-gear"></i></div><div><h3>General preferences</h3><p>These settings are stored privately for platform administration.</p></div></div>
                    <form method="POST" action="{{ route('admin.settings.platform.update') }}" class="settings-form">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="contact[email]" value="{{ $contactSettings->get('email')?->value ?? '' }}">
                        <input type="hidden" name="contact[phone]" value="{{ $contactSettings->get('phone')?->value ?? '' }}">
                        <input type="hidden" name="contact[whatsapp]" value="{{ $contactSettings->get('whatsapp')?->value ?? '' }}">
                        <input type="hidden" name="contact[address]" value="{{ $contactSettings->get('address')?->value ?? '' }}">
                        <div class="settings-form-grid">
                            <label class="settings-field"><span>Platform name <b>*</b></span><input name="general[site_name]" required maxlength="100" value="{{ $generalSettings->get('site_name')?->value ?? 'Rentsifer' }}"></label>
                            <label class="settings-field"><span>Tagline</span><input name="general[tagline]" maxlength="255" value="{{ $generalSettings->get('tagline')?->value ?? '' }}"></label>
                            <label class="settings-field"><span>Default currency <b>*</b></span><select name="general[currency]"><option value="LKR" @selected(($generalSettings->get('currency')?->value ?? 'LKR') === 'LKR')>LKR — Sri Lankan Rupee</option><option value="USD" @selected(($generalSettings->get('currency')?->value ?? '') === 'USD')>USD — US Dollar</option><option value="EUR" @selected(($generalSettings->get('currency')?->value ?? '') === 'EUR')>EUR — Euro</option><option value="GBP" @selected(($generalSettings->get('currency')?->value ?? '') === 'GBP')>GBP — Pound Sterling</option></select></label>
                            <label class="settings-field"><span>Timezone <b>*</b></span><select name="general[timezone]"><option value="Asia/Colombo" @selected(($generalSettings->get('timezone')?->value ?? 'Asia/Colombo') === 'Asia/Colombo')>Asia/Colombo</option><option value="UTC" @selected(($generalSettings->get('timezone')?->value ?? '') === 'UTC')>UTC</option><option value="Asia/Dubai" @selected(($generalSettings->get('timezone')?->value ?? '') === 'Asia/Dubai')>Asia/Dubai</option><option value="Europe/London" @selected(($generalSettings->get('timezone')?->value ?? '') === 'Europe/London')>Europe/London</option></select></label>
                        </div>
                        <div class="settings-form-footer">
                            <label class="settings-check"><input type="checkbox" name="general[maintenance_mode]" value="1" @checked(($generalSettings->get('maintenance_mode')?->value ?? '0') === '1')><span>Maintenance mode setting</span></label>
                            <button class="settings-primary-btn" type="submit"><i class="bi bi-check2"></i> Save configuration</button>
                        </div>
                        <p class="settings-warning-note"><i class="bi bi-exclamation-circle"></i> Saving the maintenance mode preference only stores its configuration value. It does not activate Laravel maintenance mode.</p>
                    </form>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection