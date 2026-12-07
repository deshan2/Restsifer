@extends('public.layouts.app')

@section('title', $document['title'] . ' | Rentsifer')

@section('content')
<section class="legal-page">
    <div class="legal-page-glow" aria-hidden="true"></div>

    <div class="legal-container">
        <nav class="legal-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a>
            <span>/</span>
            <span>Legal</span>
            <span>/</span>
            <span>{{ $document['title'] }}</span>
        </nav>

        <header class="legal-hero">
            <span class="legal-eyebrow">RENTSIFER · POLICIES & INFORMATION</span>
            <h1>{{ $document['title'] }}</h1>
            <p>{{ $document['intro'] }}</p>
            <div class="legal-meta">
                <span><i class="bi bi-shield-check"></i> Rentsifer policies</span>
                <span><i class="bi bi-file-earmark-text"></i> Version {{ $document['version'] }}</span>
                @if($document['published_at'])
                    <span><i class="bi bi-calendar3"></i> Updated {{ $document['published_at']->format('d M Y') }}</span>
                @else
                    <span><i class="bi bi-info-circle"></i> General platform policy</span>
                @endif
            </div>
        </header>

        <div class="legal-layout">
            <aside class="legal-sidebar">
                <span class="legal-sidebar-title">LEGAL DOCUMENTS</span>
                <a href="{{ url('/legal/terms') }}" class="{{ $slug === 'terms' ? 'is-current' : '' }}">Terms of Service</a>
                <a href="{{ url('/legal/privacy') }}" class="{{ $slug === 'privacy' ? 'is-current' : '' }}">Privacy Policy</a>
                <a href="{{ url('/legal/cookies') }}" class="{{ $slug === 'cookies' ? 'is-current' : '' }}">Cookie Notice</a>
                <a href="{{ url('/legal/listing-rules') }}" class="{{ $slug === 'listing-rules' ? 'is-current' : '' }}">Listing Rules</a>
                <a href="{{ url('/legal/prohibited-content') }}" class="{{ $slug === 'prohibited-content' ? 'is-current' : '' }}">Prohibited Content</a>
                <a href="{{ url('/legal/disclaimer') }}" class="{{ $slug === 'disclaimer' ? 'is-current' : '' }}">Disclaimer</a>
            </aside>

            <article class="legal-content">
                <div class="legal-content-heading">
                    <span>OFFICIAL DOCUMENT</span>
                    <i class="bi bi-shield-lock"></i>
                </div>

                @foreach($document['sections'] as $section)
                    <section class="legal-section">
                        @if($section['heading'])
                            <h2>{{ $section['heading'] }}</h2>
                        @endif
                        <div class="legal-section-body">{!! nl2br(e($section['body'])) !!}</div>
                    </section>
                @endforeach

                <div class="legal-contact">
                    <div>
                        <strong>Need clarification?</strong>
                        <p>Contact the Rentsifer team if you have questions about this document.</p>
                    </div>
                    <a href="{{ route('contact') }}">Contact us <span>→</span></a>
                </div>
            </article>
        </div>
    </div>
</section>
@endsection