<?php

namespace Tests\Unit;

use App\Contracts\PaymentGatewayInterface;
use App\Services\PaymentService;
use Mockery;
use ReflectionProperty;
use Tests\TestCase;

class CustomerGatewayChoiceTest extends TestCase
{
    private function serviceWithGateways(bool $payfast, bool $yoco): PaymentService
    {
        $service = app(PaymentService::class);
        $gateways = [];
        foreach (['payfast' => $payfast, 'yoco' => $yoco] as $code => $enabled) {
            $gateway = Mockery::mock(PaymentGatewayInterface::class);
            $gateway->shouldReceive('isAvailable')->andReturn($enabled);
            $gateways[$code] = $gateway;
        }
        (new ReflectionProperty(PaymentService::class, 'gateways'))->setValue($service, $gateways);
        return $service;
    }

    public function test_both_enabled_gateways_are_visible_and_require_a_choice(): void
    {
        $service = $this->serviceWithGateways(true, true);
        $this->assertSame(['payfast' => 'PayFast', 'yoco' => 'Yoco'], $service->customerCheckoutGateways());
        $this->assertNull($service->resolveCustomerGateway(null));
        $this->assertNull($service->resolveCustomerGateway(''));
        $this->assertSame('payfast', $service->resolveCustomerGateway('payfast'));
        $this->assertSame('yoco', $service->resolveCustomerGateway('yoco'));
    }

    public function test_only_enabled_gateway_is_offered_and_used_as_single_provider_fallback(): void
    {
        $service = $this->serviceWithGateways(false, true);
        $this->assertSame(['yoco' => 'Yoco'], $service->customerCheckoutGateways());
        $this->assertSame('yoco', $service->resolveCustomerGateway(null));
        $this->assertNull($service->resolveCustomerGateway('payfast'));
    }

    public function test_unavailable_or_unknown_gateway_never_gets_selected(): void
    {
        $service = $this->serviceWithGateways(false, false);
        $this->assertSame([], $service->customerCheckoutGateways());
        $this->assertNull($service->resolveCustomerGateway(null));
        $this->assertNull($service->resolveCustomerGateway('yoco'));
        $this->assertNull($service->resolveCustomerGateway('some-other-provider'));
    }
}
