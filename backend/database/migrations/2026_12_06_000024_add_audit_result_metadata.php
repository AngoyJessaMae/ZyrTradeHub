<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->string('result', 24)->default('success')->after('action');
            $table->json('metadata')->nullable()->after('new_values');
            $table->index(['result', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex(['result', 'created_at']);
            $table->dropColumn(['result', 'metadata']);
        });
    }
};