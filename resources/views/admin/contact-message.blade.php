@extends('layouts.admin')

@section('title', 'Contact message from '.$message->name)

@section('content')
    <div class="page-header order-show-header">
        <div>
            <h1 class="page-title">Message from {{ $message->name }}</h1>
            <p class="page-subtitle">Received {{ $message->created_at->format('d M Y · H:i') }}</p>
        </div>
        <a class="button button-outline admin-header-button" href="{{ route('admin.contact-messages') }}"><i class="bi bi-arrow-left"></i> All messages</a>
    </div>

    <div class="order-show-grid">
        <section class="card admin-panel order-show-main">
            <div class="admin-panel-heading">
                <div><h2>Message</h2><p>Customer enquiry</p></div>
            </div>
            <div class="p-3" style="white-space: pre-wrap;">{{ $message->message }}</div>
        </section>

        <aside class="order-show-sidebar">
            <section class="card admin-panel">
                <div class="admin-panel-heading"><div><h2>Customer</h2><p>Reply by email or phone</p></div></div>
                <dl class="order-show-details">
                    <div><dt>Name</dt><dd>{{ $message->name }}</dd></div>
                    <div><dt>Email</dt><dd><a href="mailto:{{ $message->email }}">{{ $message->email }}</a></dd></div>
                    <div><dt>Phone</dt><dd>{{ $message->phone ? $message->phone : 'Not provided' }}</dd></div>
                    @if ($message->phone)
                        <div><dt>Call</dt><dd><a href="tel:{{ $message->phone }}">{{ $message->phone }}</a></dd></div>
                    @endif
                </dl>
                <div class="order-show-actions">
                    <a class="button button-red" href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: Your message to '.config('app.name')) }}">
                        <i class="bi bi-envelope"></i> Reply by email
                    </a>
                </div>
            </section>
        </aside>
    </div>
@endsection
