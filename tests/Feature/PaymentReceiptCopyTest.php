<?php

namespace Tests\Feature;

use Tests\TestCase;

class PaymentReceiptCopyTest extends TestCase
{
    public function test_refund_and_failed_payments_have_distinct_messages(): void
    {
        $source = file_get_contents(resource_path('views/public/payment/v160/success.blade.php'));
        $this->assertNotFalse($source);
        $this->assertStringContainsString('Refund Recorded', $source);
        $this->assertStringContainsString('Payment Not Completed', $source);
        $this->assertStringContainsString('recorded as refunded in our system', $source);
        $this->assertStringContainsString('does not itself confirm', $source);
        $this->assertStringContainsString('Shipping / Delivery', $source);
    }

    public function test_hardcopy_only_receipt_does_not_offer_legacy_download(): void
    {
        $source = file_get_contents(resource_path('views/public/payment/v160/success.blade.php'));
        $this->assertNotFalse($source);
        $this->assertStringContainsString('$items->isEmpty() && $order->isDigital()', $source);
        $this->assertStringContainsString('Physical delivery:', $source);
        $this->assertStringContainsString("config('app.project_name'", $source);
    }
}
