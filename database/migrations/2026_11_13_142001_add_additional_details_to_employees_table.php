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
        Schema::table('employees', function (Blueprint $table): void {
            if (! Schema::hasColumn('employees', 'gender')) {
                $table->string('gender', 20)->nullable()->after('last_name');
            }
            if (! Schema::hasColumn('employees', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('gender');
            }
            if (! Schema::hasColumn('employees', 'alternate_contact_number')) {
                $table->string('alternate_contact_number', 30)->nullable()->after('mobile');
            }
            if (! Schema::hasColumn('employees', 'current_address')) {
                $table->text('current_address')->nullable()->after('alternate_contact_number');
            }
            if (! Schema::hasColumn('employees', 'permanent_address')) {
                $table->text('permanent_address')->nullable()->after('current_address');
            }
            if (! Schema::hasColumn('employees', 'highest_education')) {
                $table->string('highest_education', 100)->nullable()->after('permanent_address');
            }
            if (! Schema::hasColumn('employees', 'employment_type')) {
                $table->string('employment_type', 50)->default('full_time')->after('ctc');
            }
            if (! Schema::hasColumn('employees', 'work_location')) {
                $table->string('work_location', 150)->nullable()->after('employment_type');
            }
            if (! Schema::hasColumn('employees', 'has_work_experience')) {
                $table->boolean('has_work_experience')->default(false)->after('work_location');
            }
            if (! Schema::hasColumn('employees', 'medical_details')) {
                $table->text('medical_details')->nullable()->after('has_work_experience');
            }
            if (! Schema::hasColumn('employees', 'reference_2_name')) {
                $table->string('reference_2_name', 150)->nullable()->after('medical_details');
            }
            if (! Schema::hasColumn('employees', 'nominee_name')) {
                $table->string('nominee_name', 150)->nullable()->after('reference_2_name');
            }
            if (! Schema::hasColumn('employees', 'nominee_relationship')) {
                $table->string('nominee_relationship', 100)->nullable()->after('nominee_name');
            }
            if (! Schema::hasColumn('employees', 'nominee_contact_number')) {
                $table->string('nominee_contact_number', 30)->nullable()->after('nominee_relationship');
            }
            if (! Schema::hasColumn('employees', 'nominee_address')) {
                $table->text('nominee_address')->nullable()->after('nominee_contact_number');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            $cols = [
                'gender',
                'date_of_birth',
                'alternate_contact_number',
                'current_address',
                'permanent_address',
                'highest_education',
                'employment_type',
                'work_location',
                'has_work_experience',
                'medical_details',
                'reference_2_name',
                'nominee_name',
                'nominee_relationship',
                'nominee_contact_number',
                'nominee_address',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('employees', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
