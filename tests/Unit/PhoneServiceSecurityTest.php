<?php

namespace Tests\Unit;

use App\Services\PhoneService;
use PHPUnit\Framework\TestCase;

class PhoneServiceSecurityTest extends TestCase
{
    private PhoneService $phones;

    protected function setUp(): void
    {
        parent::setUp();
        $this->phones = new PhoneService();
    }

    public function test_rejects_non_phone_text(): void
    {
        $result = $this->phones->validatePhone('qwertyabc');
        $this->assertFalse($result['valid']);
        $this->assertNull($result['formatted']);
    }

    public function test_rejects_zero_and_invalid_prefix_numbers(): void
    {
        $this->assertFalse($this->phones->validatePhone('0000000000')['valid']);
        $this->assertFalse($this->phones->validatePhone('0000000001')['valid']);
    }

    public function test_accepts_and_normalizes_valid_sa_mobile_number(): void
    {
        $result = $this->phones->validatePhone('071 461 1401');
        $this->assertTrue($result['valid']);
        $this->assertSame('+27714611401', $result['formatted']);
    }
}
