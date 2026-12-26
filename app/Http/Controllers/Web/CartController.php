<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Mail\FreeResourceRequestConfirmation;
use App\Mail\OrderConfirmation;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\AdminNotificationService;
use App\Services\PaymentService;
use App\Services\PhoneService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RyanChandler\LaravelCloudflareTurnstile\Rules\Turnstile;
use Throwable;

class CartController extends Controller
{
    protected PaymentService $paymentService;
    protected PhoneService $phoneService;
    protected AdminNotificationService $notificationService;

    public function __construct(
        PaymentService $paymentService,
        PhoneService $phoneService,
        AdminNotificationService $notificationService
    ) {
        $this->paymentService = $paymentService;
        $this->phoneService = $phoneService;
        $this->notificationService = $notificationService;
    }

    public function index()
    {
        return response()->json([
            'success' => true,
            'cart'    => $this->buildCartPayload(),
        ]);
    }

    public function add(Request $request)
    {
        $request->validate([
            'book_id'  => 'required|exists:books,id',
            'edition'  => 'required|in:digital,hardcopy',
            'quantity' => 'nullable|integer|min:1|max:20',
        ]);

        $book = Book::findOrFail($request->book_id);
        $edition = $request->input('edition');
        $quantity = (int) $request->input('quantity', 1);

        if ($edition === 'digital') {
            if (!$book->is_downloadable) {
                return response()->json([
                    'success' => false,
                    'message' => 'This book does not have a soft copy available.',
                ], 422);
            }
            $quantity = 1;
        } else {
            if (!$book->has_hardcopy_option) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hard copy is not available for this book.',
                ], 422);
            }
        }

        $cart = session('book_cart', []);
        $key = $book->id . ':' . $edition;

        if (isset($cart[$key])) {
            $cart[$key]['quantity'] = $edition === 'digital'
                ? 1
                : min(20, $cart[$key]['quantity'] + $quantity);
        } else {
            $cart[$key] = [
                'key'      => $key,
                'book_id'  => $book->id,
                'edition'  => $edition,
                'quantity' => $quantity,
            ];
        }

        session(['book_cart' => $cart]);

        return response()->json([
            'success' => true,
            'message' => $book->title . ' added to your cart.',
            'cart'    => $this->buildCartPayload(),
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'key'      => 'required|string',
            'quantity' => 'required|integer|min:0|max:20',
        ]);

        $cart = session('book_cart', []);
        $key = $request->input('key');
        $quantity = (int) $request->input('quantity');

        if (isset($cart[$key])) {
            if ($quantity <= 0) {
                unset($cart[$key]);
            } else {
                $cart[$key]['quantity'] = $cart[$key]['edition'] === 'digital' ? 1 : $quantity;
            }
            session(['book_cart' => $cart]);
        }

        return response()->json([
            'success' => true,
            'cart'    => $this->buildCartPayload(),
        ]);
    }

    public function remove(Request $request)
    {
        $request->validate([
            'key' => 'required|string',
        ]);

        $cart = session('book_cart', []);
        unset($cart[$request->input('key')]);
        session(['book_cart' => $cart]);

        return response()->json([
            'success' => true,
            'cart'    => $this->buildCartPayload(),
        ]);
    }

    public function clear()
    {
        session()->forget(['book_cart', 'book_cart_prefill']);

        return response()->json([
            'success' => true,
            'cart'    => $this->buildCartPayload(),
        ]);
    }

    /** Restore items into this browser's editable cart without altering the pending order. */
    public function restore(Request $request, string $orderNumber)
    {
        $bound = $request->session()->get('payment_recovery_order_number');
        abort_unless(is_string($bound) && hash_equals($bound, $orderNumber), 403);

        $order = Order::with('items')->where('order_number', $orderNumber)->firstOrFail();
        if ($order->payment_status === 'paid') {
            return redirect()->route('payment.success', ['order' => $orderNumber]);
        }
        if ($order->payment_status !== 'pending' || !in_array($order->payment_method, ['payfast', 'yoco'], true)) {
            return redirect()->route('payment.failure')
                ->with('warning', 'This order is not available for cart recovery. Contact support.');
        }

        $cart = $request->session()->get('book_cart', []);
        $cart = is_array($cart) ? $cart : [];
        foreach ($order->items as $item) {
            $id = (int) $item->book_id;
            $edition = $item->edition;
            if ($id < 1 || !in_array($edition, ['digital', 'hardcopy'], true)) {
                continue;
            }
            $key = $id . ':' . $edition;
            // Preserve any edits already made in this browser; never double quantities.
            if (!isset($cart[$key])) {
                $cart[$key] = [
                    'key' => $key,
                    'book_id' => $id,
                    'edition' => $edition,
                    'quantity' => $edition === 'digital' ? 1 : max(1, min(20, (int) $item->quantity)),
                ];
            }
        }

        $request->session()->put('book_cart', $cart);
        $request->session()->put('book_cart_prefill', [
            'name' => $order->buyer_name,
            'email' => $order->buyer_email,
            'phone' => $order->buyer_phone,
            'collection_location' => $order->collection_location,
            'delivery_notes' => $order->delivery_notes,
            'delivery_region' => $order->delivery_region,
            'delivery_address_1' => $order->delivery_address_1,
            'delivery_address_2' => $order->delivery_address_2,
            'delivery_suburb' => $order->delivery_suburb,
            'delivery_city' => $order->delivery_city,
            'delivery_province' => $order->delivery_province,
            'delivery_postal_code' => $order->delivery_postal_code,
            'delivery_country' => $order->delivery_country,
        ]);

        // The normal cart builder re-checks book availability, quantities, and live prices.
        $restored = $this->buildCartPayload();
        if ($restored['items'] === []) {
            return redirect()->route('books.index')
                ->with('warning', 'These books are no longer available. Please choose from the catalogue.');
        }
        return redirect()->route('books.index', ['cart' => 'open'])
            ->with('warning', 'Your cart is ready to edit. Any new checkout creates a new order. Check that the earlier payment did not go through.');
    }

    public function checkout(Request $request)
    {
        $cart = $this->buildCartPayload();
        $recovery = session('payment_recovery_order_number');
        if (is_string($recovery) && $recovery !== '') {
            $oldOrder = Order::where('order_number', $recovery)->first();
            if ($oldOrder && $oldOrder->payment_status === 'paid') {
                return response()->json([
                    'success' => false,
                    'message' => 'Your previous payment completed. Check your order before paying again.',
                ], 409);
            }
        }
        if (empty($cart['items'])) {
            return response()->json([
                'success' => false,
                'message' => 'Your cart is empty.',
            ], 422);
        }

        $baseValidator = Validator::make($request->all(), [
            'name'                  => 'required|string|max:255',
            'email'                 => 'required|email|max:255',
            'phone'                 => 'required|string|max:50',
            'collection_location'   => $cart['needs_collection_location'] ? 'required|string|max:255' : 'nullable|string|max:255',
            'delivery_notes'        => 'nullable|string|max:500',
            'cf-turnstile-response' => ['bail', 'required', new Turnstile],
        ], [], [
            'cf-turnstile-response' => 'human verification',
            'collection_location'   => 'preferred area / collection location',
        ]);

        if ($baseValidator->fails()) {
            $verificationFailed = $baseValidator->errors()->has('cf-turnstile-response');
            return response()->json([
                'success' => false,
                'field'   => $verificationFailed ? 'cf-turnstile-response' : null,
                'message' => $verificationFailed
                    ? 'Security verification expired or was rejected. Refresh verification and try again.'
                    : $baseValidator->errors()->first(),
                'errors'  => $baseValidator->errors(),
            ], 422);
        }

        $validatedPhone = $this->phoneService->validatePhone($request->phone);
        if (!$validatedPhone['valid']) {
            return response()->json([
                'success' => false,
                'message' => $validatedPhone['message'],
                'field'   => 'phone',
            ], 422);
        }

        $shippingFee = 0.00;
        $addressData = [];

        if ($cart['needs_shipping_address']) {
            $region = $request->input('delivery_region');
            $regions = shipping_regions();

            if (!$region || !isset($regions[$region])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please select a valid delivery region.',
                    'field'   => 'delivery_region',
                ], 422);
            }

            $addressValidator = Validator::make($request->all(), [
                'delivery_address_1'   => 'required|string|max:255',
                'delivery_city'        => 'required|string|max:120',
                'delivery_province'    => 'required|string|max:120',
                'delivery_postal_code' => 'required|string|max:20',
                'delivery_country'     => 'required|string|max:80',
            ]);

            if ($addressValidator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $addressValidator->errors()->first(),
                    'errors'  => $addressValidator->errors(),
                    'field'   => 'delivery',
                ], 422);
            }

            // Enforce country-region consistency for single-country regions
            $expectedCountry = $this->expectedCountryForRegion($region, $regions[$region]['label'] ?? '');
            $submittedCountry = trim((string) $request->delivery_country);
            if ($expectedCountry && strcasecmp($submittedCountry, $expectedCountry) !== 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Delivery country must be {$expectedCountry} for the selected region.",
                    'field'   => 'delivery_country',
                ], 422);
            }

            $shippingFee = (float) $regions[$region]['fee'];
            $addressData = [
                'delivery_region'      => $region,
                'delivery_name'        => $request->input('delivery_name', $request->name),
                'delivery_phone'       => $validatedPhone['formatted'],
                'delivery_email'       => $request->email,
                'delivery_address_1'   => $request->delivery_address_1,
                'delivery_address_2'   => $request->delivery_address_2,
                'delivery_suburb'      => $request->delivery_suburb,
                'delivery_city'        => $request->delivery_city,
                'delivery_province'    => $request->delivery_province,
                'delivery_postal_code' => $request->delivery_postal_code,
                'delivery_country'     => $expectedCountry ?: $submittedCountry,
            ];
        }

        $totalAmount = round($cart['paid_subtotal'] + $shippingFee, 2);
        $isFreeOnly = $totalAmount <= 0;
        $hasFreeItems = collect($cart['items'])->contains(fn ($i) => $i['is_free']);
        $hasPaidItems = collect($cart['items'])->contains(fn ($i) => !$i['is_free']);

        $orderType = $isFreeOnly ? 'free_request' : ($hasFreeItems ? 'mixed' : 'paid');

        if ($cart['needs_shipping_address']) {
            $fulfillmentStatus = 'awaiting_shipment';
        } elseif ($cart['needs_collection_location']) {
            $fulfillmentStatus = 'awaiting_collection';
        } else {
            $fulfillmentStatus = 'none';
        }

        // Verify gateway availability before writing an order or clearing the cart.
        // Failed initialization must leave the customer's selections intact.
        $gatewayName = $isFreeOnly ? 'free'
            : $this->paymentService->resolveCustomerGateway($request->input('gateway'));
        if (!$isFreeOnly) {
            if ($gatewayName === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please choose an available payment provider.',
                    'field' => 'gateway',
                ], 422);
            }
            $gateway = $this->paymentService->getGateway($gatewayName);
            if (!$gateway || !$gateway->isAvailable()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment gateway is currently unavailable. Your cart has been kept.',
                ], 503);
            }
        }

        $order = DB::transaction(function () use ($request, $validatedPhone, $cart, $totalAmount, $shippingFee, $isFreeOnly, $orderType, $fulfillmentStatus, $addressData, $gatewayName) {
            $firstItem = $cart['items'][0];

            $order = Order::create(array_merge([
                'order_type'          => $orderType,
                'book_id'             => $firstItem['book_id'],
                'buyer_name'          => $request->name,
                'buyer_email'         => $request->email,
                'buyer_phone'         => $validatedPhone['formatted'],
                'delivery_type'       => ($cart['needs_shipping_address'] || $cart['needs_collection_location']) ? 'hardcopy' : 'digital',
                'collection_location' => $request->input('collection_location'),
                'delivery_notes'      => $request->input('delivery_notes'),
                'amount'              => $totalAmount,
                'shipping_fee'        => $shippingFee,
                'hardcopy_price'      => $cart['paid_hardcopy_subtotal'] > 0 ? $cart['paid_hardcopy_subtotal'] : null,
                'payment_method'      => $gatewayName,
                'payment_status'      => $isFreeOnly ? 'free' : 'pending',
                'fulfillment_status'  => $fulfillmentStatus,
            ], $addressData));

            foreach ($cart['items'] as $item) {
                OrderItem::create([
                    'order_id'       => $order->id,
                    'book_id'        => $item['book_id'],
                    'title'          => $item['title'],
                    'edition'        => $item['edition'],
                    'quantity'       => $item['quantity'],
                    'unit_price'     => $item['unit_price'],
                    'is_free'        => $item['is_free'],
                    'download_token' => $item['edition'] === 'digital' ? Str::random(64) : null,
                ]);
            }

            return $order->load('items.book', 'book');
        });

        if ($isFreeOnly) {
            session()->forget(['book_cart', 'book_cart_prefill']);
            try {
                if ($cart['needs_collection_location']) {
                    Mail::to($order->buyer_email)->send(new FreeResourceRequestConfirmation($order));
                } else {
                    Mail::to($order->buyer_email)->send(new OrderConfirmation($order));
                }
            } catch (Throwable $e) {
                Log::error('Failed to send free resource confirmation email', [
                    'order_number' => $order->order_number,
                    'error'        => $e->getMessage(),
                ]);
            }

            $this->notificationService->notifyNewOrder($order);

            return response()->json([
                'success'      => true,
                'free'         => true,
                'order_number' => $order->order_number,
                'redirect_url' => route('payment.success', ['order' => $order->order_number]),
            ]);
        }

        // Retain the editable cart while the gateway result is unresolved.
        // Clear it only after payment succeeds, and only if it was not edited.
        session()->put('payment_cart_snapshot', session('book_cart', []));
        session()->put('payment_cart_snapshot_order', $order->order_number);
        session()->put('book_cart_prefill', $request->only([
            'name', 'email', 'phone', 'collection_location', 'delivery_notes',
            'delivery_region', 'delivery_address_1', 'delivery_address_2',
            'delivery_suburb', 'delivery_city', 'delivery_province',
            'delivery_postal_code', 'delivery_country',
        ]));
        session()->forget('payment_recovery_order_number');
        session()->put('payment_order_number', $order->order_number);
        session()->put('payment_status', 'pending');

        return response()->json([
            'success'      => true,
            'free'         => false,
            'order_number' => $order->order_number,
            'redirect_url' => $gateway->getCheckoutUrl($order),
        ]);
    }

    protected function expectedCountryForRegion(string $regionKey, string $label): ?string
    {
        $lowerKey = strtolower($regionKey);
        $lowerLabel = strtolower($label);

        if ($lowerKey === 'za' || str_contains($lowerLabel, 'south africa')) {
            return 'South Africa';
        }
        if ($lowerKey === 'us' || str_contains($lowerLabel, 'united states')) {
            return 'United States';
        }

        return null;
    }

    protected function buildCartPayload(): array
    {
        $raw = session('book_cart', []);
        if (empty($raw)) {
            return [
                'items'                     => [],
                'item_count'                => 0,
                'paid_subtotal'             => 0.0,
                'paid_hardcopy_subtotal'    => 0.0,
                'needs_shipping_address'    => false,
                'needs_collection_location' => false,
                'has_digital'               => false,
                'currency'                  => currency_symbol(),
            ];
        }

        $bookIds = collect($raw)->pluck('book_id')->unique()->all();
        $books = Book::whereIn('id', $bookIds)->get()->keyBy('id');

        $items = [];
        $validRaw = [];
        $itemCount = 0;
        $paidSubtotal = 0.0;
        $paidHardcopySubtotal = 0.0;
        $needsShippingAddress = false;
        $needsCollectionLocation = false;
        $hasDigital = false;

        foreach ($raw as $key => $entry) {
            $book = $books->get($entry['book_id'] ?? null);
            if (!$book) {
                continue;
            }

            $edition = $entry['edition'] === 'hardcopy' ? 'hardcopy' : 'digital';
            if ($edition === 'digital' && !$book->is_downloadable) {
                continue;
            }
            if ($edition === 'hardcopy' && !$book->has_hardcopy_option) {
                continue;
            }

            $quantity = $edition === 'digital' ? 1 : max(1, min(20, (int) ($entry['quantity'] ?? 1)));
            $isFree = (bool) $book->is_free;
            $unitPrice = $isFree
                ? 0.0
                : ($edition === 'hardcopy' ? (float) $book->hardcopy_price_raw : (float) $book->raw_price);

            if (!$isFree && $unitPrice <= 0) {
                continue;
            }

            $lineTotal = round($unitPrice * $quantity, 2);
            $paidSubtotal += $lineTotal;
            if (!$isFree && $edition === 'hardcopy') {
                $paidHardcopySubtotal += $lineTotal;
                $needsShippingAddress = true;
            }
            if ($isFree && $edition === 'hardcopy') {
                $needsCollectionLocation = true;
            }
            if ($edition === 'digital') {
                $hasDigital = true;
            }

            $itemCount += $quantity;
            $validRaw[$key] = [
                'key'      => $key,
                'book_id'  => $book->id,
                'edition'  => $edition,
                'quantity' => $quantity,
            ];

            $items[] = [
                'key'         => $key,
                'book_id'     => $book->id,
                'title'       => $book->title,
                'slug'        => $book->slug,
                'cover_url'   => $book->cover_url,
                'cover_color' => $book->cover_color ?? '#1E2A44',
                'edition'     => $edition,
                'quantity'    => $quantity,
                'is_free'     => $isFree,
                'unit_price'  => $unitPrice,
                'line_total'  => $lineTotal,
                'price_label' => $isFree ? 'Free' : money($lineTotal),
            ];
        }

        if (count($validRaw) !== count($raw)) {
            session(['book_cart' => $validRaw]);
        }

        return [
            'items'                     => $items,
            'item_count'                => $itemCount,
            'paid_subtotal'             => round($paidSubtotal, 2),
            'paid_hardcopy_subtotal'    => round($paidHardcopySubtotal, 2),
            'needs_shipping_address'    => $needsShippingAddress,
            'needs_collection_location' => $needsCollectionLocation,
            'has_digital'               => $hasDigital,
            'currency'                  => currency_symbol(),
        ];
    }
}
