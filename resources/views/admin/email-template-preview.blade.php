@extends('layouts.admin')

@section('title', 'Order email template')

@section('content')
    <div class="page-header">
        <div><h1 class="page-title">Order email template</h1><p class="page-subtitle">Preview the admin email sent when a CHIP payment is confirmed.</p></div>
        <a class="button button-outline" href="{{ route('admin.orders') }}"><i class="bi bi-receipt"></i> View orders</a>
    </div>
    <div class="email-preview-wrap">
        <iframe class="email-preview-frame" src="{{ route('admin.email-templates.content') }}" title="Paid order confirmation email preview"></iframe>
    </div>
@endsection
