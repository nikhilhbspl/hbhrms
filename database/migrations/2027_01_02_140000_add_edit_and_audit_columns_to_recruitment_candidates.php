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
        if (! Schema::hasTable('recruitment_candidates')) {
            return;
        }

        Schema::table('recruitment_candidates', function (Blueprint $table): void {
            if (! Schema::hasColumn('recruitment_candidates', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('candidate_name');
            }
            if (! Schema::hasColumn('recruitment_candidates', 'gender')) {
                $table->string('gender', 30)->nullable()->after('date_of_birth');
            }
            if (! Schema::hasColumn('recruitment_candidates', 'address')) {
                $table->text('address')->nullable()->after('phone');
            }
            if (! Schema::hasColumn('recruitment_candidates', 'updated_by')) {
                $table->foreignId('updated_by')->nullable()->after('onboarding_initiated_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('recruitment_candidates', 'deleted_by')) {
                $table->foreignId('deleted_by')->nullable()->after('updated_by')->constrained('users')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('recruitment_candidates')) {
            return;
        }

        Schema::table('recruitment_candidates', function (Blueprint $table): void {
            if (Schema::hasColumn('recruitment_candidates', 'deleted_by')) {
                $table->dropConstrainedForeignId('deleted_by');
            }
            if (Schema::hasColumn('recruitment_candidates', 'updated_by')) {
                $table->dropConstrainedForeignId('updated_by');
            }
            if (Schema::hasColumn('recruitment_candidates', 'address')) {
                $table->dropColumn('address');
            }
            if (Schema::hasColumn('recruitment_candidates', 'gender')) {
                $table->dropColumn('gender');
            }
            if (Schema::hasColumn('recruitment_candidates', 'date_of_birth')) {
                $table->dropColumn('date_of_birth');
            }
        });
    }
};
