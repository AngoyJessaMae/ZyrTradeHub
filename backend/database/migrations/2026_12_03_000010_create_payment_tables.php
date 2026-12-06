<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_order_id')->unique()->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('vendor_payment_method_id')->nullable()->constrained('vendor_payment_methods')->nullOnDelete();
            $table->string('method_type', 32);
            $table->string('provider', 80)->nullable();
            $table->string('status', 32)->default('pending')->index();
            $table->decimal('amount', 14, 2);
            $table->decimal('refunded_amount', 14, 2)->default(0);
            $table->string('transaction_reference')->nullable()->unique();
            $table->string('payment_account_snapshot')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamps();
        });
        DB::statement('ALTER TABLE payments ADD CONSTRAINT payments_refund_valid CHECK (amount >= 0 AND refunded_amount >= 0 AND refunded_amount <= amount)');

        Schema::create('payment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('proof_path');
            $table->string('status', 24)->default('pending')->index();
            $table->text('review_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['payment_id', 'status']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('idempotency_key', 128)->unique();
            $table->decimal('amount', 14, 2);
            $table->string('status', 24)->default('requested')->index();
            $table->string('reason', 255)->nullable();
            $table->string('provider_reference')->nullable()->unique();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
        DB::statement('ALTER TABLE refunds ADD CONSTRAINT refunds_amount_positive CHECK (amount > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payment_submissions');
        Schema::dropIfExists('payments');
    }
};
