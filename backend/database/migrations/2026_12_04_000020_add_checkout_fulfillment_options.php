<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('vendor_fulfillment_settings', function (Blueprint $table) {
            $table->json('fulfillment_methods')->nullable()->after('supported_regions');
            $table->text('pickup_instructions')->nullable()->after('fulfillment_methods');
        });
        DB::table('vendor_fulfillment_settings')->whereNull('fulfillment_methods')->update(['fulfillment_methods' => json_encode(['delivery', 'pickup']), 'pickup_instructions' => 'Pickup is available at the vendor demo warehouse.']);
    }

    public function down(): void
    {
        Schema::table('vendor_fulfillment_settings', function (Blueprint $table) {
            $table->dropColumn(['fulfillment_methods', 'pickup_instructions']);
        });
    }
};
