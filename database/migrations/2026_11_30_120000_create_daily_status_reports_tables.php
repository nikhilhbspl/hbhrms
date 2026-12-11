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
        Schema::create('daily_status_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('reporting_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('report_date');
            $table->text('overall_summary')->nullable();
            $table->text('next_day_plan')->nullable();
            $table->decimal('total_hours', 5, 2)->default(0.00);
            $table->string('status')->default('draft'); // draft, submitted (strictly NO approval status)
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'employee_id', 'report_date'], 'unique_employee_daily_dsr');
            $table->index(['company_id', 'report_date']);
            $table->index(['reporting_manager_id', 'report_date']);
            $table->index(['employee_id', 'status']);
        });

        Schema::create('daily_status_report_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('daily_status_report_id')->constrained('daily_status_reports')->cascadeOnDelete();
            $table->string('task_title');
            $table->text('task_description')->nullable();
            $table->string('project_name')->nullable();
            $table->string('work_status')->default('completed'); // completed, in_progress, blocked
            $table->string('start_time', 10)->nullable();
            $table->string('end_time', 10)->nullable();
            $table->decimal('hours_spent', 4, 2)->default(0.00);
            $table->text('blocker_description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['daily_status_report_id', 'work_status'], 'dsr_tasks_report_status_idx');
        });

        Schema::create('daily_status_report_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('daily_status_report_id')->constrained('daily_status_reports')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('action'); // created, updated_draft, submitted, deleted_draft
            $table->json('changes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['daily_status_report_id', 'created_at'], 'dsr_history_report_created_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_status_report_history');
        Schema::dropIfExists('daily_status_report_tasks');
        Schema::dropIfExists('daily_status_reports');
    }
};
