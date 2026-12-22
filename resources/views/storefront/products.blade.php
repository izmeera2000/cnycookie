@extends('layouts.storefront')

@section('title', 'Our Festive Cookies')
@section('meta_description', 'Shop handmade Chinese New Year cookies from Tsiahjiuzhi, including pineapple tarts, kuih bangkit and other festive favourites, baked fresh in Malaysia.')

@section('content')
    <section class="page-banner">
        <div class="container page-banner-inner">
            <div class="page-banner-copy">
                <span class="eyebrow">A little joy in every jar</span>
                <h1>Our festive cookies</h1>
                <p>Traditional flavours, made fresh for sharing.</p>
            </div>
            @if ($products->isNotEmpty())
                <div class="page-banner-photo">
                    <img src="{{ $products->first()->image_url }}" alt="{{ $products->first()->name }}">
                </div>
            @endif
        </div>
    </section>
    <section class="section container catalog-layout">
        <aside class="category-sidebar">
            <h2>Shop by category</h2>
            <a class="{{ $selectedCategory === '' ? 'selected' : '' }}" href="{{ route('products.index') }}">All cookies</a>
            @foreach ($categories as $category)
                <a class="{{ $selectedCategory === $category ? 'selected' : '' }}" href="{{ route('products.index', ['category' => $category, 'q' => $search]) }}">{{ $category }}</a>
            @endforeach
            <div class="sidebar-promo"><span>🐐</span><strong>2027<br>Year of the Fire Goat</strong><small>Made to bring everyone together.</small></div>
        </aside>
        <div class="catalog-main">
            <form class="search-bar" action="{{ route('products.index') }}" method="get">
                @if ($selectedCategory)<input type="hidden" name="category" value="{{ $selectedCategory }}">@endif
                <input type="search" name="q" value="{{ $search }}" placeholder="Find your new favourite…" aria-label="Search cookies">
                <button type="submit" aria-label="Search">⌕</button>
            </form>
            <div class="catalog-meta"><span>{{ $products->count() }} lovely {{ \Illuminate\Support\Str::plural('cookie', $products->count()) }}</span><span>Freshly baked in small batches</span></div>
            <div class="product-grid">
                @forelse ($products as $product)
                    @include('storefront.partials.product-card', ['product' => $product])
                @empty
                    <div class="empty-state">No cookies match that search. Try another flavour.</div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
