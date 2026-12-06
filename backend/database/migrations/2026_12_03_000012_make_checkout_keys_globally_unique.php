<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('checkout_idempotencies', function (Blueprint $table) {
            $table->index('customer_id', 'checkout_idempotencies_customer_id_index_temp');
            $table->dropUnique('checkout_idempotencies_customer_id_idempotency_key_unique');
            $table->unique('idempotency_key');
        });
    }

    public function down(): void
    {
        Schema::table('checkout_idempotencies', function (Blueprint $table) {
            $table->dropUnique(['idempotency_key']);
            $table->unique(['customer_id', 'idempotency_key']);
            $table->dropIndex('checkout_idempotencies_customer_id_index_temp');
        });
    }
};
