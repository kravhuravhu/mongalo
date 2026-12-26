<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HardcopyDownloadIsolationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // The global SettingsServiceProvider view composer also runs when
        // Laravel renders 403/404 responses in these HTTP tests.
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type')->default('string');
            $table->string('group')->default('general');
            $table->timestamps();
        });
        Setting::flushCache();
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug');
            $table->string('book_file')->nullable();
            $table->string('file_type')->nullable();
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->unsignedBigInteger('book_id');
            $table->string('buyer_name');
            $table->string('buyer_email');
            $table->string('payment_method');
            $table->string('payment_status');
            $table->string('delivery_type');
            $table->string('download_token')->unique();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('download_count')->default(0);
            $table->timestamps();
        });
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('book_id');
            $table->string('edition');
            $table->string('download_token')->nullable();
            $table->timestamps();
        });
        DB::table('books')->insert([
            'id' => 1, 'title' => 'Digital and Print Book', 'slug' => 'book',
            'book_file' => 'not-actually-stored.pdf', 'file_type' => 'pdf',
        ]);
    }

    protected function tearDown(): void
    {
        Setting::flushCache();
        foreach (['order_items', 'orders', 'books', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
        parent::tearDown();
    }

    private function order(int $id, string $delivery): void
    {
        DB::table('orders')->insert([
            'id' => $id, 'order_number' => 'ORDER-' . $id,
            'book_id' => 1, 'buyer_name' => 'QA Buyer',
            'buyer_email' => 'buyer@example.test', 'payment_method' => 'yoco',
            'payment_status' => 'paid', 'delivery_type' => $delivery,
            'download_token' => 'legacy-' . $id, 'expires_at' => now()->addHour(),
        ]);
    }

    public function test_paid_hardcopy_never_unlocks_order_level_digital_link(): void
    {
        $this->order(1, 'hardcopy');
        $this->get(route('payment.download', ['token' => 'legacy-1']))->assertForbidden();
    }

    public function test_modern_digital_order_cannot_bypass_item_token_with_order_token(): void
    {
        $this->order(2, 'digital');
        DB::table('order_items')->insert([
            'order_id' => 2, 'book_id' => 1, 'edition' => 'digital',
            'download_token' => 'item-token-2',
        ]);
        $this->get(route('payment.download', ['token' => 'legacy-2']))->assertForbidden();
    }

    public function test_legacy_digital_order_reaches_file_lookup_not_entitlement_denial(): void
    {
        $this->order(3, 'digital');
        $this->get(route('payment.download', ['token' => 'legacy-3']))->assertNotFound();
    }
}
