@extends('public.layouts.app')

@section('title', 'About Rentsifer - A Better Way to Find Home')

@section('content')
<div class="ab-page">
<script>document.currentScript.parentElement.classList.add('ab-js');</script>

{{-- ============ HERO ============ --}}
<section class="ab-hero">
    <div class="ab-orb ab-orb-1" aria-hidden="true"></div>
    <div class="ab-orb ab-orb-2" aria-hidden="true"></div>

    <div class="ab-wrap ab-hero-grid">
        <div class="ab-hero-copy">
            <div class="ab-eyebrow ab-reveal"><i></i> Get to know Rentsifer</div>

            <h1 class="ab-reveal" style="--d:80ms">
                Finding home<br>should feel <em>different.</em>
            </h1>

            <p class="ab-lead ab-reveal" style="--d:160ms">
                A place to live is more than four walls. It is where everyday
                moments happen, new beginnings take shape and life finds its
                rhythm. Rentsifer makes finding that place a clearer, calmer,
                more thoughtful experience.
            </p>

            <div class="ab-hero-actions ab-reveal" style="--d:240ms">
                <a href="{{ route('properties.index') }}" class="ab-btn ab-btn-primary">
                    <span>Explore properties</span>
                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>
                </a>
                <a href="#our-story" class="ab-btn ab-btn-ghost">Our story</a>
            </div>

            <ul class="ab-pills ab-reveal" style="--d:320ms">
                <li>Clear details</li>
                <li>Thoughtful search</li>
                <li>Responsible renting</li>
            </ul>
        </div>

        <div class="ab-collage ab-reveal" style="--d:140ms">
            <div class="ab-ring" aria-hidden="true"></div>

            <figure class="ab-frame ab-frame-main">
                <img src="https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1400&q=88"
                     alt="Warm, welcoming contemporary home" fetchpriority="high">
                <span class="ab-frame-shade"></span>
                <figcaption>
                    <b class="ab-mark">r<i>.</i></b>
                    <span><strong>A place to belong</strong><small>Your next chapter starts here</small></span>
                </figcaption>
            </figure>

            <figure class="ab-frame ab-frame-small">
                <img src="https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=800&q=85"
                     alt="Comfortable living space" loading="lazy">
            </figure>

            <div class="ab-chip ab-chip-top">
                <span class="ab-dot"></span> Space for the life you want to live
            </div>
        </div>
    </div>
</section>

{{-- ============ MARQUEE ============ --}}
<div class="ab-marquee" aria-hidden="true">
    <div class="ab-marquee-track">
        <span>Clarity</span><i></i><span>Discovery</span><i></i><span>Trust</span><i></i><span>Comfort</span><i></i><span>Home</span><i></i>
        <span>Clarity</span><i></i><span>Discovery</span><i></i><span>Trust</span><i></i><span>Comfort</span><i></i><span>Home</span><i></i>
        <span>Clarity</span><i></i><span>Discovery</span><i></i><span>Trust</span><i></i><span>Comfort</span><i></i><span>Home</span><i></i>
        <span>Clarity</span><i></i><span>Discovery</span><i></i><span>Trust</span><i></i><span>Comfort</span><i></i><span>Home</span><i></i>
    </div>
</div>

{{-- ============ STORY ============ --}}
<section class="ab-section" id="our-story">
    <div class="ab-wrap ab-story">
        <div class="ab-story-label ab-reveal">
            <span class="ab-index">01</span>
            <span>Our story</span>
        </div>

        <div class="ab-story-body">
            <h2 class="ab-h2 ab-reveal">A better starting point<br>for finding <em>your place.</em></h2>

            <p class="ab-story-lead ab-reveal" style="--d:80ms">
                Looking for a home involves many decisions. The process should help
                you understand your options, not make things harder.
            </p>

            <div class="ab-story-cols">
                <p class="ab-reveal" style="--d:120ms">
                    Location, budget, space, facilities and the people involved all
                    matter. Rentsifer brings property discovery and useful
                    information together in one place, so exploring feels simple
                    instead of overwhelming.
                </p>
                <p class="ab-reveal" style="--d:200ms">
                    Our goal is to help people explore available options with
                    greater clarity and take their next steps with confidence, at
                    their own pace and on their own terms.
                </p>
            </div>
        </div>
    </div>
</section>

{{-- ============ MISSION ============ --}}
<section class="ab-section ab-section-tight">
    <div class="ab-wrap">
        <div class="ab-mission ab-reveal">
            <span class="ab-mission-mark" aria-hidden="true">r.</span>
            <div class="ab-eyebrow ab-eyebrow-center"><i></i> Our purpose</div>
            <h2>Make the journey<br>to <em>home</em> feel simpler.</h2>
            <p>
                We aim to create a more straightforward rental discovery experience
                where people can explore property information, compare their
                options and make informed decisions.
            </p>
        </div>
    </div>
</section>

