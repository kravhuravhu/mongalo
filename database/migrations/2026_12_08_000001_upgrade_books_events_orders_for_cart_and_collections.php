<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        // ─── 1. BOOKS: ALLOW CUSTOM CATEGORIES & AUTO-DETECTED FILE TYPES ───
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `books` MODIFY `category` VARCHAR(60) NULL DEFAULT NULL");
            DB::statement("ALTER TABLE `books` MODIFY `file_type` VARCHAR(20) NULL DEFAULT NULL");
            DB::statement("ALTER TABLE `events` MODIFY `category` VARCHAR(60) NOT NULL DEFAULT 'other'");
        } else {
            Schema::table('books', function (Blueprint $table) {
                $table->string('category', 60)->nullable()->change();
                $table->string('file_type', 20)->nullable()->change();
            });
            Schema::table('events', function (Blueprint $table) {
                $table->string('category', 60)->default('other')->change();
            });
        }

        // ─── 2. COLLECTION BATCHES FOR FREE RESOURCE HARD COPIES ───
        if (!Schema::hasTable('collection_batches')) {
            Schema::create('collection_batches', function (Blueprint $table) {
                $table->id();
                $table->string('batch_code', 50)->unique();
                $table->string('location', 255);
                $table->date('collection_date')->nullable();
                $table->string('collection_time', 120);
                $table->text('instructions')->nullable();
                $table->unsignedInteger('recipients_count')->default(0);
                $table->timestamp('sent_at')->nullable();
                $table->unsignedBigInteger('sent_by_admin_id')->nullable();
                $table->timestamps();

                $table->index('sent_at');
            });
        }

        // ─── 3. ORDERS: SUPPORT CART, FREE REQUESTS & BATCH COLLECTION ───
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `orders` MODIFY `book_id` BIGINT UNSIGNED NULL");
            DB::statement("ALTER TABLE `orders` MODIFY `payment_status` ENUM('pending','paid','failed','refunded','free') DEFAULT 'pending'");
            DB::statement("ALTER TABLE `orders` MODIFY `fulfillment_status` ENUM('none','awaiting_address','awaiting_shipment','shipped','delivered','awaiting_collection','ready_for_collection','collected') NOT NULL DEFAULT 'none'");
        }

        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'order_type')) {
                $table->string('order_type', 30)->default('paid')->after('order_number');
                $table->index('order_type');
            }
            if (!Schema::hasColumn('orders', 'collection_location')) {
                $table->string('collection_location', 255)->nullable()->after('delivery_notes');
            }
            if (!Schema::hasColumn('orders', 'collection_batch_id')) {
                $table->unsignedBigInteger('collection_batch_id')->nullable()->after('collection_location');
                $table->index('collection_batch_id');
                $table->foreign('collection_batch_id')
                    ->references('id')
                    ->on('collection_batches')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('orders', 'batch_notified_at')) {
                $table->timestamp('batch_notified_at')->nullable()->after('delivered_at');
                $table->index('batch_notified_at');
            }
        });

        // ─── 4. ORDER ITEMS (MULTI-BOOK CART SUPPORT) ───
        if (!Schema::hasTable('order_items')) {
            Schema::create('order_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id');
                $table->unsignedBigInteger('book_id');
                $table->string('title', 255);
                $table->enum('edition', ['digital', 'hardcopy'])->default('digital');
                $table->unsignedInteger('quantity')->default(1);
                $table->decimal('unit_price', 10, 2)->default(0.00);
                $table->boolean('is_free')->default(false);
                $table->string('download_token', 100)->nullable()->unique();
                $table->unsignedInteger('download_count')->default(0);
                $table->timestamps();

                $table->index(['order_id', 'edition']);
                $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
                $table->foreign('book_id')->references('id')->on('books')->cascadeOnDelete();
            });

            // Backfill existing single-book orders into order_items
            $existingOrders = DB::table('orders')->whereNotNull('book_id')->get();
            foreach ($existingOrders as $order) {
                $book = DB::table('books')->where('id', $order->book_id)->first();
                $unitPrice = $order->delivery_type === 'hardcopy'
                    ? (float) ($order->hardcopy_price ?? ($order->amount - $order->shipping_fee))
                    : (float) $order->amount;

                DB::table('order_items')->insert([
                    'order_id'       => $order->id,
                    'book_id'        => $order->book_id,
                    'title'          => $book->title ?? 'Book',
                    'edition'        => $order->delivery_type === 'hardcopy' ? 'hardcopy' : 'digital',
                    'quantity'       => 1,
                    'unit_price'     => max(0, $unitPrice),
                    'is_free'        => $unitPrice <= 0,
                    'download_token' => $order->download_token . '-' . $order->id,
                    'download_count' => (int) ($order->download_count ?? 0),
                    'created_at'     => $order->created_at ?? now(),
                    'updated_at'     => $order->updated_at ?? now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');

        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'collection_batch_id')) {
                $table->dropForeign(['collection_batch_id']);
                $table->dropColumn('collection_batch_id');
            }
            if (Schema::hasColumn('orders', 'batch_notified_at')) {
                $table->dropColumn('batch_notified_at');
            }
            if (Schema::hasColumn('orders', 'collection_location')) {
                $table->dropColumn('collection_location');
            }
            if (Schema::hasColumn('orders', 'order_type')) {
                $table->dropColumn('order_type');
            }
        });

        Schema::dropIfExists('collection_batches');
    }
};
