<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Mail\OrderConfirmation;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\PaymentGateways\YocoGateway;
use App\Services\PaymentService;
use App\Services\PhoneService;
use App\Services\RepeatPurchasePolicy;
use App\Services\YocoPaymentConfirmationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Throwable;
use RyanChandler\LaravelCloudflareTurnstile\Rules\Turnstile;

class PaymentController extends Controller
{
    protected PaymentService $paymentService;
    protected PhoneService $phoneService;

    public function __construct(PaymentService $paymentService, PhoneService $phoneService)
    {
        $this->paymentService = $paymentService;
        $this->phoneService = $phoneService;
    }

    /* ─── INITIATE PAYMENT ─── */
    public function initiate(Request $request)
    {
        // ─── BASE VALIDATION ───
        $validator = Validator::make($request->all(), [
            'book_id' => 'required|exists:books,id',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:50',
            'gateway' => 'nullable|string|in:payfast,yoco',
            'delivery_type' => 'nullable|in:digital,hardcopy',
            'quantity' => 'nullable|integer|min:1|max:30',
            'cf-turnstile-response' => ['bail', 'required', new Turnstile],
        ]);

        if ($validator->fails()) {
            $verificationFailed = $validator->errors()->has('cf-turnstile-response');
            return response()->json([
                'success' => false,
                'field' => $verificationFailed ? 'cf-turnstile-response' : null,
                'message' => $verificationFailed
                    ? 'Security verification expired or was rejected. Refresh verification and try again.'
                    : $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }
        $book = Book::findOrFail($request->book_id);
        $deliveryType = $request->input('delivery_type', 'digital');
        $quantity = $deliveryType === 'hardcopy' ? (int) $request->input('quantity', 1) : 1;
        $policy = app(RepeatPurchasePolicy::class);
        if ($quantity > $policy->maxUnits()) {
            return response()->json(['success' => false, 'message' => 'The order quantity limit has been exceeded.'], 422);
        }

        // ─── VALIDATE BOOK IS PURCHASABLE ───
        if ($book->is_free) {
            return response()->json(['success' => false, 'message' => 'This book is free. Please download directly.'], 400);
        }

        if ($deliveryType === 'digital' && !$book->book_file) {
            return response()->json(['success' => false, 'message' => 'This book is not available for purchase yet.'], 400);
        }

        if ($deliveryType === 'digital' && $book->price <= 0) {
            return response()->json(['success' => false, 'message' => 'Invalid book price.'], 400);
        }

        if ($deliveryType === 'digital') {
            $access = $policy->activeDigitalAccess($request->email, $book);
            if ($access) {
                try {
                    if (!$policy->resendDigitalAccess($access, $book)) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Digital access reminders are temporarily limited. No payment was started.',
                        ], 429);
                    }
                } catch (Throwable $e) {
                    Log::warning('Existing digital access reminder could not be sent', [
                        'failure_class' => class_basename($e),
                    ]);
                    return response()->json([
                        'success' => false,
                        'message' => 'The existing access reminder could not be emailed. No payment was started.',
                    ], 503);
                }
                return response()->json([
                    'success' => true,
                    'access_resent' => true,
                    'message' => 'Your existing digital access link was emailed to the original purchaser. No new payment was started.',
                ]);
            }
        }

        if ($policy->hasReachedPaidOrderLimit($request->email)) {
            return response()->json([
                'success' => false,
                'message' => 'The purchase limit for this email has been reached. Please contact support.',
            ], 422);
        }

        $gatewayName = $this->paymentService->resolveCustomerGateway($request->input('gateway'));
        if ($gatewayName === null) {
            return response()->json([
                'success' => false,
                'message' => 'Please choose an available payment provider.',
                'field' => 'gateway',
            ], 422);
        }

