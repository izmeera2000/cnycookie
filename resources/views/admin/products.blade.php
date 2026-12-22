@extends('layouts.admin')

@section('title', 'Cookie menu')

@section('content')
    <div class="page-header cookie-menu-header">
        <div>
            <h1 class="page-title">Your cookie menu</h1>
            <p class="page-subtitle">Keep the festive favourites fresh and up to date.</p>
        </div>
        <button class="button button-red admin-header-button" type="button" data-bs-toggle="modal" data-bs-target="#addProductModal">
            <i class="bi bi-plus-lg"></i> Add a cookie
        </button>
    </div>

    <section class="card admin-panel cookie-menu-panel">
        <div class="admin-panel-heading">
            <div>
                <h2>All cookies</h2>
                <p><span id="product-count">{{ $products->count() }}</span> jars in your menu</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table admin-table align-middle cookie-menu-table">
                <thead>
                    <tr><th>Cookie</th><th>Category</th><th>Price</th><th>Commission</th><th>Stock</th><th>Visibility</th><th>Actions</th></tr>
                </thead>
                <tbody id="product-table-body">
                    @forelse ($products as $product)
                        @include('admin.partials.product-row', ['product' => $product])
                    @empty
                        <tr data-empty-products><td colspan="7" class="admin-empty">Add a cookie to start your festive menu.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @include('admin.partials.product-modals')
@endsection
