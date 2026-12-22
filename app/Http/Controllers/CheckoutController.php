<?php

namespace App\Http\Controllers;

use App\Events\OrderConfirmed;
use App\Events\OrderReceived;
use App\Mail\OrderPaid;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\ChipPaymentGateway;
use App\Services\PusherBeams;
use App\Services\StorefrontPricing;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class CheckoutController extends Controller
{
    public function show(Request $request, StorefrontPricing $pricing): View|RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        if ($cart === []) {
            return to_route('products.index')->with('notice', 'Add a few cookie jars before checking out.');
        }

        $products = Product::query()->whereIn('id', array_keys($cart))->where('is_active', true)->get()->map(
            fn (Product $product) => ['product' => $product, 'quantity' => (int) $cart[$product->id]],
        );
        if ($products->count() !== count($cart)) {
            return to_route('cart.index')->withErrors(['cart' => 'A cookie in your cart is no longer available. Please review your cart.']);
        }
        $deliveryMethod = old('delivery_method', 'home');
        $homeDeliveryFee = $pricing->deliveryFee('home');
        $sellers = User::role('admin')->orderBy('name')->get(['id', 'name']);
        $totals = $pricing->totals($products->map(fn (array $row) => [
            'name' => $row['product']->name,
            'price' => (float) $row['product']->price,
            'quantity' => $row['quantity'],
        ])->all(), $pricing->deliveryFee($deliveryMethod));

        return view('storefront.checkout', [
            ...compact('products', 'deliveryMethod', 'homeDeliveryFee', 'sellers'),
            ...$totals,
            'paymentQrImage' => config('storefront.face_to_face_qr_image'),
        ]);
    }

    public function store(Request $request, ChipPaymentGateway $chip, StorefrontPricing $pricing, PusherBeams $beams): RedirectResponse
    {
        $data = $request->validate([
            'seller_id' => ['required', 'integer', 'exists:users,id'],
            'customer_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'delivery_method' => ['required', 'in:home,collection'],
            'delivery_address' => ['required_if:delivery_method,home', 'nullable', 'string', 'max:1000'],
            'delivery_latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:delivery_longitude'],
            'delivery_longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:delivery_latitude'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['nullable', 'in:cash,qr,chip,duitnow_online'],
            'payment_proof' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'required_if:payment_method,duitnow_online'],
        ]);
        $paymentMethod = $data['payment_method'] ?? 'chip';
        if (in_array($paymentMethod, ['qr', 'duitnow_online'], true) && ! filled(config('storefront.face_to_face_qr_image'))) {
            throw ValidationException::withMessages([
                'payment_method' => 'The DuitNow QR payment code is not available yet. Please choose another payment method.',
            ]);
        }
        $seller = User::role('admin')->whereKey($data['seller_id'])->first();
        if (! $seller) {
            throw ValidationException::withMessages(['seller_id' => 'Please select a valid person to buy from.']);
        }
        $cart = $request->session()->get('cart', []);

        if ($cart === []) {
            return to_route('cart.index')->withErrors(['cart' => 'Your cart is empty.']);
        }
        if ($paymentMethod === 'chip' && ! config('storefront.chip.ready')) {
            return back()->withInput()->withErrors(['payment' => 'Online payment is not available yet. Configure CHIP_API_KEY and CHIP_BRAND_ID to accept payments.']);
        }

        $products = Product::query()->whereIn('id', array_keys($cart))->where('is_active', true)->get();
        if ($products->count() !== count($cart)) {
            return to_route('cart.index')->withErrors(['cart' => 'A cookie in your cart is no longer available. Please review your cart.']);
        }

        foreach ($products as $product) {
            if ((int) $cart[$product->id] > $product->stock) {
                return to_route('cart.index')->withErrors(['cart' => "Only {$product->stock} jars of {$product->name} are available."]);
            }
        }

        $items = $products->map(fn (Product $product) => [
            'product_id' => $product->id,
            'name' => $product->name,
            'price' => (float) $product->price,
            'quantity' => (int) $cart[$product->id],
            'commission_rate' => (float) $product->commission_rate,
            'commission_type' => $product->commission_type,
        ])->all();
        $totals = $pricing->totals($items, $pricing->deliveryFee($data['delivery_method']));
        $items = $pricing->addCommissions($items, $totals['discount']);
        $commissionTotal = round(array_sum(array_column($items, 'commission_amount')), 2);
        $paymentProof = $data['payment_proof'] ?? null;
        unset($data['payment_proof']);
        $paymentProofPath = $paymentProof instanceof UploadedFile
            ? $this->storePaymentProof($paymentProof)
            : null;

        try {
            $order = DB::transaction(function () use ($data, $paymentMethod, $items, $products, $cart, $totals, $commissionTotal, $paymentProofPath): Order {
                foreach ($products as $product) {
                    $reserved = Product::query()->whereKey($product->id)
                        ->where('is_active', true)
                        ->where('stock', '>=', $cart[$product->id])
                        ->decrement('stock', $cart[$product->id]);

                    if ($reserved !== 1) {
                        throw ValidationException::withMessages(['cart' => "{$product->name} has just sold out. Please review your cart."]);
                    }
                }

                return Order::create([
                    ...$data,
                    'order_number' => 'CC27-'.Str::upper(Str::random(8)),
                    'items' => $items,
                    ...$totals,
                    'commission_total' => $commissionTotal,
                    'delivery_address' => $data['delivery_method'] === 'home' ? $data['delivery_address'] : null,
                    'delivery_latitude' => $data['delivery_method'] === 'home' ? ($data['delivery_latitude'] ?? null) : null,
                    'delivery_longitude' => $data['delivery_method'] === 'home' ? ($data['delivery_longitude'] ?? null) : null,
                    'status' => 'pending',
                    'payment_provider' => $paymentMethod,
                    'payment_proof_path' => $paymentProofPath,
                    'inventory_reserved_at' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            if ($paymentProofPath) {
                File::delete(public_path(ltrim($paymentProofPath, '/')));
            }

            throw $exception;
        }

        $this->broadcastOrderReceived($order);

        if (in_array($paymentMethod, ['cash', 'qr', 'duitnow_online'], true)) {
            $request->session()->forget('cart');
            $beams->notifyAdminsAboutOrderReceived($order);

            return to_route('checkout.confirmation', ['order' => $order]);
        }

        try {
            $checkout = $chip->createCheckout($order, $pricing);
        } catch (ConnectionException|RequestException|RuntimeException $exception) {
            $this->releaseInventory($order);
            Log::error('Unable to start CHIP checkout.', ['order' => $order->order_number, 'error' => $exception->getMessage()]);

            return to_route('checkout.show')->withInput($data)
                ->withErrors(['payment' => 'We could not start your CHIP checkout. Please try again.'])
                ->with('payment_retry_url', URL::temporarySignedRoute(
                    'checkout.retry',
                    now()->addHours(2),
                    ['order' => $order->order_number],
                ));
        }

        $order->update([
            'chip_purchase_id' => $checkout['id'],
            'checkout_url' => $checkout['checkout_url'],
        ]);
        $beams->notifyAdminsAboutOrderReceived($order);

        return redirect()->away($checkout['checkout_url']);
    }

    public function confirmation(Order $order): View
    {
        request()->session()->forget('cart');

        return view('storefront.order-confirmation', [
            'order' => $order,
            'paymentQrImage' => config('storefront.face_to_face_qr_image'),
        ]);
    }

    public function retry(Order $order, ChipPaymentGateway $chip, StorefrontPricing $pricing): RedirectResponse
    {
        abort_unless($order->status === 'pending' && ! $order->chip_purchase_id, 404);

        try {
            $this->reserveInventory($order);
            $checkout = $chip->createCheckout($order, $pricing);
        } catch (ConnectionException|RequestException|RuntimeException $exception) {
            $this->releaseInventory($order);
            Log::error('Unable to retry CHIP checkout.', ['order' => $order->order_number, 'error' => $exception->getMessage()]);

            return to_route('checkout.show')->withErrors(['payment' => 'We could not start your CHIP checkout. Please try again later.'])
                ->with('payment_retry_url', URL::temporarySignedRoute(
                    'checkout.retry',
                    now()->addHours(2),
                    ['order' => $order->order_number],
                ));
        }

        $order->update(['chip_purchase_id' => $checkout['id'], 'checkout_url' => $checkout['checkout_url']]);

        return redirect()->away($checkout['checkout_url']);
    }

    public function paymentReturn(Order $order, ChipPaymentGateway $chip): View|RedirectResponse
    {
        if ($order->chip_purchase_id && ! $order->paid_at) {
            try {
                if ($chip->isPaid($order) && $this->markPaid($order)) {
                    $this->emailAdminsAboutPaidOrder($order->fresh());
                    $this->broadcastOrderConfirmed($order->fresh());
                }
            } catch (ConnectionException|RequestException $exception) {
                Log::warning('CHIP payment status could not be refreshed.', ['order' => $order->order_number, 'error' => $exception->getMessage()]);
            }
        }

        $order->refresh();
        if ($order->paid_at) {
            request()->session()->forget('cart');
        }

        return view('storefront.order-confirmation', ['order' => $order]);
    }

    public function webhook(Request $request, ChipPaymentGateway $chip): RedirectResponse|Response
    {
        $purchaseId = $request->input('id', $request->input('purchase_id', data_get($request->input('purchase'), 'id')));
        if (! is_string($purchaseId) || $purchaseId === '') {
            return response('Missing CHIP purchase ID.', 400);
        }

        $order = Order::query()->where('chip_purchase_id', $purchaseId)->first();
        if (! $order) {
            return response('Order not found.', 404);
        }

        if (! $order->paid_at && $chip->isPaid($order) && $this->markPaid($order)) {
            $this->emailAdminsAboutPaidOrder($order->fresh());
            $this->broadcastOrderConfirmed($order->fresh());
        }

        return response('OK', 200);
    }

    public function receipt(Order $order): mixed
    {
        abort_unless($order->paid_at, 404);

        return Pdf::loadView('receipts.pdf', ['order' => $order])->download($order->order_number.'-receipt.pdf');
    }

    private function storePaymentProof(UploadedFile $proof): string
    {
        $directory = public_path('images/payment-proofs');
        File::ensureDirectoryExists($directory);

        $extension = strtolower($proof->getClientOriginalExtension());
        $extension = in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) ? $extension : 'png';
        $filename = 'payment-proof-'.Str::lower(Str::random(10)).'.'.$extension;
        $proof->move($directory, $filename);

        return '/images/payment-proofs/'.$filename;
    }

    private function markPaid(Order $order): bool
    {
        $markedPaid = DB::transaction(function () use ($order): bool {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->paid_at) {
                return false;
            }

            $lockedOrder->update(['status' => 'paid', 'paid_at' => now()]);

            return true;
        });

        if ($markedPaid) {
            app(PusherBeams::class)->notifyAdminsAboutPaymentConfirmed($order->fresh());
        }

        return $markedPaid;
    }

    private function emailAdminsAboutPaidOrder(Order $order): void
    {
        $recipients = $order->seller_id
            ? User::query()->whereKey($order->seller_id)->whereNotNull('email')->pluck('email')->all()
            : User::role('admin')->whereNotNull('email')->pluck('email')->all();
        if ($recipients === []) {
            Log::warning('Paid order email was not sent because no admin recipients were found.', [
                'order' => $order->order_number,
            ]);

            return;
        }

        try {
            Mail::to($recipients)->send(new OrderPaid($order));
        } catch (Throwable $exception) {
            Log::error('Unable to email admins about a confirmed order.', [
                'order' => $order->order_number,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function broadcastOrderConfirmed(Order $order): void
    {
        if (config('broadcasting.default') !== 'pusher') {
            return;
        }

        $pusher = config('broadcasting.connections.pusher');
        if (! filled($pusher['app_id'] ?? null)
            || ! filled($pusher['key'] ?? null)
            || ! filled($pusher['secret'] ?? null)
            || ! filled($pusher['options']['cluster'] ?? null)) {
            Log::warning('Pusher is enabled without complete credentials; the order alert was not sent.', [
                'order' => $order->order_number,
            ]);

            return;
        }

        try {
            event(new OrderConfirmed($order));
        } catch (Throwable $exception) {
            Log::error('Unable to broadcast a confirmed order to admins.', [
                'order' => $order->order_number,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function broadcastOrderReceived(Order $order): void
    {
        if (config('broadcasting.default') !== 'pusher') {
            return;
        }

        $pusher = config('broadcasting.connections.pusher');
        if (! filled($pusher['app_id'] ?? null)
            || ! filled($pusher['key'] ?? null)
            || ! filled($pusher['secret'] ?? null)
            || ! filled($pusher['options']['cluster'] ?? null)) {
            Log::warning('Pusher is enabled without complete credentials; the new order alert was not sent.', [
                'order' => $order->order_number,
            ]);

            return;
        }

        try {
            event(new OrderReceived($order));
        } catch (Throwable $exception) {
            Log::error('Unable to broadcast a new order to admins.', [
                'order' => $order->order_number,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function reserveInventory(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->inventory_reserved_at) {
                return;
            }

            foreach ($lockedOrder->items as $item) {
                $reserved = Product::query()->whereKey($item['product_id'])
                    ->where('is_active', true)
                    ->where('stock', '>=', $item['quantity'])
                    ->decrement('stock', $item['quantity']);

                if ($reserved !== 1) {
                    throw ValidationException::withMessages(['cart' => "{$item['name']} has just sold out. Please contact us for help."]);
                }
            }

            $lockedOrder->update(['inventory_reserved_at' => now()]);
        });
    }

    private function releaseInventory(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if (! $lockedOrder->inventory_reserved_at || $lockedOrder->paid_at) {
                return;
            }

            foreach ($lockedOrder->items as $item) {
                Product::query()->whereKey($item['product_id'])->increment('stock', $item['quantity']);
            }

            $lockedOrder->update(['inventory_reserved_at' => null]);
        });
    }
}
