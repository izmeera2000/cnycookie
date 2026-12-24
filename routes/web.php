<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\BeamsAuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/bundles', [StorefrontController::class, 'bundles'])->name('bundles.index');
Route::get('/how-it-works', [StorefrontController::class, 'howItWorks'])->name('how-it-works');
Route::get('/products', [StorefrontController::class, 'products'])->name('products.index');
Route::get('/products/{product:slug}', [StorefrontController::class, 'show'])->name('products.show');
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/items', [CartController::class, 'store'])->name('cart.store');
Route::patch('/cart/items/{product}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/items/{product}', [CartController::class, 'destroy'])->name('cart.destroy');
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/checkout/confirmation/{order:order_number}', [CheckoutController::class, 'confirmation'])->name('checkout.confirmation');
Route::get('/checkout/retry/{order:order_number}', [CheckoutController::class, 'retry'])
    ->middleware('signed')->name('checkout.retry');
Route::get('/checkout/return/{order:order_number}', [CheckoutController::class, 'paymentReturn'])
    ->middleware('signed')->name('checkout.return');
Route::post('/chip/webhook', [CheckoutController::class, 'webhook'])->middleware('throttle:60,1')->name('chip.webhook');
Route::get('/orders/{order:order_number}/receipt', [CheckoutController::class, 'receipt'])
    ->middleware('signed')->name('orders.receipt');
Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.store');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    Route::middleware(['auth', 'role:admin'])->group(function () {
        Route::get('/beams-auth', BeamsAuthController::class)->name('beams.auth');
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/products', [AdminController::class, 'products'])->name('products');
        Route::post('/products', [AdminController::class, 'storeProduct'])->name('products.store');
        Route::patch('/products/{product}', [AdminController::class, 'updateProduct'])->name('products.update');
        Route::patch('/products/{product}/visibility', [AdminController::class, 'toggleProductVisibility'])->name('products.toggle-visibility');
        Route::get('/orders/create', [AdminController::class, 'createOrder'])->name('orders.create');
        Route::get('/orders', [AdminController::class, 'orders'])->name('orders');
        Route::get('/orders/{order:order_number}', [AdminController::class, 'showOrder'])->name('orders.show');
        Route::get('/notifications', [AdminController::class, 'notifications'])->name('notifications.index');
        Route::patch('/notifications/read', [AdminController::class, 'markAllNotificationsRead'])->name('notifications.read-all');
        Route::patch('/notifications/{order}/read', [AdminController::class, 'markNotificationRead'])->name('notifications.read');
        Route::get('/notifications/test', [AdminController::class, 'notificationTest'])->name('notifications.test');
        Route::post('/notifications/test/channel', [AdminController::class, 'testPusherChannel'])->name('notifications.test.channel');
        Route::post('/notifications/test/beams', [AdminController::class, 'testPusherBeams'])->name('notifications.test.beams');
        Route::get('/contact-messages', [AdminController::class, 'contactMessages'])->name('contact-messages');
        Route::get('/contact-messages/{contactMessage}', [AdminController::class, 'showContactMessage'])->name('contact-messages.show');
        Route::get('/qr-code', [AdminController::class, 'qrCode'])->name('qr-code');
        Route::post('/qr-code', [AdminController::class, 'updateQrCode'])->name('qr-code.update');
        Route::post('/orders', [AdminController::class, 'storeManualOrder'])->name('orders.store');
        Route::patch('/orders/{order}', [AdminController::class, 'updateOrder'])->name('orders.update');
        Route::get('/receipts/preview', [AdminController::class, 'receiptPreview'])->name('receipts.preview');
        Route::get('/waybills/preview', [AdminController::class, 'waybillPreview'])->name('waybills.preview');
        Route::get('/waybills/preview.pdf', [AdminController::class, 'waybillPreviewPdf'])->name('waybills.preview.pdf');
        Route::get('/email-templates/order-confirmed', [AdminController::class, 'emailTemplatePreview'])->name('email-templates.preview');
        Route::get('/email-templates/order-confirmed/content', [AdminController::class, 'emailTemplateContent'])->name('email-templates.content');
        Route::get('/orders/{order:order_number}/waybill', [AdminController::class, 'waybill'])->name('orders.waybill');
        Route::get('/orders/{order:order_number}/receipt', [AdminController::class, 'receipt'])
            ->name('orders.receipt');
    });
});
