<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\PayfastRefundVerifier;
use App\Services\RefundReconciliationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

final class ReconcilePayfastRefund extends Command
{
    protected $signature = 'refunds:reconcile-payfast {order : Existing order number} {--apply : Record verified provider evidence and update a fully refunded order}';
    protected $description = 'Read PayFast refund history (read-only by default); never initiates refunds.';

    public function handle(PayfastRefundVerifier $verifier, RefundReconciliationService $reconciliation): int
    {
        if (!config('refunds.enabled', false)) {
            $this->error('Refund reconciliation is disabled. Install SQL and enable it first.');
            return self::FAILURE;
        }
        $order = Order::query()->where('order_number', $this->argument('order'))->first();
        if (!$order || $order->payment_method !== 'payfast') {
            $this->error('No eligible PayFast order found.');
            return self::FAILURE;
        }
        try {
            $proof = $verifier->inspect($order);
            $this->line('Verified provider refund: '.$proof['amount_cents'].' / '.$proof['order_cents'].' cents.');
            if (!$this->option('apply')) {
                $this->info('Read-only preview. No order or evidence records were changed.');
                return self::SUCCESS;
            }
            if ($proof['amount_cents'] === 0) {
                $this->info('No refund found. The order was not changed.');
                return self::SUCCESS;
            }
            $state = $reconciliation->recordVerified($order, 'payfast', $proof['evidence_id'],
                'api_snapshot', $proof['amount_cents']);
            $this->info('Verified reconciliation recorded. Order state: '.$state.'.');
            Log::info('PayFast refund reconciled from read-only provider API', [
                'order_id' => $order->id, 'state' => $state,
            ]);
            return self::SUCCESS;
        } catch (Throwable $e) {
            Log::warning('PayFast refund verification rejected', [
                'order_id' => $order->id, 'failure_class' => class_basename($e),
            ]);
            $this->error('Refund could not be verified. No state was changed.');
            return self::FAILURE;
        }
    }
}
