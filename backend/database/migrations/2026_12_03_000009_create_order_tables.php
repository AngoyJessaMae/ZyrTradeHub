<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained('customer_profiles')->nullOnDelete();
            $table->string('order_number')->unique();
            $table->string('currency', 3)->default('PHP');
            $table->string('status', 32)->default('pending')->index();
            $table->string('payment_status', 32)->default('pending')->index();
            $table->string('fulfillment_status', 32)->default('unfulfilled')->index();
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('shipping_total', 14, 2)->default(0);
            $table->decimal('tax_total', 14, 2)->default(0);
            $table->decimal('discount_total', 14, 2)->default(0);
            $table->decimal('grand_total', 14, 2)->default(0);
            $table->timestamp('placed_at')->nullable()->index();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('customer_note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_totals_nonnegative CHECK (subtotal >= 0 AND shipping_total >= 0 AND tax_total >= 0 AND discount_total >= 0 AND grand_total >= 0)');

        Schema::create('vendor_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained('vendor_profiles')->restrictOnDelete();
            $table->string('vendor_order_number')->unique();
            $table->string('status', 32)->default('pending')->index();
            $table->string('payment_status', 32)->default('pending')->index();
            $table->string('fulfillment_status', 32)->default('unfulfilled')->index();
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('shipping_total', 14, 2)->default(0);
            $table->decimal('tax_total', 14, 2)->default(0);
            $table->decimal('grand_total', 14, 2)->default(0);
            $table->json('fulfillment_snapshot')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'vendor_id']);
        });
        DB::statement('ALTER TABLE vendor_orders ADD CONSTRAINT vendor_orders_totals_nonnegative CHECK (subtotal >= 0 AND shipping_total >= 0 AND tax_total >= 0 AND grand_total >= 0)');

        Schema::create('order_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('type', 24);
            $table->string('recipient_name');
            $table->string('phone', 32)->nullable();
            $table->string('line1');
            $table->string('line2')->nullable();
            $table->string('city');
            $table->string('province');
            $table->string('postal_code', 16);
            $table->string('country_code', 2)->default('PH');
            $table->timestamps();
            $table->unique(['order_id', 'type']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_order_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name_snapshot');
            $table->string('sku_snapshot', 80);
            $table->decimal('unit_price', 14, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 14, 2);
            $table->string('fulfillment_status', 32)->default('unfulfilled')->index();
            $table->json('product_snapshot')->nullable();
            $table->timestamps();
            $table->index(['vendor_order_id', 'product_id']);
        });
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_values_valid CHECK (unit_price >= 0 AND line_total >= 0 AND quantity > 0)');

        Schema::create('checkout_idempotencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained('customer_profiles')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('idempotency_key', 128);
            $table->string('request_hash', 128);
            $table->string('status', 24)->default('started')->index();
            $table->json('response_payload')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
            $table->unique(['customer_id', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkout_idempotencies');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('order_addresses');
        Schema::dropIfExists('vendor_orders');
        Schema::dropIfExists('orders');
    }
};
