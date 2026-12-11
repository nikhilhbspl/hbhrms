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
        Schema::table('candidates', function (Blueprint $table) {
            $table->string('designation', 150)->nullable()->after('designation_id');
            $table->string('highest_education', 100)->nullable()->after('current_address');
            $table->text('aadhaar_number')->nullable()->after('highest_education');
            $table->text('pan_number')->nullable()->after('aadhaar_number');
            $table->boolean('has_work_experience')->default(false)->after('pan_number');
            $table->timestamp('terms_accepted_at')->nullable()->after('has_work_experience');
            $table->string('onboarding_status', 50)->default('link_generated')->after('current_stage');
            $table->timestamp('invitation_sent_at')->nullable()->after('onboarding_status');
            $table->timestamp('submitted_at')->nullable()->after('invitation_sent_at');
            $table->boolean('form_locked')->default(false)->after('submitted_at');
            $table->timestamp('reopened_at')->nullable()->after('form_locked');
            $table->foreignId('reopened_by')->nullable()->constrained('users')->nullOnDelete()->after('reopened_at');
        });

        Schema::table('onboarding_tokens', function (Blueprint $table) {
            $table->string('token', 64)->nullable()->after('candidate_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('onboarding_tokens', function (Blueprint $table) {
            $table->dropColumn('token');
        });

        Schema::table('candidates', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reopened_by');
            $table->dropColumn([
                'designation',
                'highest_education',
                'aadhaar_number',
                'pan_number',
                'has_work_experience',
                'terms_accepted_at',
                'onboarding_status',
                'invitation_sent_at',
                'submitted_at',
                'form_locked',
                'reopened_at',
            ]);
        });
    }
};
