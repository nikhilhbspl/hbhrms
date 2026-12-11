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
        // 1. Employee Face Biometric Profiles
        if (! Schema::hasTable('employee_face_profiles')) {
            Schema::create('employee_face_profiles', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->longText('encrypted_embedding'); // AES-256 encrypted 512-d feature vector
                $table->string('model_version', 50)->default('insightface_arcface_r100');
                $table->decimal('quality_score', 5, 4)->default(0.0000);
                $table->string('sample_photo_path')->nullable();
                $table->boolean('is_active')->default(true);
                $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('registered_at')->useCurrent();
                $table->foreignId('deactivated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('deactivated_at')->nullable();
                $table->text('deactivation_reason')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'employee_id', 'is_active']);
                $table->index(['is_active']);
            });
        }

        // 2. Attendance Face Verification Logs
        if (! Schema::hasTable('attendance_face_verification_logs')) {
            Schema::create('attendance_face_verification_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('attendance_record_id')->nullable()->constrained('attendance_records')->nullOnDelete();
                $table->foreignId('attendance_punch_id')->nullable()->constrained('attendance_punches')->nullOnDelete();
                $table->string('punch_type', 30); // check_in, check_out, registration
                $table->string('verification_status', 40); // success, face_mismatch, liveness_failed, no_face_detected, multiple_faces, not_registered, service_unavailable
                $table->decimal('similarity_score', 5, 4)->nullable();
                $table->decimal('threshold_applied', 5, 4)->default(0.6000);
                $table->boolean('is_liveness_verified')->default(false);
                $table->decimal('liveness_score', 5, 4)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('photo_path')->nullable();
                $table->text('error_details')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'employee_id', 'created_at'], 'face_logs_emp_created_idx');
                $table->index(['verification_status']);
                $table->index(['punch_type']);
            });
        }

        // 3. Extend attendance_punches table
        if (Schema::hasTable('attendance_punches')) {
            Schema::table('attendance_punches', function (Blueprint $table): void {
                if (! Schema::hasColumn('attendance_punches', 'is_face_verified')) {
                    $table->boolean('is_face_verified')->default(false)->after('is_device_verified');
                }
                if (! Schema::hasColumn('attendance_punches', 'face_similarity_score')) {
                    $table->decimal('face_similarity_score', 5, 4)->nullable()->after('is_face_verified');
                }
            });
        }

        // 4. Extend attendance_records table
        if (Schema::hasTable('attendance_records')) {
            Schema::table('attendance_records', function (Blueprint $table): void {
                if (! Schema::hasColumn('attendance_records', 'face_verification_status')) {
                    $table->string('face_verification_status', 30)->default('pending')->after('verification_status');
                }
                if (! Schema::hasColumn('attendance_records', 'face_verified_at')) {
                    $table->timestamp('face_verified_at')->nullable()->after('face_verification_status');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('attendance_records')) {
            Schema::table('attendance_records', function (Blueprint $table): void {
                if (Schema::hasColumn('attendance_records', 'face_verified_at')) {
                    $table->dropColumn('face_verified_at');
                }
                if (Schema::hasColumn('attendance_records', 'face_verification_status')) {
                    $table->dropColumn('face_verification_status');
                }
            });
        }

        if (Schema::hasTable('attendance_punches')) {
            Schema::table('attendance_punches', function (Blueprint $table): void {
                if (Schema::hasColumn('attendance_punches', 'face_similarity_score')) {
                    $table->dropColumn('face_similarity_score');
                }
                if (Schema::hasColumn('attendance_punches', 'is_face_verified')) {
                    $table->dropColumn('is_face_verified');
                }
            });
        }

        Schema::dropIfExists('attendance_face_verification_logs');
        Schema::dropIfExists('employee_face_profiles');
    }
};
