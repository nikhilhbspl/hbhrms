<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('candidates', function (Blueprint $table): void {
            if (! Schema::hasColumn('candidates', 'deleted_by')) {
                $table->foreignId('deleted_by')->nullable()->after('reopened_by')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('candidates', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        Schema::table('onboarding_records', function (Blueprint $table): void {
            if (! Schema::hasColumn('onboarding_records', 'deleted_by')) {
                $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('onboarding_records', 'deleted_at')) {
                $table->softDeletes();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('onboarding_records', function (Blueprint $table): void {
            if (Schema::hasColumn('onboarding_records', 'deleted_by')) {
                $table->dropForeign(['deleted_by']);
                $table->dropColumn('deleted_by');
            }
            if (Schema::hasColumn('onboarding_records', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });

        Schema::table('candidates', function (Blueprint $table): void {
            if (Schema::hasColumn('candidates', 'deleted_by')) {
                $table->dropForeign(['deleted_by']);
                $table->dropColumn('deleted_by');
            }
            if (Schema::hasColumn('candidates', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });
    }
};
