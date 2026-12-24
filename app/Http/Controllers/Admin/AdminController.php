<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Events\NotificationTest;
use App\Events\OrderConfirmed;
use App\Events\OrderReceived;
use App\Mail\CollectionReady;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\ChipPaymentGateway;
use App\Services\PusherBeams;
use App\Services\StorefrontPricing;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $sales = Order::query()->whereNotNull('paid_at')->sum('total');
        $commissionEarnings = Order::query()->where('seller_id', auth()->id())->whereNotNull('paid_at')->sum('commission_total');
        $orders = Order::query()->latest()->take(6)->get();
        $recentContactMessages = ContactMessage::query()->latest()->take(5)->get();

        return view('admin.dashboard', [
            'sales' => $sales,
            'commissionEarnings' => $commissionEarnings,
            'orderCount' => Order::query()->count(),
            'pendingCount' => Order::query()->where('status', 'pending')->count(),
            'unreadContactCount' => ContactMessage::query()->whereNull('read_at')->count(),
            'recentContactMessages' => $recentContactMessages,
            'lowStock' => Product::query()->where('is_active', true)->where('stock', '<=', 8)->orderBy('stock')->take(5)->get(),
            'orders' => $orders,
            'chartOrders' => Order::query()->whereNotNull('paid_at')->where('created_at', '>=', now()->subDays(6))
                ->selectRaw('DATE(created_at) as day, SUM(total) as total')->groupBy('day')->orderBy('day')->get(),
        ]);
    }

    public function contactMessages(Request $request): View
    {
        $filter = $request->validate([
            'status' => ['nullable', Rule::in(['all', 'unread', 'read'])],
        ])['status'] ?? 'all';

        $messages = ContactMessage::query()
            ->when($filter === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->when($filter === 'read', fn ($query) => $query->whereNotNull('read_at'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.contact-messages', [
            'messages' => $messages,
            'filter' => $filter,
            'unreadCount' => ContactMessage::query()->whereNull('read_at')->count(),
        ]);
    }

    public function showContactMessage(ContactMessage $contactMessage): View
    {
        if (! $contactMessage->read_at) {
            $contactMessage->update(['read_at' => now()]);
        }

        return view('admin.contact-message', ['message' => $contactMessage]);
    }

    public function qrCode(): View
    {
        return view('admin.qr-code', [
            'paymentQrImage' => config('storefront.face_to_face_qr_image'),
        ]);
    }

    public function updateQrCode(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'qr_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $directory = public_path('images');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $extension = method_exists($data['qr_image'], 'getClientOriginalExtension')
            ? strtolower($data['qr_image']->getClientOriginalExtension())
            : strtolower((string) $data['qr_image']->guessExtension());
        $extension = in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) ? $extension : 'png';
        $filename = 'face-to-face-qr-'.Str::lower(Str::random(10)).'.'.$extension;
        $data['qr_image']->move($directory, $filename);

        $relativePath = 'images/'.$filename;
        File::ensureDirectoryExists(storage_path('app'));
        File::put(
            storage_path('app/face-to-face-qr.json'),
            json_encode(['image' => $relativePath], JSON_THROW_ON_ERROR)
        );

        $previousImage = config('storefront.face_to_face_qr_image');
        config()->set('storefront.face_to_face_qr_image', $relativePath);

        if (filled($previousImage)
            && str_starts_with($previousImage, 'images/face-to-face-qr-')
            && is_file(public_path($previousImage))) {
            File::delete(public_path($previousImage));
        }

        return to_route('admin.qr-code')->with('success', 'DuitNow QR image updated.');
    }

    public function products(): View
    {
        return view('admin.products', ['products' => Product::query()->orderBy('name')->get()]);
    }

    public function storeProduct(Request $request): JsonResponse|RedirectResponse
    {
        $data = $this->validateProduct($request);
        $image = $data['image'] ?? null;
        unset($data['image']);
        if ($image instanceof UploadedFile) {
            $data['image_url'] = $this->storeProductImage($image);
        }
        $data['slug'] = Str::slug($data['name']).'-'.Str::lower(Str::random(5));
        $product = Product::create($data);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Cookie added to the menu.',
                'product_id' => $product->id,
                'active_products_count' => Product::query()->where('is_active', true)->count(),
                'product_html' => view('admin.partials.product-row', compact('product'))->render(),
            ]);
        }

        return to_route('admin.products')->with('success', 'Cookie added to the menu.');
    }

    public function updateProduct(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $data = $this->validateProduct($request);
        $image = $data['image'] ?? null;
        unset($data['image']);
        $previousImage = $product->image_url;
        if ($image instanceof UploadedFile) {
            $data['image_url'] = $this->storeProductImage($image);
        }
        $product->update($data);

        if ($image instanceof UploadedFile && str_starts_with($previousImage, '/images/products/')) {
            File::delete(public_path(ltrim($previousImage, '/')));
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Cookie details updated.',
                'product_id' => $product->id,
                'active_products_count' => Product::query()->where('is_active', true)->count(),
                'product_html' => view('admin.partials.product-row', compact('product'))->render(),
            ]);
        }

        return to_route('admin.products')->with('success', 'Cookie details updated.');
    }

    public function toggleProductVisibility(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);

        $message = $product->is_active
            ? 'Cookie visible in the storefront.'
            : 'Cookie hidden from the storefront.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'product_id' => $product->id,
                'active_products_count' => Product::query()->where('is_active', true)->count(),
                'product_html' => view('admin.partials.product-row', compact('product'))->render(),
            ]);
        }

        return to_route('admin.products')->with('success', $message);
    }

    public function orders(Request $request): View|JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'paid', 'preparing', 'ready_for_pickup', 'shipped', 'cancelled'])],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'seller_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);
        $status = $data['status'] ?? null;
        $customerName = trim((string) ($data['customer_name'] ?? ''));
        $date = $data['date'] ?? null;
        $sellerId = isset($data['seller_id']) ? (int) $data['seller_id'] : null;
        $sellers = User::role('admin')->orderBy('name')->get(['id', 'name']);
        $selectedSellerName = $sellerId
            ? $sellers->firstWhere('id', $sellerId)?->name
            : null;

        $viewData = [
            'orders' => Order::query()->with('seller')
                ->when($status, fn ($query) => $query->where('status', $status))
                ->when($customerName !== '', fn ($query) => $query->where('customer_name', 'like', '%'.$customerName.'%'))
                ->when($date, fn ($query) => $query->whereDate('created_at', $date))
                ->when($sellerId, fn ($query) => $query->where('seller_id', $sellerId))
                ->latest()->paginate(5)->withQueryString(),
            'status' => $status,
            'customerName' => $customerName,
            'date' => $date,
            'sellerId' => $sellerId,
            'selectedSellerName' => $selectedSellerName,
            'sellers' => $sellers,
            'activeFilterCount' => collect([$status, $customerName, $date, $sellerId])->filter(fn ($value) => $value !== null && $value !== '')->count(),
            'paymentQrImage' => config('storefront.face_to_face_qr_image'),
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('admin.partials.orders-page', $viewData)->render(),
                'url' => $request->fullUrl(),
            ]);
        }

        return view('admin.orders', $viewData);
    }

    public function showOrder(Order $order): View
    {
        $items = collect($order->items ?? []);
        $productIds = $items->pluck('product_id')->filter()->unique();
        $itemNames = $items->pluck('name')->filter()->unique();
        $products = collect();
        if ($productIds->isNotEmpty() || $itemNames->isNotEmpty()) {
            $products = Product::query()
                ->where(function ($query) use ($productIds, $itemNames): void {
                    if ($productIds->isNotEmpty()) {
                        $query->whereIn('id', $productIds);
                    }
                    if ($itemNames->isNotEmpty()) {
                        $query->orWhereIn('name', $itemNames);
                    }
                })
                ->get();
        }

        return view('admin.order-show', [
            'order' => $order->load('seller'),
            'statuses' => $this->allowedOrderStatuses($order),
            'paymentQrImage' => config('storefront.face_to_face_qr_image'),
            'productImagesById' => $products->mapWithKeys(fn (Product $product): array => [
                (string) $product->id => $product->image_url,
            ]),
            'productImagesByName' => $products->mapWithKeys(fn (Product $product): array => [
                $product->name => $product->image_url,
            ]),
        ]);
    }

    public function createOrder(Request $request): View
    {
        $createdOrderNumber = $request->session()->get('created_order_number');

        return view('admin.order-create', [
            'products' => Product::query()->where('is_active', true)->where('stock', '>', 0)->orderBy('name')->get(),
            'createdOrder' => $createdOrderNumber
                ? Order::query()->where('order_number', $createdOrderNumber)->first()
                : null,
            'paymentQrImage' => config('storefront.face_to_face_qr_image'),
        ]);
    }

    public function storeManualOrder(
        Request $request,
        StorefrontPricing $pricing,
        PusherBeams $beams,
    ): RedirectResponse {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'delivery_method' => ['required', 'in:home,collection'],
            'delivery_address' => ['required_if:delivery_method,home', 'nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', 'in:cash,qr'],
            'items' => ['required', 'array'],
            'items.*' => ['required', 'integer', 'min:0', 'max:10000'],
        ]);

        if ($data['payment_method'] === 'qr' && ! filled(config('storefront.face_to_face_qr_image'))) {
            throw ValidationException::withMessages([
                'payment_method' => 'Configure FACE_TO_FACE_QR_IMAGE before creating a DuitNow QR order.',
            ]);
        }

        $quantities = collect($data['items'])
            ->mapWithKeys(fn ($quantity, $productId): array => [(int) $productId => (int) $quantity])
            ->filter(fn (int $quantity): bool => $quantity > 0);

        if ($quantities->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'Choose at least one cookie for this order.']);
        }

        $products = Product::query()
            ->whereIn('id', $quantities->keys())
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        if ($products->count() !== $quantities->count()) {
            throw ValidationException::withMessages(['items' => 'One or more selected cookies are no longer available.']);
        }

        $items = $products->map(fn (Product $product): array => [
            'product_id' => $product->id,
            'name' => $product->name,
            'price' => (float) $product->price,
            'quantity' => $quantities->get($product->id),
            'commission_rate' => (float) $product->commission_rate,
            'commission_type' => $product->commission_type,
        ])->values()->all();
        $totals = $pricing->totals($items, $pricing->deliveryFee($data['delivery_method']));
        $items = $pricing->addCommissions($items, $totals['discount']);
        $commissionTotal = round(array_sum(array_column($items, 'commission_amount')), 2);
        $sellerId = $request->user()->id;

        $order = DB::transaction(function () use ($data, $items, $products, $quantities, $totals, $sellerId, $commissionTotal): Order {
            foreach ($products as $product) {
                $quantity = $quantities->get($product->id);
                $reserved = Product::query()
                    ->whereKey($product->id)
                    ->where('is_active', true)
                    ->where('stock', '>=', $quantity)
                    ->decrement('stock', $quantity);

                if ($reserved !== 1) {
                    throw ValidationException::withMessages([
                        'items' => "{$product->name} does not have enough stock for this order.",
                    ]);
                }
            }

            return Order::create([
                'seller_id' => $sellerId,
                'order_number' => 'CC27-'.Str::upper(Str::random(8)),
                'customer_name' => $data['customer_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'delivery_method' => $data['delivery_method'],
                'notes' => $data['notes'] ?? null,
                'items' => $items,
                ...$totals,
                'commission_total' => $commissionTotal,
                'delivery_address' => $data['delivery_method'] === 'home' ? $data['delivery_address'] : null,
                'status' => 'pending',
                'payment_provider' => $data['payment_method'],
                'inventory_reserved_at' => now(),
                'paid_at' => null,
            ]);
        });

        try {
            event(new OrderReceived($order));
        } catch (Throwable $exception) {
            report($exception);
        }
        $beams->notifyAdminsAboutOrderReceived($order);

        return to_route('admin.orders.create')
            ->with('created_order_number', $order->order_number)
            ->with('success', $data['payment_method'] === 'cash'
                ? 'Cash order created. Confirm receipt before marking it paid.'
                : 'DuitNow QR order created. Show the QR code to the customer and confirm receipt before marking it paid.');
    }

    public function notifications(): JsonResponse
    {
        $notifications = Order::query()
            ->latest('created_at')
            ->take(10)
            ->get()
            ->map(fn (Order $order): array => [
                'order_number' => $order->order_number,
                'customer_name' => $order->customer_name,
                'total' => (float) $order->total,
                'paid_at' => $order->paid_at?->toIso8601String(),
                'created_at' => $order->created_at?->toIso8601String(),
                'url' => route('admin.orders'),
                'notification_type' => $order->paid_at ? 'payment_confirmed' : 'order_received',
                'is_read' => $order->notification_read_at !== null,
            ]);

        return response()->json(['notifications' => $notifications]);
    }

    public function markNotificationRead(Order $order): JsonResponse
    {
        if (! $order->notification_read_at) {
            $order->update(['notification_read_at' => now()]);
        }

        return response()->json(['success' => true, 'is_read' => true]);
    }

    public function markAllNotificationsRead(): JsonResponse
    {
        Order::query()->whereNull('notification_read_at')->update(['notification_read_at' => now()]);

        return response()->json(['success' => true, 'is_read' => true]);
    }

    public function notificationTest(): View
    {
        $pusher = config('broadcasting.connections.pusher');

        return view('admin.notification-test', [
            'channelConfigured' => config('broadcasting.default') === 'pusher'
                && filled($pusher['app_id'] ?? null)
                && filled($pusher['key'] ?? null)
                && filled($pusher['secret'] ?? null)
                && filled($pusher['options']['cluster'] ?? null),
            'beamsConfigured' => filled(config('services.pusher_beams.instance_id'))
                && filled(config('services.pusher_beams.secret_key')),
            'isHttps' => request()->isSecure(),
        ]);
    }

    public function testPusherChannel(): JsonResponse
    {
        $pusher = config('broadcasting.connections.pusher');
        if (config('broadcasting.default') !== 'pusher'
            || ! filled($pusher['app_id'] ?? null)
            || ! filled($pusher['key'] ?? null)
            || ! filled($pusher['secret'] ?? null)
            || ! filled($pusher['options']['cluster'] ?? null)) {
            return response()->json([
                'success' => false,
                'message' => 'Pusher Channels credentials are not configured.',
            ], 503);
        }

        try {
            event(new NotificationTest());
            return response()->json([
                'success' => true,
                'message' => 'Test event sent to the admin-orders channel.',
            ]);
        } catch (Throwable $exception) {
            report($exception);
            return response()->json([
                'success' => false,
                'message' => 'Pusher Channels rejected the test event.',
            ], 502);
        }
    }

    public function testPusherBeams(Request $request, PusherBeams $beams): JsonResponse
    {
        if (! $beams->isConfigured()) {
            return response()->json([
                'success' => false,
                'message' => 'Pusher Beams credentials are not configured.',
            ], 503);
        }

        try {
            $beams->sendTestNotificationToUser((string) $request->user()->getAuthIdentifier());
            return response()->json([
                'success' => true,
                'message' => 'Test browser notification sent to your subscribed devices.',
            ]);
        } catch (Throwable $exception) {
            report($exception);
            return response()->json([
                'success' => false,
                'message' => 'Pusher Beams rejected the test notification.',
            ], 502);
        }
    }

    public function updateOrder(Request $request, Order $order, ChipPaymentGateway $chip, PusherBeams $beams): RedirectResponse|JsonResponse
    {
        $allowedStatuses = $this->allowedOrderStatuses($order);
        $data = $request->validate(['status' => ['required', Rule::in($allowedStatuses)]]);
        $sendCollectionReadyEmail = $order->delivery_method === 'collection'
            && $order->paid_at
            && $data['status'] === 'ready_for_pickup'
            && $order->status !== 'ready_for_pickup';

        if ($data['status'] === 'cancelled' && $order->chip_purchase_id) {
            try {
                $chip->cancelPendingPurchase($order);
            } catch (ConnectionException|RequestException $exception) {
                Log::warning('Unable to cancel CHIP purchase.', ['order' => $order->order_number, 'error' => $exception->getMessage()]);

                return back()->withErrors(['status' => 'CHIP could not confirm cancellation. Check the payment status and try again.']);
            }
        }

        $wasPaid = $order->paid_at !== null;
        DB::transaction(function () use ($order, $data): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->paid_at && $data['status'] === 'cancelled') {
                throw ValidationException::withMessages([
                    'status' => $lockedOrder->payment_provider === 'chip'
                        ? 'This order has been paid. Issue a refund in CHIP before changing its status.'
                        : 'This order has been paid. Refund the customer before changing its status.',
                ]);
            }

            if ($data['status'] === 'paid' && ! $lockedOrder->paid_at) {
                if (! in_array($lockedOrder->payment_provider, ['cash', 'qr', 'duitnow_online'], true) || $lockedOrder->status !== 'pending') {
                    throw ValidationException::withMessages([
                        'status' => 'Only pending face-to-face cash or QR orders can be manually marked as paid.',
                    ]);
                }

                $lockedOrder->update(['status' => 'paid', 'paid_at' => now()]);

                return;
            }

            if ($data['status'] === 'cancelled' && $lockedOrder->inventory_reserved_at) {
                foreach ($lockedOrder->items as $item) {
                    Product::query()->whereKey($item['product_id'])->increment('stock', $item['quantity']);
                }
                $lockedOrder->update(['status' => 'cancelled', 'inventory_reserved_at' => null]);

                return;
            }

            $lockedOrder->update(['status' => $data['status']]);
        });

        if ($data['status'] === 'paid' && ! $wasPaid) {
            $beams->notifyAdminsAboutPaymentConfirmed($order->fresh());
            try {
                event(new OrderConfirmed($order->fresh()));
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        if ($sendCollectionReadyEmail) {
            try {
                $order->refresh();
                Mail::to($order->email)->send(new CollectionReady($order));
            } catch (Throwable $exception) {
                Log::error('Unable to email customer that collection order is ready.', [
                    'order' => $order->order_number,
                    'error' => $exception->getMessage(),
                ]);

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'The order status was updated, but the pickup email could not be sent.',
                    ], 422);
                }

                return back()->withErrors([
                    'email' => 'The order status was updated, but the pickup email could not be sent. Move the order to Preparing and then Ready for pickup to retry.',
                ]);
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Order is ready for pickup, and an email was sent to the customer.',
                    'status' => 'ready_for_pickup',
                ]);
            }

            return back()->with('success', 'Order is ready for pickup, and an email was sent to the customer.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Order status updated.',
                'status' => $data['status'],
            ]);
        }

        return back()->with('success', 'Order status updated.');
    }

    private function allowedOrderStatuses(Order $order): array
    {
        return $order->paid_at
            ? ($order->delivery_method === 'collection'
                ? ['paid', 'preparing', 'ready_for_pickup']
                : ['paid', 'preparing', 'shipped'])
            : ($order->status === 'cancelled'
                ? ['cancelled']
                : (in_array($order->payment_provider, ['cash', 'qr', 'duitnow_online'], true)
                    ? ['pending', 'paid', 'cancelled']
                    : ['pending', 'cancelled']));
    }

    public function receiptPreview(): View
    {
        return view('admin.receipt-preview', [
            'order' => new Order([
                'order_number' => 'CC27-EXAMPLE',
                'customer_name' => 'Taylor Tan',
                'email' => 'taylor@example.com',
                'phone' => '+60 12-345 6789',
                'delivery_method' => 'home',
                'delivery_address' => '12 Jalan Cempaka, Kuala Lumpur',
                'items' => [
                    ['name' => 'Pineapple Tarts', 'price' => 35, 'quantity' => 1],
                    ['name' => 'Almond Cookies', 'price' => 30, 'quantity' => 1],
                ],
                'subtotal' => 65,
                'discount' => 5,
                'delivery_fee' => 8,
                'total' => 68,
                'status' => 'paid',
                'paid_at' => now(),
            ]),
        ]);
    }

    public function waybillPreview(): View
    {
        return view('admin.waybill-preview', ['order' => $this->sampleWaybillOrder()]);
    }

    public function emailTemplatePreview(): View
    {
        return view('admin.email-template-preview');
    }

    public function emailTemplateContent(): View
    {
        return view('emails.order-paid', ['order' => $this->sampleWaybillOrder()]);
    }

    public function waybillPreviewPdf(): mixed
    {
        return Pdf::loadView('waybills.pdf', [
            'order' => $this->sampleWaybillOrder(),
            'logoDataUri' => $this->pdfLogoDataUri(),
        ])
            ->download('sample-waybill.pdf');
    }

    public function waybill(Order $order): mixed
    {
        abort_unless($order->paid_at && $order->delivery_method === 'home', 404);

        return Pdf::loadView('waybills.pdf', [
            'order' => $order,
            'logoDataUri' => $this->pdfLogoDataUri(),
        ])
            ->download($order->order_number.'-waybill.pdf');
    }

    public function receipt(Order $order): mixed
    {
        abort_unless($order->paid_at, 404);

        return Pdf::loadView('receipts.pdf', ['order' => $order])->stream($order->order_number.'-receipt.pdf');
    }

    private function sampleWaybillOrder(): Order
    {
        $order = new Order([
            'order_number' => 'CC27-EXAMPLE',
            'customer_name' => 'Taylor Tan',
            'email' => 'taylor@example.com',
            'phone' => '+60 12-345 6789',
            'delivery_method' => 'home',
            'delivery_address' => '12 Jalan Cempaka, Kuala Lumpur, 50450',
            'items' => [
                ['name' => 'Pineapple Tarts', 'price' => 35, 'quantity' => 1],
                ['name' => 'Almond Cookies', 'price' => 30, 'quantity' => 2],
            ],
            'notes' => 'Please keep the cookie jars upright.',
            'subtotal' => 95,
            'discount' => 0,
            'delivery_fee' => 8,
            'total' => 103,
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        $order->setAttribute('created_at', now());

        return $order;
    }

    private function pdfLogoDataUri(): string
    {
        return 'data:image/jpeg;base64,'.base64_encode(File::get(public_path('images/newlogo.jpeg')));
    }

    private function validateProduct(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'in:Traditional,Crispy,Assorted'],
            'description' => ['required', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:9999'],
            'commission_type' => ['nullable', 'in:percentage,fixed'],
            'commission_rate' => [
                'required',
                'numeric',
                'min:0',
                $request->input('commission_type', 'percentage') === 'fixed' ? 'max:999.99' : 'max:100',
            ],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'image_url' => ['nullable', 'url', 'max:2048', 'required_without:image'],
            'stock' => ['required', 'integer', 'min:0', 'max:10000'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]) + [
            'commission_type' => $request->input('commission_type', 'percentage'),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function storeProductImage(UploadedFile $image): string
    {
        $directory = public_path('images/products');
        File::ensureDirectoryExists($directory);

        $extension = strtolower($image->getClientOriginalExtension());
        $extension = in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) ? $extension : 'png';
        $filename = 'cookie-'.Str::lower(Str::random(10)).'.'.$extension;
        $image->move($directory, $filename);

        return '/images/products/'.$filename;
    }
}
