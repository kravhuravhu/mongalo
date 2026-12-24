<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminEmailBrandingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key');
            $table->text('value')->nullable();
            $table->string('type')->default('string');
            $table->string('group')->default('general');
            $table->timestamps();
        });
        Setting::flushCache();
    }

    protected function tearDown(): void
    {
        Setting::flushCache();
        Schema::dropIfExists('settings');
        parent::tearDown();
    }

    public function test_email_code_uses_shared_branding_without_losing_its_expiration_message(): void
    {
        $html = view('emails.admin.mfa-otp', [
            'adminName' => 'Tester', 'code' => '123456',
        ])->render();

        $this->assertStringContainsString('123456', $html);
        $this->assertStringContainsString('five minutes', $html);
        $this->assertStringContainsString('background-color: #f7f5f2', $html);
        $this->assertStringContainsString('Account Security', $html);
        $this->assertStringContainsString('email.css', $html);
    }

    public function test_enabled_notice_uses_branding_and_shows_recovery_codes(): void
    {
        $html = view('emails.admin.mfa-enabled', [
            'adminName' => 'Tester',
            'method' => 'authenticator',
            'recoveryCodes' => ['ABC-123', 'DEF-456'],
        ])->render();

        $this->assertStringContainsString('Two-factor authentication enabled', $html);
        $this->assertStringContainsString('ABC-123', $html);
        $this->assertStringContainsString('DEF-456', $html);
        $this->assertStringContainsString('Account Security', $html);
    }
}
