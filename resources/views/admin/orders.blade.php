@extends('layouts.admin')

@section('title', 'Orders')

@section('content')
    @include('admin.partials.orders-page')
    @push('scripts')
        <script src="{{ asset('js/admin-orders.js') }}?v={{ filemtime(public_path('js/admin-orders.js')) }}-{{ filesize(public_path('js/admin-orders.js')) }}" defer></script>
    @endpush
@endsection
