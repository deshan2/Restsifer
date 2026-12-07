@extends('public.layouts.app')

@section('title', 'Contact Rentsifer - We Are Here to Help')

@section('content')
<div class="ct-page">

    {{-- HERO --}}
    <section class="ct-hero">
        <div class="ct-hero-glow ct-glow-one"></div>
        <div class="ct-hero-glow ct-glow-two"></div>

        <div class="ct-container ct-hero-grid">
            <div class="ct-hero-copy">
                <div class="ct-eyebrow">
                    <span class="ct-eyebrow-dot"></span>
                    WE WOULD LOVE TO HEAR FROM YOU
                </div>

                <h1>
                    Let's make<br>
                    something <em>clear.</em>
                </h1>

                <p>
                    Have a question, need a little guidance or want to share
                    something with us? Our team is here to listen and help
                    you find the right way forward.
                </p>

                <div class="ct-hero-note">
                    <span class="ct-note-icon">✳</span>
                    <span>
                        <strong>A real conversation starts here.</strong>
                        <small>Send us a message and tell us how we can help.</small>
                    </span>
                </div>
            </div>

            <div class="ct-hero-visual">
                <div class="ct-visual-image">
                    <img
                        src="https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=1200&q=85"
                        alt="A welcoming modern workspace"
                        fetchpriority="high"
                    >
                    <div class="ct-image-overlay"></div>

                    <div class="ct-image-caption">
                        <span class="ct-caption-mark">r<span>.</span></span>
                        <div>
                            <strong>Here when you need us.</strong>
                            <small>Your Rentsifer support team</small>
                        </div>
                    </div>
                </div>

                <div class="ct-floating-card">
                    <span class="ct-floating-icon">↗</span>
                    <span>
                        <strong>Let's talk</strong>
                        <small>We're listening</small>
                    </span>
                </div>

                <div class="ct-visual-decoration"></div>
            </div>
        </div>

        <div class="ct-hero-bottom">
            <span>QUESTIONS</span>
            <i></i>
            <span>FEEDBACK</span>
            <i></i>
            <span>SUPPORT</span>
            <i></i>
            <span>CONVERSATION</span>
        </div>
    </section>

    {{-- CONTACT INFORMATION --}}
    <section class="ct-info-section">
        <div class="ct-container">
            <div class="ct-section-heading">
                <div>
                    <div class="ct-eyebrow">
                        <span class="ct-eyebrow-dot"></span>
                        GET IN TOUCH
                    </div>
                    <h2>There are a few ways<br>to <em>reach us.</em></h2>
                </div>

                <p>
                    Choose the way that feels easiest. Whether it is a general
                    question or something that needs attention, we are happy
                    to hear from you.
                </p>
            </div>

            <div class="ct-info-grid">
                <article class="ct-info-card">
                    <span class="ct-info-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                            <rect x="3" y="5" width="18" height="14" rx="3"/>
                            <path d="m4 7 8 6 8-6"/>
                        </svg>
                    </span>
                    <span class="ct-info-label">EMAIL</span>
                    <h3>Send us an email</h3>
                    <p>For general questions and anything you'd like to share.</p>
                    <a href="mailto:hello@rentsifer.com">
                        hello@rentsifer.com <span>↗</span>
                    </a>
                </article>

                <article class="ct-info-card ct-info-card-featured">
                    <span class="ct-info-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                            <path d="M12 21s7-4.5 7-11a7 7 0 1 0-14 0c0 6.5 7 11 7 11Z"/>
                            <circle cx="12" cy="10" r="2.5"/>
                        </svg>
                    </span>
                    <span class="ct-info-label">PROPERTY QUESTIONS</span>
                    <h3>Need property help?</h3>
                    <p>Explore available listings and find information about properties.</p>
                    <a href="{{ route('properties.index') }}">
                        Explore properties <span>↗</span>
                    </a>
                </article>

                <article class="ct-info-card">
                    <span class="ct-info-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M9.5 9a2.6 2.6 0 1 1 4.5 1.8c-1.2 1.1-2 1.5-2 3.2"/>
                            <path d="M12 17.5h.01"/>
                        </svg>
                    </span>
                    <span class="ct-info-label">QUICK ANSWERS</span>
                    <h3>Looking for answers?</h3>
                    <p>Find answers to common questions about using Rentsifer.</p>
                    <a href="{{ url('/faq') }}">
                        Visit FAQs <span>↗</span>
                    </a>
                </article>
            </div>
        </div>
    </section>

    {{-- MESSAGE FORM --}}
    <section class="ct-form-section" id="send-message">
        <div class="ct-container ct-form-layout">

            <div class="ct-form-aside">
                <div class="ct-eyebrow">
                    <span class="ct-eyebrow-dot"></span>
                    SEND A MESSAGE
                </div>

                <h2>Tell us what's<br>on your <em>mind.</em></h2>

                <p>
                    A little context helps us understand what you need.
                    Fill in the details and we'll have everything ready
                    for the next step.
                </p>

                <div class="ct-aside-divider"></div>

                <div class="ct-aside-promise">
                    <span class="ct-promise-check">✓</span>
                    <span>
                        <strong>Your details matter.</strong>
                        <small>We treat the information you share with care.</small>
                    </span>
                </div>

                <div class="ct-aside-promise">
                    <span class="ct-promise-check">✓</span>
                    <span>
                        <strong>Every message counts.</strong>
                        <small>Your feedback helps us improve Rentsifer.</small>
                    </span>
                </div>

                <div class="ct-aside-decoration" aria-hidden="true">r.</div>
            </div>

            <div class="ct-form-card">
                <div class="ct-form-card-head">
                    <div>
                        <span class="ct-form-kicker">YOUR MESSAGE</span>
                        <h3>How can we help?</h3>
                    </div>
                    <span class="ct-required-note">* Required fields</span>
                </div>

                <form id="ct-contact-form" class="ct-form" novalidate>
                    <div class="ct-field-grid">
                        <div class="ct-field">
                            <label for="ct-name">Your name <span>*</span></label>
                            <input
                                id="ct-name"
                                name="name"
                                type="text"
                                maxlength="120"
                                placeholder="e.g. Alex Perera"
                                autocomplete="name"
                                required
                            >
                        </div>

                        <div class="ct-field">
                            <label for="ct-email">Email address <span>*</span></label>
                            <input
                                id="ct-email"
                                name="email"
                                type="email"
                                maxlength="255"
                                placeholder="you@example.com"
                                autocomplete="email"
                                required
                            >
                        </div>

                        <div class="ct-field">
                            <label for="ct-phone">Phone number <small>Optional</small></label>
                            <input
                                id="ct-phone"
                                name="phone"
                                type="tel"
                                maxlength="30"
                                placeholder="+94 7X XXX XXXX"
                                autocomplete="tel"
                            >
                        </div>

                        <div class="ct-field">
                            <label for="ct-category">What is this about? <span>*</span></label>
                            <select id="ct-category" name="category" required>
                                <option value="" selected disabled>Select a topic</option>
                                <option value="General enquiry">General enquiry</option>
                                <option value="Property enquiry">Property enquiry</option>
                                <option value="Account assistance">Account assistance</option>
                                <option value="Technical support">Technical support</option>
                                <option value="Feedback or suggestion">Feedback or suggestion</option>
                                <option value="Report an issue">Report an issue</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                    </div>

                    <div class="ct-field">
                        <label for="ct-subject">Subject <span>*</span></label>
                        <input
                            id="ct-subject"
                            name="subject"
                            type="text"
                            maxlength="200"
                            placeholder="A short description of your enquiry"
                            required
                        >
                    </div>

                    <div class="ct-field">
                        <label for="ct-message">Your message <span>*</span></label>
                        <textarea
                            id="ct-message"
                            name="message"
                            rows="6"
                            maxlength="5000"
                            placeholder="Tell us a little more about how we can help..."
                            required
                        ></textarea>
                        <div class="ct-message-meta">
                            <span>Share as much detail as you feel comfortable with.</span>
                            <span id="ct-char-count">0 / 5000</span>
                        </div>
                    </div>

                    <div class="ct-form-consent">
                        <span class="ct-consent-mark">i</span>
                        <p>
                            Please avoid including passwords, payment details
                            or other sensitive personal information in your message.
                        </p>
                    </div>

                    <button type="submit" class="ct-submit">
                        <span>Prepare my message</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M5 12h14M13 6l6 6-6 6"/>
                        </svg>
                    </button>

                    <p class="ct-form-status" id="ct-form-status" role="status" aria-live="polite">
                        The contact form is being connected. Message submission will be available soon.
                    </p>
                </form>
            </div>
        </div>
    </section>

    {{-- FAQ STRIP --}}
    <section class="ct-bottom-section">
        <div class="ct-container">
            <div class="ct-bottom-card">
                <div class="ct-bottom-orb"></div>
                <div class="ct-bottom-copy">
                    <div class="ct-eyebrow ct-eyebrow-light">
                        <span class="ct-eyebrow-dot"></span>
                        STILL EXPLORING?
                    </div>
                    <h2>Your next place<br>could be <em>closer.</em></h2>
                    <p>
                        Browse available properties and discover spaces
                        that could become your next home.
                    </p>
                </div>

                <a href="{{ route('properties.index') }}" class="ct-bottom-button">
                    <span>Explore properties</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M5 12h14M13 6l6 6-6 6"/>
                    </svg>
                </a>
            </div>
        </div>
    </section>

