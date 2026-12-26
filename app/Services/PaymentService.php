<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Mail\OrderConfirmation;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PaymentService
{
    protected array $gateways = [];
    protected string $defaultGateway;
    protected AdminNotificationService $notificationService;

    public function __construct()
    {
        $this->defaultGateway = config('payment.default_gateway', 'payfast');
        $this->notificationService = app(AdminNotificationService::class);
        $this->loadGateways();
    }

    /* ─── LOAD GATEWAYS ─── */
    protected function loadGateways(): void
    {
        $gatewayClasses = config('payment.gateways', [
            'payfast' => \App\Services\PaymentGateways\PayFastGateway::class,
        ]);

        foreach ($gatewayClasses as $name => $class) {
            try {
                if (class_exists($class)) {
                    $gateway = app($class);
                    if ($gateway instanceof PaymentGatewayInterface) {
                        $this->gateways[$name] = $gateway;
                    }
                }
            } catch (Throwable $e) {
                Log::error('Failed to load payment gateway: ' . $name, [
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /* ─── GET AVAILABLE GATEWAYS ─── */
    public function getAvailableGateways(): Collection
    {
        return collect($this->gateways)
            ->filter(fn($gateway) => $gateway->isAvailable());
    }

    /** Only active customer checkout providers are offered on the website. */
    public function customerCheckoutGateways(): array
    {
        $labels = ['payfast' => 'PayFast', 'yoco' => 'Yoco'];
        return array_filter(
            $labels,
            fn (string $label, string $code): bool => isset($this->gateways[$code])
                && $this->gateways[$code]->isAvailable(),
            ARRAY_FILTER_USE_BOTH
        );
    }

    /** Explicit choice required when multiple payment providers are enabled. */
    public function resolveCustomerGateway(mixed $selected): ?string
    {
        $available = $this->customerCheckoutGateways();
        if (is_string($selected) && $selected !== '') {
            return array_key_exists($selected, $available) ? $selected : null;
        }
        return count($available) === 1 ? array_key_first($available) : null;
    }

    /* ─── GET GATEWAY ─── */
    public function getGateway(?string $name = null): ?PaymentGatewayInterface
    {
        $name = $name ?? $this->defaultGateway;

        if (!isset($this->gateways[$name])) {
            Log::warning('Payment gateway not found', ['gateway' => $name]);
            return null;
        }

        return $this->gateways[$name];
    }

    /* ─── INITIATE PAYMENT ─── */
    public function initiatePayment(Book $book, array $buyerData, ?string $gatewayName = null): array
    {
        $gateway = $this->getGateway($gatewayName);

        if (!$gateway) {
            return [
                'success' => false,
                'message' => 'Payment gateway not available.',
            ];
        }

        if (!$gateway->isAvailable()) {
            return [
                'success' => false,
                'message' => 'Payment gateway is not configured.',
            ];
        }

        // ─── EXTRACT DELIVERY FIELDS FROM BUYER DATA ───
        $deliveryType    = $buyerData['delivery_type']  ?? 'digital';
        $shippingFee     = (float) ($buyerData['shipping_fee']   ?? 0);
        $hardcopyPrice   = isset($buyerData['hardcopy_price']) ? (float) $buyerData['hardcopy_price'] : null;
        $totalAmount     = (float) ($buyerData['amount'] ?? $book->price);
        $address         = $buyerData['address'] ?? [];

        // ─── DETERMINE FULFILLMENT STATUS ───
        // Hard copy orders start as "awaiting_shipment" once paid.
        // Digital orders have no fulfillment step.
        $fulfillmentStatus = $deliveryType === 'hardcopy' ? 'awaiting_shipment' : 'none';

        // ─── BUILD ORDER PAYLOAD ───
        $orderData = [
            'book_id'            => $book->id,
            'buyer_name'         => $buyerData['name'],
            'buyer_email'        => $buyerData['email'],
            'buyer_phone'        => $buyerData['phone'] ?? null,
            'amount'             => $totalAmount,
            'shipping_fee'       => $shippingFee,
            'hardcopy_price'     => $hardcopyPrice,
            'payment_status'     => 'pending',
            'payment_method'     => $gateway->getName(),
            'delivery_type'      => $deliveryType,
            'fulfillment_status' => $fulfillmentStatus,
        ];

        // ─── MERGE ADDRESS FIELDS (only set when hardcopy) ───
        if ($deliveryType === 'hardcopy' && !empty($address)) {
            $orderData = array_merge($orderData, $address);
        }

        // ─── CREATE ORDER ───
        $order = Order::create($orderData);

        OrderItem::create([
            'order_id'       => $order->id,
            'book_id'        => $book->id,
            'title'          => $book->title,
            'edition'        => $deliveryType === 'hardcopy' ? 'hardcopy' : 'digital',
            'quantity'       => $deliveryType === 'hardcopy' ? max(1, (int) ($buyerData['quantity'] ?? 1)) : 1,
            'unit_price'     => $deliveryType === 'hardcopy' ? ($hardcopyPrice / max(1, (int) ($buyerData['quantity'] ?? 1))) : (float) $book->price,
            'is_free'        => false,
            'download_token' => $deliveryType === 'digital' ? $order->download_token : null,
        ]);

        // ─── INITIATE PAYMENT ───
        try {
            $result = $gateway->initiate($order, $buyerData);

            if ($result['success']) {
                $order->update([
                    'payment_method' => $gateway->getName(),
                    'transaction_id' => $result['transaction_id'] ?? null,
                ]);

                Log::info('Payment initiated', [
                    'order_number'      => $order->order_number,
                    'gateway'           => $gateway->getName(),
                    'amount'            => $order->amount,
                    'delivery_type'     => $deliveryType,
                    'shipping_fee'      => $shippingFee,
                    'fulfillment'       => $fulfillmentStatus,
                ]);
            }

            return array_merge($result, [
                'order'        => $order,
                'order_number' => $order->order_number,
            ]);
        } catch (Throwable $e) {
            Log::error('Payment initiation failed', [
                'error'    => $e->getMessage(),
                'book_id'  => $book->id,
                'gateway'  => $gateway->getName(),
            ]);

            return [
                'success' => false,
                'message' => 'Payment initiation failed. Please try again.',
                'error'   => $e->getMessage(),
            ];
        }
    }

    public function processPaymentResponse(array $data, ?string $gatewayName = null): array
    {
        $gateway = $this->getGateway($gatewayName);

        if (!$gateway) {
            Log::error('Invalid payment gateway', ['gateway' => $gatewayName]);
            return [
                'success' => false,
                'message' => 'Invalid payment gateway.',
            ];
        }

        try {
            $result = $gateway->processResponse($data);

            Log::info('Payment processing result', [
                'success' => $result['success'],
                'gateway' => $gateway->getName(),
                'order_number' => $result['order_number'] ?? 'unknown',
                'status' => $result['status'] ?? 'unknown',
            ]);

            $orderNumber = $result['order_number'] ?? null;
            
            if ($orderNumber) {
                $order = Order::where('order_number', $orderNumber)->first();
                if ($order) {
                    if ($result['success']) {
                        $order->update([
                            'payment_status' => 'paid',
                            'transaction_id' => $result['transaction_id'] ?? $order->transaction_id,
                        ]);

                        Log::info('Order updated to PAID', [
                            'order_number' => $order->order_number,
                            'gateway' => $gateway->getName(),
                        ]);

                        // ─── SEND CUSTOMER CONFIRMATION ───
                        $this->sendOrderConfirmation($order);
                        
                        // ─── SEND ADMIN NOTIFICATION ───
                        $this->notificationService->notifyNewOrder($order);
                    } else {
                        $status = $result['status'] ?? 'unknown';
                        if (strtoupper($status) === 'PENDING') {
                            Log::info('Payment pending, waiting for confirmation', [
                                'order_number' => $order->order_number,
                                'status' => $status,
                            ]);
                        } else {
                            $order->update([
                                'payment_status' => 'failed',
                            ]);
                            
                            Log::warning('Order updated to FAILED', [
                                'order_number' => $order->order_number,
                                'status' => $status,
                            ]);
                        }
                    }
                } else {
                    Log::warning('Order not found', ['order_number' => $orderNumber]);
                }
            } else {
                Log::warning('No order number in payment response', [
                    'data_keys' => array_keys($data),
                ]);
            }

            return $result;
        } catch (Throwable $e) {
            Log::error('Payment processing failed', [
                'error' => $e->getMessage(),
                'gateway' => $gateway->getName(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => 'Payment processing failed.',
                'error' => $e->getMessage(),
            ];
        }
    }

    /* ─── VERIFY PAYMENT ─── */
    public function verifyPayment(string $transactionId, ?string $gatewayName = null): array
    {
        $gateway = $this->getGateway($gatewayName);

        if (!$gateway) {
            return [
                'success' => false,
                'message' => 'Invalid payment gateway.',
            ];
        }

        try {
            return $gateway->verify($transactionId);
        } catch (Throwable $e) {
            Log::error('Payment verification failed', [
                'error' => $e->getMessage(),
                'transaction_id' => $transactionId,
                'gateway' => $gateway->getName(),
            ]);

            return [
                'success' => false,
                'message' => 'Payment verification failed.',
                'error' => $e->getMessage(),
            ];
        }
    }

    /* ─── SEND ORDER CONFIRMATION EMAIL ─── */
    protected function sendOrderConfirmation(Order $order): void
    {
        try {
            Mail::to($order->buyer_email)->send(new OrderConfirmation($order));
            
            Log::info('Order confirmation email sent', [
                'order_number' => $order->order_number,
                'email' => $order->buyer_email,
            ]);
        } catch (Throwable $e) {
            Log::error('Failed to send order confirmation email', [
                'order_number' => $order->order_number,
                'error' => $e->getMessage(),
            ]);
        }
    }
}