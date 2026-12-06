<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('vendor_orders', function (Blueprint $table) {
            $table->index(['status', 'payment_status', 'updated_at'], 'vendor_orders_analytics_status_date');
            $table->index(['vendor_id', 'status', 'payment_status', 'updated_at'], 'vendor_orders_vendor_analytics_date');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'orders_analytics_status_date');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->index(['status', 'vendor_id'], 'products_analytics_status_vendor');
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropIndex('products_analytics_status_vendor'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropIndex('orders_analytics_status_date'));
        Schema::table('vendor_orders', function (Blueprint $table) {
            $table->dropIndex('vendor_orders_analytics_status_date');
            $table->dropIndex('vendor_orders_vendor_analytics_date');
        });
    }
};
