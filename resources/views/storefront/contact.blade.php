@extends('layouts.storefront')

@section('title', 'Get in touch')
@section('meta_description', 'Contact Tsiahjiuzhi with questions about Chinese New Year cookies, festive gift bundles or a large family order.')

@section('content')
    <section class="page-banner"><div class="container page-banner-inner"><span class="eyebrow">We would love to hear from you</span><h1>Send a little note</h1><p>Questions about a cookie, a gift, or a big family order? We are here to help.</p></div></section>
    <section class="section container contact-layout">
        <div class="contact-copy"><span class="contact-flower">✿</span><h2>Good things are better shared.</h2><p>Tell us what you are celebrating and we will help make the cookie table extra special.</p><div class="contact-detail"><span>✉</span><div><strong>Get in touch</strong><br>Send us a message using the form.</div></div><div class="contact-detail"><span>◷</span><div><strong>Kitchen hours</strong><br>Monday – Saturday, 9am – 5pm</div></div></div>
        <form id="contact-form" class="form-card contact-form" action="{{ route('contact.store') }}" method="post">
            @csrf
            <label for="name">Your name <span>*</span></label><input id="name" name="name" value="{{ old('name') }}" required>
            <label for="email">Email address <span>*</span></label><input id="email" type="email" name="email" value="{{ old('email') }}" required>
            <label for="phone">Phone number <span class="optional">(optional)</span></label><input id="phone" name="phone" value="{{ old('phone') }}">
            <label for="message">How can we help? <span>*</span></label><textarea id="message" name="message" rows="5" required>{{ old('message') }}</textarea>
            <button class="button button-red button-full" type="submit">Send your message <span>→</span></button>
        </form>
    </section>
@endsection
