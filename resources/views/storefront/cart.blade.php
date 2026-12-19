@extends('layouts.storefront')

@section('title', 'Your Shopping Cart')
@section('meta_robots', 'noindex,follow')

@section('content')
    <section class="section container">
        <div class="section-heading"><div><span class="eyebrow">Almost time for tea</span><h1>Your shopping cart</h1></div><a class="text-link" href="{{ route('products.index') }}">← Keep shopping</a></div>
        <div id="cart-content" data-cart-content>
            @include('storefront.partials.cart-content')
        </div>
    </section>
@endsection
