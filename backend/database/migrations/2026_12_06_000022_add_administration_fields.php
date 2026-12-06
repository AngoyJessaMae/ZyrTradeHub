<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('vendor_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('vendor_profiles', 'application_review_reason')) $table->text('application_review_reason')->nullable()->after('description');
            if (! Schema::hasColumn('vendor_profiles', 'suspension_reason')) $table->text('suspension_reason')->nullable()->after('suspended_at');
        });
        Schema::table('units', function (Blueprint $table) {
            if (! Schema::hasColumn('units', 'is_active')) $table->boolean('is_active')->default(true)->after('abbreviation');
            if (! Schema::hasColumn('units', 'deleted_at')) $table->softDeletes();
            if (! Schema::hasIndex('units', 'units_is_active_index')) $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            if (Schema::hasIndex('units', 'units_is_active_index')) $table->dropIndex('units_is_active_index');
            if (Schema::hasColumn('units', 'deleted_at')) $table->dropSoftDeletes();
            if (Schema::hasColumn('units', 'is_active')) $table->dropColumn('is_active');
        });
        Schema::table('vendor_profiles', function (Blueprint $table) {
            $table->dropColumn(['application_review_reason', 'suspension_reason']);
        });
    }
};