</div>

<script>
(function () {
    var page = document.querySelector('.ct-page');
    if (!page) return;

    var form = page.querySelector('#ct-contact-form');
    var message = page.querySelector('#ct-message');
    var count = page.querySelector('#ct-char-count');
    var status = page.querySelector('#ct-form-status');

    if (message && count) {
        message.addEventListener('input', function () {
            count.textContent = message.value.length + ' / 5000';
        });
    }

    if (form) {
        var submitButton = form.querySelector('.ct-submit');
        var buttonLabel = submitButton ? submitButton.querySelector('span') : null;
        var originalLabel = buttonLabel ? buttonLabel.textContent : 'Prepare my message';
        var csrfMeta = document.querySelector('meta[name="csrf-token"]');
        var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

        form.addEventListener('submit', async function (event) {
            event.preventDefault();

            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            if (!submitButton || submitButton.disabled) return;

            if (!csrfToken) {
                if (status) {
                    status.textContent = 'Security token unavailable. Please refresh the page and try again.';
                    status.classList.add('is-visible', 'is-error');
                }
                return;
            }

            submitButton.disabled = true;
            submitButton.classList.remove('is-success', 'is-error');
            submitButton.classList.add('is-sending');
            submitButton.setAttribute('aria-busy', 'true');

            if (buttonLabel) buttonLabel.textContent = 'Sending...';

            if (status) {
                status.textContent = 'Submitting your message...';
                status.classList.remove('is-error', 'is-success');
                status.classList.add('is-visible');
            }

            try {
                var response = await fetch('/contact', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        name: form.querySelector('#ct-name').value.trim(),
                        email: form.querySelector('#ct-email').value.trim(),
                        phone: form.querySelector('#ct-phone').value.trim(),
                        category: form.querySelector('#ct-category').value,
                        subject: form.querySelector('#ct-subject').value.trim(),
                        message: form.querySelector('#ct-message').value.trim()
                    })
                });

                var result = await response.json().catch(function () {
                    return {};
                });

                if (!response.ok) {
                    var errorMessage = result.message || 'Unable to submit your message. Please try again.';

                    if (response.status === 422 && result.errors) {
                        var firstError = Object.values(result.errors)[0];
                        if (firstError && firstError.length) errorMessage = firstError[0];
                    } else if (response.status === 429) {
                        errorMessage = 'Too many attempts. Please wait before trying again.';
                    } else if (response.status === 419) {
                        errorMessage = 'Your session has expired. Refresh the page and try again.';
                    }

                    throw new Error(errorMessage);
                }

                form.reset();

                if (count && message) {
                    count.textContent = message.value.length + ' / 5000';
                }

                submitButton.classList.add('is-success');

                if (status) {
                    status.textContent = result.message || 'Your message has been submitted successfully. Our team will get back to you.';
                    status.classList.add('is-visible', 'is-success');
                }

                if (buttonLabel) buttonLabel.textContent = 'Message submitted';

            } catch (error) {
                submitButton.classList.add('is-error');

                if (status) {
                    status.textContent = error.message || 'A network error occurred. Please try again.';
                    status.classList.add('is-visible', 'is-error');
                }

                if (buttonLabel) buttonLabel.textContent = 'Try again';

            } finally {
                submitButton.disabled = false;
                submitButton.classList.remove('is-sending');
                submitButton.removeAttribute('aria-busy');

                if (!submitButton.classList.contains('is-success') && buttonLabel) {
                    buttonLabel.textContent = originalLabel;
                }
            }
        });
    }
    var revealItems = page.querySelectorAll('.ct-reveal');
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (reduceMotion || !('IntersectionObserver' in window)) {
        revealItems.forEach(function (item) {
            item.classList.add('is-visible');
        });
    } else {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });

        revealItems.forEach(function (item) {
            observer.observe(item);
        });
    }
})();
</script>
@endsection