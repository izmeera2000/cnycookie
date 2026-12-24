@extends('layouts.storefront')

@section('title', 'Home')
@section('meta_description', 'Celebrate Chinese New Year 2027 with handmade cookies and festive gift bundles from Tsiahjiuzhi, baked fresh in Malaysia for gifting and reunion tables.')

@section('content')
    <section class="hero">
        <div class="hero-pattern"></div>
        <div class="container hero-inner">
            <div class="hero-copy">
                <span class="eyebrow eyebrow-light">The 2027 festive collection</span>
                <h1>Celebrate a<br><em>sweeter new year.</em></h1>
                <p>Handmade Chinese New Year cookies, baked fresh and shared with love for the Year of the Fire Goat.</p>
                <div class="home-hero-actions">
                    <a class="button button-gold" href="{{ route('products.index') }}">Shop cookies <span>→</span></a>
                    <a class="home-bundle-link" href="{{ route('bundles.index') }}">Explore bundles <span>→</span></a>
                </div>
                <div class="hero-note"><span>✿</span> Freshly baked in small batches</div>
            </div>
            <div class="hero-art" role="img" aria-label="A festive box of golden New Year cookies">
                <div class="hero-orbit orbit-one" data-scroll-speed="0.2"></div><div class="hero-orbit orbit-two" data-scroll-speed="-0.16"></div>
                <span class="hero-sparkle sparkle-one" data-scroll-speed="0.14">✦</span><span class="hero-sparkle sparkle-two" data-scroll-speed="-0.11">✿</span>
                <div class="cookie-jar" data-scroll-speed="0.12"><div class="jar-lid"></div><div class="jar-label">新年快乐</div><div class="jar-cookies"><span class="jar-cookie" data-scroll-phase="0">🍪</span><span class="jar-cookie" data-scroll-phase="1.6">🍪</span><span class="jar-cookie" data-scroll-phase="3.1">🍪</span><span class="jar-cookie" data-scroll-phase="4.7">🍪</span></div></div>
                <div class="hero-stamp" data-scroll-speed="-0.1"><span>BAKED</span><strong>with<br>love</strong><span>2027</span></div>
            </div>
        </div>
        <div class="hero-wave"></div>
    </section>

    <section class="promise-strip">
        <div class="container promise-inner"><span>✿ Small-batch baked</span><span>✿ Family recipes</span><span>✿ Packed for gifting</span><span>✿ Made fresh for CNY</span></div>
    </section>

    <section class="section container">
        <div class="section-heading">
            <div><span class="eyebrow">A festive favourite</span><h2>Our best sellers</h2></div>
            <a class="text-link" href="{{ route('products.index') }}">Browse all cookies <span>→</span></a>
        </div>
        <div class="product-grid">
            @forelse ($products as $product)
                @include('storefront.partials.product-card', ['product' => $product])
            @empty
                <div class="empty-state">Fresh batches are on their way. Check back soon!</div>
            @endforelse
        </div>
    </section>

    <section class="bundle-section">
        <div class="container bundle-panel">
            <div><span class="eyebrow eyebrow-light">Give a little good fortune</span><h2>More favourites, more joy.</h2><p>Build your own festive cookie bundle. Add three or more items and enjoy RM 5 off your order.</p><a class="button button-gold" href="{{ route('bundles.index') }}">Build a bundle <span>→</span></a></div>
            <div class="bundle-art" aria-hidden="true"><span>🎁</span><i>✿</i><b>恭喜发财</b></div>
        </div>
    </section>

    <section class="closing-note container"><span class="closing-flower">✿</span><p>From our family kitchen to your reunion table.</p><span class="closing-flower">✿</span></section>
@endsection

@push('scripts')
    <script src="{{ asset('js/home-parallax.js') }}" defer></script>
@endpush
