@extends('layouts.admin')

@section('title', 'Receipt template')

@section('content')
    <div class="page-header">
        <div><h1 class="page-title">Receipt template</h1><p class="page-subtitle">A live sample of the PDF customers receive after payment.</p></div>
        <a class="button button-red admin-header-button" href="{{ route('admin.orders') }}"><i class="bi bi-receipt"></i> View orders</a>
    </div>
    <div class="receipt-preview-wrap">
        <article class="receipt-paper">
            @include('receipts.content', ['order' => $order])
        </article>
    </div>
@endsection
