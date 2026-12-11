<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        if (Schema::hasTable('onboarding_tokens') && Schema::hasColumn('onboarding_tokens', 'expires_at')) {
            DB::statement('ALTER TABLE `onboarding_tokens` MODIFY `expires_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
        }

        if (Schema::hasTable('attendance_punches') && Schema::hasColumn('attendance_punches', 'punched_at')) {
            DB::statement('ALTER TABLE `attendance_punches` MODIFY `punched_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Intentional no-op to avoid reintroducing implicit ON UPDATE CURRENT_TIMESTAMP behavior.
    }
};
