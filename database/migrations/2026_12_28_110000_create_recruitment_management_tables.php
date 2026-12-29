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
        if (Schema::hasTable('departments') && ! Schema::hasColumn('departments', 'recruitment_representative_id')) {
            Schema::table('departments', function (Blueprint $table): void {
                $table->foreignId('recruitment_representative_id')
                    ->nullable()
                    ->after('description')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasTable('recruitment_candidates')) {
            Schema::create('recruitment_candidates', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
                $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
                $table->foreignId('department_reviewer_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('admin_reviewer_id')->nullable()->constrained('users')->nullOnDelete();

                $table->string('candidate_code', 40);
                $table->string('candidate_name', 150);
                $table->string('email', 150);
                $table->string('phone', 30);
                $table->string('position_applied', 150);
                $table->text('notes')->nullable();

                $table->string('resume_path');
                $table->string('resume_original_name');
                $table->string('resume_mime_type', 120)->nullable();
                $table->unsignedBigInteger('resume_size_bytes')->nullable();

                $table->string('status', 60)->default('uploaded_pending_screening');

                // Step 2: Department Resume Screening
                $table->string('screening_decision', 30)->nullable();
                $table->text('screening_remarks')->nullable();
                $table->foreignId('screened_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('screened_at')->nullable();

                // Step 4 & 5: Admin Final Decision
                $table->string('final_decision', 30)->nullable();
                $table->text('final_remarks')->nullable();
                $table->foreignId('final_decided_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('final_decided_at')->nullable();

                // Step 6: Existing Onboarding Module Link
                $table->foreignId('onboarding_candidate_id')->nullable()->constrained('candidates')->nullOnDelete();
                $table->timestamp('onboarding_initiated_at')->nullable();

                $table->timestamps();
                $table->softDeletes();

                $table->unique(['company_id', 'candidate_code'], 'uniq_rec_company_code');
                $table->index(['tenant_id', 'company_id', 'status'], 'idx_rec_tenant_company_status');
                $table->index(['company_id', 'department_id'], 'idx_rec_company_dept');
            });
        }

        if (! Schema::hasTable('recruitment_interviews')) {
            Schema::create('recruitment_interviews', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('recruitment_candidate_id')
                    ->constrained('recruitment_candidates')
                    ->cascadeOnDelete();

                $table->string('round_type', 30); // department, admin
                $table->foreignId('interviewer_id')->nullable()->constrained('users')->nullOnDelete();

                $table->date('proposed_date')->nullable();
                $table->json('time_slots')->nullable();
                $table->string('selected_slot', 80)->nullable();

                // 1 to 5 evaluation ratings
                $table->unsignedTinyInteger('technical_rating')->nullable();
                $table->unsignedTinyInteger('communication_rating')->nullable();
                $table->unsignedTinyInteger('problem_solving_rating')->nullable();
                $table->unsignedTinyInteger('culture_fit_rating')->nullable();
                $table->unsignedTinyInteger('overall_rating')->nullable();

                $table->text('strengths')->nullable();
                $table->text('concerns')->nullable();
                $table->text('feedback_summary')->nullable();
                $table->string('decision', 40)->default('pending'); // pending, forward_to_admin, rejected, selected
                $table->timestamp('submitted_at')->nullable();
                $table->timestamps();

                $table->index(['recruitment_candidate_id', 'round_type'], 'idx_rec_int_cand_round');
            });
        }

        if (! Schema::hasTable('recruitment_activity_logs')) {
            Schema::create('recruitment_activity_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('recruitment_candidate_id')
                    ->constrained('recruitment_candidates')
                    ->cascadeOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();

                $table->string('stage', 60);
                $table->string('action', 120);
                $table->text('remarks')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['recruitment_candidate_id', 'created_at'], 'idx_rec_log_cand_created');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recruitment_activity_logs');
        Schema::dropIfExists('recruitment_interviews');
        Schema::dropIfExists('recruitment_candidates');

        if (Schema::hasTable('departments') && Schema::hasColumn('departments', 'recruitment_representative_id')) {
            Schema::table('departments', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('recruitment_representative_id');
            });
        }
    }
};
