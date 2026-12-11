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
        Schema::table('daily_status_reports', function (Blueprint $table): void {
            if (! Schema::hasColumn('daily_status_reports', 'blockers')) {
                $table->text('blockers')->nullable()->after('overall_summary');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daily_status_reports', function (Blueprint $table): void {
            if (Schema::hasColumn('daily_status_reports', 'blockers')) {
                $table->dropColumn('blockers');
            }
        });
    }
};
