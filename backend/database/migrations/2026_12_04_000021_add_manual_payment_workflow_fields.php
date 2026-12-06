<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('vendor_payment_methods', function (Blueprint $table) {
            $table->text('customer_instructions')->nullable()->after('provider');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->timestamp('collected_at')->nullable()->after('verified_at');
            $table->foreignId('collected_by')->nullable()->after('collected_at')->constrained('users')->nullOnDelete();
            $table->text('collection_notes')->nullable()->after('collected_by');
        });

        Schema::table('payment_submissions', function (Blueprint $table) {
            $table->string('reference_number', 120)->nullable()->after('proof_path');
            $table->string('original_filename')->nullable()->after('reference_number');
            $table->string('mime_type', 100)->nullable()->after('original_filename');
            $table->unsignedBigInteger('file_size')->nullable()->after('mime_type');
            $table->foreignId('reviewed_by')->nullable()->after('review_notes')->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable()->after('reviewed_at');
            $table->index(['status', 'created_at']);
        });

        DB::statement("ALTER TABLE payment_submissions ADD CONSTRAINT payment_submissions_file_size_valid CHECK (file_size IS NULL OR file_size > 0)");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE payment_submissions DROP CONSTRAINT payment_submissions_file_size_valid');
        Schema::table('payment_submissions', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by']);
            $table->dropIndex(['status', 'created_at']);
            $table->dropColumn(['reference_number', 'original_filename', 'mime_type', 'file_size', 'reviewed_by', 'submitted_at']);
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['collected_by']);
            $table->dropColumn(['collected_at', 'collected_by', 'collection_notes']);
        });
        Schema::table('vendor_payment_methods', fn (Blueprint $table) => $table->dropColumn('customer_instructions'));
    }
};
