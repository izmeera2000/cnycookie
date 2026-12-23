@extends('layouts.storefront')

@section('title', 'Festive Bundles')
@section('meta_description', 'Explore Tsiahjiuzhi Chinese New Year 2027 cookie gift boxes and build-your-own bundles. Add three items to your cart to save RM 5.')

@section('content')
    <section class="bundle-refresh-hero">
        <div class="container bundle-refresh-inner">
            <div class="bundle-refresh-copy">
                <span class="eyebrow eyebrow-light">The 2027 sharing collection</span>
                <h1>Bring a little<br><em>good fortune.</em></h1>
                <p>Choose a ready-to-gift box or mix your favourite cookies for the reunion table. Add any three items to your cart and save RM 5 automatically.</p>
                <div class="bundle-refresh-actions">
                    <a class="button button-gold" href="#bundle-options">Explore the bundles <span>↓</span></a>
                    <a class="bundle-refresh-link" href="{{ route('how-it-works') }}">How it works <span>→</span></a>
                </div>
            </div>
            <div class="bundle-refresh-art" aria-hidden="true">
                <span class="bundle-refresh-seal">CNY<br><strong>2027</strong></span>
                <div class="bundle-refresh-art-card">
                    <span>✿</span>
                    <strong>Made for<br>sharing</strong>
                    <small>恭喜发财</small>
                </div>
                <div class="bundle-refresh-offer"><strong>RM 5 OFF</strong><span>when you choose 3+</span></div>
            </div>
        </div>
    </section>

    <section class="section container bundle-options" id="bundle-options">
        <div class="section-heading">
            <div><span class="eyebrow">Two ways to make it special</span><h1>Choose your kind of bundle</h1></div>
        </div>
        <div class="bundle-choice-grid">
            @if ($giftBox)
                <article class="bundle-ready-card">
                    <div class="bundle-ready-photo">
                        <img src="{{ $giftBox->image_url }}" alt="{{ $giftBox->name }}" loading="lazy">
                        <span>READY TO GIFT</span>
                    </div>
                    <div class="bundle-ready-info">
                        <div><span class="eyebrow">The easy crowd-pleaser</span><h2>{{ $giftBox->name }}</h2></div>
                        <p>{{ $giftBox->description }}</p>
                        <div class="bundle-ready-buy"><strong>RM {{ number_format($giftBox->price, 2) }}</strong><span>one gift box</span></div>
                        <form action="{{ route('cart.store') }}" method="post" data-cart-form>
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $giftBox->id }}">
                            <input type="hidden" name="quantity" value="1">
                            <button class="button button-red button-full" type="submit" @disabled($giftBox->stock < 1)>
                                {{ $giftBox->stock > 0 ? 'Add gift box to cart' : 'Sold out' }}
                            </button>
                        </form>
                    </div>
                </article>
            @endif
            <article class="bundle-mix-card">
                <span class="bundle-mix-icon" aria-hidden="true">✿</span>
                <span class="eyebrow eyebrow-light">Made your way</span>
                <h2>Mix, match<br>and make it yours.</h2>
                <p>Choose any cookies you love. Add three or more items and your RM 5 saving appears automatically in the cart.</p>
                <div class="bundle-mix-tags"><span>Traditional</span><span>Crispy</span><span>Assorted</span></div>
                <a class="button button-gold" href="#mix-and-match">Pick your favourites <span>↓</span></a>
            </article>
        </div>
    </section>

    @if ($bundlePromotions->isNotEmpty())
        <section class="section container bundle-selection" id="bundle-promotions">
            <div class="section-heading">
                <div><span class="eyebrow">Three ready-to-gift sets</span><h2>Festive bundle promotions</h2><p>Choose a KW set and add it straight to your cart.</p></div>
            </div>
            <div class="product-grid">
                @foreach ($bundlePromotions as $product)
                    @include('storefront.partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </section>
    @endif

    <section class="section container bundle-selection" id="mix-and-match">
        <div class="section-heading">
            <div><span class="eyebrow">Your reunion-table favourites</span><h2>Build your own bundle</h2><p>Add any three or more items to unlock RM 5 off.</p></div>
            <a class="text-link" href="{{ route('how-it-works') }}">How it works <span>→</span></a>
        </div>
        <div class="product-grid">
            @forelse ($products as $product)
                @include('storefront.partials.product-card', ['product' => $product])
            @empty
                <div class="empty-state">Fresh batches are on their way. Check back soon!</div>
            @endforelse
        </div>
    </section>

    <section class="bundle-help container">
        <span>✿</span>
        <div><strong>New to our festive bundles?</strong><p>See how the discount, checkout and receipt work.</p></div>
        <a class="button button-outline" href="{{ route('how-it-works') }}">Read the guide <span>→</span></a>
    </section>
@endsection
