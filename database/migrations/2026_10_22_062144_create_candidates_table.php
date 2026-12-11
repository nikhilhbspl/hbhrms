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
        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email');
            $table->string('mobile', 30);
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 20)->nullable();
            $table->text('current_address')->nullable();
            $table->text('permanent_address')->nullable();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('designation_id')->nullable()->constrained('designations')->nullOnDelete();
            $table->foreignId('reporting_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recruiter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('expected_ctc', 12, 2)->nullable();
            $table->decimal('offered_ctc', 12, 2)->nullable();
            $table->string('employment_type', 30)->default('full_time');
            $table->string('work_location', 150)->default('Headquarters');
            $table->string('resume_path')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('current_stage', 50)->default('selected');
            $table->unsignedSmallInteger('ai_match_score')->nullable();
            $table->unsignedTinyInteger('rating')->default(4);
            $table->date('tentative_joining_date')->nullable();
            $table->date('actual_joining_date')->nullable();
            $table->text('internal_notes')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'current_stage']);
            $table->index(['company_id', 'email']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('candidates');
    }
};