{{-- ============ VALUES ============ --}}
<section class="ab-section">
    <div class="ab-wrap">
        <header class="ab-head ab-reveal">
            <div>
                <div class="ab-eyebrow"><i></i> What matters to us</div>
                <h2 class="ab-h2">Built around the<br>things that <em>matter.</em></h2>
            </div>
            <p>
                A useful property platform should make information easier to
                understand and the next step easier to take.
            </p>
        </header>

        <div class="ab-values">
            <article class="ab-card ab-reveal">
                <span class="ab-card-num">01</span>
                <div class="ab-icon">
                    <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                </div>
                <h3>Clarity</h3>
                <p>Property details are presented clearly, so people can understand what they are exploring and decide based on relevant information.</p>
            </article>

            <article class="ab-card ab-reveal" style="--d:100ms">
                <span class="ab-card-num">02</span>
                <div class="ab-icon">
                    <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/></svg>
                </div>
                <h3>Thoughtful discovery</h3>
                <p>Useful search and filtering make it easier to narrow down choices by location, budget and everyday needs.</p>
            </article>

            <article class="ab-card ab-reveal" style="--d:200ms">
                <span class="ab-card-num">03</span>
                <div class="ab-icon">
                    <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 5 6v5c0 4.5 3 8 7 10 4-2 7-5.5 7-10V6z"/><path d="m9 12 2 2 4-4"/></svg>
                </div>
                <h3>Responsible renting</h3>
                <p>We encourage people to verify property information, communicate carefully and understand the details before making commitments.</p>
            </article>
        </div>
    </div>
</section>

{{-- ============ JOURNEY ============ --}}
<section class="ab-section ab-journey-wrap">
    <div class="ab-wrap ab-journey">
        <div class="ab-journey-head ab-reveal">
            <div class="ab-eyebrow"><i></i> The Rentsifer experience</div>
            <h2 class="ab-h2">From searching<br>to <em>your next step.</em></h2>
            <p>A straightforward way to explore rental options and move forward at your own pace.</p>
            <a href="{{ route('properties.index') }}" class="ab-link">
                Browse properties
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>
            </a>
        </div>

        <ol class="ab-steps">
            <li class="ab-step ab-reveal">
                <span class="ab-node">1</span>
                <div class="ab-step-card">
                    <h3>Explore available properties</h3>
                    <p>Start with locations and property types that match what you are looking for.</p>
                </div>
            </li>
            <li class="ab-step ab-reveal" style="--d:100ms">
                <span class="ab-node">2</span>
                <div class="ab-step-card">
                    <h3>Understand the details</h3>
                    <p>Review the information that matters, from rental details to property features.</p>
                </div>
            </li>
            <li class="ab-step ab-reveal" style="--d:200ms">
                <span class="ab-node">3</span>
                <div class="ab-step-card">
                    <h3>Connect and take the next step</h3>
                    <p>When you find an option worth exploring, follow the available enquiry and viewing process.</p>
                </div>
            </li>
        </ol>
    </div>
</section>

{{-- ============ TRUST ============ --}}
<section class="ab-section">
    <div class="ab-wrap ab-trust">
        <div class="ab-trust-visual ab-reveal">
            <img src="https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=1200&q=85"
                 alt="Comfortable and welcoming living space" loading="lazy">
            <span class="ab-frame-shade"></span>

            <div class="ab-checklist">
                <strong>Before you rent</strong>
                <ul>
                    <li><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg> Review property details</li>
                    <li><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg> Verify the people involved</li>
                    <li><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg> Arrange a viewing</li>
                    <li><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg> Keep agreements documented</li>
                </ul>
            </div>
        </div>

        <div class="ab-trust-copy ab-reveal" style="--d:120ms">
            <div class="ab-eyebrow"><i></i> Search with care</div>
            <h2 class="ab-h2">Good decisions<br>start with <em>good information.</em></h2>
            <p>
                Renting is an important decision. Take time to review property
                details, verify the people involved, arrange a viewing where
                possible and keep your agreements documented. We built Rentsifer
                to make that kind of careful searching easier.
            </p>
            <a href="{{ route('properties.index') }}" class="ab-link">
                Start exploring
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>
            </a>
        </div>
    </div>
</section>

{{-- ============ CLOSING ============ --}}
<section class="ab-section ab-section-last">
    <div class="ab-wrap">
        <div class="ab-closing ab-reveal">
            <div class="ab-closing-glow" aria-hidden="true"></div>
            <div class="ab-eyebrow ab-eyebrow-center"><i></i> Your next chapter</div>
            <h2>Somewhere new.<br><em>Something wonderful.</em></h2>
            <p>Explore rental possibilities and take the first step towards a place that feels right.</p>
            <a href="{{ route('properties.index') }}" class="ab-btn ab-btn-warm">
                <span>Find your place</span>
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>
            </a>
        </div>
    </div>
</section>

<script>
(function () {
    var page = document.querySelector('.ab-page');
    if (!page) return;
    var items = page.querySelectorAll('.ab-reveal');
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (reduce || !('IntersectionObserver' in window)) {
        items.forEach(function (el) { el.classList.add('is-in'); });
    } else {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
        items.forEach(function (el) { io.observe(el); });
    }

    if (!reduce) {
        page.querySelectorAll('.ab-card').forEach(function (card) {
            card.addEventListener('pointermove', function (e) {
                var r = card.getBoundingClientRect();
                card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
                card.style.setProperty('--my', (e.clientY - r.top) + 'px');
            });
        });
    }
})();
</script>
</div>
@endsection