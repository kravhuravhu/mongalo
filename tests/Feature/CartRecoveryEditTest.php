<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CartRecoveryEditTest extends TestCase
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
            $table->string('order_number')->unique();
            $table->string('buyer_name');
            $table->string('buyer_email');
            $table->string('buyer_phone')->nullable();
            $table->string('payment_status');
            $table->string('payment_method');
            $table->timestamps();
        });
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('book_id');
            $table->string('title');
            $table->string('edition');
            $table->unsignedInteger('quantity')->default(1);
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

    private function seedOrder(string $status = 'pending'): void
    {
        DB::table('books')->insert([
            'id' => 1, 'title' => 'Book One', 'slug' => 'book-one',
            'book_file' => 'one.pdf', 'price' => 80.00,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('books')->insert([
            'id' => 2, 'title' => 'Book Two', 'slug' => 'book-two',
            'book_file' => 'two.pdf', 'price' => 60.00,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('orders')->insert([
            'id' => 5, 'order_number' => 'ORD-EDIT-123',
            'buyer_name' => 'Test Buyer', 'buyer_email' => 'buyer@example.test',
            'buyer_phone' => '+27820000000', 'payment_status' => $status,
            'payment_method' => 'payfast', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('order_items')->insert([
            ['order_id' => 5, 'book_id' => 1, 'title' => 'Book One',
             'edition' => 'digital', 'quantity' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function test_restore_requires_same_browser_session(): void
    {
        $this->seedOrder();
        $this->post(route('cart.restore', ['order' => 'ORD-EDIT-123']))->assertForbidden();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_pending_order_restores_cart_and_buyer_fields_without_changing_order(): void
    {
        $this->seedOrder();
        $this->withSession(['payment_recovery_order_number' => 'ORD-EDIT-123'])
            ->post(route('cart.restore', ['order' => 'ORD-EDIT-123']))
            ->assertRedirect(route('books.index', ['cart' => 'open']))
            ->assertSessionHas('book_cart', fn ($cart) => isset($cart['1:digital']) && $cart['1:digital']['quantity'] === 1)
            ->assertSessionHas('book_cart_prefill', fn ($values) => $values['email'] === 'buyer@example.test');

        $this->assertDatabaseHas('orders', ['id' => 5, 'payment_status' => 'pending']);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_restoring_merges_with_books_already_added_and_does_not_duplicate_quantities(): void
    {
        $this->seedOrder();
        $this->withSession([
            'payment_recovery_order_number' => 'ORD-EDIT-123',
            'book_cart' => [
                '2:digital' => ['key' => '2:digital', 'book_id' => 2, 'edition' => 'digital', 'quantity' => 1],
                '1:digital' => ['key' => '1:digital', 'book_id' => 1, 'edition' => 'digital', 'quantity' => 1],
            ],
        ])->post(route('cart.restore', ['order' => 'ORD-EDIT-123']))
            ->assertSessionHas('book_cart', fn ($cart) => count($cart) === 2
                && $cart['1:digital']['quantity'] === 1 && $cart['2:digital']['quantity'] === 1);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_paid_order_cannot_be_restored_into_new_checkout(): void
    {
        $this->seedOrder('paid');
        $this->withSession(['payment_recovery_order_number' => 'ORD-EDIT-123'])
            ->post(route('cart.restore', ['order' => 'ORD-EDIT-123']))
            ->assertRedirect(route('payment.success', ['order' => 'ORD-EDIT-123']))
            ->assertSessionMissing('book_cart');
    }

    public function test_new_session_can_rebuild_items_without_reading_previous_order(): void
    {
        $this->seedOrder();
        // The browser draft invokes the normal /cart/add route, not /cart/restore/{order}.
        $response = $this->withSession(['book_cart' => []])->postJson(route('cart.add'), [
            'book_id' => 1, 'edition' => 'digital', 'quantity' => 1,
        ])->assertOk()->assertJsonPath('cart.item_count', 1)
            ->assertDontSee('buyer@example.test');

        $response->assertSessionHas('book_cart', fn ($cart) => isset($cart['1:digital'])
            && $cart['1:digital']['quantity'] === 1);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('orders', ['id' => 5, 'payment_status' => 'pending']);
    }

    public function test_browser_draft_cannot_add_missing_or_unavailable_books(): void
    {
        $this->seedOrder();
        $this->postJson(route('cart.add'), [
            'book_id' => 99999, 'edition' => 'digital', 'quantity' => 1,
        ])->assertUnprocessable();
        $response = $this->postJson(route('cart.add'), [
            'book_id' => 1, 'edition' => 'hardcopy', 'quantity' => 1,
        ])->assertUnprocessable();
        $response->assertSessionMissing('book_cart');
        $this->assertDatabaseCount('orders', 1);
    }
}
