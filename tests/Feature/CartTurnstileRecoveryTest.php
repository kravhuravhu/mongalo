<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CartTurnstileRecoveryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type')->default('string');
            $table->string('group')->default('general');
            $table->timestamps();
        });
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->nullable();
            $table->string('book_file')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('is_free')->default(false);
            $table->boolean('offers_hardcopy')->default(false);
            $table->decimal('hardcopy_price', 10, 2)->nullable();
            $table->string('cover_color')->nullable();
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->nullable();
            $table->timestamps();
        });
        Setting::flushCache();
    }

    protected function tearDown(): void
    {
        Setting::flushCache();
        foreach (['orders', 'books', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
        parent::tearDown();
    }

    public function test_free_cart_checkout_requires_verification_without_creating_an_order(): void
    {
        DB::table('books')->insert([
            'id' => 7, 'title' => 'Free Printed Book', 'slug' => 'free-printed-book',
            'is_free' => true, 'offers_hardcopy' => true, 'price' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $cart = [
            '7:hardcopy' => [
                'key' => '7:hardcopy', 'book_id' => 7,
                'edition' => 'hardcopy', 'quantity' => 1,
            ],
        ];

        $this->withSession(['book_cart' => $cart])
            ->postJson(route('cart.checkout'), [
                'name' => 'Tester', 'email' => 'tester@example.test',
                'phone' => '+27820000000', 'collection_location' => 'Johannesburg',
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('field', 'cf-turnstile-response')
            ->assertJsonPath('message', 'Security verification expired or was rejected. Refresh verification and try again.')
            ->assertSessionHas('book_cart', fn ($stored) => $stored === $cart);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_single_book_checkout_also_rejects_missing_verification(): void
    {
        DB::table('books')->insert([
            'id' => 8, 'title' => 'Paid Book', 'slug' => 'paid-book',
            'is_free' => false, 'price' => 55, 'book_file' => 'paid.pdf',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->postJson(route('payment.initiate'), [
            'book_id' => 8, 'name' => 'Tester', 'email' => 'tester@example.test',
        ])
            ->assertStatus(422)
            ->assertJsonPath('field', 'cf-turnstile-response');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_both_checkout_forms_offer_scoped_verification_recovery(): void
    {
        $blade = file_get_contents(resource_path('views/public/library/v160/index.blade.php'));
        $javascript = file_get_contents(public_path('js/v160/library.js'));
        $this->assertNotFalse($blade);
        $this->assertNotFalse($javascript);
        $this->assertSame(2, substr_count($blade, 'data-turnstile-refresh'));
        $this->assertStringContainsString("new FormData(form).get('cf-turnstile-response')", $javascript);
        $this->assertStringContainsString('paymentInFlight', $javascript);
        $this->assertStringContainsString('cartCheckoutInFlight', $javascript);
        $this->assertStringContainsString('refreshVerification(cartForm)', $javascript);
        $this->assertStringContainsString('refreshVerification(paymentForm)', $javascript);
    }
}