        // ─── HARDCOPY VALIDATION ───
        $shippingFee = 0.00;
        $hardcopyPrice = null;
        $addressData = [];
        if ($deliveryType === 'hardcopy') {
            if (!$book->has_hardcopy_option) {
                return response()->json(['success' => false, 'message' => 'Hard copy is not available for this book.'], 400);
            }

            $region = $request->input('delivery_region');

            // ─── READ REGIONS FROM SETTINGS, NOT CONFIG ───
            $regions = shipping_regions();
            if (!$region || !isset($regions[$region])) {
                return response()->json(['success' => false, 'message' => 'Please select a valid delivery region.', 'field' => 'delivery_region'], 422);
            }

            // ─── REQUIRED ADDRESS FIELDS ───
            $hardcopyValidator = Validator::make($request->all(), [
                'delivery_address_1' => 'required|string|max:255',
                'delivery_city' => 'required|string|max:120',
                'delivery_province' => 'required|string|max:120',
                'delivery_postal_code' => 'required|string|max:20',
                'delivery_country' => 'required|string|max:80',
                'delivery_name' => 'nullable|string|max:255',
                'delivery_phone' => 'nullable|string|max:50',
            ]);

            if ($hardcopyValidator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please complete the delivery address.',
                    'errors'  => $hardcopyValidator->errors(),
                    'field'   => 'delivery',
                ], 422);
            }

            $regionKey = strtolower($region);
            $regionLabel = strtolower($regions[$region]['label'] ?? '');
            $submittedCountry = trim((string) $request->delivery_country);
            if (($regionKey === 'za' || str_contains($regionLabel, 'south africa')) && strcasecmp($submittedCountry, 'South Africa') !== 0) {
                return response()->json(['success' => false, 'message' => 'Delivery country must be South Africa for the selected region.', 'field' => 'delivery_country'], 422);
            }
            if (($regionKey === 'us' || str_contains($regionLabel, 'united states')) && strcasecmp($submittedCountry, 'United States') !== 0) {
                return response()->json(['success' => false, 'message' => 'Delivery country must be United States for the selected region.', 'field' => 'delivery_country'], 422);
            }

            $shippingFee   = (float) $regions[$region]['fee'];
            $hardcopyPrice = (float) $book->hardcopy_price_raw;

            $addressData = [
                'delivery_region' => $region,
                'delivery_name' => $request->input('delivery_name', $request->name),
                'delivery_phone' => $request->input('delivery_phone', $request->phone),
                'delivery_email' => $request->email,
                'delivery_address_1' => $request->delivery_address_1,
                'delivery_address_2' => $request->delivery_address_2,
                'delivery_suburb' => $request->delivery_suburb,
                'delivery_city' => $request->delivery_city,
                'delivery_province' => $request->delivery_province,
                'delivery_postal_code' => $request->delivery_postal_code,
                'delivery_country' => $request->delivery_country,
                'delivery_notes' => $request->delivery_notes,
            ];
        }

        // ─── PHONE VALIDATION ───
        $validatedPhone = $this->phoneService->validatePhone($request->phone);
        if (!$validatedPhone['valid']) {
            return response()->json(['success' => false, 'message' => $validatedPhone['message'], 'field' => 'phone'], 422);
        }

        // ─── EMAIL VALIDATION ───
        $validatedEmail = $this->validateEmail($request->email);
        if (!$validatedEmail['valid']) {
            return response()->json(['success' => false, 'message' => $validatedEmail['message'], 'field' => 'email'], 422);
        }

        // ─── CALCULATE TOTAL ───
        $basePrice = $deliveryType === 'hardcopy' ? $hardcopyPrice : (float) $book->price;
        $totalAmount = round($basePrice * $quantity + $shippingFee, 2);

        $result = $this->paymentService->initiatePayment($book, [
            'name' => $request->name,
            'email' => $validatedEmail['email'],
            'phone' => $validatedPhone['formatted'],
            'amount' => $totalAmount,
            'quantity' => $quantity,
            'delivery_type' => $deliveryType,
            'shipping_fee' => $shippingFee,
            'hardcopy_price' => $deliveryType === 'hardcopy' ? $basePrice * $quantity : null,
            'address' => $addressData,
        ], $gatewayName);

        if (!$result['success']) {
            return response()->json(['success' => false, 'message' => $result['message'] ?? 'Payment initiation failed.'], 400);
        }

        // ─── STORE ORDER NUMBER IN SESSION (FALLBACK) ───
        session()->put('payment_order_number', $result['order_number']);
        session()->put('payment_status', 'pending');

        Log::info('Payment initiated', [
            'order_number' => $result['order_number'],
            'delivery_type' => $deliveryType,
            'amount' => $totalAmount,
            'shipping_fee' => $shippingFee,
        ]);

        return response()->json($result);
    }

    /* ─── CHECKOUT PAGE ─── */
    public function checkout(Request $request, string $gateway, string $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();

        if ($order->payment_status === 'paid') {
            return redirect()->route('payment.success', ['order' => $orderNumber]);
        }

        $gatewayInstance = $this->paymentService->getGateway($gateway);
        abort_unless($order->payment_method === $gateway, 403);
        if (!$gatewayInstance || !$gatewayInstance->isAvailable()) {
            abort(503, 'Payment gateway is not available.');
        }

        if ($gateway === 'yoco') {
            abort_unless($order->payment_method === 'yoco'
                && session('payment_order_number') === $orderNumber
                && $order->payment_status === 'pending', 403);
            $result = $gatewayInstance->initiate($order);
            if (!($result['success'] ?? false)) {
                return redirect()->route('books.index')->with('warning',
                    'Online payment is temporarily unavailable. Your cart has been kept.');
            }
            $order->update(['transaction_id' => $result['transaction_id']]);
            if (($result['status'] ?? '') === 'completed') {
                // Verify against Yoco before presenting this as a completed payment.
                return redirect()->route('payment.return', ['gateway' => 'yoco']);
            }
            return redirect()->away($result['redirect_url']);
        }

        $paymentData = $gatewayInstance->initiate($order, [
            'name' => $order->buyer_name,
            'email' => $order->buyer_email,
            'phone' => $order->buyer_phone,
        ]);

        return view('public.payment.v160.checkout', [
            'order' => $order,
            'gateway' => $gateway,
            'paymentData' => $paymentData,
        ]);
    }

    /* ─── PAYMENT RETURN (SUCCESS) ─── */
    public function return(Request $request, string $gateway)
    {
        // The browser redirect is not proof of payment. Confirm via Yoco API.
        if ($gateway === 'yoco') {
            $number = session('payment_order_number');
            $order = is_string($number) ? Order::where('order_number', $number)->first() : null;
            if (!$order || $order->payment_method !== 'yoco') {
                return redirect()->route('books.index');
            }
            $this->confirmYocoOrder($order);
            return redirect()->route('payment.success', ['order' => $number]);
        }
        // ─── GET DATA FROM REQUEST ───
        $data = $request->all();

        // ─── IF GET HAS NO DATA, CHECK POST BODY ───
        if (empty($data)) {
            $rawInput = file_get_contents('php://input');
            if ($rawInput) {
                parse_str($rawInput, $parsedData);
                if (!empty($parsedData)) {
                    $data = $parsedData;
                }
            }
        }

        Log::info('Payment return - redirect from gateway', [
            'gateway' => $gateway,
            'data' => $data,
            'method' => $request->method(),
            'query_string' => $request->getQueryString(),
            'session' => session()->all(),
        ]);

        // ─── PRIORITIZE REQUEST DATA OVER SESSION ───
        $orderNumber = $data['m_payment_id'] 
            ?? $data['order_number'] 
            ?? session('payment_order_number');
        
        if (!$orderNumber) {
            Log::warning('No order number found in return', ['data' => $data]);
            return redirect()->route('payment.failure')
                ->with('error', 'Payment information not found.');
        }

        $order = Order::where('order_number', $orderNumber)->first();
        
        if (!$order) {
            Log::warning('Order not found', ['order_number' => $orderNumber]);
            return redirect()->route('payment.failure')
                ->with('error', 'Order not found.');
        }

        // ─── FIRST CHECK DATABASE - WEBHOOK MAY HAVE ALREADY UPDATED IT ───
        if ($order->payment_status === 'paid') {
            $this->clearCompletedCart($orderNumber);
            session()->forget(['payment_order_number', 'payment_status']);
            return redirect()->route('payment.success', ['order' => $orderNumber])
                ->with('success', 'Payment successful! Your book is now available for download.');
        }

        // ─── IF STILL PENDING, TRY TO VERIFY ───
        if ($order->payment_status === 'pending') {
            // ─── CHECK TRANSACTION ID ───
            $transactionId = $request->get('pf_payment_id') ?? $order->transaction_id;
            
            if ($transactionId) {
                $result = $this->paymentService->verifyPayment($transactionId, $gateway);
                if ($result['success']) {
                    $order->update([
                        'payment_status' => 'paid',
                        'transaction_id' => $transactionId,
                    ]);
                    
                    // ─── SEND CONFIRMATION EMAIL ───
                    try {
                        Mail::to($order->buyer_email)->send(new OrderConfirmation($order));
                        Log::info('Order confirmation email sent from return', [
                            'order_number' => $order->order_number,
                        ]);
                    } catch (Throwable $e) {
                        Log::error('Failed to send order confirmation email from return', [
                            'order_number' => $order->order_number,
                            'error' => $e->getMessage(),
                        ]);
                    }

                    $this->clearCompletedCart($orderNumber);
                    session()->forget(['payment_order_number', 'payment_status']);
                    
                    return redirect()->route('payment.success', ['order' => $orderNumber])
                        ->with('success', 'Payment successful! Your book is now available for download.');
                }
            }

            // ─── STILL PENDING - SHOW SUCCESS WITH PENDING MESSAGE ───
            return redirect()->route('payment.success', ['order' => $orderNumber])
                ->with('info', 'Your payment is being processed. You will receive an email confirmation shortly.');
        }
        // ─── IF NO DATA, REDIRECT TO FAILURE ───
        return redirect()->route('payment.failure')
            ->with('error', 'We could not confirm your payment. Please check your email for confirmation.');
    }
    
    /* ─── PAYMENT CANCEL ─── */
    public function cancel(Request $request, string $gateway)
    {
        // Only the checkout recorded in this browser session may be recovered.
        // The gateway callback alone is not proof of ownership or failed payment.
        $sessionOrder = session('payment_order_number');
        $providedOrder = $request->input('m_payment_id', $request->input('order_number'));
        $matches = is_string($sessionOrder) && $sessionOrder !== ''
            && ($providedOrder === null || (is_string($providedOrder)
                && hash_equals($sessionOrder, $providedOrder)));
        $order = $matches ? Order::where('order_number', $sessionOrder)->first() : null;

        session()->forget(['payment_order_number', 'payment_status', 'payment_recovery_order_number']);
        Log::info('Customer returned from cancelled checkout', [
            'gateway' => $gateway,
            'matched_session_order' => $order !== null,
        ]);

        if ($order && $order->payment_status === 'paid') {
            return redirect()->route('payment.success', ['order' => $order->order_number]);
        }
        if ($order && in_array($gateway, ['payfast', 'yoco'], true)
            && $order->payment_method === $gateway
            && $order->payment_status === 'pending') {
            // Do not change payment_status on cancel: the webhook may still complete.
            session()->put('payment_recovery_order_number', $order->order_number);
            return redirect()->route('payment.failure', ['order' => $order->order_number])
                ->with('warning', 'You cancelled the checkout. The payment remains unconfirmed.');
        }

        return redirect()->route('payment.failure')
            ->with('warning', 'Checkout was cancelled. Contact support if money was deducted.');
    }

    /** Retry the same pending order. Never create a second order or modify Payfast. */
    public function retry(Request $request, string $orderNumber)
    {
        $bound = session('payment_recovery_order_number');
        abort_unless(is_string($bound) && hash_equals($bound, $orderNumber), 403);

        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        if ($order->payment_status === 'paid') {
            session()->forget('payment_recovery_order_number');
            return redirect()->route('payment.success', ['order' => $orderNumber]);
        }
        if ($order->payment_status !== 'pending' || !in_array($order->payment_method, ['payfast', 'yoco'], true)) {
            session()->forget('payment_recovery_order_number');
            return redirect()->route('payment.failure')
                ->with('warning', 'This order is no longer available for retry. Contact support.');
        }

        session()->put('payment_order_number', $orderNumber);
        session()->put('payment_status', 'pending');
        return $this->checkout($request, $order->payment_method, $orderNumber);
    }

    /* ─── WEBHOOK (ITN) ─── */
    public function webhook(Request $request, string $gateway)
    {
        // Yoco must use its dedicated signature-checked endpoint.
        abort_if($gateway === 'yoco', 404);
        // ─── GET DATA FROM REQUEST ───
        $data = $request->all();

        // ─── IF NO DATA, CHECK POST BODY ───
        if (empty($data)) {
            $rawInput = file_get_contents('php://input');
            parse_str($rawInput, $parsedData);
            if (!empty($parsedData)) {
                $data = $parsedData;
            }
        }

        Log::info('Payment webhook (ITN) received', [
            'gateway' => $gateway,
            'data' => $data,
            'ip' => $request->ip(),
        ]);

        // ─── IF STILL NO DATA, RETURN ERROR ───
        if (empty($data)) {
            Log::error('Empty webhook data received');
            return response('ERROR: No data received', 400);
        }

        // ─── PROCESS THE PAYMENT ───
        $result = $this->paymentService->processPaymentResponse($data, $gateway);
        
        // ─── IF PAYMENT SUCCESSFUL ───
        if ($result['success']) {
            $orderNumber = $result['order_number'] ?? null;
            
            if ($orderNumber) {
                // ─── STORE IN SESSION FOR RETURN URL ───
                session()->put('payment_order_number', $orderNumber);
                session()->put('payment_status', 'paid');
                
                Log::info('Payment successful - session stored', [
                    'order_number' => $orderNumber,
                ]);
            }

            // ─── RESPOND TO PAYFAST ───
            return response('OK', 200);
        }

        Log::error('Webhook processing failed', [
            'result' => $result,
            'data' => $data,
        ]);

        return response('ERROR', 400);
    }

    /* ─── PAYMENT SUCCESS ─── */
    public function success(Request $request, string $orderNumber)
    {
        $order = Order::with(['book', 'items.book'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();
        $book = $order->book;
        
        // ─── IF STILL PENDING, TRY TO VERIFY ───
        if ($order->payment_status === 'pending' && $order->payment_method !== 'yoco'
            && $order->transaction_id) {
            $result = $this->paymentService->verifyPayment($order->transaction_id, $order->payment_method);
            if ($result['success']) {
                $order->update(['payment_status' => 'paid']);
                session()->forget(['payment_order_number', 'payment_status']);
            }
        }

        if ($order->payment_status === 'paid') {
            $this->clearCompletedCart($orderNumber);
        }
        $bound = $request->session()->get('payment_order_number');
        $canRefreshYoco = $order->payment_status === 'pending' && $order->payment_method === 'yoco'
            && is_string($bound) && hash_equals($bound, $orderNumber);
        return view('public.payment.v160.success', [
            'order' => $order,
            'book' => $book,
            'canRefreshYoco' => $canRefreshYoco,
        ]);
    }

    /** A same-session, CSRF-protected server-side check; never trusts browser status. */
    public function refreshYocoStatus(Request $request, string $orderNumber)
    {
        $bound = $request->session()->get('payment_order_number');
        abort_unless(is_string($bound) && hash_equals($bound, $orderNumber), 403);
        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        abort_unless($order->payment_method === 'yoco', 404);
        if ($order->payment_status === 'pending') {
            $this->confirmYocoOrder($order);
        }
        $paid = $order->fresh()->payment_status === 'paid';
        return redirect()->route('payment.success', ['order' => $orderNumber])->with('info', $paid
            ? 'Yoco has confirmed your payment.'
            : 'Yoco has not yet confirmed this payment. Please do not pay again until checked.');
    }

    private function confirmYocoOrder(Order $order): void
    {
        if ($order->payment_status !== 'pending') {
            return;
        }
        $gateway = $this->paymentService->getGateway('yoco');
        if (!$gateway instanceof YocoGateway) {
            return;
        }
        try {
            app(YocoPaymentConfirmationService::class)->confirm($order, $gateway);
        } catch (Throwable $e) {
            Log::warning('Yoco return verification unavailable', [
                'order_id' => $order->id, 'failure_class' => class_basename($e),
            ]);
        }
    }

    /* ─── PAYMENT FAILURE ─── */
    public function failure(Request $request, ?string $orderNumber = null)
    {
        // An order reference in a URL must not expose another customer's data.
        $bound = session('payment_recovery_order_number');
        $sameSession = $orderNumber && is_string($bound) && hash_equals($bound, $orderNumber);
        $order = $sameSession ? Order::with(['book', 'items'])->where('order_number', $orderNumber)->first() : null;

        if ($order && $order->payment_status === 'paid') {
            session()->forget('payment_recovery_order_number');
            return redirect()->route('payment.success', ['order' => $order->order_number]);
        }
        $canRetry = $order && $order->payment_status === 'pending'
            && in_array($order->payment_method, ['payfast', 'yoco'], true);
        if ($order && !$canRetry) {
            session()->forget('payment_recovery_order_number');
        }
        session()->forget(['payment_order_number', 'payment_status']);

        return view('public.payment.v160.failure', [
            'order' => $order,
            'canRetry' => (bool) $canRetry,
            'message' => session('error') ?? session('warning') ?? 'Payment was not completed.',
        ]);
    }

    /** Clear only the exact cart submitted for an order that is now paid. */
    private function clearCompletedCart(string $orderNumber): void
    {
        $checkoutOrder = session('payment_cart_snapshot_order');
        if (!is_string($checkoutOrder) || !hash_equals($checkoutOrder, $orderNumber)) {
            return;
        }
        if (session('book_cart', []) === session('payment_cart_snapshot', [])) {
            session()->forget(['book_cart', 'book_cart_prefill']);
        }
        session()->forget([
            'payment_cart_snapshot', 'payment_cart_snapshot_order',
            'payment_recovery_order_number',
        ]);
    }

    /* ─── DOWNLOAD BOOK ─── */
    public function download(Request $request, string $token)
    {
        $orderItem = OrderItem::with(['order', 'book'])
            ->where('download_token', $token)
            ->first();

        if ($orderItem) {
            $order = $orderItem->order;
            $book = $orderItem->book;

            if (!$orderItem->isDigital()) {
                abort(403, 'This item does not have a digital download.');
            }
            if (!$order || !$order->isDownloadable()) {
                abort(403, 'This download link is not available or has expired.');
            }
            if (!$book || !$book->book_file) {
                abort(404, 'Book file not found.');
            }

            $filePath = storage_path('app/public/books/files/' . $book->book_file);
            if (!file_exists($filePath)) {
                abort(404, 'Book file not found.');
            }

            $orderItem->increment('download_count');
            $order->increment('download_count');
            $book->increment('download_count');

            $fileName = $book->slug . '.' . ($book->file_type ?: 'pdf');
            return response()->download($filePath, $fileName, [
                'Content-Type' => $this->getMimeType($book->file_type ?: 'pdf'),
            ]);
        }

        $order = Order::where('download_token', $token)->firstOrFail();

        // Legacy order-level links are only for orders without order items,
        // and never grant a digital edition to a hardcopy-only purchase.
        if ($order->items()->exists() || !$order->isDigital()) {
            abort(403, 'This order has no legacy digital entitlement.');
        }
        if (!$order->isDownloadable()) {
            abort(403, 'This download link is not available or has expired.');
        }

        $book = $order->book;
        
        if (!$book->book_file) {
            abort(404, 'Book file not found.');
        }

        $filePath = storage_path('app/public/books/files/' . $book->book_file);
        
        if (!file_exists($filePath)) {
            Log::error('Book file not found', [
                'book_id' => $book->id,
                'file' => $book->book_file,
            ]);
            abort(404, 'Book file not found.');
        }

        // ─── INCREMENT DOWNLOADS ───
        $order->increment('download_count');
        $book->increment('download_count');
        
        Log::info('Book downloaded', [
            'order_number' => $order->order_number,
            'book_title' => $book->title,
            'user_email' => $order->buyer_email,
        ]);

        $fileName = $book->slug . '.' . $book->file_type;
        
        return response()->download($filePath, $fileName, [
            'Content-Type' => $this->getMimeType($book->file_type),
        ]);
    }

    /* ─── GET MIME TYPE ─── */
    protected function getMimeType(string $fileType): string
    {
        return match ($fileType) {
            'pdf' => 'application/pdf',
            'epub' => 'application/epub+zip',
            'mobi' => 'application/x-mobipocket-ebook',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            default => 'application/octet-stream',
        };
    }

    /* ─── VALIDATE EMAIL ─── */
    protected function validateEmail(string $email): array
    {
        // ─── CHECK IF EMAIL IS EMPTY ───
        if (empty($email)) {
            return [
                'valid' => false,
                'message' => 'Email address is required for payment.',
                'email' => null,
            ];
        }

        // ─── BASIC EMAIL VALIDATION ───
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'valid' => false,
                'message' => 'Please enter a valid email address (e.g., name@example.com).',
                'email' => null,
            ];
        }

        // ─── CHECK FOR COMMON TYPOS ───
        $domain = substr(strrchr($email, "@"), 1);
        $commonDomains = [
            'gmail.com' => 'gmail.com',
            'yahoo.com' => 'yahoo.com',
            'outlook.com' => 'outlook.com',
            'hotmail.com' => 'hotmail.com',
            'icloud.com' => 'icloud.com',
            'protonmail.com' => 'protonmail.com',
            'co.za' => 'co.za',
            // Common typos
            'za' => 'co.za',
            'gmail.co' => 'gmail.com',
            'gmai.com' => 'gmail.com',
            'gmal.com' => 'gmail.com',
            'yaho.com' => 'yahoo.com',
            'hotmail.co' => 'hotmail.com',
        ];

        // ─── CHECK FOR TYPOS IN COMMON DOMAINS ───
        foreach ($commonDomains as $typo => $correct) {
            if ($domain === $typo) {
                $correctedEmail = str_replace($typo, $correct, $email);
                return [
                    'valid' => true,
                    'message' => 'Did you mean ' . $correctedEmail . '?',
                    'email' => $correctedEmail,
                    'warning' => true,
                ];
            }
        }
        
        return [
            'valid' => true,
            'message' => 'Email is valid.',
            'email' => $email,
            'warning' => false,
        ];
    }
}