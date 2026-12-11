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
        Schema::create('onboarding_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('candidate_id')->unique()->constrained('candidates')->cascadeOnDelete();
            $table->timestamp('portal_invitation_sent_at')->nullable();
            $table->timestamp('form_completed_at')->nullable();
            $table->timestamp('documents_submitted_at')->nullable();
            $table->timestamp('verification_completed_at')->nullable();
            $table->boolean('is_ready_for_conversion')->default(false);
            $table->unsignedTinyInteger('completion_percentage')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('onboarding_records');
    }
};
