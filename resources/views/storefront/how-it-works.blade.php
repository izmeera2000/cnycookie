@extends('layouts.storefront')

@section('title', 'How It Works')
@section('meta_description', 'Learn how to choose Tsiahjiuzhi festive cookies, get the RM 5 bundle saving, arrange delivery or collection, and pay by cash, DuitNow online, or DuitNow on delivery.')

@section('content')
    <section class="how-page-hero">
        <div class="container how-page-hero-inner">
            <span class="eyebrow eyebrow-light">From choosing to checkout</span>
            <h1>Good cookies.<br><em>Easy celebrations.</em></h1>
            <p>Here is how to build your order, get the festive saving and receive your receipt.</p>
        </div>
    </section>

    <section class="section container how-page-steps">
        <div class="section-heading">
            <div><span class="eyebrow">A few simple steps</span><h2>How your order comes together</h2></div>
        </div>
        <div class="how-step-grid">
            <article class="how-step-card"><span>01</span><div><h3>Choose your favourites</h3><p>Shop the cookie catalogue or start with our ready-to-gift festive box.</p></div></article>
            <article class="how-step-card"><span>02</span><div><h3>Build your bundle</h3><p>Add items to your cart. Three or more items earn RM 5 off automatically.</p></div></article>
            <article class="how-step-card"><span>03</span><div><h3>Choose delivery or collection</h3><p>Enter your contact details and select home delivery or self-collection at checkout.</p></div></article>
            <article class="how-step-card"><span>04</span><div><h3>Choose your payment</h3><p>Pay cash, complete DuitNow online, or pay with DuitNow when you receive or collect your order.</p></div></article>
        </div>
    </section>

    <section class="how-page-note">
        <div class="container how-page-note-inner">
            <div><span class="eyebrow eyebrow-light">A little more good fortune</span><h2>Your bundle saving is automatic.</h2><p>Mix different cookies or add multiples of a favourite. The RM 5 discount appears in your cart as soon as your order reaches three items.</p></div>
            <a class="button button-gold" href="{{ route('bundles.index') }}">Build a bundle <span>→</span></a>
        </div>
    </section>

    <section class="closing-note container"><span class="closing-flower">✿</span><p>Ready to make your reunion table a little sweeter?</p><span class="closing-flower">✿</span></section>
@endsection
