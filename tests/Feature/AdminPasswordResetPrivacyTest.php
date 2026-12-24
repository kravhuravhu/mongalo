<?php

namespace Tests\Feature;

use App\Mail\AdminPasswordReset;
use App\Models\Admin;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminPasswordResetPrivacyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.admin_domain' => 'admin.localhost',
            // Mail::fake intercepts delivery; the configured transport must look real.
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => ['transport' => 'smtp'],
        ]);
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('admin');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('admins');
        parent::tearDown();
    }

    private function admin(string $email, bool $active = true): Admin
    {
        $admin = new Admin();
        $admin->name = 'Test Administrator';
        $admin->email = $email;
        $admin->password = Hash::make('A-local-only-test-password');
        $admin->role = 'admin';
        $admin->is_active = $active;
        $admin->save();
        return $admin;
    }

    private function requestReset(string $email)
    {
        return $this->postJson('http://admin.localhost/forgot-password', ['email' => $email]);
    }

    public function test_known_and_unknown_admins_get_identical_reset_responses(): void
    {
        Mail::fake();
        $this->admin('known@example.com');
        $known = $this->requestReset('known@example.com')->assertOk();
        $unknown = $this->requestReset('unknown@example.com')->assertOk();

        $this->assertSame($known->json(), $unknown->json());
        $this->assertTrue($known->json('success'));
        Mail::assertSent(AdminPasswordReset::class, 1);
        $this->assertSame(0, DB::table('password_reset_tokens')->where('email', 'unknown@example.com')->count());
    }

    public function test_disabled_accounts_receive_no_reset_email(): void
    {
        Mail::fake();
        $this->admin('disabled@example.com', false);
        $known = $this->requestReset('disabled@example.com')->assertOk();
        $unknown = $this->requestReset('nobody@example.com')->assertOk();
        $this->assertSame($known->json(), $unknown->json());
        Mail::assertNothingSent();
    }

    public function test_reset_messages_use_the_existing_branded_email_template(): void
    {
        $mail = new AdminPasswordReset('token', 'admin@example.com', 'Administrator');
        $this->assertSame('emails.admin.password-reset', $mail->content()->view);
        $this->assertTrue(view()->exists('emails.admin.password-reset'));
        $this->assertTrue(view()->exists('emails.layouts.email'));
    }

    public function test_repeated_requests_do_not_send_multiple_reset_emails(): void
    {
        Mail::fake();
        $this->admin('target@example.com');
        $this->requestReset('target@example.com')->assertOk();
        $this->requestReset('target@example.com')->assertOk();
        Mail::assertSent(AdminPasswordReset::class, 1);
    }
}
