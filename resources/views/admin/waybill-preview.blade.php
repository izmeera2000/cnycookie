@extends('layouts.admin')

@section('title', 'Waybill template')

@section('content')
    <div class="page-header">
        <div><h1 class="page-title">Waybill template</h1><p class="page-subtitle">A packing slip for paid home-delivery orders.</p></div>
        <div class="d-flex flex-wrap gap-2">
            <a class="button button-outline" href="{{ route('admin.orders') }}"><i class="bi bi-receipt"></i> View orders</a>
            <a class="button button-red" href="{{ route('admin.waybills.preview.pdf') }}"><i class="bi bi-download"></i> Download sample PDF</a>
        </div>
    </div>
    <div class="waybill-preview-wrap">
        <article class="waybill-paper">
            @include('waybills.content', ['order' => $order])
        </article>
    </div>
@endsection
