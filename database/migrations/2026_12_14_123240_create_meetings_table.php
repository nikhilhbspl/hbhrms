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
        Schema::create('meetings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->restrictOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('reporting_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('meeting_date');
            $table->string('client_name', 200);
            $table->string('from_time', 10);
            $table->string('to_time', 10);
            $table->string('subject', 255);
            $table->text('minutes_of_meeting');
            $table->string('selfie_path', 500);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('location_address')->nullable();
            $table->string('submission_token', 64)->nullable();
            $table->timestamps();

            $table->foreign(['tenant_id', 'company_id'], 'fk_meetings_tenant_company')
                ->references(['tenant_id', 'id'])
                ->on('companies')
                ->restrictOnDelete();

            $table->index(['tenant_id', 'company_id', 'meeting_date'], 'meetings_tenant_co_date_idx');
            $table->index(['employee_id', 'meeting_date'], 'meetings_emp_date_idx');
            $table->index(['reporting_manager_id', 'meeting_date'], 'meetings_mgr_date_idx');
            $table->index(['department_id', 'meeting_date'], 'meetings_dept_date_idx');
            $table->unique(['company_id', 'employee_id', 'submission_token'], 'meetings_submission_token_uq');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meetings');
    }
};
