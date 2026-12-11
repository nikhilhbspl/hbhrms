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
        Schema::create('offer_letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained('candidates')->cascadeOnDelete();
            $table->string('offer_code', 50)->unique();
            $table->string('designation', 150);
            $table->decimal('annual_ctc', 12, 2);
            $table->json('ctc_breakdown')->nullable();
            $table->date('joining_date');
            $table->date('valid_until');
            $table->string('template_name', 100)->default('standard_offer');
            $table->string('generated_pdf_path')->nullable();
            $table->string('signed_copy_path')->nullable();
            $table->string('status', 30)->default('draft');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('offer_letters');
    }
};
