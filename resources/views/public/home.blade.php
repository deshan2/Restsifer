@extends('public.layouts.app')

@section('title', 'Rentsifer | Find Your Place to Call Home')

@section('content')

@php
    $homeCities = collect($cities ?? []);
    $homeTypes  = collect($propertyTypes ?? []);

    $rawProperties = $featuredProperties ?? $properties ?? collect();
    if ($rawProperties instanceof \Illuminate\Contracts\Pagination\Paginator) {
        $rawProperties = $rawProperties->items();
    }
    $homeProperties = collect($rawProperties)->take(6);

    $homeFilters  = $filters ?? [];
    $selectedCity = old('city_id', $homeFilters['city_id'] ?? request('city_id'));
    $selectedType = old('property_type_id', $homeFilters['property_type_id'] ?? request('property_type_id'));
    $selectedRent = old('max_rent', $homeFilters['max_rent'] ?? request('max_rent'));

    // ---------- small SVG helper ----------
    $p = [
        'arrow'   => '<path d="M7 17 17 7M8 7h9v9"/>',
        'down'    => '<path d="M12 5v14M6 13l6 6 6-6"/>',
        'pin'     => '<path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'bed'     => '<path d="M3 18V7"/><path d="M3 13h18v5"/><path d="M21 13v-2a3 3 0 0 0-3-3h-7v5"/>',
        'bath'    => '<path d="M4 12h16v3a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4z"/><path d="M6 12V6a2 2 0 0 1 3.4-1.4"/><path d="M7 19l-1 2M17 19l1 2"/>',
        'size'    => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
        'search'  => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'home'    => '<path d="m3 11 9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-5h4v5"/>',
        'check'   => '<path d="m5 12 5 5 9-10"/>',
        'compass' => '<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/>',
        'shield'  => '<path d="M12 3 5 6v5c0 4.5 3 8 7 10 4-2 7-5.5 7-10V6z"/><path d="m9 12 2 2 4-4"/>',
        'chat'    => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/>',
        'coin'    => '<circle cx="12" cy="12" r="9"/><path d="M14.5 9.2c-.6-.8-1.5-1.2-2.5-1.2-1.4 0-2.5.8-2.5 2s1 1.7 2.5 2 2.5.8 2.5 2-1.1 2-2.5 2c-1 0-1.9-.4-2.5-1.2M12 6.5V8m0 8v1.5"/>',
    ];

    $ico = function (string $key, int $size = 18, float $stroke = 1.9) use ($p) {
        return '<svg viewBox="0 0 24 24" width="'.$size.'" height="'.$size.'" fill="none" stroke="currentColor" stroke-width="'.$stroke.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($p[$key] ?? '').'</svg>';
    };

    // ---------- icon by property-type name ----------
    $typeIcons = [
        'apartment'  => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2M10 21v-3h4v3"/>',
        'house'      => '<path d="m3 11 9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-5h4v5"/>',
        'room'       => '<path d="M3 18V8"/><path d="M3 14h18v4"/><path d="M21 14v-2a3 3 0 0 0-3-3h-7v5"/><circle cx="7" cy="11" r="1.6"/>',
        'land'       => '<path d="M3 20h18"/><path d="m4 20 5-9 4 6 3-4 4 7"/>',
        'commercial' => '<path d="M4 9l1.5-5h13L20 9"/><path d="M4 9v11h16V9"/><path d="M4 9a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0A2.7 2.7 0 0 0 20 9"/><path d="M10 20v-5h4v5"/>',
        'default'    => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M16 7l3 3"/>',
    ];

    $typeIcon = function ($name) use ($typeIcons) {
        $n = \Illuminate\Support\Str::lower((string) $name);
        $map = [
            'apartment'  => ['apartment', 'flat', 'condo', 'penthouse', 'studio'],
            'room'       => ['room', 'boarding', 'hostel', 'shared'],
            'house'      => ['house', 'villa', 'bungalow', 'annex', 'townhouse', 'home'],
            'commercial' => ['shop', 'office', 'commercial', 'store', 'warehouse'],
            'land'       => ['land', 'plot', 'bare'],
        ];
        foreach ($map as $key => $words) {
            foreach ($words as $w) {
                if (str_contains($n, $w)) { return '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$typeIcons[$key].'</svg>'; }
            }
        }
        return '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$typeIcons['default'].'</svg>';
    };

    $periodLabels = ['monthly' => 'month', 'weekly' => 'week', 'daily' => 'day', 'yearly' => 'year', 'annually' => 'year'];
@endphp

<div class="hm-page">
<script>document.currentScript.parentElement.classList.add('hm-js');</script>

{{-- ================= HERO ================= --}}
<section class="hm-hero">
    <div class="hm-hero-bg" aria-hidden="true">
        <span class="hm-grid"></span>
        <span class="hm-orb hm-orb-a"></span>
        <span class="hm-orb hm-orb-b"></span>
    </div>

    <div class="hm-wrap hm-hero-grid">
        <div class="hm-hero-copy">
            <div class="hm-eyebrow hm-reveal"><i></i> Find a place that feels like home</div>

            <h1 class="hm-reveal" style="--d:80ms">
                Your next chapter starts with the right
                <span class="hm-rotator" id="hm-rotator" aria-live="polite">
                    <em class="is-on">place.</em>
                    <em>home.</em>
                    <em>space.</em>
                    <em>address.</em>
                </span>
            </h1>

            <p class="hm-lead hm-reveal" style="--d:160ms">
                Discover rental properties that match your lifestyle, your needs and
                your budget. Finding a place to call home should feel simple.
            </p>

            <div class="hm-actions hm-reveal" style="--d:240ms">
                <a href="{{ route('properties.index') }}" class="hm-btn hm-btn-primary">
                    <span>Explore properties</span>{!! $ico('arrow', 17, 2.4) !!}
                </a>
                <a href="#how-it-works" class="hm-btn hm-btn-ghost">
                    <span>How it works</span>{!! $ico('down', 16, 2.2) !!}
                </a>
            </div>

            <ul class="hm-trust hm-reveal" style="--d:320ms">
                <li>{!! $ico('pin', 16) !!} Search by location</li>
                <li>{!! $ico('coin', 16) !!} Filter by budget</li>
                <li>{!! $ico('shield', 16) !!} Clear property details</li>
            </ul>
        </div>

        <div class="hm-collage hm-reveal" style="--d:140ms" id="hm-collage">
            <div class="hm-ring" aria-hidden="true"></div>

            <figure class="hm-frame hm-frame-main" data-depth="10">
                <img src="https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1200&q=85"
                     alt="Modern and welcoming residential interior" fetchpriority="high">
                <span class="hm-shade"></span>
                <figcaption>
                    <small>Your space</small>
                    <strong>Find somewhere you belong.</strong>
                </figcaption>
            </figure>

            <figure class="hm-frame hm-frame-small" data-depth="22">
                <img src="https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=700&q=85"
                     alt="Comfortable living space" loading="lazy">
            </figure>

            <div class="hm-float hm-float-a" data-depth="30">
                <span class="hm-float-ico">{!! $ico('home', 22) !!}</span>
                <div><strong>Find your place</strong><small>Start exploring today</small></div>
            </div>

            <div class="hm-float hm-float-b" data-depth="16">
                <span class="hm-dot"></span> A simpler way to discover rental homes
            </div>
        </div>
    </div>

    {{-- SEARCH --}}
    <div class="hm-wrap">
        <form action="{{ route('properties.index') }}" method="GET" class="hm-search hm-reveal" id="hm-search" style="--d:200ms">
            <div class="hm-field">
                <label for="hm-city">Location</label>
                <div class="hm-control">
                    {!! $ico('pin', 18) !!}
                    <select name="city_id" id="hm-city">
                        <option value="">All locations</option>
                        @foreach($homeCities as $city)
                            <option value="{{ $city->id }}" @selected((string) $selectedCity === (string) $city->id)>{{ $city->city_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="hm-field">
                <label for="hm-type">Property type</label>
                <div class="hm-control">
                    {!! $ico('home', 18) !!}
                    <select name="property_type_id" id="hm-type">
                        <option value="">Any property type</option>
                        @foreach($homeTypes as $type)
                            <option value="{{ $type->id }}" @selected((string) $selectedType === (string) $type->id)>{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="hm-field">
                <label for="hm-rent">Maximum rent</label>
                <div class="hm-control">
                    <span class="hm-cur">LKR</span>
                    <input type="number" name="max_rent" id="hm-rent" min="0" step="1000" placeholder="Your budget" value="{{ $selectedRent }}">
                </div>
            </div>

            <input type="hidden" name="currency" value="LKR">
            <input type="hidden" name="sort" value="newest">

            <button type="submit" class="hm-search-btn">
                {!! $ico('search', 18, 2.3) !!}
                <span>Search</span>
            </button>
        </form>

        @if($homeTypes->isNotEmpty())
            <div class="hm-quick hm-reveal" style="--d:260ms">
                <span>Popular:</span>
                @foreach($homeTypes->take(5) as $type)
                    <a href="{{ route('properties.index', ['property_type_id' => $type->id, 'currency' => 'LKR', 'sort' => 'newest']) }}">{{ $type->name }}</a>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- ================= FEATURED PROPERTIES ================= --}}
<section class="hm-section">
    <div class="hm-wrap">
        <header class="hm-head hm-reveal">
            <div>
                <div class="hm-eyebrow"><i></i> Explore available homes</div>
                <h2 class="hm-h2">Discover places to <em>call home.</em></h2>
                <p>Explore the rental properties currently available on Rentsifer.</p>
            </div>
            <a href="{{ route('properties.index') }}" class="hm-btn hm-btn-ghost">
                <span>View all properties</span>{!! $ico('arrow', 16, 2.4) !!}
            </a>
        </header>

        @if($homeProperties->isNotEmpty())
            <div class="hm-props">
                @foreach($homeProperties as $property)
                    @php
                        $img    = $property->images->first();
                        $imgUrl = $img ? \Illuminate\Support\Facades\Storage::url($img->image_path) : null;
                        $link   = \Illuminate\Support\Facades\Route::has('properties.show')
                                    ? route('properties.show', $property)
                                    : route('properties.index');
                        $period = strtolower((string) ($property->rent_period ?? 'monthly'));
                        $period = $periodLabels[$period] ?? $period;
                        $place  = $property->area->area_name ?? $property->city->city_name ?? 'Location not specified';
                    @endphp

                    <article class="hm-pcard hm-reveal" style="--d:{{ ($loop->index % 3) * 90 }}ms">
                        <div class="hm-pimg">
                            @if($imgUrl)
                                <img src="{{ $imgUrl }}" alt="{{ $img->alt_text ?: $property->title }}" loading="lazy">
                            @else
                                <div class="hm-pph">{!! $ico('home', 38, 1.5) !!}<small>Property image unavailable</small></div>
                            @endif
                            <span class="hm-pshade"></span>
                            <span class="hm-ptag">{{ $property->propertyType->name ?? 'Rental property' }}</span>
                            <div class="hm-pprice">
                                <strong>{{ $property->currency ?? 'LKR' }} {{ number_format((float) $property->rent) }}</strong>
                                <span>/ {{ $period }}</span>
                            </div>
                        </div>

                        <div class="hm-pbody">
                            <h3><a href="{{ $link }}" class="hm-plink">{{ $property->title }}</a></h3>
                            <p class="hm-ploc">{!! $ico('pin', 15) !!} {{ $place }}</p>

                            <div class="hm-pfeat">
                                @if(filled($property->bedrooms))
                                    <span>{!! $ico('bed', 17) !!}<b>{{ $property->bedrooms }}</b> Beds</span>
                                @endif
                                @if(filled($property->bathrooms))
                                    <span>{!! $ico('bath', 17) !!}<b>{{ $property->bathrooms }}</b> Baths</span>
                                @endif
                                @if(filled($property->size))
                                    <span>{!! $ico('size', 17) !!}<b>{{ $property->size }}</b> {{ $property->size_unit ?? '' }}</span>
                                @endif
                            </div>

                            <div class="hm-pmore">View property {!! $ico('arrow', 15, 2.4) !!}</div>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="hm-empty hm-reveal">
                <span class="hm-empty-ico">{!! $ico('home', 32, 1.6) !!}</span>
                <h3>New possibilities are on the way.</h3>
                <p>There are no featured properties to display right now. Check the property listings to explore available options.</p>
                <a href="{{ route('properties.index') }}" class="hm-btn hm-btn-primary">
                    <span>Explore listings</span>{!! $ico('arrow', 17, 2.4) !!}
                </a>
            </div>
        @endif
    </div>
</section>

{{-- ================= CATEGORIES ================= --}}
<section class="hm-section hm-section-alt">
    <div class="hm-wrap">
        <header class="hm-head hm-head-center hm-reveal">
            <div>
                <div class="hm-eyebrow hm-eyebrow-center"><i></i> Explore your options</div>
                <h2 class="hm-h2">Find the right kind of <em>space.</em></h2>
                <p>Start your search with the type of property that suits your lifestyle.</p>
            </div>
        </header>

        @if($homeTypes->isNotEmpty())
            <div class="hm-cats">
                @foreach($homeTypes as $type)
                    <a class="hm-cat hm-reveal" style="--d:{{ ($loop->index % 4) * 70 }}ms"
                       href="{{ route('properties.index', ['property_type_id' => $type->id, 'currency' => 'LKR', 'sort' => 'newest']) }}">
                        <span class="hm-cat-ico">{!! $typeIcon($type->name) !!}</span>
                        <h3>{{ $type->name }}</h3>
                        <span class="hm-cat-go">Explore {!! $ico('arrow', 14, 2.4) !!}</span>
                    </a>
                @endforeach
            </div>
        @else
            <div class="hm-empty hm-reveal"><p>Property categories will appear here when available.</p></div>
        @endif
    </div>
</section>

{{-- ================= WHY ================= --}}
<section class="hm-section">
    <div class="hm-wrap">
        <div class="hm-why">
            <div class="hm-why-copy hm-reveal">
                <div class="hm-eyebrow"><i></i> A better renting experience</div>
                <h2 class="hm-h2">Finding a home should be <em>an exciting journey.</em></h2>
                <p>
                    Rentsifer brings property discovery into one convenient experience.
                    Explore available options, understand the details and connect with
                    property owners.
                </p>
                <a href="{{ url('/about') }}" class="hm-link">Get to know Rentsifer {!! $ico('arrow', 16, 2.4) !!}</a>
            </div>

            <div class="hm-bento">
                <article class="hm-tile hm-tile-wide hm-reveal" style="--d:80ms">
                    <span class="hm-tile-ico">{!! $ico('compass', 24) !!}</span>
                    <h3>Search by what matters</h3>
                    <p>Narrow things down by location, property type and monthly budget.</p>
                </article>
                <article class="hm-tile hm-reveal" style="--d:160ms">
                    <span class="hm-tile-ico">{!! $ico('shield', 24) !!}</span>
                    <h3>Clear details</h3>
                    <p>Features, rent and conditions, presented plainly.</p>
                </article>
                <article class="hm-tile hm-reveal" style="--d:240ms">
                    <span class="hm-tile-ico">{!! $ico('chat', 24) !!}</span>
                    <h3>Direct enquiries</h3>
                    <p>Reach out through the available enquiry options.</p>
                </article>
            </div>
        </div>
    </div>
</section>

{{-- ================= HOW IT WORKS ================= --}}
<section class="hm-section hm-section-alt" id="how-it-works">
    <div class="hm-wrap">
        <header class="hm-head hm-head-center hm-reveal">
            <div>
                <div class="hm-eyebrow hm-eyebrow-center"><i></i> A simple journey</div>
                <h2 class="hm-h2">From searching to <em>settling in.</em></h2>
                <p>A straightforward way to discover and connect with rental properties.</p>
            </div>
        </header>

        <ol class="hm-steps">
            <li class="hm-step hm-reveal">
                <span class="hm-node">1</span>
                <span class="hm-step-ico">{!! $ico('search', 26, 1.8) !!}</span>
                <h3>Explore</h3>
                <p>Browse rental properties and discover options that match your preferred location and budget.</p>
            </li>
            <li class="hm-step hm-reveal" style="--d:110ms">
                <span class="hm-node">2</span>
                <span class="hm-step-ico">{!! $ico('compass', 26, 1.8) !!}</span>
                <h3>Understand</h3>
                <p>Review property information, features, rental details and the conditions before making a decision.</p>
            </li>
            <li class="hm-step hm-reveal" style="--d:220ms">
                <span class="hm-node">3</span>
                <span class="hm-step-ico">{!! $ico('chat', 26, 1.8) !!}</span>
                <h3>Connect</h3>
                <p>Reach out through the available property enquiry options and take your next step.</p>
            </li>
        </ol>
    </div>
</section>

{{-- ================= RENT WITH CARE ================= --}}
<section class="hm-section">
    <div class="hm-wrap hm-care">
        <div class="hm-care-visual hm-reveal">
            <img src="https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=1100&q=85"
                 alt="Comfortable residential living space" loading="lazy">
            <span class="hm-shade"></span>
            <div class="hm-care-label">{!! $ico('shield', 18) !!} Make informed decisions.</div>
        </div>

        <div class="hm-care-copy hm-reveal" style="--d:120ms">
            <div class="hm-eyebrow"><i></i> Rent with care</div>
            <h2 class="hm-h2">A little care goes a long way when <em>choosing a home.</em></h2>
            <p>Take time to understand every property before making a commitment. Stay informed and make decisions with care.</p>

            <ul class="hm-checks">
                <li><span>{!! $ico('check', 14, 2.8) !!}</span>Review property information and rental conditions.</li>
                <li><span>{!! $ico('check', 14, 2.8) !!}</span>Arrange a viewing before committing whenever possible.</li>
                <li><span>{!! $ico('check', 14, 2.8) !!}</span>Verify ownership or the authority to rent the property.</li>
                <li><span>{!! $ico('check', 14, 2.8) !!}</span>Understand deposits, payments and agreements clearly.</li>
            </ul>

            <a href="{{ url('/faq') }}" class="hm-link">Visit our frequently asked questions {!! $ico('arrow', 16, 2.4) !!}</a>
        </div>
    </div>
</section>

{{-- ================= CTA ================= --}}
<section class="hm-section hm-section-last">
    <div class="hm-wrap">
        <div class="hm-cta hm-reveal">
            <div class="hm-cta-glow" aria-hidden="true"></div>
            <div class="hm-cta-rings" aria-hidden="true"></div>
            <div class="hm-eyebrow hm-eyebrow-center"><i></i> Your next home is out there</div>
            <h2>Ready to find a place <em>that feels right?</em></h2>
            <p>Start exploring rental properties and take the first step towards your next home.</p>
            <a href="{{ route('properties.index') }}" class="hm-btn hm-btn-warm">
                <span>Start exploring</span>{!! $ico('arrow', 17, 2.4) !!}
            </a>
        </div>
    </div>
</section>

<script>
(function () {
    var page = document.querySelector('.hm-page');
    if (!page) return;
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* reveal on scroll */
    var items = page.querySelectorAll('.hm-reveal');
    if (reduce || !('IntersectionObserver' in window)) {
        items.forEach(function (el) { el.classList.add('is-in'); });
    } else {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -6% 0px' });
        items.forEach(function (el) { io.observe(el); });
    }

    /* word rotator */
    var words = page.querySelectorAll('#hm-rotator em');
    if (words.length > 1 && !reduce) {
        var i = 0;
        setInterval(function () {
            words[i].classList.remove('is-on');
            i = (i + 1) % words.length;
            words[i].classList.add('is-on');
        }, 2600);
    }

    /* hero parallax (fine pointers only) */
    var collage = document.getElementById('hm-collage');
    if (collage && !reduce && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        var layers = collage.querySelectorAll('[data-depth]');
        collage.addEventListener('pointermove', function (e) {
            var r = collage.getBoundingClientRect();
            var x = (e.clientX - r.left) / r.width - 0.5;
            var y = (e.clientY - r.top) / r.height - 0.5;
            layers.forEach(function (l) {
                var d = parseFloat(l.getAttribute('data-depth'));
                l.style.setProperty('--px', (x * d).toFixed(2) + 'px');
                l.style.setProperty('--py', (y * d).toFixed(2) + 'px');
            });
        });
        collage.addEventListener('pointerleave', function () {
            layers.forEach(function (l) { l.style.setProperty('--px', '0px'); l.style.setProperty('--py', '0px'); });
        });
    }

    /* category spotlight */
    if (!reduce) {
        page.querySelectorAll('.hm-cat, .hm-tile').forEach(function (el) {
            el.addEventListener('pointermove', function (e) {
                var r = el.getBoundingClientRect();
                el.style.setProperty('--mx', (e.clientX - r.left) + 'px');
                el.style.setProperty('--my', (e.clientY - r.top) + 'px');
            });
        });
    }

    /* search loading state */
    var form = document.getElementById('hm-search');
    if (form) {
        form.addEventListener('submit', function () {
            var b = form.querySelector('.hm-search-btn');
            if (b) { b.classList.add('is-loading'); b.querySelector('span').textContent = 'Searching...'; }
        });
    }
})();
</script>
</div>
@endsection