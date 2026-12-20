<?php

namespace Tests\Unit;

use App\Models\OrderItem;
use PHPUnit\Framework\TestCase;

class OrderItemSecurityTest extends TestCase
{
    public function test_only_digital_items_are_downloadable_editions(): void
    {
        $digital = new OrderItem(['edition' => 'digital']);
        $hardcopy = new OrderItem(['edition' => 'hardcopy']);

        $this->assertTrue($digital->isDigital());
        $this->assertFalse($digital->isHardcopy());
        $this->assertFalse($hardcopy->isDigital());
        $this->assertTrue($hardcopy->isHardcopy());
    }
}
