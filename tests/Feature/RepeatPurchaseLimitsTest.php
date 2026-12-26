<?php

namespace Tests\Feature;

use App\Contracts\PaymentGatewayInterface;
use App\Mail\DigitalAccessReminder;
use App\Models\Book;
use App\Models\Setting;
use App\Services\PaymentService;
use App\Services\RepeatPurchasePolicy;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Mockery;
use RyanChandler\LaravelCloudflareTurnstile\Facades\Turnstile;
use Tests\TestCase;

class RepeatPurchaseLimitsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Turnstile::fake();
        Mail::fake();
        config()->set('purchases.max_completed_orders', 15);
        config()->set('purchases.rolling_months', 5);
        config()->set('purchases.max_units_per_order', 30);
        config()->set('purchases.digital_resend_per_hour', 3);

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
            $table->string('file_type')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('is_free')->default(false);
            $table->boolean('offers_hardcopy')->default(false);
            $table->decimal('hardcopy_price', 10, 2)->nullable();
            $table->string('cover_color')->nullable();
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('order_type')->default('paid');
            $table->unsignedBigInteger('book_id')->nullable();
            $table->string('buyer_name');
            $table->string('buyer_email');
            $table->string('buyer_phone')->nullable();
            $table->decimal('amount', 10, 2)->default(0);
            $table->decimal('shipping_fee', 10, 2)->default(0);
            $table->decimal('hardcopy_price', 10, 2)->nullable();
            $table->string('payment_status')->default('pending');
            $table->string('payment_method')->default('payfast');
            $table->string('delivery_type')->default('digital');
            $table->string('fulfillment_status')->default('none');
            $table->string('delivery_region')->nullable();
            $table->string('delivery_name')->nullable();
            $table->string('delivery_email')->nullable();
            $table->string('delivery_phone')->nullable();
            $table->string('delivery_address_1')->nullable();
            $table->string('delivery_address_2')->nullable();
            $table->string('delivery_suburb')->nullable();
            $table->string('delivery_city')->nullable();
            $table->string('delivery_province')->nullable();
            $table->string('delivery_postal_code')->nullable();
            $table->string('delivery_country')->nullable();
            $table->string('delivery_notes')->nullable();
            $table->string('collection_location')->nullable();
            $table->string('transaction_id')->nullable();
            $table->string('download_token')->nullable();
            $table->integer('download_count')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('book_id');
            $table->string('title');
            $table->string('edition');
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 10, 2)->default(0);
            $table->boolean('is_free')->default(false);
            $table->string('download_token')->nullable();
            $table->timestamps();
        });
        Setting::flushCache();
    }

    protected function tearDown(): void
    {
        Setting::flushCache();
        foreach (['order_items', 'orders', 'books', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
        parent::tearDown();
    }

    private function book(int $id = 1, bool $hasHardcopy = true): Book
    {
        DB::table('books')->insert([
            'id' => $id, 'title' => 'Test Book '.$id, 'slug' => 'test-book-'.$id,
            'book_file' => 'test.pdf', 'file_type' => 'pdf',
            'price' => 60, 'is_free' => false,
            'offers_hardcopy' => $hasHardcopy, 'hardcopy_price' => 35,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return Book::findOrFail($id);
    }

    private function oldPaidBook(Book $book, string $email = 'buyer@example.test', int $days = 3,
        string $status = 'paid'): void
    {
        $id = DB::table('orders')->insertGetId([
            'order_number' => 'ORD-PAID-'.($book->id).'-'.strtoupper($status),
            'book_id' => $book->id, 'buyer_name' => 'Original Buyer',
            'buyer_email' => $email, 'amount' => 60,
            'payment_status' => $status, 'payment_method' => 'payfast',
            'delivery_type' => 'digital', 'download_token' => 'legacy-token',
            'expires_at' => now()->addDays($days),
            'created_at' => now()->subDays(1), 'updated_at' => now()->subDays(1),
        ]);
        DB::table('order_items')->insert([
            'order_id' => $id, 'book_id' => $book->id, 'title' => $book->title,
            'edition' => 'digital', 'quantity' => 1, 'unit_price' => 60,
            'download_token' => 'private-existing-token',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function fields(Book $book, string $edition = 'digital', int $quantity = 1): array
    {
        return [
            'book_id' => $book->id, 'name' => 'Test Buyer',
            'email' => 'buyer@example.test', 'phone' => '+27820000000',
            'delivery_type' => $edition, 'quantity' => $quantity,
            'gateway' => 'payfast', 'delivery_region' => 'za',
            'delivery_address_1' => '123 Example Road', 'delivery_city' => 'Pretoria',
            'delivery_province' => 'Gauteng', 'delivery_postal_code' => '0001',
            'delivery_country' => 'South Africa',
            'cf-turnstile-response' => Turnstile::dummy(),
        ];
    }

    public function test_valid_digital_order_resends_to_original_email_without_new_payment(): void
    {
        $book = $this->book();
        $this->oldPaidBook($book);
        $response = $this->postJson(route('payment.initiate'), $this->fields($book))
            ->assertOk()->assertJsonPath('success', true)
            ->assertJsonPath('access_resent', true)
            ->assertDontSee('private-existing-token')
            ->assertDontSee('ORD-PAID-');
        $this->assertArrayNotHasKey('redirect_url', $response->json());
        $this->assertDatabaseCount('orders', 1);
        Mail::assertSent(DigitalAccessReminder::class, function ($mail) {
            return $mail->hasTo('buyer@example.test')
                && str_contains($mail->downloadUrl, 'private-existing-token');
        });
    }

    public function test_expired_or_refunded_digital_order_is_not_reused(): void
    {
        $book = $this->book();
        $policy = app(RepeatPurchasePolicy::class);
        $this->oldPaidBook($book, 'buyer@example.test', -1);
        $this->assertNull($policy->activeDigitalAccess('buyer@example.test', $book));
        DB::table('orders')->update(['expires_at' => now()->addDays(1), 'payment_status' => 'refunded']);
        $this->assertNull($policy->activeDigitalAccess('buyer@example.test', $book));
        Mail::assertNothingSent();
    }

    public function test_different_email_cannot_retrieve_another_buyers_digital_link(): void
    {
        $book = $this->book();
        $this->oldPaidBook($book);
        $this->assertNull(app(RepeatPurchasePolicy::class)->activeDigitalAccess('other@example.test', $book));
        Mail::assertNothingSent();
    }

    public function test_paid_hardcopy_can_be_purchased_again_up_to_thirty_copies(): void
    {
        $book = $this->book();
        $this->oldPaidBook($book);
        $gateway = Mockery::mock(PaymentGatewayInterface::class);
        $gateway->shouldReceive('isAvailable')->andReturn(true);
        $gateway->shouldReceive('getName')->andReturn('payfast');
        $gateway->shouldReceive('initiate')->once()->andReturn([
            'success' => true, 'redirect_url' => 'https://sandbox.payfast.co.za/eng/process',
        ]);
        $service = Mockery::mock(PaymentService::class)->makePartial();
        $service->shouldReceive('resolveCustomerGateway')->andReturn('payfast');
        $service->shouldReceive('getGateway')->andReturn($gateway);
        $this->app->instance(PaymentService::class, $service);

        $this->postJson(route('payment.initiate'), $this->fields($book, 'hardcopy', 30))
            ->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseCount('orders', 2);
        $latest = DB::table('orders')->orderByDesc('id')->first();
        $expected = 30 * 35 + (float) shipping_regions()['za']['fee'];
        $this->assertEqualsWithDelta($expected, (float) $latest->amount, 0.01);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $latest->id, 'quantity' => 30, 'edition' => 'hardcopy',
            'unit_price' => 35.00,
        ]);
        Mail::assertNothingSent();
    }

    public function test_fifteen_completed_orders_in_five_months_blocks_another_paid_order(): void
    {
        $book = $this->book();
        foreach (range(1, 15) as $i) {
            DB::table('orders')->insert([
                'order_number' => 'ORD-LIMIT-'.$i,
                'book_id' => $book->id, 'buyer_name' => 'Tester',
                'buyer_email' => $i % 2 ? 'BUYER@EXAMPLE.TEST' : 'buyer@example.test',
                'payment_status' => 'paid', 'payment_method' => 'yoco',
                'created_at' => now()->subMonths(2), 'updated_at' => now(),
            ]);
        }
        $this->assertTrue(app(RepeatPurchasePolicy::class)->hasReachedPaidOrderLimit('buyer@example.test'));
        $this->postJson(route('payment.initiate'), $this->fields($book, 'hardcopy'))
            ->assertUnprocessable()->assertJsonPath('success', false);
        $this->assertDatabaseCount('orders', 15);
        Mail::assertNothingSent();
    }

    public function test_failed_and_old_orders_do_not_consume_five_month_allowance(): void
    {
        $this->book();
        foreach (range(1, 16) as $i) {
            DB::table('orders')->insert([
                'order_number' => 'ORD-OLD-'.$i, 'buyer_name' => 'Tester',
                'buyer_email' => 'buyer@example.test',
                'payment_status' => $i % 2 ? 'failed' : 'paid',
                'created_at' => $i % 2 ? now() : now()->subMonths(6),
                'updated_at' => now(),
            ]);
        }
        $this->assertSame(0, app(RepeatPurchasePolicy::class)->completedPurchases('buyer@example.test'));
    }

    public function test_cart_enforces_thirty_units_across_different_books(): void
    {
        $one = $this->book(1);
        $two = $this->book(2);
        $this->postJson(route('cart.add'), [
            'book_id' => $one->id, 'edition' => 'hardcopy', 'quantity' => 20,
        ])->assertOk();
        $this->postJson(route('cart.add'), [
            'book_id' => $two->id, 'edition' => 'hardcopy', 'quantity' => 10,
        ])->assertOk()->assertJsonPath('cart.item_count', 30);
        $this->postJson(route('cart.update'), [
            'key' => $two->id.':hardcopy', 'quantity' => 11,
        ])->assertUnprocessable();
        $this->postJson(route('cart.add'), [
            'book_id' => $one->id, 'edition' => 'hardcopy', 'quantity' => 1,
        ])->assertUnprocessable();
        $this->getJson(route('cart.index'))->assertJsonPath('cart.item_count', 30);
    }

    public function test_mixed_cart_removes_only_existing_digital_before_any_payment(): void
    {
        $one = $this->book(1);
        $two = $this->book(2);
        $this->oldPaidBook($one);
        $cart = [
            '1:digital' => ['key' => '1:digital', 'book_id' => 1, 'edition' => 'digital', 'quantity' => 1],
            '2:hardcopy' => ['key' => '2:hardcopy', 'book_id' => 2, 'edition' => 'hardcopy', 'quantity' => 3],
        ];
        $this->withSession(['book_cart' => $cart])->postJson(route('cart.checkout'), [
            'name' => 'Buyer', 'email' => 'buyer@example.test',
            'phone' => '+27820000000', 'cf-turnstile-response' => Turnstile::dummy(),
        ])->assertOk()->assertJsonPath('access_resent', true)
            ->assertJsonPath('cart.item_count', 3)
            ->assertJsonPath('removed_keys.0', '1:digital')
            ->assertSessionHas('book_cart', fn ($stored) => !isset($stored['1:digital'])
                && $stored['2:hardcopy']['quantity'] === 3);
        $this->assertDatabaseCount('orders', 1);
        Mail::assertSent(DigitalAccessReminder::class, 1);
    }

    public function test_valid_digital_in_cart_never_creates_a_second_paid_order(): void
    {
        $book = $this->book();
        $this->oldPaidBook($book);
        $this->withSession(['book_cart' => [
            '1:digital' => ['key' => '1:digital', 'book_id' => 1, 'edition' => 'digital', 'quantity' => 1],
        ]])->postJson(route('cart.checkout'), [
            'name' => 'Buyer', 'email' => 'buyer@example.test',
            'phone' => '+27820000000', 'cf-turnstile-response' => Turnstile::dummy(),
        ])->assertOk()->assertJsonPath('access_resent', true)
            ->assertJsonPath('cart.item_count', 0);
        $this->assertDatabaseCount('orders', 1);
        Mail::assertSent(DigitalAccessReminder::class, 1);
    }
}
