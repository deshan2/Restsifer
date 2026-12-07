@extends('public.layouts.app')

@section('title', 'Frequently Asked Questions - Rentsifer')

@section('content')
<div class="fq-page">

    {{-- HERO --}}
    <section class="fq-hero">
        <div class="fq-hero-glow fq-glow-one" aria-hidden="true"></div>
        <div class="fq-hero-glow fq-glow-two" aria-hidden="true"></div>

        <div class="fq-container fq-hero-inner">
            <div class="fq-hero-copy">
                <div class="fq-eyebrow">
                    <span class="fq-eyebrow-dot"></span>
                    HERE TO MAKE THINGS CLEAR
                </div>

                <h1>
                    Questions?<br>
                    We've got <em>answers.</em>
                </h1>

                <p>
                    Whether you're searching for a place, listing a property
                    or getting started with Rentsifer, find helpful answers
                    to the things you want to know.
                </p>

                <div class="fq-hero-meta">
                    <span><i></i> Straightforward answers</span>
                    <span><i></i> Helpful guidance</span>
                </div>
            </div>

            <div class="fq-hero-visual" aria-hidden="true">
                <div class="fq-visual-orbit fq-orbit-one"></div>
                <div class="fq-visual-orbit fq-orbit-two"></div>

                <div class="fq-question-card">
                    <span class="fq-card-mark">r<span>.</span></span>
                    <div class="fq-question-symbol">?</div>
                    <strong>A little clarity<br>goes a long way.</strong>
                    <small>Your questions matter to us.</small>
                </div>

                <div class="fq-floating-note fq-note-top">
                    <span>01</span> Explore answers
                </div>
                <div class="fq-floating-note fq-note-bottom">
                    <span class="fq-note-check">✓</span> Find your way forward
                </div>
            </div>
        </div>

        <div class="fq-hero-bottom">
            <span>DISCOVER</span><i></i>
            <span>UNDERSTAND</span><i></i>
            <span>GET STARTED</span><i></i>
            <span>FEEL CONFIDENT</span>
        </div>
    </section>

    {{-- FAQ CONTENT --}}
    <section class="fq-content-section" id="faq-content">
        <div class="fq-container">

            <div class="fq-section-heading">
                <div>
                    <div class="fq-section-label">THE HELP CENTRE</div>
                    <h2>How can we <em>help?</em></h2>
                    <p>Explore the topics or search for a specific answer.</p>
                </div>

                <div class="fq-count">
                    <strong>{{ $faqs->count() }}</strong>
                    <span>{{ $faqs->count() === 1 ? 'ANSWER' : 'ANSWERS' }} AVAILABLE</span>
                </div>
            </div>

            <div class="fq-search-wrap">
                <span class="fq-search-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none">
                        <circle cx="10.8" cy="10.8" r="6.8"></circle>
                        <path d="m16 16 4.2 4.2"></path>
                    </svg>
                </span>

                <input
                    type="search"
                    id="fq-search"
                    class="fq-search"
                    placeholder="Search questions or keywords..."
                    autocomplete="off"
                    aria-label="Search frequently asked questions"
                >

                <span class="fq-search-shortcut" aria-hidden="true">SEARCH</span>
            </div>

            @if($faqCategories->isNotEmpty())
                <div class="fq-category-list" id="fq-categories" aria-label="FAQ categories">
                    <button type="button" class="fq-category is-active" data-category="all" aria-pressed="true">
                        All questions
                        <span>{{ $faqs->count() }}</span>
                    </button>

                    @foreach($faqCategories as $category => $categoryFaqs)
                        <button
                            type="button"
                            class="fq-category"
                            data-category="{{ $category }}"
                            aria-pressed="false"
                        >
                            {{ $category }}
                            <span>{{ $categoryFaqs->count() }}</span>
                        </button>
                    @endforeach
                </div>
            @endif

            <div class="fq-main-grid">
                <div class="fq-question-area">
                    @forelse($faqCategories as $category => $categoryFaqs)
                        <section class="fq-group" data-faq-group="{{ $category }}">
                            <div class="fq-group-heading">
                                <span class="fq-group-index">
                                    {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}
                                </span>
                                <h3>{{ $category }}</h3>
                                <span class="fq-group-count">
                                    {{ str_pad($categoryFaqs->count(), 2, '0', STR_PAD_LEFT) }}
                                    QUESTIONS
                                </span>
                            </div>

                            <div class="fq-accordion">
                                @foreach($categoryFaqs as $faq)
                                    <details class="fq-item" data-faq-item>
                                        <summary>
                                            <span class="fq-question">{{ $faq->question }}</span>
                                            <span class="fq-toggle" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" fill="none">
                                                    <path d="M12 5v14M5 12h14"></path>
                                                </svg>
                                            </span>
                                        </summary>

                                        <div class="fq-answer">
                                            <div class="fq-answer-inner">
                                                {{ $faq->answer }}
                                            </div>
                                        </div>
                                    </details>
                                @endforeach
                            </div>
                        </section>
                    @empty
                        <div class="fq-empty">
                            <span class="fq-empty-symbol">?</span>
                            <h3>Answers are on their way.</h3>
                            <p>Our team is preparing helpful information. In the meantime, feel free to contact us.</p>
                            <a href="{{ route('contact') }}" class="fq-contact-link">
                                Contact our team <span>↗</span>
                            </a>
                        </div>
                    @endforelse

                    <div class="fq-no-results" id="fq-no-results" hidden>
                        <span class="fq-empty-symbol">?</span>
                        <h3>No matching questions found.</h3>
                        <p>Try another keyword or select a different category.</p>
                        <button type="button" id="fq-clear-search">Clear search</button>
                    </div>
                </div>

                <aside class="fq-sidebar">
                    <div class="fq-help-card">
                        <span class="fq-help-icon">✳</span>
                        <div class="fq-help-label">STILL NEED A HAND?</div>
                        <h3>Let's find the answer <em>together.</em></h3>
                        <p>Can't find what you're looking for? Send our team a message and we'll be happy to help.</p>
                        <a href="{{ route('contact') }}" class="fq-help-button">
                            Talk to our team
                            <span>↗</span>
                        </a>
                    </div>

                    <div class="fq-sidebar-note">
                        <span class="fq-note-line"></span>
                        <p>Finding the right place starts with having the right information.</p>
                        <strong>THE RENTSIFER TEAM</strong>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    {{-- BOTTOM CTA --}}
    <section class="fq-bottom-cta">
        <div class="fq-container fq-bottom-inner">
            <div>
                <span class="fq-section-label">YOUR NEXT STEP STARTS HERE</span>
                <h2>Ready to find your <em>place?</em></h2>
                <p>Explore available properties and take a step closer to somewhere that feels right.</p>
            </div>

            <a href="{{ route('properties.index') }}" class="fq-explore-button">
                Explore properties <span>↗</span>
            </a>
        </div>
    </section>

</div>
@endsection