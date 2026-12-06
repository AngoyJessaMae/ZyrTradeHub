<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('vendor_payment_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendor_profiles')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('type', 32);
            $table->string('provider', 80);
            $table->string('account_name')->nullable();
            $table->string('account_last4', 4)->nullable();
            $table->string('token_reference')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['vendor_id', 'is_active']);
        });

        Schema::create('vendor_fulfillment_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->unique()->constrained('vendor_profiles')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('carrier_name')->nullable();
            $table->decimal('flat_shipping_fee', 14, 2)->default(0);
            $table->unsignedSmallInteger('processing_days')->default(3);
            $table->unsignedSmallInteger('estimated_delivery_days')->default(7);
            $table->json('supported_regions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        DB::statement('ALTER TABLE vendor_fulfillment_settings ADD CONSTRAINT fulfillment_fee_nonnegative CHECK (flat_shipping_fee >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_fulfillment_settings');
        Schema::dropIfExists('vendor_payment_methods');
    }
};
