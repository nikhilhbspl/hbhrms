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
        Schema::table('designations', function (Blueprint $table): void {
            if (! Schema::hasColumn('designations', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('code');
            }
            if (! Schema::hasColumn('designations', 'description')) {
                $table->text('description')->nullable()->after('is_active');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('designations', function (Blueprint $table): void {
            if (Schema::hasColumn('designations', 'description')) {
                $table->dropColumn('description');
            }
            if (Schema::hasColumn('designations', 'is_active')) {
                $table->dropColumn('is_active');
            }
        });
    }
};
