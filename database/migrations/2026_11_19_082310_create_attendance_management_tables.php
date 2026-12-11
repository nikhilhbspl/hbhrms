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
        // 1. Physical Locations Master
        if (! Schema::hasTable('locations')) {
            Schema::create('locations', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('code')->unique();
                $table->text('address')->nullable();
                $table->string('city')->nullable();
                $table->string('state')->nullable();
                $table->string('postal_code')->nullable();
                $table->string('country')->default('India');
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->unsignedInteger('geofence_radius_meters')->default(100);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 2. Company to Location Pivot / Mapping (Supports shared physical office e.g. Highbrow & aRIPL)
        if (! Schema::hasTable('company_locations')) {
            Schema::create('company_locations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
                $table->boolean('is_primary')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['company_id', 'location_id']);
            });
        }

        // 3. Add location_id to employees table
        if (Schema::hasTable('employees') && ! Schema::hasColumn('employees', 'location_id')) {
            Schema::table('employees', function (Blueprint $table): void {
                $table->foreignId('location_id')->nullable()->after('department_id')->constrained('locations')->nullOnDelete();
            });
        }

        // 4. Add Kiosk authentication fields to users table
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (! Schema::hasColumn('users', 'employee_code')) {
                    $table->string('employee_code')->nullable()->unique()->after('email');
                }
                if (! Schema::hasColumn('users', 'must_change_password')) {
                    $table->boolean('must_change_password')->default(false)->after('password');
                }
                if (! Schema::hasColumn('users', 'last_attendance_at')) {
                    $table->timestamp('last_attendance_at')->nullable()->after('remember_token');
                }
            });
        }

        // 5. Employee Shifts Master
        if (! Schema::hasTable('employee_shifts')) {
            Schema::create('employee_shifts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
                $table->string('name');
                $table->string('code');
                $table->time('start_time');
                $table->time('end_time');
                $table->unsignedInteger('grace_period_minutes')->default(15);
                $table->unsignedInteger('break_duration_minutes')->default(60);
                $table->decimal('half_day_hours', 4, 2)->default(4.50);
                $table->decimal('full_day_hours', 4, 2)->default(8.00);
                $table->boolean('is_overnight')->default(false);
                $table->json('weekly_offs')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['company_id', 'is_active']);
            });
        }

        // 6. Employee Shift Assignments
        if (! Schema::hasTable('employee_shift_assignments')) {
            Schema::create('employee_shift_assignments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('shift_id')->constrained('employee_shifts')->cascadeOnDelete();
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['employee_id', 'is_active']);
            });
        }

        // 7. Attendance Holidays
        if (! Schema::hasTable('attendance_holidays')) {
            Schema::create('attendance_holidays', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
                $table->string('name');
                $table->date('holiday_date');
                $table->boolean('is_optional')->default(false);
                $table->timestamps();

                $table->index(['company_id', 'holiday_date']);
            });
        }

        // 8. Registered Kiosk Desktop Devices
        if (! Schema::hasTable('attendance_devices')) {
            Schema::create('attendance_devices', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
                $table->string('device_name');
                $table->string('device_fingerprint')->nullable();
                $table->string('ip_address')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'location_id']);
            });
        }

        // 9. Daily Attendance Records
        if (! Schema::hasTable('attendance_records')) {
            Schema::create('attendance_records', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
                $table->foreignId('shift_id')->nullable()->constrained('employee_shifts')->nullOnDelete();
                $table->date('attendance_date');
                $table->timestamp('check_in_at')->nullable();
                $table->timestamp('check_out_at')->nullable();
                $table->decimal('check_in_latitude', 10, 7)->nullable();
                $table->decimal('check_in_longitude', 10, 7)->nullable();
                $table->decimal('check_out_latitude', 10, 7)->nullable();
                $table->decimal('check_out_longitude', 10, 7)->nullable();
                $table->string('check_in_photo_path')->nullable();
                $table->string('check_out_photo_path')->nullable();
                $table->string('check_in_status')->nullable(); // on_time, late
                $table->string('check_out_status')->nullable(); // early, on_time, overtime
                $table->unsignedInteger('late_minutes')->default(0);
                $table->unsignedInteger('early_minutes')->default(0);
                $table->unsignedInteger('overtime_minutes')->default(0);
                $table->unsignedInteger('total_working_minutes')->default(0);
                $table->string('attendance_status')->default('in_progress'); // present, absent, late, half_day, on_leave, holiday, weekly_off, in_progress
                $table->string('verification_status')->default('verified'); // verified, geofence_failed, device_unregistered, manual_override
                $table->string('approval_status')->default('approved'); // approved, pending_review, rejected
                $table->text('notes')->nullable();
                $table->softDeletes();
                $table->timestamps();

                $table->unique(['company_id', 'employee_id', 'attendance_date']);
                $table->index(['attendance_date']);
                $table->index(['attendance_status']);
            });
        }

        // 10. Immutable Punch Logs
        if (! Schema::hasTable('attendance_punches')) {
            Schema::create('attendance_punches', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('attendance_record_id')->constrained('attendance_records')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
                $table->string('punch_type'); // check_in, check_out
                $table->timestamp('punched_at')->useCurrent();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->string('photo_path')->nullable();
                $table->string('ip_address')->nullable();
                $table->text('user_agent')->nullable();
                $table->boolean('is_geofence_verified')->default(false);
                $table->boolean('is_device_verified')->default(false);
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['attendance_record_id']);
                $table->index(['employee_id', 'punched_at']);
            });
        }

        // 11. Attendance Corrections and Adjustments Audit Log
        if (! Schema::hasTable('attendance_adjustments')) {
            Schema::create('attendance_adjustments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('attendance_record_id')->constrained('attendance_records')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('previous_check_in_at')->nullable();
                $table->timestamp('new_check_in_at')->nullable();
                $table->timestamp('previous_check_out_at')->nullable();
                $table->timestamp('new_check_out_at')->nullable();
                $table->string('previous_status')->nullable();
                $table->string('new_status')->nullable();
                $table->text('reason');
                $table->text('remarks')->nullable();
                $table->string('status')->default('pending'); // pending, approved, rejected
                $table->timestamp('actioned_at')->nullable();
                $table->timestamps();

                $table->index(['attendance_record_id']);
                $table->index(['status']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_adjustments');
        Schema::dropIfExists('attendance_punches');
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('attendance_devices');
        Schema::dropIfExists('attendance_holidays');
        Schema::dropIfExists('employee_shift_assignments');
        Schema::dropIfExists('employee_shifts');

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (Schema::hasColumn('users', 'last_attendance_at')) {
                    $table->dropColumn('last_attendance_at');
                }
                if (Schema::hasColumn('users', 'must_change_password')) {
                    $table->dropColumn('must_change_password');
                }
                if (Schema::hasColumn('users', 'employee_code')) {
                    $table->dropColumn('employee_code');
                }
            });
        }

        if (Schema::hasTable('employees') && Schema::hasColumn('employees', 'location_id')) {
            Schema::table('employees', function (Blueprint $table): void {
                $table->dropForeign(['location_id']);
                $table->dropColumn('location_id');
            });
        }

        Schema::dropIfExists('company_locations');
        Schema::dropIfExists('locations');
    }
};
