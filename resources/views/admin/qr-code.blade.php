@extends('layouts.admin')

@section('title', 'DuitNow QR code')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">DuitNow QR code</h1>
            <p class="page-subtitle">Change the merchant QR picture shown to customers.</p>
        </div>
    </div>

    <section class="card admin-panel">
        <div class="admin-panel-heading">
            <div>
                <h2>Payment QR</h2>
                <p>JPG, JPEG, PNG or WebP, up to 5 MB</p>
            </div>
            <span class="panel-icon"><i class="bi bi-qr-code"></i></span>
        </div>
        <div class="p-4">
            <div class="row g-4 align-items-start">
                <div class="col-md-5">
                    <div class="admin-qr-preview">
                        @if (filled($paymentQrImage))
                            <img src="{{ asset($paymentQrImage) }}" alt="Current DuitNow QR payment code">
                        @else
                            <div class="admin-qr-preview-empty">
                                <i class="bi bi-qr-code-scan"></i>
                                <span>No QR code configured</span>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="col-md-7">
                    <form action="{{ route('admin.qr-code.update') }}" method="post" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="qr_image">QR picture</label>
                            <input class="form-control" id="qr_image" name="qr_image" type="file" accept="image/jpeg,image/png,image/webp" required>
                            @error('qr_image')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <button class="button button-red" type="submit">
                            <i class="bi bi-upload"></i> Upload and save QR
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
